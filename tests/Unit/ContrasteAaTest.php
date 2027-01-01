<?php
/**
 * Contraste AA (≥ 4,5:1) en los elementos con texto que se midieron por debajo (members#233).
 *
 * El caso extremo era el botón «Descargar plantilla CSV» (azul sobre ámbar, 1,05:1). Aquí se
 * comprueban los pares que define Miembros (y sus variantes locales de los de Core) calculando el
 * contraste WCAG con los colores literales de la hoja o del HTML.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class ContrasteAaTest extends TestCase {

	private function adminCss(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/convoca-members-admin.css' );
	}

	private function publicCss(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/convoca-members-public.css' );
	}

	private function contraste( string $a, string $b ): float {
		$lum = static function ( string $hex ): float {
			$hex = ltrim( $hex, '#' );
			$val = array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
			$lin = array_map(
				static function ( int $c ): float {
					$s = $c / 255;
					return $s <= 0.03928 ? $s / 12.92 : pow( ( $s + 0.055 ) / 1.055, 2.4 );
				},
				$val
			);
			return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
		};
		$la = $lum( $a );
		$lb = $lum( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/** Pares color de texto / fondo declarados en la regla que empieza por `$selector`. */
	private function parDeRegla( string $css, string $selector ): array {
		$patron = '/' . preg_quote( $selector, '/' ) . '[^{}]*\{([^}]*)\}/s';
		$this->assertMatchesRegularExpression( $patron, $css, "No se encuentra la regla {$selector}" );
		preg_match( $patron, $css, $m );
		$cuerpo = $m[1];
		$this->assertMatchesRegularExpression( '/\bcolor\s*:\s*(#[0-9a-fA-F]{6})/', $cuerpo, "Sin color de texto en {$selector}" );
		preg_match( '/\bcolor\s*:\s*(#[0-9a-fA-F]{6})/', $cuerpo, $c );
		preg_match( '/\bbackground(?:-color)?\s*:\s*(#[0-9a-fA-F]{6})/', $cuerpo, $b );
		return array( $c[1], $b[1] ?? '#ffffff' );
	}

	public function test_el_enlace_de_whatsapp_del_listado_tiene_contraste(): void {
		$lista = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-list.php' );

		$this->assertStringNotContainsString( '#25D366', $lista, 'el verde WhatsApp sobre blanco da 1,84:1' );
		$this->assertMatchesRegularExpression( '/color:#0a6b32/i', $lista, 'el enlace usa el verde accesible' );
		$this->assertGreaterThanOrEqual( 4.5, $this->contraste( '#0a6b32', '#f6f7f7' ) );
		$this->assertGreaterThanOrEqual( 4.5, $this->contraste( '#0a6b32', '#ffffff' ) );
	}

	public function test_la_insignia_pendiente_tiene_contraste(): void {
		$css = $this->adminCss();

		list( $texto, $fondo ) = $this->parDeRegla( $css, '.conv-members-page .convoca-badge--pending' );
		$this->assertGreaterThanOrEqual( 4.5, $this->contraste( $texto, $fondo ), "badge pendiente {$texto} sobre {$fondo}" );
	}

	public function test_el_boton_secundario_tiene_contraste(): void {
		$css = $this->adminCss();

		list( $texto, $fondo ) = $this->parDeRegla( $css, '.convoca-btn.convoca-btn-secondary' );
		$this->assertGreaterThanOrEqual( 4.5, $this->contraste( $texto, $fondo ), "botón secundario {$texto} sobre {$fondo}" );
	}

	public function test_el_escritorio_tiene_contraste_en_etiquetas_y_enlaces(): void {
		$dashboard = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-dashboard.php' );

		$this->assertStringNotContainsString( 'color: #6c757d', $dashboard, 'la etiqueta de estadística daba 4,44:1' );
		$this->assertMatchesRegularExpression( '/\.conv-dash-stat__label\s*\{[^}]*color:\s*(#[0-9a-fA-F]{6})/', $dashboard );
		preg_match( '/\.conv-dash-stat__label\s*\{[^}]*color:\s*(#[0-9a-fA-F]{6})/', $dashboard, $m );
		$this->assertGreaterThanOrEqual( 4.5, $this->contraste( $m[1], '#f8f9fa' ) );

		$this->assertMatchesRegularExpression( '/\.conv-alert--error\s+a\s*\{[^}]*color:\s*(#[0-9a-fA-F]{6})/', $dashboard, 'falta la variante local del enlace del aviso de error' );
		preg_match( '/\.conv-alert--error\s+a\s*\{[^}]*color:\s*(#[0-9a-fA-F]{6})/', $dashboard, $m2 );
		$this->assertGreaterThanOrEqual( 4.5, $this->contraste( $m2[1], '#f8d7da' ) );
	}

	public function test_el_codigo_del_plan_no_va_semitransparente(): void {
		$ajustes = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-settings.php' );

		$this->assertStringNotContainsString( 'opacity: 0.5', $ajustes, 'opacity 0.5 sobre el fondo daba 2,93:1' );
		$this->assertStringNotContainsString( 'opacity:0.5', $ajustes );
	}

	public function test_el_mensaje_de_error_del_alta_tiene_contraste(): void {
		$css = $this->publicCss();

		$this->assertMatchesRegularExpression( '/\.convoca-error-msg\s*\{[^}]*color:\s*(#[0-9a-fA-F]{6})/s', $css, 'Miembros define la variante legible de .convoca-error-msg' );
		preg_match( '/\.convoca-error-msg\s*\{[^}]*color:\s*(#[0-9a-fA-F]{6})/s', $css, $m );
		$this->assertGreaterThanOrEqual( 4.5, $this->contraste( $m[1], '#ffffff' ) );
	}
}
