<?php
/**
 * Desinstalar borra los términos de `tipo_miembro` (members#243).
 *
 * `uninstall.php` usaba `get_terms( ['taxonomy' => 'tipo_miembro'] )`, pero WordPress desactiva el
 * plugin antes de cargar ese fichero y la taxonomía ya no está registrada: devolvía
 * `WP_Error invalid_taxonomy` y los términos sobrevivían. Ahora se borran por `$wpdb` en
 * `term_taxonomy` / `term_relationships`, y `terms` / `termmeta` si ninguna otra taxonomía los usa.
 *
 * El caso real (crea 2 términos, desinstala, exige 0) vive en
 * `tests/Integration/InstalacionYDesinstalacionIntegrationTest.php`, que corre contra WordPress.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class DesinstalacionDeTerminosTest extends TestCase {

	private function desinstalador(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/uninstall.php' );
	}

	public function test_el_uninstall_no_usa_get_terms_sobre_una_taxonomia_sin_registrar(): void {
		$fuente = $this->desinstalador();

		$this->assertStringNotContainsString( 'get_terms(', $fuente, 'get_terms() sobre tipo_miembro ya desregistrada devuelve invalid_taxonomy' );
		$this->assertStringNotContainsString( 'wp_delete_term(', $fuente, 'wp_delete_term() también exige la taxonomía registrada' );
	}

	public function test_el_uninstall_borra_los_terminos_por_wpdb(): void {
		$fuente = $this->desinstalador();

		$this->assertStringContainsString( "'tipo_miembro'", $fuente );
		$this->assertMatchesRegularExpression( '/\$wpdb->term_taxonomy/', $fuente );
		$this->assertMatchesRegularExpression( '/\$wpdb->term_relationships/', $fuente );
		$this->assertMatchesRegularExpression( '/\$wpdb->delete\(\s*\$wpdb->term_taxonomy/', $fuente );
		$this->assertMatchesRegularExpression( '/\$wpdb->delete\(\s*\$wpdb->terms/', $fuente );
	}
}
