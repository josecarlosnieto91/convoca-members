<?php

/**
 * Los POST del panel del socio no se pueden forzar desde otro sitio.
 *
 * La sesión del socio es una cookie **propia** (`convoca_member_session`), así que la comprobación de
 * nonce de WordPress no la ve: `rest_cookie_check_errors` solo mira la cookie de sesión de WP. Con
 * `SameSite=Lax`, un POST desde otro sitio no lleva la cookie — pero desde un subdominio del mismo
 * dominio registrable sí, porque cuenta como same-site (members#197).
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Rest_API;
use PHPUnit\Framework\TestCase;

/**
 * El origen, en los métodos que no son GET.
 */
final class OrigenDeLaPeticionTest extends TestCase {

	/**
	 * Zona limpia.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		unset( $_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_REFERER'] );
		$_SERVER['REQUEST_METHOD'] = 'POST';
	}

	/**
	 * Devuelve el resultado de la comprobación privada.
	 *
	 * @return bool|\WP_Error
	 */
	private function comprobar() {
		$metodo = new \ReflectionMethod( Rest_API::class, 'comprobar_origen' );

		return $metodo->invoke( null );
	}

	/**
	 * Un POST desde otro host no pasa.
	 */
	public function test_desde_otro_host_no_pasa(): void {
		$_SERVER['HTTP_ORIGIN'] = 'https://malo.example.test';

		$r = $this->comprobar();

		$this->assertInstanceOf( \WP_Error::class, $r );
		$this->assertSame( 'origen_ajeno', $r->get_error_code() );
	}

	/**
	 * Un **subdominio** del mismo dominio tampoco: otro origen es otro origen.
	 *
	 * Es el vector concreto del informe: `SameSite=Lax` no distingue subdominios, la comprobación de
	 * origen sí.
	 */
	public function test_desde_un_subdominio_tampoco(): void {
		$host_sitio = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		$_SERVER['HTTP_ORIGIN'] = 'https://malo.' . $host_sitio;

		$r = $this->comprobar();

		$this->assertInstanceOf( \WP_Error::class, $r, 'un subdominio tiene otro origen' );
		$this->assertSame( 'origen_ajeno', $r->get_error_code() );
	}

	/**
	 * Desde este sitio, sí.
	 */
	public function test_desde_el_mismo_host_pasa(): void {
		$_SERVER['HTTP_ORIGIN'] = home_url();

		$this->assertTrue( $this->comprobar() );
	}

	/**
	 * Sin `Origin`, vale el `Referer` del mismo sitio (clientes antiguos no mandan Origin).
	 */
	public function test_el_referer_del_mismo_sitio_vale(): void {
		$_SERVER['HTTP_REFERER'] = home_url() . '/mi-perfil/';

		$this->assertTrue( $this->comprobar() );
	}

	/**
	 * Y sin ninguna de las dos, no se pasa: no saber de dónde viene no es permiso.
	 */
	public function test_sin_origen_no_pasa(): void {
		$r = $this->comprobar();

		$this->assertInstanceOf( \WP_Error::class, $r );
		$this->assertSame( 'origen_ausente', $r->get_error_code() );
	}

	/**
	 * Un GET no se comprueba: no cambia nada y sale en cada carga de página.
	 */
	public function test_un_get_no_se_comprueba(): void {
		$_SERVER['REQUEST_METHOD'] = 'GET';

		$this->assertTrue( $this->comprobar() );
	}

	/**
	 * La puerta de sesión también exige origen propio en los POST, no solo las de socio activo.
	 */
	public function test_check_member_auth_comprueba_el_origen_en_post(): void {
		$GLOBALS['_wp_stores']['transients']['convoca_member_session_testigo'] = array(
			'id'           => 55,
			'wp_user_id'   => 7,
			'last_renewal' => time(),
		);
		$_COOKIE['convoca_member_session'] = 'testigo';
		$_SERVER['HTTP_ORIGIN']            = 'https://malo.example.test';

		$error = Rest_API::check_member_auth();

		$this->assertInstanceOf( \WP_Error::class, $error, 'un POST desde otro sitio no pasa' );
		$this->assertSame( 'origen_ajeno', $error->get_error_code() );

		$_SERVER['REQUEST_METHOD'] = 'GET';
		$this->assertTrue( Rest_API::check_member_auth(), 'un GET no necesita origen' );
	}
}
