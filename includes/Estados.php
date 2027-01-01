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
 * State machine for member status with audit logging.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Estados {


	/** Valid states. */
	public const STATES = array(
		'pendiente_documentacion',
		'pendiente_pago',
		'activo',
		'suspendido',
		'baja_solicitada',
		'baja',
	);

	/**
	 * Valores guardados en instalaciones antiguas que se leen como un estado válido.
	 *
	 * El censo de producción trae fichas con `pendiente` a secas, que no está en la máquina de estados:
	 * el desplegable «Cambiar estado» salía vacío y el cambio respondía «Estado no válido.» (members#228).
	 * Se normaliza al leer (ficha, insignia, transiciones) y la migración 2.16.62 deja el censo limpio.
	 *
	 * @var array<string, string>
	 */
	public const ESTADOS_LEGADOS = array(
		'pendiente' => 'pendiente_documentacion',
	);

	/**
	 * Traduce un valor guardado a su estado válido (o lo devuelve tal cual si ya lo es).
	 *
	 * @param string $estado Valor guardado.
	 * @return string Estado de `Estados::STATES` o el valor original si es desconocido.
	 */
	public static function normalizar( string $estado ): string {
		$estado = trim( $estado );
		return self::ESTADOS_LEGADOS[ $estado ] ?? $estado;
	}

	/**
	 * Categoría de marcador a la que va un estado (barra de contadores y widget del Escritorio).
	 *
	 * @param string $estado Valor guardado.
	 * @return string `activo`, `pendiente`, `baja` u `otro`.
	 */
	public static function categoria( string $estado ): string {
		$estado = self::normalizar( $estado );

		if ( 'activo' === $estado ) {
			return 'activo';
		}
		if ( in_array( $estado, array( 'pendiente_documentacion', 'pendiente_pago' ), true ) ) {
			return 'pendiente';
		}
		if ( 'baja' === $estado ) {
			return 'baja';
		}
		return 'otro';
	}

	/** Allowed transitions: from => [ to, to, … ] */
	public const TRANSITIONS = array(
		'pendiente_documentacion' => array( 'pendiente_pago', 'activo', 'baja' ),
		'pendiente_pago'          => array( 'activo', 'suspendido', 'baja' ),
		'activo'                  => array( 'suspendido', 'baja_solicitada', 'baja', 'pendiente_documentacion' ),
		'suspendido'              => array( 'activo', 'baja_solicitada', 'baja' ),
		'baja_solicitada'         => array( 'baja', 'activo' ),  // Admin can reactivate or confirm baja.
		// Re-entry: voluntario o cuota (formulario) o reactivación directa admin/pago.
		'baja'                    => array( 'pendiente_documentacion', 'pendiente_pago', 'activo' ),
	);

	/**
	 * ¿La transición está permitida por la máquina de estados?
	 *
	 * @param string $desde Estado actual.
	 * @param string $hasta Estado destino.
	 * @return bool
	 */
	public static function permite( string $desde, string $hasta ): bool {
		$desde = self::normalizar( $desde );
		return in_array( $hasta, self::TRANSITIONS[ $desde ] ?? array(), true );
	}

	/**
	 * Human-readable labels.
	 *
	 * @return array<string, string>
	 */
	public static function labels(): array {
		return array(
			'pendiente_documentacion' => __( 'Pendiente documentación', 'convoca-members' ),
			'pendiente_pago'          => __( 'Pendiente pago', 'convoca-members' ),
			'activo'                  => __( 'Activo', 'convoca-members' ),
			'suspendido'              => __( 'Suspendido', 'convoca-members' ),
			'baja_solicitada'         => __( 'Baja solicitada', 'convoca-members' ),
			'baja'                    => __( 'Baja', 'convoca-members' ),
		);
	}

	public static function etiqueta( string $estado ): string {
		$estado = self::normalizar( $estado );
		return self::labels()[ $estado ] ?? $estado;
	}

	/** Badge CSS classes (matching theme). */
	public const BADGE_CLASSES = array(
		'pendiente_documentacion' => 'convoca-badge convoca-badge--pending',
		'pendiente_pago'          => 'convoca-badge convoca-badge--pending',
		'activo'                  => 'convoca-badge convoca-badge--confirmed',
		'suspendido'              => 'convoca-badge convoca-badge--waitlist',
		'baja_solicitada'         => 'convoca-badge convoca-badge--warning',
		'baja'                    => 'convoca-badge convoca-badge--pending',
	);

	public function __construct() {
		// Listen for state changes to trigger emails.
		add_action( 'convoca_members_estado_changed', array( $this, 'on_state_change' ), 10, 3 );
	}

	/**
	 * Change a member's state with validation.
	 *
	 * @param int    $post_id  Miembro post ID.
	 * @param string $nuevo    Target state.
	 * @param string $note     Optional note for the audit log.
	 * @return bool|\WP_Error
	 */
	public static function change( int $post_id, string $nuevo, string $note = '', bool $notificar = true ): bool|\WP_Error {
		// Prevenir cambios de estado concurrentes con lock atómico en BD (Utils::acquire_lock).
		$lock_key = "convoca_state_change_{$post_id}";
		if ( ! \Convoca\Core\Utils::acquire_lock( $lock_key, 10 ) ) {
			\Convoca\Core\Logger::warning(
				"Intento de cambio de estado concurrente bloqueado para miembro #$post_id",
				'Members/Estados',
				$post_id
			);
			return new \WP_Error( 'concurrent_change', __( 'Ya hay un cambio de estado en proceso para este miembro.', 'convoca-members' ) );
		}

		$release = static function () use ( $lock_key ): void {
			\Convoca\Core\Utils::release_lock( $lock_key );
		};

		if ( ! in_array( $nuevo, self::STATES, true ) ) {
			$release();
			return new \WP_Error( 'invalid_state', __( 'Estado no válido.', 'convoca-members' ) );
		}

		$old_raw = get_post_meta( $post_id, '_convoca_estado_miembro', true );
		$old     = self::normalizar( (string) $old_raw );

		if ( $old === $nuevo ) {
			self::limpiar_legado( $post_id, $old, (string) $old_raw );
			$release();
			return true; // No-op if already in that state and state was set.
		}

		$error = self::error_de_transicion( $old, $nuevo );
		if ( null !== $error ) {
			$release();
			return $error;
		}

		$old_log = ! empty( $old ) ? $old : 'NUEVO';

		// Save new state.
		update_post_meta( $post_id, '_convoca_estado_miembro', $nuevo );
		Listado_Cache::invalidar();

		// Record timestamp for pending payment state (for cron reminders).
		if ( $nuevo === 'pendiente_pago' ) {
			update_post_meta( $post_id, '_convoca_fecha_pendiente_pago', current_time( 'mysql' ) );
		}

		// Audit log.
		self::log( $post_id, $old, $nuevo, $note );

		// Release lock.
		$release();

		/**
		 * Fires after a member's state has changed.
		 *
		 * @param int    $post_id  Post ID.
		 * @param string $nuevo      New state.
		 * @param string $old      Previous state.
		 */
		if ( $notificar ) {
			\Convoca\Core\Utils::do_action( 'convoca_members_estado_changed', 'convoca_estado_changed', $post_id, $nuevo, $old );
		}

		return true;
	}

	/**
	 * Mismo estado, pero guardado con un valor legado: se deja el censo limpio al pasar por aquí.
	 *
	 * @param int    $post_id  Miembro post ID.
	 * @param string $old      Estado normalizado.
	 * @param string $old_raw  Valor tal cual estaba guardado.
	 */
	private static function limpiar_legado( int $post_id, string $old, string $old_raw ): void {
		if ( $old_raw !== $old && '' !== $old_raw ) {
			update_post_meta( $post_id, '_convoca_estado_miembro', $old );
		}
	}

	/**
	 * Error de transición no permitida, o null si la transición se permite (o es el primer estado).
	 *
	 * @param string $old   Estado actual normalizado.
	 * @param string $nuevo Estado destino.
	 */
	private static function error_de_transicion( string $old, string $nuevo ): ?\WP_Error {
		if ( empty( $old ) ) {
			return null;
		}
		$allowed = self::TRANSITIONS[ $old ] ?? array();
		if ( in_array( $nuevo, $allowed, true ) ) {
			return null;
		}
		return new \WP_Error(
			'invalid_transition',
			sprintf(
				/* translators: %1$s: current state, %2$s: target state */
				__( 'Transición no permitida: %1$s → %2$s', 'convoca-members' ),
				self::labels()[ $old ] ?? $old,
				self::labels()[ $nuevo ] ?? $nuevo
			)
		);
	}

	private static function log( int $post_id, string $old, string $nuevo, string $note ): void {
		$history   = get_post_meta( $post_id, '_convoca_historial', true );
		$history   = is_array( $history ) ? $history : array();
		$history[] = array(
			'de'      => $old,
			'a'       => $nuevo,
			'fecha'   => current_time( 'mysql' ),
			'usuario' => get_current_user_id(),
			'nota'    => $note,
		);
		update_post_meta( $post_id, '_convoca_historial', $history );

		// Also write to the members audit log table.
		\Convoca\Core\Logger::info(
			sprintf(
				'Estado: %s → %s. %s',
				self::labels()[ $old ] ?? $old ?: 'NUEVO',
				self::labels()[ $nuevo ] ?? $nuevo,
				$note ? "Nota: $note" : ''
			),
			'Members/Estados',
			$post_id
		);
	}

	/**
	 * Deja una nota en el historial sin cambiar el estado.
	 *
	 * Sirve para operaciones que no cambian de estado pero deben quedar auditadas (una importación
	 * CSV de una ficha que ya estaba activa). No dispara los correos del cambio de estado.
	 *
	 * @param int    $post_id Miembro.
	 * @param string $nota    Nota.
	 * @return void
	 */
	public static function registrar_nota( int $post_id, string $nota ): void {
		$estado = (string) get_post_meta( $post_id, '_convoca_estado_miembro', true );
		$estado = '' !== $estado ? $estado : 'NUEVO';

		self::log( $post_id, $estado, $estado, $nota );
	}

	/**
	 * Trigger emails on state change.
	 */
	public function on_state_change( int $post_id, string $nuevo, string $old ): void {
		switch ( $nuevo ) {
			case 'activo':
				/**
				 * Permite silenciar la bienvenida sin salirse de la máquina de estados.
				 *
				 * La importación CSV la apaga cuando la casilla no está marcada (members#109).
				 *
				 * @param bool   $enviar Si se envía la bienvenida.
				 * @param int    $post_id Miembro.
				 * @param string $nuevo   Estado nuevo.
				 * @param string $old     Estado anterior.
				 */
				if ( apply_filters( 'convoca_members_enviar_bienvenida', true, $post_id, $nuevo, $old ) ) {
					\Convoca\Core\Utils::do_action( 'convoca_members_email_bienvenida', 'convoca_email_bienvenida', $post_id );
				}
				break;
			case 'pendiente_pago':
				\Convoca\Core\Utils::do_action( 'convoca_members_email_recordatorio_pago', 'convoca_email_recordatorio_pago', $post_id );
				break;
		}
	}

	/**
	 * Get the audit history for a member.
	 *
	 * @return array<array{de:string, a:string, fecha:string, usuario:int, nota:string}>
	 */
	public static function get_history( int $post_id ): array {
		$history = get_post_meta( $post_id, '_convoca_historial', true );
		return is_array( $history ) ? $history : array();
	}

	/**
	 * Get badge HTML for a state.
	 */
	public static function badge_html( string $state ): string {
		$state = self::normalizar( $state );
		$class = self::BADGE_CLASSES[ $state ] ?? 'convoca-badge';
		$label = self::labels()[ $state ] ?? $state;
		return '<span class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</span>';
	}
}
