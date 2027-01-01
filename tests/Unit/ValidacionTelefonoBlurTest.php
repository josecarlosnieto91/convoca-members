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
		$this->assertMatchesRegularExpression( '/form\.querySelector\(\'\.has-error/', $js );
		$this->assertStringContainsString( 'conv.hideAlert(alert)', $js );
	}

	/**
	 * Los obligatorios no críticos (#conv-direccion, #conv-municipio) se marcan al pulsar
	 * «Siguiente» y tienen que limpiar su aviso al rellenarse (members#236).
	 *
	 * Antes solo los `criticalSelectors` tenían listener `input`/`blur`: esos dos campos se
	 * quedaban con `.has-error`, el mensaje «Este campo es obligatorio.» y el banner visible.
	 */
	public function test_los_campos_no_criticos_limpian_su_error_al_rellenarse(): void {
		$js = $this->js();

		$this->assertStringContainsString( "form.querySelectorAll('input[required], textarea[required]')", $js );
		$this->assertStringContainsString( 'conAvisoCritico', $js );
		$this->assertMatchesRegularExpression(
			'/conAvisoCritico[\s\S]{0,900}conv\.clearFieldError\(field\);[\s\S]{0,200}removeAttribute\(\'aria-invalid\'\);[\s\S]{0,120}ocultarBannerSiLimpio\(\);/',
			$js,
			'los campos obligatorios no críticos tienen que limpiar el error y el aria-invalid al teclear'
		);
	}
}
