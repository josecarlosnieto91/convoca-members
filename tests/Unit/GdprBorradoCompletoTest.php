<?php
/**
 * El borrado GDPR deja la ficha de baja, corta el acceso y no deja restos personales.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\GDPR_Tools;
use Convoca\Members\Member_Auth;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Member_Auth.php';
require_once dirname( __DIR__, 2 ) . '/includes/GDPR_Tools.php';

/**
 * Borrado completo de la ficha y de la cuenta enlazada.
 */
final class GdprBorradoCompletoTest extends TestCase {

	/**
	 * Prepara el caso.
	 */
	protected function setUp(): void {
		unset( $GLOBALS['_wp_stores'], $GLOBALS['_test_posts'], $GLOBALS['_wp_actions'], $_COOKIE['convoca_member_session'] );

		$GLOBALS['_wp_stores'] = array(
			'options'              => array(),
			'post_meta'            => array(),
			'transients'           => array(),
			'user_meta'            => array(),
			'emails'               => array(),
			'posts'                => array(),
			'usuarios'             => array(),
			'deleted_posts'        => array(),
			'deleted_attachments'  => array(),
		);
		$GLOBALS['_test_posts'] = array();
		$GLOBALS['_wp_actions'] = array();
	}

	/**
	 * Deja el arnés como estaba.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['_wp_stores'], $GLOBALS['_test_posts'], $GLOBALS['_wp_actions'], $_COOKIE['convoca_member_session'] );
	}

	/**
	 * Una ficha activa con datos personales de todo tipo y su usuario enlazado.
	 */
	private function socio_con_usuario(): void {
		$ficha = (object) array(
			'ID'           => 55,
			'post_type'    => 'miembro',
			'post_status'  => 'publish',
			'post_title'   => 'Ada Lovelace',
			'post_date'    => '2026-01-01 10:00:00',
			'post_content' => '',
		);
		$GLOBALS['_test_posts'][55]                     = $ficha;
		$GLOBALS['_wp_stores']['posts'][55]             = $ficha;
		$GLOBALS['_wp_stores']['post_meta'][55]         = array(
			'_convoca_nombre'                 => 'Ada Lovelace',
			'_convoca_apellidos'              => 'Lovelace',
			'_convoca_email'                  => 'ada@example.test',
			'_convoca_telefono'               => '600000000',
			'_convoca_dni'                    => '00000000T',
			'_convoca_dni_idx'                => 'indice-ciego',
			'_convoca_direccion'              => 'Calle de prueba 1',
			'_convoca_tutor_nombre'           => 'Tutor de prueba',
			'_convoca_tutor_dni'              => '11111111H',
			'_convoca_voluntario_direccion'   => 'Calle de prueba 2',
			'_convoca_shifts_direccion'       => 'Calle de prueba 3',
			'_convoca_factura_direccion'      => 'Calle de prueba 4',
			'_convoca_voluntario_tutor_nombre' => 'Tutor de prueba 2',
			'_convoca_voluntario_tutor_dni'   => '22222222J',
			'_convoca_notas'                  => 'Nota personal',
			'_convoca_observaciones'          => 'Observación personal',
			'_convoca_consent_ip'             => '10.0.0.1',
			'_convoca_consent_text'           => 'Consentimiento de prueba',
			'_convoca_email_token'            => 'token-email',
			'_convoca_telefono_token'         => 'token-telefono',
			'_convoca_historial'              => array( array( 'nota' => 'dato personal' ) ),
			'_convoca_voluntariado_respuestas' => array( '¿Por qué?' => 'Porque sí' ),
			'_convoca_estado_miembro'         => 'activo',
			'_convoca_user_id'                => 7,
		);
		$GLOBALS['_wp_stores']['usuarios'][7] = (object) array(
			'ID'         => 7,
			'user_login' => 'ada',
			'user_email' => 'ada@example.test',
			'roles'      => array( 'socio' ),
		);
		$GLOBALS['_wp_stores']['user_meta'][7] = array(
			'_convoca_member_id' => 55,
			'_convoca_email'     => 'ada@example.test',
			'_convoca_dni'       => '00000000T',
			'_convoca_dni_idx'   => 'indice-ciego',
			'_convoca_telefono'  => '600000000',
		);

		$GLOBALS['_wp_stores']['transients']['convoca_member_session_testigo'] = array(
			'id'           => 55,
			'wp_user_id'   => 7,
			'last_renewal' => time(),
		);
		$_COOKIE['convoca_member_session'] = 'testigo';
	}

	/**
	 * Tras la supresión la ficha está de baja, no queda vínculo con la cuenta y no hay sesión.
	 */
	public function test_la_supresion_deja_baja_y_corta_el_acceso(): void {
		$this->socio_con_usuario();
		$this->assertTrue( Member_Auth::is_authenticated(), 'la premisa: la socia puede entrar antes de borrarse' );

		GDPR_Tools::erase_personal_data( 'ada@example.test' );

		$this->assertSame( 'baja', (string) get_post_meta( 55, '_convoca_estado_miembro', true ), 'la ficha queda de baja de verdad' );
		$this->assertSame( '', (string) get_post_meta( 55, '_convoca_user_id', true ), 'la ficha deja de apuntar al usuario' );
		$this->assertSame( '', (string) get_user_meta( 7, '_convoca_member_id', true ), 'el usuario deja de apuntar a la ficha' );
		$this->assertFalse( Member_Auth::is_authenticated(), 'tras la supresión no queda acceso a Mi Área' );
	}

	/**
	 * No sobreviven datos personales de la ficha ni de terceros, ni índices o tokens.
	 */
	public function test_no_sobreviven_datos_personales_ni_indices(): void {
		$this->socio_con_usuario();

		GDPR_Tools::erase_personal_data( 'ada@example.test' );

		foreach ( array(
			'_convoca_tutor_nombre',
			'_convoca_tutor_dni',
			'_convoca_voluntario_direccion',
			'_convoca_shifts_direccion',
			'_convoca_factura_direccion',
			'_convoca_voluntario_tutor_nombre',
			'_convoca_voluntario_tutor_dni',
			'_convoca_notas',
			'_convoca_observaciones',
			'_convoca_consent_ip',
			'_convoca_consent_text',
		) as $campo ) {
			$this->assertSame( '[Eliminado]', (string) get_post_meta( 55, $campo, true ), "el campo $campo no puede sobrevivir" );
		}

		foreach ( array(
			'_convoca_dni_idx',
			'_convoca_email_token',
			'_convoca_telefono_token',
			'_convoca_historial',
			'_convoca_voluntariado_respuestas',
		) as $campo ) {
			$this->assertArrayNotHasKey( $campo, $GLOBALS['_wp_stores']['post_meta'][55], "el campo $campo se borra del todo" );
		}

		$this->assertSame( '', (string) get_user_meta( 7, '_convoca_dni_idx', true ), 'el índice de DNI del usuario también se borra' );
	}
}
