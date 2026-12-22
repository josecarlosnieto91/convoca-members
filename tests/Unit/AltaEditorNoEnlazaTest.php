<?php
/**
 * El alta anónima no enlaza cuentas con roles de gestión aunque no tengan manage_options.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Process_Member;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Process_Member.php';
require_once dirname( __DIR__, 2 ) . '/includes/Datos_Socio.php';
require_once dirname( __DIR__, 2 ) . '/includes/Admin_Voluntariado.php';

/**
 * Enlace de cuentas de gestión.
 */
final class AltaEditorNoEnlazaTest extends TestCase {

	/**
	 * Prepara el caso.
	 */
	protected function setUp(): void {
		unset( $GLOBALS['_wp_stores'], $GLOBALS['_test_user_caps'] );
		$GLOBALS['_wp_stores'] = array(
			'options'   => array(),
			'post_meta' => array(),
			'user_meta' => array(),
			'posts'     => array(),
			'usuarios'  => array(),
		);
		$GLOBALS['_test_user_caps'] = array();
	}

	/**
	 * Un editor con el correo de la ficha no se enlaza.
	 */
	public function test_un_editor_no_se_enlaza_al_alta(): void {
		$ficha = (object) array(
			'ID'          => 55,
			'post_type'   => 'miembro',
			'post_status' => 'publish',
			'post_title'  => 'Ada Lovelace',
		);
		$GLOBALS['_wp_stores']['posts'][55]     = $ficha;
		$GLOBALS['_wp_stores']['post_meta'][55] = array(
			'_convoca_email' => 'ada@example.test',
			'_convoca_plan'  => 'socio',
		);
		$GLOBALS['_wp_stores']['usuarios'][9] = (object) array(
			'ID'         => 9,
			'user_login' => 'ada',
			'user_email' => 'ada@example.test',
			'roles'      => array( 'editor' ),
		);
		$GLOBALS['_test_user_caps'][9] = array(
			'manage_options' => false,
			'edit_posts'     => true,
			'edit_users'     => false,
		);

		$resultado = Process_Member::ensure_wp_user( 55 );

		$this->assertSame( 0, $resultado['user_id'], 'una cuenta de gestión no se enlaza por correo' );
		$this->assertSame( 0, (int) get_user_meta( 9, '_convoca_member_id', true ), 'el editor no queda apuntando a la ficha' );
		$this->assertNotSame( '', (string) get_post_meta( 55, '_convoca_incidencia_cuenta', true ), 'queda la incidencia para enlazar a mano' );
	}
}
