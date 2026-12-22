<?php
/**
 * El panel de voluntariado solo permite los pasos que tocan según el estado del circuito.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Circuito_Voluntariado;
use Convoca\Members\Rest_API;
use Convoca\Members\Roles_Miembro;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Member_Auth.php';
require_once dirname( __DIR__, 2 ) . '/includes/Roles_Miembro.php';
require_once dirname( __DIR__, 2 ) . '/includes/Circuito_Voluntariado.php';
require_once dirname( __DIR__, 2 ) . '/includes/Rest_API.php';

/**
 * Puertas por estado del circuito de voluntariado.
 */
final class RestApiVoluntariadoPuertasTest extends TestCase {

	/**
	 * API.
	 *
	 * @var Rest_API
	 */
	private Rest_API $api;

	/**
	 * Prepara el caso.
	 */
	protected function setUp(): void {
		unset( $GLOBALS['_wp_stores'], $GLOBALS['_test_posts'], $_COOKIE['convoca_member_session'] );

		$GLOBALS['_wp_stores'] = array(
			'options'    => array(),
			'post_meta'  => array(),
			'transients' => array(),
			'user_meta'  => array(),
			'emails'     => array(),
			'posts'      => array(),
			'usuarios'   => array(),
		);

		$this->api = new Rest_API();
		$this->con_sesion( 55 );
	}

	/**
	 * Deja el arnés como estaba.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['_wp_stores'], $GLOBALS['_test_posts'], $_COOKIE['convoca_member_session'] );
	}

	/**
	 * Abre sesión de socio activo y siembra la ficha.
	 *
	 * @param int $id Socio.
	 */
	private function con_sesion( int $id ): void {
		$testigo = 'testigo-de-prueba';

		$GLOBALS['_wp_stores']['transients'][ 'convoca_member_session_' . $testigo ] = array(
			'id'             => $id,
			'wp_user_id'     => 0,
			'last_renewal'   => time(),
			'pending_cookie' => '',
		);
		$_COOKIE['convoca_member_session'] = $testigo;

		$ficha = (object) array(
			'ID'           => $id,
			'post_type'    => 'miembro',
			'post_status'  => 'publish',
			'post_title'   => 'Ada Lovelace',
			'post_date'    => '2026-01-01 10:00:00',
			'post_content' => '',
		);
		$GLOBALS['_test_posts'][ $id ]         = $ficha;
		$GLOBALS['_wp_stores']['posts'][ $id ] = $ficha;
		$GLOBALS['_wp_stores']['post_meta'][ $id ] = array(
			'_convoca_email'          => 'ada@example.test',
			'_convoca_estado_miembro' => 'activo',
		);
	}

	/**
	 * Envía una acción del panel.
	 *
	 * @param string $accion Acción.
	 * @param array  $params Parámetros.
	 * @return \WP_REST_Response
	 */
	private function enviar( string $accion, array $params = array() ): \WP_REST_Response {
		$req = new \WP_REST_Request();
		$req->set_param( 'accion', $accion );
		foreach ( $params as $clave => $valor ) {
			$req->set_param( $clave, $valor );
		}

		return $this->api->submit_voluntariado( $req );
	}

	/**
	 * Un socio que nunca pidió ser voluntario no puede autoaprobarse con un cuestionario.
	 */
	public function test_cuestionario_sin_entrevista_no_aprueba(): void {
		$respuesta = $this->enviar( 'cuestionario', array( 'respuestas' => array() ) );

		$this->assertSame( 409, $respuesta->get_status(), 'el paso no corresponde al estado actual' );
		$this->assertSame( '', (string) get_post_meta( 55, Roles_Miembro::META_VOLUNTARIO, true ), 'no se hace voluntaria' );
		$this->assertNotSame( Circuito_Voluntariado::ESTADO_ACTIVO, (string) get_post_meta( 55, Circuito_Voluntariado::META_ESTADO, true ) );
	}

	/**
	 * El acuerdo solo se acepta cuando la persona ya está en activo.
	 */
	public function test_acuerdo_sin_estado_activo_se_rechaza(): void {
		$respuesta = $this->enviar( 'acuerdo' );

		$this->assertSame( 409, $respuesta->get_status(), 'no se acepta un acuerdo fuera de activo' );
		$this->assertSame( '', (string) get_post_meta( 55, Circuito_Voluntariado::META_ACUERDO, true ) );
	}

	/**
	 * Pedir la baja tampoco está abierto en cualquier estado.
	 */
	public function test_baja_sin_estado_activo_se_rechaza(): void {
		$respuesta = $this->enviar( 'baja', array( 'motivo' => 'Prueba' ) );

		$this->assertSame( 409, $respuesta->get_status(), 'no se registra la baja fuera de activo' );
		$this->assertSame( '', (string) get_post_meta( 55, Circuito_Voluntariado::META_BAJA_SOLICITADA, true ) );
	}

	/**
	 * Con entrevista citada, el cuestionario sí cierra el paso.
	 */
	public function test_cuestionario_con_entrevista_citada_si_cierra(): void {
		$GLOBALS['_wp_stores']['options']['convoca_members_settings'] = array(
			'entrevista_preguntas' => '¿Por qué quieres colaborar?',
		);
		update_post_meta( 55, Circuito_Voluntariado::META_ESTADO, Circuito_Voluntariado::ESTADO_ENTREVISTA );
		update_post_meta(
			55,
			Circuito_Voluntariado::META_ENTREVISTA,
			array(
				'fecha'  => '2026-12-01',
				'hora'   => '18:00',
				'autor'  => 1,
				'cuando' => '2026-11-25 10:00:00',
			)
		);

		$respuesta = $this->enviar( 'cuestionario', array( 'respuestas' => array( 'Porque quiero ayudar' ) ) );

		$this->assertSame( 200, $respuesta->get_status() );
		$this->assertSame( '1', (string) get_post_meta( 55, Roles_Miembro::META_VOLUNTARIO, true ) );
	}
}
