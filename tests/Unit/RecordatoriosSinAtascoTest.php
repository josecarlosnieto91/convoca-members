<?php
/**
 * Los recordatorios de pago no se atascan en los 50 primeros pendientes antiguos.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Cron_Manager;
use Convoca\Members\Email_Manager;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Cron_Manager.php';
require_once dirname( __DIR__, 2 ) . '/includes/Email_Manager.php';

/**
 * Paginación de recordatorios.
 */
final class RecordatoriosSinAtascoTest extends TestCase {

	/**
	 * Cron.
	 *
	 * @var Cron_Manager
	 */
	private Cron_Manager $cron;

	/**
	 * Prepara el caso.
	 */
	protected function setUp(): void {
		unset( $GLOBALS['_wp_stores'], $GLOBALS['_test_posts'], $GLOBALS['_wp_actions'] );
		$GLOBALS['_wp_stores'] = array(
			'options'    => array(),
			'post_meta'  => array(),
			'transients' => array(),
			'user_meta'  => array(),
			'emails'     => array(),
			'locks'      => array(),
			'posts'      => array(),
		);
		$GLOBALS['_test_posts'] = array();
		Email_Manager::install_defaults();
		$this->cron = ( new \ReflectionClass( Cron_Manager::class ) )->newInstanceWithoutConstructor();
	}

	/**
	 * Limpia.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['_wp_stores'], $GLOBALS['_test_posts'], $GLOBALS['_wp_actions'] );
	}

	/**
	 * Con 50 antiguos ya avisados, el socio 51 recibe su recordatorio.
	 */
	public function test_el_socio_51_recibe_recordatorio(): void {
		for ( $id = 1; $id <= 51; $id++ ) {
			$post = (object) array(
				'ID'            => $id,
				'post_type'     => 'miembro',
				'post_status'   => 'publish',
				'post_title'    => 'Socia ' . $id,
				'post_date'     => gmdate( 'Y-m-d H:i:s', strtotime( '2026-01-01' ) + $id * 60 ),
				'post_modified' => gmdate( 'Y-m-d H:i:s' ),
			);
			$GLOBALS['_test_posts'][ $id ]         = $post;
			$GLOBALS['_wp_stores']['posts'][ $id ] = $post;

			$GLOBALS['_wp_stores']['post_meta'][ $id ] = array(
				'_convoca_estado_miembro'       => 'pendiente_pago',
				'_convoca_fecha_pendiente_pago' => gmdate( 'Y-m-d H:i:s', time() - 5 * DAY_IN_SECONDS ),
				'_convoca_pago_id'              => 700 + $id,
				'_convoca_email'                => 'socia' . $id . '@example.test',
			);
			if ( $id <= 50 ) {
				$GLOBALS['_wp_stores']['post_meta'][ $id ]['_convoca_last_reminder'] = 'ultimo';
			}
		}

		$m = new \ReflectionMethod( Cron_Manager::class, 'process_pending_payments' );
		$m->invoke( $this->cron );

		$this->assertSame(
			'primero',
			(string) ( $GLOBALS['_wp_stores']['post_meta'][51]['_convoca_last_reminder'] ?? '' ),
			'el socio nuevo no queda detrás de 50 últimos avisos'
		);
		$this->assertSame( 'ultimo', (string) $GLOBALS['_wp_stores']['post_meta'][1]['_convoca_last_reminder'], 'los antiguos no se tocan' );
		$this->assertCount( 1, $GLOBALS['_wp_stores']['emails'], 'solo sale el recordatorio del socio 51' );
	}
}
