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
 * GDPR compliance tools: data export, data erasure, consent logging.
 *
 * Integrates with WordPress Privacy Tools (Tools > Export/Erase Personal Data).
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

use Convoca\Core\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GDPR_Tools {

	/**
	 * Initialize GDPR hooks.
	 */
	public static function init(): void {
		// Register personal data exporter.
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'register_exporter' ) );

		// Register personal data eraser.
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'register_eraser' ) );
	}

	/*
	────────────────────────────────────────────
	 * CONSENT LOGGING
	 * ────────────────────────────────────────────
	 */

	/**
	 * Record consent when a member registers.
	 *
	 * @param int    $member_id      Post ID of the member.
	 * @param string $consent_text   Description of what was consented to.
	 * @param string $consent_version Version identifier (e.g. '1.0').
	 */
	public static function log_consent( int $member_id, string $consent_text = '', string $consent_version = '1.0' ): void {
		update_post_meta( $member_id, '_convoca_consent_timestamp', current_time( 'mysql' ) );
		update_post_meta( $member_id, '_convoca_consent_version', sanitize_text_field( $consent_version ) );
		update_post_meta( $member_id, '_convoca_consent_text', sanitize_textarea_field( $consent_text ) );
		update_post_meta( $member_id, '_convoca_consent_ip', sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ) );

		Logger::info( "Consentimiento registrado para socio ID: {$member_id} (v{$consent_version})", 'Members/GDPR', $member_id );
	}

	/*
	────────────────────────────────────────────
	 * DATA EXPORTER (WordPress Privacy Tools)
	 * ────────────────────────────────────────────
	 */

	/**
	 * Register the Convoca data exporter.
	 *
	 * @param array $exporters
	 * @return array
	 * @param array<string, mixed> $exporters
	 * @return array<string, mixed>
	 */
	public static function register_exporter( array $exporters ): array {
		$exporters['convoca-members'] = array(
			'exporter_friendly_name' => get_bloginfo( 'name' ) . ' — ' . __( 'Datos de socio', 'convoca-members' ),
			'callback'               => array( self::class, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Export personal data for a given email address.
	 *
	 * @param string $email_address
	 * @param int    $page
	 * @return array
	 * @return array<string, mixed>
	 */
	public static function export_personal_data( string $email_address, int $page = 1 ): array {
		$export_items = array();

		// Find member by email.
		$members = get_posts(
			array(
				'post_type'      => 'miembro',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'meta_query'     => array(
					array(
						'key'   => '_convoca_email',
						'value' => sanitize_email( $email_address ),
					),
				),
			)
		);

		foreach ( $members as $member ) {
			$member_id = $member->ID;

			// ── Member profile data ──
			$profile_data = array();
			$meta_map     = array(
				'_convoca_nombre'           => __( 'Nombre', 'convoca-members' ),
				'_convoca_apellidos'        => __( 'Apellidos', 'convoca-members' ),
				'_convoca_email'            => __( 'Email', 'convoca-members' ),
				'_convoca_telefono'         => __( 'Teléfono', 'convoca-members' ),
				'_convoca_dni'              => __( 'DNI/NIE', 'convoca-members' ),
				'_convoca_direccion'        => __( 'Dirección', 'convoca-members' ),
				'_convoca_fecha_nacimiento' => __( 'Fecha de nacimiento', 'convoca-members' ),
				'_convoca_plan'             => __( 'Plan de membresía', 'convoca-members' ),
				'_convoca_estado'           => __( 'Estado', 'convoca-members' ),
				'_convoca_numero_socio'     => __( 'Número de socio', 'convoca-members' ),
				'_convoca_fecha_alta'       => __( 'Fecha de alta', 'convoca-members' ),
			);

			foreach ( $meta_map as $meta_key => $label ) {
				$value = Datos_Socio::leer_meta( $member_id, $meta_key );
				if ( $value ) {
					$profile_data[] = array(
						'name'  => $label,
						'value' => $value,
					);
				}
			}

			// Add consent info.
			$consent_ts = get_post_meta( $member_id, '_convoca_consent_timestamp', true );
			if ( $consent_ts ) {
				$profile_data[] = array(
					'name'  => __( 'Consentimiento registrado', 'convoca-members' ),
					'value' => $consent_ts,
				);
				$profile_data[] = array(
					'name'  => __( 'Versión de consentimiento', 'convoca-members' ),
					'value' => get_post_meta( $member_id, '_convoca_consent_version', true ),
				);
			}

			if ( ! empty( $profile_data ) ) {
				$export_items[] = array(
					'group_id'          => 'convoca-member-profile',
					'group_label'       => __( 'Datos de socio', 'convoca-members' ) . ' ' . get_bloginfo( 'name' ),
					'group_description' => __( 'Datos personales almacenados como socio de la asociación.', 'convoca-members' ),
					'item_id'           => "member-{$member_id}",
					'data'              => $profile_data,
				);
			}

			// ── Payments ──
			$pagos = get_posts(
				array(
					'post_type'      => 'pago',
					'posts_per_page' => -1,
					'post_status'    => 'any',
					'meta_query'     => array(
						'relation' => 'AND',
						array(
							'key'   => '_convoca_origin',
							'value' => 'members',
						),
						array(
							'key'   => '_convoca_origin_id',
							'value' => $member_id,
						),
					),
				)
			);

			foreach ( $pagos as $pago ) {
				$amount_cents = (int) get_post_meta( $pago->ID, '_convoca_amount_cents', true );
				$pago_data    = array(
					array(
						'name'  => __( 'Concepto', 'convoca-members' ),
						'value' => get_post_meta( $pago->ID, '_convoca_product_desc', true ),
					),
					array(
						'name'  => __( 'Importe', 'convoca-members' ),
						'value' => number_format( $amount_cents / 100, 2, ',', '.' ) . ' €',
					),
					array(
						'name'  => __( 'Estado', 'convoca-members' ),
						'value' => get_post_meta( $pago->ID, '_convoca_status', true ),
					),
					array(
						'name'  => __( 'Método', 'convoca-members' ),
						'value' => get_post_meta( $pago->ID, '_convoca_method', true ),
					),
					array(
						'name'  => __( 'Fecha', 'convoca-members' ),
						'value' => $pago->post_date,
					),
				);

				$export_items[] = array(
					'group_id'          => 'convoca-payments',
					'group_label'       => __( 'Pagos', 'convoca-members' ) . ' ' . get_bloginfo( 'name' ),
					'group_description' => __( 'Historial de pagos realizados.', 'convoca-members' ),
					'item_id'           => "payment-{$pago->ID}",
					'data'              => $pago_data,
				);
			}

			// ── Inscriptions (search by member email) ──
			$member_email  = get_post_meta( $member_id, '_convoca_email', true );
			$inscripciones = get_posts(
				array(
					'post_type'      => 'inscripcion',
					'posts_per_page' => -1,
					'post_status'    => 'any',
					'meta_query'     => array(
						array(
							'key'   => '_convoca_email',
							'value' => $member_email,
						),
					),
				)
			);

			foreach ( $inscripciones as $inscripcion ) {
				$actividad_id    = get_post_meta( $inscripcion->ID, '_convoca_actividad_id', true );
				$actividad_title = $actividad_id ? get_the_title( $actividad_id ) : 'N/A';

				$insc_data = array(
					array(
						'name'  => __( 'Actividad', 'convoca-members' ),
						'value' => $actividad_title,
					),
					array(
						'name'  => __( 'Estado', 'convoca-members' ),
						'value' => get_post_meta( $inscripcion->ID, '_convoca_estado', true ),
					),
					array(
						'name'  => __( 'Fecha inscripción', 'convoca-members' ),
						'value' => $inscripcion->post_date,
					),
				);

				$export_items[] = array(
					'group_id'          => 'convoca-inscriptions',
					'group_label'       => __( 'Inscripciones', 'convoca-members' ) . ' ' . get_bloginfo( 'name' ),
					'group_description' => __( 'Inscripciones a actividades.', 'convoca-members' ),
					'item_id'           => "inscription-{$inscripcion->ID}",
					'data'              => $insc_data,
				);
			}

			// ── Volunteering hours ──
			$horas = get_posts(
				array(
					'post_type'      => 'registro_hora',
					'posts_per_page' => -1,
					'post_status'    => 'any',
					'meta_query'     => array(
						array(
							'key'   => '_convoca_member_id',
							'value' => $member_id,
						),
					),
				)
			);

			foreach ( $horas as $hora ) {
				$proyecto_id = get_post_meta( $hora->ID, '_convoca_proyecto_id', true );
				$hora_data   = array(
					array(
						'name'  => __( 'Fecha', 'convoca-members' ),
						'value' => get_post_meta( $hora->ID, '_convoca_fecha', true ),
					),
					array(
						'name'  => __( 'Horas', 'convoca-members' ),
						'value' => get_post_meta( $hora->ID, '_convoca_horas', true ),
					),
					array(
						'name'  => __( 'Proyecto', 'convoca-members' ),
						'value' => $proyecto_id ? get_the_title( $proyecto_id ) : '',
					),
					array(
						'name'  => __( 'Descripción', 'convoca-members' ),
						'value' => $hora->post_content,
					),
					array(
						'name'  => __( 'Estado', 'convoca-members' ),
						'value' => get_post_meta( $hora->ID, '_convoca_estado', true ),
					),
				);

				$export_items[] = array(
					'group_id'          => 'convoca-volunteering',
					'group_label'       => __( 'Horas de voluntariado ', 'convoca-members' ) . get_bloginfo( 'name' ),
					'group_description' => __( 'Registros de horas de voluntariado.', 'convoca-members' ),
					'item_id'           => "volunteer-hour-{$hora->ID}",
					'data'              => $hora_data,
				);
			}
		}

		return array(
			'data' => $export_items,
			'done' => true,
		);
	}

	/*
	────────────────────────────────────────────
	 * DATA ERASER (WordPress Privacy Tools)
	 * ────────────────────────────────────────────
	 */

	/**
	 * Register the Convoca data exporter.eraser.
	 *
	 * @param array $erasers
	 * @return array
	 * @param array<string, mixed> $erasers
	 * @return array<string, mixed>
	 */
	public static function register_eraser( array $erasers ): array {
		$erasers['convoca-members'] = array(
			'eraser_friendly_name' => __( 'Convoca — Datos de socio', 'convoca-members' ),
			'callback'             => array( self::class, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Erase or anonymize personal data for a given email address.
	 *
	 * Strategy:
	 * - Member profile: anonymize (replace PII with "[Eliminado]").
	 * - Payments: anonymize (keep records for fiscal compliance, remove PII).
	 * - Inscriptions: delete.
	 * - Volunteering hours: delete.
	 *
	 * @param string $email_address
	 * @param int    $page
	 * @return array
	 */
	/**
	 * Cuántos socios ACTIVOS no tienen consentimiento registrado (members#41).
	 *
	 * Medido en la demo el 15/10/2026: de 13 fichas, solo 6 tenían constancia. El consentimiento solo se
	 * podía registrar al darse de alta, así que la mitad del censo quedaba sin justificar y no había forma
	 * de saber quién faltaba.
	 *
	 * @return int Número de socios activos sin consentimiento.
	 */
	public static function contar_sin_consentimiento(): int {
		$sin = get_posts(
			array(
				'post_type'      => 'miembro',
				'post_status'    => array( 'publish', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'   => '_convoca_estado_miembro',
						'value' => 'activo',
					),
					array(
						'key'     => '_convoca_consent_timestamp',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		return count( $sin );
	}

	/**
	 * Lo que se enseña de un socio en materia de consentimiento (members#41). Una sola fuente para el
	 * listado, para que la fecha y la versión no se pinten de dos maneras distintas.
	 *
	 * @param int $member_id Ficha del socio.
	 * @return array{fecha:string,version:string,registrado:bool}
	 */
	public static function etiqueta_consentimiento( int $member_id ): array {
		$fecha   = (string) get_post_meta( $member_id, '_convoca_consent_timestamp', true );
		$version = (string) get_post_meta( $member_id, '_convoca_consent_version', true );

		return array(
			'fecha'      => $fecha,
			'version'    => $version,
			'registrado' => '' !== $fecha,
		);
	}

	/**
	 * Registra la solicitud de supresión de datos de un socio (members#42). Devuelve la fecha.
	 *
	 * Antes, quien quería ejercer el derecho de supresión tenía que escribir un correo y esperar a que
	 * alguien de la junta supiera dónde estaba la herramienta (Herramientas → Borrar datos personales).
	 * Ahora lo pide desde su panel, queda anotado en su ficha con su fecha y **la junta recibe aviso**.
	 *
	 * No borra nada por sí sola: la supresión la resuelve una persona con el borrador que ya existe. Pedirla
	 * no destruye datos, que es justo lo que la ley pide (se atiende, no se ejecuta sola).
	 *
	 * @param int $member_id Ficha del socio.
	 * @return string Fecha de la solicitud ('' si no se pudo registrar).
	 */
	public static function solicitar_supresion( int $member_id ): string {
		if ( $member_id <= 0 || ! get_post( $member_id ) ) {
			return '';
		}

		$ya = (string) get_post_meta( $member_id, '_convoca_supresion_solicitada', true );
		if ( '' !== $ya ) {
			return $ya; // Ya estaba pedida: no se duplica ni se vuelve a avisar.
		}

		$fecha = current_time( 'mysql' );
		update_post_meta( $member_id, '_convoca_supresion_solicitada', $fecha );
		delete_post_meta( $member_id, '_convoca_supresion_resuelta' );

		Logger::info( "Solicitud de supresión de datos del socio #{$member_id}", 'Members/GDPR', $member_id );

		self::avisar_solicitud_supresion( $member_id, $fecha );

		return $fecha;
	}

	/**
	 * Avisa a la junta por correo de que alguien ha pedido la supresión (members#42).
	 *
	 * @param int    $member_id Ficha del socio.
	 * @param string $fecha     Fecha de la solicitud.
	 */
	private static function avisar_solicitud_supresion( int $member_id, string $fecha ): void {
		$ajustes = get_option( 'convoca_members_settings', array() );
		$destino = (string) ( $ajustes['admin_email'] ?? '' );
		if ( '' === $destino ) {
			$destino = (string) get_option( 'admin_email' );
		}

		if ( '' === $destino || ! is_email( $destino ) ) {
			return;
		}

		$asunto = sprintf(
			/* translators: %s: site name. */
			__( '[%s] Solicitud de supresión de datos de un socio/a', 'convoca-members' ),
			get_bloginfo( 'name' )
		);

		wp_mail( $destino, $asunto, self::cuerpo_aviso_supresion( $member_id, $fecha ) );
	}

	/**
	 * El cuerpo del correo de aviso a la junta (members#42). Separado para poder comprobarlo.
	 *
	 * @param int    $member_id Ficha del socio.
	 * @param string $fecha     Fecha de la solicitud.
	 * @return string
	 */
	public static function cuerpo_aviso_supresion( int $member_id, string $fecha ): string {
		$socio = get_post( $member_id );

		$nombre = $socio ? $socio->post_title : '';
		$enlace = (string) get_edit_post_link( $member_id, '' );

		$lineas = array(
			sprintf(
				/* translators: 1: member name, 2: member id, 3: date. */
				__( 'El socio/a «%1$s» (ficha #%2$d) ha pedido la supresión de sus datos personales el %3$s.', 'convoca-members' ),
				$nombre,
				$member_id,
				$fecha
			),
			'',
			__( 'La baja NO borra nada: la supresión hay que resolverla con el borrador de datos personales.', 'convoca-members' ),
			'',
		);

		if ( '' !== $enlace ) {
			$lineas[] = sprintf(
				/* translators: %s: link to the member profile in the admin. */
				__( 'Ficha: %s', 'convoca-members' ),
				$enlace
			);
		}

		$lineas[] = sprintf(
			/* translators: %s: link to the personal data erasure tool. */
			__( 'Herramientas -> Borrar datos personales: %s', 'convoca-members' ),
			admin_url( 'tools.php?page=remove_personal_data' )
		);

		return implode( "\n", $lineas ) . "\n";
	}

	/**
	 * Marca la solicitud de supresión como resuelta (la llama el borrador cuando termina).
	 *
	 * @param int $member_id Ficha del socio.
	 */
	public static function marcar_supresion_resuelta( int $member_id ): void {
		if ( '' !== (string) get_post_meta( $member_id, '_convoca_supresion_solicitada', true ) ) {
			update_post_meta( $member_id, '_convoca_supresion_resuelta', current_time( 'mysql' ) );
		}
	}

	/**
	 * El estado de la privacidad del socio, para su panel y para la junta (members#42).
	 *
	 * @param int $member_id Ficha del socio.
	 * @return array{solicitada:string,resuelta:string,pendiente:bool,politica_version:string,consentimiento_fecha:string,consentimiento_version:string}
	 */
	public static function estado_privacidad( int $member_id ): array {
		$solicitada = (string) get_post_meta( $member_id, '_convoca_supresion_solicitada', true );
		$resuelta   = (string) get_post_meta( $member_id, '_convoca_supresion_resuelta', true );
		$consent    = self::etiqueta_consentimiento( $member_id );
		$ajustes    = get_option( 'convoca_members_settings', array() );

		return array(
			'solicitada'             => $solicitada,
			'resuelta'               => $resuelta,
			'pendiente'              => ( '' !== $solicitada && '' === $resuelta ),
			'politica_version'       => (string) ( $ajustes['rgpd_version'] ?? '1.0' ),
			'politica_url'           => (string) ( $ajustes['rgpd_url'] ?? '' ),
			'consentimiento_fecha'   => $consent['fecha'],
			'consentimiento_version' => $consent['version'],
		);
	}

	/**
	 * Cuántas solicitudes de supresión están sin resolver (para el aviso de la junta).
	 *
	 * @return int
	 */
	public static function contar_supresiones_pendientes(): int {
		$fichas = get_posts(
			array(
				'post_type'      => 'miembro',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'     => '_convoca_supresion_solicitada',
						'compare' => 'EXISTS',
					),
					array(
						'key'     => '_convoca_supresion_resuelta',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		return count( $fichas );
	}

	/**
	 * Los datos del socio para que se los pueda descargar (members#42).
	 *
	 * Se reutiliza el EXPORTADOR que ya existe (el que usa Herramientas → Exportar datos personales) y se le
	 * añade lo que él no mira: el consentimiento, la privacidad y cuándo se generó la copia. Que sea el mismo
	 * exportador es lo que garantiza que el socio reciba exactamente lo que la asociación guarda.
	 *
	 * @param int $member_id Ficha del socio.
	 * @return array
	 * @return array<string, mixed>
	 */
	public static function datos_para_descargar( int $member_id ): array {
		$email      = (string) get_post_meta( $member_id, '_convoca_email', true );
		$export     = '' !== $email ? self::export_personal_data( $email, 1 ) : array( 'data' => array() );
		$privacidad = self::estado_privacidad( $member_id );

		return array(
			'generado'      => current_time( 'mysql' ),
			'sitio'         => get_bloginfo( 'name' ),
			'privacidad'    => $privacidad,
			'datos'         => $export['data'] ?? array(),
		);
	}

	/**
	 * Borra la foto del documento de identidad: el adjunto se va de verdad (members#40).
	 *
	 * La lista de campos que anonimiza el borrador es toda de la ficha y no incluía `_convoca_foto_id`:
	 * el DNI en imagen se quedaba en la biblioteca de medios y el carné (`PDF_Card.php`) lo seguía
	 * insertando en el PDF. Un adjunto borrado no vuelve.
	 *
	 * @param int $member_id Ficha del socio.
	 * @return bool true si había foto y se ha borrado.
	 */
	public static function erase_identity_photo( int $member_id ): bool {
		$foto_id = (int) get_post_meta( $member_id, '_convoca_foto_id', true );

		if ( $foto_id <= 0 ) {
			return false;
		}

		wp_delete_attachment( $foto_id, true );
		update_post_meta( $member_id, '_convoca_foto_id', '[Eliminado]' );

		return true;
	}

	/**
	 * Metadatos de usuario con datos personales: se anonimizan, no se borran.
	 */
	private const CAMPOS_PII = array(
		'_convoca_email',
		'_convoca_dni',
		'_convoca_telefono',
		'_convoca_voluntario_direccion',
		'_convoca_shifts_direccion',
		'_convoca_shifts_dni',
		'_convoca_shifts_municipio',
		'_convoca_shifts_telefono',
		'_convoca_voluntario_tutor_nombre',
		'_convoca_voluntario_tutor_dni',
		'_convoca_voluntario_canal_contacto',
		'_convoca_voluntario_municipio',
		'_convoca_access_code',
		'_convoca_consent_ip',
		'_convoca_email_pendiente',
		'_convoca_iban',
	);

	/**
	 * Índices, tokens y vínculos: se borran porque no son datos de negocio.
	 */
	private const CAMPOS_BORRAR = array(
		'_convoca_member_id',
		'_convoca_dni_idx',
		'_convoca_email_token',
		'_convoca_email_token_exp',
		'_convoca_telefono_token',
		'_convoca_telefono_token_exp',
		'_convoca_checkin_token',
		'_convoca_password',
		'_convoca_nonce',
	);

	/**
	 * Borra los datos personales que viven en el USUARIO de WordPress (members#40). Devuelve cuántos.
	 *
	 * El alta copia el DNI y el teléfono al usuario (`Process_Member.php`) y el certificado de
	 * voluntariado los lee DE AHÍ (`PDF_Document.php:152`): anonimizando solo la ficha, el DNI
	 * sobrevivía y el documento seguía saliendo con él. Medido antes de este arreglo: **0 operaciones
	 * sobre metadatos de usuario**, y la cuenta seguía entrando con su rol de socia o voluntaria.
	 *
	 * Los roles que se retiran son SOLO los de este módulo: si la cuenta tuviera otros (administración,
	 * por ejemplo) no se tocan. La cuenta no se borra —eso es una decisión de producto— pero deja de
	 * ser la de un socio o un voluntario aprobado y no conserva ningún dato suyo.
	 *
	 * @param int $user_id Usuario de WordPress.
	 * @return int Número de datos borrados (campos + roles + marca de voluntariado).
	 */
	public static function erase_user_personal_data( int $user_id ): int {
		if ( $user_id <= 0 ) {
			return 0;
		}

		$campos = self::CAMPOS_PII;

		$borrados = 0;
		foreach ( $campos as $campo ) {
			if ( '' !== (string) get_user_meta( $user_id, $campo, true ) ) {
				update_user_meta( $user_id, $campo, '[Eliminado]' );
				++$borrados;
			}
		}

		// Índices, tokens y vínculos se borran; no se anonimizan porque no son datos de negocio.
		foreach ( self::CAMPOS_BORRAR as $campo ) {
			if ( '' !== (string) get_user_meta( $user_id, $campo, true ) ) {
				delete_user_meta( $user_id, $campo );
				++$borrados;
			}
		}

		$usuario = get_userdata( $user_id );
		if ( $usuario instanceof \WP_User ) {
			foreach ( array( Roles_Miembro::ROL_WP_SOCIO, Roles_Miembro::ROL_WP_VOLUNTARIO ) as $rol ) {
				if ( in_array( $rol, (array) $usuario->roles, true ) ) {
					$usuario->remove_role( $rol );
					++$borrados;
				}
			}
		}

		if ( '' !== (string) get_user_meta( $user_id, Admin_Voluntariado::META_APROBADO, true ) ) {
			update_user_meta( $user_id, Admin_Voluntariado::META_APROBADO, '-1' );
			++$borrados;
		}

		return $borrados;
	}

	/**
	 * Documentación del método.
	 *
	 * @return array<string, mixed>
	 */
	public static function erase_personal_data( string $email_address, int $page = 1 ): array {
		$items_removed  = 0;
		$items_retained = 0;
		$messages       = array();

		// Find member by email.
		$members = get_posts(
			array(
				'post_type'      => 'miembro',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'meta_query'     => array(
					array(
						'key'   => '_convoca_email',
						'value' => sanitize_email( $email_address ),
					),
				),
			)
		);

		foreach ( $members as $member ) {
			$member_id    = $member->ID;
			$member_email = get_post_meta( $member_id, '_convoca_email', true );

			Logger::info( "GDPR: Inicio de borrado de datos para socio ID: {$member_id}", 'Members/GDPR', $member_id );

			// ── Anonymize member profile ──
			$pii_fields = array(
				'_convoca_nombre',
				'_convoca_apellidos',
				'_convoca_email',
				'_convoca_telefono',
				'_convoca_whatsapp',
				'_convoca_dni',
				'_convoca_direccion',
				'_convoca_municipio',
				'_convoca_c_postal',
				'_convoca_provincia',
				'_convoca_fecha_nacimiento',
				'_convoca_cumpleanos',
				'_convoca_access_code',
				'_convoca_consent_ip',
				'_convoca_consent_text',
				'_convoca_tutor_nombre',
				'_convoca_tutor_dni',
				'_convoca_voluntario_direccion',
				'_convoca_shifts_direccion',
				'_convoca_factura_direccion',
				'_convoca_voluntario_tutor_nombre',
				'_convoca_voluntario_tutor_dni',
				'_convoca_voluntario_experiencia',
				'_convoca_voluntario_motivacion',
				'_convoca_voluntario_intereses',
				'_convoca_voluntario_disponibilidad',
				'_convoca_notas',
				'_convoca_observaciones',
				'_convoca_incidencias',
				'_convoca_nota_admin',
			);

			foreach ( $pii_fields as $field ) {
				update_post_meta( $member_id, $field, '[Eliminado]' );
			}

			// Índices, tokens, historiales y respuestas se borran por completo.
			foreach ( array(
				'_convoca_dni_idx',
				'_convoca_email_token',
				'_convoca_email_token_exp',
				'_convoca_email_pendiente',
				'_convoca_telefono_token',
				'_convoca_telefono_token_exp',
				'_convoca_telefono_verificado',
				'_convoca_checkin_token',
				'_convoca_password',
				'_convoca_nonce',
				'_convoca_ultimo_contacto',
				'_convoca_ultimo_contacto_email',
				'_convoca_ultimo_contacto_whatsapp',
				'_convoca_voluntariado_respuestas',
				'_convoca_voluntariado_entrevista',
				'_convoca_voluntariado_historial',
				'_convoca_voluntariado_baja_solicitada',
				'_convoca_voluntariado_desvinculacion',
				'_convoca_consent_timestamp',
				'_convoca_consent_version',
			) as $field ) {
				delete_post_meta( $member_id, $field );
			}

			// Update member title.
			wp_update_post(
				array(
					'ID'         => $member_id,
					'post_title' => 'Socio anonimizado #' . $member_id,
				)
			);

			// Baja real en la máquina de estados (es el meta que leen Member_Auth y el resto del plugin).
			\Convoca\Members\Estados::change( $member_id, 'baja', 'Supresión de datos GDPR', false );
			update_post_meta( $member_id, '_convoca_estado_miembro', 'baja' );
			// El historial que acaba de escribir el cambio de estado tampoco guarda nada: se borra.
			delete_post_meta( $member_id, '_convoca_historial' );
			// Compatibilidad con consumidores antiguos que aún leen el meta legacy.
			update_post_meta( $member_id, '_convoca_estado', 'baja' );
			update_post_meta( $member_id, '_convoca_gdpr_erased', current_time( 'mysql' ) );

			// Y si había pedido la supresión desde su panel, queda resuelta (members#42): la junta tiene que
			// poder ver que ya está hecha, o el aviso se queda encendido para siempre.
			self::marcar_supresion_resuelta( $member_id );

			++$items_removed;
			$messages[] = "Datos personales de socio #{$member_id} anonimizados.";

			// ── La foto del documento (members#40) ──
			if ( self::erase_identity_photo( $member_id ) ) {
				++$items_removed;
				$messages[] = 'Foto del documento de identidad eliminada.';
			}

			// ── El usuario de WordPress: ahí vive OTRA copia de los datos (members#40) ──
			$usuario_id = (int) get_post_meta( $member_id, '_convoca_user_id', true );
			if ( ! $usuario_id && ! empty( $member_email ) && '[Eliminado]' !== $member_email ) {
				$por_email  = get_user_by( 'email', $member_email );
				$usuario_id = $por_email ? (int) $por_email->ID : 0;
			}

			if ( $usuario_id ) {
				$borrados_usuario = self::erase_user_personal_data( $usuario_id );
				if ( $borrados_usuario > 0 ) {
					++$items_removed;
					$messages[] = "Usuario de WordPress #{$usuario_id}: {$borrados_usuario} datos personales borrados y roles retirados.";
				}
			}

			// La ficha no puede seguir apuntando a la cuenta (ni al contrario).
			delete_post_meta( $member_id, '_convoca_user_id' );

			// ── Anonymize payments (retain for fiscal compliance) ──
			$pagos = get_posts(
				array(
					'post_type'      => 'pago',
					'posts_per_page' => -1,
					'post_status'    => 'any',
					'meta_query'     => array(
						'relation' => 'AND',
						array(
							'key'   => '_convoca_origin',
							'value' => 'members',
						),
						array(
							'key'   => '_convoca_origin_id',
							'value' => $member_id,
						),
					),
				)
			);

			foreach ( $pagos as $pago ) {
				update_post_meta( $pago->ID, '_convoca_origin_id', 0 );
				update_post_meta( $pago->ID, '_convoca_product_desc', '[Eliminado]' );
				++$items_retained;
			}

			if ( ! empty( $pagos ) ) {
				$messages[] = count( $pagos ) . ' pago(s) anonimizado(s) (retenidos por obligación fiscal).';
			}

			// ── Delete inscriptions (search by member email) ──
			if ( ! empty( $member_email ) && $member_email !== '[Eliminado]' ) {
				$inscripciones = get_posts(
					array(
						'post_type'      => 'inscripcion',
						'posts_per_page' => -1,
						'post_status'    => 'any',
						'meta_query'     => array(
							array(
								'key'   => '_convoca_email',
								'value' => $member_email,
							),
						),
					)
				);

				foreach ( $inscripciones as $inscripcion ) {
					wp_delete_post( $inscripcion->ID, true );
					++$items_removed;
				}

				if ( ! empty( $inscripciones ) ) {
					$messages[] = count( $inscripciones ) . ' inscripción(es) eliminada(s).';
				}
			}

			// ── Delete volunteering hours ──
			$horas = get_posts(
				array(
					'post_type'      => 'registro_hora',
					'posts_per_page' => -1,
					'post_status'    => 'any',
					'meta_query'     => array(
						array(
							'key'   => '_convoca_member_id',
							'value' => $member_id,
						),
					),
				)
			);

			foreach ( $horas as $hora ) {
				wp_delete_post( $hora->ID, true );
				++$items_removed;
			}

			if ( ! empty( $horas ) ) {
				$messages[] = count( $horas ) . ' registro(s) de horas eliminado(s).';
			}

			Logger::info( "GDPR: Borrado completado para socio ID: {$member_id}. Eliminados: {$items_removed}, Retenidos: {$items_retained}", 'Members/GDPR', $member_id );
		}

		return array(
			'items_removed'  => $items_removed,
			'items_retained' => $items_retained,
			'messages'       => $messages,
			'done'           => true,
		);
	}
}
