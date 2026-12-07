<?php
/**
 * Bootstrap for convoca-members unit tests.
 * Provides comprehensive WordPress function stubs plus Convoca Core stubs.
 * All namespace declarations must come first.
 */


namespace {

    // Las clases del nucleo (Utils, Logger, Email_Links, Installer, Email_Layout, Mailer)
    // se cargan REALES. Aqui habia cuatro dobles que dejaban la suite corriendo en falso,
    // midiendo un comportamiento que no existe: es el mismo criterio que ya se aplico a
    // Email_Layout y Mailer mas abajo. El bootstrap del nucleo registra su autoloader, asi
    // que sus clases se encuentran con o sin vendor/ (en el CI solo se clona el repositorio).
    $convoca_core_dir = \getenv( 'CONVOCA_CORE_PATH' ) ?: \dirname( __DIR__, 2 ) . '/convoca-core';
    if ( \file_exists( $convoca_core_dir . '/tests/bootstrap-unit.php' ) ) {
        require_once $convoca_core_dir . '/tests/bootstrap-unit.php';
    }

    \define('WP_DEBUG', true);
    \define('ABSPATH', \dirname(__DIR__) . '/');
    \define('OBJECT', 'OBJECT');

    // Constantes de tiempo de WordPress: el código las usa para calcular antigüedad y plazos.
    \define('MINUTE_IN_SECONDS', 60);
    \define('HOUR_IN_SECONDS', 3600);
    \define('DAY_IN_SECONDS', 86400);
    \define('WEEK_IN_SECONDS', 604800);
    \define('MONTH_IN_SECONDS', 2592000);
    \define('YEAR_IN_SECONDS', 31536000);

    // ─── Shared stores for WP option/meta stubs ─────────────

    $GLOBALS['_wp_stores'] = [
        'options'     => [],
        'post_meta'   => [],
        'transients'  => [],
        'user_meta'   => [],
    ];

    if (!\function_exists('get_option')) {
        function get_option($key, $default = false) {
            $s = &$GLOBALS['_wp_stores']['options'];
            return \array_key_exists($key, $s) ? $s[$key] : $default;
        }
        function update_option($key, $value, $autoload = null) {
            $GLOBALS['_wp_stores']['options'][$key] = $value;
            return true;
        }
        function delete_option($key) {
            unset($GLOBALS['_wp_stores']['options'][$key]);
            return true;
        }
    }

    if (!\function_exists('get_post_meta')) {
        function get_post_meta($id, $key, $single = false) {
            $s = &$GLOBALS['_wp_stores']['post_meta'];
            $v = $s[$id][$key] ?? null;
            if ($v === null) return $single ? '' : [];
            if ($single) return $v;
            return \is_array($v) ? $v : [$v];
        }
        function update_post_meta($id, $key, $value) { $GLOBALS['_wp_stores']['post_meta'][$id][$key] = $value; return true; }
        function delete_post_meta($id, $key) { unset($GLOBALS['_wp_stores']['post_meta'][$id][$key]); return true; }
    }

    if (!\function_exists('get_transient')) {
        function get_transient($key) { return $GLOBALS['_wp_stores']['transients'][$key] ?? false; }
        function set_transient($key, $value, $exp = 0) { $GLOBALS['_wp_stores']['transients'][$key] = $value; return true; }
        function delete_transient($key) { unset($GLOBALS['_wp_stores']['transients'][$key]); return true; }
    }

    if (!\function_exists('get_userdata')) {
        function get_userdata($id) {
            if ($id <= 0) return false;
            // Override por test: _test_users[id] permite fijar roles y correo.
            if (!empty($GLOBALS['_test_users'][(int) $id])) {
                return $GLOBALS['_test_users'][(int) $id];
            }
            $u = new \stdClass();
            $u->ID = $id; $u->display_name = "User $id"; $u->first_name = "First$id";
            $u->user_email = "user$id@example.com"; $u->roles = ['voluntario_aprobado'];
            return $u;
        }
    }

    if (!\function_exists('get_user_meta')) {
        function get_user_meta($id, $key, $single = false) {
            $s = $GLOBALS['_wp_stores']['user_meta'];
            $v = $s[$id][$key] ?? '';
            return $single ? $v : ($v !== '' ? [$v] : []);
        }
        function update_user_meta($id, $key, $value) { $GLOBALS['_wp_stores']['user_meta'][$id][$key] = $value; return true; }
        function delete_user_meta($id, $key) { unset($GLOBALS['_wp_stores']['user_meta'][$id][$key]); return true; }
    }

    if (!\function_exists('current_time')) {
        function current_time($type = 'mysql') {
            if ($type === 'mysql') return \date('Y-m-d H:i:s');
            if ($type === 'Y-m-d') return \date('Y-m-d');
            if ($type === 'timestamp') return \time();
            return \date($type);
        }
    }

    if (!\function_exists('wp_date')) {
        function wp_date($format, $ts = null) { return \date($format, $ts ?? \time()); }
    }

    if (!\function_exists('get_the_title')) {
        // `_test_post_title` permite fijar el título (para probar, por ejemplo, un nombre largo).
        function get_the_title($id) { return $GLOBALS['_test_post_title'] ?? "Title #$id"; }
    }

    if (!\function_exists('get_post')) {
        function get_post($id = null) {
            if ($id === null) return null;
            if (isset($GLOBALS['_test_posts'][$id])) return $GLOBALS['_test_posts'][$id];
            $p = new \stdClass();
            $p->ID = $id; $p->post_title = "Post $id"; $p->post_type = 'post';
            $p->post_status = 'publish'; $p->post_date = '2026-06-01 10:00:00';
            return $p;
        }
    }

    if (!\function_exists('get_post_status')) {
        function get_post_status($id) { return 'publish'; }
    }

    if (!\function_exists('wp_insert_post')) {
        function wp_insert_post($data) {
            static $c = 100; $c++;
            update_post_meta($c, '_wp_insert_data', $data);
            return $c;
        }
    }

    if (!\function_exists('wp_update_post')) {
        function wp_update_post($data) {
            if (isset($data['ID'])) { update_post_meta($data['ID'], '_wp_update_data', $data); return $data['ID']; }
            return wp_insert_post($data);
        }
    }

    if (!\function_exists('current_user_can')) {
        function current_user_can($cap, ...$a) {
            // Por defecto concede; una prueba puede limitar con `_test_caps`.
            $caps = $GLOBALS['_test_caps'] ?? null;
            if (is_array($caps)) { return (bool) ($caps[$cap] ?? false); }
            return true;
        }
    }

    if (!\function_exists('get_current_user_id')) {
        function get_current_user_id() { return 1; }
    }

    if (!\function_exists('wp_verify_nonce')) {
        function wp_verify_nonce($n, $a) { return true; }
    }

    if (!\function_exists('__')) { function __($s, $d = 'default') { return $s; } }
    if (!\function_exists('_x')) { function _x($s, $c, $d = 'default') { return $s; } }
    if (!\function_exists('esc_html__')) { function esc_html__($s, $d = 'default') { return $s; } }

    // Traducción con plural: devuelve la forma singular cuando la cuenta es 1, como WordPress.
    if (!\function_exists('_n')) {
        function _n($single, $plural, $number, $domain = 'default') {
            return 1 === (int) $number ? \str_replace('%d', (string) $number, $single) : \str_replace('%d', (string) $number, $plural);
        }
    }

    // Fecha de publicación del post: la tarjeta la usa si el socio no tiene fecha de alta.
    if (!\function_exists('get_the_date')) {
        function get_the_date($format = 'Y-m-d', $post = null) { return $GLOBALS['_test_post_date'] ?? '2024-01-01'; }
    }

    // Descomposición de una URL (para pintar el dominio en la tarjeta).
    if (!\function_exists('wp_parse_url')) {
        function wp_parse_url($url, $component = -1) { return \parse_url($url, $component); }
    }
    if (!\function_exists('esc_attr__')) { function esc_attr__($s, $d = 'default') { return $s; } }
    if (!\function_exists('esc_html')) { function esc_html($s) { return \htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
    if (!\function_exists('esc_attr')) { function esc_attr($s) { return \htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
    if (!\function_exists('esc_url')) { function esc_url($s) { return $s; } }

    // Horas con el separador decimal del idioma del sitio. El stub respeta el global
    // `_test_decimal_coma` para poder probar los dos idiomas desde los tests.
    if (!\function_exists('number_format_i18n')) {
        function number_format_i18n($numero, $decimales = 0) {
            $texto = \number_format((float) $numero, (int) $decimales, '.', '');
            return !empty($GLOBALS['_test_decimal_coma']) ? \str_replace('.', ',', $texto) : $texto;
        }
    }
    // Las variantes que IMPRIMEN: sin ellas no se puede pintar el panel en una prueba (y su
    // ausencia era la razón de que nadie lo hubiera probado).
    if (!\function_exists('esc_html_e')) { function esc_html_e($s, $d = 'default') { echo $s; } }
    if (!\function_exists('esc_attr_e')) { function esc_attr_e($s, $d = 'default') { echo $s; } }
    if (!\function_exists('sanitize_text_field')) { function sanitize_text_field($s) { return \is_string($s) ? \trim($s) : ''; } }
    if (!\function_exists('sanitize_textarea_field')) { function sanitize_textarea_field($s) { return \is_string($s) ? \trim($s) : ''; } }
    if (!\function_exists('absint')) { function absint($v) { return \abs((int)$v); } }
    if (!\function_exists('wp_unslash')) { function wp_unslash($s) { return \is_string($s) ? \stripslashes($s) : $s; } }
    if (!\function_exists('wp_kses_post')) { function wp_kses_post($s) { return $s; } }
    if (!\function_exists('home_url')) { function home_url($p = '') { return "https://example.com$p"; } }
    if (!\function_exists('get_bloginfo')) { function get_bloginfo($show = 'name') { return 'Sitio de Prueba'; } }
    if (!\function_exists('admin_url')) { function admin_url($p = '') { return "/wp-admin/$p"; } }
    if (!\function_exists('wp_next_scheduled')) { function wp_next_scheduled($h) { return false; } }
    if (!\function_exists('wp_schedule_event')) { function wp_schedule_event($ts, $r, $h, $a = []) { return true; } }

    if (!\function_exists('do_action')) {
        function do_action($hook, ...$args) {
            \Convoca\Core\Utils::$actions_fired[] = ['hook' => $hook, 'args' => $args];
        }
    }

    // Los enganches se APUNTAN (con un no-op no se podía afirmar qué queda enganchado; el arranque del
    // plugin entero era incomprobable).
    if (!\function_exists('add_action')) {
        function add_action($h, $c, $p = 10, $a = 1) {
            $GLOBALS['_wp_stores']['acciones'][$h][] = $c;
            return true;
        }
    }
    // Los shortcodes se APUNTAN: con un no-op, ninguna prueba podía afirmar que un shortcode existe
    // (y un shortcode registrado dos veces o no registrado pasaba igual).
    if (!\function_exists('add_shortcode')) {
        function add_shortcode($t, $c) {
            $GLOBALS['_wp_stores']['shortcodes'][$t] = $c;
            return true;
        }
    }
    // Hooks con registro REAL. Con un `apply_filters` que devolvía el valor tal cual y un
    // `add_filter` que no hacía nada, cualquier contrato basado en filtros pasaba sin
    // comprobar nada: un check que no puede fallar no es un check.
    $GLOBALS['_wp_filters_prueba'] = array();
    if (!\function_exists('add_filter')) {
        function add_filter($h, $c, $p = 10, $a = 1) { $GLOBALS['_wp_filters_prueba'][$h][$p][] = $c; return true; }
    }
    if (!\function_exists('apply_filters')) {
        function apply_filters($h, $v, ...$a) {
            foreach ($GLOBALS['_wp_filters_prueba'][$h] ?? array() as $nivel) {
                \ksort($nivel);
                foreach ($nivel as $cb) { $v = $cb($v, ...$a); }
            }
            return $v;
        }
    }
    if (!\function_exists('remove_all_filters')) {
        function remove_all_filters($h) { unset($GLOBALS['_wp_filters_prueba'][$h]); }
        function remove_filter($h, $c, $p = 10) {
            if (!isset($GLOBALS['_wp_filters_prueba'][$h][$p])) { return false; }
            foreach ($GLOBALS['_wp_filters_prueba'][$h][$p] as $i => $cb) {
                if ($cb === $c) { unset($GLOBALS['_wp_filters_prueba'][$h][$p][$i]); return true; }
            }
            return false;
        }
    }
    if (!\function_exists('register_post_type')) { function register_post_type($s, $a) { return null; } }
    if (!\function_exists('register_post_meta')) { function register_post_meta($t, $k, $a) { return true; } }
    if (!\function_exists('register_taxonomy')) { function register_taxonomy($s, $t, $a) { return null; } }
    if (!\function_exists('register_rest_route')) { function register_rest_route($n, $r, $a) { return true; } }
    if (!\function_exists('register_activation_hook')) { function register_activation_hook($f, $c) { return true; } }
    if (!\function_exists('flush_rewrite_rules')) { function flush_rewrite_rules() {} }
    if (!\function_exists('wp_redirect')) { function wp_redirect($u) {} }
    if (!\function_exists('wp_die')) { function wp_die($m = '', $t = '', $a = []) {} }
    if (!\function_exists('wp_cache_delete')) { function wp_cache_delete($k, $g = '') { return true; } }

    if (!\function_exists('wp_get_post_terms')) {
        function wp_get_post_terms($id, $tax) {
            if ($tax === 'convoca_shifts_actividad') return [ (object)['name' => 'Actividad Test', 'term_id' => 1] ];
            return [];
        }
    }

    if (!\function_exists('post_type_exists')) {
        function post_type_exists($t) { return \in_array($t, ['registro_hora', 'miembro', 'post', 'page', 'centro_turno', 'proyecto'], true); }
    }

    if (!\function_exists('get_posts')) {
        function get_posts($args) {
            // La prueba puede fijar la respuesta: sin esto no hay forma de simular una ficha de socio.
            if (array_key_exists('_wp_posts_prueba', $GLOBALS)) {
                $g = $GLOBALS['_wp_posts_prueba'];
                $k = $args['meta_key'] ?? '';
                if (is_array($g) && '' !== $k && array_key_exists($k, $g)) return $g[$k];
                return is_array($g) ? $g : [];
            }
            if (isset($args['meta_value']) && $args['meta_value'] === 'exists@example.com') return [ (object)['ID' => 42] ];
            return [];
        }
    }

    if (!\function_exists('register_shutdown_function')) { function register_shutdown_function($c) {} }
    if (!\function_exists('deactivate_plugins')) { function deactivate_plugins($p, $s = false) {} }
    if (!\function_exists('plugin_basename')) { function plugin_basename($f) { return \basename($f); } }
    if (!\function_exists('plugin_dir_path')) { function plugin_dir_path($f) { return \dirname($f) . '/'; } }
    if (!\function_exists('plugin_dir_url')) { function plugin_dir_url($f) { return 'https://example.com/wp-content/plugins/' . \basename(\dirname($f)) . '/'; } }
    if (!\function_exists('get_current_screen')) { function get_current_screen() { return null; } }
    if (!\function_exists('wp_enqueue_style')) { function wp_enqueue_style($h, $s = '', $d = [], $v = '', $m = 'all') {} }
    if (!\function_exists('wp_register_style')) { function wp_register_style($h, $s, $d = [], $v = '', $m = 'all') { return true; } }
    if (!\function_exists('wp_set_script_translations')) { function wp_set_script_translations($h, $d, $p) {} }
    if (!\function_exists('load_plugin_textdomain')) { function load_plugin_textdomain($d, $dep, $p) {} }
    if (!\function_exists('remove_action')) { function remove_action($h, $c, $p = 10) { return true; } }
    if (!\function_exists('get_user_by')) { function get_user_by($field, $value) { return false; } }
    if (!\function_exists('wp_delete_attachment')) { function wp_delete_attachment($id, $force = false) { $GLOBALS['_wp_stores']['deleted_attachments'][] = (int) $id; return true; } }
    if (!\class_exists('WP_User')) {
        class WP_User {
            public $ID = 0;
            public $roles = array();
            public function __construct($id = 0) {
                $this->ID = (int) $id;
                $this->roles = (array) ($GLOBALS['_wp_stores']['user_roles'][$this->ID] ?? array());
            }
            public function remove_role($rol) {
                $this->roles = \array_values(\array_diff($this->roles, array((string) $rol)));
                $GLOBALS['_wp_stores']['user_roles'][$this->ID] = $this->roles;
            }
            public function add_role($rol) {
                if (!\in_array((string) $rol, $this->roles, true)) { $this->roles[] = (string) $rol; }
                $GLOBALS['_wp_stores']['user_roles'][$this->ID] = $this->roles;
            }
            public function set_role($rol) {
                $this->roles = array((string) $rol);
                $GLOBALS['_wp_stores']['user_roles'][$this->ID] = $this->roles;
            }
        }
    }
    if (!\function_exists('delete_post_meta_by_key')) { function delete_post_meta_by_key($key) { return true; } }
    if (!\function_exists('get_users')) { function get_users($args = []) { return []; } }
    if (!\function_exists('wp_list_pluck')) { function wp_list_pluck($list, $field) { $r = []; foreach ($list as $item) { if (\is_object($item) && isset($item->$field)) $r[] = $item->$field; } return $r; } }

    // ─── WP_Error class ───────────────────────────────────

    if (!\class_exists('WP_Error')) {
        class WP_Error {
            private $errors = []; private $error_data = [];
            public function __construct($code = '', $message = '', $data = '') {
                if ($code) { $this->errors[$code] = [$message]; $this->error_data[$code] = $data; }
            }
            public function get_error_code() { return \key($this->errors); }
            public function get_error_message($code = '') {
                if (!$code) $code = $this->get_error_code();
                return $this->errors[$code][0] ?? '';
            }
            /** Todos los mensajes, como en WordPress. */
            public function get_error_messages($code = '') {
                if ($code) return $this->errors[$code] ?? [];
                $todos = [];
                foreach ($this->errors as $mensajes) { $todos = array_merge($todos, $mensajes); }
                return $todos;
            }
        }
    }

    // ─── WP_REST_Response class ──────────────────────────

    if (!\class_exists('WP_REST_Response')) {
        class WP_REST_Response {
            private $data; private $status;
            public function __construct($data = null, $status = 200) { $this->data = $data; $this->status = $status; }
            public function get_data() { return $this->data; }
            public function get_status() { return $this->status; }
        }
    }

    if (!\class_exists('WP_REST_Request')) {
        class WP_REST_Request {
            private $params = [];
            private $json = [];
            private $headers = [];

            public function __construct($m = 'GET', $r = '') {
                unset($m, $r);
            }

            public function get_param($k) { return $this->params[$k] ?? null; }
            public function set_param($k, $v) { $this->params[$k] = $v; }

            /** Parámetros de la petición, como WordPress (los de la query y el cuerpo). */
            public function get_params() { return $this->params; }

            /**
             * Cuerpo JSON ya decodificado. La prueba lo fija con `set_json_params()`.
             *
             * @param array $datos Datos.
             * @return void
             */
            public function set_json_params($datos) { $this->json = (array) $datos; }
            public function get_json_params() { return $this->json; }

            /**
             * Cabecera de la petición (null si no viene, como WordPress).
             *
             * @param string $nombre Nombre de la cabecera.
             * @return string|null
             */
            public function set_header($nombre, $valor) { $this->headers[strtolower((string) $nombre)] = $valor; }
            public function get_header($nombre) { return $this->headers[strtolower((string) $nombre)] ?? null; }
        }
    }

    // ─── $wpdb global ────────────────────────────────────

    if (!isset($GLOBALS['wpdb'])) {
        $GLOBALS['wpdb'] = new class {
            public $prefix = 'wp_';
            public $posts = 'wp_posts';
            public $postmeta = 'wp_postmeta';
            public $options = 'wp_options';
            public $usermeta = 'wp_usermeta';
            public $insert_id = 42;
            public $rows_affected = 2; // un UPDATE: es la rama que el respaldo distingue

            public function get_var($q = null, $x = 0, $y = 0) {
                $qs = (string)$q;
                // Contador del limitador de intentos del núcleo: la prueba fija el valor crudo
                // (bits altos = caducidad, bajos = intentos) para poder medir el camino «bloqueado».
                if (isset($GLOBALS['_cm_contador']) && false !== strpos($qs, 'SELECT option_value FROM')) {
                    return (string) $GLOBALS['_cm_contador'];
                }
                if (\strpos($qs, 'SHOW TABLES') !== false) return 'wp_convoca_member_sequence';
                if (\strpos($qs, 'SELECT MAX(member_number)') !== false) return '0';
                if (\strpos($qs, 'SELECT CAST(option_value AS UNSIGNED)') !== false) return '42';
                if (\strpos($qs, 'SELECT meta_value') !== false) return '0';
                if (\strpos($qs, 'SELECT ID FROM') !== false) return '1';
                return '10';
            }

            public function get_results($q = null, $o = 'OBJECT') { return []; }

            public function query($q) {
                $qs = (string)$q;
                // Emular el UPDATE atómico de postmeta que hace Hours_Manager::process_approval,
                // aplicando el cambio al almacén en memoria para que get_post_meta lo refleje.
                if (preg_match('/UPDATE\s+.*?postmeta\s+SET\s+meta_value\s*=\s*([^\s]+).*?post_id\s*=\s*(\d+).*?meta_key\s*=\s*\'([^\']+)\'/is', $qs, $m)) {
                    $GLOBALS['_wp_stores']['post_meta'][(int)$m[2]][$m[3]] = $m[1];
                    return 1;
                }
                return 1;
            }

            public function insert($t, $d, $f = []) { $this->insert_id = 42; return 1; }

            public function prepare($q, ...$args) {
                if (empty($args)) return $q;
                $sql = $q;
                foreach ($args as $arg) {
                    $p = \strpos($sql, '%');
                    if ($p !== false) $sql = \substr_replace($sql, (string)$arg, $p, 2);
                }
                return $sql;
            }

            public function get_charset_collate() { return 'DEFAULT CHARSET=utf8mb4'; }
        };
    }

    // Load Composer autoload
    $autoload = \dirname(__DIR__) . '/vendor/autoload.php';
    if (\file_exists($autoload)) {
        require_once $autoload;
    }

	// La clase REAL del nucleo, cuando esta disponible: en CI el flujo de trabajo trae
	// el repositorio del nucleo al lado (CONVOCA_CORE_PATH permite indicar otra ruta).
	// No se simula a mano: un doble de Email_Layout que reproduzca su HTML deja la
	// suite corriendo en falso, que es justo lo que se retiro el 08/10.
	$convoca_core = getenv( 'CONVOCA_CORE_PATH' ) ?: dirname( __DIR__, 2 ) . '/convoca-core';
	foreach ( array( 'Email_Layout.php', 'Mailer.php' ) as $convoca_core_fichero ) {
		$convoca_core_ruta = $convoca_core . '/includes/' . $convoca_core_fichero;
		if ( file_exists( $convoca_core_ruta ) ) {
			require_once $convoca_core_ruta;
		}
	}

    // ─── Respuestas JSON de AJAX ─────────────────────────
    // En WordPress `wp_send_json_*()` termina la petición (`wp_die`). Aquí se apunta la respuesta y se
    // lanza una excepción para que el manejador NO siga ejecutando lo que venía detrás: con un no-op,
    // una guarda de permisos parecía no proteger nada.

    if (!\function_exists('wp_send_json_success')) {
        function wp_send_json_success($datos = null, $estado = null) {
            $GLOBALS['_cm_json'][] = array('tipo' => 'success', 'datos' => $datos, 'estado' => $estado);
            throw new \RuntimeException('wp_send_json_success');
        }
    }
    if (!\function_exists('wp_send_json_error')) {
        function wp_send_json_error($datos = null, $estado = null) {
            $GLOBALS['_cm_json'][] = array('tipo' => 'error', 'datos' => $datos, 'estado' => $estado);
            throw new \RuntimeException('wp_send_json_error');
        }
    }
    if (!\function_exists('check_ajax_referer')) {
        /** La prueba decide con `_cm_nonce_ok` (por defecto, válido). */
        function check_ajax_referer($accion = -1, $campo = '_ajax_nonce', $die = true) {
            unset($die);
            $GLOBALS['_cm_nonces_comprobados'][] = $accion;
            if (empty($GLOBALS['_cm_nonce_ok']) && array_key_exists('_cm_nonce_ok', $GLOBALS)) {
                throw new \RuntimeException('check_ajax_referer');
            }
            return true;
        }
    }
    if (!\function_exists('rest_url')) { function rest_url($ruta = '') { return 'https://example.test/wp-json/' . ltrim((string) $ruta, '/'); } }
    if (!\function_exists('do_blocks')) { function do_blocks($contenido) { return (string) $contenido; } }
    if (!\function_exists('is_email')) { function is_email($email) { return false !== filter_var((string) $email, FILTER_VALIDATE_EMAIL); } }
    if (!\function_exists('sanitize_email')) { function sanitize_email($email) { return (string) filter_var((string) $email, FILTER_SANITIZE_EMAIL); } }
    if (!\function_exists('wp_create_nonce')) { function wp_create_nonce($accion = -1) { return 'nonce-' . md5((string) $accion); } }

    // ─── Caché de objetos ────────────────────────────────
    // El limitador de intentos del núcleo consulta la caché antes de tocar la base: con un no-op no se
    // podía probar el camino «bloqueado» sin montar toda la tabla de opciones.
    if (!\function_exists('wp_cache_get')) {
        function wp_cache_get($key, $grupo = '') {
            return $GLOBALS['_cm_cache'][$grupo . '|' . $key] ?? false;
        }
    }
    if (!\function_exists('wp_cache_set')) {
        function wp_cache_set($key, $valor, $grupo = '', $ttl = 0) {
            $GLOBALS['_cm_cache'][$grupo . '|' . $key] = $valor;
            return true;
        }
    }
    if (!\function_exists('wp_salt')) {
        function wp_salt($scheme = 'auth') {
            return 'sal-de-pruebas-' . $scheme;
        }
    }
}
