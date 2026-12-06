<?php
/**
 * El editor de horas solo toca registros de horas.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Hours_Manager;
use PHPUnit\Framework\TestCase;

/**
 * Auditoría 2026-12 (members#183): con `gestionar_miembros` bastaba mandar `id=<cualquier post>`
 * para convertir una página, una ficha o un pago en `registro_hora` y perder su contenido.
 */
class HorasSoloRegistrosTest extends TestCase {

	/**
	 * Arnés limpio.
	 */
	protected function setUp(): void {
		$GLOBALS['_wp_stores'] = array(
			'options'    => array(),
			'post_meta'  => array(),
			'transients' => array(),
			'posts'      => array(),
		);
		$GLOBALS['_test_posts'] = array();
	}

	/**
	 * Un ID que no es un registro de horas se rechaza.
	 */
	public function test_no_convierte_una_pagina_en_registro_de_horas(): void {
		$pagina              = new \stdClass();
		$pagina->ID          = 42;
		$pagina->post_type   = 'page';
		$pagina->post_status = 'publish';

		$proyecto              = new \stdClass();
		$proyecto->ID          = 3;
		$proyecto->post_type   = 'proyecto';
		$proyecto->post_status = 'publish';

		$GLOBALS['_wp_stores']['posts'][42] = $pagina;
		$GLOBALS['_test_posts'][42]         = $pagina;
		$GLOBALS['_wp_stores']['posts'][3]  = $proyecto;
		$GLOBALS['_test_posts'][3]          = $proyecto;

		$resultado = Hours_Manager::save_hours_record(
			array(
				'id'          => 42,
				'miembro_id'  => 7,
				'fecha'       => '2026-12-01',
				'horas'       => 2,
				'proyecto_id' => 3,
				'tareas'      => 'Reparto de carteles',
			),
			true
		);

		$this->assertInstanceOf( \WP_Error::class, $resultado );
		$this->assertSame( 'convoca_horas_registro_invalido', $resultado->get_error_code() );
		$this->assertSame( 'page', $GLOBALS['_wp_stores']['posts'][42]->post_type, 'la página sigue siendo una página' );
	}

	/**
	 * Un ID que no existe tampoco se toma por un alta.
	 */
	public function test_un_id_inexistente_no_crea_nada(): void {
		$proyecto              = new \stdClass();
		$proyecto->ID          = 3;
		$proyecto->post_type   = 'proyecto';
		$proyecto->post_status = 'publish';
		$GLOBALS['_wp_stores']['posts'][3] = $proyecto;
		$GLOBALS['_test_posts'][3]         = $proyecto;

		$resultado = Hours_Manager::save_hours_record(
			array(
				'id'          => 999,
				'miembro_id'  => 7,
				'fecha'       => '2026-12-01',
				'horas'       => 2,
				'proyecto_id' => 3,
				'tareas'      => 'Reparto de carteles',
			),
			true
		);

		$this->assertInstanceOf( \WP_Error::class, $resultado );
		$this->assertSame( 'convoca_horas_registro_invalido', $resultado->get_error_code() );
	}
}
