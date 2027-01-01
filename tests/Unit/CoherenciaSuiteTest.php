<?php
/**
 * Coherencia de la suite en las pantallas de Miembros (members#241).
 *
 * El `<h1>` de Voluntarios llevaba el nombre del sitio, la cabecera de Ajustes enseñaba el logo de
 * un cliente con `alt="Convoca Members"` y el submenú mezclaba listados con «Añadir horas» y
 * «Añadir proyecto», que son acciones de su listado.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class CoherenciaSuiteTest extends TestCase {

	private function leer( string $relativo ): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $relativo );
	}

	public function test_el_h1_de_voluntarios_no_lleva_el_nombre_del_sitio(): void {
		$pagina = $this->leer( 'admin/class-admin-page.php' );

		$this->assertStringNotContainsString( "get_bloginfo( 'name' ) . ' — '", $pagina, 'el h1 nombra la pantalla, no al cliente' );
		$this->assertMatchesRegularExpression( "/if \\( \\\$is_voluntarios \\) :\s*esc_html_e\\( 'Voluntarios'/", $pagina );
	}

	public function test_la_cabecera_de_ajustes_no_enseña_el_logo_de_un_cliente(): void {
		$ajustes = $this->leer( 'admin/class-admin-settings.php' );

		$this->assertStringNotContainsString( "CONVOCA_IMAGES_URL . 'logo.png'", $ajustes, 'el logo de core es la marca de un cliente concreto' );
		$this->assertStringNotContainsString( 'alt="Convoca Members"', $ajustes );
	}

	public function test_los_anadir_de_horas_y_proyectos_no_van_en_el_submenu(): void {
		$horas     = $this->leer( 'admin/class-admin-horas.php' );
		$proyectos = $this->leer( 'admin/class-admin-proyectos.php' );

		foreach ( array( 'admin/class-admin-horas.php' => $horas, 'admin/class-admin-proyectos.php' => $proyectos ) as $fichero => $fuente ) {
			$this->assertMatchesRegularExpression(
				'/registrar_subpagina\(\s*null,\s*__\(/',
				$fuente,
				"{$fichero}: el editor de alta se registra oculto (padre null), no como submenú visible"
			);
		}

		// El listado de Horas conserva su acción «Añadir nuevo» en la propia pantalla.
		$this->assertStringContainsString( 'page-title-action', $horas );
		$this->assertStringContainsString( 'page-title-action', $proyectos );
	}
}
