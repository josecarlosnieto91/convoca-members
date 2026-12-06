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
 * Centralized manager for volunteering hours.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Hours_Manager {


	/**
	 * Validate hour record data.
	 *
	 * @param array $data Data to validate.
	 * @return bool|\WP_Error True if valid, WP_Error otherwise.
	 * @param array<string, mixed> $data
	 */
	public static function validate_hours_data( array $data, bool $proyecto_opcional = false ): bool|\WP_Error {
		if ( empty( $data['miembro_id'] ) ) {
			return new \WP_Error( 'missing_miembro', __( 'Debes seleccionar un socio.', 'convoca-members' ) );
		}
		if ( empty( $data['fecha'] ) ) {
			return new \WP_Error( 'missing_fecha', __( 'La fecha es obligatoria.', 'convoca-members' ) );
		}
		if ( empty( $data['horas'] ) || (float) $data['horas'] <= 0 ) {
			return new \WP_Error( 'invalid_horas', __( 'El número de horas debe ser mayor que cero.', 'convoca-members' ) );
		}
		// members#37: para las horas que apunta el propio voluntario el proyecto es OPCIONAL.
		//
		// Hay trabajo voluntario que no es de ningún proyecto —repartir carteles, llevar la contabilidad,
		// arreglar el local— y exigir proyecto dejaba esas horas fuera: no se podían apuntar, así que el
		// certificado y los niveles salían cortos. La JD, en su pantalla, sigue exigiéndolo (su libro tiene
		// que cuadrar por proyectos).
		if ( ! $proyecto_opcional && empty( $data['proyecto_id'] ) ) {
			return new \WP_Error( 'missing_proyecto', __( 'Debes seleccionar un proyecto.', 'convoca-members' ) );
		}
		if ( empty( $data['tareas'] ) ) {
			return new \WP_Error( 'missing_tareas', __( 'Debes describir las tareas realizadas.', 'convoca-members' ) );
		}

		// Validate proyecto_id: si viene, tiene que ser un proyecto de verdad.
		if ( ! empty( $data['proyecto_id'] ) ) {
			$proyecto = get_post( (int) $data['proyecto_id'] );
		} else {
			$proyecto = null;
		}
		if ( ! empty( $data['proyecto_id'] ) && ( ! $proyecto || 'proyecto' !== $proyecto->post_type ) ) {
			return new \WP_Error( 'invalid_proyecto', __( 'El proyecto seleccionado no es válido.', 'convoca-members' ) );
		}

		return true;
	}

	/**
	 * Save or update an hour record.
	 *
	 * @param array $data     Data to save.
	 * @param bool  $is_admin Whether the save is from admin context.
	 * @return int|\WP_Error  Post ID on success, WP_Error on failure.
	 * @param array<string, mixed> $data
	 */
	public static function save_hours_record( array $data, bool $is_admin = false ): int|\WP_Error {
		// El socio puede apuntar horas sin proyecto; la JD no (members#37).
		$validation = self::validate_hours_data( $data, ! $is_admin );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$record_id    = isset( $data['id'] ) ? (int) $data['id'] : 0;
		$miembro_id   = (int) $data['miembro_id'];
		$fecha        = sanitize_text_field( $data['fecha'] );
		$horas        = (float) $data['horas'];
		$proyecto_id  = (int) $data['proyecto_id'];
		$actividad_id = isset( $data['actividad_id'] ) ? (int) $data['actividad_id'] : 0;
		$tareas       = sanitize_textarea_field( $data['tareas'] );
		$descripcion  = isset( $data['descripcion'] ) ? sanitize_textarea_field( $data['descripcion'] ) : '';
		$estado       = $is_admin && isset( $data['estado'] ) ? sanitize_text_field( $data['estado'] ) : 'pendiente';
		$nota_admin   = isset( $data['nota_admin'] ) ? sanitize_textarea_field( $data['nota_admin'] ) : '';

		$post_title = sprintf(
			/* translators: 1: member ID, 2: date, 3: hours */            __( 'Registro Socio %1$d — %2$s — %3$gh', 'convoca-members' ),
			$miembro_id,
			$fecha,
			$horas
		);

		$post_data = array(
			'post_type'    => 'registro_hora',
			'post_title'   => $post_title,
			'post_content' => $descripcion,
			'post_status'  => 'publish',
		);

		if ( $record_id ) {
			// Solo se actualiza un registro de horas: con un ID cualquiera, un monitor convertía
			// una página, una ficha o un pago en `registro_hora` y se perdía lo que hubiera
			// (auditoría 2026-12, members#183).
			$existente = get_post( $record_id );

			if ( ! $existente || 'registro_hora' !== $existente->post_type ) {
				return new \WP_Error(
					'convoca_horas_registro_invalido',
					__( 'Ese registro de horas no existe.', 'convoca-members' )
				);
			}

			$post_data['ID'] = $record_id;
			$old_status      = get_post_meta( $record_id, '_convoca_estado', true );
			$post_id         = wp_update_post( $post_data, true );
		} else {
			$post_id    = wp_insert_post( $post_data, true );
			$old_status = '';
		}

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, '_convoca_member_id', $miembro_id );

		// El vínculo canónico ficha → cuenta, copiado al registro: sin él, cada aprobación tenía
		// que adivinar al voluntario por el correo y una ficha con otro correo se saltaba la regla
		// de no autoaprobar (members#188).
		$usuario_id = (int) get_post_meta( $miembro_id, '_convoca_user_id', true );
		if ( $usuario_id > 0 ) {
			update_post_meta( $post_id, '_convoca_usuario_id', $usuario_id );
		}
		update_post_meta( $post_id, '_convoca_fecha', $fecha );
		update_post_meta( $post_id, '_convoca_horas', $horas );
		update_post_meta( $post_id, '_convoca_proyecto_id', $proyecto_id );
		update_post_meta( $post_id, '_convoca_tareas', substr( $tareas, 0, 500 ) );

		if ( $actividad_id ) {
			update_post_meta( $post_id, '_convoca_actividad_id', $actividad_id );
		} else {
			delete_post_meta( $post_id, '_convoca_actividad_id' );
		}

		if ( $is_admin ) {
			update_post_meta( $post_id, '_convoca_nota_admin', $nota_admin );
		}

		// Handle state changes.
		if ( $estado !== $old_status ) {
			self::process_approval( $post_id, $estado, get_current_user_id() );
		}

		// Horas apuntadas por el socio: la junta tiene que enterarse para aprobarlas. Sin este aviso, la
		// solicitud espera a que alguien se acuerde de mirar la pantalla (petición de JC, 16/10/2026).
		// Sin permiso de gestión el estado es siempre `pendiente` (arriba), así que solo queda
		// comprobar que el registro es nuevo.
		if ( ! $is_admin && '' === (string) $old_status ) {
			self::avisar_horas_pendientes( $miembro_id, $horas, $fecha, $post_id );
		}

		return $post_id;
	}

	/**
	 * Process approval or rejection of an hour record.
	 *
	 * @param int    $record_id  The record ID.
	 * @param string $new_status New status ('pendiente', 'aprobada', 'rechazada').
	 * @param int    $admin_id   The admin user ID performing the action.
	 * @return bool
	 */
	/**
	 * Avisa de que hay horas esperando aprobación.
	 *
	 * Va al correo del responsable del programa de voluntariado si está configurado, y si no al de
	 * administración (así, quien no toque nada sigue recibiendo el aviso donde ya recibe los demás).
	 *
	 * @param int    $miembro_id ID de la ficha.
	 * @param float  $horas      Horas apuntadas.
	 * @param string $fecha      Fecha del servicio.
	 * @param int    $registro   ID del registro de horas.
	 */
	public static function avisar_horas_pendientes( int $miembro_id, float $horas, string $fecha, int $registro ): void {
		$ajustes = (array) get_option( 'convoca_members_settings', array() );
		$destino = sanitize_email( $ajustes['voluntariado_email'] ?? '' );
		if ( '' === $destino ) {
			$destino = sanitize_email( $ajustes['admin_email'] ?? '' );
		}
		if ( '' === $destino ) {
			$destino = sanitize_email( (string) get_option( 'admin_email' ) );
		}
		if ( '' === $destino ) {
			return;
		}

		// El texto vive en la plantilla editable (`voluntariado_horas_pendientes`): antes estaba aquí, en
		// duro, y no había forma de cambiarlo sin tocar código. La dirección la sigue decidiendo el
		// ajuste, que eso sí es configuración del sitio.
		\Convoca\Core\Utils::do_action(
			'convoca_members_email_voluntariado_horas_pendientes',
			'',
			$miembro_id,
			number_format_i18n( $horas, 1 ),
			\Convoca\Members\Circuito_Voluntariado::fecha_legible( $fecha ),
			$destino
		);
	}

	public static function process_approval( int $record_id, string|bool $new_status, int $admin_id ): bool {
		// Normalize bool values: true → 'aprobada', false → 'rechazada'.
		if ( is_bool( $new_status ) ) {
			$new_status = $new_status ? 'aprobada' : 'rechazada';
		}

		$miembro_id = (int) get_post_meta( $record_id, '_convoca_member_id', true );
		if ( ! $miembro_id ) {
			return false;
		}

		$old_status = get_post_meta( $record_id, '_convoca_estado', true );
		if ( $old_status === $new_status ) {
			return true;
		}

		// Transición atómica condicional: solo el primer hilo que cambie el estado dispara el hook.
		global $wpdb;
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_value = %s
                 WHERE post_id = %d AND meta_key = '_convoca_estado' AND meta_value != %s",
				$new_status,
				$record_id,
				$new_status
			)
		);

		if ( ! $updated ) {
			// Puede que la meta no exista aún (registros antiguos sin meta explícita):
			// insertarla solo si no existe (otro hilo pudo crearla ya).
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_convoca_estado'",
					$record_id
				)
			);
			if ( ! $exists ) {
				$wpdb->insert(
					$wpdb->postmeta,
					array(
						'post_id'    => $record_id,
						'meta_key'   => '_convoca_estado',
						'meta_value' => $new_status,
					),
					array( '%d', '%s', '%s' )
				);
			} else {
				// Ya estaba en el estado objetivo (otro hilo) → no repetir el hook.
				return true;
			}
		}

		update_post_meta( $record_id, '_convoca_aprobada_por', $admin_id );

		if ( $new_status === 'aprobada' ) {
			do_action( 'convoca_members_hora_aprobada', $record_id, $miembro_id );
		} elseif ( $new_status === 'rechazada' ) {
			do_action( 'convoca_members_hora_rechazada', $record_id, $miembro_id );
		}

		return true;
	}
}
