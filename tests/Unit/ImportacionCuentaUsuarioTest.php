<?php
/**
 * La importación CSV deja al socio con cuenta de WordPress enlazada.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_Import_CSV;
use Convoca\Members\Email_Manager;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/admin/class-admin-import-csv.php';
require_once dirname( __DIR__, 2 ) . '/includes/CPT_Miembro.php';
require_once dirname( __DIR__, 2 ) . '/includes/Email_Manager.php';

/**
 * Cuenta de WordPress al importar.
 */
final class ImportacionCuentaUsuarioTest extends TestCase {

	/**
	 * Importador.
	 *
	 * @var Admin_Import_CSV
	 */
	private Admin_Import_CSV $importador;

	/**
	 * Prepara el caso.
	 */
	protected function setUp(): void {
		$GLOBALS['_wp_stores']       = array(
			'options'    => array(),
			'post_meta'  => array(),
			'user_meta'  => array(),
			'emails'     => array(),
			'posts'      => array(),
			'usuarios'   => array(),
			'transients' => array(),
		);
		$GLOBALS['_wp_actions']     = array();
		$GLOBALS['_wp_stub_next_id'] = 500;
		Email_Manager::install_defaults();

		$this->importador = ( new \ReflectionClass( Admin_Import_CSV::class ) )->newInstanceWithoutConstructor();
	}

	/**
	 * Deja el arnés como estaba.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['_wp_actions'], $GLOBALS['_wp_stub_next_id'] );
	}

	/**
	 * Importar una fila crea/enlaza usuario y emite el aviso canónico.
	 */
	public function test_importar_crea_y_enlaza_la_cuenta(): void {
		$errores = array();
		$m       = new \ReflectionMethod( Admin_Import_CSV::class, 'import_single_row' );
		$post_id = $m->invokeArgs(
			$this->importador,
			array(
				array(
					'nombre' => 'Ada Lovelace',
					'email'  => 'ada@example.test',
				),
				&$errores,
				7,
				true,
				false,
			)
		);

		$this->assertSame( array(), $errores );
		$this->assertIsInt( $post_id );

		$user_id = (int) get_post_meta( $post_id, '_convoca_user_id', true );
		$this->assertGreaterThan( 0, $user_id, 'la ficha importada queda vinculada a una cuenta' );
		$this->assertSame( $post_id, (int) get_user_meta( $user_id, '_convoca_member_id', true ), 'y la cuenta apunta a la ficha' );
		$this->assertNotNull( get_user_by( 'email', 'ada@example.test' ), 'la cuenta existe con el correo importado' );

		$hooks = array_column( (array) $GLOBALS['_wp_actions'], 'hook' );
		$this->assertContains( 'convoca_members_created', $hooks, 'se emite el hook canónico además del legacy' );
		$this->assertContains( 'convoca_member_created', $hooks, 'el legacy sigue saliendo' );
	}
}
