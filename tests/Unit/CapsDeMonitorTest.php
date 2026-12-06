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
	 * El monitor no recibe publicación ni lectura de privadas.
	 */
	public function test_el_monitor_no_publica_ni_lee_privadas(): void {
		$fuente = $this->leer( 'convoca-members.php' );

		$pos = strpos( $fuente, '$monitor_role = get_role' );
		$this->assertNotFalse( $pos );

		$bloque = substr( $fuente, $pos, 700 );

		$this->assertStringNotContainsString( "add_cap( 'publish_posts' )", $bloque );
		$this->assertStringNotContainsString( "add_cap( 'read_private_posts' )", $bloque );
		$this->assertStringContainsString( "add_cap( 'edit_others_posts' )", $bloque, 'editar actividades sigue haciendo falta' );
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
