<?php
/**
 * Una sola puerta: la sesión de WordPress con ficha vinculada entra en Mi área (members#238).
 *
 * Con la sesión de WordPress abierta y `_convoca_member_id` en el usuario, /mi-area/ seguía pidiendo
 * las credenciales de socio; y con sesión de socio, /mi-perfil/ mandaba a wp-login.php.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Member_Auth;
use Convoca\Members\Mi_Area;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Member_Auth.php';
require_once dirname( __DIR__, 2 ) . '/public/class-mi-area.php';
require_once dirname( __DIR__, 2 ) . '/includes/CPT_Miembro.php';
require_once dirname( __DIR__, 2 ) . '/includes/Estados.php';

final class PuertaUnicaSesionWpTest extends TestCase {

	protected function setUp(): void {
		foreach ( array( '_wp_stores', '_wp_logged_in', '_test_user_id', '_test_caps' ) as $clave ) {
			unset( $GLOBALS[ $clave ] );
		}
		$GLOBALS['_wp_stores'] = array(
			'options'    => array(),
			'post_meta'  => array(),
			'transients' => array(),
			'user_meta'  => array(),
			'posts'      => array(),
			'usuarios'   => array(),
		);
		$GLOBALS['_test_caps'] = array();
		$_COOKIE               = array();
		if ( ! defined( 'CONVOCA_MEMBERS_URL' ) ) {
			define( 'CONVOCA_MEMBERS_URL', 'https://example.test/wp-content/plugins/convoca-members/' );
		}
		if ( ! defined( 'CONVOCA_MEMBERS_VERSION' ) ) {
			define( 'CONVOCA_MEMBERS_VERSION', '2.16.62' );
		}
	}

	protected function tearDown(): void {
		unset( $_COOKIE['convoca_member_session'] );
	}

	private function socio( int $id, string $estado = 'activo', string $email = 'ada@example.test' ): void {
		$post              = new \WP_Post();
		$post->ID          = $id;
		$post->post_type   = 'miembro';
		$post->post_status = 'publish';
		$post->post_title  = 'Ada Lovelace';
		$GLOBALS['_wp_stores']['posts'][ $id ]     = $post;
		$GLOBALS['_wp_stores']['post_meta'][ $id ] = array(
			'_convoca_email'          => $email,
			'_convoca_estado_miembro' => $estado,
		);
	}

	private function usuarioWp( int $user_id, int $member_id ): void {
		$GLOBALS['_wp_logged_in']  = true;
		$GLOBALS['_test_user_id']  = $user_id;
		$GLOBALS['_wp_stores']['usuarios'][ $user_id ] = (object) array(
			'ID'           => $user_id,
			'display_name' => 'Ada',
			'first_name'   => 'Ada',
			'user_email'   => 'ada@example.test',
			'roles'        => array( 'subscriber' ),
		);
		if ( $member_id > 0 ) {
			$GLOBALS['_wp_stores']['user_meta'][ $user_id ]['_convoca_member_id'] = (string) $member_id;
		}
	}

	public function test_con_sesion_de_wordpress_y_ficha_vinculada_se_entra(): void {
		$this->socio( 55 );
		$this->usuarioWp( 7, 55 );

		$this->assertSame( 55, Member_Auth::get_current_member_id(), 'la sesión de WordPress abre la sesión de socio' );
	}

	public function test_la_sesion_de_wordpress_no_abre_la_puerta_a_una_baja(): void {
		$this->socio( 55, 'baja' );
		$this->usuarioWp( 7, 55 );

		$this->assertSame( 0, Member_Auth::get_current_member_id(), 'un socio de baja no entra ni con sesión de WordPress' );
	}

	public function test_sin_ficha_vinculada_no_se_entra(): void {
		$this->usuarioWp( 7, 0 );

		$this->assertSame( 0, Member_Auth::get_current_member_id() );
	}

	public function test_mi_area_pinta_el_panel_y_no_el_formulario_de_acceso(): void {
		$this->socio( 55 );
		$this->usuarioWp( 7, 55 );

		$html = ( new Mi_Area() )->render();

		$this->assertStringContainsString( '¡Hola,', $html );
		$this->assertStringNotContainsString( 'conv-login-form', $html, 'no vuelve a pedir credenciales' );
	}

	public function test_mi_perfil_con_sesion_de_socio_no_manda_a_wp_login(): void {
		$this->socio( 55 );
		set_transient( 'convoca_member_session_testigo', array( 'id' => 55, 'last_renewal' => time() ) );
		$_COOKIE['convoca_member_session'] = 'testigo';

		$html = ( new Mi_Area() )->render_perfil();

		$this->assertStringContainsString( 'Tu condición de socio/a', $html );
		$this->assertStringContainsString( 'badge state-activo', $html );
		$this->assertStringNotContainsString( 'wp-login.php', $html );
		$this->assertStringNotContainsString( 'Inicia sesión', $html );
	}

	public function test_mi_perfil_sin_sesion_lleva_al_acceso_de_mi_area(): void {
		$html = ( new Mi_Area() )->render_perfil();

		$this->assertStringContainsString( 'Iniciar sesión', $html );
		$this->assertStringNotContainsString( 'wp-login.php', $html, 'el enlace lleva al acceso de Mi área, no a wp-login.php' );
		$this->assertStringContainsString( esc_url( Mi_Area::url_area() ), $html );
	}

	public function test_renovar_con_sesion_de_wordpress_no_pide_acceso(): void {
		$this->socio( 55 );
		$this->usuarioWp( 7, 55 );

		$html = ( new Mi_Area() )->render_renovar();

		$this->assertStringContainsString( 'Renovar membresía', $html );
		$this->assertStringNotContainsString( 'Acceder a Mi Área', $html );
	}
}
