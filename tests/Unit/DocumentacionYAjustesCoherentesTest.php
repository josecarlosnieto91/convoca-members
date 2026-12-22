<?php
/**
 * Documentación y ajustes coherentes con el código: requisitos, versión, changelog y puertas PRO.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Certificate_Generator;
use Convoca\Members\Voluntariado_Gamification;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Certificate_Generator.php';
require_once dirname( __DIR__, 2 ) . '/includes/Voluntariado_Gamification.php';

/**
 * Coherencia de la ficha del plugin y puertas de licencia.
 */
final class DocumentacionYAjustesCoherentesTest extends TestCase {

	/**
	 * Raíz del plugin.
	 *
	 * @return string
	 */
	private function raiz(): string {
		return dirname( __DIR__, 2 );
	}

	/**
	 * Deja el arnés limpio.
	 */
	protected function setUp(): void {
		$GLOBALS['_wp_hooks']      = array();
		$GLOBALS['_wp_shortcodes'] = array();
		$GLOBALS['_wp_stores']     = array(
			'options'  => array(),
			'post_meta' => array(),
			'user_meta' => array(),
		);
	}

	/**
	 * Licencia PRO ilimitada para las pruebas de desbloqueo.
	 */
	private function con_licencia(): void {
		$GLOBALS['_wp_stores']['options']['convoca_license'] = array(
			'key'      => 'licencia-de-prueba',
			'status'   => 'active',
			'type'     => 'unlimited',
			'features' => array(),
			'expires'  => '',
		);
	}

	/**
	 * Requisitos, versión y changelog dicen lo mismo en todos los ficheros.
	 */
	public function test_requisitos_version_y_changelog_coherentes(): void {
		$cabecera = (string) file_get_contents( $this->raiz() . '/convoca-members.php' );
		$readme   = (string) file_get_contents( $this->raiz() . '/readme.txt' );
		$readme_m = (string) file_get_contents( $this->raiz() . '/README.md' );

		$this->assertSame( 1, preg_match( '/^\s*\*?\s*Version:\s*([0-9.]+)/mi', $cabecera, $mv ) );
		$this->assertSame( 1, preg_match( '/^Stable tag:\s*([0-9.]+)/mi', $readme, $ms ) );
		$this->assertSame( $mv[1], $ms[1], 'la cabecera y el Stable tag coinciden' );
		$this->assertStringContainsString( '= ' . $mv[1] . ' =', $readme, 'el changelog del readme empieza por la versión estable' );

		$this->assertSame( 1, preg_match( '/^\s*\*?\s*Requires PHP:\s*(\S+)/mi', $cabecera, $mp ) );
		$this->assertSame( '8.2', $mp[1], 'la cabecera exige PHP 8.2' );
		$this->assertStringContainsString( 'Requires PHP: 8.2', $readme );
		$this->assertStringContainsString( 'PHP 8.2+', $readme_m, 'README.md no puede pedir una versión anterior' );
		$this->assertStringNotContainsString( 'PHP 8.1+', $readme_m );

		$this->assertSame( 1, preg_match( '/^\s*\*?\s*Tested up to:\s*(\S+)/mi', $cabecera, $mt ) );
		$this->assertStringContainsString( 'Tested up to: ' . $mt[1], $readme, 'la versión probada coincide con readme.txt' );

		$estado = (string) file_get_contents( $this->raiz() . '/includes/Admin_Status.php' );
		$this->assertMatchesRegularExpression( '/Diagnostico::php\(\s*\'8\.2\'\s*\)/', $estado, 'el diagnóstico comprueba PHP 8.2' );

		foreach ( array( 'README.md', 'readme.txt', 'includes/Email_Verifier.php' ) as $fichero ) {
			$texto = (string) file_get_contents( $this->raiz() . '/' . $fichero );
			$this->assertStringNotContainsString( 'pejemploable', strtolower( $texto ), "texto corrupto en {$fichero}" );
		}
	}

	/**
	 * La gamificación no registra ruta ni shortcode sin licencia.
	 */
	public function test_gamificacion_condicionada_a_licencia(): void {
		Voluntariado_Gamification::init();

		$this->assertEmpty( $GLOBALS['_wp_hooks']['rest_api_init'] ?? array(), 'sin licencia no engancha la ruta' );
		$this->assertArrayNotHasKey( 'convoca_top_voluntarios', $GLOBALS['_wp_shortcodes'], 'ni el shortcode' );

		$this->con_licencia();
		Voluntariado_Gamification::init();

		$this->assertNotEmpty( $GLOBALS['_wp_hooks']['rest_api_init'] ?? array(), 'con licencia sí' );
		$this->assertArrayHasKey( 'convoca_top_voluntarios', $GLOBALS['_wp_shortcodes'], 'y el shortcode' );
	}

	/**
	 * El certificado de voluntariado es PRO: no se sirve ni engancha sin licencia.
	 */
	public function test_certificado_condicionado_a_licencia(): void {
		Certificate_Generator::init();
		$this->assertEmpty( $GLOBALS['_wp_hooks']['convoca_members_hora_aprobada'] ?? array(), 'sin licencia no se engancha' );

		$GLOBALS['_wp_die_lanza'] = true;
		try {
			Certificate_Generator::serve_pdf( 55 );
			$this->fail( 'sin licencia no se sirve el PDF' );
		} catch ( \RuntimeException $e ) {
			$this->assertStringContainsString( 'PRO', $e->getMessage(), 'se explica que requiere licencia PRO' );
		} finally {
			unset( $GLOBALS['_wp_die_lanza'] );
		}

		$this->con_licencia();
		Certificate_Generator::init();
		$this->assertNotEmpty( $GLOBALS['_wp_hooks']['convoca_members_hora_aprobada'] ?? array(), 'con licencia sí' );
	}
}
