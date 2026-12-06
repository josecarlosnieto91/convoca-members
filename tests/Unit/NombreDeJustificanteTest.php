<?php
/**
 * El nombre del justificante no se puede adivinar.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Justificante;
use PHPUnit\Framework\TestCase;

/**
 * Auditoría 2026-12 (members#187): el justificante se guardaba como
 * `justificante-<ficha>-YYYYmmdd-HHMMSS.ext`. El meta `_convoca_privado` no protege la URL, así que un
 * extracto bancario se podía localizar recorriendo ficha × segundos del día.
 */
class NombreDeJustificanteTest extends TestCase {

	/**
	 * Carga la clase.
	 */
	protected function setUp(): void {
		require_once dirname( __DIR__, 2 ) . '/includes/Justificante.php';
	}

	/**
	 * Dos subidas del mismo socio no comparten nombre.
	 */
	public function test_dos_subidas_no_comparten_nombre(): void {
		$a = Justificante::nombre_justificante( 12, 'extracto.pdf' );
		$b = Justificante::nombre_justificante( 12, 'extracto.pdf' );

		$this->assertNotSame( $a, $b );
	}

	/**
	 * No queda ni rastro de fecha y hora, que era la parte adivinable.
	 */
	public function test_el_nombre_no_lleva_fecha(): void {
		$hoy = gmdate( 'Ymd' );
		$ayer = gmdate( 'Ymd', time() - 86400 );
		$manana = gmdate( 'Ymd', time() + 86400 );

		for ( $i = 0; $i < 20; $i++ ) {
			$nombre = Justificante::nombre_justificante( 12, 'extracto.pdf' );

			$this->assertStringNotContainsString( $hoy, $nombre );
			$this->assertStringNotContainsString( $ayer, $nombre );
			$this->assertStringNotContainsString( $manana, $nombre );
		}
	}

	/**
	 * El tramo aleatorio es largo y hexadecimal: no se recorre por fuerza bruta.
	 */
	public function test_el_tramo_aleatorio_es_largo(): void {
		$nombre = Justificante::nombre_justificante( 12, 'extracto.pdf' );

		$this->assertMatchesRegularExpression(
			'/^justificante-12-[0-9a-f]{32}\.pdf$/',
			$nombre,
			'ficha + 32 hex + extensión'
		);
	}

	/**
	 * La extensión que no es de las nuestras no se cuela en el nombre.
	 */
	public function test_una_extension_rara_no_se_cuela(): void {
		$nombre = Justificante::nombre_justificante( 3, 'extracto.php' );

		$this->assertStringEndsWith( '.bin', $nombre );
		$this->assertStringNotContainsString( 'php', $nombre );
	}

	/**
	 * Se sigue sabiendo de quién es.
	 */
	public function test_el_nombre_identifica_la_ficha(): void {
		$this->assertStringStartsWith( 'justificante-77-', Justificante::nombre_justificante( 77, 'a.jpg' ) );
	}
}
