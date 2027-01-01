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
 * Member authentication and session management.
 *
 * Now uses WordPress native credentials (username/password).
 * Access code login removed — credentials are sent upon approval.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

use Convoca\Core\Logger;
use Convoca\Core\Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Member_Auth {

	private const SESSION_COOKIE       = 'convoca_member_session';
	private const TRANSIENT_PREFIX     = 'convoca_member_session_';
	private const SESSION_EXPIRATION   = 6 * HOUR_IN_SECONDS;
	private const MAX_LOGIN_ATTEMPTS   = 5;
	public const LOGIN_LOCKOUT_SECONDS = 15 * MINUTE_IN_SECONDS;

	/**
	 * Authenticate a member using WordPress credentials.
	 *
	 * @param string $username WP username or email.
	 * @param string $password WP password.
	 * @return string|\WP_Error Token on success, WP_Error on failure.
	 */
	public static function login( string $username, string $password ): string|\WP_Error {
		$username = sanitize_user( $username );

		if ( ! $username || ! $password ) {
			return new \WP_Error( 'missing_params', __( 'Usuario y contraseña son obligatorios.', 'convoca-members' ) );
		}

		// Rate limiting: prevent brute-force attacks.
		//
		// Se cuenta por USUARIO + CONEXIÓN (members#46): así las erratas de una persona no cierran la puerta a
		// toda la sede que comparte línea, y nadie puede dejar fuera la cuenta de otro probando desde su
		// propia conexión. La conexión, por su parte, lleva su tope alto en el núcleo.
		$identidad_intento = $username . '@' . (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );
		// En el acceso el cupo por persona **sí** cierra la puerta: aquí el atacante prueba contraseñas
		// contra una cuenta concreta y, sin bloqueo por cuenta, puede seguir desde otra dirección. En
		// los formularios públicos es al revés y por eso no se pasa este quinto argumento (decisión
		// del 06/12/2026, core#111 + members#46).
		if ( ! Utils::check_rate_limit( 'login', self::MAX_LOGIN_ATTEMPTS, self::LOGIN_LOCKOUT_SECONDS, $identidad_intento, true ) ) {
			return new \WP_Error(
				'rate_limited',
				__( 'Demasiados intentos de acceso. Por favor, espera 15 minutos e inténtalo de nuevo.', 'convoca-members' ),
				array(
					'status'      => 429,
					'retry_after' => self::LOGIN_LOCKOUT_SECONDS,
				)
			);
		}

		// Authenticate via WordPress.
		$user = wp_authenticate( $username, $password );

		if ( is_wp_error( $user ) ) {
			Logger::warning( "Intento de inicio de sesión fallido: {$username}", 'Members/Members' );
			return new \WP_Error(
				'login_failed',
				__( 'Usuario o contraseña incorrectos.', 'convoca-members' )
			);
		}

		// Verify the user has a linked member (miembro CPT).
		$member_id = (int) get_user_meta( $user->ID, '_convoca_member_id', true );
		if ( ! $member_id ) {
			Logger::warning( "Usuario {$username} no tiene un perfil de socio vinculado.", 'Members/Members' );
			return new \WP_Error(
				'not_found',
				__( 'Tu usuario no está vinculado a un perfil de socio. Contacta con coordinación.', 'convoca-members' )
			);
		}

		$member = get_post( $member_id );
		if ( ! $member || $member->post_type !== 'miembro' ) {
			return new \WP_Error(
				'not_found',
				__( 'No se encontró tu perfil de socio. Contacta con coordinación.', 'convoca-members' )
			);
		}

		// El login del panel abre también la sesión de WordPress (shifts#19).
		//
		// Medido: el socio ya está dentro de su panel, pero para WordPress seguía siendo un visitante anónimo
		// —esta función crea su propia sesión (`convoca_member_session`) y no tocaba la de WordPress—, así que
		// en la página de turnos le contestaba «si eres voluntario/a, inicia sesión para apuntarte» y tenía que
		// descubrir un SEGUNDO formulario de acceso, con las mismas credenciales y sin que nadie se lo dijera.
		// Ahora una sola entrada sirve para todo: panel, turnos e inscripciones.
		// Members with status 'baja' cannot log in; their membership ended. Se comprueba
		// ANTES de emitir la sesión de WordPress (issue #117).
		$member_status = get_post_meta( $member_id, '_convoca_estado_miembro', true );
		if ( $member_status === 'baja' ) {
			Logger::info( "Intento de inicio de sesión de socio dado de baja: {$member->post_title} (ID: {$member_id})", 'Members/Members', $member_id );
			return new \WP_Error(
				'member_baja',
				__( 'Tu membresía está dada de baja. Si quieres reincorporarte, vuelve a darte de alta desde el formulario.', 'convoca-members' )
			);
		}

		if ( ! is_user_logged_in() ) {
			wp_set_current_user( $user->ID );
			wp_set_auth_cookie( $user->ID, false, is_ssl() );
		}

		// Generate session token.
		$token = wp_generate_password( 32, false );

		set_transient(
			self::TRANSIENT_PREFIX . $token,
			array(
				'id'             => $member_id,
				'wp_user_id'     => $user->ID,
				'last_renewal'   => time(),
				'pending_cookie' => false,
			),
			self::SESSION_EXPIRATION
		);

		// Set cookie.
		setcookie(
			self::SESSION_COOKIE,
			$token,
			array(
				'expires'  => time() + self::SESSION_EXPIRATION,
				'path'     => COOKIEPATH,
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);

		Logger::info( "Socio ha iniciado sesión: {$member->post_title} (ID: {$member_id})", 'Members/Members', $member_id );

		return $token;
	}

	/**
	 * End member session.
	 */
	public static function logout(): void {
		$token = self::get_current_token();
		if ( $token ) {
			delete_transient( self::TRANSIENT_PREFIX . $token );
		}

		setcookie(
			self::SESSION_COOKIE,
			'',
			array(
				'expires'  => time() - HOUR_IN_SECONDS,
				'path'     => COOKIEPATH,
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * End all sessions for a member (e.g. when the member is marked as 'baja').
	 * Sessions are stored as transients keyed by token; scan and remove the ones
	 * belonging to this member. Works with the WP object cache used by transients
	 * (options table with _transient_ prefix in production, mocked in tests).
	 *
	 * @param int $member_id Member ID.
	 */
	public static function logout_member_sessions( int $member_id ): void {
		global $wpdb;

		// Los transients viven en la tabla de opciones con el prefijo `_transient_`: se barren por LIKE y se
		// cierran sólo los de este socio. (`esc_like()` es método de `$wpdb` en WordPress desde siempre; la
		// guarda que había aquí existía porque el arnés de pruebas no lo tenía, y detrás llevaba una rama que
		// leía `$GLOBALS['_wp_stores']`: código de prueba viviendo dentro del plugin.)
		$like = $wpdb->esc_like( '_transient_' . self::TRANSIENT_PREFIX ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
				$like
			)
		);
		foreach ( $rows as $row ) {
			$data = maybe_unserialize( $row->option_value );
			if ( is_array( $data ) && (int) ( $data['id'] ?? 0 ) === $member_id ) {
				delete_transient( substr( $row->option_name, strlen( '_transient_' ) ) );
			}
		}
	}

	/**
	 * Get the ID of the currently logged-in member.
	 *
	 * @return int Member ID or 0 if not logged in.
	 */
	public static function get_current_member_id( bool $permitir_baja = false ): int {
		$token = self::get_current_token();
		if ( ! $token ) {
			// Sin cookie de socio, pero con la sesión de WordPress abierta y la ficha vinculada: se
			// entra igual. Antes había dos puertas con credenciales distintas (members#238).
			return self::get_member_id_de_sesion_wp( $permitir_baja );
		}

		$session = get_transient( self::TRANSIENT_PREFIX . $token );
		if ( ! $session || ! is_array( $session ) ) {
			return self::get_member_id_de_sesion_wp( $permitir_baja );
		}

		$member_id      = (int) ( $session['id'] ?? 0 );
		$last_renewal   = (int) ( $session['last_renewal'] ?? 0 );
		$pending_cookie = ! empty( $session['pending_cookie'] );

		if ( ! $member_id ) {
			return self::get_member_id_de_sesion_wp( $permitir_baja );
		}

		// A member marked as 'baja' has no valid session, even if a stale
		// transient survives. Destroy it and report logged out.
		if ( get_post_meta( $member_id, '_convoca_estado_miembro', true ) === 'baja' ) {
			// Un socio de baja no tiene sesión válida: se destruye y se sale. Pero con `$permitir_baja` se devuelve su
			// id **sin** reabrir la sesión, para que quien pregunta pueda explicarle por qué no entra en vez de
			// decirle «no estás autenticado» (members#66).
			if ( $permitir_baja ) {
				return $member_id;
			}
			delete_transient( self::TRANSIENT_PREFIX . $token );
			return 0;
		}

		$now                    = time();
		$needs_cookie_update    = ( $now - $last_renewal ) > HOUR_IN_SECONDS || $pending_cookie;
		$needs_transient_update = ( $now - $last_renewal ) > ( 15 * MINUTE_IN_SECONDS );

		if ( $needs_cookie_update ) {
			if ( ! headers_sent() ) {
				setcookie(
					self::SESSION_COOKIE,
					$token,
					array(
						'expires'  => $now + self::SESSION_EXPIRATION,
						'path'     => COOKIEPATH,
						'domain'   => COOKIE_DOMAIN,
						'secure'   => is_ssl(),
						'httponly' => true,
						'samesite' => 'Lax',
					)
				);
				$pending_cookie         = false;
				$needs_transient_update = true;
			} else {
				$pending_cookie = true;
			}
		}

		if ( $needs_transient_update ) {
			set_transient(
				self::TRANSIENT_PREFIX . $token,
				array(
					'id'             => $member_id,
					'wp_user_id'     => $session['wp_user_id'] ?? 0,
					'last_renewal'   => $now,
					'pending_cookie' => $pending_cookie,
				),
				self::SESSION_EXPIRATION
			);
		}

		return $member_id;
	}

	/**
	 * Ficha del socio vinculada al usuario de WordPress que tiene la sesión abierta.
	 *
	 * Es el puente que faltaba (members#238): `login()` abría la sesión de WordPress, pero el camino
	 * contrario no existía y con la sesión de WordPress el panel seguía pidiendo las credenciales de
	 * socio. Se exige el vínculo explícito (`_convoca_member_id`) y que la ficha no esté de baja.
	 *
	 * @param bool $permitir_baja Devolver el id aunque esté de baja (para explicarlo).
	 * @return int
	 */
	public static function get_member_id_de_sesion_wp( bool $permitir_baja = false ): int {
		if ( ! is_user_logged_in() ) {
			return 0;
		}

		$member_id = (int) get_user_meta( get_current_user_id(), '_convoca_member_id', true );
		if ( $member_id <= 0 ) {
			return 0;
		}

		$member = get_post( $member_id );
		if ( ! $member || CPT_Miembro::SLUG !== $member->post_type ) {
			return 0;
		}

		if ( get_post_meta( $member_id, '_convoca_estado_miembro', true ) === 'baja' ) {
			return $permitir_baja ? $member_id : 0;
		}

		return $member_id;
	}

	/**
	 * Get the data of the currently logged-in member securely.
	 *
	 * @return array|null Array or null if not logged in.
	 * @return array<string, mixed>
	 */
	public static function get_current_member_data(): ?array {
		$member_id = self::get_current_member_id();
		if ( ! $member_id ) {
			return null;
		}

		$post = get_post( $member_id );
		if ( ! $post ) {
			return null;
		}

		return array(
			'id'            => $member_id,
			'name'          => $post->post_title,
			'email'         => get_post_meta( $member_id, '_convoca_email', true ),
			'phone'         => get_post_meta( $member_id, '_convoca_telefono', true ),
			'dni'           => Datos_Socio::leer_meta( $member_id, 'dni' ),
			'member_status' => get_post_meta( $member_id, '_convoca_estado_miembro', true ),
		);
	}

	/**
	 * Check if the current request is authenticated.
	 *
	 * @return bool
	 */
	public static function is_authenticated(): bool {
		return self::get_current_member_id() > 0;
	}

	/**
	 * Check if the current member is active.
	 *
	 * @return bool
	 */
	public static function is_active(): bool {
		$member_id = self::get_current_member_id();
		if ( ! $member_id ) {
			return false;
		}
		$status = get_post_meta( $member_id, '_convoca_estado_miembro', true );
		return $status === 'activo';
	}

	/**
	 * Get the current session token from cookie or header.
	 *
	 * @return string
	 */
	public static function get_current_token(): string {
		$token = sanitize_text_field( $_COOKIE[ self::SESSION_COOKIE ] ?? '' );

		if ( ! $token && isset( $_SERVER['HTTP_X_CONVOCA_AUTH'] ) ) {
			$token = sanitize_text_field( $_SERVER['HTTP_X_CONVOCA_AUTH'] );
		}

		return (string) $token;
	}
}
