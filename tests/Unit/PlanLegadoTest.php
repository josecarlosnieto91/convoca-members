<?php
/**
 * Fichas con plan legado `plata`/`oro` (members#231).
 *
 * El editor solo marcaba `selected` con claves del catálogo actual: las 96 fichas con `plata`/`oro`
 * abrían en «— Seleccionar —» y guardar borraba el plan. Se añade alias de compatibilidad
 * (`plata`→`silver`, `oro`→`gold`), migración en 2.16.62, etiqueta única para listado/ficha/editor
 * y el guardado ya no pisa un plan que no reconoce.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_Member_Editor;
use Convoca\Members\Admin_Page;
use Convoca\Members\CPT_Miembro;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/admin/class-admin-member-editor.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-admin-page.php';
require_once dirname( __DIR__, 2 ) . '/includes/CPT_Miembro.php';
require_once dirname( __DIR__, 2 ) . '/includes/Estados.php';
require_once dirname( __DIR__, 2 ) . '/includes/Roles_Miembro.php';

final class PlanLegadoTest extends TestCase {

	private array $previo = array();

	protected function setUp(): void {
		$this->previo = array(
			'posts'     => $GLOBALS['_wp_stores']['posts'] ?? array(),
			'post_meta' => $GLOBALS['_wp_stores']['post_meta'] ?? array(),
			'options'   => $GLOBALS['_wp_stores']['options'] ?? array(),
		);
		$GLOBALS['_wp_stores']['posts']     = array();
		$GLOBALS['_wp_stores']['post_meta'] = array();
		$GLOBALS['_wp_stores']['options']   = array();
		$GLOBALS['_test_caps']              = array( 'gestionar_miembros' => true, 'edit_post' => true, 'manage_options' => true );
		$GLOBALS['_wp_stores']['nonces_validos'] = array( 'nonce-bueno' );
		$GLOBALS['_wp_die_lanza']           = true;
		$_GET                               = array();
		$_POST                              = array();
		$_REQUEST                           = array();
	}

	protected function tearDown(): void {
		$GLOBALS['_wp_stores']['posts']     = $this->previo['posts'];
		$GLOBALS['_wp_stores']['post_meta'] = $this->previo['post_meta'];
		$GLOBALS['_wp_stores']['options']   = $this->previo['options'];
		unset( $GLOBALS['_test_caps'], $GLOBALS['_wp_die_lanza'], $GLOBALS['_wp_stores']['nonces_validos'] );
		$_GET = $_POST = $_REQUEST = array();
	}

	private function ficha( int $id, string $plan, string $estado = 'activo' ): void {
		$post              = new \WP_Post();
		$post->ID          = $id;
		$post->post_type   = 'miembro';
		$post->post_status = 'publish';
		$post->post_title  = 'Socia con plan legado';
		$post->post_date   = '2026-01-10 09:00:00';

		$GLOBALS['_wp_stores']['posts'][ $id ]     = $post;
		$GLOBALS['_wp_stores']['post_meta'][ $id ] = array(
			'_convoca_plan'          => $plan,
			'_convoca_estado_miembro' => $estado,
			'_convoca_email'         => 'socia@example.test',
		);
	}

	public function test_las_claves_legadas_se_traducen_a_las_del_catalogo(): void {
		$this->assertSame( 'silver', CPT_Miembro::normalizar_clave_plan( 'plata' ) );
		$this->assertSame( 'gold', CPT_Miembro::normalizar_clave_plan( 'oro' ) );
		$this->assertSame( 'bronze', CPT_Miembro::normalizar_clave_plan( 'bronze' ), 'una clave válida no se toca' );
	}

	public function test_la_etiqueta_es_la_misma_para_legado_y_valido(): void {
		$plata = CPT_Miembro::get_plan( 'silver' );
		$this->assertNotNull( CPT_Miembro::get_plan( 'plata' ) );
		$this->assertSame( $plata['label'], CPT_Miembro::etiqueta_plan( 'plata' ) );
		$this->assertSame( $plata['label'], CPT_Miembro::etiqueta_plan( 'silver' ) );
		$this->assertSame( '—', CPT_Miembro::etiqueta_plan( '' ) );
	}

	public function test_el_editor_marca_el_plan_legado(): void {
		$this->ficha( 526, 'plata' );
		$_GET = array( 'page' => Admin_Member_Editor::SLUG, 'id' => '526' );

		$editor = new Admin_Member_Editor();
		ob_start();
		$editor->render();
		$html = (string) ob_get_clean();

		$this->assertMatchesRegularExpression(
			'/<option value="silver"[^>]*selected/s',
			$html,
			'el editor tiene que abrir con el plan guardado (alias plata → silver)'
		);
	}

	public function test_la_ficha_muestra_la_etiqueta_del_plan_legado(): void {
		$this->ficha( 526, 'oro' );

		$pagina = new Admin_Page();
		$metodo = new \ReflectionMethod( Admin_Page::class, 'render_detail' );
		ob_start();
		$metodo->invoke( $pagina, 526 );
		$html = (string) ob_get_clean();

		$oro = CPT_Miembro::get_plan( 'gold' )['label'];
		$this->assertStringContainsString( esc_html( $oro ), $html, 'la ficha usa la etiqueta del catálogo, no la clave cruda' );
	}

	/**
	 * Guardar sin tocar el plan no puede cambiar `_convoca_plan` (ni vaciarlo).
	 */
	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_guardar_sin_tocar_el_plan_conserva_la_clave_guardada(): void {
		$GLOBALS['_errlog_tmp'] = sys_get_temp_dir() . '/convoca-plan-test.log';
		ini_set( 'error_log', $GLOBALS['_errlog_tmp'] );

		$id                                   = 526;
		$GLOBALS['_wp_stores']['posts'][ $id ] = (object) array(
			'ID'          => $id,
			'post_type'   => 'miembro',
			'post_status' => 'publish',
			'post_title'  => 'Socia con plan legado',
		);
		$GLOBALS['_wp_stores']['post_meta'][ $id ] = array(
			'_convoca_plan'           => 'plata',
			'_convoca_estado_miembro' => 'activo',
			'_convoca_email'          => 'socia@example.test',
		);
		$GLOBALS['_wp_stores']['transients']     = array();
		$GLOBALS['_wp_stores']['nonces_validos'] = array( 'nonce-bueno' );
		$GLOBALS['_test_caps']                   = array( 'gestionar_miembros' => true, 'manage_options' => true );
		$GLOBALS['_test_user_id']                = 10;
		$GLOBALS['_wp_die_lanza']                = true;

		$_POST = $_REQUEST = array(
			'_convoca_nonce'          => 'nonce-bueno',
			'post_id'                 => (string) $id,
			'convoca_nombre'          => 'Socia con plan legado',
			'convoca_email'           => 'socia@example.test',
			'convoca_telefono'        => '600000001',
			'convoca_plan'            => 'silver',
			'convoca_estado_miembro'  => 'activo',
		);

		$editor = ( new \ReflectionClass( Admin_Member_Editor::class ) )->newInstanceWithoutConstructor();
		try {
			$editor->handle_save();
		} catch ( \Throwable $e ) {
			if ( false === strpos( $e->getMessage(), 'wp_safe_redirect' ) ) {
				throw $e;
			}
		}

		$this->assertSame(
			'plata',
			$GLOBALS['_wp_stores']['post_meta'][ $id ]['_convoca_plan'],
			'guardar sin cambiar de plan no reescribe ni borra la clave guardada'
		);
	}
}
