<?php
/**
 * Contrato de desinstalación: toda tabla que crea el plugin se borra al desinstalarlo (members#225).
 *
 * La copia previa de las migraciones de cifrado (`convoca_cifrado_previo`) guarda los valores
 * originales en claro (IBAN, DNI). Si sobrevive a la desinstalación, deja datos personales sin dueño.
 * La clave se lee de `includes/CLI.php` (`TABLA_COPIA`), no se escribe a mano aquí.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class TablasPropiasSeBorranTest extends TestCase {

	private function raiz(): string {
		return dirname( __DIR__, 2 );
	}

	/** Nombre de la tabla de copia, leído de CLI.php. */
	private function tablaCopia(): string {
		$cli = (string) file_get_contents( $this->raiz() . '/includes/CLI.php' );
		if ( ! preg_match( '/const\s+TABLA_COPIA\s*=\s*\'([a-z0-9_]+)\'/i', $cli, $m ) ) {
			$this->fail( 'CLI.php ya no declara TABLA_COPIA: esta prueba tiene que apuntar a la constante nueva.' );
		}
		return $m[1];
	}

	public function test_el_uninstall_borra_la_tabla_de_copia_previa(): void {
		$tabla = $this->tablaCopia();
		$sql   = (string) file_get_contents( $this->raiz() . '/uninstall.php' );

		$this->assertMatchesRegularExpression(
			'/DROP\s+TABLE\s+IF\s+EXISTS\s+\{\$wpdb->prefix\}' . preg_quote( $tabla, '/' ) . '\b/i',
			$sql,
			"uninstall.php no borra la tabla propia {$tabla} (members#225)."
		);
	}

	public function test_el_cli_sigue_siendo_el_dueno_de_la_constante(): void {
		// Si alguien renombra la tabla en el CLI, el nombre del contrato se mueve con él.
		$this->assertMatchesRegularExpression( '/^[a-z0-9_]+$/', $this->tablaCopia() );
	}
}
