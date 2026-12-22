<?php
/**
 * El DNI del tutor de un menor se cifra en reposo, igual que el del socio.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Datos_Socio;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Datos_Socio.php';

/**
 * Cifrado del tutor.
 */
final class TutorDniCifradoTest extends TestCase {

	/**
	 * Prepara el caso.
	 */
	protected function setUp(): void {
		$GLOBALS['_wp_stores'] = array(
			'options'   => array(),
			'post_meta' => array(),
			'user_meta' => array(),
		);
	}

	/**
	 * El tutor se guarda cifrado y se lee descifrado.
	 */
	public function test_el_dni_del_tutor_se_guarda_cifrado(): void {
		$this->assertContains( 'tutor_dni', Datos_Socio::CAMPOS_CIFRADOS, 'la migración CLI se guía por esta lista' );

		Datos_Socio::guardar_meta( 55, 'tutor_dni', '00000000T' );
		Datos_Socio::guardar_meta( 55, 'tutor_nombre', 'Tutor de prueba' );

		$guardado_dni    = (string) get_post_meta( 55, '_convoca_tutor_dni', true );
		$guardado_nombre = (string) get_post_meta( 55, '_convoca_tutor_nombre', true );

		$this->assertStringStartsWith( 'enc:v1:', $guardado_dni, 'el DNI del tutor no puede quedar en claro' );
		$this->assertStringStartsWith( 'enc:v1:', $guardado_nombre, 'ni el nombre del tutor' );
		$this->assertSame( '00000000T', Datos_Socio::leer_meta( 55, 'tutor_dni' ), 'se lee descifrado' );
	}
}
