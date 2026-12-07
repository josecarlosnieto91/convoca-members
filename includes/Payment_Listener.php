<?php

/**
 * Convoca Members
 *
 * @package    Convoca\Members
 * @subpackage Includes
 *
 * @copyright  Copyright (C) 2026 Jose Carlos Nieto Ramos
 * @license    GPL-2.0-or-later
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 */

/**
 * Listens for convoca_payment_completed and failed to manage member states.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Payment_Listener {


	private const TRANSIENT_KEY = 'convoca_member_payment_processed_';

	public function __construct() {
		// Only listen to the unified hook to avoid duplication.
		add_action( 'convoca_gateway_payment_completed', array( $this, 'on_payment_completed' ), 10, 5 );
		add_action( 'convoca_gateway_payment_failed', array( $this, 'on_payment_failed' ), 10, 2 );
		// Si el cron tiene el cerrojo de la ficha, el pago se reintenta en vez de perderse (#136).
		add_action( 'convoca_members_reintentar_pago', array( $this, 'on_payment_completed' ), 10, 4 );
	}

	/**
	 * Handle successful payment from the gateway.
	 * Uses transient to prevent duplicate processing.
	 *
	 * @param int    $pago_id    Payment post ID.
	 * @param string $origin     Origin plugin key.
	 * @param int    $origin_id  Post ID of the miembro.
	 * @param array  $meta       Payment metadata.
	 * @param array<string, mixed> $meta
	 */
	public function on_payment_completed( $pago_id, $origin, $origin_id, $meta ): void {
		// Primero, de quién es el pago. El cerrojo se toma **por `$pago_id`**, y los identificadores
		// de pago no son únicos entre productos: si members tomaba el cerrojo de un pago de otro plugin,
		// el suyo —con el mismo número— se descartaba como «ya procesado» y la renovación no se
		// registraba nunca (members#201).
		if ( $origin !== 'members' ) {
			return;
		}

		// Después, la deduplicación: cerrojo atómico, no un transient.
		$transient_key = self::TRANSIENT_KEY . $pago_id;

		if ( ! \Convoca\Core\Utils::acquire_lock( $transient_key, 60 ) ) {
			\Convoca\Core\Logger::info( "Member payment $pago_id already processed, skipping (deduplicated)", 'Members/Payment' );
			return;
		}

		$miembro = get_post( $origin_id );
		if ( ! $miembro || $miembro->post_type !== 'miembro' ) {
			\Convoca\Core\Logger::warning( "Pago $pago_id completado pero miembro #$origin_id no existe o fue eliminado.", 'Members/Payment', $origin_id );
			return;
		}

		// Mismo cerrojo que el cron de renovación: el cobro y la revisión de vencimientos no pueden
		// leer y escribir la ficha a la vez (#136). Si está ocupado, se reintenta el pago completo.
		$member_lock = 'convoca_autorenewal_' . (int) $origin_id;
		if ( ! \Convoca\Core\Utils::acquire_lock( $member_lock, 300 ) ) {
			wp_schedule_single_event(
				time() + 600,
				'convoca_members_reintentar_pago',
				array( $pago_id, $origin, $origin_id, $meta )
			);
			\Convoca\Core\Logger::warning( "Pago $pago_id espera: la ficha #$origin_id está siendo renovada por el cron. Reintento programado.", 'Members/Payment', $origin_id );
			return;
		}

		try {
			// Fetch specific meta fields individually to avoid array-vs-string comparison issues.
			$current_member_state = get_post_meta( $origin_id, '_convoca_estado_miembro', true );
			$old_renewal_date     = get_post_meta( $origin_id, '_convoca_fecha_renovacion', true );
			// E2E-9: dedupe contra el pago realmente APLICADO (lo escribe este listener
			// al procesar). Comparar con _convoca_pago_id era incorrecto porque el
			// flujo de alta lo pre-vincula al crear el pago → skip siempre.
			$applied_pago_id = (int) get_post_meta( $origin_id, '_convoca_pago_aplicado_id', true );

			if ( $applied_pago_id === (int) $pago_id ) {
				\Convoca\Core\Logger::info( "Member payment $pago_id already applied to member #$origin_id, skipping.", 'Members/Payment' );
				return;
			}

			// El plan se valida ANTES de tocar nada (members#39). Antes se marcaba la cuota como
			// «activa» (y se guardaban método y pago) y DESPUÉS se comprobaba el plan: si el plan no
			// existía, el listener salía dejando la ficha con la cuota pagada, sin fecha de renovación
			// y sin la condición de socio —un estado que se veía en la ficha y que nadie había anotado
			// en ninguna parte (medido: ficha con plan inexistente → cuota «activa» + es_socio false).
			$plan_key  = get_post_meta( $origin_id, '_convoca_plan', true );
			$plan_data = CPT_Miembro::get_plan( $plan_key );
			if ( ! $plan_data ) {
				\Convoca\Core\Logger::error( "No se pudo procesar renovación: el plan '$plan_key' no existe para el miembro #$origin_id.", 'Members/Payment', $origin_id );

				// Y queda anotado donde la junta lo lee: el campo «Incidencias» de la ficha, que ya
				// existe y ya tiene pantalla. Sin esto el pago entraba y nadie sabía por qué la
				// persona no contaba como socia.
				self::anotar_incidencia_cuota(
					(int) $origin_id,
					sprintf(
					/* translators: 1: plan key, 2: payment id */
						__( 'Cuota pagada (pago %2$d) que NO se ha podido aplicar: el plan «%1$s» no existe en esta ficha. Corregir el plan y volver a aplicar el pago antes de darla por renovada.', 'convoca-members' ),
						(string) $plan_key,
						(int) $pago_id
					)
				);
				return;
			}

			// Update fee information.
			// El importe tiene que ser el de la cuota: un enlace viejo con otro importe renovaba un
			// año entero igual, y un segundo enlace pendiente sumaba otro (members#193).
			$esperado = (int) round( CPT_Miembro::precio_renovacion( (int) $origin_id ) * 100 );
			$pagado   = (int) ( $meta['amount_cents'] ?? $meta['_convoca_amount_cents'] ?? 0 );

			if ( $esperado > 0 && $pagado > 0 && $pagado !== $esperado ) {
				self::anotar_incidencia_cuota(
					(int) $origin_id,
					sprintf(
						/* translators: 1: payment id, 2: amount paid, 3: expected fee */
						__( 'Pago %1$d de %2$s € que no coincide con la cuota (%3$s €). No se ha renovado: revisar y devolver o aplicar a mano.', 'convoca-members' ),
						(int) $pago_id,
						number_format( $pagado / 100, 2, ',', '.' ),
						number_format( $esperado / 100, 2, ',', '.' )
					)
				);

				return;
			}

			update_post_meta( $origin_id, '_convoca_estado_cuota', 'activa' );
			update_post_meta( $origin_id, '_convoca_metodo_pago', $meta['method'] ?? '' );
			update_post_meta( $origin_id, '_convoca_pago_id', $pago_id );
			update_post_meta( $origin_id, '_convoca_forma_pago', 'cuota' );

			// Update renewal date.
			// Policy (2026-09): a late renewal always adds one year to the previous
			// vencimiento — never from today. First activation (no previous date)
			// starts from today.
			$today = current_time( 'Y-m-d' );
			if ( ! empty( $old_renewal_date ) && in_array( $current_member_state, array( 'activo', 'suspendido', 'baja_solicitada' ), true ) ) {
				// Renewal (on time or late, in grace): base = previous vencimiento.
				$new_renewal = \Convoca\Core\Utils::format_date( $old_renewal_date . ' +1 year', 'Y-m-d' );
			} else {
				// First activation or re-entry after baja: new cycle from today.
				$new_renewal = \Convoca\Core\Utils::format_date( $today . ' +1 year', 'Y-m-d' );
			}

			update_post_meta( $origin_id, '_convoca_fecha_renovacion', $new_renewal );
			delete_post_meta( $origin_id, '_convoca_last_renewal_notice' );
			delete_post_meta( $origin_id, '_convoca_msg_renovacion_proxima' );

			// Pagar la cuota concede (o confirma) la condición de socio, sin tocar el voluntariado:
			// quien colabora y además paga sigue siendo las dos cosas. Si es una renovación, el
			// ciclo anterior se cierra y empieza uno nuevo.
			if ( ! empty( $old_renewal_date ) ) {
				\Convoca\Members\Roles_Miembro::reiniciar_ciclo( (int) $origin_id );
			}
			\Convoca\Members\Roles_Miembro::registrar_socio_por_pago( (int) $origin_id );

			$email_manager = new Email_Manager();

			// Activation / Renewal logic.
			if ( $current_member_state === 'pendiente_pago' || $current_member_state === 'pendiente_documentacion' ) {
				// First activation via approve_member (assigns number, sets dates, etc.).
				$activada = CPT_Miembro::approve_member( $origin_id );

				if ( ! $activada ) {
					// La persona ha pagado pero la ficha no se ha podido activar (transición
					// rechazada, rollback): se deja constancia y NO se marca el pago como aplicado
					// ni se mandan credenciales, para que el cobro se pueda reintentar
					// (auditoría 2026-12, members#186).
					update_post_meta(
						$origin_id,
						'_convoca_incidencia_pago',
						sprintf(
							/* translators: %d: payment id */
							__( 'Pago %d cobrado pero la ficha NO se ha podido activar. Revisar y activar a mano o devolver el cobro.', 'convoca-members' ),
							(int) $pago_id
						)
					);

					\Convoca\Core\Logger::error( "Pago $pago_id cobrado: la activación del miembro #$origin_id falló; el pago NO se marca como aplicado.", 'Members/Payment', $origin_id );

					return;
				}

				// Generate WP user + send credentials.
				Process_Member::handle_approved( $origin_id );
				\Convoca\Core\Logger::info( "Membresía activada tras pago completado (ID: $pago_id) para el miembro #$origin_id.", 'Members/Payment', $origin_id );
			} else {
				// Renewal (activo, suspendido in grace, or re-entry from baja).
				// Return to 'activo' when needed — approve_member is NOT used here so
				// the computed $new_renewal (from vencimiento) is preserved and the
				// WP user / credentials are left untouched.
				if ( $current_member_state !== 'activo' ) {
					Estados::change( $origin_id, 'activo', "Cuota renovada tras pago (ID: $pago_id). Reactivación desde {$current_member_state}." );
				}
				delete_post_meta( $origin_id, '_convoca_fecha_baja' );
				update_post_meta( $origin_id, '_convoca_fecha_inicio_periodo', '' );
				\Convoca\Core\Logger::info( "Cuota renovada por un año (Nueva fecha: $new_renewal) para el miembro #$origin_id.", 'Members/Payment', $origin_id );

				// Send renewal completed email.
				$email_manager->send_renovacion_completada( $origin_id );
			}

			// Fire custom action for other integrations.
			// E2E-9: marcar el pago como aplicado SOLO tras procesar con éxito.
			update_post_meta( $origin_id, '_convoca_pago_aplicado_id', $pago_id );
			\Convoca\Core\Utils::do_action( 'convoca_members_cuota_pagada', 'convoca_miembro_cuota_pagada', $origin_id, $pago_id );
		} finally {
			\Convoca\Core\Utils::release_lock( $member_lock );
		}
	}

	/**
	 * Handle failed payment from the gateway.
	 *
	 * @param int    $pago_id       Payment post ID.
	 * @param string $response_code Redsys error code.
	 */
	public function on_payment_failed( int $pago_id, string $response_code ): void {
		// Deduplication for failed payments too.
		$transient_key = self::TRANSIENT_KEY . 'failed_' . $pago_id;

		if ( ! \Convoca\Core\Utils::acquire_lock( $transient_key, 60 ) ) {
			return;
		}

		if ( ! \Convoca\Core\Features::is_gateway_active() ) {
			return;
		}

		$meta = \Convoca\Gateway\CPT_Pago::get_meta( $pago_id );

		if ( $meta['origin'] !== 'members' ) {
			return;
		}

		$miembro_id = (int) $meta['origin_id'];
		if ( ! $miembro_id ) {
			return;
		}

		\Convoca\Core\Logger::warning( "Pago fallido (ID: $pago_id) para el miembro #$miembro_id. Código Redsys: $response_code", 'Members/Payment', $miembro_id );

		$current_status = get_post_meta( $miembro_id, '_convoca_estado_cuota', true );

		// Update status: 'vencida' (or 'pendiente' if it's the first attempt).
		$new_status = ( ! $current_status || $current_status === 'pendiente' ) ? 'pendiente' : 'vencida';
		update_post_meta( $miembro_id, '_convoca_estado_cuota', $new_status );

		// Send email with new link.
		if ( ! \Convoca\Core\Features::is_gateway_active() ) {
			return;
		}
		$link = \Convoca\Gateway\Payment_Handler::build_payment_url( $pago_id );

		$email_manager = new Email_Manager();
		$email_manager->send_recordatorio_pago( $miembro_id, array( '{link_pago}' => $link ) );
	}

	/**
	 * Anota en el campo «Incidencias» de la ficha que una cuota pagada no se ha podido aplicar.
	 *
	 * Se usa el campo que ya existe y que la junta lee en la ficha del socio (no se inventa uno
	 * nuevo): el aviso se **añade** al final, con su fecha, para no pisar lo que haya escrito una
	 * persona. Nace de `members#39`: una cuota podía quedar pagada sin conceder la condición de
	 * socio, y el único rastro era una línea del registro que nadie mira.
	 *
	 * @param int    $miembro_id Ficha del miembro.
	 * @param string $texto      Aviso a añadir.
	 * @return void
	 */
	private static function anotar_incidencia_cuota( int $miembro_id, string $texto ): void {
		$previas = (string) get_post_meta( $miembro_id, 'incidencias', true );
		$linea   = sprintf( '[%s · cuota] %s', current_time( 'd/m/Y H:i' ), $texto );
		$nuevo   = '' === trim( $previas ) ? $linea : $previas . "\n" . $linea;

		update_post_meta( $miembro_id, 'incidencias', $nuevo );
	}
}
