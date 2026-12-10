<?php
/**
 * Una sola pantalla para el alta de socio y de voluntario (members#216).
 *
 * Había dos submenús que renderizaban el mismo formulario —similitud 1,0— con dos URL distintas: dos
 * plantillas que mantener y una promesa incumplida («Añadir voluntario» abría el alta genérica).
 * Aquí se fija el contrato: una pantalla, y el modo voluntario es un parámetro que cambia título y
 * casilla.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_Member_Editor;
use PHPUnit\Framework\TestCase;

/**
 * Alta de voluntario sobre el editor común.
 */
final class AltaVoluntarioTest extends TestCase {

	/**
	 * Fuente del menú.
	 *
	 * @return string
	 */
	private function menu(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-page.php' );
	}

	/**
	 * Fuente del editor.
	 *
	 * @return string
	 */
	private function editor(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-member-editor.php' );
	}

	/**
	 * El menú de Voluntarios apunta al editor común con el parámetro, no a una página propia.
	 */
	public function test_la_entrada_de_voluntario_es_el_mismo_editor(): void {
		$src = $this->menu();

		$this->assertStringContainsString( "Admin_Member_Editor::SLUG . '&voluntario=1'", $src, 'una sola pantalla, con parámetro' );
		$this->assertStringNotContainsString( Admin_Member_Editor::SLUG . " . '-voluntario',\n\t\t\tarray( new Admin_Member_Editor(), 'render' )", $src, 'no hay segunda pantalla con el mismo formulario' );
	}

	/**
	 * Y las URL viejas no dejan al usuario en un «no tienes permisos»: se redirigen.
	 */
	public function test_las_url_viejas_redirigen(): void {
		$src = $this->menu();

		$this->assertStringContainsString( "'-voluntario' === \$pagina", $src, 'se reconoce la URL vieja' );
		$this->assertStringContainsString( "wp_safe_redirect( admin_url( 'admin.php?page=' . Admin_Member_Editor::SLUG . '&voluntario=1' ) )", $src );
	}

	/**
	 * El editor cambia de título con el parámetro y marca la casilla de voluntariado.
	 */
	public function test_el_editor_entiende_el_parametro(): void {
		$src = $this->editor();

		$this->assertStringContainsString( "isset( \$_GET['voluntario'] )", $src, 'lee el parámetro' );
		$this->assertStringContainsString( "esc_html_e( 'Añadir voluntario', 'convoca-members' )", $src, 'y el título lo dice' );
		$this->assertStringContainsString( '$es_alta_voluntario ? \'1\' : $m( \'es_voluntario\' )', $src, 'la casilla va marcada' );
		$this->assertStringNotContainsString( '$is_vol_slug', $src, 'ya no hay detección por slug de página' );
	}
}
