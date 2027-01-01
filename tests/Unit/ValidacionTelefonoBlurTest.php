<?php
/**
 * El blur del teléfono del alta usa el validador propio y el banner se va al corregir (members#236).
 *
 * El placeholder sugiere «600 000 000», pero el `blur` llamaba a `conv.validateField` (core, solo
 * 9 dígitos seguidos): marcaba en rojo un teléfono válido con espacios aunque el paso avanzaba.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class ValidacionTelefonoBlurTest extends TestCase {

	private function js(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/js/convoca-members-public.js' );
	}

	public function test_el_blur_del_telefono_normaliza_antes_de_validar(): void {
		$js = $this->js();

		$this->assertMatchesRegularExpression(
			"/'conv-telefono' === input\\.id[\\s\\S]{0,500}telefonoValido\\(input\\.value\\)/",
			$js,
			'el blur del teléfono tiene que usar telefonoValido (normaliza espacios, +34 y guiones)'
		);
	}

	public function test_el_banner_se_oculta_cuando_no_quedan_campos_en_error(): void {
		$js = $this->js();

		$this->assertStringContainsString( 'function ocultarBannerSiLimpio', $js );
		$this->assertMatchesRegularExpression( '/form\\.querySelector\\(\'\\.has-error/', $js );
		$this->assertStringContainsString( 'conv.hideAlert(alert)', $js );
	}
}
