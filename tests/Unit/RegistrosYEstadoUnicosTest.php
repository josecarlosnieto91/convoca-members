<?php
/**
 * Una sola pantalla de registros y un solo diagnóstico (core#144).
 *
 * Members tenía su propia pantalla de logs —subconjunto de la consolidada, con otro formato de fecha
 * y su propio botón de purga— y un «Estado del Sistema» que repetía comprobaciones. Ahora las dos
 * redirigen y dejan de ocupar hueco en el menú.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Registros y diagnóstico del ecosistema.
 */
final class RegistrosYEstadoUnicosTest extends TestCase {

	/**
	 * Fuente del menú.
	 *
	 * @return string
	 */
	private function menu(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-page.php' );
	}

	/**
	 * Los registros, a la pantalla consolidada con el origen puesto.
	 */
	public function test_los_registros_redirigen_a_la_consolidada(): void {
		$src = $this->menu();

		$this->assertStringContainsString(
			"admin.php?page=conv-logs-central&filter_context=Members",
			$src,
			'al filtro de origen de la pantalla única'
		);
		$this->assertStringNotContainsString( "array( \$this, 'render_logs_page' )", $src, 'ya no se pinta la pantalla propia' );
	}

	/**
	 * El diagnóstico, al consolidado de Core.
	 */
	public function test_el_estado_redirige_a_la_salud_del_sistema(): void {
		$src = $this->menu();

		$this->assertStringContainsString( "admin.php?page=convoca-core", $src, 'al diagnóstico consolidado' );
		$this->assertStringNotContainsString( 'Admin_Status::render_page()', $src, 'sin segunda pantalla de salud' );
	}

	/**
	 * Y ninguna de las dos ocupa una entrada de menú: así no hay dos «Registros» con el mismo nombre.
	 */
	public function test_no_ocupan_entrada_de_menu(): void {
		$src = $this->menu();

		foreach ( array( 'conv-members-logs', 'conv-members-status' ) as $slug ) {
			$this->assertStringContainsString( "'{$slug}' === \$pagina", $src, "{$slug} se intercepta para redirigir" );
			$this->assertStringNotContainsString( "'{$slug}',", $src, "{$slug} no se registra como página de menú" );
		}
	}
}
