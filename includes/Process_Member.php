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
 * Member registration processing logic.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

use Convoca\Core\Logger;
use Convoca\Core\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Process_Member {


	/**
	 * Qué hacer con la cuenta de WordPress de un miembro.
	 *
	 * Las entradas van explícitas (y el resultado es un literal) para poder probar la
	 * decisión sin WordPress de por medio: es lo que faltaba cuando el alta fallaba.
	 *
	 * @param string $email          Correo del miembro.
	 * @param int    $linked_user_id Usuario ya enlazado en el meta del miembro (0 si no hay).
	 * @param bool   $linked_exists  Si ese usuario existe de verdad.
	 * @param int    $email_user_id  Usuario que YA usa ese correo (0 si ninguno).
	 * @param bool   $email_user_gestiona Si ese usuario tiene capacidades de gestión.
	 * @param int    $email_user_miembro  Ficha a la que ya está enlazado (0 si ninguna).
	 * @return string 'reuse_linked' | 'link_by_email' | 'create' | 'conflict'
	 */
	public static function plan_user_account( string $email, int $linked_user_id, bool $linked_exists, int $email_user_id, bool $email_user_gestiona = false, int $email_user_miembro = 0 ): string {
		if ( $linked_user_id > 0 && $linked_exists ) {
			return 'reuse_linked';
		}

		// El correo ya pertenece a un usuario del sitio: se ENLAZA ese. Antes se intentaba
		// crear igual, `wp_create_user` devolvía «Sorry, that email address is already used!»,
		// el reintento usaba el MISMO correo y volvía a fallar: el socio quedaba de alta pero
		// sin cuenta y el log se llenaba de dos ERROR por intento.
		//
		// Pero no a cualquiera: enlazar por correo una cuenta con capacidad de gestión (o ya
		// enlazada a otra ficha) permitía que un alta anónima con ese correo sobrescribiera su
		// `_convoca_member_id` y le mostrara la ficha ajena (members#192).
		if ( $email_user_id > 0 ) {
			if ( $email_user_gestiona || ( $email_user_miembro > 0 && $email_user_miembro !== $linked_user_id ) ) {
				return 'conflict';
			}

			return 'link_by_email';
		}

		return 'create';
	}

	/**
	 * ¿La cuenta tiene algún rol o capacidad de gestión, no solo de socio?
	 *
	 * Antes solo se miraba `manage_options`: un editor, autor o monitor sin esa capacidad pasaba
	 * como cuenta normal y el alta anónima se la enlazaba con solo escribir su correo (H-190).
	 *
	 * @param int $user_id Usuario.
	 * @return bool
	 */
	private static function usuario_gestiona( int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}

		foreach ( array( 'manage_options', 'edit_posts', 'edit_users', 'edit_pages', 'manage_categories' ) as $cap ) {
			if ( user_can( $user_id, $cap ) ) {
				return true;
			}
		}

		$usuario = get_userdata( $user_id );
		if ( $usuario instanceof \WP_User ) {
			$roles = array_values( array_diff( (array) $usuario->roles, array( 'subscriber' ) ) );
			if ( ! empty( $roles ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Enlaza un usuario de WordPress con un miembro, en los dos sentidos.
	 *
	 * Va en los dos sentidos a propósito: si solo se guardara uno, media aplicación
	 * encontraría el vínculo y la otra media no.
	 *
	 * @param int $user_id   ID del usuario.
	 * @param int $member_id ID del miembro.
	 * @return void
	 */
	public static function link_user_to_member( int $user_id, int $member_id ): void {
		update_post_meta( $member_id, '_convoca_user_id', $user_id );
		update_user_meta( $user_id, '_convoca_member_id', $member_id );
	}

	/**
	 * Ensure a WP user exists for a member, generate credentials if new, and return them.
	 *
	 * @param int $member_id Member CPT post ID.
	 * @return array{user_id: int, username: string, password: string, is_new: bool}
	 */
	public static function ensure_wp_user( int $member_id ): array {
		$member = get_post( $member_id );
		$email  = get_post_meta( $member_id, '_convoca_email', true );
		$nombre = $member ? $member->post_title : 'Miembro';

		// Check if WP user already exists via meta link.
		$existing_user_id = (int) get_post_meta( $member_id, '_convoca_user_id', true );
		$email_user       = ( '' !== (string) $email ) ? get_user_by( 'email', $email ) : false;
		$email_user_id    = $email_user ? (int) $email_user->ID : 0;

		$plan = self::plan_user_account(
			(string) $email,
			$existing_user_id,
			$existing_user_id > 0 && (bool) get_userdata( $existing_user_id ),
			$email_user_id,
			self::usuario_gestiona( $email_user_id ),
			$email_user_id > 0 ? (int) get_user_meta( $email_user_id, '_convoca_member_id', true ) : 0
		);

		if ( 'conflict' === $plan ) {
			// El correo es de una cuenta con permisos o ya vinculada: NO se toca. Se avisa y la
			// ficha queda sin cuenta hasta que alguien la enlace a mano (members#192).
			Logger::warning(
				"Alta de la ficha #{$member_id}: el correo ya pertenece a una cuenta con permisos o ya vinculada. No se enlaza.",
				'Members'
			);
			update_post_meta( $member_id, '_convoca_incidencia_cuenta', __( 'El correo pertenece a una cuenta de gestión o ya vinculada a otra ficha. Enlazar a mano tras comprobar la identidad.', 'convoca-members' ) );

			return array(
				'user_id'  => 0,
				'username' => '',
				'password' => '',
				'is_new'   => false,
			);
		}

		if ( 'link_by_email' === $plan ) {
			// El correo ya es de un usuario del sitio: se enlaza ese, no se crea otro.
			self::link_user_to_member( $email_user_id, $member_id );

			return array(
				'user_id'  => $email_user_id,
				'username' => ( $u1 = get_userdata( $email_user_id ) ) instanceof \WP_User ? $u1->user_login : '',
				'password' => '',
				'is_new'   => false,
			);
		}

		if ( 'reuse_linked' === $plan ) {
			// User exists — generate new password and send.
			$new_password = wp_generate_password( 12, false );
			wp_set_password( $new_password, $existing_user_id );
			return array(
				'user_id'  => $existing_user_id,
				'username' => ( $u2 = get_userdata( $existing_user_id ) ) instanceof \WP_User ? $u2->user_login : '',
				'password' => $new_password,
				'is_new'   => false,
			);
		}

		// Create new WP user.
		$base_username = sanitize_user( current( explode( '@', $email ) ), true );
		$username      = $base_username;
		$suffix        = 1;
		while ( username_exists( $username ) ) {
			$username = $base_username . $suffix;
			++$suffix;
		}

		$password = wp_generate_password( 12, false );
		$user_id  = wp_create_user( $username, $password, $email );

		if ( is_wp_error( $user_id ) ) {
			Logger::error( "Error al crear usuario WP para miembro #{$member_id}: " . $user_id->get_error_message(), 'Members' );
			// Fallback: try with a more unique username.
			$username = $base_username . '_' . $member_id;
			$user_id  = wp_create_user( $username, $password, $email );
			if ( is_wp_error( $user_id ) ) {
				Logger::error( "Error fatal al crear usuario WP para miembro #{$member_id}", 'Members' );
				return array(
					'user_id'  => 0,
					'username' => '',
					'password' => '',
					'is_new'   => false,
				);
			}
		}

		// Update user info.
		wp_update_user(
			array(
				'ID'           => $user_id,
				'first_name'   => $nombre,
				'display_name' => $nombre,
			)
		);

		// Link WP user to member.
		update_post_meta( $member_id, '_convoca_user_id', $user_id );
		update_user_meta( $user_id, '_convoca_member_id', $member_id );

		// Copy member data to user meta. El DNI se cifra en el usuario y deja su índice.
		update_user_meta( $user_id, '_convoca_email', $email );
		Datos_Socio::guardar_dni_usuario( $user_id, (string) Datos_Socio::leer_meta( $member_id, 'dni' ) );
		update_user_meta( $user_id, '_convoca_telefono', get_post_meta( $member_id, '_convoca_telefono', true ) );

		// La marca de voluntariado del alta es una SOLICITUD, no un dato decorativo: la asociación la
		// revisa en «Voluntarios → Solicitudes Pendientes», que lista los usuarios con
		// `_convoca_voluntario_aprobado = 0`. Si la marca se quedaba solo en la ficha del socio, el
		// compromiso no llegaba a ninguna parte y nadie lo veía. No se toca si ya está aprobado (1) o
		// revocado (-1).
		if ( '1' === (string) get_post_meta( $member_id, '_convoca_es_voluntario', true )
			&& '' === (string) get_user_meta( $user_id, \Convoca\Members\Admin_Voluntariado::META_APROBADO, true ) ) {
			update_user_meta( $user_id, \Convoca\Members\Admin_Voluntariado::META_APROBADO, '0' );
		}

		Logger::info( "Usuario WP creado para miembro #{$member_id}: {$username}", 'Members', $member_id );

		return array(
			'user_id'  => $user_id,
			'username' => $username,
			'password' => $password,
			'is_new'   => true,
		);
	}

	/**
	 * Send credentials email to a member via Email_Manager template.
	 *
	 * @param int    $member_id Member CPT post ID.
	 * @param string $username  WP username.
	 * @param string $password  Plain-text password.
	 */
	public static function send_credentials_email( int $member_id, string $username, string $password ): void {
		$email = get_post_meta( $member_id, '_convoca_email', true );

		if ( ! $email || ! is_email( $email ) ) {
			Logger::warning( "No se pueden enviar credenciales: email inválido para miembro #{$member_id}", 'Members' );
			return;
		}

		// Send via Email_Manager template (customizable in admin).
		$email_manager = new Email_Manager();
		$email_manager->send_credenciales(
			$member_id,
			array(
				'{usuario}'   => $username,
				'{password}'  => $password,
				'{login_url}' => \Convoca\Core\Email_Links::panel(),
			)
		);

		update_post_meta( $member_id, '_convoca_credenciales_enviadas', current_time( 'mysql' ) );
		Logger::info( "Credenciales enviadas a {$email} para miembro #{$member_id}", 'Members', $member_id );
	}

	/**
	 * Process a member registration request.
	 *
	 * @param array $data  Sanitized input data.
	 * @param array $files Uploaded files ($_FILES).
	 * @return array|\WP_Error Success data or WP_Error.
	 */
	/**
	 * Generate credentials for a member upon approval and send them.
	 * Hook this to approval triggers.
	 */
	public static function handle_approved( int $member_id ): void {
		$creds = self::ensure_wp_user( $member_id );
		if ( $creds['user_id'] && $creds['username'] ) {
			self::send_credentials_email( $member_id, $creds['username'], $creds['password'] );
		}
	}

	/**
	 * Documentación del método.
	 *
	 * @param array<string, mixed> $data
	 * @param array<string, mixed> $files
	 * @return array<string, mixed>
	 */
	public static function register( array $data, array $files = array() ): array|\WP_Error {
		$email_traza = sanitize_email( (string) ( $data['email'] ?? '' ) );

		// 0. Barrera anti-bot: honeypot y trampa de tiempo (members#106). Se comprueba antes de validar
		// para no dar pistas al bot sobre qué campo estaba mal.
		$senal_bot = \Convoca\Core\Anti_Bot::motivo( $data );
		if ( null !== $senal_bot ) {
			\Convoca\Core\Intentos::registrar(
				'alta',
				'bot',
				array(
					'email' => $email_traza, 'motivo' => $senal_bot
				)
			);
			return new \WP_Error( 'no_procesable', __( 'No se ha podido procesar la solicitud. Vuelve a intentarlo desde el formulario.', 'convoca-members' ) );
		}
		if ( \Convoca\Core\Anti_Bot::sin_sello( $data ) ) {
			\Convoca\Core\Intentos::registrar( 'alta', 'sin_sello', array( 'email' => $email_traza ) );
		}

		// 1. Validate
		$validation = self::validate( $data, $files );
		if ( is_wp_error( $validation ) ) {
			\Convoca\Core\Intentos::registrar(
				'alta',
				'validacion',
				array(
					'email'  => $email_traza,
					'motivo' => mb_substr( $validation->get_error_message(), 0, 191 ),
				)
			);

			return $validation;
		}

		// 1b. Cupo de altas: se mira DESPUÉS de validar, para que un DNI mal escrito no gaste un intento
		// (#99), y aquí dentro, que es el camino común de los tres accesos (#95).
		$email_cupo = sanitize_email( (string) ( $data['email'] ?? '' ) );
		if ( ! \Convoca\Core\Utils::check_rate_limit( 'alta_socio', self::MAX_ALTAS_HORA, HOUR_IN_SECONDS, $email_cupo ) ) {
			\Convoca\Core\Intentos::registrar( 'alta', 'bloqueo', array( 'email' => $email_cupo ) );

			return new \WP_Error( 'rate_limited', self::mensaje_bloqueo( $email_cupo ), array( 'status' => 429 ) );
		}

		// 2. Identify and sanitize key fields
		$nombre = sanitize_text_field( $data['nombre'] ?? '' );
		$dni    = strtoupper( trim( $data['dni'] ?? '' ) );
		$dni    = str_replace( array( ' ', '-' ), '', $dni );
		// Con «no pedirlo» el dato no llega al formulario; si algo lo manda igual, no se guarda (#90).
		if ( ! Opciones::dni_se_pide() ) {
			$dni = '';
		}
		$email = sanitize_email( $data['email'] ?? '' );

		// Nombre y DNI son obligatorios: sin ellos la ficha nace incompleta y bloquea números
		// de socio posteriores (issue #23).
		$campos = array();
		if ( '' === $nombre ) {
			$campos['nombre'] = __( 'El nombre es obligatorio.', 'convoca-members' );
		}
		if ( Opciones::dni_se_pide() ) {
			if ( '' === $dni ) {
				$campos['dni'] = __( 'El DNI/NIE es obligatorio.', 'convoca-members' );
			} elseif ( ! Utils::validar_dni( $dni ) ) {
				$campos['dni'] = __( 'El DNI/NIE no es válido.', 'convoca-members' );
			}
		}
		if ( $campos ) {
			return new \WP_Error(
				'validation_error',
				implode( ' ', $campos ),
				array(
					'campos' => $campos,
					'status' => 400,
				)
			);
		}

		$plan       = sanitize_text_field( $data['plan'] ?? '' );
		$sub_plan   = sanitize_text_field( $data['sub_plan'] ?? '' );
		$forma_pago = sanitize_text_field( $data['forma_pago'] ?? '' );

		// Mask DNI for logging (show only first 2 and last 2 chars).
		$dni_masked = strlen( $dni ) > 4 ? substr( $dni, 0, 2 ) . '...' . substr( $dni, -2 ) : 'XXXX';
		\Convoca\Core\Logger::info( "Iniciando registro de nuevo miembro: $nombre (DNI: $dni_masked, Email: $email)", 'Members' );

		// 3. Resolve plan data
		$plan_key  = ( in_array( $plan, array( 'familiar', 'juvenil' ), true ) && $sub_plan ) ? $sub_plan : $plan;
		$plan_data = CPT_Miembro::get_plan( $plan_key );
		if ( ! $plan_data ) {
			return new \WP_Error( 'invalid_plan', __( 'El plan seleccionado no es válido.', 'convoca-members' ) );
		}
		// 3b. Reject inactive plans (desactivados desde Ajustes o el asistente).
		if ( isset( $plan_data['active'] ) && false === $plan_data['active'] ) {
			return new \WP_Error( 'inactive_plan', __( 'El plan seleccionado no está disponible en este momento.', 'convoca-members' ) );
		}

		// 3c. Solo se admiten los planes que el formulario ofrece de verdad (#103). `voluntariado`
		// existe en la configuración como modalidad interna, no como cuota elegible: por la API dejaba
		// fichas de 0 € en «pendiente de pago» para siempre, sin cobro que las sacara de ahí.
		if ( ! self::plan_ofertado( $plan_key ) ) {
			return new \WP_Error( 'invalid_plan', __( 'El plan seleccionado no es válido.', 'convoca-members' ) );
		}

		// 5. Calculate age/minor status
		$fecha_nac = sanitize_text_field( $data['fecha_nacimiento'] ?? '' );
		$menor     = false;
		if ( $fecha_nac ) {
			$dob   = new \DateTime( $fecha_nac );
			$today = new \DateTime();
			$age   = $today->diff( $dob )->y;
			$menor = $age < 18;
		}

		// 6. Estado inicial.
		// Modelo 2026-09: la condición de socio se adquiere ABONANDO la cuota del primer año.
		// Con un plan sin cuota y «voluntariado» el alta es una solicitud, no un pendiente de pago (#132).
		$sin_cuota = ( 'voluntariado' === $forma_pago && (float) ( $plan_data['price'] ?? 0 ) <= 0 );
		$estado    = $sin_cuota ? 'pendiente_documentacion' : 'pendiente_pago';

		// 7. Create Post with transaction
		global $wpdb;
		// Cerrojo por persona: dos altas simultáneas con el mismo DNI o correo se serializan antes
		// de abrir la transacción. `FOR UPDATE` sobre una fila que aún no existe no basta entre
		// conexiones distintas (#134).
		$alta_lock = 'convoca_alta_' . md5( strtoupper( $dni ) . '|' . strtolower( $email ) );
		if ( ! \Convoca\Core\Utils::acquire_lock( $alta_lock, 60 ) ) {
			return new \WP_Error( 'busy', __( 'Hay otra alta en curso para estos datos. Inténtalo de nuevo en unos segundos.', 'convoca-members' ), array( 'status' => 409 ) );
		}

		$wpdb->query( 'START TRANSACTION' );

		try {
			$settings = get_option( 'convoca_members_settings', array() );

			// Check for duplicates ATOMICALLY inside transaction to prevent race conditions.
			// Nota: COUNT(*) ... FOR UPDATE no bloquea filas (MySQL ignora FOR UPDATE en agregados);
			// usamos SELECT ... LIMIT 1 FOR UPDATE para serializar sobre la(s) fila(s) existente(s).
			//
			// Y solo se compara contra datos que EXISTEN: una ficha con el `_convoca_dni` vacío casaba con
			// cualquier alta que llegara con el DNI vacío y la rechazaba («Ya existe un miembro registrado
			// con este DNI o email.»), que es lo que dejaba envenenado el deduplicador tras un alta en
			// blanco. Issue #23.
			// Cada dato se consulta con SU consulta literal, sin armar el SQL a trozos: los analizadores de
			// WordPress.org no pueden comprobar una cadena construida por concatenación y marcan la consulta
			// entera como no preparada, aunque el valor viaje por `prepare()`. Si el DNI y el correo apuntaran a
			// fichas distintas decide el DNI (antes decidía el orden que quisiera MySQL: el `LIMIT 1` no
			// llevaba `ORDER BY`).
			$exists = false;

			if ( '' !== $dni ) {
				$clave_dni = Datos_Socio::clave_busqueda_dni();
				$valor_dni = Datos_Socio::valor_busqueda_dni( $dni );

				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT pm.post_id FROM {$wpdb->postmeta} pm
						 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
						 WHERE p.post_type = 'miembro'
						   AND p.post_status = 'publish'
						   AND pm.meta_key = '{$clave_dni}'
						   AND pm.meta_value = %s
						   LIMIT 1 FOR UPDATE",
						$valor_dni
					)
				);
			}

			if ( empty( $exists ) && '' !== $email ) {
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT pm.post_id FROM {$wpdb->postmeta} pm
						 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
						 WHERE p.post_type = 'miembro'
						   AND p.post_status = 'publish'
						   AND pm.meta_key = '_convoca_email'
						   AND pm.meta_value = %s
						 LIMIT 1 FOR UPDATE",
						$email
					)
				);
			}

			if ( ! empty( $exists ) ) {
				$existing_id     = (int) $exists;
				$existing_status = get_post_meta( $existing_id, '_convoca_estado_miembro', true );

				// Re-alta policy (2026-09): if the existing record is 'baja',
				// reactivate the historical record (same number, same seniority)
				// instead of rejecting or duplicating.
				if ( $existing_status === 'baja' ) {
					$wpdb->query( 'ROLLBACK' );
					Logger::info( "Re-alta detectada: se reactiva la ficha histórica #$existing_id ($dni_masked / $email).", 'Members' );
					return self::reactivar_ficha( $existing_id, $data, $plan_key, $plan_data, $forma_pago, $estado, $sub_plan, $menor, $settings );
				}

				$wpdb->query( 'ROLLBACK' );
				\Convoca\Core\Logger::warning( "Intento de registro duplicado detectado en transacción: $dni_masked / $email", 'Members' );
				return new \WP_Error( 'duplicate', __( 'Ya existe un miembro registrado con este DNI o email.', 'convoca-members' ) );
			}

			$post_id = wp_insert_post(
				array(
					'post_type'   => 'miembro',
					'post_title'  => $nombre,
					'post_status' => 'publish', // CPT is private, so 'publish' means internally available.
				),
				true
			);

			if ( is_wp_error( $post_id ) ) {
				$wpdb->query( 'ROLLBACK' );
				\Convoca\Core\Logger::error( 'Error al insertar post de miembro: ' . $post_id->get_error_message(), 'Members' );
				return new \WP_Error( 'create_failed', __( 'Error al crear el registro en la base de datos.', 'convoca-members' ) );
			}

			// 8. Save Meta
			// Se guarda la clave que se cobra (`fam-bronze`), no la modalidad (`familiar`):
			// renovación, horas y filtros resuelven el plan por esta meta (issue #115).
			$meta = array(
				'nombre'               => $nombre,
				'plan'                 => $plan_key,
				'plan_label'           => $plan_data['label'] ?? $plan_key,
				'plan_modalidad'       => $plan,
				'sub_plan'             => $sub_plan,
				// `forma_pago` es cuota/voluntariado en todo el plugin; el método elegido en el alta
				// (tarjeta/bizum/transferencia) va a su propio meta. Payment_Listener lo normaliza a
				// 'cuota' al confirmarse el pago; hasta entonces, la cuota está pendiente.
				'forma_pago'           => $sin_cuota ? 'voluntariado' : 'cuota',
				'metodo_pago'          => $forma_pago,
				'cuota'                => $plan_key, // legacy alias.
				'modalidad'            => $plan_data['modalidad'] ?? 'Numerario',
				'importe_cuota'        => $plan_data['price'] ?? 0,
				'estado_cuota'         => $sin_cuota ? 'no_aplica' : 'pendiente',
				// Volunteer annual cycle starts at registration.
				'fecha_inicio_periodo' => '',
				'fecha_alta'           => current_time( 'Y-m-d' ),
				'dni'                  => $dni,
				'fecha_nacimiento'     => $fecha_nac,
				'email'                => $email,
				'access_code'          => Utils::generate_access_code(),
				'telefono'             => Telefono::normalizar( (string) ( $data['telefono'] ?? '' ) ),
				'whatsapp'             => sanitize_text_field( $data['whatsapp'] ?? 'si' ),
				'direccion'            => sanitize_text_field( $data['direccion'] ?? '' ),
				'municipio'            => sanitize_text_field( $data['municipio'] ?? '' ),
				'canal_contacto'       => sanitize_text_field( $data['canal_contacto'] ?? 'whatsapp' ),
				'menor_edad'           => $menor ? '1' : '0',
				'es_voluntario'        => ! empty( $data['acuerdo_voluntariado'] ) ? '1' : '0',
				'rgpd_version'         => $settings['rgpd_version'] ?? '1.0',
				'rgpd_timestamp'       => current_time( 'mysql' ),
				'comunicaciones_ok'    => ! empty( $data['comunicaciones'] ) ? '1' : '0',
				'pago_recurrente'      => ! empty( $data['pago_recurrente'] ) ? '1' : '0',
				// Note: Renewal date is set on payment completion/approval, not here.
				// But for initial record, we might set a tentative one or leave empty.
			);

			if ( $menor ) {
				$meta['tutor_nombre'] = sanitize_text_field( $data['tutor_nombre'] ?? '' );
				$meta['tutor_dni']    = strtoupper( str_replace( array( ' ', '-' ), '', (string) ( $data['tutor_dni'] ?? '' ) ) );

				// La marca de autorización solo existe si hay tutor de verdad (#93).
				if ( '' !== $meta['tutor_nombre'] && '' !== $meta['tutor_dni'] ) {
					$meta['tutor_autorizacion'] = '1';
				}
			}

			foreach ( $meta as $key => $value ) {
				Datos_Socio::guardar_meta( $post_id, $key, $value );
			}

			// Log GDPR consent.
			GDPR_Tools::log_consent(
				$post_id,
				'Aceptación de política de privacidad y condiciones de alta como socio.',
				$settings['rgpd_version'] ?? '1.0'
			);

			// Initial state log.
			// El meta de estado NO se guarda antes: la máquina de estados leería el nuevo como
			// «ya estaba» y no dejaría el asiento inicial (#133).
			Estados::change( $post_id, $estado, 'Registro inicial desde formulario', false );

			// Commit transaction.
			$wpdb->query( 'COMMIT' );
		} catch ( \Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			\Convoca\Core\Logger::error( 'Excepción durante registro de miembro: ' . $e->getMessage(), 'Members' );
			return new \WP_Error( 'create_failed', __( 'Error inesperado al crear el registro.', 'convoca-members' ) );
		} finally {
			\Convoca\Core\Utils::release_lock( $alta_lock );
		}

		// 9. Aviso de creación: la ficha ya existe.

		$resultado = array(
			'id'       => $post_id,
			'nombre'   => $nombre,
			'estado'   => $estado,
			'redirect' => add_query_arg( 'members_success', '1', home_url() ),
		);

		// Core espera id y datos del alta (dos argumentos).
		\Convoca\Core\Utils::do_action( 'convoca_members_created', 'convoca_miembro_creado', $post_id, $resultado );

		// 10. Pedido de pago ANTES del correo: el concepto de la transferencia es el código del pedido,
		// no el nombre de la persona (#101). El correo se manda después, cuando ya hay `_convoca_pago_id`.
		$importe = (float) ( $plan_data['price'] ?? 0 );
		if ( in_array( $forma_pago, array( 'tarjeta', 'bizum', 'transferencia' ), true ) && $importe > 0 && \Convoca\Core\Features::is_gateway_active() && function_exists( 'Convoca\Gateway\convoca_gateway_create_payment' ) ) {
			$amount_cents = (int) round( $importe * 100 );

			$payment = \Convoca\Gateway\convoca_gateway_create_payment(
				array(
					'amount_cents' => $amount_cents,
					'method'       => $forma_pago,
					'origin'       => 'members',
					'origin_id'    => $post_id,
					'product_desc' => mb_substr( strtoupper( get_bloginfo( 'name' ) ) . ' CUOTA ' . ( $plan_data['label'] ?? '' ), 0, 125 ),
					// El correo del alta: con él se envía el recibo y se avisa de la caducidad.
					'payer_email'  => (string) get_post_meta( $post_id, '_convoca_email', true ),
				)
			);

			if ( ! is_wp_error( $payment ) ) {
				update_post_meta( $post_id, '_convoca_pago_id', $payment['pago_id'] );
				$resultado['redirect'] = $payment['payment_url'];
			} else {
				\Convoca\Core\Logger::error( 'Error al crear pago en pasarela: ' . $payment->get_error_message(), 'Members', $post_id );

				// Flag for manual review since payment failed.
				update_post_meta( $post_id, '_convoca_needs_manual_review', '1' );
				update_post_meta( $post_id, '_convoca_review_note', 'Error pasarela: ' . $payment->get_error_message() );

				$resultado['gateway_error'] = true;
				$resultado['error_message'] = __( 'No se ha podido contactar con la pasarela. Tu registro está guardado pero el pago está pendiente.', 'convoca-members' );
			}
		}

		// Alta aceptada: aquí se gasta el sello (core#143). Validarlo ya no lo gasta, así que quien
		// corrige un dato y reenvía no se queda con un formulario que no responde.
		if ( class_exists( '\\Convoca\\Core\\Anti_Bot' ) ) {
			\Convoca\Core\Anti_Bot::consumir( $data );
		}

		// Traza del alta aceptada (members#105).
		\Convoca\Core\Intentos::registrar(
			'alta',
			'ok',
			array(
				'email' => $email, 'referencia' => $post_id
			)
		);

		// 11. Correo de solicitud, ya con el código del pedido y el enlace de justificante (#101, #102).
		delete_post_meta( $post_id, '_convoca_solicitud_renovacion' );
		\Convoca\Core\Utils::do_action( 'convoca_members_email_solicitud', 'convoca_email_solicitud', $post_id );

		return $resultado;
	}

	/**
	 * Re-activate a historical member record on re-registration after 'baja'.
	 *
	 * Policy (2026-09): re-registration with the same DNI/email reactivates the
	 * same record — number, seniority (fecha_alta) and history are preserved;
	 * nothing is duplicated. A new cycle starts from the new plan/payment.
	 *
	 * @param int    $existing_id Existing member post ID (currently 'baja').
	 * @param array  $data        Sanitized registration data.
	 * @param string $plan_key    Resolved plan key.
	 * @param array  $plan_data   Plan config.
	 * @param string $forma_pago  Payment method (cuota/voluntariado/tarjeta...).
	 * @param string $estado      Initial state for this entry (pendiente_*).
	 * @param string $sub_plan    Sub-plan key.
	 * @param bool   $menor       Whether the member is a minor.
	 * @param array  $settings    Members settings.
	 * @return array<string, mixed>|\WP_Error
	 * @param array<string, mixed> $data
	 * @param array<string, mixed> $plan_data
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function reactivar_ficha(
		int $existing_id,
		array $data,
		string $plan_key,
		array $plan_data,
		string $forma_pago,
		string $estado,
		string $sub_plan,
		bool $menor,
		array $settings
	) {
		$sin_cuota = ( 'voluntariado' === $forma_pago && (float) ( $plan_data['price'] ?? 0 ) <= 0 );
		$nombre    = sanitize_text_field( $data['nombre'] ?? '' );
		$dni       = strtoupper( str_replace( array( ' ', '-' ), '', trim( $data['dni'] ?? '' ) ) );
		$email     = sanitize_email( $data['email'] ?? '' );

		$post = get_post( $existing_id );
		if ( ! $post || $post->post_type !== 'miembro' ) {
			return new \WP_Error( 'reactivation_failed', __( 'No se pudo reactivar tu ficha. Contacta con coordinación.', 'convoca-members' ) );
		}

		// Keep the member number — do not allocate a new one.
		$numero_socio = get_post_meta( $existing_id, '_convoca_numero_socio', true );

		// Update the record with the new entry data.
		$meta = array(
			'nombre'            => $nombre,
			'plan'              => $plan_key,
			'plan_label'        => $plan_data['label'] ?? $plan_key,
			'sub_plan'          => $sub_plan,
			// Igual que en el alta: la forma de pago es la cuota; el método va aparte.
			'forma_pago'        => $sin_cuota ? 'voluntariado' : 'cuota',
			'metodo_pago'       => $forma_pago,
			'cuota'             => $plan_key,
			'modalidad'         => $plan_data['modalidad'] ?? 'Numerario',
			'importe_cuota'     => $plan_data['price'] ?? 0,
			'estado_cuota'      => $sin_cuota ? 'no_aplica' : 'pendiente',
			'dni'               => $dni,
			'email'             => $email,
			'telefono'          => Telefono::normalizar( (string) ( $data['telefono'] ?? '' ) ),
			'whatsapp'          => sanitize_text_field( $data['whatsapp'] ?? 'si' ),
			'direccion'         => sanitize_text_field( $data['direccion'] ?? '' ),
			'municipio'         => sanitize_text_field( $data['municipio'] ?? '' ),
			'canal_contacto'    => sanitize_text_field( $data['canal_contacto'] ?? 'whatsapp' ),
			'es_voluntario'     => ! empty( $data['acuerdo_voluntariado'] ) ? '1' : '0',
			'comunicaciones_ok' => ! empty( $data['comunicaciones'] ) ? '1' : '0',
			'pago_recurrente'   => ! empty( $data['pago_recurrente'] ) ? '1' : '0',
		);
		if ( ! empty( $data['fecha_nacimiento'] ) ) {
			$meta['fecha_nacimiento'] = sanitize_text_field( $data['fecha_nacimiento'] );
		}
		if ( $menor ) {
			$meta['tutor_nombre'] = sanitize_text_field( $data['tutor_nombre'] ?? '' );
			$meta['tutor_dni']    = strtoupper( str_replace( array( ' ', '-' ), '', (string) ( $data['tutor_dni'] ?? '' ) ) );

			if ( '' !== $meta['tutor_nombre'] && '' !== $meta['tutor_dni'] ) {
				$meta['tutor_autorizacion'] = '1';
			}
		}

		// A re-entry starts a new volunteer cycle at today when applicable.
		if ( $forma_pago === 'voluntariado' ) {
			$meta['fecha_inicio_periodo'] = current_time( 'Y-m-d' );
			$meta['fecha_alta']           = get_post_meta( $existing_id, '_convoca_fecha_alta', true ) ?: current_time( 'Y-m-d' );
		}

		$wpdb = isset( $GLOBALS['wpdb'] ) ? $GLOBALS['wpdb'] : null;
		if ( $wpdb ) {
			$wpdb->query( 'START TRANSACTION' );
		}
		try {
			wp_update_post(
				array(
					'ID'         => $existing_id,
					'post_title' => $nombre,
				)
			);

			foreach ( $meta as $key => $value ) {
				Datos_Socio::guardar_meta( $existing_id, $key, $value );
			}

			// Clear expiry artifacts; the record leaves 'baja'.
			delete_post_meta( $existing_id, '_convoca_fecha_baja' );
			delete_post_meta( $existing_id, '_convoca_ultimo_aviso_vencimiento' );
			update_post_meta( $existing_id, '_convoca_estado_cuota', $meta['estado_cuota'] );

			// Re-entry through the state machine (audit trail preserved).
			// Sin volver a escribir el meta antes: así el estado anterior sigue siendo 'baja' y
			// queda el asiento «Re-alta» sin borrar el historial (#133).
			Estados::change( $existing_id, $estado, "Re-alta tras baja. Histórico reactivado (nº $numero_socio).", false );

			if ( $wpdb ) {
				$wpdb->query( 'COMMIT' );
			}
		} catch ( \Throwable $e ) {
			if ( $wpdb ) {
				$wpdb->query( 'ROLLBACK' );
			}
			Logger::error( 'Excepción durante reactivación de ficha: ' . $e->getMessage(), 'Members' );
			return new \WP_Error( 'create_failed', __( 'Error inesperado al reactivar el registro.', 'convoca-members' ) );
		}

		// Notifications (solicitud email, created hook).
		// Re-alta = renovación: el aviso de solicitud lo dice así.
		update_post_meta( $existing_id, '_convoca_solicitud_renovacion', '1' );
		\Convoca\Core\Utils::do_action( 'convoca_members_email_solicitud', 'convoca_email_solicitud', $existing_id );
		delete_post_meta( $existing_id, '_convoca_solicitud_renovacion' );
		\Convoca\Core\Utils::do_action( 'convoca_members_reactivado', 'convoca_miembro_reactivado', $existing_id );

		// Gateway redirection when a payment applies.
		$importe = (float) ( $plan_data['price'] ?? 0 );
		if ( in_array( $forma_pago, array( 'tarjeta', 'bizum', 'transferencia' ), true ) && $importe > 0 && \Convoca\Core\Features::is_gateway_active() && function_exists( 'Convoca\Gateway\convoca_gateway_create_payment' ) ) {
			$amount_cents = (int) round( $importe * 100 );

			$payment = \Convoca\Gateway\convoca_gateway_create_payment(
				array(
					'amount_cents' => $amount_cents,
					'method'       => $forma_pago,
					'origin'       => 'members',
					'origin_id'    => $existing_id,
					'product_desc' => mb_substr( strtoupper( get_bloginfo( 'name' ) ) . ' CUOTA ' . ( $plan_data['label'] ?? '' ), 0, 125 ),
					// El correo del alta: con él se envía el recibo y se avisa de la caducidad.
					'payer_email'  => (string) get_post_meta( $existing_id, '_convoca_email', true ),
				)
			);

			if ( ! is_wp_error( $payment ) ) {
				update_post_meta( $existing_id, '_convoca_pago_id', $payment['pago_id'] );
				return array(
					'id'       => $existing_id,
					'nombre'   => $nombre,
					'redirect' => $payment['payment_url'],
					'estado'   => $estado,
				);
			}

			Logger::error( 'Error al crear pago en pasarela (reactivación): ' . $payment->get_error_message(), 'Members', $existing_id );
			update_post_meta( $existing_id, '_convoca_needs_manual_review', '1' );
			update_post_meta( $existing_id, '_convoca_review_note', 'Error pasarela: ' . $payment->get_error_message() );

			return array(
				'id'            => $existing_id,
				'nombre'        => $nombre,
				'gateway_error' => true,
				'error_message' => __( 'No se ha podido contactar con la pasarela. Tu registro está guardado pero el pago está pendiente.', 'convoca-members' ),
				'estado'        => $estado,
			);
		}

		return array(
			'id'       => $existing_id,
			'nombre'   => $nombre,
			'estado'   => $estado,
			'redirect' => add_query_arg( 'members_success', '1', home_url() ),
		);
	}

	/**
	 * Validate registration data.
	 *
	 * @param array<string, mixed> $data
	 * @param array<string, mixed> $files
	 */
	/**
	 * Altas válidas por correo y hora.
	 *
	 * Tres era muy poco para un formulario de cuatro pasos y contaba también los rechazos de validación
	 * (#99). Ahora solo cuentan los envíos que pasan la validación.
	 */
	public const MAX_ALTAS_HORA = 6;

	/**
	 * Campo del formulario al que corresponde cada mensaje de error.
	 *
	 * @param array<int, string> $errores Mensajes.
	 * @return array<string, string> Campo => primer mensaje.
	 */
	private static function campos_por_error( array $errores ): array {
		$mapa = array(
			'tutor_dni'         => array( 'DNI del tutor' ),
			'tutor_nombre'      => array( 'nombre del tutor' ),
			'dni'               => array( 'DNI/NIE' ),
			'telefono'          => array( 'teléfono' ),
			'email'             => array( 'email', 'correo' ),
			'fecha_nacimiento'  => array( 'fecha de nacimiento' ),
			'direccion'         => array( 'dirección' ),
			'municipio'         => array( 'municipio' ),
			'plan'              => array( 'plan' ),
			'forma_pago'        => array( 'método de pago', 'forma de pago' ),
			'nombre'            => array( 'nombre' ),
			'rgpd'              => array( 'privacidad' ),
		);

		$campos = array();
		foreach ( $errores as $mensaje ) {
			foreach ( $mapa as $campo => $claves ) {
				foreach ( $claves as $clave ) {
					// El primer campo que casa se queda el mensaje: «El nombre del tutor» es tutor_nombre,
					// no `nombre`, aunque lleve la palabra dentro.
					if ( false !== mb_stripos( $mensaje, $clave ) ) {
						$campos[ $campo ] = $campos[ $campo ] ?? $mensaje;
						continue 3;
					}
				}
			}
		}

		return $campos;
	}

	/**
	 * Mensaje del limitador: dice qué correo, hasta cuándo y a quién escribir (#99).
	 *
	 * @return string
	 */
	public static function mensaje_bloqueo( string $email = '' ): string {
		$ajustes  = get_option( 'convoca_members_settings', array() );
		$contacto = is_array( $ajustes ) && ! empty( $ajustes['admin_email'] )
			? (string) $ajustes['admin_email']
			: (string) get_option( 'admin_email' );

		return sprintf(
			/* translators: 1: correo bloqueado, 2: correo de contacto. */
			__( 'Hemos recibido varios registros seguidos con el correo %1$s. Espera unos minutos y vuelve a intentarlo. Si no eras tú, escríbenos a %2$s.', 'convoca-members' ),
			'' !== $email ? $email : __( 'tu correo', 'convoca-members' ),
			$contacto
		);
	}

	/**
	 * ¿Es un plan que el formulario ofrece? Las modalidades elegibles son las que pinta el paso 1.
	 *
	 * @param string $clave Clave del plan.
	 * @return bool
	 */
	public static function plan_ofertado( string $clave ): bool {
		$plan = CPT_Miembro::get_plan( $clave );
		if ( ! $plan ) {
			return false;
		}

		$modalidad = (string) ( $plan['modalidad'] ?? 'Numerario' );

		return in_array( $modalidad, array( 'Numerario', 'Familiar', 'Juvenil' ), true );
	}

	/**
	 * Clave del plan tal y como la resuelve el motor (familiar/juvenil usan sub_plan).
	 *
	 * @param array<string, mixed> $data Datos del alta.
	 * @return string
	 */
	private static function clave_plan( array $data ): string {
		$plan     = sanitize_text_field( (string) ( $data['plan'] ?? '' ) );
		$sub_plan = sanitize_text_field( (string) ( $data['sub_plan'] ?? '' ) );

		return ( in_array( $plan, array( 'familiar', 'juvenil' ), true ) && '' !== $sub_plan ) ? $sub_plan : $plan;
	}

	/**
	 * Valida los datos del alta.
	 *
	 * @param array<string, mixed> $data  Datos del formulario.
	 * @param array<string, mixed> $files Ficheros subidos.
	 * @return bool|\WP_Error
	 */
	public static function validate( array $data, array $files = array() ): bool|\WP_Error {
		// Vaciar de espacios ANTES de comprobar nada.
		// `empty( '   ' )` es FALSE —una cadena de espacios no está vacía—, así que un alta con el nombre
		// y el DNI en blanco pasaba la validación, se saneaba después y creaba una ficha con el título
		// vacío y el `_convoca_dni` vacío. Esa ficha casaba además con el deduplicador de CUALQUIER alta
		// posterior con el DNI en blanco, que quedaba rechazada con «Ya existe un miembro registrado con
		// este DNI o email.» sin poder hacer nada al respecto. Issue #23.
		foreach ( $data as $clave => $valor ) {
			if ( is_string( $valor ) ) {
				$data[ $clave ] = trim( $valor );
			}
		}

		$errors = array();

		if ( empty( $data['nombre'] ) ) {
			$errors[] = 'El nombre es obligatorio.';
		}
		if ( empty( $data['dni'] ) && Opciones::dni_obligatorio() ) {
			$errors[] = 'El DNI/NIE es obligatorio.';
		}
		if ( empty( $data['email'] ) ) {
			$errors[] = 'El email es obligatorio.';
		}
		if ( ! is_email( $data['email'] ?? '' ) ) {
			$errors[] = 'El email no es válido.';
		}

		// Validate fecha_nacimiento: not empty, valid date, not in the future.
		$fecha_nac = $data['fecha_nacimiento'] ?? '';
		if ( empty( $fecha_nac ) ) {
			$errors[] = 'La fecha de nacimiento es obligatoria.';
		} else {
			$dob = \DateTime::createFromFormat( 'Y-m-d', $fecha_nac );
			if ( ! $dob ) {
				$errors[] = 'La fecha de nacimiento tiene un formato inválido.';
			} elseif ( $dob > new \DateTime() ) {
				$errors[] = 'La fecha de nacimiento no puede ser futura.';
			} elseif ( $dob < new \DateTime( '1900-01-01' ) ) {
				$errors[] = 'La fecha de nacimiento no es válida (mínimo año 1900).';
			} else {
				// Minimum age validation (Task 45).
				$today    = new \DateTime();
				$age      = $today->diff( $dob )->y;
				$settings = get_option( 'convoca_members_settings', array() );
				$min_age  = (int) ( $settings['min_age'] ?? 0 );

				if ( $age < $min_age ) {
					$errors[] = sprintf( 'Lo sentimos, debes tener al menos %d años para registrarte (tienes %d).', $min_age, $age );
				}

				// Menor de edad: el tutor es obligatorio y su DNI se valida (#93). Antes el servidor
				// aceptaba la ficha sin tutor y dejaba una autorización que nadie había dado.
				if ( $age < 18 ) {
					$tutor_nombre = sanitize_text_field( (string) ( $data['tutor_nombre'] ?? '' ) );
					$tutor_dni    = strtoupper( str_replace( array( ' ', '-' ), '', (string) ( $data['tutor_dni'] ?? '' ) ) );

					if ( '' === $tutor_nombre ) {
						$errors[] = 'El nombre del tutor o tutora es obligatorio al inscribir a un menor.';
					}
					if ( '' === $tutor_dni ) {
						$errors[] = 'El DNI del tutor o tutora es obligatorio al inscribir a un menor.';
					} elseif ( ! Utils::validar_dni( $tutor_dni ) ) {
						$errors[] = 'El DNI del tutor o tutora no es válido.';
					}
				}
			}
		}

		// Teléfono: se normaliza antes de validar (+34, guiones, puntos, paréntesis) — #98.
		$telefono = Telefono::normalizar( (string) ( $data['telefono'] ?? '' ) );
		if ( '' === $telefono ) {
			$errors[] = 'El teléfono es obligatorio.';
		} elseif ( ! Telefono::es_valido( $telefono ) ) {
			$errors[] = 'El teléfono debe ser un número español válido (9 dígitos, empezando por 6, 7, 8 o 9). Puedes escribirlo con prefijo +34, guiones o puntos.';
		}

		if ( empty( $data['direccion'] ) ) {
			$errors[] = 'La dirección es obligatoria.';
		}
		if ( empty( $data['municipio'] ) ) {
			$errors[] = 'El municipio es obligatorio.';
		}
		if ( empty( $data['plan'] ) ) {
			$errors[] = 'Debes seleccionar un plan de membresía.';
		}
		$forma_pago = sanitize_key( (string) ( $data['forma_pago'] ?? '' ) );
		if ( '' === $forma_pago ) {
			$errors[] = 'Debes seleccionar una forma de pago.';
		} else {
			// El plan decide qué métodos admite; antes se guardaba cualquier cosa (#94).
			$plan_para_metodos = CPT_Miembro::get_plan( self::clave_plan( $data ) );
			$admitidos         = (array) ( $plan_para_metodos['payment_methods'] ?? array() );

			// «voluntariado» no es un cobro. Solo vale si el plan no tiene cuota; con un plan de
			// pago dejaría una ficha en `pendiente_pago` que nadie va a cobrar (#132).
			$precio_plan = (float) ( $plan_para_metodos['price'] ?? 0 );
			if ( 'voluntariado' === $forma_pago && $precio_plan > 0 ) {
				$errors[] = 'El plan elegido tiene cuota. Para colaborar sin cuota, usa el formulario de voluntariado; para ser socio/a, elige tarjeta, Bizum o transferencia.';
			} elseif ( 'voluntariado' !== $forma_pago && array() !== $admitidos && ! in_array( $forma_pago, $admitidos, true ) ) {
				$errors[] = 'Ese método de pago no está disponible para tu cuota.';
			}
		}
		if ( empty( $data['rgpd'] ) ) {
			$errors[] = 'Debes aceptar la política de privacidad.';
		}

		// DNI Checksum.
		$dni = strtoupper( trim( $data['dni'] ?? '' ) );
		if ( $dni && ! Utils::validar_dni( $dni ) ) {
			$errors[] = 'El formato del DNI/NIE no es correcto.';
		}

		// Juvenile check: age must be <= 30.
		$plan      = $data['plan'] ?? '';
		$sub_plan  = $data['sub_plan'] ?? '';
		$plan_key  = ( in_array( $plan, array( 'familiar', 'juvenil' ), true ) && $sub_plan ) ? $sub_plan : $plan;
		$plan_data = CPT_Miembro::get_plan( $plan_key );

		if ( $plan_data && ! empty( $fecha_nac ) ) {
			// Check if it's a juvenile modality or the plan name implies it.
			$is_juvenil = ( isset( $plan_data['modalidad'] ) && $plan_data['modalidad'] === 'Juvenil' ) || $plan === 'juvenil';

			if ( $is_juvenil ) {
				$dob   = new \DateTime( $fecha_nac );
				$today = new \DateTime();
				$age   = $today->diff( $dob )->y;

				// El mensaje decía «menores de 30» y el código rechazaba a partir de 31: quien tenía 30
				// leía una condición que no era la suya (members#205). Se corrige el mensaje, no la
				// condición: cambiarla habría dejado fuera a quien hoy se admite.
				if ( $age > 30 ) {
					$errors[] = sprintf(
						'La modalidad Juvenil está reservada para quienes tienen 30 años o menos (tienes %d años). Por favor, selecciona una modalidad de socio ordinario u otra que se ajuste a tu perfil.',
						$age
					);
				}
			}
		}

		// No longer required here as it's handled in the gateway instructions page.

		if ( ! empty( $errors ) ) {
			// El campo culpable viaja con el error para que el formulario sepa dónde mirar (#96).
			return new \WP_Error( 'validation_error', implode( ' ', $errors ), array( 'campos' => self::campos_por_error( $errors ) ) );
		}

		return true;
	}
}
