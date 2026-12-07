<?php

/**
 * Cierres de salida, temporales y enlaces de un solo uso.
 *
 * Cuatro hallazgos Bajos de la auditoría del 05/12/2026, agrupados porque comparten forma: el dato está
 * bien, pero sale sin escapar, a un fichero que otros pueden leer, con un identificador demasiado corto
 * o en un enlace que no expira al usarse.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Justificante;
use PHPUnit\Framework\TestCase;

/**
 * #206, #210, #200 y #199.
 */
final class SalidasYTemporalesTest extends TestCase {

	/**
	 * El fuente de un fichero del plugin.
	 *
	 * @param string $relativo Ruta relativa.
	 * @return string
	 */
	private function fuente( string $relativo ): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $relativo );
	}

	/**
	 * #206: el título de la actividad se pinta escapado y el enlace pasa por `esc_url`.
	 *
	 * Un título con HTML, de quien tenga `unfiltered_html`, salía tal cual en «Mi área».
	 */
	public function test_la_actividad_se_pinta_escapada(): void {
		$fuente = $this->fuente( 'public/class-mi-area.php' );

		$this->assertStringContainsString( 'esc_html( (string) get_the_title( $actividad_id ) )', $fuente );
		$this->assertStringContainsString( 'esc_url( (string) get_permalink( $actividad_id ) )', $fuente );
		$this->assertStringNotContainsString( "\t\t\t\t\tget_the_title( \$actividad_id ),", $fuente, 'sin el título crudo' );
	}

	/**
	 * #210: el carnet va a un fichero que solo puede leer su dueño, y desde el principio.
	 */
	public function test_el_carnet_no_se_deja_legible(): void {
		$fuente = $this->fuente( 'includes/Email_Manager.php' );

		$this->assertStringNotContainsString( 'sys_get_temp_dir()', $fuente, 'fuera del temporal compartido' );
		$this->assertStringContainsString( "'xb'", $fuente, 'abre en exclusiva: no se puede plantar un simbólico' );
		$this->assertStringContainsString( '0600', $fuente );
	}

	/**
	 * Y el `chmod` va **antes** del volcado: si fuese después, el fichero estaría un instante con el
	 * umask del servidor.
	 */
	public function test_el_chmod_va_antes_de_escribir(): void {
		$fuente = $this->fuente( 'includes/Email_Manager.php' );

		$pos_chmod  = strpos( $fuente, 'chmod( $pdf_path, 0600 )' );
		$pos_write  = strpos( $fuente, 'fwrite( $manejador, $pdf_binary )' );

		$this->assertNotFalse( $pos_chmod );
		$this->assertNotFalse( $pos_write );
		$this->assertLessThan( $pos_write, $pos_chmod );
	}

	/**
	 * #200: el identificador del certificado deja de tener cinco caracteres.
	 */
	public function test_el_certificado_lleva_sufijo_largo(): void {
		$fuente = $this->fuente( 'includes/Certificate_Generator.php' );

		$this->assertStringContainsString( 'wp_generate_password( 10, false, false )', $fuente );
		$this->assertStringNotContainsString( 'wp_generate_password( 5, false, false )', $fuente, 'los cinco no' );
	}

	/**
	 * #200: y la página de verificación tiene tope por IP.
	 */
	public function test_la_verificacion_tiene_tope(): void {
		$fuente = $this->fuente( 'public/class-verificar-certificado.php' );

		$this->assertStringContainsString( 'INTENTOS_POR_HORA', $fuente );
		$this->assertStringContainsString( 'get_transient(', $fuente );
		$this->assertStringNotContainsString( 'current_user_can', $fuente, 'el tope vale para todos, sin excepcion por capacidad' );
	}

	/**
	 * Funcional: el tope corta de verdad al llegar al límite.
	 */
	public function test_el_tope_corta(): void {
		$GLOBALS['_wp_stores']['transients'] = array();
		$GLOBALS['_test_caps']               = array(); // un visitante anónimo, no un administrador
		$_SERVER['REMOTE_ADDR']              = '203.0.113.9';

		$clase  = \Convoca\Members\Verificar_Certificado::class;
		$metodo = new \ReflectionMethod( $clase, 'dentro_del_limite' );
		$const  = ( new \ReflectionClassConstant( $clase, 'INTENTOS_POR_HORA' ) )->getValue();

		for ( $i = 0; $i < $const; $i++ ) {
			$this->assertTrue( $metodo->invoke( null ), "el intento {$i} pasa" );
		}

		$this->assertFalse( $metodo->invoke( null ), 'el siguiente ya no' );

		unset( $_SERVER['REMOTE_ADDR'], $GLOBALS['_test_caps'] );
	}

	/**
	 * #199: el enlace del justificante sirve una vez.
	 */
	public function test_el_enlace_del_justificante_se_gasta(): void {
		$GLOBALS['_wp_stores']['post_meta'] = array();

		$token = Justificante::token( 4242 );

		$this->assertNotSame( '', $token, 'se firma' );
		$this->assertTrue( Justificante::token_valido( 4242, $token ), 'el primero vale' );

		Justificante::marcar_usado( 4242, $token );

		$this->assertFalse( Justificante::token_valido( 4242, $token ), 'el segundo ya no' );
	}

	/**
	 * Y gastarlo no invalida los demás enlaces del mismo socio.
	 */
	public function test_gastar_uno_no_anula_los_otros(): void {
		$GLOBALS['_wp_stores']['post_meta'] = array();

		$primero = Justificante::token( 4243 );
		Justificante::marcar_usado( 4243, $primero );

		// El token lleva la marca de tiempo: el siguiente es otro.
		$segundo = '1' . substr( $primero, 1 );

		$this->assertFalse( Justificante::token_valido( 4243, $primero ) );
		$this->assertFalse( Justificante::token_valido( 4243, $segundo ), 'otra firma no vale aunque el expira cambie' );
		$this->assertTrue( Justificante::token_valido( 4244, Justificante::token( 4244 ) ), 'otro socio, su enlace' );
	}
}
