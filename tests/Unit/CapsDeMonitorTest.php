<?php
/**
 * Un monitor no recibe capacidades de socios ni de publicación.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Auditoría 2026-12 (members#184): `gestionar_miembros` desbloquea el DNI descifrado, la búsqueda de
 * socios y el alta de fichas; `publish_posts` y `read_private_posts` dejan publicar en el blog y leer
 * entradas privadas. Nada de eso es trabajo de un monitor de actividad ni de un shop_manager.
 *
 * Prueba de contrato del código: el arnés no tiene `get_role()` a propósito (hay una prueba que
 * comprueba que el producto no falla sin él), así que la migración no se puede recorrer con un rol de
 * mentira. Lo que se vigila aquí es que las capacidades no se concedan y que la migración las quite.
 */
class CapsDeMonitorTest extends TestCase {

	/**
	 * Lee un fichero del plugin.
	 *
	 * @param string $rel Ruta relativa.
	 * @return string
	 */
	private function leer( string $rel ): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero local.
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $rel );
	}

	/**
	 * El plugin no reparte las capacidades de socios.
	 */
	public function test_no_se_reparte_gestionar_miembros(): void {
		$fuente = $this->leer( 'convoca-members.php' );

		$this->assertStringNotContainsString( '$r->add_cap( \'gestionar_miembros\' )', $fuente );
		$this->assertStringNotContainsString( '$r->add_cap( \'gestionar_documentos_voluntariado\' )', $fuente );
	}

	/**
	 * El monitor no recibe NINGUNA capacidad del blog (core#148).
	 *
	 * Antes se le daban las de edición porque actividades y turnos compartían las primitivas de
	 * `post`. Ya no las comparten, y el vocabulario del rol vive en Convoca Core: members no reparte
	 * capacidades de `post`, ni para publicar ni para editar.
	 */
	public function test_el_monitor_no_recibe_capacidades_del_blog(): void {
		$fuente = $this->leer( 'convoca-members.php' );

		foreach ( array( 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'publish_posts', 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'read_private_posts' ) as $cap ) {
			$this->assertStringNotContainsString( "add_cap( '{$cap}' )", $fuente, "members no reparte {$cap}" );
		}

		$this->assertStringNotContainsString( '$monitor_role', $fuente, 'el rol ya no se toca desde aquí' );
	}

	/**
	 * La migración quita lo que ya estaba concedido en instalaciones anteriores.
	 */
	public function test_la_migracion_quita_las_capacidades(): void {
		$fuente = $this->leer( 'includes/Members_Upgrade_Manager.php' );

		$this->assertStringContainsString( '\'2.16.41\' => array( $this, \'upgrade_to_2_16_41\' )', $fuente );
		$this->assertStringContainsString( 'remove_cap( $cap )', $fuente );
		$this->assertStringContainsString( "remove_cap( 'publish_posts' )", $fuente );
		$this->assertStringContainsString( "remove_cap( 'read_private_posts' )", $fuente );
	}
}
