<?php
/**
 * La renovación automática sin token no repite pago ni correo cada día.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Cron_Manager;
use Convoca\Members\Email_Manager;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/includes/Cron_Manager.php';
require_once dirname( __DIR__, 2 ) . '/includes/Email_Manager.php';
require_once dirname( __DIR__, 2 ) . '/includes/CPT_Miembro.php';

/**
 * Renovación automática sin token almacenado.
 */
final class RenovacionAutomaticaSinTokenTest extends TestCase {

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
		require_once dirname( __DIR__ ) . '/stubs/gateway-payment-handler.php';

		$GLOBALS['_wp_stores']['posts']       = array();
		$GLOBALS['_wp_stores']['post_meta']   = array();
		$GLOBALS['_wp_stores']['options']     = array();
		$GLOBALS['_wp_stores']['emails']      = array();
		$GLOBALS['_wp_stores']['locks']       = array();
		$GLOBALS['_wp_stores']['col_reads']   = array();
		$GLOBALS['_gw_creados']               = array();
		$GLOBALS['_gw_urls']                  = array();
		$GLOBALS['_gw_tokens']                = array();

		$GLOBALS['_wp_stores']['options']['convoca_members_plans'] = array(
			'socio' => array(
				'label' => 'Socio',
				'price' => 30,
				'hours' => 0,
			),
		);
		Email_Manager::install_defaults();

		$GLOBALS['_errlog_tmp'] = sys_get_temp_dir() . '/convoca-autorenew-sin-token.log';
		ini_set( 'error_log', $GLOBALS['_errlog_tmp'] );

		$this->cron = ( new \ReflectionClass( Cron_Manager::class ) )->newInstanceWithoutConstructor();
	}

	/**
	 * Limpia.
	 */
	protected function tearDown(): void {
		ini_set( 'error_log', '' );
		if ( is_file( (string) ( $GLOBALS['_errlog_tmp'] ?? '' ) ) ) {
			unlink( (string) $GLOBALS['_errlog_tmp'] );
		}
	}

	/**
	 * Ejecuta la pasada de renovaciones automáticas.
	 *
	 * @param array $ids Socios que devuelve la consulta.
	 */
	private function pasada( array $ids ): void {
		$GLOBALS['_wp_stores']['col'] = $ids;
		$m = new \ReflectionMethod( Cron_Manager::class, 'process_automatic_renewals' );
		$m->invoke( $this->cron );
	}

	/**
	 * Dos pasadas del cron en días distintos no acumulan pagos ni correos.
	 */
	#[RunInSeparateProcess]
	#[PreserveGlobalState( false )]
	public function test_no_repite_pago_ni_correo_sin_token(): void {
		$GLOBALS['_wp_stores']['posts'][500] = (object) array(
			'ID'          => 500,
			'post_type'   => 'miembro',
			'post_status' => 'publish',
			'post_title'  => 'Socia de prueba',
		);
		$GLOBALS['_wp_stores']['post_meta'][500] = array(
			'_convoca_pago_recurrente'  => '1',
			'_convoca_estado_miembro'   => 'activo',
			'_convoca_fecha_renovacion' => '2020-01-01',
			'_convoca_plan'             => 'socio',
			'_convoca_email'            => 'socia500@example.test',
		);

		$this->pasada( array( 500 ) );

		$this->assertCount( 1, $GLOBALS['_gw_creados'], 'la primera pasada crea un pago' );
		$this->assertCount( 1, $GLOBALS['_wp_stores']['emails'], 'y un correo' );

		// La pasada del día siguiente encuentra el pago pendiente.
		$GLOBALS['_wp_stores']['get_var_mapa'] = array( 'SELECT pm.post_id FROM' => '900' );
		unset( $GLOBALS['_wp_stores']['post_meta'][500]['_convoca_last_email_sent_renovacion_automatica'] );

		$this->pasada( array( 500 ) );

		$this->assertCount( 1, $GLOBALS['_gw_creados'], 'no se crea un segundo pago' );
		$this->assertCount( 1, $GLOBALS['_wp_stores']['emails'], 'ni se repite el correo cada día' );
	}
}
