<?php
/**
 * Controles de admin con nombre accesible programático (members#230).
 *
 * Estaban sin etiqueta asociada: 84 campos y 12 selects en Planes, 40 en Plantillas de Email, el
 * textarea de Campos Voluntariado, los controles de la ficha, los de Acciones en Voluntarios y el
 * input de fichero de Importar CSV. Lo que se prueba: todo control visible (no hidden/checkbox/radio)
 * tiene `id` con su `<label for>` o un `aria-label`.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_Page;
use Convoca\Members\Admin_Settings;
use Convoca\Members\Admin_Voluntariado;
use Convoca\Members\CPT_Miembro;
use Convoca\Members\Circuito_Voluntariado;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/admin/class-admin-settings.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-admin-page.php';
require_once dirname( __DIR__, 2 ) . '/includes/Admin_Voluntariado.php';
require_once dirname( __DIR__, 2 ) . '/includes/CPT_Miembro.php';
require_once dirname( __DIR__, 2 ) . '/includes/Email_Manager.php';

final class EtiquetasFormulariosAdminTest extends TestCase {

	private array $previo = array();

	protected function setUp(): void {
		$this->previo = array(
			'options'   => $GLOBALS['_wp_stores']['options'] ?? array(),
			'post_meta' => $GLOBALS['_wp_stores']['post_meta'] ?? array(),
			'posts'     => $GLOBALS['_wp_stores']['posts'] ?? array(),
		);
		$GLOBALS['_wp_stores']['options']   = array();
		$GLOBALS['_test_caps']              = array( 'gestionar_miembros' => true, 'edit_post' => true, 'manage_options' => true );
		$_POST                              = array();
		$_GET                               = array();
	}

	protected function tearDown(): void {
		$GLOBALS['_wp_stores']['options']   = $this->previo['options'];
		$GLOBALS['_wp_stores']['post_meta'] = $this->previo['post_meta'];
		$GLOBALS['_wp_stores']['posts']     = $this->previo['posts'];
		unset( $GLOBALS['_test_caps'] );
	}

	/**
	 * Controles visibles sin nombre accesible programático.
	 *
	 * @return array<int, string> Fragmentos HTML de los controles sin etiqueta.
	 */
	private function sinEtiqueta( string $html ): array {
		$html = (string) preg_replace( '/<template\b.*?<\/template>/is', '', $html );
		$ids  = array();
		if ( preg_match_all( '/<label[^>]*\bfor=["\']([^"\']+)["\']/i', $html, $lf ) ) {
			$ids = array_flip( $lf[1] );
		}
		$sin = array();
		if ( preg_match_all( '/<(input|select|textarea)\b([^>]*)>/i', $html, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $tag ) {
				$attrs = $tag[2];
				if ( preg_match( '/type\s*=\s*["\']?(hidden|checkbox|radio|submit|button|color)/i', $attrs ) ) {
					continue;
				}
				if ( preg_match( '/\baria-label(?:ledby)?\s*=/i', $attrs ) ) {
					continue;
				}
				if ( preg_match( '/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $id ) && isset( $ids[ $id[1] ] ) ) {
					continue;
				}
				$sin[] = $tag[0];
			}
		}
		return $sin;
	}

	public function test_los_campos_de_la_tarjeta_de_plan_tienen_etiqueta(): void {
		$ajustes = ( new \ReflectionClass( Admin_Settings::class ) )->newInstanceWithoutConstructor();
		$metodo  = new \ReflectionMethod( Admin_Settings::class, 'render_single_plan_card' );

		ob_start();
		$metodo->invoke( $ajustes, 'bronze', CPT_Miembro::DEFAULT_PLANS['bronze'] );
		$html = (string) ob_get_clean();

		$sin = $this->sinEtiqueta( $html );
		$this->assertSame( array(), $sin, "Controles sin etiqueta en la tarjeta de plan:\n" . implode( "\n", $sin ) );
	}

	public function test_las_plantillas_de_email_tienen_etiqueta(): void {
		$ajustes = ( new \ReflectionClass( Admin_Settings::class ) )->newInstanceWithoutConstructor();
		$metodo  = new \ReflectionMethod( Admin_Settings::class, 'render_emails_tab' );

		ob_start();
		$metodo->invoke( $ajustes );
		$html = (string) ob_get_clean();

		$sin = $this->sinEtiqueta( $html );
		$this->assertSame( array(), $sin, "Controles sin etiqueta en Plantillas de Email:\n" . implode( "\n", $sin ) );
	}

	public function test_los_campos_de_voluntariado_tienen_etiqueta(): void {
		$ajustes = ( new \ReflectionClass( Admin_Settings::class ) )->newInstanceWithoutConstructor();
		$metodo  = new \ReflectionMethod( Admin_Settings::class, 'render_volunteers_tab' );

		$GLOBALS['_wp_stores']['options']['convoca_volunteer_fields'] = array(
			array(
				'name'     => 'alergias',
				'label'    => 'Alergias',
				'type'     => 'text',
				'required' => false,
				'options'  => '',
			),
		);

		ob_start();
		$metodo->invoke( $ajustes );
		$html = (string) ob_get_clean();

		$sin = $this->sinEtiqueta( $html );
		$this->assertSame( array(), $sin, "Controles sin etiqueta en Campos Voluntariado:\n" . implode( "\n", $sin ) );
	}

	public function test_la_tarjeta_de_cambio_de_estado_tiene_etiquetas(): void {
		$post              = new \WP_Post();
		$post->ID          = 517;
		$post->post_type   = 'miembro';
		$post->post_status = 'publish';
		$post->post_title  = 'María Fernández';
		$post->post_date   = '2026-01-10 09:00:00';
		$GLOBALS['_wp_stores']['posts'][517]     = $post;
		$GLOBALS['_wp_stores']['post_meta'][517] = array( '_convoca_estado_miembro' => 'activo' );

		$pagina = new Admin_Page();
		$metodo = new \ReflectionMethod( Admin_Page::class, 'render_detail' );
		ob_start();
		$metodo->invoke( $pagina, 517 );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'for="conv-new-state"', $html );
		$this->assertStringContainsString( 'id="conv-new-state"', $html );
		$this->assertStringContainsString( 'for="conv-state-nota"', $html );
		$this->assertStringContainsString( 'id="conv-state-nota"', $html );
		$this->assertSame( array(), $this->sinEtiqueta( $html ) );
	}

	public function test_las_acciones_del_circuito_tienen_nombre_accesible(): void {
		$persona = array(
			'estado'    => Circuito_Voluntariado::ESTADO_ACTIVO,
			'ficha'     => 33,
			'nombre'    => 'Ada Lovelace',
			'email'     => 'ada@example.test',
			'monitor'   => false,
			'pendiente' => false,
		);
		$causas  = Circuito_Voluntariado::causas();

		$metodo = new \ReflectionMethod( Admin_Voluntariado::class, 'acciones_de' );
		$html   = (string) $metodo->invoke( null, $persona, $causas );

		$sin = $this->sinEtiqueta( $html );
		$this->assertSame( array(), $sin, "Controles sin nombre accesible en Acciones:\n" . implode( "\n", $sin ) );
		$this->assertStringContainsString( 'aria-label="Causa de la baja de Ada Lovelace"', $html );
	}

	public function test_el_input_de_fichero_del_importador_tiene_etiqueta(): void {
		$fuente = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-import-csv.php' );

		$this->assertStringContainsString( 'for="conv-csv-file"', $fuente );
		$this->assertStringContainsString( 'id="conv-csv-file"', $fuente );
	}
}
