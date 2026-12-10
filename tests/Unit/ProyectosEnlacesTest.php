<?php
/**
 * El listado de proyectos no pinta enlaces sin destino (members#218).
 *
 * `proyecto` no es un CPT público, así que `get_edit_post_link()` devuelve vacío y el título salía
 * como `<a href="">`: al pulsar no pasaba nada. La ficha propia del producto sí tiene URL.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Enlaces del listado de proyectos.
 */
final class ProyectosEnlacesTest extends TestCase {

	/**
	 * Fuente del listado.
	 *
	 * @return string
	 */
	private function fuente(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-proyectos.php' );
	}

	/**
	 * Hay respaldo al editor propio cuando WordPress no da enlace.
	 */
	public function test_el_titulo_tiene_enlace_de_respaldo(): void {
		$src = $this->fuente();

		$this->assertStringContainsString( "(string) get_edit_post_link( \$item->ID )", $src, 'se pregunta a WordPress' );
		$this->assertStringContainsString( "'' === \$edit_link", $src, 'y se detecta el vacío' );
		$this->assertStringContainsString( "admin.php?page=conv-proyecto-editor&id=", $src, 'con la ficha propia del producto' );
	}

	/**
	 * Y el valor pasa por `esc_url()`, que descarta una cadena vacía antes de imprimirla.
	 */
	public function test_el_enlace_se_escapa(): void {
		$src = $this->fuente();

		$this->assertStringContainsString( 'esc_url( $edit_link )', $src );
		$this->assertStringNotContainsString( "'<strong><a href=\"%s\">%s</a></strong>',\n\t\t\t\t\t\$edit_link,", $src );
	}
}
