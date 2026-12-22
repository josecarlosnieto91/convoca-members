<?php
/**
 * El paquete que publica deploy.yml lleva vendor/ con el autoload de producción.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Empaquetado de despliegue.
 */
final class DespliegueConVendorTest extends TestCase {

	/**
	 * Raíz del plugin.
	 *
	 * @return string
	 */
	private function raiz(): string {
		return dirname( __DIR__, 2 );
	}

	/**
	 * `.distignore` no excluye vendor y el workflow lo comprueba antes de publicar.
	 */
	public function test_el_despliegue_incluye_vendor(): void {
		$lineas = array_map( 'trim', (array) file( $this->raiz() . '/.distignore', FILE_IGNORE_NEW_LINES ) );
		$this->assertNotContains( 'vendor/', $lineas, '.distignore no puede excluir vendor/ si deploy.yml no lo recopía' );

		$deploy = (string) file_get_contents( $this->raiz() . '/.github/workflows/deploy.yml' );
		$this->assertStringContainsString( 'composer install --no-dev', $deploy, 'instala dependencias de producción' );
		$this->assertStringContainsString( 'vendor/autoload.php', $deploy, 'comprueba que el autoload viaja en el paquete' );
	}
}
