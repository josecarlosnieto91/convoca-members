<?php
/**
 * La barra de contadores cuenta por categoría, no por igualdad literal (members#232).
 *
 * Con 14 fichas en el estado legado `pendiente`, la barra decía «Pendientes 0» mientras la tabla
 * pintaba 14 insignias de pendiente. Lo que se prueba: el legado suma en «Pendientes», «Activos» y
 * «Bajas» salen de la categoría del estado y el Total cuadra con todas las fichas listadas.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_Page;
use Convoca\Members\Estados;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/admin/class-admin-page.php';

final class ContadoresCategoriaTest extends TestCase {

	private array $previo = array();

	protected function setUp(): void {
		$this->previo = array(
			'results' => $GLOBALS['_wp_stores']['results'] ?? null,
			'get_var' => $GLOBALS['_wp_stores']['get_var'] ?? null,
			'options' => $GLOBALS['_wp_stores']['options'] ?? array(),
		);
		$GLOBALS['_wp_stores']['options'] = array();
		$GLOBALS['_test_caps']            = array( 'gestionar_miembros' => true );
	}

	protected function tearDown(): void {
		if ( null === $this->previo['results'] ) {
			unset( $GLOBALS['_wp_stores']['results'] );
		} else {
			$GLOBALS['_wp_stores']['results'] = $this->previo['results'];
		}
		if ( null === $this->previo['get_var'] ) {
			unset( $GLOBALS['_wp_stores']['get_var'] );
		} else {
			$GLOBALS['_wp_stores']['get_var'] = $this->previo['get_var'];
		}
		$GLOBALS['_wp_stores']['options'] = $this->previo['options'];
		$GLOBALS['_test_caps']            = array();
	}

	public function test_la_barra_usa_la_categoria_del_estado(): void {
		$fuente = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-page.php' );

		$this->assertStringContainsString( 'Estados::categoria(', $fuente, 'los marcadores se agrupan por categoría (Estados::categoria)' );
	}

	public function test_el_legado_suma_en_pendientes_y_el_total_cuadra(): void {
		// Una ficha en cada estado, con las 14 legadas del censo de desarrollo.
		$GLOBALS['_wp_stores']['results'] = array(
			(object) array( 'estado' => 'activo', 'total' => '130' ),
			(object) array( 'estado' => 'pendiente', 'total' => '14' ),
			(object) array( 'estado' => 'pendiente_pago', 'total' => '2' ),
			(object) array( 'estado' => 'pendiente_documentacion', 'total' => '3' ),
			(object) array( 'estado' => 'baja', 'total' => '4' ),
			(object) array( 'estado' => 'suspendido', 'total' => '1' ),
		);
		$GLOBALS['_wp_stores']['get_var'] = '5'; // fichas sin meta: cuentan como pendiente_documentacion.

		$pagina = new Admin_Page();
		$metodo = new \ReflectionMethod( Admin_Page::class, 'render_stats_bar' );
		ob_start();
		$metodo->invoke( $pagina );
		$html = (string) ob_get_clean();

		$numeros = array();
		if ( preg_match_all( '/conv-stat-num">\s*(\d+)\s*<\/span>\s*([^<]+)/s', $html, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $par ) {
				$numeros[ trim( $par[2] ) ] = (int) $par[1];
			}
		}

		$this->assertSame( 130, $numeros['Activos'] ?? null );
		$this->assertSame( 24, $numeros['Pendientes'] ?? null, '14 legadas + 2 de pago + 3 de documentación + 5 sin meta' );
		$this->assertSame( 4, $numeros['Bajas'] ?? null );
		$this->assertSame( 159, $numeros['Total'] ?? null, '130 + 14 + 2 + 3 + 4 + 1 + 5' );
	}

	public function test_el_dashboard_cuenta_el_legado_en_su_estado_valido(): void {
		$fuente = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-dashboard.php' );

		$this->assertStringContainsString( 'Estados::ESTADOS_LEGADOS', $fuente, 'contar_por_estado tiene que incluir los valores legados de su estado' );
		$this->assertSame( 'pendiente', Estados::categoria( 'pendiente' ) );
	}
}
