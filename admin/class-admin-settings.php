<?php

/**
 * Convoca Members
 *
 * @package    Convoca\Members
 * @subpackage Admin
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
 * Settings page: general settings + plans + email template editor.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Settings {

	private const CACHE_KEY = 'convoca_members_diagnostic_cache';

	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'handle_custom_save' ) );

		// El desbloqueo de intentos se atiende desde aquí porque esta clase se instancia en CADA petición
		// del panel (a diferencia de otras que solo existen al pintar su pantalla, y entonces el gancho no
		// llega nunca). Medido con el botón del consentimiento, que fallaba por eso mismo (members#41).
		add_action( 'admin_post_convoca_desbloquear_intentos', array( $this, 'desbloquear_intentos' ) );
	}

	public function handle_custom_save(): void {
		if ( ! isset( $_POST['_convoca_settings_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( wp_unslash( $_POST['_convoca_settings_nonce'] ), 'convoca_members_settings_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos.', 'convoca-members' ) );
		}

		if ( isset( $_POST['convoca_save_settings'] ) && $_POST['convoca_save_settings'] === 'general' ) {
			$raw    = $_POST['convoca_members_settings'] ?? array();
			$raw    = is_array( $raw ) ? $raw : array();
			$previo = get_option( 'convoca_members_settings', array() );
			$previo = is_array( $previo ) ? $previo : array();

			// Un checkbox desmarcado no viaja en el POST: se trata como 0 en vez de conservar el 1 antiguo.
			$merged                    = array_merge( $previo, $raw );
			$merged['copy_all_emails'] = empty( $raw['copy_all_emails'] ) ? 0 : 1;

			// Pasar por el mismo saneador que usa options.php: enlaces, textareas y rangos.
			$settings = $this->sanitize_settings( $merged );
			update_option( 'convoca_members_settings', $settings );

			// Tema de los documentos (opción compartida del ecosistema, default light).
			if ( isset( $_POST['convoca_document_theme'] ) ) {
				$theme = sanitize_key( wp_unslash( $_POST['convoca_document_theme'] ) );
				\Convoca\Core\Utils::set_document_theme( $theme );
			}

			wp_safe_redirect( add_query_arg( 'updated', '1', wp_get_referer() ) );
			exit;
		}
	}

	public function register_settings(): void {
		register_setting(
			'convoca_members_settings_group',
			'convoca_members_settings',
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
		register_setting(
			'convoca_members_plans_group',
			'convoca_members_plans',
			array(
				'sanitize_callback' => array( $this, 'sanitize_plans' ),
			)
		);
		register_setting(
			'convoca_members_volunteers_group',
			'convoca_volunteer_fields',
			array(
				'sanitize_callback' => array( $this, 'sanitize_volunteer_fields' ),
			)
		);
		register_setting(
			'convoca_members_volunteers_group',
			'convoca_volunteer_legal_text',
			array(
				'sanitize_callback' => 'wp_kses_post',
			)
		);
		register_setting(
			'convoca_members_gamification_group',
			'convoca_gamification_tracks',
			array(
				'sanitize_callback' => array( $this, 'sanitize_gamification_tracks' ),
			)
		);
	}

	/**
	 * Documentación del método.
	 *
	 * @return array<string, mixed>
	 */
	/**
	 * Convierte el texto del ajuste («Etiqueta | URL» por línea) en la lista que consume el panel.
	 *
	 * @param string $texto Líneas del formulario.
	 * @return array<int, array{label: string, url: string}>
	 */
	private static function parse_panel_links( string $texto ): array {
		$enlaces = array();

		foreach ( (array) preg_split( '/\R/', $texto ) as $linea ) {
			$linea = trim( (string) $linea );
			if ( '' === $linea ) {
				continue;
			}

			$partes = array_map( 'trim', explode( '|', $linea, 2 ) );
			if ( count( $partes ) < 2 ) {
				continue;
			}

			$label = sanitize_text_field( $partes[0] );
			$url   = esc_url_raw( $partes[1] );
			if ( '' === $label || '' === $url ) {
				continue;
			}

			$enlaces[] = array(
				'label' => $label,
				'url'   => $url,
			);
		}

		return $enlaces;
	}

	/**
	 * La lista guardada, de vuelta a texto para el formulario.
	 *
	 * @param mixed $enlaces Lista guardada.
	 * @return string
	 */
	private static function panel_links_a_texto( mixed $enlaces ): string {
		$lineas = array();

		foreach ( (array) $enlaces as $enlace ) {
			if ( is_array( $enlace ) && ! empty( $enlace['label'] ) && ! empty( $enlace['url'] ) ) {
				$lineas[] = $enlace['label'] . ' | ' . $enlace['url'];
			}
		}

		return implode( "\n", $lineas );
	}

	/**
	 * Sanea y guarda los ajustes.
	 *
	 * @param mixed $input Datos del formulario.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( mixed $input ): array {
		delete_option( self::CACHE_KEY );
		if ( ! is_array( $input ) ) {
			return array();
		}
		$input = wp_unslash( $input );
		return array(
			'admin_email'             => sanitize_email( $input['admin_email'] ?? '' ),
			'admin_email_domains'     => sanitize_text_field( $input['admin_email_domains'] ?? '' ),
			// Copia al administrador de todos los correos enviados a los interesados
			// (la consume Convoca\Core\Email_Copy). Marcado por defecto.
			'copy_all_emails'         => empty( $input['copy_all_emails'] ) ? 0 : 1,
			'iban'                    => sanitize_text_field( $input['iban'] ?? '' ),
			// DNI en el alta de socio y en voluntariado (#90). Por defecto, obligatorio: es el
			// comportamiento anterior y no cambia nada en los sitios que ya están en marcha.
			'dni_modo'                => in_array( $input['dni_modo'] ?? '', array( 'obligatorio', 'opcional', 'no' ), true )
				? (string) $input['dni_modo']
				: 'obligatorio',
			'rgpd_version'            => sanitize_text_field( $input['rgpd_version'] ?? '1.0' ),
			// Identidad y documentos de la entidad: sin marca de proveedor ni URLs de Google Drive
			// cocinadas (convoca-members#12). Vacío = nombre del sitio y documentos sin enlace.
			'entity_name'             => sanitize_text_field( $input['entity_name'] ?? '' ),
			'doc_codigo_etico'        => esc_url_raw( $input['doc_codigo_etico'] ?? '' ),
			'doc_voluntariado'        => esc_url_raw( $input['doc_voluntariado'] ?? '' ),
			// A dónde van los avisos de horas pendientes de aprobar (petición de JC, 16/10/2026). Vacío =
			// al correo de administración, que es donde ya llegan los demás avisos.
			'voluntariado_email'      => sanitize_email( $input['voluntariado_email'] ?? '' ),
			// Las preguntas de la entrevista inicial, una por línea: cada organización tiene las suyas
			// (decisión de JC, 16/10/2026). Sin preguntas, la entrevista se resuelve marcándola como hecha.
			'entrevista_preguntas'    => sanitize_textarea_field( $input['entrevista_preguntas'] ?? '' ),
			// Enlaces del panel de socio: cada sitio pone los suyos y no hay límite. Se guardan como
			// lista de etiqueta+URL; el filtro `convoca_mi_area_links` sigue mandando sobre ellos.
			'panel_links'             => self::parse_panel_links( (string) ( $input['panel_links_text'] ?? '' ) ),
			'doc_protocolo'           => esc_url_raw( $input['doc_protocolo'] ?? '' ),
			'sender_name'             => sanitize_text_field( $input['sender_name'] ?? get_bloginfo( 'name' ) ),
			'min_age'                 => (int) ( $input['min_age'] ?? 0 ),
			'email_provider'          => sanitize_key( $input['email_provider'] ?? 'wpmail' ),
			'mailgun_api_key'         => sanitize_text_field( $input['mailgun_api_key'] ?? '' ),
			'mailgun_domain'          => sanitize_text_field( $input['mailgun_domain'] ?? '' ),
			'mailgun_region'          => sanitize_key( $input['mailgun_region'] ?? '' ),
			// Grace period: days after renewal before benefits are lost
			// (suspendido, default 1) and before automatic baja (default 30).
			'grace_suspend_days'      => max( 0, min( 30, (int) ( $input['grace_suspend_days'] ?? 1 ) ) ),
			'grace_baja_days'         => max( 1, min( 90, (int) ( $input['grace_baja_days'] ?? 30 ) ) ),
			// Automatic renewal retries (token charge policy).
			'auto_renew_max_attempts' => max( 1, min( 10, (int) ( $input['auto_renew_max_attempts'] ?? 3 ) ) ),
			'auto_renew_retry_days'   => max( 1, min( 30, (int) ( $input['auto_renew_retry_days'] ?? 5 ) ) ),
		);
	}

		/**
	 * Convierte un número escrito por una persona a `float`.
	 *
	 * `(float) '25,50'` da **25**: PHP corta en la coma. En España la coma es el separador decimal y así lo manda el
	 * formulario, así que un precio de 25,50 € se guardaba como 25 € (members#67). Se aceptan las dos formas.
	 *
	 * @param mixed $valor Valor del formulario.
	 * @return float
	 */
	private static function a_decimal( $valor ): float {
		return (float) str_replace( ',', '.', trim( (string) $valor ) );
	}

	/**
	 * Documentación del método.
	 *
	 * @return array<string, mixed>
	 */
	public function sanitize_plans( mixed $input ): array {
		delete_option( self::CACHE_KEY );
		if ( ! is_array( $input ) ) {
			return array();
		}
		$input     = wp_unslash( $input );
		$sanitized = array();

		foreach ( $input as $key => $plan ) {
			// If checking for removal/inactive, logic goes here.
			// We use the key provided in the input, ensuring it's safe.
			$key = sanitize_key( $key );
			if ( empty( $key ) ) {
				continue;
			}

			// `max( 0.0, ... )`: un precio o unas horas negativas no significan nada y se guardaban tal cual. Un plan a
			// -50 € deja el cobro roto y el socio sin poder renovar; el contraste está en `sanitize_settings()`, que
			// acota sus números con `max`/`min` y aquí no había ninguna cota (members#77).
			//
			// `(array)`: `$plan['payment_methods'] ?? array()` protege del campo ausente pero NO de que llegue una
			// cadena, y entonces `array_map()` revienta con `TypeError` en PHP 8 — durante el guardado, dejando los
			// ajustes a medias (members#77).
			$sanitized[ $key ] = array(
				'label'           => sanitize_text_field( $plan['label'] ?? '' ),
				'price'           => max( 0.0, self::a_decimal( $plan['price'] ?? 0 ) ),
				'hours'           => max( 0.0, self::a_decimal( $plan['hours'] ?? 0 ) ),
				'modalidad'       => sanitize_text_field( $plan['modalidad'] ?? 'Numerario' ),
				'payment_methods' => array_map( 'sanitize_text_field', (array) ( $plan['payment_methods'] ?? array() ) ),
				'url_bizum'       => sanitize_url( $plan['url_bizum'] ?? '' ),
				'url_tarjeta'     => sanitize_url( $plan['url_tarjeta'] ?? '' ),
				// `array_values` **no** es cosmético: `array_filter` conserva las claves originales, así
				// que «A\n\nB» quedaba como `[0 => 'A', 2 => 'B']`. Al serializar a JSON eso deja de ser
				// una lista y pasa a ser un objeto `{"0":…,"2":…}`, y el front lo recorre mal. Además
				// `array_filter` sin callback tira el `'0'`, que es una ventaja legítima (members#67).
				'advantages'      => array_values( array_filter( array_map( 'trim', explode( "\n", (string) ( $plan['advantages_raw'] ?? '' ) ) ), static fn( $v ) => '' !== (string) $v ) ),
				'active'          => isset( $plan['active'] ) ? (bool) $plan['active'] : false,
				'order'           => (int) ( $plan['order'] ?? 0 ),
				'emoji'           => sanitize_text_field( $plan['emoji'] ?? '' ),
				'description'     => sanitize_textarea_field( $plan['description'] ?? '' ),
			);
		}

		// Sort by order.
		uasort(
			$sanitized,
			function ( $a, $b ) {
				return $a['order'] <=> $b['order'];
			}
		);

		return $sanitized;
	}

	/**
	 * Documentación del método.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function sanitize_volunteer_fields( mixed $input ): array {
		delete_option( self::CACHE_KEY );
		if ( ! is_array( $input ) ) {
			return array();
		}
		$input     = wp_unslash( $input );
		$sanitized = array();
		foreach ( $input as $field ) {
			$name = sanitize_key( $field['name'] ?? '' );
			if ( empty( $name ) ) {
				continue;
			}
			$sanitized[] = array(
				'name'     => $name,
				'label'    => sanitize_text_field( $field['label'] ?? '' ),
				'type'     => sanitize_key( $field['type'] ?? 'text' ),
				'options'  => sanitize_textarea_field( $field['options'] ?? '' ),
				'required' => ! empty( $field['required'] ),
			);
		}
		return $sanitized;
	}

	/**
	 * Sanitize gamification tracks saved from admin.
	 *
	 * @param  mixed $input Raw POST data.
	 * @return array Sanitized track config.
	 * @return array<string, mixed>
	 */
	public function sanitize_gamification_tracks( $input ): array {
		if ( ! is_array( $input ) ) {
			return array();
		}
		$sanitized = array();
		foreach ( $input as $track_key => $track ) {
			$tk          = sanitize_key( $track_key );
			$valid_plans = array_keys( \Convoca\Members\CPT_Miembro::get_plans() );
			if ( ! in_array( $tk, $valid_plans, true ) ) {
				continue;
			}
			$sanitized[ $tk ] = array(
				'label'  => sanitize_text_field( $track['label'] ?? '' ),
				'levels' => array(),
			);
			if ( isset( $track['levels'] ) && is_array( $track['levels'] ) ) {
				foreach ( $track['levels'] as $i => $level ) {
					$idx                                = (int) $i;
					$sanitized[ $tk ]['levels'][ $idx ] = array(
						'name'  => sanitize_text_field( $level['name'] ?? '' ),
						'emoji' => sanitize_text_field( $level['emoji'] ?? '' ),
						'hours' => self::a_decimal( $level['hours'] ?? 0 ),
						'color' => sanitize_hex_color( $level['color'] ?? '' ) ?: '#000000',
						'desc'  => sanitize_textarea_field( $level['desc'] ?? '' ),
					);
				}
			}
		}
		return $sanitized;
	}

	private function get_active_tab(): string {
		return isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
	}

	/**
	 * Levanta un bloqueo de intentos desde el panel (members#46).
	 *
	 * Antes había que tocar la base de datos a mano: quien administra no tenía ningún botón, y el socio se
	 * quedaba fuera hasta que caducara el bloqueo.
	 */
	public function desbloquear_intentos(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permiso para levantar bloqueos.', 'convoca-members' ) );
		}

		check_admin_referer( 'convoca_desbloquear_intentos' );

		$clave = sanitize_text_field( wp_unslash( $_GET['clave'] ?? '' ) );
		$hecho = \Convoca\Core\Utils::rate_limit_clear( $clave );

		if ( $hecho ) {
			\Convoca\Core\Logger::info( 'Bloqueo de intentos levantado desde el panel: ' . $clave, 'Members/Admin' );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'                 => 'conv-members-settings',
					'tab'                  => 'seguridad',
					'convoca_desbloqueado' => $hecho ? '1' : '0',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * La pestaña «Intentos bloqueados»: quién está cortado, desde cuándo y el botón para levantarlo.
	 */
	public function render_seguridad_tab(): void {
		$bloqueos = \Convoca\Core\Utils::rate_limit_blocks();

		echo '<h2>🔒 ' . esc_html__( 'Intentos bloqueados', 'convoca-members' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'La protección corta los intentos repetidos para que nadie inunde el formulario. Aquí ves quién está cortado ahora mismo y puedes levantarlo sin tocar la base de datos.', 'convoca-members' ) . '</p>';

		if ( isset( $_GET['convoca_desbloqueado'] ) ) {
			$ok = '1' === sanitize_text_field( wp_unslash( $_GET['convoca_desbloqueado'] ) );
			echo '<div class="convoca-alert ' . ( $ok ? 'convoca-alert--success' : 'convoca-alert--warning' ) . '" style="display:block;margin:14px 0;"><p>'
				. esc_html( $ok ? __( 'Bloqueo levantado. Ya puede volver a intentarlo.', 'convoca-members' ) : __( 'No había nada que levantar (puede que ya hubiera caducado).', 'convoca-members' ) )
				. '</p></div>';
		}

		if ( empty( $bloqueos ) ) {
			echo '<div class="convoca-alert convoca-alert--success" style="display:block;margin:20px 0;"><p>✅ '
				. esc_html__( 'No hay ningún bloqueo activo.', 'convoca-members' ) . '</p></div>';

			return;
		}

		echo '<table class="widefat striped" style="max-width:900px;margin-top:16px;"><thead><tr>';
		foreach ( array( __( 'Quién', 'convoca-members' ), __( 'Formulario', 'convoca-members' ), __( 'Intentos', 'convoca-members' ), __( 'Bloqueado hasta', 'convoca-members' ), '' ) as $conv_th ) {
			echo '<th>' . esc_html( $conv_th ) . '</th>';
		}
		echo '</tr></thead><tbody>';

		foreach ( $bloqueos as $conv_b ) {
			$conv_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=convoca_desbloquear_intentos&clave=' . rawurlencode( (string) $conv_b['clave'] ) ),
				'convoca_desbloquear_intentos'
			);

			echo '<tr>';
			echo '<td>' . esc_html( (string) $conv_b['quien'] ) . '<br><small>' . esc_html( $conv_b['es_persona'] ? __( 'una persona', 'convoca-members' ) : __( 'una conexión (puede afectar a varias personas)', 'convoca-members' ) ) . '</small></td>';
			echo '<td><code>' . esc_html( (string) $conv_b['accion'] ) . '</code></td>';
			echo '<td>' . (int) $conv_b['intentos'] . '</td>';
			$fecha_bloqueo = wp_date( 'd/m/Y H:i', (int) $conv_b['bloqueado_hasta'] );
			echo '<td>' . esc_html( false === $fecha_bloqueo ? '—' : $fecha_bloqueo ) . '</td>';
			echo '<td><a class="button button-primary" href="' . esc_url( $conv_url ) . '">' . esc_html__( 'Desbloquear', 'convoca-members' ) . '</a></td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	public function render(): void {
		$active_tab = $this->get_active_tab();
		?>
		<div class="wrap conv-members-settings-wrap">
			<div class="conv-admin-header" style="display: flex; align-items: center; gap: 20px; margin-bottom: 20px;">
				<img src="<?php echo esc_url( CONVOCA_IMAGES_URL . 'logo.png' ); ?>" alt="Convoca Members" style="width: 80px; height: 80px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
				<div>
					<h1 style="margin: 0; padding: 0;"><?php esc_html_e( 'Ajustes — Miembros Convoca', 'convoca-members' ); ?></h1>
					<p style="margin: 5px 0 0; color: #666; font-size: 1.1em;"><?php esc_html_e( 'Gestión de socios, planes y comunicaciones', 'convoca-members' ); ?></p>
				</div>
			</div>

			<nav class="nav-tab-wrapper">
				<a href="?page=conv-members-settings&tab=general"
					class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'General', 'convoca-members' ); ?>
				</a>
				<a href="?page=conv-members-settings&tab=plans"
					class="nav-tab <?php echo $active_tab === 'plans' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Planes de Socio', 'convoca-members' ); ?>
				</a>
				<a href="?page=conv-members-settings&tab=emails"
					class="nav-tab <?php echo $active_tab === 'emails' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Plantillas de Email', 'convoca-members' ); ?>
				</a>
				<a href="?page=conv-members-settings&tab=volunteers"
					class="nav-tab <?php echo $active_tab === 'volunteers' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Campos Voluntariado', 'convoca-members' ); ?>
				</a>
				<?php if ( \Convoca\Core\License_Manager::has_pro( 'gamification' ) ) : ?>
				<a href="?page=conv-members-settings&tab=gamification"
					class="nav-tab <?php echo $active_tab === 'gamification' ? 'nav-tab-active' : ''; ?>">
					🏆 <?php esc_html_e( 'Gamificación', 'convoca-members' ); ?>
				</a>
				<?php endif; ?>
				<a href="?page=conv-members-settings&tab=status"
					class="nav-tab <?php echo $active_tab === 'status' ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Estado', 'convoca-members' ); ?>
				</a>
				<a href="?page=conv-members-settings&tab=seguridad"
					class="nav-tab <?php echo $active_tab === 'seguridad' ? 'nav-tab-active' : ''; ?>">
					🔒 <?php esc_html_e( 'Intentos bloqueados', 'convoca-members' ); ?>
					<?php
					// Con el número delante cuando hay algo que mirar: si está en cero, no hace falta gritar.
					$conv_bloqueos = \Convoca\Core\Utils::rate_limit_blocks();
					if ( ! empty( $conv_bloqueos ) ) {
						echo ' <span class="awaiting-mod">' . (int) count( $conv_bloqueos ) . '</span>';
					}
					?>
				</a>
			</nav>

			<?php \Convoca\Core\Utils::render_stored_notices(); ?>

			<div class="conv-settings-content">
				<?php
				switch ( $active_tab ) {
					case 'plans':
						$this->render_plans_tab();
						break;
					case 'emails':
						$this->render_emails_tab();
						break;
					case 'volunteers':
						$this->render_volunteers_tab();
						break;
					case 'gamification':
						if ( \Convoca\Core\License_Manager::has_pro( 'gamification' ) ) {
							$this->render_gamification_tab();
						} else {
							echo '<div class="convoca-alert convoca-alert--info" style="display:block;margin:20px 0;"><p>🔒 <strong>' . esc_html__( 'Gamificación', 'convoca-members' ) . '</strong> ' . esc_html__( 'es una funcionalidad PRO.', 'convoca-members' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=convoca-license' ) ) . '">' . esc_html__( 'Activa tu licencia', 'convoca-members' ) . '</a> ' . esc_html__( 'para desbloquear badges, niveles y puntos de voluntariado.', 'convoca-members' ) . '</p></div>';
						}
						break;
					case 'status':
						$this->render_status_tab();
						break;
					case 'seguridad':
						$this->render_seguridad_tab();
						break;
					case 'general':
					default:
						$this->render_general_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	public function render_general_tab(): void {
		$settings = get_option( 'convoca_members_settings', array() );
		$dni_modo = \Convoca\Members\Opciones::dni_modo();
		?>
		<form method="post">
			<?php wp_nonce_field( 'convoca_members_settings_save', '_convoca_settings_nonce' ); ?>
			<input type="hidden" name="convoca_save_settings" value="general">

			<div class="convoca-field">
				<label for="admin_email"><?php esc_html_e( 'Email administrador', 'convoca-members' ); ?></label>
				<input type="email" id="admin_email" name="convoca_members_settings[admin_email]"
					value="<?php echo esc_attr( $settings['admin_email'] ?? '' ); ?>">
				<small class="convoca-small"><?php esc_html_e( 'Recibe la copia de los correos que se envían a los interesados.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="admin_email_domains"><?php esc_html_e( 'Dominios de correo del equipo', 'convoca-members' ); ?></label>
				<input type="text" id="admin_email_domains" name="convoca_members_settings[admin_email_domains]"
					value="<?php echo esc_attr( $settings['admin_email_domains'] ?? '' ); ?>">
				<small class="convoca-small"><?php esc_html_e( 'Separados por «|». Las plantillas que nombran un correo de estos dominios lo sustituyen por el email configurado arriba. Vacío = el dominio de ese email.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="dni_modo"><?php esc_html_e( 'DNI/NIE en los formularios', 'convoca-members' ); ?></label>
				<select id="dni_modo" name="convoca_members_settings[dni_modo]">
					<option value="obligatorio" <?php selected( $dni_modo, 'obligatorio' ); ?>><?php esc_html_e( 'Obligatorio', 'convoca-members' ); ?></option>
					<option value="opcional" <?php selected( $dni_modo, 'opcional' ); ?>><?php esc_html_e( 'Opcional', 'convoca-members' ); ?></option>
					<option value="no" <?php selected( $dni_modo, 'no' ); ?>><?php esc_html_e( 'No pedirlo', 'convoca-members' ); ?></option>
				</select>
				<small class="convoca-small"><?php esc_html_e( 'Se aplica al alta de socio y al formulario de voluntariado. Con «No pedirlo» el campo no se muestra ni se guarda; el DNI del tutor de un menor sigue siendo obligatorio.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label class="convoca-checkbox">
					<input type="checkbox" id="copy_all_emails" name="convoca_members_settings[copy_all_emails]" value="1"
						<?php checked( (int) ( $settings['copy_all_emails'] ?? 1 ), 1 ); ?>>
					<?php esc_html_e( 'Enviar copia de los correos a la administración', 'convoca-members' ); ?>
				</label>
				<small class="convoca-small"><?php esc_html_e( 'Los correos de una actividad se copian a sus monitores; el resto, al email administrador.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="sender_name"><?php esc_html_e( 'Nombre remitente emails', 'convoca-members' ); ?></label>
				<input type="text" id="sender_name" name="convoca_members_settings[sender_name]"
					value="<?php echo esc_attr( $settings['sender_name'] ?? get_bloginfo( 'name' ) ); ?>">
			</div>

			<div class="convoca-field">
				<label for="iban"><?php esc_html_e( 'IBAN para transferencias', 'convoca-members' ); ?></label>
				<input type="text" id="iban" name="convoca_members_settings[iban]"
					value="<?php echo esc_attr( $settings['iban'] ?? '' ); ?>" placeholder="ES00 0000 0000 0000 0000 0000">
			</div>

			<h3><?php esc_html_e( 'Proveedor de email (verificación y avisos)', 'convoca-members' ); ?></h3>
			<p class="convoca-small"><?php esc_html_e( 'El proveedor de email envía los correos de confirmación de email y las notificaciones a socios.', 'convoca-members' ); ?></p>

			<div class="convoca-field">
				<label for="email_provider"><?php esc_html_e( 'Proveedor', 'convoca-members' ); ?></label>
				<select id="email_provider" name="convoca_members_settings[email_provider]">
					<option value="wpmail" <?php selected( $settings['email_provider'] ?? 'wpmail', 'wpmail' ); ?>>
						<?php esc_html_e( 'WordPress (wp_mail)', 'convoca-members' ); ?>
					</option>
					<option value="mailgun" <?php selected( $settings['email_provider'] ?? '', 'mailgun' ); ?>>
						<?php esc_html_e( 'Mailgun', 'convoca-members' ); ?>
					</option>
				</select>
				<small class="convoca-small"><?php esc_html_e( 'wp_mail usa el correo configurado en WordPress. Mailgun requiere API key y dominio.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="mailgun_api_key"><?php esc_html_e( 'Mailgun API Key', 'convoca-members' ); ?></label>
				<input type="password" id="mailgun_api_key" name="convoca_members_settings[mailgun_api_key]"
					value="<?php echo esc_attr( $settings['mailgun_api_key'] ?? '' ); ?>" placeholder="key-...">
			</div>

			<div class="convoca-field">
				<label for="mailgun_domain"><?php esc_html_e( 'Mailgun Domain', 'convoca-members' ); ?></label>
				<input type="text" id="mailgun_domain" name="convoca_members_settings[mailgun_domain]"
					value="<?php echo esc_attr( $settings['mailgun_domain'] ?? '' ); ?>" placeholder="mg.tudominio.com">
			</div>

			<div class="convoca-field">
				<label for="mailgun_region"><?php esc_html_e( 'Mailgun Region', 'convoca-members' ); ?></label>
				<select id="mailgun_region" name="convoca_members_settings[mailgun_region]">
					<option value="" <?php selected( $settings['mailgun_region'] ?? '', '' ); ?>>US (api.mailgun.net)</option>
					<option value="eu" <?php selected( $settings['mailgun_region'] ?? '', 'eu' ); ?>>EU (api.eu.mailgun.net)</option>
				</select>
			</div>

			<div class="convoca-field">
				<label for="rgpd_version"><?php esc_html_e( 'Versión texto legal RGPD', 'convoca-members' ); ?></label>
				<input type="text" id="rgpd_version" name="convoca_members_settings[rgpd_version]"
					value="<?php echo esc_attr( $settings['rgpd_version'] ?? '1.0' ); ?>">
			</div>

			<div class="convoca-field">
				<label for="entity_name"><?php esc_html_e( 'Nombre de la entidad', 'convoca-members' ); ?></label>
				<input type="text" id="entity_name" name="convoca_members_settings[entity_name]"
					value="<?php echo esc_attr( $settings['entity_name'] ?? '' ); ?>">
				<small class="convoca-small"><?php esc_html_e( 'Es el nombre que ven los socios (tarjeta, consentimientos). Si se deja vacío se usa el nombre del sitio de WordPress.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="doc_codigo_etico"><?php esc_html_e( 'Código Ético (URL)', 'convoca-members' ); ?></label>
				<input type="url" id="doc_codigo_etico" name="convoca_members_settings[doc_codigo_etico]"
					value="<?php echo esc_attr( $settings['doc_codigo_etico'] ?? '' ); ?>">
			</div>

			<div class="convoca-field">
				<label for="doc_voluntariado"><?php esc_html_e( 'Programa de Voluntariado (URL)', 'convoca-members' ); ?></label>
				<input type="url" id="doc_voluntariado" name="convoca_members_settings[doc_voluntariado]"
					value="<?php echo esc_attr( $settings['doc_voluntariado'] ?? '' ); ?>">
			</div>

			<div class="convoca-field">
				<label for="entrevista_preguntas"><?php esc_html_e( 'Preguntas de la entrevista inicial', 'convoca-members' ); ?></label>
				<textarea id="entrevista_preguntas" name="convoca_members_settings[entrevista_preguntas]" rows="6" class="large-text"><?php echo esc_textarea( $settings['entrevista_preguntas'] ?? '' ); ?></textarea>
				<small class="convoca-small"><?php esc_html_e( 'Una por línea. La persona voluntaria las contesta desde su panel y con eso queda hecha la entrevista. Si se deja vacío, la entrevista se marca como hecha desde aquí.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="panel_links_text"><?php esc_html_e( 'Enlaces del panel de socio', 'convoca-members' ); ?></label>
				<textarea id="panel_links_text" name="convoca_members_settings[panel_links_text]" rows="4" class="large-text"><?php echo esc_textarea( self::panel_links_a_texto( $settings['panel_links'] ?? array() ) ); ?></textarea>
				<small class="convoca-small"><?php esc_html_e( 'Una por línea, con el formato «Etiqueta | URL». Salen en el panel de socio; sin límite. Si un enlace coincide con uno que ponga el tema o un mu-plugin, manda el del código.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="voluntariado_email"><?php esc_html_e( 'Correo del voluntariado', 'convoca-members' ); ?></label>
				<input type="email" id="voluntariado_email" name="convoca_members_settings[voluntariado_email]"
					value="<?php echo esc_attr( $settings['voluntariado_email'] ?? '' ); ?>">
				<small class="convoca-small"><?php esc_html_e( 'Recibe los avisos de horas apuntadas pendientes de aprobar. Vacío = se avisa al correo de administración.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="doc_protocolo"><?php esc_html_e( 'Protocolo de prevención del acoso (URL)', 'convoca-members' ); ?></label>
				<input type="url" id="doc_protocolo" name="convoca_members_settings[doc_protocolo]"
					value="<?php echo esc_attr( $settings['doc_protocolo'] ?? '' ); ?>">
				<small class="convoca-small"><?php esc_html_e( 'Si un documento no tiene URL, el formulario muestra su nombre sin enlace en vez de un enlace que no lleva a ninguna parte.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="min_age"><?php esc_html_e( 'Edad mínima de registro', 'convoca-members' ); ?></label>
				<input type="number" id="min_age" name="convoca_members_settings[min_age]"
					value="<?php echo esc_attr( $settings['min_age'] ?? '0' ); ?>" min="0">
				<small class="convoca-small"><?php esc_html_e( 'Edad mínima permitida para el alta de socios (0 para desactivar).', 'convoca-members' ); ?></small>
			</div>

			<h3 style="margin-top:32px;"><?php esc_html_e( 'Ciclo de vida de la membresía', 'convoca-members' ); ?></h3>
			<p class="convoca-small"><?php esc_html_e( 'Tras la fecha de renovación, el socio pierde beneficios (solo puede renovar) y, si no renueva, se da de baja automáticamente al agotar el periodo de gracia.', 'convoca-members' ); ?></p>

			<div class="convoca-field">
				<label for="grace_suspend_days"><?php esc_html_e( 'Días hasta perder beneficios (suspensión)', 'convoca-members' ); ?></label>
				<input type="number" id="grace_suspend_days" name="convoca_members_settings[grace_suspend_days]"
					value="<?php echo esc_attr( $settings['grace_suspend_days'] ?? '1' ); ?>" min="0" max="30" step="1">
				<small class="convoca-small"><?php esc_html_e( 'Días tras el vencimiento antes de pasar a "suspendido" (pierde beneficios, conserva acceso solo para renovar). Por defecto: 1 (el día siguiente al vencimiento).', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="grace_baja_days"><?php esc_html_e( 'Días hasta la baja automática', 'convoca-members' ); ?></label>
				<input type="number" id="grace_baja_days" name="convoca_members_settings[grace_baja_days]"
					value="<?php echo esc_attr( $settings['grace_baja_days'] ?? '30' ); ?>" min="1" max="90" step="1">
				<small class="convoca-small"><?php esc_html_e( 'Días tras el vencimiento antes de dar de baja al socio y cerrar su sesión. Por defecto: 30 (1 mes).', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="auto_renew_max_attempts"><?php esc_html_e( 'Reintentos de cobro automático (tarjeta)', 'convoca-members' ); ?></label>
				<input type="number" id="auto_renew_max_attempts" name="convoca_members_settings[auto_renew_max_attempts]"
					value="<?php echo esc_attr( $settings['auto_renew_max_attempts'] ?? '3' ); ?>" min="1" max="10" step="1">
				<small class="convoca-small"><?php esc_html_e( 'Número de intentos de cargo automático por token antes de pasar al socio a pago manual. Mientras haya reintentos pendientes, el socio con pago recurrente conserva beneficios. Por defecto: 3.', 'convoca-members' ); ?></small>
			</div>

			<div class="convoca-field">
				<label for="auto_renew_retry_days"><?php esc_html_e( 'Días entre reintentos de cobro', 'convoca-members' ); ?></label>
				<input type="number" id="auto_renew_retry_days" name="convoca_members_settings[auto_renew_retry_days]"
					value="<?php echo esc_attr( $settings['auto_renew_retry_days'] ?? '5' ); ?>" min="1" max="30" step="1">
				<small class="convoca-small"><?php esc_html_e( 'Separación mínima entre intentos de cargo automático. Por defecto: 5 días.', 'convoca-members' ); ?></small>
			</div>

			<h3 style="margin-top:32px;"><?php esc_html_e( 'Tema de los documentos', 'convoca-members' ); ?></h3>
			<p class="convoca-small"><?php esc_html_e( 'Estilo por defecto de carnets de socio, certificados de voluntariado y emails transaccionales.', 'convoca-members' ); ?></p>
			<div class="convoca-field">
				<label style="display:inline-flex;align-items:center;gap:8px;margin-right:20px;cursor:pointer;">
					<input type="radio" name="convoca_document_theme" value="light" <?php checked( \Convoca\Core\Utils::get_document_theme(), 'light' ); ?>>
					<?php esc_html_e( 'Claro (por defecto)', 'convoca-members' ); ?>
				</label>
				<label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;">
					<input type="radio" name="convoca_document_theme" value="dark" <?php checked( \Convoca\Core\Utils::get_document_theme(), 'dark' ); ?>>
					<?php esc_html_e( 'Oscuro', 'convoca-members' ); ?>
				</label>
			</div>

			<div style="margin-top:30px;">
				<button type="submit" class="convoca-btn convoca-btn-primary"><?php esc_html_e( 'Guardar ajustes', 'convoca-members' ); ?></button>
			</div>
		</form>

		<?php
		// PRO Features Section. El estado se consulta a la licencia real: con una
		// licencia activa las funcionalidades YA están desbloqueadas y el aviso no
		// debe pedir activarla.
		$pro_items = array(
			array(
				'key'   => 'gamification',
				'icon'  => '🏆',
				'title' => __( 'Gamificación', 'convoca-members' ),
				'desc'  => __( 'Badges, niveles y puntos de voluntariado', 'convoca-members' ),
			),
			array(
				'key'   => 'pdf_memories',
				'icon'  => '📄',
				'title' => __( 'PDF Memories', 'convoca-members' ),
				'desc'  => __( 'Exportación PDF y tarjetas de socio', 'convoca-members' ),
			),
			array(
				'key'   => 'webhooks',
				'icon'  => '🔗',
				'title' => __( 'Webhooks salientes', 'convoca-members' ),
				'desc'  => __( 'Integración con sistemas externos', 'convoca-members' ),
			),
		);

		$has_license_api = class_exists( '\Convoca\Core\License_Manager' );
		$pro_status      = array();
		foreach ( $pro_items as $item ) {
			$pro_status[ $item['key'] ] = $has_license_api && \Convoca\Core\License_Manager::has_pro( $item['key'] );
		}
		$all_unlocked = ! in_array( false, $pro_status, true );
		?>
		<!-- PRO Features Section -->
		<div class="conv-pro-section" style="margin-top:40px;padding:25px;background:<?php echo $all_unlocked ? '#f0fdf4' : '#fefce8'; ?>;border:2px dashed <?php echo $all_unlocked ? '#4ade80' : '#eab308'; ?>;border-radius:12px;">
			<h2 style="margin-top:0;color:<?php echo $all_unlocked ? '#166534' : '#a16207'; ?>;">✨ <?php esc_html_e( 'Funcionalidades PRO', 'convoca-members' ); ?></h2>
			<p style="color:<?php echo $all_unlocked ? '#166534' : '#713f12'; ?>;">
				<?php if ( $all_unlocked ) : ?>
					✅ <strong><?php esc_html_e( 'Licencia PRO activa', 'convoca-members' ); ?></strong> —
					<?php esc_html_e( 'estas funcionalidades están desbloqueadas.', 'convoca-members' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=convoca-license' ) ); ?>"><?php esc_html_e( 'Ver licencia', 'convoca-members' ); ?></a>
				<?php else : ?>
					🔒 <?php esc_html_e( 'Las siguientes funcionalidades están disponibles con una licencia PRO.', 'convoca-members' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=convoca-license' ) ); ?>"><?php esc_html_e( 'Activa tu licencia', 'convoca-members' ); ?></a>
					<?php esc_html_e( 'para desbloquearlas.', 'convoca-members' ); ?>
				<?php endif; ?>
			</p>
			<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;margin-top:15px;">
				<?php foreach ( $pro_items as $item ) : ?>
					<?php $is_on = $pro_status[ $item['key'] ]; ?>
					<div style="background:#fff;border-radius:8px;padding:15px;border:1px solid <?php echo $is_on ? '#bbf7d0' : '#e2e8f0'; ?>;opacity:<?php echo $is_on ? '1' : '0.7'; ?>;">
						<span style="font-size:1.2rem;"><?php echo esc_html( $item['icon'] ); ?></span>
						<span style="font-weight:600;margin-left:8px;"><?php echo esc_html( $item['title'] ); ?></span>
						<span style="float:right;font-size:11px;font-weight:600;color:<?php echo $is_on ? '#16a34a' : '#94a3b8'; ?>;">
							<?php echo $is_on ? '✓ ' . esc_html__( 'Activada', 'convoca-members' ) : '🔒 ' . esc_html__( 'Bloqueada', 'convoca-members' ); ?>
						</span>
						<span style="display:block;font-size:11px;color:#94a3b8;margin-top:4px;"><?php echo esc_html( $item['desc'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	private function render_plans_tab(): void {
		$plans = CPT_Miembro::get_plans();

		// Ensure at least one empty plan slot for adding new ones is hard to handle in simple options.php form.
		// We will use JS to clone a template or just save what we have.
		// For simplicity in this first iteration: we iterate existing + provide a "Add New" block at the bottom.
		// that serves to create a new key.
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'convoca_members_plans_group' ); ?>

			<div id="conv-plans-container">
				<?php foreach ( $plans as $key => $plan ) : ?>
					<?php $this->render_single_plan_card( $key, $plan ); ?>
				<?php endforeach; ?>
			</div>

			<!-- "Add New" Logic: We can generate a random unique ID for new plans in JS or PHP. -->
			<!-- For now, we will add a hidden template or rely on the user to manually add via code?
				No, request says "Add from settings".
				Strategy: A simple "Add Plan" button that reveals a new empty card with a key input. -->

			<div class="conv-add-plan-wrapper"
				style="margin-top: 20px; padding: 20px; border: 2px dashed #ccc; text-align: center;">
				<h3><?php esc_html_e( 'Añadir Nuevo Plan', 'convoca-members' ); ?></h3>
				<p><?php esc_html_e( 'Para añadir un plan, guarda primero los cambios actuales.', 'convoca-members' ); ?></p>
				<div style="text-align: left; max_width: 600px; margin: 0 auto; display: inline-block;">
					<label for="new_plan_key"><?php esc_html_e( 'ID del Plan (ej: <code>socio-colaborador</code>):', 'convoca-members' ); ?> </label>
					<input type="text" id="new_plan_key" placeholder="<?php esc_attr_e( 'slug-unico', 'convoca-members' ); ?>">
					<button type="button" class="button" onclick="convAddNewPlan()"><?php esc_html_e( 'Añadir', 'convoca-members' ); ?></button>
				</div>
			</div>

			<template id="conv-plan-card-template">
				<?php
				$clean_plan = array(
					'label'           => __( 'Nuevo Plan', 'convoca-members' ),
					'price'           => 0,
					'hours'           => 0,
					'modalidad'       => 'Numerario',
					'active'          => 1,
					'order'           => 0,
					'emoji'           => '⭐',
					'description'     => '',
					'payment_methods' => array(),
					'url_bizum'       => '',
					'url_tarjeta'     => '',
					'advantages'      => array(),
				);
				$this->render_single_plan_card( '__KEY__', $clean_plan );
				?>
			</template>

			<script>
				function convAddNewPlan() {
					var key = document.getElementById('new_plan_key').value.trim();
					if (!key) { alert('<?php echo esc_js( __( 'Escribe un ID único para el plan', 'convoca-members' ) ); ?>'); return; }
					key = key.toLowerCase().replace(/[^a-z0-9-]/g, '-');

					var container = document.getElementById('conv-plans-container');
					if (document.querySelector('input[name="convoca_members_plans[' + key + '][label]"]')) {
						alert('<?php echo esc_js( __( 'Este ID ya existe.', 'convoca-members' ) ); ?>');
						return;
					}

					var template = document.getElementById('conv-plan-card-template');
					var clone = template.content.cloneNode(true);
					var html = clone.firstElementChild.outerHTML.replace(/__KEY__/g, key);

					var tempDiv = document.createElement('div');
					tempDiv.innerHTML = html;
					container.appendChild(tempDiv.firstElementChild);

					document.getElementById('new_plan_key').value = '';
				}
			</script>

			<?php submit_button( __( 'Guardar Planes', 'convoca-members' ) ); ?>
		</form>
		<?php
	}

	private function render_single_plan_card( mixed $key, mixed $plan ): void {
		$active = isset( $plan['active'] ) ? (bool) $plan['active'] : true; // Default active if not set.
		// Ids únicos por plan para que cada campo tenga su etiqueta asociada (members#230).
		$id = 'conv-plan-' . (string) preg_replace( '/[^A-Za-z0-9_-]/', '-', (string) $key );
		?>
		<div class="conv-plan-card postbox" style="margin-bottom: 20px;">
			<div class="postbox-header"
				style="padding: 10px; display: flex; justify-content: space-between; align-items: center;">
				<h2 style="margin:0; font-size: 1.2em;">
					<span class="bad-emoji"><?php echo esc_html( $plan['emoji'] ?? '📄' ); ?></span>
					<?php echo esc_html( $plan['label'] ); ?>
					<code style="color: #50575e;">(<?php echo esc_html( $key ); ?>)</code>
				</h2>
				<div>
					<label>
						<input type="checkbox" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][active]" value="1" <?php checked( $active ); ?>>
						<?php esc_html_e( 'Activo', 'convoca-members' ); ?>
					</label>
					<button type="button" class="button-link-delete" style="color: #b32d2e; margin-left: 15px;"
						onclick="if(confirm('<?php echo esc_js( __( '¿Eliminar este plan al guardar? (Desmarca activo para ocultarlo)', 'convoca-members' ) ); ?>')) { this.closest('.conv-plan-card').remove(); }">
						<?php esc_html_e( 'Eliminar', 'convoca-members' ); ?>
					</button>
				</div>
			</div>
			<div class="inside" style="padding: 10px;">
				<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
					<div>
						<p>
							<label for="<?php echo esc_attr( $id ); ?>-label"><strong><?php esc_html_e( 'Nombre visible:', 'convoca-members' ); ?></strong></label>
							<input type="text" id="<?php echo esc_attr( $id ); ?>-label" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][label]"
								value="<?php echo esc_attr( $plan['label'] ); ?>" class="large-text">
						</p>
						<div style="display: flex; gap: 10px;">
							<p style="flex:1;">
								<label for="<?php echo esc_attr( $id ); ?>-emoji"><strong><?php esc_html_e( 'Emoji:', 'convoca-members' ); ?></strong></label>
								<input type="text" id="<?php echo esc_attr( $id ); ?>-emoji" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][emoji]"
									value="<?php echo esc_attr( $plan['emoji'] ?? '' ); ?>" class="small-text">
							</p>
							<p style="flex:1;">
								<label for="<?php echo esc_attr( $id ); ?>-order"><strong><?php esc_html_e( 'Orden:', 'convoca-members' ); ?></strong></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>-order" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][order]"
									value="<?php echo esc_attr( $plan['order'] ?? 0 ); ?>" class="small-text">
							</p>
						</div>
						<p>
							<label for="<?php echo esc_attr( $id ); ?>-description"><strong><?php esc_html_e( 'Descripción:', 'convoca-members' ); ?></strong></label>
							<textarea id="<?php echo esc_attr( $id ); ?>-description" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][description]" rows="2"
								class="large-text"><?php echo esc_textarea( $plan['description'] ?? '' ); ?></textarea>
						</p>
					</div>
					<div>
						<div style="display: flex; gap: 10px;">
							<p style="flex:1;">
								<label for="<?php echo esc_attr( $id ); ?>-price"><strong><?php esc_html_e( 'Precio (€):', 'convoca-members' ); ?></strong></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>-price" step="0.01" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][price]"
									value="<?php echo esc_attr( $plan['price'] ); ?>" class="small-text">
							</p>
							<p style="flex:1;">
								<label for="<?php echo esc_attr( $id ); ?>-hours"><strong><?php esc_html_e( 'Horas Voluntariado:', 'convoca-members' ); ?></strong></label>
								<input type="number" id="<?php echo esc_attr( $id ); ?>-hours" step="0.5" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][hours]"
									value="<?php echo esc_attr( $plan['hours'] ); ?>" class="small-text">
							</p>
							<p style="flex:1;">
								<label for="<?php echo esc_attr( $id ); ?>-modalidad"><strong><?php esc_html_e( 'Modalidad:', 'convoca-members' ); ?></strong></label><br>
								<select id="<?php echo esc_attr( $id ); ?>-modalidad" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][modalidad]">
									<?php foreach ( array( 'Numerario', 'Familiar', 'Juvenil' ) as $m ) : ?>
										<option value="<?php echo esc_attr( $m ); ?>" <?php selected( $plan['modalidad'], $m ); ?>>
											<?php echo esc_html( $m ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</p>
						</div>

						<div style="background: #f0f0f1; padding: 10px; border-radius: 4px;">
							<p style="margin-top:0;"><strong><?php esc_html_e( 'Pagos:', 'convoca-members' ); ?></strong></p>
							<?php $methods = $plan['payment_methods'] ?? array(); ?>
							<label><input type="checkbox"
									name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][payment_methods][]" value="bizum"
									<?php checked( in_array( 'bizum', $methods, true ) ); ?>> <?php esc_html_e( 'Bizum', 'convoca-members' ); ?></label>
							<label><input type="checkbox"
									name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][payment_methods][]" value="tarjeta"
									<?php checked( in_array( 'tarjeta', $methods, true ) ); ?>> <?php esc_html_e( 'Tarjeta', 'convoca-members' ); ?></label>
							<label><input type="checkbox"
									name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][payment_methods][]"
									value="transferencia" <?php checked( in_array( 'transferencia', $methods, true ) ); ?>>
								<?php esc_html_e( 'Transferencia', 'convoca-members' ); ?></label>
						</div>
					</div>
				</div>

				<p>
					<label for="<?php echo esc_attr( $id ); ?>-advantages"><strong><?php esc_html_e( 'Ventajas (una por línea):', 'convoca-members' ); ?></strong></label>
					<textarea id="<?php echo esc_attr( $id ); ?>-advantages" name="convoca_members_plans[<?php echo esc_attr( $key ); ?>][advantages_raw]" rows="4"
						class="large-text">
						<?php
						$adv = $plan['advantages'] ?? array();
						if ( is_array( $adv ) ) {
							echo esc_textarea( implode( "\n", $adv ) );
						}
						?>
						</textarea>
				</p>
			</div>
		</div>
		<?php
	}

	private function render_emails_tab(): void {
		// Save email templates logic specifically for this tab if needed differently,.
		// but since we want to leverage options.php, we might need to register a setting for templates too?
		// THE PREVIOUS CODE handled this manually via POST check.
		// We will keep that manual saving logic but integrate it into the flow.

		if ( isset( $_POST['convoca_save_templates'] ) && check_admin_referer( 'convoca_templates_nonce' ) ) {
			$data      = wp_unslash( $_POST );
			$templates = array();
			foreach ( Email_Manager::TEMPLATES as $slug ) {
				$templates[ $slug ] = array(
					'subject' => sanitize_text_field( $data[ 'tpl_' . $slug . '_subject' ] ?? '' ),
					'body'    => wp_kses_post( $data[ 'tpl_' . $slug . '_body' ] ?? '' ), // Allow HTML.
				);
			}
			Email_Manager::save_templates( $templates );
			delete_option( self::CACHE_KEY );
			echo '<div class="updated"><p>' . esc_html__( 'Plantillas guardadas.', 'convoca-members' ) . '</p></div>';
		}

		$templates = Email_Manager::get_templates();

		/**
		 * Etiquetas legibles por slug.
		 *
		 * Cubre las 13 plantillas; `?? $slug` deja pasar sin romper cualquier
		 * plantilla que se añada en el futuro sin etiqueta.
		 *
		 * @var array<string, string> $tpl_labels
		 */
		$tpl_labels = array(
			'solicitud_recibida'               => __( 'Solicitud recibida', 'convoca-members' ),
			'bienvenida'                       => __( 'Bienvenida (activación)', 'convoca-members' ),
			'credenciales_acceso'              => __( 'Credenciales de acceso', 'convoca-members' ),
			'recordatorio_pago'                => __( 'Recordatorio de pago (1/3)', 'convoca-members' ),
			'pago_pendiente_2'                 => __( 'Segundo aviso de pago (2/3)', 'convoca-members' ),
			'pago_pendiente_ultimo'            => __( 'Último aviso de pago (3/3)', 'convoca-members' ),
			'renovacion'                       => __( 'Renovación anual (30 días)', 'convoca-members' ),
			'renovacion_15d'                   => __( 'Renovación (15 días)', 'convoca-members' ),
			'renovacion_7d'                    => __( 'Renovación (última semana)', 'convoca-members' ),
			'renovacion_automatica'            => __( 'Aviso renovación automática', 'convoca-members' ),
			'renovacion_completada'            => __( 'Renovación completada 🎉', 'convoca-members' ),
			'voluntariado_recordatorio'        => __( 'Recordatorio de horas de voluntariado', 'convoca-members' ),
			'objetivo_voluntariado_completado' => __( 'Objetivo de voluntariado completado 🏅', 'convoca-members' ),
			'voluntariado_cita'                => __( 'Voluntariado: cita para la entrevista', 'convoca-members' ),
			'voluntariado_acuerdo'             => __( 'Voluntariado: acuerdo para firmar', 'convoca-members' ),
			'voluntariado_baja_solicitada'     => __( 'Voluntariado: baja pedida (aviso a la junta)', 'convoca-members' ),
			'voluntariado_desvinculacion'      => __( 'Voluntariado: desvinculación aplicada', 'convoca-members' ),
			'voluntariado_horas_pendientes'    => __( 'Voluntariado: horas pendientes de aprobar (aviso a la junta)', 'convoca-members' ),
		);

		?>
		<form method="post">
			<?php wp_nonce_field( 'convoca_templates_nonce' ); ?>
			<p class="description">
				<?php esc_html_e( 'Variables disponibles:', 'convoca-members' ); ?>
				<code>{nombre}</code>, <code>{plan}</code>, <code>{importe}</code>, <code>{link_pago}</code>,
				<code>{fecha_baja}</code>, <code>{numero_socio}</code>
			</p>

			<?php
			foreach ( Email_Manager::TEMPLATES as $slug ) :
				$tpl = $templates[ $slug ] ?? array(
					'subject' => '',
					'body'    => '',
				);
				?>
				<div class="conv-template-card postbox">
					<div class="postbox-header" style="padding:10px;">
						<h2 style="margin:0;"><?php echo esc_html( $tpl_labels[ $slug ] ?? $slug ); ?></h2>
					</div>
					<div class="inside">
						<p>
							<label for="conv-tpl-<?php echo esc_attr( $slug ); ?>-subject"><strong><?php esc_html_e( 'Asunto:', 'convoca-members' ); ?></strong></label>
							<input type="text" id="conv-tpl-<?php echo esc_attr( $slug ); ?>-subject" name="tpl_<?php echo esc_attr( $slug ); ?>_subject"
								value="<?php echo esc_attr( $tpl['subject'] ); ?>" class="large-text">
						</p>
						<p>
							<label for="conv-tpl-<?php echo esc_attr( $slug ); ?>-body"><strong><?php esc_html_e( 'Cuerpo (HTML permitido):', 'convoca-members' ); ?></strong></label>
							<textarea id="conv-tpl-<?php echo esc_attr( $slug ); ?>-body" name="tpl_<?php echo esc_attr( $slug ); ?>_body" rows="12"><?php echo esc_textarea( $tpl['body'] ); ?></textarea>
						</p>
						<details class="conv-tpl-preview">
							<summary style="cursor:pointer;font-weight:600;"><?php esc_html_e( '👁️ Ver ejemplo con datos de prueba', 'convoca-members' ); ?></summary>
							<iframe class="conv-tpl-preview-frame"
								srcdoc="<?php echo esc_attr( Email_Manager::preview_html( $slug ) ); ?>"
								style="width:100%;height:420px;margin-top:8px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;"
								loading="lazy"
								title="<?php echo esc_attr( $tpl_labels[ $slug ] ?? $slug ); ?>"></iframe>
						</details>
						</div>
						</div>
			<?php endforeach; ?>

			<input type="hidden" name="convoca_save_templates" value="1">
			<?php submit_button( __( 'Guardar Plantillas', 'convoca-members' ) ); ?>
		</form>
		<?php
	}
	private function render_volunteers_tab(): void {
		$fields     = get_option( 'convoca_volunteer_fields', array() );
		$legal_text = get_option( 'convoca_volunteer_legal_text', '' );
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'convoca_members_volunteers_group' ); ?>

			<h2><?php esc_html_e( 'Texto Legal (Declaración Responsable)', 'convoca-members' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Este texto se mostrará junto a un checkbox obligatorio al final del formulario de voluntariado.', 'convoca-members' ); ?></p>
			<label for="convoca_volunteer_legal_text" class="screen-reader-text"><?php esc_html_e( 'Texto legal de la Declaración Responsable', 'convoca-members' ); ?></label>
			<textarea id="convoca_volunteer_legal_text" name="convoca_volunteer_legal_text" rows="10"><?php echo esc_textarea( $legal_text ); ?></textarea>

			<h2 style="margin-top: 40px;"><?php esc_html_e( 'Campos Personalizados', 'convoca-members' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Estos campos se solicitarán en el formulario de registro de voluntarios. Los campos base (Nombre, DNI, Email, Teléfono) ya están incluidos y no necesitan añadirse aquí.', 'convoca-members' ); ?></p>

			<div id="conv-fields-container">
				<?php foreach ( $fields as $index => $field ) : ?>
					<?php $this->render_single_field_card( $index, $field ); ?>
				<?php endforeach; ?>
			</div>

			<div class="conv-add-field-wrapper" style="margin-top: 20px; padding: 20px; border: 2px dashed #ccc; text-align: center;">
				<h3><?php esc_html_e( 'Añadir Nuevo Campo', 'convoca-members' ); ?></h3>
				<p><?php esc_html_e( 'Para añadir un campo, guarda primero los cambios actuales.', 'convoca-members' ); ?></p>
				<div style="text-align: left; max_width: 600px; margin: 0 auto; display: inline-block;">
					<label for="new_field_name"><?php esc_html_e( 'ID del Campo (solo minúsculas y guiones, ej: alergias):', 'convoca-members' ); ?> </label>
					<input type="text" id="new_field_name" placeholder="<?php esc_attr_e( 'id-del-campo', 'convoca-members' ); ?>">
					<button type="button" class="button" onclick="convAddNewField()"><?php esc_html_e( 'Añadir', 'convoca-members' ); ?></button>
				</div>
			</div>

			<template id="conv-field-card-template">
				<?php
				$clean_field = array(
					'label'    => 'Nuevo Campo',
					'type'     => 'text',
					'options'  => '',
					'required' => false,
				);
				$this->render_single_field_card( '__INDEX__', $clean_field );
				?>
			</template>

			<script>
				function convAddNewField() {
					var name = document.getElementById('new_field_name').value.trim();
					if (!name) { alert('<?php echo esc_js( __( 'Escribe un ID único para el campo', 'convoca-members' ) ); ?>'); return; }
					name = name.toLowerCase().replace(/[^a-z0-9-]/g, '-');

					var container = document.getElementById('conv-fields-container');
					if (document.querySelector('input[name="convoca_volunteer_fields[' + name + '][label]"]')) {
						alert('Este ID ya existe.');
						return;
					}

					var template = document.getElementById('conv-field-card-template');
					var clone = template.content.cloneNode(true);
					var html = clone.firstElementChild.outerHTML.replace(/__INDEX__/g, name);

					var tempDiv = document.createElement('div');
					tempDiv.innerHTML = html;
					var newCard = tempDiv.firstElementChild;

					// Update input names and values.
					var inputs = newCard.querySelectorAll('[name*="__INDEX__"]');
					inputs.forEach(input => {
						input.name = input.name.replace('__INDEX__', name);
					});

					var nameInput = newCard.querySelector('input.field-name-input');
					if (nameInput) nameInput.value = name;

					container.appendChild(newCard);
					document.getElementById('new_field_name').value = '';
				}
			</script>

			<p class="submit">
				<?php submit_button( __( 'Guardar Campos y Textos', 'convoca-members' ), 'primary', 'submit', false ); ?>
			</p>
		</form>
		<?php
	}

	private function render_single_field_card( mixed $index, mixed $field ): void {
		$name = esc_attr( $field['name'] ?? $index );
		$fid  = 'conv-field-' . (string) preg_replace( '/[^A-Za-z0-9_-]/', '-', (string) $index );
		?>
		<div class="conv-field-card postbox" style="margin-bottom: 15px;">
			<div class="postbox-header" style="padding: 10px; display: flex; justify-content: space-between; align-items: center;">
				<h3 style="margin:0;">
					<?php echo esc_html( $field['label'] ?? 'Nuevo Campo' ); ?>
					<code style="color: #50575e;">(<?php echo esc_html( $name ); ?>)</code>
				</h3>
				<button type="button" class="button-link-delete" style="color: #b32d2e;"
					onclick="if(confirm('<?php echo esc_js( __( '¿Eliminar este campo al guardar?', 'convoca-members' ) ); ?>')) { this.closest('.conv-field-card').remove(); }">
					<?php esc_html_e( 'Eliminar', 'convoca-members' ); ?>
				</button>
			</div>
			<div class="inside" style="padding: 10px;">
				<input type="hidden" class="field-name-input" name="convoca_volunteer_fields[<?php echo esc_attr( $index ); ?>][name]" value="<?php echo esc_attr( $name ); ?>">

				<div style="display: flex; gap: 20px; align-items: flex-start;">
					<div style="flex: 1;">
						<p>
							<label for="<?php echo esc_attr( $fid ); ?>-label"><strong><?php esc_html_e( 'Etiqueta (Label):', 'convoca-members' ); ?></strong></label><br>
							<input type="text" id="<?php echo esc_attr( $fid ); ?>-label" name="convoca_volunteer_fields[<?php echo esc_attr( $index ); ?>][label]" value="<?php echo esc_attr( $field['label'] ?? '' ); ?>" class="large-text">
						</p>
						<p>
							<label for="<?php echo esc_attr( $fid ); ?>-type"><strong><?php esc_html_e( 'Tipo de campo:', 'convoca-members' ); ?></strong></label><br>
							<select id="<?php echo esc_attr( $fid ); ?>-type" name="convoca_volunteer_fields[<?php echo esc_attr( $index ); ?>][type]">
								<?php
								$types = array(
									'text'     => 'Texto corto',
									'textarea' => __( 'Texto largo (párrafo)', 'convoca-members' ),
									'email'    => 'Email',
									'tel'      => 'Teléfono',
									'number'   => 'Número',
									'date'     => 'Fecha',
									'select'   => __( 'Desplegable (Select)', 'convoca-members' ),
									'checkbox' => __( 'Casilla de verificación (Checkbox)', 'convoca-members' ),
								);
								foreach ( $types as $val => $label ) {
									echo '<option value="' . esc_attr( $val ) . '" ' . selected( $field['type'] ?? 'text', $val, false ) . '>' . esc_html( $label ) . '</option>';
								}
								?>
							</select>
						</p>
						<p>
							<label>
								<input type="checkbox" name="convoca_volunteer_fields[<?php echo esc_attr( $index ); ?>][required]" value="1" <?php checked( ! empty( $field['required'] ) ); ?>>
								<strong><?php esc_html_e( 'Campo obligatorio', 'convoca-members' ); ?></strong>
							</label>
						</p>
					</div>
					<div style="flex: 1;">
						<p>
							<label for="<?php echo esc_attr( $fid ); ?>-options"><strong><?php esc_html_e( 'Opciones (solo para Select):', 'convoca-members' ); ?></strong></label><br>
							<span class="description"><?php esc_html_e( 'Una opción por línea. Ej: Sí \\n No \\n Tal vez', 'convoca-members' ); ?></span><br>
							<textarea id="<?php echo esc_attr( $fid ); ?>-options" name="convoca_volunteer_fields[<?php echo esc_attr( $index ); ?>][options]" rows="4" class="large-text"><?php echo esc_textarea( $field['options'] ?? '' ); ?></textarea>
						</p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the Gamification settings tab.
	 */
	public function render_gamification_tab(): void {
		$tracks = \Convoca\Members\Voluntariado_Gamification::get_tracks_config();

		// Handle POST save.
		if ( isset( $_POST['convoca_save_gamification'] ) && check_admin_referer( 'convoca_gamification_nonce' ) ) {
			$raw       = wp_unslash( $_POST['convoca_gamification_tracks'] ?? array() );
			$sanitized = $this->sanitize_gamification_tracks( $raw );
			update_option( \Convoca\Members\Voluntariado_Gamification::OPTION_KEY, $sanitized );
			echo '<div class="updated"><p>' . esc_html__( 'Badges guardados correctamente.', 'convoca-members' ) . '</p></div>';
			// Reload tracks after save.
			$tracks = \Convoca\Members\Voluntariado_Gamification::get_tracks_config();
		}

		?>
		<div class="conv-gamification-settings">
			<h2><?php esc_html_e( '🏆 Gamificación — Badges por Modalidad', 'convoca-members' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Aquí puedes personalizar los badges de cada track (modalidad). Los valores por defecto se usan si no introduces cambios.', 'convoca-members' ); ?>
			</p>

			<div class="conv-gamification-track-selector" style="margin: 20px 0;">
				<label for="conv-gamification-track-select"><strong><?php esc_html_e( 'Selecciona track:', 'convoca-members' ); ?></strong></label>
				<select id="conv-gamification-track-select" onchange="convGamiSwitchTrack(this.value)">
					<?php foreach ( $tracks as $key => $track ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>">
							<?php echo esc_html( $track['label'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<form method="post">
				<?php wp_nonce_field( 'convoca_gamification_nonce' ); ?>
				<input type="hidden" name="convoca_save_gamification" value="1">

				<?php $first_track_key = array_key_first( $tracks ); ?>
				<?php foreach ( $tracks as $track_key => $track ) : ?>
					<div class="conv-gami-track-panel" id="conv-gami-track-<?php echo esc_attr( $track_key ); ?>"
						style="display: <?php echo $track_key === $first_track_key ? 'block' : 'none'; ?>;">
						<div class="postbox">
							<div class="postbox-header" style="padding: 12px 15px; display: flex; align-items: center; gap: 10px;">
								<h2 style="margin:0;"><?php echo esc_html( $track['label'] ); ?></h2>
								<code style="color: #50575e;">(<?php echo esc_html( $track_key ); ?>)</code>
							</div>
							<div class="inside" style="padding: 10px 15px;">
								<p>
									<label><strong><?php esc_html_e( 'Nombre visible del track:', 'convoca-members' ); ?></strong></label>
									<input type="text"
											name="convoca_gamification_tracks[<?php echo esc_attr( $track_key ); ?>][label]"
											value="<?php echo esc_attr( $track['label'] ); ?>"
											class="regular-text">
								</p>

								<h3><?php esc_html_e( 'Niveles', 'convoca-members' ); ?></h3>
								<table class="wp-list-table widefat fixed striped conv-gami-levels-table">
									<thead>
										<tr>
											<th style="width:50px;">#</th>
											<th><?php esc_html_e( 'Nombre', 'convoca-members' ); ?></th>
											<th style="width:80px;"><?php esc_html_e( 'Emoji', 'convoca-members' ); ?></th>
											<th style="width:100px;"><?php esc_html_e( 'Horas mín.', 'convoca-members' ); ?></th>
											<th style="width:100px;"><?php esc_html_e( 'Color', 'convoca-members' ); ?></th>
											<th><?php esc_html_e( 'Descripción', 'convoca-members' ); ?></th>
											<th style="width:120px;"><?php esc_html_e( 'Vista previa', 'convoca-members' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $track['levels'] as $i => $level ) : ?>
											<tr>
												<td><?php echo (int) $i + 1; ?></td>
												<td>
													<input type="text"
															name="convoca_gamification_tracks[<?php echo esc_attr( $track_key ); ?>][levels][<?php echo esc_attr( $i ); ?>][name]"
															value="<?php echo esc_attr( $level['name'] ); ?>"
															class="regular-text" style="width:100%;">
												</td>
												<td>
													<input type="text"
															name="convoca_gamification_tracks[<?php echo esc_attr( $track_key ); ?>][levels][<?php echo esc_attr( $i ); ?>][emoji]"
															value="<?php echo esc_attr( $level['emoji'] ); ?>"
															style="width:60px; text-align:center; font-size:1.2em;"
															class="conv-emoji-input">
												</td>
												<td>
													<input type="number" step="0.5" min="0"
															name="convoca_gamification_tracks[<?php echo esc_attr( $track_key ); ?>][levels][<?php echo esc_attr( $i ); ?>][hours]"
															value="<?php echo esc_attr( $level['hours'] ); ?>"
															style="width:80px;">
												</td>
												<td>
													<input type="color"
															name="convoca_gamification_tracks[<?php echo esc_attr( $track_key ); ?>][levels][<?php echo esc_attr( $i ); ?>][color]"
															value="<?php echo esc_attr( $level['color'] ); ?>"
															style="width:60px; height:30px; padding:0; border:none; cursor:pointer;">
												</td>
												<td>
													<input type="text"
															name="convoca_gamification_tracks[<?php echo esc_attr( $track_key ); ?>][levels][<?php echo esc_attr( $i ); ?>][desc]"
															value="<?php echo esc_attr( $level['desc'] ?? '' ); ?>"
															class="regular-text" style="width:100%;">
												</td>
												<td>
													<div class="conv-gami-preview" style="display:flex; align-items:center; gap:6px;">
														<span style="font-size:1.4rem;"><?php echo esc_html( $level['emoji'] ); ?></span>
														<span style="font-weight:600; color:<?php echo esc_attr( $level['color'] ); ?>; font-size:0.85rem;"><?php echo esc_html( $level['name'] ); ?></span>
													</div>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				<?php endforeach; ?>

				<p class="submit">
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Guardar cambios', 'convoca-members' ); ?>
					</button>
				</p>
			</form>
		</div>

		<script>
		function convGamiSwitchTrack(trackKey) {
			document.querySelectorAll('.conv-gami-track-panel').forEach(function(el) {
				el.style.display = 'none';
			});
			var panel = document.getElementById('conv-gami-track-' + trackKey);
			if (panel) panel.style.display = 'block';
		}
		</script>
		<?php
	}

	private function render_status_tab(): void {
		$checks = $this->get_system_checks( true );
		\Convoca\Core\Utils::render_diagnostic_panel( $checks, __( 'Estado del Sistema', 'convoca-members' ) );
	}

	/**
	 * Aporta las comprobaciones de este módulo al diagnóstico del núcleo.
	 *
	 * Antes el núcleo llegaba a `get_system_checks()` con `ReflectionMethod` y sabía el nombre de esta
	 * clase; ahora es este plugin el que se registra en el filtro `convoca_system_checks`.
	 *
	 * @param array<string, array<int, array<string, string>>> $bloques Bloques ya aportados.
	 * @param bool                                             $force   Si se ignoran las cachés.
	 * @return array<string, array<int, array<string, string>>>
	 */
	public static function aportar_checks( array $bloques, $force = false ): array {
		$bloques['members'] = ( new self() )->get_system_checks( (bool) $force );

		return $bloques;
	}

	/**
	 * Comprobaciones del sistema de este plugin.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function get_system_checks( bool $force = false ): array {
		if ( ! $force ) {
			$cached = get_option( self::CACHE_KEY );
			if ( $cached && isset( $cached['expires'] ) && $cached['expires'] > time() ) {
				return $cached['results'];
			}
		}

		$checks = array();

		// 1. Plugins
		$plugin_definitions = array(
			'convoca-core'    => array(
				'name'     => 'Convoca Core',
				'class'    => '\\Convoca\\Core\\Utils',
				'severity' => 'error',
			),
			'convoca-enroll'  => array(
				'name'     => 'Convoca Enroll',
				'class'    => '\\Convoca\\Enroll\\Motor_Inscripcion',
				'severity' => 'warning',
			),
			'convoca-gateway' => array(
				'name'     => 'Convoca Gateway',
				'class'    => '\\Convoca\\Gateway\\Payment_Handler',
				'severity' => 'warning',
			),
		);

		foreach ( $plugin_definitions as $slug => $data ) {
			$is_active = class_exists( $data['class'] );
			$checks[]  = array(
				'title'   => sprintf( /* translators: %s: plugin name */ __( 'Plugin: %s', 'convoca-members' ), $data['name'] ),
				'status'  => $is_active ? 'ok' : $data['severity'],
				'message' => $is_active ? __( 'Activo y funcionando.', 'convoca-members' ) : __( 'Plugin no detectado o inactivo.', 'convoca-members' ),
				'fix'     => ! $is_active ? sprintf( /* translators: %s: plugin name */ __( 'Instala y activa el plugin %s.', 'convoca-members' ), $data['name'] ) : '',
			);
		}

		// 2. Pages
		$required_pages = array(
			'convoca_alta_socio'            => array(
				'title'     => __( 'Página: Alta de Socio', 'convoca-members' ),
				'shortcode' => '[convoca_alta_socio]',
				'fix'       => __( 'Crea una página con el shortcode [convoca_alta_socio].', 'convoca-members' ),
			),
			'convoca_voluntariado'          => array(
				'title'     => __( 'Página: Registro Voluntariado', 'convoca-members' ),
				'shortcode' => __( '[convoca_voluntariado]', 'convoca-members' ),
				'fix'       => __( 'Crea una página con el shortcode [convoca_voluntariado].', 'convoca-members' ),
				'opcional'  => true,
			),
			'convoca_mi_area'               => array(
				'title'     => __( 'Página: Área de Miembro', 'convoca-members' ),
				'shortcode' => '[convoca_mi_area]',
				'fix'       => __( 'Crea una página con el shortcode [convoca_mi_area].', 'convoca-members' ),
			),
			'convoca_verificar_certificado' => array(
				'title'     => __( 'Página: Verificación de Certificados', 'convoca-members' ),
				'shortcode' => __( '[convoca_verificar_certificado]', 'convoca-members' ),
				'fix'       => __( 'Crea una página con el shortcode [convoca_verificar_certificado].', 'convoca-members' ),
				'opcional'  => true,
			),
			'convoca_renovar'               => array(
				'title'     => __( 'Página: Renovar membresía', 'convoca-members' ),
				'shortcode' => '[convoca_renovar]',
				'fix'       => __( 'Crea una página con el shortcode [convoca_renovar]: los avisos de renovación enlazan ahí (sin ella, al panel del socio).', 'convoca-members' ),
				'opcional'  => true,
			),
			'convoca_panel_reservas'        => array(
				'title'     => __( 'Página: Panel de Reservas', 'convoca-members' ),
				'shortcode' => __( '[convoca_panel_reservas]', 'convoca-members' ),
				'fix'       => __( 'Solo hace falta si usas el enlace QR de la tarjeta: créala con el shortcode [convoca_panel_reservas].', 'convoca-members' ),
				'opcional'  => true,
			),
		);

		foreach ( $required_pages as $slug => $data ) {
			$page     = $this->find_page_by_shortcode( $data['shortcode'] );
			$opcional = ! empty( $data['opcional'] );

			// Una página opcional que falta no rompe el plugin: es un aviso, no un error crítico (#89).
			// El panel ya separa las dos cuentas desde core 2.4.5.
			$status = 'ok';
			if ( ! $page ) {
				$status = $opcional ? 'warning' : 'error';
			}

			$checks[] = array(
				'title'   => $data['title'],
				'status'  => $status,
				'message' => $page
					? sprintf( /* translators: %s: page title */ __( 'Detectada: %s', 'convoca-members' ), get_the_title( $page ) )
					: ( $opcional
						? __( 'No configurada (opcional en este sitio).', 'convoca-members' )
						: __( 'No se ha encontrado ninguna página con este shortcode.', 'convoca-members' ) ),
				'fix'     => ! $page ? $data['fix'] : '',
			);
		}

		// 3. Database
		$db_version = get_option( 'convoca_members_db_version', '0' );
		$is_db_ok   = version_compare( $db_version, CONVOCA_MEMBERS_DB_VERSION, '>=' );
		$checks[]   = array(
			'title'   => __( 'Base de Datos', 'convoca-members' ),
			'status'  => $is_db_ok ? 'ok' : 'warning',
			'message' => sprintf( /* translators: %s: database version */ __( 'Versión actual: %s', 'convoca-members' ), $db_version ),
			'fix'     => ! $is_db_ok ? __( 'La base de datos necesita actualizarse. Desactiva y vuelve a activar el plugin.', 'convoca-members' ) : '',
		);

		update_option(
			self::CACHE_KEY,
			array(
				'results' => $checks,
				'expires' => time() + HOUR_IN_SECONDS,
			)
		);

		return $checks;
	}

	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	private function find_page_by_shortcode( string $shortcode ) {
		global $wpdb;
		$query = $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_content LIKE %s AND post_status = 'publish' AND post_type = 'page' LIMIT 1", '%' . $wpdb->esc_like( $shortcode ) . '%' );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Statement is already prepared via $wpdb->prepare() above.
		return $wpdb->get_var( $query );
	}
}
