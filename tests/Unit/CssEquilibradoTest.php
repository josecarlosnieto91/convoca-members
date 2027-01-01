<?php
/**
 * El CSS de admin tiene que estar equilibrado (members#234, regresión de #217).
 *
 * Una llave de más al final de un bloque y un `@media (max-width: 600px)` sin cerrar metían todas
 * las reglas de `.convoca-tabla-scroll` (y las del listado) **dentro** de ese media query: a 1440
 * px no se aplicaban y la columna Acciones de Voluntarios volvía a desbordar a 1624 px.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class CssEquilibradoTest extends TestCase {

	private function css(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/convoca-members-admin.css' );
	}

	public function test_las_llaves_estan_equilibradas_y_no_cierran_de_mas(): void {
		$css        = $this->css();
		$profundidad = 0;
		$lineas     = preg_split( '/\R/', $css );

		foreach ( $lineas as $n => $linea ) {
			// Los comentarios no cuentan.
			$limpia = (string) preg_replace( '#/\*.*?\*/#', '', $linea );
			$limpia = (string) preg_replace( '#/\*.*$#', '', $limpia );
			$abre   = substr_count( $limpia, '{' );
			$cierra = substr_count( $limpia, '}' );

			$profundidad += $abre - $cierra;
			$this->assertGreaterThanOrEqual( 0, $profundidad, 'llave de cierre de más en la línea ' . ( $n + 1 ) . ": {$linea}" );
		}

		$this->assertSame( 0, $profundidad, 'quedan bloques CSS sin cerrar' );
	}

	public function test_el_media_query_de_600_cierra_antes_de_las_reglas_de_tablas(): void {
		$css   = $this->css();
		$pos   = strpos( $css, '.convoca-tabla-scroll {' );
		$this->assertNotFalse( $pos, 'faltan las reglas de .convoca-tabla-scroll' );

		$antes = substr( $css, 0, (int) $pos );
		// Contando llaves antes de la primera regla de la tabla, la profundidad tiene que ser 0:
		// las reglas de scroll son de primer nivel, no hijas de un media query.
		$abre   = substr_count( $antes, '{' );
		$cierra = substr_count( $antes, '}' );

		$this->assertSame( 0, $abre - $cierra, 'las reglas de .convoca-tabla-scroll quedan dentro de un @media: a 1440 no se aplican' );
		$this->assertStringNotContainsString( ".convoca-tabla-scroll {\n\t\t", $css );
	}
}
