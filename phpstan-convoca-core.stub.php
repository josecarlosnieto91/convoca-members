<?php
/**
 * PHPStan stubs for Convoca\Core and Convoca\Gateway classes.
 *
 * This plugin extends/uses classes provided by the separate convoca-core and
 * convoca-gateway plugins at runtime, which are NOT present in this repo's CI.
 * Signature-accurate stubs keep PHPStan able to resolve the class hierarchy
 * without depending on ../convoca-core or ../convoca-gateway.
 *
 * Signatures mirror the real implementations (read from convoca-core/includes
 * and convoca-gateway/includes) so PHPStan catches real type errors instead of
 * false "class not found" noise.
 *
 * Analysis-only: never loaded at runtime (namespace-guarded under PHPStan).
 */

namespace Convoca\Core {
	/**
	 * Definida en convoca-core/includes/admin-appearance.php; se usa desde la
	 * exportación a PDF de listados. El análisis es aislado (core no está en el
	 * repo), así que la firma se declara aquí.
	 */
	function convoca_export_pdf( string $title, array $headers, array $rows, string $filename ): void {}

	/**
	 * Enlaces de correo resueltos contra las páginas reales del sitio
	 * (convoca-core/includes/Email_Links.php).
	 */
	class Email_Links {
		public static function panel(): string {
			return '';
		}

		/** @return array<string, string> */
		public static function footer(): array {
			return array();
		}
	}

	/**
	 * Copia informativa de los correos al administrador o al monitor de la actividad
	 * (convoca-core/includes/Email_Copy.php). El canal de envío se inyecta por contexto.
	 */
	class Email_Copy {
		public const OPTION = 'convoca_email_copy';

		public static function enabled(): bool {
			return true;
		}

		/** @return array<int, string> */
		public static function activity_monitors( int $actividad_id ): array {
			return array();
		}

		/**
		 * @param array<string, mixed> $context
		 * @return array<int, string>
		 */
		public static function recipients( array $context = array() ): array {
			return array();
		}

		/** @param array<string, mixed> $context */
		public static function maybe_copy( array $context ): bool {
			return true;
		}
	}

	abstract class Upgrade_Manager {
		public function init(): void {}
		public function maybe_upgrade(): void {}
		public function force_version_check(): void {}
		protected function run_upgrades( string $from, string $to ): void {}
		protected function run_data_migration( callable $callback, string $description ): void {}
		protected function update_db_version( string $version ): void {}
		protected function get_saved_version(): string {
			return '';
		}
		protected function is_cached(): bool {
			return false;
		}
		protected function set_cache(): void {}
		protected function clear_cache(): void {}

		abstract protected function get_db_version(): string;
		abstract protected function get_option_name(): string;
		abstract protected function get_transient_prefix(): string;
		abstract protected function get_upgrade_callbacks(): array;
	}

	final class Logger {
		public static function log( string $message, string $level = 'info', string $context = 'General', ?int $object_id = null ): void {}
		public static function info( string $message, string $context = 'General', ?int $object_id = null ): void {}
		public static function warning( string $message, string $context = 'General', ?int $object_id = null ): void {}
		public static function error( string $message, string $context = 'General', ?int $object_id = null ): void {}
		public static function debug( string $message, string $context = 'General' ): void {}
		public static function get_logs( array $args = array() ): array {
			return array();
		}
	}

	final class Utils {
		public static function validate_dni( string $dni ): bool { return true; }
		public static function validar_dni( string $dni ): bool { return true; }
		public static function format_date( string $date, string $format = 'd/m/Y' ): string { return ''; }
		public static function escape_csv_field( $field ): string { return ''; }
		public static function stream_csv( string $filename, array $headers, iterable $rows, string $separator = ';' ): int { return 0; }
		public static function generate_access_code( int $length = 8 ): string { return ''; }
		public static function do_action( string $new_hook, string $old_hook = '', ...$args ): void {}
		public static function check_rate_limit( string $action, int $max = 10, int $window = 300, string $identity = '', bool $cerrar_por_identidad = false ): bool { return true; }

		/** @return array<int, array<string, mixed>> */
		public static function rate_limit_blocks( string $action = '' ): array { return array(); }

		public static function rate_limit_clear( string $clave ): bool { return true; }
		public static function acquire_lock( string $key, int $ttl = 60 ): bool { return true; }
		public static function release_lock( string $key ): bool { return true; }
		public static function get_branding_html( string $filter_suffix = 'common', string $css_class = '', string $style = 'color:#ffffff;margin:0;font-size:24px;' ): string { return ''; }
		public static function get_document_theme( string $suffix = '' ): string { return 'light'; }
		public static function set_document_theme( string $theme ): string { return $theme; }
		public static function get_persistent_salt(): string { return ''; }
		public static function render_diagnostic_panel( array $checks, string $title = '' ): void {}
		public static function render_log_level_badge( string $level ): string { return ''; }
		public static function admin_notice( string $message, string $type = 'success' ): void {}
		public static function render_stored_notices(): void {}
		public static function is_plugin_active_safe( string $plugin ): bool { return true; }
		public static function rest_cache_get( string $key, int $ttl, callable $callback ): array { return array(); }
	}

	final class Features {
		public static function is_gateway_active(): bool {
			return class_exists( '\\Convoca\\Gateway\\Payment_Handler' ) || defined( 'CONVOCA_GATEWAY_VERSION' );
		}
		public static function is_members_active(): bool { return true; }
		public static function is_enroll_active(): bool { return true; }
		public static function is_shifts_active(): bool { return true; }
	}

	final class License_Manager {
		public static function has_pro( string $feature ): bool { return true; }
	}

	final class Webhook_Manager {
		public static function events(): array { return array(); }
		public static function get_webhooks(): array { return array(); }
		public static function get_webhook( string $id ): ?array { return null; }
		public static function add_webhook( array $data ): string { return ''; }
		public static function update_webhook( string $id, array $data ): bool { return true; }
		public static function delete_webhook( string $id ): bool { return true; }
		public static function test_webhook( string $id ): bool { return true; }
		public static function get_delivery_logs( string $webhook_id, int $limit = 20 ): array { return array(); }
		public static function clear_delivery_logs( string $webhook_id ): void {}
	}

	final class Installer {
		public static function db_init(): void {}
	}

	final class Email_Layout {
		public static function render( string $body, string $subject = '', array $opts = array() ): string { return ''; }
		public static function meta_table( array $rows ): string { return ''; }
		public static function button_html( string $url, string $text ): string { return ''; }
	}

	class Signature {
		public function __construct() {}
		public function get_last_error(): string { return ''; }
		public function get_acceptance_stamp_html( $acceptor_name, $ip, $timestamp, $content_to_hash ) { return ''; }
		public function create_hash( $content, $ip, $timestamp ) { return ''; }
		public function generate_pdf( $template_content, $data, $output_path, $options = array() ): string|false { return false; }
	}

	final class Notifications {
		public static function get_member( int $member_id, int $limit = 10 ): array { return array(); }
		public static function count_member_unread( int $member_id ): int { return 0; }
		public static function mark_member_read( int $member_id, string $notification_id ): void {}
		public static function mark_member_all_read( int $member_id ): void {}
	}

	/**
	 * Registro de intentos de los formularios públicos (core 2.5.0).
	 */
	final class Intentos {
		/**
		 * Anota un intento.
		 *
		 * @param string               $tipo      Tipo.
		 * @param string               $resultado Resultado.
		 * @param array<string, mixed> $args      Datos.
		 * @return int
		 */
		public static function registrar( string $tipo, string $resultado, array $args = array() ): int { return 0; }

		/**
		 * Huella del correo.
		 *
		 * @param string $email Correo.
		 * @return string
		 */
		public static function identidad( string $email ): string { return ''; }
	}

	/**
	 * Honeypot y trampa de tiempo (core 2.5.0).
	 */
	final class Anti_Bot {
		/**
		 * Campos ocultos.
		 *
		 * @return string
		 */
		public static function campos(): string { return ''; }

		/**
		 * Motivo por el que se considera bot.
		 *
		 * @param array<string, mixed> $datos Datos.
		 * @param int|null             $ahora Momento.
		 * @return string|null
		 */
		public static function motivo( array $datos, ?int $ahora = null ): ?string { return null; }

		/**
		 * ¿Llegó sin sello?
		 *
		 * @param array<string, mixed> $datos Datos.
		 * @return bool
		 */
		public static function sin_sello( array $datos ): bool { return false; }

		/**
		 * Gasta el sello del envío (core#143).
		 *
		 * @param array<string, mixed> $datos Datos del envío.
		 * @return void
		 */
		public static function consumir( array $datos ): void {}
	}

	/**
	 * Cifrado de datos en reposo (convoca-core/includes/Cifrado.php).
	 */
	final class Cifrado {
		public const PREFIX = 'enc:v1:';
		public static function disponible(): bool { return false; }
		public static function cifrar( string $claro ): string { return $claro; }
		public static function descifrar( string $valor ): string { return $valor; }
		public static function indice_ciego( string $valor ): string { return ''; }
	}
}

namespace Convoca\Gateway {
	final class Payment_Handler {
	public static function get_member_token( int $member_id ): string { return ''; }
	public static function create_payment( array $data ): array|\WP_Error { return array(); }
	public static function build_payment_url( int $pago_id, string $token = '', ?int $expires_ts = null ): string { return ''; }

		public static function receipt_url( int $pago_id ): string { return ''; }
	/** @deprecated Alias de compatibilidad de build_payment_url() (convoca-core#16). */
	public static function get_payment_link( int $pago_id, string $token = '', ?int $expires_ts = null ): string { return ''; }
	/**
	 * @return array{pago_id:int, payment_url:string, status:string, response:string}|\WP_Error
	 */
	public static function auto_renew_charge( int $member_id, int $amount_cents, string $product_desc ): array|\WP_Error { return array(); }
	}

	final class CPT_Pago {
		public static function get_meta( int $post_id ): array { return array(); }
		/**
		 * Formatea un importe en céntimos para enseñarlo (lo usa el correo de transferencia, gateway#9).
		 *
		 * El formateador de verdad vive en el gateway: aquí está para que el análisis aislado de members
		 * sepa que existe, igual que con el resto de su API.
		 */
		public static function format_amount( int $cents ): string { return ''; }
	}
}

namespace {
	// Funciones globales del plugin convoca-core (ausente en análisis aislado).
	if ( ! function_exists( 'convoca_export_pdf' ) ) {
		/**
		 * Export a CSV and trigger a download.
		 *
		 * @param string $title    Document title.
		 * @param array  $headers  Column headers.
		 * @param array  $rows     Data rows.
		 * @param string $filename Base filename without extension.
		 */
		function convoca_export_pdf( string $title, array $headers, array $rows, string $filename ): void {}
	}
}

namespace Convoca\Core\Admin {

    final class Diagnostico
    {
        public const SEVERITY_OK = 'ok';
        public const SEVERITY_WARNING = 'warning';
        public const SEVERITY_ERROR = 'error';

        public static function php( string $minimo = '8.0' ): array { return array(); }
        public static function tablas( array $tablas, string $arreglo = '' ): array { return array(); }
        public static function cron( array $eventos, string $arreglo = '' ): array { return array(); }
        public static function resultado( string $id, string $label, string $message, string $severity ): array { return array(); }
        public static function con_arreglo( array $resultado, string $fix ): array { return array(); }
        public static function pintar( array $resultados, string $titulo ): void {}
    }

    /**
     * Andamiaje de las pantallas de administración del núcleo (convoca-core#16).
     *
     * Las pantallas de este plugin heredan de aquí (o usan el trait): en el CI aislado el núcleo no está
     * a mano, así que sus símbolos se declaran en el stub para que el análisis resuelva la jerarquía.
     */
    trait Andamiaje_Admin
    {
        abstract protected function ganchos(): array;
        protected function editor_propio(): ?array { return null; }
        protected function nodo_barra(): ?array { return null; }
        public function __construct() {}
        protected function registrar_subpagina( ?string $padre, string $titulo, string $menu, string $capacidad, string $slug, callable $callback ): string { return ''; }
        protected function encolar_estilo_comun(): void {}
        protected function exigir_guardado( string $nonce, string $capacidad, string $mensaje ): void {}
        public function redirigir_editor_propio(): void {}
        public static function redirigir_pantallas_crudas( array $destinos ): void {}
        public function apuntar_nodo_barra( \WP_Admin_Bar $wp_admin_bar ): void {}
    }

    abstract class Pantalla_Admin
    {
        use Andamiaje_Admin;
    }
}
