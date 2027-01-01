<?php
/**
 * La vista previa del importador rechaza lo que no es un CSV de socios (members#235).
 *
 * Antes `handle_preview()` aceptaba cualquier fichero: un `.txt` con «esto no es un csv» dejaba
 * `headers = ['esto no es un csv']` y `total = 0`, copiaba el archivo al directorio privado y pintaba
 * la vista previa con «0 filas detectadas» sin ningún aviso. Ahora se valida extensión, cabeceras
 * reconocibles y filas antes de copiar o crear la vista previa, y el error se avisa en la pantalla.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_Import_CSV;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/admin/class-admin-import-csv.php';

final class ImportarCsvPreviewTest extends TestCase {

	private array $previo = array();
	private array $ficheros = array();

	protected function setUp(): void {
		$this->previo = array(
			'options'    => $GLOBALS['_wp_stores']['options'] ?? array(),
			'transients' => $GLOBALS['_wp_stores']['transients'] ?? array(),
			'files'      => $_FILES ?? array(),
			'request'    => $_REQUEST ?? array(),
			'redirects'  => $GLOBALS['_wp_redirects'] ?? null,
		);
		$GLOBALS['_wp_stores']['options']    = array();
		$GLOBALS['_wp_stores']['transients'] = array();
		$GLOBALS['_test_caps']               = array( 'manage_options' => true );
		$GLOBALS['_test_user_id']            = 10;
		$GLOBALS['_wp_stores']['nonces_validos'] = array( 'nonce-bueno' );
		$GLOBALS['_wp_redirects']            = array();
		$_REQUEST                            = array( '_wpnonce' => 'nonce-bueno' );
	}

	protected function tearDown(): void {
		$GLOBALS['_wp_stores']['options']    = $this->previo['options'];
		$GLOBALS['_wp_stores']['transients'] = $this->previo['transients'];
		unset( $GLOBALS['_test_caps'], $GLOBALS['_test_user_id'], $GLOBALS['_wp_stores']['nonces_validos'] );
		if ( null === $this->previo['redirects'] ) {
			unset( $GLOBALS['_wp_redirects'] );
		} else {
			$GLOBALS['_wp_redirects'] = $this->previo['redirects'];
		}
		$_FILES   = $this->previo['files'];
		$_REQUEST = $this->previo['request'];
		foreach ( $this->ficheros as $f ) {
			if ( is_file( $f ) ) {
				unlink( $f );
			}
		}
	}

	/** Lanza la vista previa con un contenido y un nombre dados; devuelve la URL del redirect. */
	private function previsualizar( string $nombre, string $contenido ): string {
		$ruta = tempnam( sys_get_temp_dir(), 'conv-csv-' );
		file_put_contents( $ruta, $contenido );
		$this->ficheros[] = $ruta;

		$_FILES = array(
			'csv_file' => array(
				'name'     => $nombre,
				'tmp_name' => $ruta,
				'error'    => UPLOAD_ERR_OK,
				'size'     => strlen( $contenido ),
			),
		);

		$importador = new Admin_Import_CSV();
		try {
			$importador->handle_preview();
		} catch ( \Throwable $e ) {
			if ( false !== strpos( $e->getMessage(), 'wp_safe_redirect' ) || false !== strpos( $e->getMessage(), 'wp_die' ) ) {
				return $e->getMessage();
			}
			throw $e;
		}
		return '';
	}

	private function transientsFichero(): array {
		return array_filter(
			array_keys( $GLOBALS['_wp_stores']['transients'] ),
			static fn( $k ) => 0 === strpos( (string) $k, 'convoca_csv_fichero_' )
		);
	}

	public function test_un_txt_se_rechaza_sin_vista_previa_ni_copia(): void {
		$url = $this->previsualizar( 'cosa.txt', 'esto no es un csv' );

		$this->assertStringContainsString( 'csv_error=extension', $url, 'se avisa del rechazo en la misma pantalla' );
		$this->assertArrayNotHasKey( 'convoca_csv_preview_10', $GLOBALS['_wp_stores']['transients'], 'no se crea vista previa' );
		$this->assertSame( array(), $this->transientsFichero(), 'no se copia el archivo al directorio privado' );
	}

	public function test_un_csv_sin_cabeceras_reconocibles_se_rechaza(): void {
		$url = $this->previsualizar( 'raro.csv', "foo,bar\n1,2\n" );

		$this->assertStringContainsString( 'csv_error=cabeceras', $url );
		$this->assertArrayNotHasKey( 'convoca_csv_preview_10', $GLOBALS['_wp_stores']['transients'] );
		$this->assertSame( array(), $this->transientsFichero() );
	}

	public function test_un_csv_solo_con_cabecera_se_rechaza(): void {
		$url = $this->previsualizar( 'vacio.csv', "nombre,email\n" );

		$this->assertStringContainsString( 'csv_error=vacio', $url );
		$this->assertArrayNotHasKey( 'convoca_csv_preview_10', $GLOBALS['_wp_stores']['transients'] );
	}

	public function test_un_csv_valido_sigue_creando_la_vista_previa(): void {
		$url = $this->previsualizar( 'socios.csv', "nombre,email,plan\nAda,ada@example.test,bronze\n" );

		$this->assertStringNotContainsString( 'csv_error', $url );
		$this->assertArrayHasKey( 'convoca_csv_preview_10', $GLOBALS['_wp_stores']['transients'] );
		$preview = $GLOBALS['_wp_stores']['transients']['convoca_csv_preview_10'];
		$this->assertSame( 1, (int) $preview['total'] );
		$this->assertNotEmpty( $this->transientsFichero(), 'el archivo válido se guarda para importar' );
	}

	public function test_la_pantalla_pinta_el_aviso_del_error(): void {
		$fuente = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-import-csv.php' );

		$this->assertStringContainsString( "\$_GET['csv_error']", $fuente );
		$this->assertStringContainsString( 'convoca-alert--danger', $fuente );
	}
}
