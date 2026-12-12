<?php
/**
 * Plugin Name:       Convoca Members
 * Plugin URI:        https://getconvoca.app
 * Description:       Members, volunteers and communications management.
 * Version: 2.16.59
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Tested up to:      7.1.3
 * Author:            Jose Carlos Nieto Ramos
 * Author URI:        https://getconvoca.app
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       convoca-members
 * Domain Path:       /languages
 * Requires Plugins:  convoca-core
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ── Composer autoload ─────────────────────────────── */
$composer_autoload = __DIR__ . '/vendor/autoload.php';
if ( file_exists( $composer_autoload ) ) {
	require_once $composer_autoload;
}

/*
── Convoca Core fallback ──────────────────────────
*/
// Core classes auto-loaded via Convoca Core's Composer PSR-4

// Compatibility Check: Ensure Convoca Core is loaded.
if ( ! class_exists( '\\Convoca\\Core\\Utils' ) ) {
	add_action(
		'admin_notices',
		function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				'Convoca Members requiere el plugin Convoca Core activo para funcionar.'
			);
		}
	);
	return;
}

/* ── Constants ────────────────────────────────────────────── */
if ( ! defined( 'CONVOCA_MEMBERS_VERSION' ) ) {
	// Cache-buster de los assets. Debe seguir la versión del plugin: si se queda
	// fija, la CDN y los navegadores sirven JS/CSS viejos para esa misma URL.
	$convoca_members_header = get_file_data( __FILE__, array( 'Version' => 'Version' ), 'plugin' );
	define( 'CONVOCA_MEMBERS_VERSION', ! empty( $convoca_members_header['Version'] ) ? $convoca_members_header['Version'] : '2.8.0' );
}
if ( ! defined( 'CONVOCA_MEMBERS_DB_VERSION' ) ) {
	// Versión de la BASE DE DATOS. Va pegada a la versión del plugin, y no clavada a mano: el gestor de
	// migraciones compara esta versión con la guardada en la instalación y **sale por el atajo si no ha
	// subido**, así que una constante que nadie incrementa deja el sistema de migraciones muerto y en
	// silencio. Medido el 16/10/2026: esta constante llevaba en `1.0.3` desde el principio, la instalación
	// tenía guardado `1.0.3` y **ninguna migración se había ejecutado nunca** — tampoco la limpieza de
	// 2.8.47. Cada migración sigue declarando la versión del plugin en la que entra (`get_upgrade_callbacks`),
	// y solo se ejecutan las que quedan por encima de la guardada.
	$convoca_members_header_db = get_file_data( __FILE__, array( 'Version' => 'Version' ), 'plugin' );
	define( 'CONVOCA_MEMBERS_DB_VERSION', ! empty( $convoca_members_header_db['Version'] ) ? $convoca_members_header_db['Version'] : '2.8.0' );
}
if ( ! defined( 'CONVOCA_MEMBERS_FILE' ) ) {
	define( 'CONVOCA_MEMBERS_FILE', __FILE__ );
}
if ( ! defined( 'CONVOCA_MEMBERS_DIR' ) ) {
	define( 'CONVOCA_MEMBERS_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'CONVOCA_MEMBERS_URL' ) ) {
	define( 'CONVOCA_MEMBERS_URL', plugin_dir_url( __FILE__ ) );
}

/*
── Autoloader ─────────────────────────────────────────────
*/
// PSR-4 autoloading handled by Composer (vendor/autoload.php)

/* ── Activation / Deactivation ────────────────────────────── */
register_activation_hook(
	__FILE__,
	function (): void {
		if ( ! class_exists( '\\Convoca\\Core\\Utils' ) ) {
			deactivate_plugins( plugin_basename( __FILE__ ) );
			wp_die( esc_html__( 'Convoca Members requires Convoca Core to be active. Please activate Convoca Core first.', 'convoca-members' ) );
		}
		// Autoloader is already registered, no need to require these manually.
		\Convoca\Members\CPT_Miembro::register();
		\Convoca\Core\Installer::db_init();

		// Página para subir el justificante; sin ella el enlace del correo no lleva a ninguna parte.
		\Convoca\Members\Justificante::asegurar_pagina();

		// Schedule Daily Cron.
		if ( ! wp_next_scheduled( 'convoca_daily_event' ) ) {
			wp_schedule_event( time(), 'daily', 'convoca_daily_event' );
		}

		// Schedule Weekly Cron (admin digest).
		if ( ! wp_next_scheduled( 'convoca_weekly_event' ) ) {
			// Next Monday at 08:00.
			$next_monday = strtotime( 'next monday 08:00:00' );
			wp_schedule_event( $next_monday, 'weekly', 'convoca_weekly_event' );
		}

		flush_rewrite_rules();

		// Default email templates.
		\Convoca\Members\Email_Manager::install_defaults();

		// Default settings.
		if ( false === get_option( 'convoca_members_settings' ) ) {
			update_option(
				'convoca_members_settings',
				array(
					'admin_email'  => get_option( 'admin_email' ),
					'iban'         => '',
					'rgpd_version' => '1.0',
				)
			);
		}

		// Always ensure administrators have the necessary capabilities.
		$role = get_role( 'administrator' );
		if ( $role ) {
			$role->add_cap( 'gestionar_miembros' );
			$role->add_cap( 'gestionar_documentos_voluntariado' );
			$role->add_cap( 'view_reports' );
			$role->add_cap( 'convoca_shifts_manage_turnos' );
			$role->add_cap( 'convoca_shifts_view_stats' );
			$role->add_cap( 'convoca_shifts_audit_hours' );
			$role->add_cap( 'convoca_manage_checkin' );
			$role->add_cap( 'convoca_manage_evaluations' );
			$role->add_cap( 'convoca_view_reports' );
			$role->add_cap( 'convoca_manage_hours' );
			$role->add_cap( 'convoca_export_members' );
			$role->add_cap( 'convoca_manage_webhooks' );
			$role->add_cap( 'convoca_view_payments' );
			$role->add_cap( 'convoca_manage_payments' );
			$role->add_cap( 'common_view_logs' );
			$role->add_cap( 'common_manage_backup' );
		}

		// El rol `monitor_actividad` lo crea Convoca Core, que es el dueño del vocabulario de personas. Aquí
		// sólo se le añaden las capacidades de las pantallas propias (más abajo).

		// Add caps to other relevant roles if they exist.
		//
		// `gestionar_miembros` NO se reparte: es la capacidad que desbloquea el DNI descifrado,
		// la búsqueda de socios y el alta de fichas. Un monitor de actividad es un voluntario y
		// un shop_manager es de la tienda; ninguno debe ver datos de socios (auditoría 2026-12,
		// members#184).
		foreach ( array( 'shop_manager', 'monitor_actividad' ) as $role_name ) {
			$r = get_role( $role_name );
			if ( $r ) {
				$r->add_cap( 'view_reports' );
				$r->add_cap( 'manage_inscripciones' );

				// New granular caps for monitor_actividad.
				if ( $role_name === 'monitor_actividad' ) {
					$r->add_cap( 'convoca_shifts_manage_turnos' );
					$r->add_cap( 'convoca_shifts_view_stats' );
					$r->add_cap( 'convoca_shifts_audit_hours' );
					$r->add_cap( 'convoca_manage_checkin' );
					$r->add_cap( 'convoca_manage_evaluations' );
					$r->add_cap( 'convoca_view_reports' );
					$r->add_cap( 'convoca_manage_hours' );
				}
			}
		}

		// Aquí se le daban al monitor las capacidades de edición de `post` para que pudiera tocar
		// turnos y actividades, porque los dos CPT se registraban con `capability_type => 'post'`.
		// Ya no: `centro_turno` (shifts) y `actividad` (enroll) tienen capacidades propias, y el
		// vocabulario del rol vive en Convoca Core. Volver a ponerlas aquí reabriría el blog del
		// sitio al monitor (core#148) y peleaba con la retirada de Core en cada activación.

		// El rol `voluntario_aprobado` y su capacidad `gestionar_mis_turnos` los crea y los mantiene Convoca
		// Core: el vocabulario de personas es del producto. Members administra QUIÉN lo tiene (sus fichas y
		// sus aprobaciones), no el rol.

		// Save initial DB version.
		add_option( 'convoca_members_db_version', CONVOCA_MEMBERS_DB_VERSION, '', false );
	}
);


register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'convoca_daily_event' );
		wp_clear_scheduled_hook( 'convoca_weekly_event' );
		flush_rewrite_rules();
	}
);

/*
── Boot ───────────────────────────────────────────────────
*/
/* ── Script translations (JS i18n) ──────────────────────── */
add_action(
	'init',
	function () {
		wp_set_script_translations( 'convoca-members-scripts', 'convoca-members', plugin_dir_path( __FILE__ ) . 'languages/' );
	},
	20
);

add_action(
	'plugins_loaded',
	function (): void {

		// Load translations.
		load_plugin_textdomain( 'convoca-members', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

		// Core. Los CPT se registran en init (add_action más abajo); aquí solo
		// se instancian las clases cuyo constructor engancha hooks.
		new \Convoca\Members\Estados();
		new \Convoca\Members\Email_Manager();
		new \Convoca\Members\Rest_API();
		new \Convoca\Members\Payment_Listener();
		new \Convoca\Members\CPT_Documento();
		\Convoca\Members\Listado_Cache::init();
		\Convoca\Members\PDF_Document::init();
		\Convoca\Members\Certificate_Generator::init();
		\Convoca\Members\Voluntariado_Manager::init();
		\Convoca\Members\Voluntariado_Gamification::init();
		// GDPR compliance: data export/erasure via WordPress Privacy Tools.
		\Convoca\Members\GDPR_Tools::init();
		// Automation handled via state hooks.
		// Load Cron Jobs.
		new \Convoca\Members\Cron_Manager();
		new \Convoca\Members\Audit_Logger();

		// Upgrade Manager (checks for DB version upgrades on admin_init).
		new \Convoca\Members\Members_Upgrade_Manager();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\Convoca\Members\CLI::registrar();
		}

		// Admin.
		if ( is_admin() ) {
			new \Convoca\Members\Admin_Page();
			new \Convoca\Members\Admin_Settings();
			new \Convoca\Members\Admin_Metaboxes();
			new \Convoca\Members\CSV_Exporter();
			new \Convoca\Members\Admin_Horas();
			new \Convoca\Members\Admin_Dashboard();
			new \Convoca\Members\Admin_Webhooks();
			new \Convoca\Members\Admin_Proyectos();
			new \Convoca\Members\Admin_Member_Editor();
			new \Convoca\Members\Admin_Import_CSV();

			// El botón de registrar el consentimiento (members#41) vive en el listado, pero el listado solo
			// se instancia al pintar su pantalla: el gancho tiene que estar puesto SIEMPRE o el botón no
			// hace nada. Por eso el manejador es estático y se registra aquí (medido en la demo).
			add_action( 'admin_post_convoca_registrar_consentimiento', array( \Convoca\Members\Admin_List::class, 'registrar_consentimiento' ) );
			// Y la reconciliación de la ficha (members#39), por el mismo motivo: el manejador tiene que estar
			// enganchado cuando llega la petición, no solo cuando se pinta la pantalla.
			add_action( 'admin_post_convoca_reconciliar_ficha', array( \Convoca\Members\Admin_List::class, 'handle_reconciliar' ) );

			// Los avisos del circuito del voluntariado (members#50): un correo por paso, y solo cuando hay
			// algo que hacer.
			\Convoca\Members\Circuito_Voluntariado::init();
		}

		// Panel del ecosistema: altas pendientes de pago o de documentación (core#150). Fuera de
		// `is_admin()` a propósito: el filtro solo se evalúa al pintar el panel, y así responde también
		// cuando el panel se renderiza desde otra entrada.
		add_filter( 'convoca_dashboard_pendientes', array( \Convoca\Members\Admin_Dashboard::class, 'anunciar_pendientes' ) );

		// Public.
		new \Convoca\Members\Form_Handler();
		\Convoca\Members\Justificante::init();
		\Convoca\Members\Datos_Socio::init();
		new \Convoca\Members\Form_Voluntariado();
		new \Convoca\Members\Mi_Area();
		new \Convoca\Members\Verificar_Certificado();
		new \Convoca\Members\Block_Members();
	}
);

// El rol de socio se asegura en cada carga, no solo al activar: si no, una instalación que se actualiza
// (como la demo) se queda sin él hasta que alguien desactive y vuelva a activar el plugin (issue #30).
add_action( 'init', array( \Convoca\Members\Roles_Miembro::class, 'crear_roles' ) );

// Lo que Members aporta a los demás: las personas asignables y quién acredita horas. El vocabulario (roles
// y capacidades) es del producto y lo mantiene Core; esto son fichas y aprobaciones, que sólo sabe Members.
\Convoca\Members\Integracion_Contratos::init();

add_action( 'init', array( \Convoca\Members\CPT_Miembro::class, 'register' ) );

// Manda a su pantalla propia quien llegue a la cruda de WordPress de estos tipos (issues #15 y #35).
//
// Con `show_ui => false` esos tipos ya no tienen listado ni alta crudos, pero la URL sigue existiendo y
// WordPress la resuelve de la peor forma posible: **un 500 sin mensaje** (medido: 500 en `inscripcion`,
// `pago` y `convoca_documento`, y lo mismo con `edit-tags.php` en una taxonomía sin interfaz). Un marcador
// guardado en el navegador se convierte en un error de servidor.
//
// El alta va al **editor** y el listado a la **lista**: el mapa viejo mandaba las dos al listado, y por eso
// `post-new.php?post_type=proyecto` aterrizaba en la lista en vez de en «Añadir proyecto» (core#16).
// `post.php?post=N` no se toca: `CPT_Miembro` y compañía ya lo redirigen a su editor propio.
\Convoca\Core\Admin\Pantalla_Admin::redirigir_pantallas_crudas(
	array(
		'miembro'           => array(
			'lista' => 'conv-members',
			'alta'  => 'conv-member-editor',
		),
		'proyecto'          => array(
			'lista' => 'conv-proyectos',
			'alta'  => 'conv-proyecto-editor',
		),
		'registro_hora'     => array(
			'lista' => 'conv-horas',
			'alta'  => 'conv-horas-editor',
		),
		// Los documentos se gestionan en la ficha del socio: no hay lista propia a la que llevar.
		'convoca_documento' => array( 'lista' => 'conv-members' ),
	)
);

// Al borrar una ficha definitivamente se borra también su fila de la secuencia de números de socio:
// sin esto la tabla solo crecía (124 de 124 huérfanas en la demo, todas en el sitio de pruebas). Issue #16.
add_action( 'before_delete_post', array( \Convoca\Members\CPT_Miembro::class, 'borrar_fila_secuencia' ) );
add_action( 'init', array( \Convoca\Members\CPT_Registro_Hora::class, 'register' ) );
add_action( 'init', array( \Convoca\Members\CPT_Proyecto::class, 'register' ) );
add_action( 'add_meta_boxes_proyecto', array( \Convoca\Members\CPT_Proyecto::class, 'render_metabox' ) );
add_action( 'save_post_proyecto', array( \Convoca\Members\CPT_Proyecto::class, 'save_metabox' ) );

/* ── Admin Actions ────────────────────────────────────────── */
add_action(
	'admin_post_convoca_approve_member',
	function () {
		if ( ! current_user_can( 'edit_users' ) ) {
			wp_die( esc_html__( 'No tienes permisos.', 'convoca-members' ) );
		}

		$id = (int) ( $_GET['member_id'] ?? 0 );
		check_admin_referer( 'convoca_approve_member_' . $id );

		$estado = (string) get_post_meta( $id, '_convoca_estado_miembro', true );
		if ( ! \Convoca\Members\Estados::permite( $estado, 'activo' ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=conv-members&msg=error' ) );
			exit;
		}

		if ( $id && \Convoca\Members\CPT_Miembro::approve_member( $id ) ) {
			// Generate WP user + send credentials.
			\Convoca\Members\Process_Member::handle_approved( $id );
			// Redirect back.
			wp_safe_redirect( admin_url( 'admin.php?page=conv-members&msg=approved' ) );
			exit;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=conv-members&msg=error' ) );
		exit;
	}
);

// El manejador de `convoca_delete_member` vive en Admin_Member_Editor. Aquí hubo un segundo registro
// del mismo hook que se ejecutaba antes y, con su `exit`, dejaba muerto al de la clase: el enlace
// «Eliminar» acababa en la papelera y el manejador bueno nunca corría (issue #27).

add_action(
	'admin_post_convoca_pdf_card',
	function () {
		$id = (int) ( $_GET['member_id'] ?? 0 );

		// Security checks.
		if ( ! $id || get_post_type( $id ) !== 'miembro' ) {
			wp_die( esc_html__( 'ID de miembro no válido.', 'convoca-members' ) );
		}

		check_admin_referer( 'convoca_pdf_card_' . $id );

		if ( ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'No tienes permisos para ver la tarjeta de este miembro.', 'convoca-members' ) );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_html returns safe HTML
		echo \Convoca\Members\PDF_Card::get_html( $id );
		exit;
	}
);

/**
 * Verification shortcode: [convoca_verificar_socio]
 * Accessible publicly. Shows member name + plan if token is valid.
 */
// Activate volunteer member when approved.
add_action(
	'convoca_voluntario_aprobado',
	function ( int $user_id ): void {
		$member_id = (int) get_user_meta( $user_id, '_convoca_member_id', true );
		if ( $member_id ) {
			$estado = get_post_meta( $member_id, '_convoca_estado_miembro', true );
			if ( $estado !== 'activo' ) {
				\Convoca\Members\CPT_Miembro::approve_member( $member_id );
				\Convoca\Core\Logger::info( "Voluntario #$user_id aprobado -> miembro #$member_id activado", 'Members/Admin' );
			}
			// Generate WP user + send credentials (for volunteers who registered without being linked yet).
			\Convoca\Members\Process_Member::handle_approved( $member_id );
			// Ensure the WP user has the volunteer role.
			$ficha_voluntario = \Convoca\Members\Roles_Miembro::ficha_de_usuario( $user_id );
			if ( $ficha_voluntario ) {
				\Convoca\Members\Roles_Miembro::anadir( $ficha_voluntario, \Convoca\Members\Roles_Miembro::VOLUNTARIO );
			} else {
				$user = get_userdata( $user_id );
				// add_role, no set_role: el voluntariado se suma a lo que ya tuviera.
				if ( $user && ! in_array( 'voluntario_aprobado', (array) $user->roles, true ) ) {
					$user->add_role( 'voluntario_aprobado' );
				}
			}
		}
	}
);
add_shortcode(
	'convoca_verificar_socio',
	function (): string {
		Mi_Area::enqueue_front_assets();
		$member_id = (int) ( $_GET['id'] ?? 0 );
		$token     = sanitize_text_field( $_GET['token'] ?? '' );

		if ( ! $member_id || ! $token ) {
			return '<div class="convoca-alert convoca-alert--info" style="display:block;max-width:500px;margin:40px auto;text-align:center;">
            <p>' . __( 'Escanea el código QR de tu tarjeta de socio para verificar tu membresía.', 'convoca-members' ) . '</p>
        </div>';
		}

		$expected = hash_hmac( 'sha256', 'member_' . $member_id, \Convoca\Core\Utils::get_persistent_salt() );
		if ( ! hash_equals( $expected, $token ) ) {
			return '<div class="convoca-alert convoca-alert--danger" style="display:block;max-width:500px;margin:40px auto;text-align:center;">
            <p><strong>' . __( 'Tarjeta no válida', 'convoca-members' ) . '</strong></p>
            <p>' . __( 'El código de verificación no coincide.', 'convoca-members' ) . '</p>
        </div>';
		}

		$post = get_post( $member_id );
		if ( ! $post || $post->post_type !== 'miembro' ) {
			return '<div class="convoca-alert convoca-alert--danger" style="display:block;max-width:500px;margin:40px auto;text-align:center;">
            <p>' . __( 'Socio no encontrado.', 'convoca-members' ) . '</p>
        </div>';
		}

		$estado = get_post_meta( $member_id, '_convoca_estado_miembro', true );
		if ( $estado !== 'activo' ) {
			return '<div class="convoca-alert convoca-alert--warning" style="display:block;max-width:500px;margin:40px auto;text-align:center;">
            <p><strong>' . __( 'Membresía no activa', 'convoca-members' ) . '</strong></p>
            <p>' . __( 'El socio no tiene una membresía activa en este momento.', 'convoca-members' ) . '</p>
        </div>';
		}

		$plan       = get_post_meta( $member_id, '_convoca_plan', true );
		$plan_label = '';
		if ( class_exists( '\\Convoca\\Members\\CPT_Miembro' ) ) {
			$plans      = \Convoca\Members\CPT_Miembro::get_plans();
			$plan_label = $plans[ $plan ]['label'] ?? $plan;
		}
		$num = get_post_meta( $member_id, '_convoca_numero_socio', true );

		return '<div style="max-width:500px;margin:40px auto;text-align:center;background:#fff;border-radius:16px;padding:40px;box-shadow:0 10px 25px rgba(0,0,0,0.05);">
        <div style="font-size:64px;margin-bottom:20px;">✅</div>
        <h2 style="color:var(--wp--preset--color--violeta,#320028);margin:0 0 10px;">' . esc_html__( 'Socio Activo', 'convoca-members' ) . '</h2>
        <p style="font-size:18px;font-weight:700;margin:5px 0;">' . esc_html( $post->post_title ) . '</p>
        <p style="color:#666;">' . ( $num ? '#' . esc_html( str_pad( $num, 4, '0', STR_PAD_LEFT ) ) : '' ) . ' · ' . esc_html( $plan_label ) . '</p>
        <p style="font-size:13px;color:#999;margin-top:20px;">' . esc_html__( 'Verificado por Convoca', 'convoca-members' ) . '</p>
    </div>';
	}
);

/*
 * Diagnóstico compartido: este módulo aporta sus comprobaciones a la página Salud del núcleo.
 *
 * El núcleo ya no nombra clases de otros plugins (antes llegaba a `Admin_Settings::get_system_checks()`
 * por reflexión); pregunta por el filtro y aquí se contesta.
 */
add_filter( 'convoca_system_checks', array( '\Convoca\Members\Admin_Settings', 'aportar_checks' ), 10, 2 );

/*
 * Planes y estados del socio: los aporta este módulo.
 *
 * El núcleo los pedía con `class_exists( 'CPT_Miembro' )` y `Estados::LABELS` —sabía el nombre de
 * nuestras clases— y encima la constante no existía: la API real es `Estados::labels()`. Aquí se
 * contesta a los dos filtros con los datos de verdad.
 */
add_filter(
	'convoca_member_plans',
	static function () {
		return \Convoca\Members\CPT_Miembro::get_plans();
	}
);
add_filter(
	'convoca_member_states',
	static function () {
		return \Convoca\Members\Estados::labels();
	}
);
