<?php
/**
 * Voluntarios: cada persona una vez y las etapas vacías en una línea (members#234).
 *
 * Los mismos 20 voluntarios salían en la tabla del circuito y otra vez en «Voluntarios Activos»,
 * y tres etapas vacías encadenaban tres bloques «Nadie en este paso.».
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_Voluntariado;
use Convoca\Members\Circuito_Voluntariado;
use Convoca\Members\Roles_Miembro;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Roles_Miembro.php';
require_once dirname( __DIR__, 2 ) . '/includes/Circuito_Voluntariado.php';
require_once dirname( __DIR__, 2 ) . '/includes/Admin_Voluntariado.php';

final class VoluntariosSinDuplicadosTest extends TestCase {

	protected function setUp(): void {
		unset( $GLOBALS['_test_posts'], $GLOBALS['_wp_nonces'] );
		$GLOBALS['_wp_stores'] = array(
			'options'    => array(),
			'post_meta'  => array(),
			'transients' => array(),
			'user_meta'  => array(),
			'emails'     => array(),
			'posts'      => array(),
			'usuarios'   => array(),
		);
		$GLOBALS['_test_caps'] = array( 'manage_options' => true );
		$_POST                 = array();
		$_GET                  = array();
		$_REQUEST              = array();
	}

	protected function tearDown(): void {
		unset( $GLOBALS['_wp_stores'], $GLOBALS['_test_posts'], $GLOBALS['_test_caps'] );
		$_POST = $_GET = $_REQUEST = array();
	}

	private function usuario( int $id, string $nombre, array $roles = array() ): void {
		$GLOBALS['_wp_stores']['usuarios'][ $id ] = (object) array(
			'ID'           => $id,
			'display_name' => $nombre,
			'first_name'   => $nombre,
			'user_email'   => strtolower( $nombre ) . '@example.test',
			'roles'        => $roles,
		);
	}

	private function ficha( int $id, array $meta, string $titulo ): void {
		$post                                      = (object) array(
			'ID'           => $id,
			'post_type'    => 'miembro',
			'post_status'  => 'publish',
			'post_title'   => $titulo,
			'post_date'    => '2026-10-01 10:00:00',
			'post_content' => '',
		);
		$GLOBALS['_test_posts'][ $id ]             = $post;
		$GLOBALS['_wp_stores']['posts'][ $id ]     = $post;
		$GLOBALS['_wp_stores']['post_meta'][ $id ] = $meta;
	}

	private function html( callable $fn ): string {
		ob_start();
		$fn();
		return (string) ob_get_clean();
	}

	public function test_un_voluntario_sale_una_sola_vez(): void {
		$this->usuario( 8, 'Ada', array( 'voluntario_aprobado' ) );
		$this->ficha(
			55,
			array(
				Roles_Miembro::META_VOLUNTARIO     => '1',
				Circuito_Voluntariado::META_ESTADO => Circuito_Voluntariado::ESTADO_ACTIVO,
				'_convoca_email'                   => 'ada@example.test',
				'_convoca_user_id'                 => 8,
			),
			'Ada Lovelace'
		);

		$html = $this->html( static fn() => Admin_Voluntariado::render_management() );

		$this->assertSame( 1, substr_count( $html, '<strong>Ada</strong>' ), 'Ada sale una vez en la tabla del circuito' );
		$this->assertStringNotContainsString( 'nonce-convoca_volunteer_revoke_8', $html, 'y no se repite en la tabla de activos' );
		$this->assertStringNotContainsString( 'Ver ficha', $html, 'sin tabla duplicada no hay segundo enlace a la ficha' );
		$this->assertStringContainsString( 'Voluntarios Activos', $html, 'el título se queda, para que la pantalla diga lo mismo' );
		$this->assertStringContainsString( 'Todos los voluntarios activos están ya en el tablero del circuito', $html );
	}

	public function test_las_etapas_vacias_se_resumen_en_una_linea(): void {
		$this->ficha(
			55,
			array(
				Roles_Miembro::META_VOLUNTARIO     => '1',
				Circuito_Voluntariado::META_ESTADO => Circuito_Voluntariado::ESTADO_SOLICITUD,
				'_convoca_email'                   => 'ada@example.test',
			),
			'Ada Lovelace'
		);

		$html = $this->html( static fn() => Admin_Voluntariado::render_circuito() );

		$this->assertSame( 1, substr_count( $html, 'Nadie en este paso' ), 'las tres etapas vacías se dicen en una sola línea' );
		foreach ( Circuito_Voluntariado::pasos() as $etiqueta ) {
			$this->assertStringContainsString( esc_html( $etiqueta ), $html, 'ninguna etapa desaparece de la pantalla' );
		}
	}
}
