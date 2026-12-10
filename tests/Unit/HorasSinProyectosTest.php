<?php
/**
 * Alta de horas del panel sin proyectos y avisos de validación (members#215).
 *
 * Con cero entradas de `proyecto` el desplegable salía vacío y el guardado remataba en un 500 de
 * WordPress por un campo vacío. Aquí se fija el contrato: la pantalla dice qué falta y lleva a
 * crearlo, y una validación vuelve al formulario con aviso en vez de morir en `wp_die()`.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Hours_Manager;
use PHPUnit\Framework\TestCase;

/**
 * Horas del panel: sin proyectos y con errores de validación.
 */
final class HorasSinProyectosTest extends TestCase {

	/**
	 * Fuente del editor de horas.
	 *
	 * @return string
	 */
	private function fuente(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-horas.php' );
	}

	/**
	 * Sin proyectos, la pantalla lo dice y lleva a crear el primero.
	 */
	public function test_sin_proyectos_lo_dice_y_lleva_a_crearlos(): void {
		$src = $this->fuente();

		$this->assertStringContainsString( 'Todavía no hay ningún proyecto dado de alta', $src );
		$this->assertStringContainsString( "admin_url( 'post-new.php?post_type=proyecto' )", $src, 'enlace para crear el primero' );
		$this->assertStringContainsString( 'if ( empty( $projects ) )', $src, 'el desplegable vacío no se pinta' );
	}

	/**
	 * Una validación no es un 500: vuelve al editor con aviso y con lo escrito.
	 */
	public function test_la_validacion_vuelve_al_formulario(): void {
		$src = $this->fuente();

		$this->assertStringContainsString( "'convoca_horas_form_'", $src, 'se guarda el aviso y los datos' );
		$this->assertStringContainsString( 'notice notice-error', $src, 'y se pintan en el formulario' );
		$this->assertStringNotContainsString( 'wp_die( esc_html( $post_id->get_error_message() ) )', $src, 'nada de morir con 500 por un campo' );
	}

	/**
	 * Y sin desplegable, el campo puede no llegar: el manejador no puede avisar de un índice ausente.
	 */
	public function test_el_manejador_tolera_que_no_venga_el_proyecto(): void {
		$src = $this->fuente();

		$this->assertStringContainsString( "isset( \$_POST['proyecto_id'] ) ? (int) \$_POST['proyecto_id'] : 0", $src );
	}

	/**
	 * La regla de fondo sigue en pie: la junta necesita proyecto, el voluntario no.
	 */
	public function test_la_junta_sigue_necesitando_proyecto(): void {
		$base = array(
			'miembro_id' => 1,
			'fecha'      => '2026-12-01',
			'horas'      => 2,
			'tareas'     => 'Repartir carteles',
		);

		$sin = Hours_Manager::validate_hours_data( $base, false );
		$this->assertInstanceOf( \WP_Error::class, $sin, 'la junta no apunta horas sin proyecto' );
		$this->assertSame( 'missing_proyecto', $sin->get_error_code() );

		$this->assertTrue( Hours_Manager::validate_hours_data( $base, true ), 'el voluntario sí' );
	}
}
