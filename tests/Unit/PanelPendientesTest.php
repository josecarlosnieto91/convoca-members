<?php
/**
 * Panel del ecosistema: altas pendientes de members (core#150).
 *
 * Por qué existe: el panel admite avisos de cada módulo y la cifra tiene que salir de la misma
 * consulta que el listado filtrado. Aquí se comprueba que members aporta **dos** avisos separados
 * (pago y documentación, que son listados distintos) con su enlace ya filtrado, y que quien no puede
 * gestionar socios no recibe cifras de una pantalla que no le abre.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests\Unit;

use Convoca\Members\Admin_Dashboard;
use PHPUnit\Framework\TestCase;

final class PanelPendientesTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['_test_caps'] = array( 'gestionar_miembros' => true );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['_test_caps'] );
	}

	public function test_aporta_pago_y_documentacion_por_separado(): void {
		$items = Admin_Dashboard::anunciar_pendientes( array() );

		$this->assertArrayHasKey( 'socios_pendientes_pago', $items );
		$this->assertArrayHasKey( 'socios_pendientes_documentacion', $items );
		$this->assertStringContainsString( 'status=pendiente_pago', $items['socios_pendientes_pago']['url'] );
		$this->assertStringContainsString( 'status=pendiente_documentacion', $items['socios_pendientes_documentacion']['url'] );
		// La cifra la pone la base de datos; aquí se comprueba que llega como número y que cada aviso
		// tiene su propio listado, no que valga un número concreto.
		$this->assertIsInt( $items['socios_pendientes_pago']['cuenta'] );
		$this->assertNotSame( $items['socios_pendientes_pago']['url'], $items['socios_pendientes_documentacion']['url'] );
	}

	public function test_sin_permiso_no_aporta_cifras(): void {
		$GLOBALS['_test_caps'] = array( 'gestionar_miembros' => false );

		$items = Admin_Dashboard::anunciar_pendientes( array( 'otro' => array( 'texto' => 'x', 'cuenta' => 1, 'url' => '/' ) ) );

		$this->assertArrayNotHasKey( 'socios_pendientes_pago', $items );
		$this->assertArrayNotHasKey( 'socios_pendientes_documentacion', $items );
		$this->assertArrayHasKey( 'otro', $items, 'lo de los demás se respeta' );
	}
}
