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
 * Custom Post Type: miembro + taxonomy tipo_miembro + meta fields.
 *
 * Aligned with libro de socios v2 (full field set).
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CPT_Miembro {

	public const SLUG = 'miembro';



	/**
	 * Meta keys used by the plugin.
	 * Aligned with the libro de socios spreadsheet.
	 */
	public const META_KEYS = array(
		// ── Identity ──
		'email',
		'dni',
		'fecha_nacimiento',
		'menor_edad',           // boolean.

		// ── Contact ──
		'telefono',
		'whatsapp',             // si / no.
		'canal_contacto',       // whatsapp, email, telefono.
		'direccion',
		'municipio',

		// ── Membership ──
		'plan',                 // Plan slug (customizable via convoca_members_plans filter).
		'sub_plan',             // e.g. fam-bronze, juv-bronze
		'modalidad',            // Numerario, Familiar, Juvenil.
		'estado_miembro',       // activo, proximo_vencer, baja.
		'forma_pago',           // cuota, voluntariado.
		'importe_cuota',        // e.g. 100.
		'estado_cuota',         // activa, pendiente, vencida.
		'pago_id',              // Gateway pago post ID.
		'metodo_pago',          // tarjeta | bizum.
		'cuota',                // legacy alias.
		'fecha_renovacion',
		'fecha_baja',

		// ── Volunteer ──
		'es_voluntario',        // boolean.
		'tipo_voluntariado',    // string description.
		'intereses',
		'disponibilidad',
		'experiencia',
		'motivacion',

		// ── Minor ──
		'tutor_nombre',
		'tutor_dni',
		'tutor_autorizacion',   // boolean.

		// ── Legal ──
		'rgpd_version',
		'rgpd_timestamp',
		'comunicaciones_ok',    // boolean.

		// ── Admin / Tracking ──
		'observaciones',        // admin notes (textarea).
		'incidencias',          // admin notes (textarea).
		'ultimo_contacto',      // date of last contact.
		'responsable',          // responsible admin user.
		'msg_bienvenida',       // boolean — sent?
		'msg_renovacion',       // boolean — sent?
		'avisos_generales',     // free text.
		'access_code',          // legado: exportación e importación; no es credencial.
	);

	/** Status for payments (cuotas). */
	public const ESTADO_CUOTA = array(
		'activa'    => 'Activa',
		'pendiente' => 'Pendiente',
		'vencida'   => 'Vencida',
		'no_aplica' => 'No aplica',
	);

	/** Plan definitions (price in €, hours in h). */
	public const DEFAULT_PLANS = array(
		'bronze'     => array(
			'label'           => '🥉 Bronce',
			'price'           => 30,
			'hours'           => 15,
			'modalidad'       => 'Numerario',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Participa en las actividades incluidas en tu cuota, sin coste adicional.',
				'Prioridad en las inscripciones.',
			),
		),
		'silver'     => array(
			'label'           => '🥈 Plata',
			'price'           => 50,
			'hours'           => 25,
			'modalidad'       => 'Numerario',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'20% de descuento en las actividades de pago.',
				'Acceso a los espacios de la entidad.',
				'Reserva de espacios para eventos privados.',
			),
		),
		'gold'       => array(
			'label'           => '🥇 Oro',
			'price'           => 100,
			'hours'           => 50,
			'modalidad'       => 'Numerario',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Todas las ventajas de los planes anteriores.',
				'Prioridad en ofertas de trabajo internas.',
				'Canal de comunicacion exclusivo para socios.',
				'Descuentos en entidades colaboradoras.',
			),
		),
		'fam-bronze' => array(
			'label'           => 'Familiar Bronce',
			'price'           => 45,
			'hours'           => 22.5,
			'modalidad'       => 'Familiar',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Participa en las actividades incluidas en tu cuota, sin coste adicional.',
				'Prioridad en las inscripciones.',
				'Ventajas aplicables a toda la unidad familiar.',
			),
		),
		'fam-silver' => array(
			'label'           => 'Familiar Plata',
			'price'           => 75,
			'hours'           => 37.5,
			'modalidad'       => 'Familiar',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'20% de descuento en las actividades de pago.',
				'Acceso a los espacios de la entidad.',
				'Reserva de espacios para eventos privados.',
				'Ventajas aplicables a toda la unidad familiar.',
			),
		),
		'fam-gold'   => array(
			'label'           => 'Familiar Oro',
			'price'           => 150,
			'hours'           => 75,
			'modalidad'       => 'Familiar',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Todas las ventajas de los planes anteriores.',
				'Prioridad en ofertas de trabajo internas.',
				'Canal de comunicacion exclusivo para socios.',
				'Descuentos en entidades colaboradoras.',
				'Ventajas aplicables a toda la unidad familiar.',
			),
		),
		'juv-bronze' => array(
			'label'           => 'Juvenil Bronce',
			'price'           => 15,
			'hours'           => 7.5,
			'modalidad'       => 'Juvenil',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Participa en las actividades incluidas en tu cuota, sin coste adicional.',
				'Prioridad en las inscripciones.',
				'Espacio independiente para actuar y tomar decisiones.',
			),
		),
		'juv-silver' => array(
			'label'           => 'Juvenil Plata',
			'price'           => 25,
			'hours'           => 12.5,
			'modalidad'       => 'Juvenil',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'20% de descuento en las actividades de pago.',
				'Acceso a los espacios de la entidad.',
				'Reserva de espacios para eventos privados.',
				'Espacio independiente para actuar y tomar decisiones.',
			),
		),
		'juv-gold'   => array(
			'label'           => 'Juvenil Oro',
			'price'           => 50,
			'hours'           => 25,
			'modalidad'       => 'Juvenil',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Todas las ventajas de los planes anteriores.',
				'Prioridad en ofertas de trabajo internas.',
				'Canal de comunicacion exclusivo para socios.',
				'Descuentos en entidades colaboradoras.',
				'Espacio independiente para actuar y tomar decisiones.',
			),
		),
		'familiar'   => array(
			'label'           => 'Modalidad Familiar',
			'price'           => 0,
			'hours'           => 0,
			'modalidad'       => 'Virtual',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Descuentos en los diferentes formatos.',
				'Mismas ventajas que el plan correspondiente, adaptadas al grupo familiar.',
			),
		),
		'juvenil'    => array(
			'label'           => 'Modalidad Juvenil',
			'price'           => 0,
			'hours'           => 0,
			'modalidad'       => 'Virtual',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Espacio independiente para actuar y tomar decisiones.',
				'Descuentos del 50% en todos los formatos.',
			),
		),
		'voluntariado' => array(
			'label'           => 'Voluntariado',
			'price'           => 0,
			'hours'           => 20,
			'modalidad'       => 'Voluntariado',
			'payment_methods' => array( 'bizum', 'tarjeta', 'transferencia' ),
			'advantages'      => array(
				'Tu compromiso se acredita con horas de voluntariado.',
				'Las horas cumplidas valen para renovar el ciclo sin cuota.',
			),
		),
	);



	/**
	 * Register Post Type and Taxonomy.
	 */
	public static function register(): void {
		// Taxonomy: Tipo de miembro.
		register_taxonomy(
			'tipo_miembro',
			array( self::SLUG ),
			array(
				'labels'       => array(
					'name'          => 'Tipos de miembro',
					'singular_name' => 'Tipo de miembro',
				),
				'hierarchical' => true,
				'show_in_rest' => true,
				'public'       => false,
				// `show_ui` explicito: en una taxonomia hereda de `public`, asi que con
				// `public => false` se quedaba SIN pantalla de terminos. WordPress 7 rechaza
				// `edit-tags.php` de una taxonomia sin interfaz con un `wp_die` sin estado,
				// que sale como HTTP 500 (deberia ser un 403) con el administrador delante
				// y el mensaje «no tienes permisos». Medido en un sitio de desarrollo y en
				// uno de produccion.
				// Los tipos se usan en el listado, la ficha y la exportacion CSV, asi que
				// tienen que ser gestionables. Sin menu propio: la navegacion de miembros
				// es la suya.
				'show_ui'      => true,
				'show_in_menu' => false,
			)
		);

		// CPT: Miembro.
		register_post_type(
			self::SLUG,
			array(
				'labels'       => array(
					'name'               => __( 'Miembros', 'convoca-members' ),
					'singular_name'      => __( 'Miembro', 'convoca-members' ),
					'add_new'            => __( 'Añadir nuevo', 'convoca-members' ),
					'add_new_item'       => __( 'Añadir nuevo miembro', 'convoca-members' ),
					'edit_item'          => __( 'Editar miembro', 'convoca-members' ),
					'new_item'           => __( 'Nuevo miembro', 'convoca-members' ),
					'view_item'          => __( 'Ver miembro', 'convoca-members' ),
					'search_items'       => __( 'Buscar miembros', 'convoca-members' ),
					'not_found'          => __( 'No se han encontrado miembros', 'convoca-members' ),
					'not_found_in_trash' => __( 'No se han encontrado miembros en la papelera', 'convoca-members' ),
				),
				'public'       => false,
				// `show_ui` en falso (issue #15): este tipo tiene PANTALLA PROPIA (`conv-members` y el editor
				// `conv-member-editor`), y con `show_ui` en true WordPress creaba además `edit.php?post_type=miembro`,
				// que no está en el menú pero sigue viva y responde por URL. Dos pantallas para lo mismo, y la cruda
				// ofrecía «Papelera» sin que nada la vaciara (`miembro` no declara soporte de papelera y el sitio
				// tiene EMPTY_TRASH_DAYS). Es el patrón que ya usan `inscripcion`, `pago` y `convoca_documento`.
				'show_ui'      => false,
				'show_in_menu' => false,
				'supports'     => array( 'title', 'custom-fields' ),
				'rewrite'      => false,
				'has_archive'  => false,
				'show_in_rest' => false, // Datos personales: solo vía rutas REST propias autenticadas (Rest_API).
				// Tipo de capacidad PROPIO (issue #15): sin esto, WordPress traduce las capacidades de este tipo a
				// las primitivas de `post`, que el rol `editor` tiene por defecto, y un editor podía listar el
				// censo de socios y mandar fichas a la papelera. Las pantallas propias del plugin siempre
				// comprobaron `gestionar_miembros`; las del tipo de contenido, que existían porque `show_ui` estaba
				// en true, no comprobaban nada. Desde #15 esas pantallas ya no existen.
				'capability_type' => array( 'convoca_miembro', 'convoca_miembros' ),
				'map_meta_cap' => true,
			)
		);
	}

	/**
	 * Claves de plan guardadas en instalaciones antiguas que valen por una clave del catálogo.
	 *
	 * 96 fichas del censo tienen `plata`/`oro`: el editor no las reconocía y guardar vaciaba el plan
	 * (members#231). El alias hace que editor, listado y ficha hablen el mismo idioma desde el primer
	 * render; la migración 2.16.62 deja el censo con las claves nuevas.
	 *
	 * @var array<string, string>
	 */
	public const PLANES_LEGADOS = array(
		'plata' => 'silver',
		'oro'   => 'gold',
	);

	/**
	 * Traduce una clave legada de plan a la del catálogo (o la devuelve tal cual).
	 *
	 * @param string $key Clave guardada.
	 * @return string Clave del catálogo o la original.
	 */
	public static function normalizar_clave_plan( string $key ): string {
		$key = trim( $key );
		return self::PLANES_LEGADOS[ strtolower( $key ) ] ?? $key;
	}

	/**
	 * Etiqueta legible de un plan: la del catálogo (con alias legados) o la clave con mayúscula inicial.
	 * Listado, ficha y editor salen de aquí para no llamar al mismo plan de tres formas distintas.
	 *
	 * @param string $key Clave guardada.
	 * @return string
	 */
	public static function etiqueta_plan( string $key ): string {
		$key = trim( $key );
		if ( '' === $key ) {
			return '—';
		}
		$plan = self::get_plan( $key );
		if ( $plan && isset( $plan['label'] ) ) {
			return (string) $plan['label'];
		}
		return ucfirst( $key );
	}

	/**
	 * Get default plan definitions.
	 *
	 * @return array Default plan data.
	 * @return array<string, mixed>
	 */
	public static function get_default_plans(): array {
		return self::DEFAULT_PLANS;
	}



	/**
	 * Get all membership plans (merged with DB settings).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_plans(): array {
		$db_plans = get_option( 'convoca_members_plans', array() );

		// If DB is empty, use defaults (legacy mode).
		$plans = empty( $db_plans ) ? self::get_default_plans() : $db_plans;

		// El plan de voluntariado se usa en las fichas de voluntario (`_convoca_plan`), pero no
		// siempre está en la configuración guardada: sin él, sus horas no se evalúan nunca
		// (get_plan() devolvía null y el objetivo del ciclo quedaba sin comprobar).
		if ( ! isset( $plans['voluntariado'] ) ) {
			$plans['voluntariado'] = self::DEFAULT_PLANS['voluntariado'];
		}

		// Normalize: Ensure all plans have critical keys.
		foreach ( $plans as $key => &$plan ) {
			$default = isset( self::DEFAULT_PLANS[ $key ] ) ? self::DEFAULT_PLANS[ $key ] : array();

			if ( ! isset( $plan['payment_methods'] ) ) {
				$plan['payment_methods'] = isset( $default['payment_methods'] ) ? $default['payment_methods'] : array( 'bizum', 'tarjeta', 'transferencia' );
			}
			if ( ! isset( $plan['price'] ) ) {
				$plan['price'] = isset( $default['price'] ) ? $default['price'] : 0;
			}
			if ( ! isset( $plan['hours'] ) ) {
				$plan['hours'] = isset( $default['hours'] ) ? $default['hours'] : 0;
			}
		}

		return apply_filters( 'convoca_members_plans', $plans );
	}

	/**
	 * Precio que se cobra al renovar: la tarifa vigente del plan.
	 *
	 * El panel y el cron deben cobrar lo mismo. Se usa el precio actual del plan y, solo si el
	 * plan ya no existe o no tiene precio, el importe guardado en la ficha. Un sitio puede fijar
	 * una diferencia expresa con el filtro `convoca_members_precio_renovacion` (#137).
	 *
	 * @param int $post_id Ficha.
	 * @return float
	 */
	public static function precio_renovacion( int $post_id ): float {
		$plan   = self::get_plan( (string) get_post_meta( $post_id, '_convoca_plan', true ) );
		$precio = (float) ( $plan['price'] ?? 0 );
		if ( $precio <= 0 ) {
			$precio = (float) get_post_meta( $post_id, '_convoca_importe_cuota', true );
		}

		/**
		 * Permite conservar una tarifa o aplicar una diferencia expresa.
		 *
		 * @param float      $precio  Precio vigente.
		 * @param int        $post_id Ficha.
		 * @param array|null $plan    Plan.
		 */
		return (float) apply_filters( 'convoca_members_precio_renovacion', $precio, $post_id, $plan );
	}

	/**
	 * Pago pendiente de un miembro, si lo hay.
	 *
	 * Es la puerta única: el metabox y la renovación del área del socio reutilizan el mismo enlace
	 * en vez de apilar pagos (members#128, members#194).
	 *
	 * @param int $member_id Ficha.
	 * @return int Pago pendiente, o 0 si no hay.
	 */
	public static function pago_pendiente( int $member_id ): int {
		global $wpdb;

		if ( $member_id <= 0 ) {
			return 0;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tablas del núcleo, valores preparados.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT pm.post_id FROM {$wpdb->postmeta} pm
				 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE p.post_type = 'pago'
				   AND p.post_status = 'publish'
				   AND pm.meta_key = '_convoca_origin_id' AND pm.meta_value = %d
				   AND pm.post_id IN (
					   SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_convoca_status' AND meta_value = 'pending'
				   )
				 ORDER BY p.ID DESC LIMIT 1",
				$member_id
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Get plan data by key.
	 *
	 * Acepta también la ETIQUETA del plan y la clave con otra caja: los socios se han guardado en
	 * algún sitio con la etiqueta en vez de la clave (así están los sembrados de la demo: «Bronce»
	 * donde debería ir «bronze»), y entonces el carnet, el acuerdo y el certificado caían al texto
	 * genérico —«SOCIO/A»— y **no distinguían la modalidad**. Buscar por etiqueta solo se intenta si
	 * la clave exacta no existe, así que no cambia nada de lo que ya funcionaba.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_plan( string $key ): ?array {
		$plans = self::get_plans();

		$key = self::normalizar_clave_plan( $key );
		if ( isset( $plans[ $key ] ) ) {
			return $plans[ $key ];
		}

		$buscada = self::normalizar_plan( $key );
		if ( '' === $buscada ) {
			return null;
		}

		foreach ( $plans as $clave => $plan ) {
			$etiqueta = self::normalizar_plan( (string) ( $plan['label'] ?? '' ) );
			$porclave = self::normalizar_plan( (string) $clave );

			if ( $buscada === $etiqueta || $buscada === $porclave ) {
				return $plan;
			}
		}

		return null;
	}

	/**
	 * Normaliza una clave o una etiqueta de plan para compararlas. Las etiquetas llevan adorno — la
	 * de la demo es literalmente «🥉 Bronce» — así que se quita todo lo que no sea letra, número o
	 * espacio antes de comparar: sin eso, la etiqueta nunca casaba con lo guardado en el socio
	 * («Bronce») y el carnet seguía sin distinguir la modalidad.
	 */
	private static function normalizar_plan( string $texto ): string {
		$texto = (string) preg_replace( '/[^\p{L}\p{N}\s]/u', '', $texto );
		$texto = function_exists( 'remove_accents' ) ? \remove_accents( $texto ) : $texto;
		return strtolower( trim( (string) preg_replace( '/\s+/', ' ', $texto ) ) );
	}

	/**
	 * Build a WhatsApp wa.me link for a member.
	 *
	 * @param int    $post_id  Member post ID.
	 * @param string $message  Optional custom message (URL-encoded automatically).
	 * @return string|null     Full wa.me URL or null if no phone.
	 */
	public static function whatsapp_link( int $post_id, string $message = '' ): ?string {
		$phone  = get_post_meta( $post_id, '_convoca_telefono', true );
		$has_wa = get_post_meta( $post_id, '_convoca_whatsapp', true );

		if ( ! $phone || $has_wa === 'no' ) {
			return null;
		}

		// Normalize phone: remove spaces, dashes, parentheses; add 34 prefix if needed.
		$clean = preg_replace( '/[\s\-\(\)]+/', '', $phone );
		if ( ! str_starts_with( $clean, '+' ) && ! str_starts_with( $clean, '34' ) ) {
			$clean = '34' . $clean;
		}
		$clean = ltrim( $clean, '+' );

		$url = 'https://wa.me/' . $clean;
		if ( $message ) {
			$nombre = get_post_meta( $post_id, '_convoca_nombre', true ) ?: get_the_title( $post_id );
			$msg    = str_replace( '{nombre}', $nombre, $message );
			$url   .= '?text=' . rawurlencode( $msg );
		}

		return $url;
	}

	/**
	 * Get next sequential member number.
	 *
	 * @param int $post_id The ID of the member being approved/created.
	 */
	public static function get_next_member_number( int $post_id = 0 ): int {
		try {
			return self::get_next_member_number_internal( $post_id );
		} catch ( \Throwable $e ) {
			\Convoca\Core\Logger::error( 'Error al generar número de socio (secuencia): ' . $e->getMessage(), 'Members' );

			// Fallback: atomic increment using MySQL's LAST_INSERT_ID.
			global $wpdb;
			$option_name = 'convoca_last_member_number_fallback';
			$wpdb->query( 'START TRANSACTION' );

			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fallback atomic sequence using wp_options table. $option_name is a hardcoded constant, not user input.
			try {
				// Una sola sentencia, atómica (members#209). Antes se leía con cerrojo, se actualizaba y,
				// si la fila no existía, INSERT: sin fila previa, dos aprobaciones simultáneas leían
				// ambas «no hay», las dos intentaban insertar y una chocaba con la clave única sin que
				// nadie lo viera — dos fichas con el mismo número.
				// La rama se distingue por lo que devuelve la sentencia:
				// `ON DUPLICATE KEY UPDATE` da 1 si insertó y 2 si actualizó (MySQL, sin
				// `CLIENT_FOUND_ROWS`). Si insertó, el número es 1 y no hay nada que preguntar. Si
				// actualizó, `LAST_INSERT_ID(expr)` deja el valor nuevo en la sesión y se lee de ahí.
				//
				// Probado en la demo: poner `LAST_INSERT_ID(1)` en el `VALUES` NO sirve — cuando la fila
				// se crea, MySQL restaura el último identificador de la sesión y la lectura devuelve el de
				// un INSERT anterior de la misma conexión (salía 65000).
				$wpdb->query(
					"INSERT INTO {$wpdb->options} (option_name, option_value, autoload)
                     VALUES ('{$option_name}', '1', 'no')
                     ON DUPLICATE KEY UPDATE option_value = LAST_INSERT_ID(CAST(option_value AS UNSIGNED) + 1)"
				);
				$next = 2 === (int) $wpdb->rows_affected
					? (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' )
					: 1;
				if ( $next <= 0 ) {
					$next = 1;
				}
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter
				$wpdb->query( 'COMMIT' );
				return $next;
			} catch ( \Throwable $e2 ) {
				$wpdb->query( 'ROLLBACK' );
				throw new \Exception( 'No se pudo obtener número de socio: ' . esc_html( $e2->getMessage() ) );
			}
		}
	}

	/**
	 * Internal logic for next member number.
	 * Uses a dedicated table to ensure atomic AUTO_INCREMENT without locking wp_options.
	 */
	private static function get_next_member_number_internal( int $post_id = 0 ): int {
		global $wpdb;
		$table = $wpdb->prefix . 'convoca_member_sequence';

		// Verify table exists before using it (handles incomplete upgrades).
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) !== $table ) {
			// Try to create the table safely.
			$charset = $wpdb->get_charset_collate();
			$wpdb->query(
				"CREATE TABLE IF NOT EXISTS $table (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                member_id BIGINT(20) UNSIGNED NOT NULL,
                PRIMARY KEY (id),
                INDEX member_id (member_id)
            ) $charset"
			);
			// If still doesn't exist, fallback will handle it.
			if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) !== $table ) {
				throw new \Exception( 'Sequence table not available.' );
			}
		}

		// Atomic insert to get the next sequential ID.
		$wpdb->insert( $table, array( 'member_id' => $post_id ), array( '%d' ) );
		$next_number = (int) $wpdb->insert_id;

		if ( ! $next_number ) {
			throw new \Exception( 'No se pudo obtener el ID de secuencia.' );
		}

		// Update legacy option for compatibility - use SELECT MAX to ensure consistency under concurrency.
		$max_from_db = (int) $wpdb->get_var( "SELECT MAX(id) FROM $table" );
		if ( $max_from_db > 0 ) {
			update_option( 'convoca_last_member_number', $max_from_db, false );
		}

		return $next_number;
	}

	/**
	 * Approve member: Assign number, set dates, activate.
	 */
	/**
	 * Borra la fila de la secuencia al eliminar definitivamente una ficha de socio.
	 *
	 * La tabla `convoca_member_sequence` solo crecía: nadie borraba la fila al eliminar el socio, así que
	 * acabó con 124 de 124 filas huérfanas en la demo y con todas las de un sitio de pruebas (issue #16). Borrar la fila no
	 * cambia la numeración: el número de socio sale del AUTO_INCREMENT de esa tabla, que no reutiliza
	 * valores aunque se borren filas.
	 *
	 * No se toca al enviar a la papelera: un socio en la papelera se puede restaurar y tiene que conservar
	 * su número.
	 *
	 * @param int $post_id Ficha que se va a borrar.
	 */
	public static function borrar_fila_secuencia( int $post_id ): void {
		if ( self::SLUG !== get_post_type( $post_id ) ) {
			return;
		}

		global $wpdb;
		$tabla = $wpdb->prefix . 'convoca_member_sequence';

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabla ) ) !== $tabla ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $tabla, array( 'member_id' => $post_id ), array( '%d' ) );
	}

	/**
	 * Borra las filas de la secuencia que ya no corresponden a ninguna ficha.
	 *
	 * Limpieza de lo que se acumuló antes de que existiera el borrado. Se puede ejecutar sin miedo: la
	 * numeración no depende de las filas viejas.
	 *
	 * @return int Filas borradas.
	 */
	public static function limpiar_secuencia_huerfana(): int {
		global $wpdb;
		$tabla = $wpdb->prefix . 'convoca_member_sequence';

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabla ) ) !== $tabla ) {
			return 0;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$borradas = $wpdb->query(
			"DELETE s FROM $tabla s
			 LEFT JOIN {$wpdb->posts} p ON p.ID = s.member_id
			 WHERE p.ID IS NULL"
		);
		// phpcs:enable

		return (int) $borradas;
	}

	public static function approve_member( int $post_id ): bool {
		global $wpdb;

		$status = get_post_meta( $post_id, '_convoca_estado_miembro', true );
		$num    = get_post_meta( $post_id, '_convoca_numero_socio', true );

		// Si ya está activo, numerado y es socio, no hay nada que hacer.
		if ( $status === 'activo' && ! empty( $num ) && \Convoca\Members\Roles_Miembro::es_socio( $post_id ) ) {
			return false;
		}

		// Una baja no se reactiva con un clic: exige el flujo de re-alta o pago.
		if ( 'baja' === $status ) {
			return false;
		}

		$wpdb->query( 'START TRANSACTION' );

		try {
			// Assign number if missing.
			if ( empty( $num ) ) {
				$num = self::get_next_member_number_internal( $post_id );
				update_post_meta( $post_id, '_convoca_numero_socio', $num );
			}
			update_post_meta( $post_id, '_convoca_estado_cuota', 'activa' );

			// Set dates. Keep an existing fecha_alta (historical reactivation
			// preserves seniority); only first activation sets it to today.
			$now                  = current_time( 'Y-m-d' );
			$fecha_alta_existente = get_post_meta( $post_id, '_convoca_fecha_alta', true );
			if ( empty( $fecha_alta_existente ) ) {
				update_post_meta( $post_id, '_convoca_fecha_alta', $now );
			}

			// Renewal date: only when none exists. Payment_Listener computes the
			// late-renewal date from the previous vencimiento and must not have
			// it overwritten here.
			$renewal_existente = get_post_meta( $post_id, '_convoca_fecha_renovacion', true );
			if ( empty( $renewal_existente ) ) {
				update_post_meta( $post_id, '_convoca_fecha_renovacion', \Convoca\Core\Utils::format_date( '+1 year', 'Y-m-d' ) );
			}
			// Reactivation clears any baja date.
			delete_post_meta( $post_id, '_convoca_fecha_baja' );

			// Activate via state machine, SIN avisar todavía: el aviso (bienvenida incluida) sale
			// después del COMMIT. Antes el correo salía dentro de la transacción y un fallo
			// posterior lo dejaba enviado con la base de datos revertida (members#196).
			$cambio = Estados::change( $post_id, 'activo', "Aprobado manualmente. Socio #$num", false );
			if ( is_wp_error( $cambio ) ) {
				throw new \RuntimeException( $cambio->get_error_message() );
			}
			\Convoca\Members\Roles_Miembro::registrar_socio_manual( $post_id );

			$wpdb->query( 'COMMIT' );

			// Clear cache to ensure subsequent get_option calls see the new value.
			wp_cache_delete( 'convoca_last_member_number', 'options' );

			// Ya está confirmado: ahora sí, el aviso y los hooks de terceros.
			\Convoca\Core\Utils::do_action( 'convoca_members_estado_changed', 'convoca_estado_changed', $post_id, 'activo', $status );

			return true;
		} catch ( \Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			// La caché de objetos puede conservar metas que la base ya revirtió.
			clean_post_cache( $post_id );
			\Convoca\Core\Logger::error( "Error al aprobar miembro #$post_id: " . $e->getMessage(), 'Members' );
			return false;
		}
	}
	/**
	 * Centralized member status validation logic.
	 * Checks if a member should be suspended (grace period) or marked as baja
	 * based on the renewal date.
	 *
	 * Policies (configurable via convoca_members_settings):
	 *  - grace_suspend_days (default 1): days after renewal before the member
	 *    loses benefits and can only renew (state 'suspendido').
	 *  - grace_baja_days (default 30): days after renewal before automatic 'baja'.
	 * Volunteers (forma_pago=voluntariado): their cycle is evaluated by annual
	 * hours (see check_volunteer_cycle); they are not suspended by fee dates.
	 *
	 * @param int $post_id Member ID.
	 */
	public static function check_member_status( int $post_id ): void {
		$status       = get_post_meta( $post_id, '_convoca_estado_miembro', true );
		$renewal_date = get_post_meta( $post_id, '_convoca_fecha_renovacion', true );
		$today        = current_time( 'Y-m-d' );

		if ( $status === 'baja' || empty( $renewal_date ) ) {
			return;
		}

		// Modelo 2026-09: la cuota del primer año es obligatoria, así que la vía de
		// horas NO exime de pagar el primer ciclo; a partir del segundo, cualquier
		// socio puede renovar acreditando las horas del plan o pagando la cuota.
		// Si cumple horas, renueva aquí y no entra en el ciclo de pago.
		if ( self::puede_renovar_por_horas( $post_id, $status, $renewal_date )
			&& self::check_volunteer_cycle( $post_id, $status, $renewal_date ) ) {
			return;
		}

		$settings  = get_option( 'convoca_members_settings', array() );
		$baja_days = (int) ( $settings['grace_baja_days'] ?? 30 );
		$baja_days = max( 1, min( 90, $baja_days ) );

		// Política de gracia con reintentos (decisión 2026-09): un socio con
		// pago_recurrente que aún tiene intentos de cargo automático pendientes
		// CONSERVA beneficios mientras el sistema reintenta el cobro; solo
		// cuando se agotan los intentos entra en el ciclo de gracia estándar.
		$is_recurrent     = '1' === (string) get_post_meta( $post_id, '_convoca_pago_recurrente', true );
		$renew_attempts   = (int) get_post_meta( $post_id, '_convoca_autorenew_attempts', true );
		$max_attempts     = max( 1, (int) ( $settings['auto_renew_max_attempts'] ?? 3 ) );
		$has_renew_credit = $is_recurrent && $renew_attempts > 0 && $renew_attempts < $max_attempts;

		// 1. Final Baja logic (renewal + grace_baja_days) — check FIRST (most severe).
		$baja_date = \Convoca\Core\Utils::format_date( $renewal_date . " +{$baja_days} days", 'Y-m-d' );
		if ( $today > $baja_date && ! $has_renew_credit ) {
			// Log out all sessions BEFORE the state change so the member
			// cannot keep using the panel afterwards.
			Member_Auth::logout_member_sessions( $post_id );
			Estados::change( $post_id, 'baja', "Baja automática por falta de pago ({$baja_days} días tras vencimiento)." );
			update_post_meta( $post_id, '_convoca_estado_cuota', 'vencida' );
			update_post_meta( $post_id, '_convoca_fecha_baja', $today );
			\Convoca\Core\Utils::do_action( 'convoca_members_miembro_dado_de_baja', 'convoca_miembro_dado_de_baja', $post_id );
			return;
		}

		// 2. Grace suspension (renewal + grace_suspend_days): loses benefits,
		//    keeps access ONLY to renew. Un socio con reintentos de cobro activos
		//    NO se suspende todavía (se espera al agotamiento de reintentos).
		$suspend_days    = (int) ( $settings['grace_suspend_days'] ?? 1 );
		$suspend_days    = max( 0, min( 30, $suspend_days ) );
		$suspension_date = \Convoca\Core\Utils::format_date( $renewal_date . " +{$suspend_days} days", 'Y-m-d' );
		// '>=' so a member with default grace_suspend_days=1 loses benefits on
		// the day AFTER the renewal (renewal yesterday → suspend today), not on
		// day +2. With 0 they lose benefits on the renewal day itself.
		if ( $today >= $suspension_date && $status !== 'suspendido' && ! $has_renew_credit ) {
			Estados::change( $post_id, 'suspendido', "Periodo de gracia: vencido el {$renewal_date}. Solo puede renovar." );
			update_post_meta( $post_id, '_convoca_estado_cuota', 'vencida' );
			return;
		}
	}

	/**
	 * ¿Puede este miembro renovar por horas en el ciclo que le vence?
	 *
	 * Reglas (modelo 2026-09):
	 *  - Debe estar 'activo' y tener el ciclo vencido.
	 *  - El PRIMER ciclo no admite horas: la cuota del primer año se abona sí o sí.
	 *    Se considera primer ciclo el que termina dentro de los 12 meses siguientes
	 *    al alta (el que se cierra con el primer vencimiento).
	 *  - Debe ser un plan con objetivo de horas (> 0) y tener el voluntariado
	 *    disponible para el socio.
	 *
	 * @param int    $post_id      Member ID.
	 * @param string $status       Current member state.
	 * @param string $renewal_date Renewal date being evaluated (Y-m-d).
	 * @return bool
	 */
	private static function puede_renovar_por_horas( int $post_id, string $status, string $renewal_date ): bool {
		$today = current_time( 'Y-m-d' );

		if ( $status !== 'activo' || $today <= $renewal_date ) {
			return false;
		}

		// Primer ciclo: se paga. La vía de horas solo existe a partir del segundo
		// vencimiento. Se compara con el alta + 1 año y un margen de 30 días, para
		// no depender del redondeo de fechas: quien aún está en su primer año no
		// puede saltarse la cuota.
		$fecha_alta = get_post_meta( $post_id, '_convoca_fecha_alta', true );
		if ( $fecha_alta ) {
			$fin_primer_ciclo = \Convoca\Core\Utils::format_date( $fecha_alta . ' +1 year +30 days', 'Y-m-d' );
			if ( $renewal_date <= $fin_primer_ciclo ) {
				return false;
			}
		}

		$plan_data = self::get_plan( get_post_meta( $post_id, '_convoca_plan', true ) );
		if ( ! $plan_data ) {
			return false;
		}

		return (float) ( $plan_data['hours'] ?? 0 ) > 0;
	}

	/**
	 * Volunteer annual cycle evaluation.
	 *
	 * Renovación por horas (vía alternativa al pago, a partir del segundo ciclo).
	 * Un socio 'activo' con el ciclo vencido:
	 *  - Con horas aprobadas >= objetivo del plan desde el inicio del periodo →
	 *    renueva (fecha_renovacion + 1 año, sigue 'activo') y devuelve true.
	 *  - Sin horas suficientes → devuelve false y NO se le degrada: se le exige la
	 *    cuota y el ciclo de pago (gracia, suspensión, baja) decide.
	 *
	 * @param int    $post_id      Member ID.
	 * @param string $status       Current member state.
	 * @param string $renewal_date Current renewal date (Y-m-d).
	 */
	/**
	 * El ciclo de voluntariado del socio: qué se le pide, cuánto lleva y si ya cumple (members#45).
	 *
	 * Una sola fuente, para el cron (que renueva al vencer) y para el panel (que se lo cuenta al socio). Hasta
	 * ahora la regla vivía **dentro** de `check_volunteer_cycle()`, así que el panel no podía decirle nada sin
	 * repetirla — y repetir una regla es como se acaban teniendo dos versiones de la verdad.
	 *
	 * @param int $post_id Ficha del socio.
	 * @return array{objetivo:float,horas:float,inicio:string,faltan:float,cumple:bool,sin_plan:bool}
	 */
	public static function ciclo_voluntariado( int $post_id ): array {
		$plan_data = self::get_plan( (string) get_post_meta( $post_id, '_convoca_plan', true ) );
		$objetivo  = (float) ( $plan_data['hours'] ?? 0 );

		$renovacion = (string) get_post_meta( $post_id, '_convoca_fecha_renovacion', true );

		// El ciclo empieza en el inicio de periodo explícito; si no lo hay, un año antes de la renovación;
		// y nunca antes del alta.
		$inicio = (string) get_post_meta( $post_id, '_convoca_fecha_inicio_periodo', true );
		if ( '' === $inicio && '' !== $renovacion ) {
			$inicio = \Convoca\Core\Utils::format_date( $renovacion . ' -1 year', 'Y-m-d' );
		}
		$fecha_alta = (string) get_post_meta( $post_id, '_convoca_fecha_alta', true );
		if ( '' !== $fecha_alta && $fecha_alta > $inicio ) {
			$inicio = $fecha_alta;
		}

		$horas = ( $objetivo > 0 ) ? (float) Voluntariado_Manager::get_horas_aprobadas_desde( $post_id, $inicio ) : 0.0;

		return array(
			'objetivo' => $objetivo,
			'horas'    => $horas,
			'inicio'   => $inicio,
			'faltan'   => max( 0.0, $objetivo - $horas ),
			'cumple'   => ( $objetivo > 0 && $horas >= $objetivo ),
			'sin_plan' => ( $objetivo <= 0 ),
		);
	}

	/**
	 * Renueva el ciclo sin pago porque cumple las horas de su plan.
	 *
	 * Lo llama el cron cuando vence la cuota, y el propio socio desde su panel cuando ya cumple (members#45):
	 * es lo que hace atractivo el modelo (horas en vez de dinero) y hasta ahora el socio no podía ni saberlo
	 * ni usarlo — tenía que esperar a que venciera y pasar por caja.
	 *
	 * @param int    $post_id Ficha del socio.
	 * @param string $origen  'cron' o 'panel', solo para el registro.
	 * @return bool true si ha renovado.
	 */
	public static function renovar_por_horas( int $post_id, string $origen = 'panel' ): bool {
		$ciclo = self::ciclo_voluntariado( $post_id );
		if ( ! $ciclo['cumple'] ) {
			return false;
		}

		$renovacion = (string) get_post_meta( $post_id, '_convoca_fecha_renovacion', true );
		$base       = ( '' !== $renovacion ) ? $renovacion : current_time( 'Y-m-d' );
		$next       = \Convoca\Core\Utils::format_date( $base . ' +1 year', 'Y-m-d' );

		update_post_meta( $post_id, '_convoca_fecha_renovacion', $next );
		update_post_meta( $post_id, '_convoca_fecha_inicio_periodo', $base );
		update_post_meta( $post_id, '_convoca_estado_cuota', 'activa' );

		Estados::registrar_nota(
			$post_id,
			sprintf(
				'Renovación por horas: %1$sh de %2$sh. Vigencia: %3$s → %4$s.',
				$ciclo['horas'],
				$ciclo['objetivo'],
				$base,
				$next
			)
		);

		\Convoca\Core\Logger::info(
			"#$post_id renueva por horas ({$ciclo['horas']}h >= {$ciclo['objetivo']}h, desde {$origen}). Nueva renovación: {$next}.",
			'Members/' . ( 'cron' === $origen ? 'Cron' : 'Panel' ),
			$post_id
		);

		return true;
	}

	private static function check_volunteer_cycle( int $post_id, string $status, string $renewal_date ): bool {
		$today = current_time( 'Y-m-d' );

		if ( $status !== 'activo' || $today <= $renewal_date ) {
			return false;
		}

		$ciclo = self::ciclo_voluntariado( $post_id );
		if ( $ciclo['sin_plan'] ) {
			// Sin objetivo de horas en el plan no hay vía de voluntariado.
			return false;
		}

		if ( ! $ciclo['cumple'] ) {
			// No llega al mínimo: NO se degrada al socio. La cuota del ciclo sigue
			// su curso (gracia, suspensión y baja por impago) y las horas se le
			// siguen contando desde el inicio del periodo.
			\Convoca\Core\Logger::info(
				"#$post_id: {$ciclo['horas']}h de {$ciclo['objetivo']}h requeridas para renovar por voluntariado (venció {$renewal_date}). Se le exige la cuota.",
				'Members/Cron',
				$post_id
			);

			return false;
		}

		return self::renovar_por_horas( $post_id, 'cron' );
	}
}
