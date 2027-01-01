<?php

/**
 * Convoca Members
 *
 * @package    Convoca\Members
 * @subpackage Convoca-members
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
 * Uninstall handler for Convoca Members.
 *
 * @package Convoca\Members
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// ─── Keep data mode ───
// Define CONVOCA_KEEP_DATA_ON_UNINSTALL in wp-config.php to preserve all data
// when uninstalling. Useful for temporary deactivation + reactivation.
if (
	( defined( 'CONVOCA_KEEP_DATA_ON_UNINSTALL' ) && CONVOCA_KEEP_DATA_ON_UNINSTALL )
	|| 1 === (int) get_option( 'convoca_uninstall_keep_data', 0 )
) {
	return;
}

// Delete options.
delete_option( 'convoca_members_settings' );
delete_option( 'convoca_email_templates' );
// Email_Manager escribe estas dos con constantes de clase (members#224): quedaban al desinstalar
// Members en solitario, y el contrato de opciones no las veía porque solo leía literales.
delete_option( 'convoca_email_templates_locale' );
delete_option( 'convoca_email_templates_version' );
delete_option( 'convoca_members_db_version' );
delete_option( 'convoca_members_diagnostic_cache' );
delete_option( 'convoca_members_list_version' );
delete_option( 'convoca_document_theme' );
delete_option( 'convoca_gamification_tracks' );
delete_option( 'convoca_members_plans' );
delete_option( 'convoca_last_member_number' );
delete_option( 'convoca_last_member_number_fallback' );
// Las encontró la prueba de contrato de opciones (issue #10): se guardaban y no se borraban.
delete_option( 'convoca_volunteer_fields' );
delete_option( 'convoca_volunteer_legal_text' );
// Página del justificante de voluntariado: se quedaba tras desinstalar (medido en un WordPress
// limpio el 12/12/2026).
delete_option( 'convoca_members_justificante_page' );

// Delete all content of the CPTs this plugin registers: miembro, proyecto, registro_hora and
// convoca_documento. Solo se borraba `miembro`; los otros tres quedaban huérfanos en
// wp_posts/wp_postmeta, con horas, aprobaciones y datos del firmante dentro (members#223).
$convoca_tipos = array( 'miembro', 'proyecto', 'registro_hora', 'convoca_documento' );

foreach ( $convoca_tipos as $convoca_tipo ) {
	$convoca_posts = get_posts(
		array(
			'post_type'      => $convoca_tipo,
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'ids',
		)
	);

	foreach ( $convoca_posts as $convoca_post_id ) {
		wp_delete_post( $convoca_post_id, true );
	}
}

// Carpeta de documentos generados (acuerdos firmados, justificantes): es del plugin y lleva datos
// personales, así que se borra al desinstalar (decisión del banco convoca-2027, members#223).
$convoca_uploads = wp_upload_dir();
$convoca_dir     = trailingslashit( $convoca_uploads['basedir'] ) . 'convoca-documentos';

if ( is_dir( $convoca_dir ) ) {
	$convoca_ficheros = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $convoca_dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);

	foreach ( $convoca_ficheros as $convoca_fichero ) {
		$convoca_ruta = $convoca_fichero->getPathname();
		if ( $convoca_fichero->isDir() ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors.Discouraged -- limpieza de la carpeta propia al desinstalar, sin interfaz donde avisar.
			@rmdir( $convoca_ruta );
		} else {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- limpieza de la carpeta propia al desinstalar, sin interfaz donde avisar.
			@unlink( $convoca_ruta );
		}
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors.Discouraged -- limpieza de la carpeta propia al desinstalar, sin interfaz donde avisar.
	@rmdir( $convoca_dir );
}

// Delete taxonomy terms.
// `get_terms` sobre una taxonomía que ya no está registrada devuelve `WP_Error invalid_taxonomy`
// (WordPress desactiva el plugin antes de cargar este fichero), así que este bloque era código
// muerto y los términos de `tipo_miembro` sobrevivían a la desinstalación (members#243). Se borran
// por `$wpdb`: la relación y la fila de `term_taxonomy`, y el término de `terms`/`termmeta` solo si
// ninguna otra taxonomía lo usa.
global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- limpieza de la taxonomía propia al desinstalar.
$convoca_terminos = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT term_taxonomy_id, term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s",
		'tipo_miembro'
	)
);

foreach ( (array) $convoca_terminos as $convoca_termino ) {
	$convoca_tt_id   = (int) $convoca_termino->term_taxonomy_id;
	$convoca_term_id = (int) $convoca_termino->term_id;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- limpieza de la taxonomía propia al desinstalar.
	$wpdb->delete( $wpdb->term_relationships, array( 'term_taxonomy_id' => $convoca_tt_id ), array( '%d' ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- limpieza de la taxonomía propia al desinstalar.
	$wpdb->delete( $wpdb->term_taxonomy, array( 'term_taxonomy_id' => $convoca_tt_id ), array( '%d' ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- limpieza de la taxonomía propia al desinstalar.
	$convoca_usos = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE term_id = %d", $convoca_term_id ) );

	if ( 0 === $convoca_usos ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- limpieza de la taxonomía propia al desinstalar.
		$wpdb->delete( $wpdb->termmeta, array( 'term_id' => $convoca_term_id ), array( '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- limpieza de la taxonomía propia al desinstalar.
		$wpdb->delete( $wpdb->terms, array( 'term_id' => $convoca_term_id ), array( '%d' ) );
	}
}

// Drop custom tables.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}convoca_member_sequence" );
// Copia previa en claro de las migraciones de cifrado (IBAN/DNI): también es tabla del plugin
// y no puede sobrevivir a la desinstalación (members#225).
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}convoca_cifrado_previo" );

// Clear cron.
// `wp_clear_scheduled_hook()` solo borra las entradas programadas **con esos argumentos**: con
// `$args = array()` deja intactas las que llevan alguno, y el reintento de pago se programa con cuatro
// (`wp_schedule_single_event( …, array( $pago_id, $origin, $origin_id, $meta ) )`). Ese evento seguía
// disparándose después de desinstalar, llamando a un método que ya no existía (members#202).
// `wp_unschedule_hook()` borra todas las entradas del hook, con argumentos o sin ellos.
wp_unschedule_hook( 'convoca_members_reminder_week' );
wp_unschedule_hook( 'convoca_members_reminder_month' );
wp_unschedule_hook( 'convoca_members_reintentar_pago' );
// Faltaban los dos diarios de verdad (convoca-members.php): seguían disparándose.
wp_unschedule_hook( 'convoca_daily_event' );
wp_unschedule_hook( 'convoca_weekly_event' );
