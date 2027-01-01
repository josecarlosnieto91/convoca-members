<?php
/**
 * La matriz de PHPUnit en CI cubre el PHP que el producto usa (members#227).
 *
 * `convoca-members` declara `Requires PHP: 8.2` y el WordPress de desarrollo corre PHP 8.5; el job
 * `calidad` ya usa 8.4. La matriz del job `test` solo ejecutaba 8.2 y 8.3, así que 8.4 y 8.5 nunca
 * corrían la suite en CI. Esta prueba lee la matriz del workflow: si alguien la recorta, se para aquí.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class MatrizPhpCiTest extends TestCase {

	private function ci(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/.github/workflows/ci.yml' );
	}

	public function test_la_matriz_de_phpunit_incluye_php_84_y_85(): void {
		$ci = $this->ci();

		if ( ! preg_match( '/matrix:\s*\n(?:\s*#[^\n]*\n)*\s*php:\s*\[([^\]]+)\]/', $ci, $m ) ) {
			$this->fail( 'No se encuentra la matriz `php` del job de pruebas en ci.yml.' );
		}

		preg_match_all( '/\'([0-9]+\.[0-9]+)\'/', $m[1], $versiones );

		foreach ( array( '8.2', '8.3', '8.4', '8.5' ) as $v ) {
			$this->assertContains( $v, $versiones[1], "La matriz de PHPUnit no cubre PHP {$v} (members#227)." );
		}
	}
}
