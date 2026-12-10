<?php
/**
 * Las tablas del voluntariado no desbordan la pantalla (members#217).
 *
 * A 1440 px la página ganaba 55 px de scroll horizontal y el campo de fecha, el menú «⋯» y «Cerrar
 * entrevista» quedaban cortados. Las tablas van en un contenedor con scroll propio y las celdas de
 * acciones envuelven.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Desborde de las tablas del circuito.
 */
final class VoluntariosSinDesbordeTest extends TestCase {

	/**
	 * Fuente de la pantalla.
	 *
	 * @return string
	 */
	private function pantalla(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/includes/Admin_Voluntariado.php' );
	}

	/**
	 * Cada tabla va dentro de su contenedor de scroll.
	 */
	public function test_las_tablas_van_en_un_contenedor_con_scroll(): void {
		$src = $this->pantalla();

		$this->assertSame( 3, substr_count( $src, 'convoca-tabla-scroll' ), 'tres tablas, tres contenedores' );
		$this->assertSame( substr_count( $src, '<table class="wp-list-table' ), substr_count( $src, 'convoca-tabla-scroll' ), 'una apertura por tabla' );
	}

	/**
	 * Y el CSS deja el scroll dentro de la tabla, con las acciones envolviendo.
	 */
	public function test_el_css_no_deja_que_la_pagina_desborde(): void {
		$css = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/convoca-members-admin.css' );

		$this->assertMatchesRegularExpression( '/\.convoca-tabla-scroll \{[^}]*overflow-x:\s*auto/s', $css );
		$this->assertMatchesRegularExpression( '/\.convoca-tabla-scroll td \{[^}]*white-space:\s*normal/s', $css, 'nada de nowrap en las celdas: es lo que empujaba el ancho' );
	}
}
