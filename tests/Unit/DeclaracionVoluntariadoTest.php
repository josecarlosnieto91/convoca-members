<?php
/**
 * Registro de voluntariado: la Declaración Responsable se puede leer y la validación es accesible (members#237).
 *
 * Con `convoca_volunteer_legal_text` vacía, la casilla obligatoria «He leído y acepto la Declaración
 * Responsable» no mostraba ni texto ni enlace; y al enviar con errores el JS marcaba `.has-error`
 * pero no `aria-invalid` ni movía el foco.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Form_Voluntariado;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/public/class-form-voluntariado.php';
require_once dirname( __DIR__, 2 ) . '/public/class-mi-area.php';
require_once dirname( __DIR__, 2 ) . '/includes/Identidad.php';

final class DeclaracionVoluntariadoTest extends TestCase {

	private array $previo = array();

	protected function setUp(): void {
		$this->previo = array(
			'options' => $GLOBALS['_wp_stores']['options'] ?? array(),
			'caps'    => $GLOBALS['_test_caps'] ?? array(),
		);
		$GLOBALS['_wp_stores']['options'] = array();
		$GLOBALS['_test_caps']            = array();
		if ( ! defined( 'CONVOCA_MEMBERS_URL' ) ) {
			define( 'CONVOCA_MEMBERS_URL', 'https://example.test/wp-content/plugins/convoca-members/' );
		}
		if ( ! defined( 'CONVOCA_MEMBERS_DIR' ) ) {
			define( 'CONVOCA_MEMBERS_DIR', dirname( __DIR__, 2 ) . '/' );
		}
		if ( ! defined( 'CONVOCA_MEMBERS_VERSION' ) ) {
			define( 'CONVOCA_MEMBERS_VERSION', '2.16.62' );
		}
	}

	protected function tearDown(): void {
		$GLOBALS['_wp_stores']['options'] = $this->previo['options'];
		$GLOBALS['_test_caps']            = $this->previo['caps'];
	}

	private function formulario(): string {
		$form = new Form_Voluntariado();
		return $form->render();
	}

	public function test_con_la_opcion_vacia_la_casilla_remite_a_la_declaracion(): void {
		$html = $this->formulario();

		$this->assertStringContainsString( 'conv-vol-declaracion', $html );
		$this->assertMatchesRegularExpression(
			'/Declaración Responsable[\s\S]{0,1200}(Programa de Voluntariado|texto de la Declaración)/',
			$html,
			'con el texto legal vacío, la casilla tiene que llevar a un texto o enlace legible'
		);
		$this->assertStringContainsString( 'Programa de Voluntariado', $html );
	}

	public function test_no_queda_el_espacio_suelto_antes_del_punto(): void {
		$html = $this->formulario();

		$this->assertDoesNotMatchRegularExpression( '/\s\.\s*\*/', $html, 'la etiqueta llevaba «…Programa de Voluntariado . *»' );
	}

	public function test_el_texto_legal_configurado_se_sigue_pintando(): void {
		$GLOBALS['_wp_stores']['options']['convoca_volunteer_legal_text'] = '<p>Texto legal de la asociación.</p>';

		$html = $this->formulario();

		$this->assertStringContainsString( 'Texto legal de la asociación.', $html );
	}

	public function test_el_envio_con_errores_marca_aria_invalid_y_mueve_el_foco(): void {
		$js = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/convoca-members-public.js' );

		// En el bloque del voluntariado (entre `conv.observeDynamicForms('#conv-vol-wrapper')` y el de utilidades).
		$inicio = strpos( $js, "'#conv-vol-wrapper'" );
		$fin    = strpos( $js, 'Shared utilities' );
		$this->assertNotFalse( $inicio );
		$this->assertNotFalse( $fin );
		$bloque = substr( $js, (int) $inicio, (int) $fin - (int) $inicio );

		$this->assertStringContainsString( "setAttribute('aria-invalid', 'true')", $bloque, 'el envío con errores marca aria-invalid' );
		$this->assertStringContainsString( '.focus(', $bloque, 'y lleva el foco al primer campo con error' );
		$this->assertStringContainsString( 'primerFallo', $bloque );
	}
}
