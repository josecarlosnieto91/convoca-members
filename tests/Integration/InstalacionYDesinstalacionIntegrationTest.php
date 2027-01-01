<?php
/**
 * Integración real con WordPress (members#226).
 *
 * Hasta ahora esta carpeta solo tenía cuatro aserciones sobre constantes de `Estados`: el job
 * `integracion` montaba WordPress y MariaDB y no lo tocaba nadie. Aquí sí se toca WordPress:
 * activación (CPT, opciones, tabla de secuencia, cron, capacidades), registro de rutas REST y
 * desinstalación (no quedan restos de ningún tipo ni opciones ni tablas).
 *
 * Sin WordPress delante (CONVOCA_WP_ROOT no apunta a uno) los casos se declaran SALTADOS con un
 * motivo que el paso de CI busca: un verde sin haber probado nada no vale.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class InstalacionYDesinstalacionIntegrationTest extends TestCase {

	/**
	 * Guarda: sin WordPress cargado de verdad, el caso se salta con motivo.
	 */
	private function exigir_wordpress(): void {
		if ( ! function_exists( 'dbDelta' ) || ! function_exists( 'register_post_type' ) || ! function_exists( 'get_post_type_object' ) ) {
			$this->markTestSkipped( 'WordPress not loaded: el caso necesita WordPress real (CONVOCA_WP_ROOT).' );
		}
	}

	public function test_el_plugin_esta_activo_y_registra_sus_cuatro_cpt(): void {
		$this->exigir_wordpress();

		$this->assertTrue( class_exists( '\\Convoca\\Members\\Estados' ), 'convoca-members no esta cargado en WordPress' );
		foreach ( array( 'miembro', 'proyecto', 'registro_hora', 'convoca_documento' ) as $tipo ) {
			$this->assertTrue( post_type_exists( $tipo ), "WordPress no tiene registrado el CPT {$tipo}" );
		}
	}

	public function test_la_activacion_dejo_opciones_tabla_y_cron(): void {
		$this->exigir_wordpress();
		global $wpdb;

		$this->assertNotFalse(
			get_option( 'convoca_members_db_version', false ),
			'falta convoca_members_db_version: la activacion no corrio'
		);
		$this->assertNotFalse(
			get_option( 'convoca_email_templates_locale', false ),
			'falta convoca_email_templates_locale: install_defaults() no corrio'
		);
		$this->assertNotFalse(
			get_option( 'convoca_members_settings', false ),
			'falta convoca_members_settings: la activacion no creo los ajustes por defecto'
		);

		$tabla = $wpdb->prefix . 'convoca_member_sequence';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- comprobacion de esquema en una prueba de integracion.
		$existe = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabla ) );
		$this->assertSame( $tabla, $existe, 'la tabla de secuencia no existe tras activar' );

		$this->assertNotFalse( wp_next_scheduled( 'convoca_daily_event' ), 'el cron diario no esta programado' );
		$this->assertNotFalse( wp_next_scheduled( 'convoca_weekly_event' ), 'el cron semanal no esta programado' );
	}

	public function test_las_capacidades_de_socios_estan_en_administrator(): void {
		$this->exigir_wordpress();

		$rol = get_role( 'administrator' );
		$this->assertNotNull( $rol );
		foreach ( array( 'gestionar_miembros', 'gestionar_documentos_voluntariado', 'convoca_export_members' ) as $cap ) {
			$this->assertTrue( $rol->has_cap( $cap ), "administrator no tiene la capacidad {$cap}" );
		}
	}

	public function test_la_rest_api_expone_las_rutas_del_plugin(): void {
		$this->exigir_wordpress();

		// En una carga sin peticion REST las rutas se registran en `rest_api_init`, que aqui no se dispara solo.
		if ( ! did_action( 'rest_api_init' ) ) {
			do_action( 'rest_api_init' );
		}

		$rutas = rest_get_server()->get_routes();
		$this->assertArrayHasKey( '/convoca-members/v1/me', $rutas, 'falta la ruta /me del socio' );
		$this->assertArrayHasKey( '/convoca-members/v1/alta', $rutas, 'falta la ruta /alta' );
		$this->assertArrayHasKey( '/convoca-members/v1/login', $rutas, 'falta la ruta /login' );
	}

	/**
	 * Desinstalación real: se siembran restos de todos los tipos y se ejecuta uninstall.php.
	 *
	 * Va al final a propósito: borra las opciones y tablas del plugin del WordPress de pruebas.
	 */
	public function test_la_desinstalacion_no_deja_restos(): void {
		$this->exigir_wordpress();
		global $wpdb;

		$ids = array();
		foreach ( array( 'miembro', 'proyecto', 'registro_hora', 'convoca_documento' ) as $tipo ) {
			$ids[ $tipo ] = (int) wp_insert_post(
				array(
					'post_type'   => $tipo,
					'post_title'  => 'Resto de prueba ' . $tipo,
					'post_status' => 'publish',
				)
			);
			$this->assertGreaterThan( 0, $ids[ $tipo ], "no se pudo crear la ficha de prueba de {$tipo}" );
		}

		update_option( 'convoca_email_templates_locale', 'es_ES' );
		update_option( 'convoca_email_templates_version', 'prueba' );

		$tabla_copia = $wpdb->prefix . 'convoca_cifrado_previo';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- prueba de integracion.
		$wpdb->query( "CREATE TABLE IF NOT EXISTS {$tabla_copia} ( id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, raw LONGTEXT )" );

		$uploads = wp_upload_dir();
		$carpeta = trailingslashit( $uploads['basedir'] ) . 'convoca-documentos';
		wp_mkdir_p( $carpeta );
		$documento = $carpeta . '/acuerdo-prueba.pdf';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- fichero de prueba en uploads.
		file_put_contents( $documento, '%PDF-1.4 prueba' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'convoca-members/convoca-members.php' );
		}
		$convoca_keep_previo = get_option( 'convoca_uninstall_keep_data', false );
		delete_option( 'convoca_uninstall_keep_data' );

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- es exactamente lo que hace WordPress al desinstalar.
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		foreach ( $ids as $tipo => $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$quedan = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", $tipo ) );
			$this->assertSame( 0, $quedan, "quedan filas del CPT {$tipo} tras desinstalar" );
			$this->assertNull( get_post( $id ), "el post {$id} de {$tipo} sigue existiendo" );
		}

		foreach ( array( 'convoca_members_settings', 'convoca_email_templates', 'convoca_email_templates_locale', 'convoca_email_templates_version', 'convoca_members_plans', 'convoca_volunteer_legal_text' ) as $opcion ) {
			$this->assertFalse( get_option( $opcion, false ), "la opcion {$opcion} sobrevive a la desinstalacion" );
		}

		foreach ( array( $wpdb->prefix . 'convoca_member_sequence', $tabla_copia ) as $tabla ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existe = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabla ) );
			$this->assertNull( $existe, "la tabla {$tabla} sobrevive a la desinstalacion" );
		}

		$this->assertFileDoesNotExist( $documento, 'el PDF de convoca-documentos sobrevive a la desinstalacion' );

		if ( false !== $convoca_keep_previo ) {
			update_option( 'convoca_uninstall_keep_data', $convoca_keep_previo );
		}
	}

	/**
	 * Los términos de `tipo_miembro` tampoco sobreviven a la desinstalación (members#243).
	 *
	 * Se crean 2 términos con la taxonomía registrada, se desinstala y se exige 0 filas en
	 * `wp_term_taxonomy` para `tipo_miembro` (y ningún término huérfano en `wp_terms`).
	 */
	public function test_la_desinstalacion_borra_los_terminos_de_tipo_miembro(): void {
		$this->exigir_wordpress();
		global $wpdb;

		$this->assertTrue( taxonomy_exists( 'tipo_miembro' ), 'la taxonomia tipo_miembro tiene que estar registrada antes de sembrar' );

		$term_ids = array();
		foreach ( array( 'Sonda socio', 'Sonda voluntario' ) as $nombre ) {
			$creado = wp_insert_term( $nombre, 'tipo_miembro' );
			$this->assertIsArray( $creado, "no se pudo crear el termino {$nombre}" );
			$term_ids[] = (int) $creado['term_id'];
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$antes = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", 'tipo_miembro' ) );
		$this->assertSame( 2, $antes, 'los dos terminos de sonda tienen que estar en term_taxonomy' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'convoca-members/convoca-members.php' );
		}
		$convoca_keep_previo = get_option( 'convoca_uninstall_keep_data', false );
		delete_option( 'convoca_uninstall_keep_data' );

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- es exactamente lo que hace WordPress al desinstalar.
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$despues = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", 'tipo_miembro' ) );
		$this->assertSame( 0, $despues, 'quedan filas de tipo_miembro en wp_term_taxonomy tras desinstalar' );

		foreach ( $term_ids as $term_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$queda = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->terms} WHERE term_id = %d", $term_id ) );
			$this->assertSame( 0, $queda, "el termino {$term_id} sigue en wp_terms" );
		}

		if ( false !== $convoca_keep_previo ) {
			update_option( 'convoca_uninstall_keep_data', $convoca_keep_previo );
		}
	}
}
