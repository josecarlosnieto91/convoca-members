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
 * REST API for Members.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rest_API {

	/**
	 * Namespace for the API.
	 */
	public const NAMESPACE = 'convoca-members/v1';

	/**
	 * Rate limit: max attempts per IP in window.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		// Login.
		register_rest_route(
			self::NAMESPACE,
			'/login',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'login' ),
				'permission_callback' => '__return_true',
			)
		);

		// Current member profile.
		register_rest_route(
			self::NAMESPACE,
			'/me',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_profile' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Cerrar sesión del socio: invalida el transient y la cookie de servidor (issue #116).
		register_rest_route(
			self::NAMESPACE,
			'/me/logout',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'logout' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Inscriptions (read-only for any authenticated member; only active
		// members may create new ones via convoca-enroll).
		register_rest_route(
			self::NAMESPACE,
			'/me/inscripciones',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_inscriptions' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Payments.
		register_rest_route(
			self::NAMESPACE,
			'/me/pagos',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_payments' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Volunteering hours: read-only for authenticated members (including
		// grace/suspendido); submitting new hours requires an active member.
		register_rest_route(
			self::NAMESPACE,
			'/me/horas',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_hours' ),
					'permission_callback' => array( $this, 'check_member_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'submit_hours' ),
					'permission_callback' => array( $this, 'check_active_member' ),
				),
			)
		);

		// Actividades para el selector de horas del panel del socio.
		register_rest_route(
			self::NAMESPACE,
			'/activities',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_activities' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Card download/view.
		$certificados = new Rest\Certificados();
		register_rest_route(
			self::NAMESPACE,
			'/me/card',
			array(
				'methods'             => 'GET',
				'callback'            => array( $certificados, 'carne' ),
				'permission_callback' => array( $this, 'check_active_member' ),
			)
		);

		// Active projects for dropdown.
		register_rest_route(
			self::NAMESPACE,
			'/proyectos',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_proyectos' ),
				'permission_callback' => '__return_true',
			)
		);

		// Admin: search members (autocomplete).
		register_rest_route(
			self::NAMESPACE,
			'/admin/members/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'admin_search_members' ),
				'permission_callback' => fn() => current_user_can( 'gestionar_miembros' ),
			)
		);

		// Download certificate.
		register_rest_route(
			self::NAMESPACE,
			'/me/certificate',
			array(
				'methods'             => 'GET',
				'callback'            => array( $certificados, 'info' ),
				'permission_callback' => array( $this, 'check_active_member' ),
			)
		);

		// Download certificate as PDF.
		register_rest_route(
			self::NAMESPACE,
			'/me/certificate/download',
			array(
				'methods'             => 'GET',
				'callback'            => array( $certificados, 'descargar' ),
				'permission_callback' => array( $this, 'check_active_member' ),
			)
		);

		// Renovar sin pago por horas (members#45): el socio que ya ha hecho las horas de su plan no tiene que
		// esperar al vencimiento ni pasar por caja. La puerta la guarda el propio método, que vuelve a
		// comprobar las horas en el servidor: el panel solo enseña lo que hay.
		register_rest_route(
			self::NAMESPACE,
			'/me/renovar-por-horas',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'renovar_por_horas' ),
				'permission_callback' => array( $this, 'check_active_member' ),
			)
		);

		// Mis turnos (shifts#19): el contenido lo renderiza el plugin de turnos con SUS shortcodes.
		register_rest_route(
			self::NAMESPACE,
			'/me/turnos',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_turnos' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// El circuito del voluntariado, en el panel del socio (members#50): leer el paso y mover lo que
		// decide la propia persona (cuestionario, acuerdo, pedir la baja).
		register_rest_route(
			self::NAMESPACE,
			'/me/voluntariado',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_voluntariado' ),
					'permission_callback' => array( $this, 'check_member_auth' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'submit_voluntariado' ),
					'permission_callback' => array( $this, 'check_active_member' ),
				),
			)
		);

		// Unsubscribe request.
		register_rest_route(
			self::NAMESPACE,
			'/me/unsubscribe',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'unsubscribe_request' ),
				'permission_callback' => array( $this, 'check_active_member' ),
			)
		);

		// Renew membership (generates payment link).
		register_rest_route(
			self::NAMESPACE,
			'/me/renovar',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'renew_membership' ),
				// Renewal is allowed for 'activo' and for 'suspendido' (grace
				// period: the member kept access ONLY to renew).
				'permission_callback' => array( $this, 'check_renewable_member' ),
			)
		);

		// Privacidad del socio (members#42): ver su estado, descargar sus datos y pedir la supresión.
		// El estado lo ve cualquier socio con sesión; las dos que tocan datos piden la sesión de socio
		// (la de supresión, además, solo para quien está activo o en gracia).
		$privacidad = new Rest\Privacidad();
		register_rest_route(
			self::NAMESPACE,
			'/me/privacidad',
			array(
				'methods'             => 'GET',
				'callback'            => array( $privacidad, 'estado' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/me/datos',
			array(
				'methods'             => 'GET',
				'callback'            => array( $privacidad, 'datos' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/me/supresion',
			array(
				'methods'             => 'POST',
				'callback'            => array( $privacidad, 'solicitar' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Update profile fields (address, phone, email with confirmation, birthday once).
		// Profile update is an action: only active members may change their data.
		// Members in grace (suspendido) can view but not edit.
		register_rest_route(
			self::NAMESPACE,
			'/me/profile',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'update_profile' ),
				'permission_callback' => array( $this, 'check_active_member' ),
			)
		);

		// Confirm pending email via token.
		register_rest_route(
			self::NAMESPACE,
			'/me/confirm-email',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'confirm_email' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Start phone verification (confirmation link sent by email).
		register_rest_route(
			self::NAMESPACE,
			'/me/verify-phone',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'verify_phone' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Member notifications. Los manejadores viven en Rest\Notificaciones.
		$notificaciones = new Rest\Notificaciones();
		register_rest_route(
			self::NAMESPACE,
			'/member/notifications',
			array(
				'methods'             => 'GET',
				'callback'            => array( $notificaciones, 'get' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Mark notification as read.
		register_rest_route(
			self::NAMESPACE,
			'/member/notifications/read',
			array(
				'methods'             => 'POST',
				'callback'            => array( $notificaciones, 'marcar' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Mark all notifications as read.
		register_rest_route(
			self::NAMESPACE,
			'/member/notifications/read-all',
			array(
				'methods'             => 'POST',
				'callback'            => array( $notificaciones, 'marcar_todas' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/documentos/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_document' ),
				'permission_callback' => array( $this, 'check_member_auth' ),
			)
		);

		// Unified full-text search: /convoca-members/v1/search?q=...
		register_rest_route(
			self::NAMESPACE,
			'/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'fulltext_search' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'q'     => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'type'  => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'limit' => array(
						'sanitize_callback' => 'absint',
						'default'           => 20,
					),
				),
			)
		);
	}

	/**
	 * Check if a member is logged in via session cookie.
	 * Sends no-cache headers so the browser never serves stale private data
	 * (member status/renovation must always be fresh).
	 */
	public static function check_member_auth(): bool|\WP_Error {
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}

		// También en las rutas que solo piden sesión: un POST desde otro sitio (o un subdominio)
		// lleva la cookie Lax y no debe poder cerrar sesión, pedir supresión o marcar avisos (H-188).
		$origen = self::comprobar_origen();
		if ( true !== $origen ) {
			return $origen;
		}

		return Member_Auth::is_authenticated();
	}

	/**
	 * Check if a member is logged in AND is active.
	 */
	/**
	 * En métodos que no son GET, la petición tiene que venir de este sitio.
	 *
	 * La sesión del socio es una cookie **propia** (`convoca_member_session`), así que la comprobación
	 * de nonce de WordPress no la ve: `rest_cookie_check_errors` solo mira la cookie de sesión de WP.
	 * Con `SameSite=Lax`, una petición POST desde **otro sitio** no lleva la cookie — pero desde un
	 * subdominio del mismo dominio registrable sí, porque cuenta como same-site. Eso permitía forzar
	 * `/me/unsubscribe`, `/me/renovar` o el cambio de perfil con un formulario desde `cualquier.cosa.tudominio.com`
	 * (members#197).
	 *
	 * Se exige que `Origin` (o, si no viene, `Referer`) sea **exactamente** el host del sitio: un
	 * subdominio distinto tiene otro origen y no pasa. No sustituye a un token CSRF, pero cierra el
	 * vector que describe el informe sin tocar el JavaScript del panel. Lo que no puede parar es código
	 * ejecutándose **en este mismo host**: contra eso no hay defensa CSRF posible.
	 *
	 * @return bool|\WP_Error
	 */
	private static function comprobar_origen(): bool|\WP_Error {
		$metodo = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '';

		if ( 'GET' === $metodo || 'HEAD' === $metodo ) {
			return true;
		}

		// Sin método no hay petición HTTP. Se deja pasar solo fuera de una petición real
		// (`wp-cli`, cron): la alternativa sería fallar cerrado y romper comandos legítimos.
		if ( '' === $metodo ) {
			return defined( 'WP_CLI' ) && WP_CLI;
		}

		$origen = '';

		if ( ! empty( $_SERVER['HTTP_ORIGIN'] ) ) {
			$origen = (string) $_SERVER['HTTP_ORIGIN'];
		} elseif ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
			$origen = (string) $_SERVER['HTTP_REFERER'];
		}

		if ( '' === $origen ) {
			return new \WP_Error(
				'origen_ausente',
				__( 'La petición no indica de dónde viene.', 'convoca-members' ),
				array( 'status' => 403 )
			);
		}

		$host_origen = strtolower( (string) wp_parse_url( $origen, PHP_URL_HOST ) );
		$host_sitio  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

		if ( '' === $host_origen || $host_origen !== $host_sitio ) {
			return new \WP_Error(
				'origen_ajeno',
				__( 'La petición viene de otro sitio.', 'convoca-members' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	public static function check_active_member(): bool|\WP_Error {
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}

		$origen = self::comprobar_origen();
		if ( true !== $origen ) {
			return $origen;
		}

		if ( ! Member_Auth::is_authenticated() ) {
			return false;
		}

		if ( ! Member_Auth::is_active() ) {
			return new \WP_Error(
				'inactive_member',
				__( 'Tu cuenta no está activa. Contacta con coordinación si crees que es un error.', 'convoca-members' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Check if a member is logged in AND may renew: 'activo' (normal renewal)
	 * or 'suspendido' (grace period — access restricted to renewing).
	 * Members with 'baja' cannot renew here; they must re-register.
	 */
	public static function check_renewable_member(): bool|\WP_Error {
		$origen = self::comprobar_origen();
		if ( true !== $origen ) {
			return $origen;
		}

		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}
		// **Con `$permitir_baja`**, si no, el socio de baja es indistinguible de uno sin sesión: `get_current_member_id()`
		// devolvía 0 para él, `is_authenticated()` false, y esta función salía por arriba sin llegar nunca a la rama
		// `member_baja`. El socio dado de baja recibía «no estás autenticado» en vez de «vuelve a darte de alta»
		// (members#66).
		$member_id = Member_Auth::get_current_member_id( true );
		if ( ! $member_id ) {
			return false;
		}

		$status = get_post_meta( $member_id, '_convoca_estado_miembro', true );

		if ( in_array( $status, array( 'activo', 'suspendido' ), true ) ) {
			return true;
		}

		if ( $status === 'baja' ) {
			return new \WP_Error(
				'member_baja',
				__( 'Tu membresía está dada de baja. Vuelve a darte de alta desde el formulario para reincorporarte.', 'convoca-members' ),
				array( 'status' => 403 )
			);
		}

		return new \WP_Error(
			'inactive_member',
			__( 'Tu cuenta no puede renovar en este estado. Contacta con coordinación.', 'convoca-members' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Login handler — WordPress credentials (username or email + password).
	 */
	public function login( \WP_REST_Request $request ): \WP_REST_Response {
		// El límite de intentos del acceso lo lleva Member_Auth (issue #14): aquí había OTRO, con otra
		// clave y otro umbral, y cada intento contaba dos veces. Una sola fuente de verdad por medida.
		$username = sanitize_text_field( $request->get_param( 'username' ) ?? $request->get_param( 'email' ) ?? '' );
		$password = $request->get_param( 'password' ) ?? '';

		if ( empty( $username ) || empty( $password ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Usuario y contraseña son obligatorios.', 'convoca-members' ),
				),
				400
			);
		}

		$token = Member_Auth::login( $username, $password );

		if ( is_wp_error( $token ) ) {
			// Un bloqueo por intentos no es «credenciales mal»: 429 y `Retry-After`, como en el alta
			// (#104). Un 401 aquí manda a los clientes a «contraseña incorrecta» cuando lo que toca
			// es esperar.
			$datos_error = (array) $token->get_error_data();

			if ( 'rate_limited' === $token->get_error_code() ) {
				$respuesta = new \WP_REST_Response(
					array(
						'success'     => false,
						'message'     => $token->get_error_message(),
						'retry_after' => (int) ( $datos_error['retry_after'] ?? Member_Auth::LOGIN_LOCKOUT_SECONDS ),
					),
					429
				);
				$respuesta->header( 'Retry-After', (string) (int) ( $datos_error['retry_after'] ?? Member_Auth::LOGIN_LOCKOUT_SECONDS ) );

				return $respuesta;
			}

			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => $token->get_error_message(),
				),
				401
			);
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'token'   => $token,
			)
		);
	}

	/**
	 * Get profile data.
	 */
	/**
	 * El estado de la cuota tal como lo necesita el panel del socio (members#38).
	 *
	 * Una sola fuente para «Mis Datos» y para «Pagos y Cuotas» —la pantalla donde está el botón de
	 * renovar—. Sin esto, el socio veía el botón sin saber hasta cuándo tiene pagado el año: podía renovar
	 * en octubre creyendo que le tocaba y pagar otra vez un periodo ya cubierto. Medido: con la cuota
	 * pagada hasta 14/10/2027, la pantalla del botón no decía nada de esa fecha.
	 *
	 * Y `pago_pendiente`: si ya hay un pago de cuota esperando, se enseña ESE en lugar de generar otro
	 * enlace. Dos enlaces abiertos para el mismo periodo es como se cobra dos veces sin querer.
	 *
	 * @param int $member_id Ficha del socio.
	 * @return array{fecha_renovacion:string,cuota_vencida:bool,puede_renovar:bool,renovable:bool,pago_pendiente:int,pago_pendiente_url:string}
	 */
	public static function estado_cuota_panel( int $member_id ): array {
		$estado = (string) get_post_meta( $member_id, '_convoca_estado_miembro', true );
		$fecha  = (string) get_post_meta( $member_id, '_convoca_fecha_renovacion', true );
		$puede  = in_array( $estado, array( 'activo', 'suspendido' ), true );

		$pendiente = 0;
		$pagos     = get_posts(
			array(
				'post_type'      => 'pago',
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => '_convoca_origin',
						'value' => 'members',
					),
					array(
						'key'   => '_convoca_origin_id',
						'value' => $member_id,
					),
					array(
						'key'   => '_convoca_status',
						'value' => 'pending',
					),
				),
			)
		);
		if ( ! empty( $pagos ) ) {
			$pendiente = (int) $pagos[0];
		}

		// El ciclo de voluntariado, para que el socio sepa por dónde va (members#45). Sale de la MISMA fuente
		// que usa el cron para renovar: si algún día cambia la regla, cambia en un sitio.
		$ciclo = \Convoca\Members\CPT_Miembro::ciclo_voluntariado( $member_id );

		return array(
			'fecha_renovacion'   => $fecha,
			'cuota_vencida'      => ( '' !== $fecha && $fecha < current_time( 'Y-m-d' ) ),
			// Horas del plan y del ciclo: 0/0 si el plan no pide horas (entonces no hay vía de voluntariado).
			'horas_plan'         => $ciclo['objetivo'],
			'horas_ciclo'        => $ciclo['horas'],
			'horas_faltan'       => $ciclo['faltan'],
			'renueva_por_horas'  => $ciclo['cumple'],
			// La fecha que tendría si renovara sin pago AHORA (la renovación por horas se aplica en cuanto
			// cumple, sin esperar al vencimiento: es lo que ha ganado con su trabajo).
			'renovacion_gratuita' => ( $ciclo['cumple'] && '' !== $fecha )
				? \Convoca\Core\Utils::format_date( $fecha . ' +1 year', 'Y-m-d' )
				: '',
			'puede_renovar'      => $puede,
			'renovable'          => $puede && ( 'voluntariado' !== (string) get_post_meta( $member_id, '_convoca_forma_pago', true ) ),
			'pago_pendiente'     => $pendiente,
			'pago_pendiente_url' => self::url_pago_pendiente( $pendiente ),
		);
	}

	/**
	 * Renueva el ciclo sin pago porque el socio cumple las horas de su plan (members#45).
	 *
	 * No se fía de lo que diga el panel: vuelve a contar las horas aprobadas en el servidor y solo renueva si
	 * llega. Así el botón no puede dar lo que no está ganado.
	 *
	 * @return \WP_REST_Response
	 */
	public function renovar_por_horas(): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();
		if ( $member_id <= 0 ) {
			return new \WP_REST_Response(
				array(
					'success' => false, 'message' => __( 'No hemos podido identificarte como socio.', 'convoca-members' )
				),
				403
			);
		}

		if ( ! \Convoca\Members\CPT_Miembro::renovar_por_horas( $member_id, 'panel' ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Todavía no has llegado a las horas de tu plan, así que este año te toca cuota. En cuanto las tengas, la renovación te sale sin pago.', 'convoca-members' ),
				),
				409
			);
		}

		$estado = self::estado_cuota_panel( $member_id );

		return new \WP_REST_Response(
			array(
				'success'    => true,
				'message'    => __( '¡Hecho! Tu membresía se ha renovado sin pago con tus horas de voluntariado.', 'convoca-members' ),
				'cuota'      => $estado,
				'renovacion' => (string) $estado['fecha_renovacion'],
			),
			200
		);
	}

	/**
	 * El enlace para terminar un pago ya creado (members#38): quien perdió el correo no tiene por qué
	 * empezar de cero. Lo construye el gateway, que es quien sabe firmar el enlace; si no está, se devuelve
	 * vacío y el panel simplemente no ofrece el botón.
	 *
	 * @param int $pago_id Pago pendiente (0 si no hay).
	 * @return string
	 */
	private static function url_pago_pendiente( int $pago_id ): string {
		if ( $pago_id <= 0 || ! class_exists( '\\Convoca\\Gateway\\Payment_Handler' ) ) {
			return '';
		}

		// `build_payment_url()` es API pública del gateway y este plugin ya la usa: basta con comprobar que el
		// plugin esté ahí (PHPStan ve el doble y avisa, con razón, de que `method_exists` sobra).
		return (string) \Convoca\Gateway\Payment_Handler::build_payment_url( $pago_id );
	}

	/**
	 * Cierra la sesión del socio y la de WordPress abierta por el mismo acceso.
	 */
	public function logout( \WP_REST_Request $request ): \WP_REST_Response {
		Member_Auth::logout();
		wp_logout();

		return new \WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public function get_profile( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();
		$post      = get_post( $member_id );

		if ( ! $post || $post->post_type !== 'miembro' ) {
			return new \WP_REST_Response( array( 'error' => __( 'Miembro no encontrado.', 'convoca-members' ) ), 404 );
		}

		$fecha_baja = get_post_meta( $member_id, '_convoca_fecha_baja', true );
		$estado     = get_post_meta( $member_id, '_convoca_estado_miembro', true );

		// El estado de la cuota lo resuelve una sola pieza (members#38).
		$cuota         = self::estado_cuota_panel( (int) $member_id );
		$fecha_renov   = $cuota['fecha_renovacion'];
		$puede_renovar = $cuota['puede_renovar'];
		$vencida       = $cuota['cuota_vencida'];

		return new \WP_REST_Response(
			array(
				'id'                  => $member_id,
				'nombre'              => $post->post_title,
				'email'               => get_post_meta( $member_id, '_convoca_email', true ),
				'email_pendiente'     => get_post_meta( $member_id, '_convoca_email_pendiente', true ),
				'direccion'           => Datos_Socio::leer_meta( $member_id, 'direccion' ),
				'telefono'            => get_post_meta( $member_id, '_convoca_telefono', true ),
				'telefono_verificado' => '1' === get_post_meta( $member_id, '_convoca_telefono_verificado', true ),
				'cumpleanos'          => Datos_Socio::fecha_nacimiento( (int) $member_id ),
				'estado'              => $estado,
				'plan'                => get_post_meta( $member_id, '_convoca_plan_label', true ) ?: get_post_meta( $member_id, '_convoca_plan', true ),
				'forma_pago'          => get_post_meta( $member_id, '_convoca_forma_pago', true ),
				'fecha_renovacion'    => $fecha_renov,
				'fecha_alta'          => get_post_meta( $member_id, '_convoca_fecha_alta', true ),
				'fecha_baja'          => $fecha_baja,
				'cuota_vencida'       => $vencida,
				'puede_renovar'       => $puede_renovar,
				'renovable'           => $cuota['renovable'],
				'pago_pendiente'      => $cuota['pago_pendiente'],
				'tipo'                => (array) get_post_meta( $member_id, '_convoca_modalidad', true ) ?: array( 'Socio/a' ),
			)
		);
	}

	/**
	 * Get inscriptions from convoca-enroll.
	 */
	public function get_inscriptions( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();
		$email     = get_post_meta( $member_id, '_convoca_email', true );
		$dni       = Datos_Socio::leer_meta( $member_id, 'dni' );

		// Query inscriptions by email or DNI.
		$args = array(
			'post_type'      => 'inscripcion',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'   => '_convoca_email',
					'value' => $email,
				),
				array(
					'key'   => Datos_Socio::clave_busqueda_dni(),
					'value' => Datos_Socio::valor_busqueda_dni( $dni ),
				),
			),
		);

		$query = new \WP_Query( $args );
		$items = array();

		if ( $query->have_posts() ) {
			foreach ( (array) $query->posts as $post ) {
				$actividad_id = get_post_meta( $post->ID, '_convoca_actividad_id', true );
				$actividad    = get_the_title( $actividad_id );

				$estado = get_post_meta( $post->ID, '_convoca_estado', true );
				$item   = array(
					'id'        => $post->ID,
					'fecha'     => get_the_date( 'd/m/Y', $post->ID ),
					'actividad' => $actividad ?: __( 'Actividad desconocida', 'convoca-members' ),
					'estado'    => $estado,
				);

				// Only include token for confirmed states (needed for ICS download).
				if ( in_array( $estado, array( 'confirmada', 'pagada' ), true ) ) {
					$item['token'] = get_post_meta( $post->ID, '_convoca_checkin_token', true );
				}

				// Include Google Photos album link if available.
				if ( $actividad_id ) {
					$album_url = get_post_meta( $actividad_id, '_convoca_google_album_url', true );
					if ( ! empty( $album_url ) ) {
						$item['fotos_url'] = $album_url;
					}
				}

				$items[] = $item;
			}
		}

		return new \WP_REST_Response( array( 'items' => $items ) );
	}

	/**
	 * El enlace público del recibo de un pago (gateway#8). Lo construye el gateway, que es quien firma el
	 * enlace y comprueba la clave; aquí solo se pide. Sin gateway instalado, no hay enlace y el panel no
	 * ofrece el botón.
	 *
	 * @param int $pago_id Pago.
	 * @return string
	 */
	private static function url_recibo( int $pago_id ): string {
		if ( $pago_id <= 0 || ! class_exists( '\\Convoca\\Gateway\\Receipt_Generator' ) ) {
			return '';
		}

		return (string) \Convoca\Gateway\Receipt_Generator::receipt_url( $pago_id );
	}

	/**
	 * Get payments from convoca-gateway.
	 */
	public function get_payments( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();

		$args = array(
			'post_type'      => 'pago',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array(
					'key'   => '_convoca_origin',
					'value' => 'members',
				),
				array(
					'key'   => '_convoca_origin_id',
					'value' => $member_id,
				),
			),
		);

		$query = new \WP_Query( $args );
		$items = array();

		if ( $query->have_posts() ) {
			foreach ( (array) $query->posts as $post ) {
				$status = get_post_meta( $post->ID, '_convoca_status', true );
				$amount = (int) get_post_meta( $post->ID, '_convoca_amount_cents', true );

				// El recibo (members#8 del gateway): el número que ya se guardaba y, si el pago está cobrado, el
				// enlace público del gateway para verlo o imprimirlo. El socio lo tenía solo si no perdía el
				// correo: cuando se perdía, acababa pidiéndoselo a la junta por WhatsApp.
				$recibo     = (string) get_post_meta( $post->ID, '_convoca_receipt_number', true );
				$recibo_url = ( 'paid' === $status ) ? self::url_recibo( (int) $post->ID ) : '';

				$items[] = array(
					'id'         => $post->ID,
					'fecha'      => get_the_date( 'd/m/Y', $post->ID ),
					'concepto'   => get_post_meta( $post->ID, '_convoca_product_desc', true ),
					'importe'    => number_format( $amount / 100, 2, ',', '.' ),
					'estado'     => $status,
					'recibo'     => $recibo,
					'recibo_url' => $recibo_url,
				);
			}
		}

		return new \WP_REST_Response(
			array(
				'items' => $items,
				// La pantalla que enseña el botón de renovar necesita saber hasta cuándo está pagada la
				// cuota y si ya hay un pago esperando (members#38). Va AQUÍ, en «Pagos y Cuotas», que es
				// donde está el botón; el primer intento lo puse en el endpoint de inscripciones.
				'cuota' => self::estado_cuota_panel( (int) $member_id ),
			)
		);
	}

	/**
	 * La sección «Mis turnos» del panel (shifts#19).
	 *
	 * El panel del socio no tenía nada de turnos, así que quien quería apuntarse tenía que encontrar la página
	 * del cuadrante por su cuenta. Aquí se trae el cuadrante, sus próximos turnos y la caja de suscripción a su
	 * calendario `.ics`, **reutilizando los shortcodes del plugin de turnos**: es él quien sabe de turnos, y
	 * duplicar su lógica aquí sería tener dos versiones de la verdad.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_turnos(): \WP_REST_Response {
		if ( ! shortcode_exists( 'convoca_proximos_turnos' ) ) {
			return new \WP_REST_Response(
				array(
					'success' => true,
					'html'    => '<h2>📅 ' . esc_html__( 'Mis turnos', 'convoca-members' ) . '</h2>'
						. '<p class="text-muted">' . esc_html__( 'Los turnos no están disponibles en este momento.', 'convoca-members' ) . '</p>',
					'turnos'  => false,
				)
			);
		}

		$html = '<h2>📅 ' . esc_html__( 'Mis turnos', 'convoca-members' ) . '</h2>';

		// A lo que ya está apuntado, lo primero.
		$html .= '<section class="conv-turnos-proximos">' . do_shortcode( '[convoca_proximos_turnos]' ) . '</section>';

		// El cuadrante, para ver los huecos libres de esta semana.
		if ( shortcode_exists( 'convoca_calendario' ) ) {
			$html .= '<section class="conv-turnos-cuadrante"><h3>' . esc_html__( 'Cuadrante del centro', 'convoca-members' ) . '</h3>'
				. do_shortcode( '[convoca_calendario]' ) . '</section>';
		}

		// Y su calendario, para suscribirlo desde aquí (antes solo estaba en una caja de una página suelta).
		if ( shortcode_exists( 'convoca_suscripcion_turnos' ) ) {
			$html .= '<section class="conv-turnos-calendario"><h3>' . esc_html__( 'Tu calendario', 'convoca-members' ) . '</h3>'
				. do_shortcode( '[convoca_suscripcion_turnos]' ) . '</section>';
		}

		return new \WP_REST_Response(
			array(
				'success' => true, 'html' => $html, 'turnos' => true
			)
		);
	}

	/**
	 * Get volunteering hours.
	 */
	public function get_hours( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();

		$args = array(
			'post_type'      => 'registro_hora',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array(
					'key'   => '_convoca_member_id',
					'value' => $member_id,
				),
			),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$query       = new \WP_Query( $args );
		$items       = array();
		$total_horas = 0;

		if ( $query->have_posts() ) {
			foreach ( (array) $query->posts as $post ) {
				$horas        = (float) get_post_meta( $post->ID, '_convoca_horas', true );
				$estado       = get_post_meta( $post->ID, '_convoca_estado', true ) ?: 'pendiente';
				$actividad_id = get_post_meta( $post->ID, '_convoca_actividad_id', true );
				$proyecto_id  = get_post_meta( $post->ID, '_convoca_proyecto_id', true );
				$tareas       = get_post_meta( $post->ID, '_convoca_tareas', true );

				if ( $estado === 'aprobada' ) {
					$total_horas += $horas;
				}

				$items[] = array(
					'id'           => $post->ID,
					'fecha'        => get_post_meta( $post->ID, '_convoca_fecha', true ) ?: get_the_date( 'd/m/Y', $post->ID ),
					'descripcion'  => $post->post_content,
					'horas'        => $horas,
					'estado'       => $estado,
					'actividad'    => $actividad_id ? get_the_title( $actividad_id ) : '',
					'actividad_id' => $actividad_id,
					'proyecto'     => $proyecto_id ? get_the_title( $proyecto_id ) : '',
					'proyecto_id'  => $proyecto_id,
					'tareas'       => $tareas,
					'nota_admin'   => get_post_meta( $post->ID, '_convoca_nota_admin', true ) ?: '',
				);
			}
		}

		return new \WP_REST_Response(
			array(
				'items'       => $items,
				'total_horas' => $total_horas,
				// El estado del voluntariado viaja aquí para que el panel sepa si ofrecer el área de horas
				// (members#55). Ojo: `estado()` devuelve «solicitud» por defecto incluso sin haber pedido
				// nada, así que «no es voluntario» no es «estado vacío»: lo es no haber pasado el circuito
				// (entrevista/activo/desvinculado) y no tener ninguna hora registrada.
				'voluntariado' => \Convoca\Members\Circuito_Voluntariado::estado( $member_id ),
			)
		);
	}

	/**
	 * Submit new hours record.
	 */
	public function submit_hours( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();
		$data      = array(
			'miembro_id'   => $member_id,
			'fecha'        => sanitize_text_field( $request->get_param( 'fecha' ) ),
			'descripcion'  => sanitize_textarea_field( $request->get_param( 'descripcion' ) ),
			'horas'        => (float) $request->get_param( 'horas' ),
			'actividad_id' => (int) $request->get_param( 'actividad_id' ),
			'proyecto_id'  => (int) $request->get_param( 'proyecto_id' ),
			'tareas'       => sanitize_textarea_field( $request->get_param( 'tareas' ) ),
		);

		$post_id = Hours_Manager::save_hours_record( $data, false );

		if ( is_wp_error( $post_id ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => $post_id->get_error_message(),
				),
				400
			);
		}

		// Notification to admin via action.
		\Convoca\Core\Utils::do_action( 'convoca_members_hours_submitted', 'convoca_hours_submitted', $post_id, $member_id );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'id'      => $post_id,
			)
		);
	}

	/**
	 * Get active projects for dropdown.
	 */
	public function get_proyectos(): \WP_REST_Response {
		if ( ! \Convoca\Core\Utils::check_rate_limit( 'convoca_get_proyectos', 30, 60 ) ) {
			return new \WP_REST_Response( array( 'error' => __( 'Demasiadas peticiones.', 'convoca-members' ) ), 429 );
		}

		$items = \Convoca\Core\Utils::rest_cache_get(
			'proyectos',
			120,
			function () {
				$proyectos = CPT_Proyecto::get_active_proyectos();
				$items     = array();
				foreach ( $proyectos as $id => $title ) {
					$items[] = array(
						'id'    => $id,
						'title' => $title,
					);
				}
				return $items;
			}
		);

		return new \WP_REST_Response( $items );
	}

	/**
	 * Admin: search members by name or email (autocomplete).
	 */
	/**
	 * Unified full-text search across members and activities.
	 *
	 * GET /convoca-members/v1/search?q=...&type=members|activities&limit=20
	 *
	 * Public endpoint — returns only non-sensitive data.
	 * Members search requires auth to see personal info.
	 * Activities search is public.
	 */
	/**
	 * Las seis claves por las que se busca a un socio.
	 *
	 * Vive aquí porque la usan la búsqueda global y el autocompletar del panel: si se añade un
	 * dato a la búsqueda, se añade en un solo sitio.
	 *
	 * @param string $termino Término buscado.
	 * @return array<int|string, mixed> Cláusulas `meta_query` en OR.
	 */
	private static function meta_query_de_socio( string $termino ): array {
		$claves = array( '_convoca_email', '_convoca_telefono', '_convoca_numero_socio', '_convoca_access_code', '_convoca_nombre' );
		$query  = array( 'relation' => 'OR' );
		foreach ( $claves as $clave ) {
			$query[] = array(
				'key'     => $clave,
				'value'   => $termino,
				'compare' => 'LIKE',
			);
		}

		$indice = Datos_Socio::indice( $termino );

		if ( '' !== $indice ) {
			$query[] = array(
				'key'     => '_convoca_dni_idx',
				'value'   => $indice,
				'compare' => '=',
			);
		} else {
			$query[] = array(
				'key'     => '_convoca_dni',
				'value'   => $termino,
				'compare' => 'LIKE',
			);
		}

		return $query;
	}

	public function fulltext_search( \WP_REST_Request $req ): \WP_REST_Response {
		$q     = sanitize_text_field( $req->get_param( 'q' ) ?? '' );
		$type  = sanitize_text_field( $req->get_param( 'type' ) ?? '' ); // Valores admitidos: members, activities, o vacio (ambos).
		$limit = min( absint( $req->get_param( 'limit' ) ?: 20 ), 50 );

		// Seguridad: buscar socios es de quien los gestiona. Un socio cualquiera podía averiguar por
		// teléfono, correo o DNI a quién pertenece cada ficha, y listarlos con dos letras
		// (members#191). Los demás solo ven actividades públicas.
		$puede_socios = current_user_can( 'gestionar_miembros' ) || current_user_can( 'manage_options' );

		if ( ! $puede_socios ) {
			$type = 'activities';
		}

		if ( strlen( $q ) < 2 ) {
			return new \WP_REST_Response(
				array(
					'results' => array(),
					'total'   => 0,
					'query'   => $q,
				)
			);
		}

		$results = array();

		// ── Search members (requires member/admin session) ─────────────
		if ( ( ! $type || $type === 'members' ) && $puede_socios ) {
			$meta_query = self::meta_query_de_socio( $q );

			$member_args = array(
				'post_type'      => 'miembro',
				'post_status'    => 'any',
				'posts_per_page' => $limit,
			);

			// Dos consultas, no una (members#88). WordPress junta `s` y `meta_query` con AND: en una sola
			// consulta el término tenía que estar en el título **y** en alguno de los seis datos, así que
			// buscar por DNI no encontraba nada y buscar por nombre fallaba en cuanto `_convoca_nombre`
			// estaba vacío. Medido en la demo: 14 socios, nombre por título 1 resultado, por metadato 0,
			// y el endpoint devolvía 0.
			$por_texto = new \WP_Query( $member_args + array( 's' => $q ) );
			$por_dato  = new \WP_Query( $member_args + array( 'meta_query' => $meta_query ) );

			$vistos = array();
			foreach ( array_merge( (array) $por_texto->posts, (array) $por_dato->posts ) as $p ) {
				if ( isset( $vistos[ $p->ID ] ) ) {
					continue; // Casa por los dos lados: sale una vez.
				}
				$vistos[ $p->ID ] = true;
				$results[]        = array(
					'type'  => 'member',
					'id'    => $p->ID,
					'title' => $p->post_title,
					// Sin datos personales: el detalle se obtiene vía /me (autenticado) o el admin.
					'url'   => rest_url( 'convoca-members/v1/me' ),
				);
			}
		}

		// ── Search activities (publicly readable) ───────────────────
		if ( ! $type || $type === 'activities' ) {
			$act_args  = array(
				'post_type'      => 'actividad',
				'post_status'    => array( 'publish', 'future' ),
				'posts_per_page' => $type === 'activities' ? $limit : max( 1, $limit - count( $results ) ),
				's'              => $q,
				'orderby'        => 'date',
				'order'          => 'DESC',
			);
			$act_query = new \WP_Query( $act_args );
			foreach ( (array) $act_query->posts as $p ) {
				$fecha     = get_post_meta( $p->ID, '_convoca_fecha_inicio', true );
				$results[] = array(
					'type'      => 'activity',
					'id'        => $p->ID,
					'title'     => $p->post_title,
					'fecha'     => $fecha ? \Convoca\Core\Utils::format_date( $fecha, 'd/m/Y H:i' ) : '',
					'ubicacion' => get_post_meta( $p->ID, '_convoca_ubicacion', true ),
					'url'       => get_permalink( $p->ID ),
				);
			}
		}

		// Sort: members before activities, then by title.
		usort(
			$results,
			function ( $a, $b ) {
				if ( $a['type'] !== $b['type'] ) {
					return $a['type'] === 'member' ? -1 : 1;
				}
				return strcmp( $a['title'], $b['title'] );
			}
		);

		// Trim to limit after sort.
		$results = array_slice( $results, 0, $limit );

		return new \WP_REST_Response(
			array(
				'results' => $results,
				'total'   => count( $results ),
				'query'   => $q,
			)
		);
	}

	/**
	 * Admin: search members by name or email (autocomplete).
	 */
	public function admin_search_members( \WP_REST_Request $req ): \WP_REST_Response {
		$term = sanitize_text_field( $req->get_param( 'term' ) ?? '' );
		if ( strlen( $term ) < 2 ) {
			return new \WP_REST_Response( array(), 200 );
		}

		$args = array(
			'post_type'      => 'miembro',
			'post_status'    => 'any',
			'posts_per_page' => 20,
		);

		// La cabecera de este método promete «name or email», y solo se buscaba en el título: escribir
		// un correo en el autocompletar no devolvía nada. Mismo arreglo que la búsqueda global: dos
		// consultas y unión por ID (members#88).
		$por_texto = new \WP_Query( $args + array( 's' => $term ) );
		$por_dato  = new \WP_Query( $args + array( 'meta_query' => self::meta_query_de_socio( $term ) ) );

		$results = array();
		$vistos  = array();
		foreach ( array_merge( (array) $por_texto->posts, (array) $por_dato->posts ) as $p ) {
			if ( isset( $vistos[ $p->ID ] ) ) {
				continue;
			}
			$vistos[ $p->ID ] = true;
			$results[]        = array(
				'id'    => $p->ID,
				'title' => $p->post_title,
				'email' => get_post_meta( $p->ID, '_convoca_email', true ),
			);
		}
		return new \WP_REST_Response( $results, 200 );
	}



	/**
	 * Process unsubscribe request.
	 */
	/**
	 * El bloque del circuito del voluntariado, para el panel del socio (members#50).
	 */
	public function get_voluntariado(): \WP_REST_Response {
		$member_id = (int) Member_Auth::get_current_member_id();

		return new \WP_REST_Response(
			array( 'html' => \Convoca\Members\Circuito_Voluntariado::bloque_panel( $member_id ) )
		);
	}

	/**
	 * Mueve un paso del circuito desde el panel: lo que decide la persona, y nada más.
	 *
	 * El cuestionario contestado cierra la entrevista, y a partir de ahí la persona es voluntaria (es la
	 * regla del circuito, decidida con JC el 16/10/2026, no una decisión del panel). Pedir la baja **no** da
	 * de baja: avisa a la junta, que es quien la confirma.
	 *
	 * @param \WP_REST_Request $request Petición (accion + los datos del paso).
	 */
	public function submit_voluntariado( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = (int) Member_Auth::get_current_member_id();
		$accion    = sanitize_key( (string) $request->get_param( 'accion' ) );
		$mensaje   = '';
		$estado    = \Convoca\Members\Circuito_Voluntariado::estado( $member_id );

		switch ( $accion ) {
			case 'cuestionario':
				$cita = \Convoca\Members\Circuito_Voluntariado::entrevista( $member_id );
				if ( \Convoca\Members\Circuito_Voluntariado::ESTADO_ENTREVISTA !== $estado || '' === $cita['fecha'] ) {
					return $this->rechazo_por_estado( $member_id );
				}

				$preguntas  = \Convoca\Members\Circuito_Voluntariado::preguntas();
				$respuestas = array();

				foreach ( (array) $request->get_param( 'respuestas' ) as $indice => $respuesta ) {
					$pregunta = $preguntas[ (int) $indice ] ?? '';
					if ( '' !== $pregunta ) {
						$respuestas[ $pregunta ] = sanitize_textarea_field( (string) $respuesta );
					}
				}

				if ( \Convoca\Members\Circuito_Voluntariado::resolver_entrevista( $member_id, $respuestas ) ) {
					$mensaje = __( '¡Gracias! Ya has enviado el cuestionario.', 'convoca-members' );
				} else {
					// Un envío en blanco no cierra la entrevista (members#52): se dice y no se cambia nada.
					$mensaje = __( 'Te falta contestar alguna pregunta: el cuestionario está en blanco.', 'convoca-members' );
				}
				break;

			case 'acuerdo':
				if ( \Convoca\Members\Circuito_Voluntariado::ESTADO_ACTIVO !== $estado ) {
					return $this->rechazo_por_estado( $member_id );
				}
				\Convoca\Members\Circuito_Voluntariado::aceptar_acuerdo( $member_id );
				$mensaje = __( 'Acuerdo aceptado: queda guardado con su fecha.', 'convoca-members' );
				break;

			case 'baja':
				if ( \Convoca\Members\Circuito_Voluntariado::ESTADO_ACTIVO !== $estado ) {
					return $this->rechazo_por_estado( $member_id );
				}
				\Convoca\Members\Circuito_Voluntariado::solicitar_desvinculacion( $member_id, sanitize_textarea_field( (string) $request->get_param( 'motivo' ) ) );
				$mensaje = __( 'Hemos avisado a la junta para confirmar tu desvinculación.', 'convoca-members' );
				break;

			default:
				return $this->rechazo_por_estado( $member_id );
		}

		return new \WP_REST_Response(
			array(
				'message' => $mensaje,
				'html'    => \Convoca\Members\Circuito_Voluntariado::bloque_panel( $member_id ),
			)
		);
	}

	/**
	 * Respuesta uniforme cuando la acción no corresponde al estado del circuito.
	 *
	 * @param int $member_id Ficha.
	 * @return \WP_REST_Response
	 */
	private function rechazo_por_estado( int $member_id ): \WP_REST_Response {
		return new \WP_REST_Response(
			array(
				'message' => __( 'Esa acción no está disponible en el estado actual de tu voluntariado.', 'convoca-members' ),
				'html'    => \Convoca\Members\Circuito_Voluntariado::bloque_panel( $member_id ),
			),
			409
		);
	}

	public function unsubscribe_request( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();

		$resultado = Estados::change( $member_id, 'baja_solicitada', 'Solicitud de baja desde el panel de socio.' );

		if ( is_wp_error( $resultado ) ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => $resultado->get_error_message(),
				),
				409
			);
		}

		if ( true !== $resultado ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No se pudo registrar la solicitud de baja. Inténtalo de nuevo.', 'convoca-members' ),
				),
				500
			);
		}

		// Action for Email Manager to hook into: solo cuando el estado cambió de verdad.
		\Convoca\Core\Utils::do_action( 'convoca_members_unsubscribe_request', 'convoca_member_unsubscribe_request', $member_id );

		return new \WP_REST_Response( array( 'success' => true ) );
	}

	/**
	 * Actividades publicadas, para el selector de horas del panel del socio.
	 *
	 * El panel pide `/activities` desde siempre y el endpoint no existía: su `Promise.all` fallaba entero
	 * y la pestaña de Voluntariado no cargaba nunca.
	 */
	public function get_activities(): \WP_REST_Response {
		$ids   = get_posts(
			array(
				'post_type'      => 'actividad',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
		$items = array();
		foreach ( $ids as $id ) {
			$items[] = array(
				'id'    => (int) $id,
				'title' => get_the_title( $id ),
			);
		}

		return new \WP_REST_Response( $items, 200 );
	}

	/**
	 * ¿Puede la persona actual ver este documento?
	 *
	 * Usa el vínculo canónico de la ficha (`_convoca_user_id`) y respeta el vínculo directo
	 * documento→ficha (`_convoca_member_id`) para fichas sin cuenta (#146).
	 *
	 * @param int $id Documento.
	 * @return bool
	 */
	public function puede_ver_documento( int $id ): bool {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		$user_id        = (int) get_post_meta( $id, '_convoca_usuario_id', true );
		$member_id      = Member_Auth::get_current_member_id();
		$member_user_id = $member_id ? (int) get_post_meta( $member_id, '_convoca_user_id', true ) : 0;
		$wp_user_id     = get_current_user_id();

		if ( $user_id > 0 && ( $user_id === $wp_user_id || ( $member_user_id > 0 && $user_id === $member_user_id ) ) ) {
			return true;
		}

		return 0 === $user_id && $member_id > 0 && (int) get_post_meta( $id, '_convoca_member_id', true ) === $member_id;
	}

	/**
	 * Serve a document PDF securely.
	 */
	public function get_document( \WP_REST_Request $request ): void {
		$id   = (int) $request['id'];
		$post = get_post( $id );

		if ( ! $post || $post->post_type !== 'convoca_documento' ) {
			wp_die( esc_html__( 'Documento no encontrado.', 'convoca-members' ), esc_html__( 'Error', 'convoca-members' ), array( 'response' => 404 ) );
		}

		if ( ! $this->puede_ver_documento( $id ) ) {
			wp_die( esc_html__( 'No tienes permiso para ver este documento.', 'convoca-members' ), esc_html__( 'Acceso Denegado', 'convoca-members' ), array( 'response' => 403 ) );
		}

		$filepath = get_post_meta( $id, '_convoca_documento_path', true );

		if ( ! $filepath || ! file_exists( $filepath ) ) {
			wp_die( esc_html__( 'El archivo físico no existe en el servidor.', 'convoca-members' ), esc_html__( 'Error', 'convoca-members' ), array( 'response' => 404 ) );
		}

		// Path traversal protection: ensure file is within the safe documents directory.
		$real_path = realpath( $filepath );
		$safe_base = realpath( wp_upload_dir()['basedir'] . '/convoca-documentos' );
		if ( $real_path === false || $safe_base === false || ! str_starts_with( $real_path, $safe_base ) ) {
			\Convoca\Core\Logger::warning( "Intento de path traversal detectado: $filepath", 'Members/Security' );
			wp_die( esc_html__( 'Archivo no válido.', 'convoca-members' ), esc_html__( 'Acceso Denegado', 'convoca-members' ), array( 'response' => 403 ) );
		}

		// Clear output buffer to avoid corruption.
		if ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . basename( $filepath ) . '"' );
		header( 'Content-Length: ' . filesize( $filepath ) );
		header( 'Cache-Control: private, max-age=0, must-revalidate' );
		header( 'Pragma: public' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- PDF binary output, no WP_Filesystem equivalent.
		readfile( $filepath );
		exit;
	}

	/**
	 * Pago pendiente de renovación de una ficha, si lo hay (#128).
	 *
	 * @param int $member_id Ficha.
	 * @return int
	 */
	private function pago_pendiente_renovacion( int $member_id ): int {
		return CPT_Miembro::pago_pendiente( $member_id );
	}

	/**
	 * Renew membership: creates a payment for one more year.
	 */
	public function renew_membership( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();
		$miembro   = get_post( $member_id );

		if ( ! $miembro || $miembro->post_type !== 'miembro' ) {
			return new \WP_REST_Response( array( 'error' => __( 'Miembro no encontrado.', 'convoca-members' ) ), 404 );
		}

		$plan_key  = get_post_meta( $member_id, '_convoca_plan', true ) ?: get_post_meta( $member_id, '_convoca_sub_plan', true );
		$plan_data = CPT_Miembro::get_plan( $plan_key );

		if ( ! $plan_data ) {
			return new \WP_REST_Response( array( 'error' => __( 'No se encontró el plan de la membresía.', 'convoca-members' ) ), 400 );
		}

		$importe = CPT_Miembro::precio_renovacion( (int) $member_id );

		if ( $importe <= 0 ) {
			return new \WP_REST_Response( array( 'error' => __( 'Este plan no requiere pago.', 'convoca-members' ) ), 400 );
		}

		if ( ! \Convoca\Core\Features::is_gateway_active() || ! function_exists( 'Convoca\Gateway\convoca_gateway_create_payment' ) ) {
			return new \WP_REST_Response( array( 'error' => __( 'La pasarela de pago no está disponible.', 'convoca-members' ) ), 503 );
		}

		// Dos pulsaciones no pueden apilar dos pagos: se reutiliza el pendiente y su enlace (#128).
		$pendiente = $this->pago_pendiente_renovacion( (int) $member_id );
		if ( $pendiente > 0 ) {
			$url = (string) get_post_meta( $pendiente, '_convoca_members_payment_url', true );
			if ( '' === $url ) {
				$url = self::url_pago_pendiente( $pendiente );
				if ( '' !== $url ) {
					update_post_meta( $pendiente, '_convoca_members_payment_url', $url );
				}
			}
			if ( '' !== $url ) {
				return new \WP_REST_Response(
					array(
						'success'     => true,
						'payment_url' => $url,
						'pago_id'     => $pendiente,
						'reused'      => true,
					)
				);
			}
		}

		// El método sale del plan; si no admite tarjeta, no se fuerza (#128).
		$metodos = array_values( array_filter( array_map( 'sanitize_key', (array) ( $plan_data['payment_methods'] ?? array() ) ) ) );
		$metodo  = in_array( 'tarjeta', $metodos, true ) ? 'tarjeta' : ( $metodos[0] ?? 'tarjeta' );

		$payment = \Convoca\Gateway\convoca_gateway_create_payment(
			array(
				'amount_cents' => (int) round( $importe * 100 ),
				'method'       => $metodo,
				'origin'       => 'members',
				'origin_id'    => $member_id,
				'product_desc' => mb_substr( 'RENOVACIÓN ' . strtoupper( get_bloginfo( 'name' ) ) . ' - ' . strtoupper( $plan_data['label'] ?? 'SOCIO' ), 0, 125 ),
				'payer_email'  => get_post_meta( $member_id, '_convoca_email', true ),
				'redirect_ok'  => home_url( '/pago-ok/' ),
				'redirect_ko'  => home_url( '/pago-ko/' ),
			)
		);

		if ( is_wp_error( $payment ) ) {
			return new \WP_REST_Response( array( 'error' => $payment->get_error_message() ), 400 );
		}

		update_post_meta( $member_id, '_convoca_pago_id', $payment['pago_id'] );
		update_post_meta( $payment['pago_id'], '_convoca_members_payment_url', $payment['payment_url'] );
		\Convoca\Core\Logger::info( "Renovación manual solicitada (Pago #{$payment['pago_id']}) para el miembro #$member_id.", 'Members/Renewal', $member_id );

		return new \WP_REST_Response(
			array(
				'success'     => true,
				'payment_url' => $payment['payment_url'],
				'pago_id'     => $payment['pago_id'],
			)
		);
	}

	/**
	 * Update member profile fields.
	 *
	 * Rules:
	 * - email: only applied after confirmation via link (pending email flow).
	 * - cumpleaños: only settable once, never overwritten.
	 * - dirección / teléfono: freely updatable.
	 */
	public function update_profile( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();
		$miembro   = get_post( $member_id );

		if ( ! $miembro || $miembro->post_type !== 'miembro' ) {
			return new \WP_REST_Response( array( 'error' => __( 'Miembro no encontrado.', 'convoca-members' ) ), 404 );
		}

		$changes = array();

		// ── Dirección ──
		$direccion = sanitize_text_field( $request->get_param( 'direccion' ) ?? '' );
		if ( $request->get_param( 'direccion' ) !== null ) {
			// Es un campo cifrado: la única puerta es `guardar_meta()`, que cifra (members#189).
			Datos_Socio::guardar_meta( (int) $member_id, 'direccion', $direccion );
			$changes[] = 'direccion';
		}

		// ── Teléfono ──
		$telefono = sanitize_text_field( $request->get_param( 'telefono' ) ?? '' );
		if ( $request->get_param( 'telefono' ) !== null ) {
			$anterior = (string) get_post_meta( $member_id, '_convoca_telefono', true );

			update_post_meta( $member_id, '_convoca_telefono', $telefono );

			// Verificar un número no verifica el siguiente (members#198). Antes, un número nuevo heredaba
			// `_convoca_telefono_verificado = 1` del anterior y quedaba como comprobado sin comprobarlo.
			if ( $telefono !== $anterior ) {
				delete_post_meta( $member_id, '_convoca_telefono_verificado' );
			}

			$changes[] = 'telefono';
		}

		// ── Cumpleaños (una sola vez) ──
		$cumpleanos = sanitize_text_field( $request->get_param( 'cumpleanos' ) ?? '' );
		$actual_c   = Datos_Socio::fecha_nacimiento( (int) $member_id );
		if ( $request->get_param( 'cumpleanos' ) !== null && ! empty( $cumpleanos ) ) {
			if ( ! empty( $actual_c ) ) {
				return new \WP_REST_Response(
					array(
						'error'   => __( 'El cumpleaños ya está establecido y no puede modificarse.', 'convoca-members' ),
						'changes' => $changes,
					),
					400
				);
			}
			// Validate YYYY-MM-DD and not in the future.
			//
			// La fecha se guarda **tal cual se escribió**. Antes se pasaba por `strtotime()` + `gmdate()`: en
			// Europe/Madrid (UTC+2) las 00:00 del día 17 son las 22:00 del 16 en UTC, así que **todos** los
			// cumpleaños se guardaban un día antes y el saludo llegaría el día equivocado.
			$fecha = \DateTime::createFromFormat( '!Y-m-d', $cumpleanos );
			if ( ! $fecha || $fecha->format( 'Y-m-d' ) !== $cumpleanos || $fecha > new \DateTime( 'today' ) ) {
				return new \WP_REST_Response( array( 'error' => __( 'Fecha de cumpleaños no válida.', 'convoca-members' ) ), 400 );
			}
			update_post_meta( $member_id, '_convoca_fecha_nacimiento', $fecha->format( 'Y-m-d' ) );
			// Se conserva el meta antiguo solo como espejo de compatibilidad (#140).
			update_post_meta( $member_id, '_convoca_cumpleanos', $fecha->format( 'Y-m-d' ) );
			$changes[] = 'cumpleanos';
		}

		// ── Email (solo tras confirmación) ──
		//
		// Se mira el correo **pedido**, no el saneado. `sanitize_email()` de WordPress ya devuelve '' cuando el correo
		// no es válido, así que la guarda de antes —`! empty( $nuevo_email )`— era falsa justo en el caso del correo
		// malo: el `is_email()` de dentro nunca se ejecutaba, mandar `email: 'no-es-correo'` respondía **200** y el
		// socio veía «guardado» sin que su correo cambiara. Ni error, ni aviso (members#78).
		$email_pedido = $request->get_param( 'email' );
		$email_actual = get_post_meta( $member_id, '_convoca_email', true );

		if ( null !== $email_pedido && '' !== trim( (string) $email_pedido ) ) {
			$nuevo_email = sanitize_email( (string) $email_pedido );

			if ( ! is_email( $nuevo_email ) ) {
				return new \WP_REST_Response( array( 'error' => __( 'Email no válido.', 'convoca-members' ) ), 400 );
			}
		} else {
			$nuevo_email = '';
		}

		if ( '' !== $nuevo_email && $nuevo_email !== $email_actual ) {

			// Check not used by another member.
			$duplicate = get_posts(
				array(
					'post_type'      => 'miembro',
					'posts_per_page' => 1,
					'meta_query'     => array(
						array(
							'key'   => '_convoca_email',
							'value' => $nuevo_email,
						),
					),
					'fields'         => 'ids',
					'exclude'        => array( $member_id ),
				)
			);
			if ( ! empty( $duplicate ) ) {
				return new \WP_REST_Response( array( 'error' => __( 'Ese email ya está en uso por otro socio.', 'convoca-members' ) ), 400 );
			}

			// Generate confirmation token (24h validity).
			$token = wp_generate_password( 32, false );
			update_post_meta( $member_id, '_convoca_email_pendiente', $nuevo_email );
			update_post_meta( $member_id, '_convoca_email_token', $token );
			update_post_meta( $member_id, '_convoca_email_token_exp', time() + DAY_IN_SECONDS );

			// Send confirmation link.
			$confirm_url = add_query_arg(
				array(
					'convoca_confirm_email' => 1,
					'member'                => $member_id,
					'token'                 => $token,
				),
				Mi_Area::url_area()
			);
			\Convoca\Core\Utils::do_action( 'convoca_members_email_confirm', 'convoca_email_confirm', $member_id, $confirm_url, $nuevo_email );

			$changes[] = 'email_pendiente';
		}

		return new \WP_REST_Response(
			array(
				'success'         => true,
				'changes'         => $changes,
				'email_pendiente' => ! empty( get_post_meta( $member_id, '_convoca_email_pendiente', true ) ),
			)
		);
	}

	/**
	 * Confirm a pending email change via token.
	 */
	public function confirm_email( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();
		$token     = sanitize_text_field( $request->get_param( 'token' ) ?? '' );
		$stored    = get_post_meta( $member_id, '_convoca_email_token', true );
		$exp       = (int) get_post_meta( $member_id, '_convoca_email_token_exp', true );
		$pendiente = get_post_meta( $member_id, '_convoca_email_pendiente', true );

		if ( empty( $token ) || empty( $stored ) || empty( $pendiente ) || ! hash_equals( $stored, $token ) ) {
			// Sin pendiente, aplicar el cambio dejaba la ficha sin correo (members#190).
			return new \WP_REST_Response( array( 'error' => __( 'Token de confirmación no válido.', 'convoca-members' ) ), 400 );
		}
		if ( time() > $exp ) {
			return new \WP_REST_Response( array( 'error' => __( 'El enlace de confirmación ha caducado. Solicítalo de nuevo.', 'convoca-members' ) ), 400 );
		}

		if ( ! Datos_Socio::sincronizar_email_usuario( $member_id, (string) $pendiente ) ) {
			return new \WP_REST_Response( array( 'error' => __( 'Ese correo ya pertenece a otra cuenta.', 'convoca-members' ) ), 409 );
		}

		// Apply the email and clean up.
		update_post_meta( $member_id, '_convoca_email', $pendiente );
		delete_post_meta( $member_id, '_convoca_email_pendiente' );
		delete_post_meta( $member_id, '_convoca_email_token' );
		delete_post_meta( $member_id, '_convoca_email_token_exp' );

		\Convoca\Core\Utils::do_action( 'convoca_members_email_cambiado', 'convoca_email_cambiado', $member_id, $pendiente );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'email'   => $pendiente,
			)
		);
	}

	/**
	 * Start phone verification: sends a confirmation link to the member's email.
	 */
	public function verify_phone( \WP_REST_Request $request ): \WP_REST_Response {
		$member_id = Member_Auth::get_current_member_id();
		$miembro   = get_post( $member_id );

		if ( ! $miembro || $miembro->post_type !== 'miembro' ) {
			return new \WP_REST_Response( array( 'error' => __( 'Miembro no encontrado.', 'convoca-members' ) ), 404 );
		}

		$telefono = get_post_meta( $member_id, '_convoca_telefono', true );
		if ( empty( $telefono ) ) {
			return new \WP_REST_Response(
				array( 'error' => __( 'Guarda primero tu número de teléfono en el perfil.', 'convoca-members' ) ),
				400
			);
		}

		// Already verified? no-op success.
		if ( '1' === get_post_meta( $member_id, '_convoca_telefono_verificado', true ) ) {
			return new \WP_REST_Response(
				array(
					'success'  => true,
					'verified' => true,
				)
			);
		}

		// Generate confirmation token (24h).
		$token = wp_generate_password( 24, false );
		update_post_meta( $member_id, '_convoca_telefono_token', $token );
		update_post_meta( $member_id, '_convoca_telefono_token_exp', time() + DAY_IN_SECONDS );

		$confirm_url = add_query_arg(
			array(
				'convoca_confirm_phone' => 1,
				'member'                => $member_id,
				'token'                 => $token,
			),
			Mi_Area::url_area()
		);

		// Send the confirmation link to the member's email.
		\Convoca\Core\Utils::do_action( 'convoca_members_email_verify_phone', 'convoca_email_verify_phone', $member_id, $confirm_url, $telefono );

		return new \WP_REST_Response(
			array(
				'success'  => true,
				'verified' => false,
				'email'    => get_post_meta( $member_id, '_convoca_email', true ),
			)
		);
	}
}
