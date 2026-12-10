<?php
/**
 * La URL del área sale de una sola fuente (members#213).
 *
 * Los enlaces de confirmación de correo y teléfono apuntaban a `/mi-cuenta/`, que no existe en todos
 * los sitios (donde el área es `/mi-area/`): el socio verificaba y aterrizaba en un 404. Aquí se
 * acredita que la URL se resuelve por la página real y que el sitio puede fijarla con un filtro.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Mi_Area;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/public/class-mi-area.php';

/**
 * URL del área.
 */
final class AreaUrlTest extends TestCase {

	/**
	 * Estado previo.
	 *
	 * @var array
	 */
	private array $previo = array();

	/**
	 * Filtros previos, para devolverlos tal cual.
	 *
	 * @var array
	 */
	private array $previo_filtros = array();

	/**
	 * Prepara el caso.
	 */
	protected function setUp(): void {
		$this->previo         = $GLOBALS['convoca_test_pages'] ?? array();
		$this->previo_filtros = $GLOBALS['_wp_filters'] ?? array();

		// NO se vacía el registro de filtros: dejaba sin ganchos a las suites siguientes (el mismo
		// fallo que ya mordió en esta casa). Se añade el filtro que haga falta y se restaura al final.
	}

	/**
	 * Limpia.
	 */
	protected function tearDown(): void {
		$GLOBALS['convoca_test_pages'] = $this->previo;
		$GLOBALS['_wp_filters']        = $this->previo_filtros;
	}

	/**
	 * Con la página publicada, la URL es la de esa página.
	 */
	public function test_la_url_es_la_de_la_pagina_del_area(): void {
		$pagina            = new \WP_Post();
		$pagina->ID        = 1204;
		$pagina->post_name = 'mi-area';
		$pagina->post_status = 'publish';

		$GLOBALS['convoca_test_pages']['mi-area'] = $pagina;

		$this->assertSame( (string) get_permalink( $pagina ), Mi_Area::url_area() );
	}

	/**
	 * El sitio puede fijarla con el filtro, que es lo que necesita quien tenga otro slug.
	 */
	public function test_el_filtro_manda(): void {
		add_filter( 'convoca_members_area_url', static fn(): string => 'https://example.com/zona-socios/' );

		$this->assertSame( 'https://example.com/zona-socios/', Mi_Area::url_area() );
	}

	/**
	 * Sin página no se inventa `/mi-cuenta/`: se cae a la portada, que al menos existe.
	 */
	public function test_sin_pagina_no_se_inventa_mi_cuenta(): void {
		$GLOBALS['convoca_test_pages'] = array();

		$url = Mi_Area::url_area();

		$this->assertStringNotContainsString( 'mi-cuenta', $url );
		$this->assertSame( home_url( '/' ), $url );
	}
}
