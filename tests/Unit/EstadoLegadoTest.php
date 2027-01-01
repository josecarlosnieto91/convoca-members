<?php
/**
 * Fichas con estado legado `pendiente` (members#228).
 *
 * El censo trae fichas con `_convoca_estado_miembro = 'pendiente'`, fuera de `Estados::STATES`: el
 * desplegable «Cambiar estado» salía vacío y el cambio respondía «Estado no válido.». Se normaliza
 * al leer (ficha, insignia, cambio) y la migración 2.16.62 deja el censo limpio.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_Page;
use Convoca\Members\Estados;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/admin/class-admin-page.php';

final class EstadoLegadoTest extends TestCase {

	private array $previo = array();

	protected function setUp(): void {
		\Convoca\Core\Logger::clear();
		\Convoca\Core\Utils::clear_fired();
		$this->previo = array(
			'posts'     => $GLOBALS['_wp_stores']['posts'] ?? array(),
			'post_meta' => $GLOBALS['_wp_stores']['post_meta'] ?? array(),
			'options'   => $GLOBALS['_wp_stores']['options'] ?? array(),
		);
		$GLOBALS['_wp_stores']['posts']     = array();
		$GLOBALS['_wp_stores']['post_meta'] = array();
		$GLOBALS['_wp_stores']['options']   = array();
		$GLOBALS['_wp_stores']['user_meta'] = array();
		$GLOBALS['_test_caps']              = array( 'gestionar_miembros' => true, 'edit_post' => true );
	}

	protected function tearDown(): void {
		$GLOBALS['_wp_stores']['posts']     = $this->previo['posts'];
		$GLOBALS['_wp_stores']['post_meta'] = $this->previo['post_meta'];
		$GLOBALS['_wp_stores']['options']   = $this->previo['options'];
		$GLOBALS['_test_caps']              = array();
	}

	private function ficha( int $id, string $estado ): void {
		$post              = new \WP_Post();
		$post->ID          = $id;
		$post->post_type   = 'miembro';
		$post->post_status = 'publish';
		$post->post_title  = 'Carmen Rodríguez';
		$post->post_date   = '2026-01-10 09:00:00';

		$GLOBALS['_wp_stores']['posts'][ $id ]     = $post;
		$GLOBALS['_wp_stores']['post_meta'][ $id ] = array( '_convoca_estado_miembro' => $estado );
	}

	public function test_el_legado_se_normaliza_al_estado_valido(): void {
		$this->assertSame( 'pendiente_documentacion', Estados::normalizar( 'pendiente' ) );
		$this->assertSame( 'activo', Estados::normalizar( 'activo' ), 'un estado válido no se toca' );
		$this->assertTrue( in_array( Estados::normalizar( 'pendiente' ), Estados::STATES, true ) );
	}

	public function test_la_insignia_del_legado_sale_con_etiqueta_y_color(): void {
		$html = Estados::badge_html( 'pendiente' );

		$this->assertStringContainsString( 'convoca-badge--pending', $html );
		$this->assertStringContainsString( 'Pendiente documentación', $html );
	}

	public function test_la_categoria_cuenta_el_legado_como_pendiente(): void {
		$this->assertSame( 'pendiente', Estados::categoria( 'pendiente' ) );
		$this->assertSame( 'pendiente', Estados::categoria( 'pendiente_documentacion' ) );
		$this->assertSame( 'pendiente', Estados::categoria( 'pendiente_pago' ) );
		$this->assertSame( 'activo', Estados::categoria( 'activo' ) );
		$this->assertSame( 'baja', Estados::categoria( 'baja' ) );
	}

	public function test_cambiar_el_estado_de_una_ficha_legada_funciona(): void {
		$this->ficha( 517, 'pendiente' );

		$resultado = Estados::change( 517, 'activo', 'Alta manual' );

		$this->assertTrue( $resultado, 'cambiar el estado de una ficha legada no debe dar error' );
		$this->assertSame( 'activo', get_post_meta( 517, '_convoca_estado_miembro', true ) );
	}

	public function test_pasar_el_legado_a_su_estado_equivalente_lo_regulariza(): void {
		$this->ficha( 518, 'pendiente' );

		$resultado = Estados::change( 518, 'pendiente_documentacion' );

		$this->assertTrue( $resultado, 'el equivalente válido no es «Estado no válido»' );
		$this->assertSame( 'pendiente_documentacion', get_post_meta( 518, '_convoca_estado_miembro', true ) );
	}

	public function test_la_ficha_legada_ofrece_transiciones_en_el_desplegable(): void {
		$this->ficha( 517, 'pendiente' );

		$pagina = new Admin_Page();
		$metodo = new \ReflectionMethod( Admin_Page::class, 'render_detail' );
		ob_start();
		$metodo->invoke( $pagina, 517 );
		$html = (string) ob_get_clean();

		$this->assertStringNotContainsString( 'convoca-badge">pendiente<', $html, 'la insignia ya no sale en crudo' );
		$this->assertMatchesRegularExpression( '/<select[^>]*name="nuevo_estado"[^>]*>\s*<option value="pendiente_pago"/s', $html, 'el desplegable ofrece las transiciones del estado pendiente' );
		$this->assertStringContainsString( 'value="activo"', $html );
	}
}
