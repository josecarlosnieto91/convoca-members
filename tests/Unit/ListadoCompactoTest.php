<?php
/**
 * El listado de socios no rompe palabras ni apila celdas a 1440 (members#240).
 *
 * La cabecera «Consentimiento» se partía en «Consentimi / ento», el correo en tres líneas y el
 * consentimiento apilaba fecha, versión y enlace. Se mantiene el formato en una línea, el correo
 * ahora lleva `title` y las cabeceras no parten palabras.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Admin_List;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/admin/class-admin-list.php';

final class ListadoCompactoTest extends TestCase {

	private function css(): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/convoca-members-admin.css' );
	}

	public function test_las_cabeceras_no_parten_palabras(): void {
		$css = $this->css();

		$this->assertMatchesRegularExpression(
			'/\.conv-members-page\s+\.wp-list-table\s+thead\s+th\s*\{[^}]*word-break:\s*normal/s',
			$css,
			'las cabeceras tienen que envolver por palabras completas'
		);
		$this->assertMatchesRegularExpression(
			'/\.conv-members-page\s+\.wp-list-table\s+thead\s+th\s*\{[^}]*overflow-wrap:\s*normal/s',
			$css
		);
	}

	public function test_el_correo_se_trunca_con_title(): void {
		$fuente = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-list.php' );

		$this->assertMatchesRegularExpression(
			'/column_email[\s\S]{0,600}title="\' \. esc_attr\( \$email \)/',
			$fuente,
			'el correo truncado por CSS conserva el valor completo en title'
		);
	}

	public function test_el_consentimiento_va_en_una_linea(): void {
		$GLOBALS['_wp_stores'] = array( 'posts' => array(), 'post_meta' => array(), 'user_meta' => array() );
		$post              = new \WP_Post();
		$post->ID          = 55;
		$post->post_type   = 'miembro';
		$post->post_status = 'publish';
		$post->post_title  = 'Ada Lovelace';
		$post->post_date   = '2026-01-10 09:00:00';
		$GLOBALS['_wp_stores']['posts'][55]     = $post;
		$GLOBALS['_wp_stores']['post_meta'][55] = array(
			'_convoca_consent_timestamp' => '2026-03-15 10:00:00',
			'_convoca_consent_version'   => '2.1',
		);
		$GLOBALS['_test_caps'] = array( 'edit_post' => true );
		$_GET                  = array();

		$html = ( new Admin_List() )->column_consentimiento( $post );

		$this->assertStringNotContainsString( '<br', $html, 'fecha, versión y enlace no se apilan' );
		$this->assertStringContainsString( '2026', $html );
		$this->assertStringContainsString( 'texto v2.1', $html );
		$this->assertStringContainsString( ' · ', $html );
	}

	/**
	 * Las columnas tienen el ancho de su dato y las secundarias se ocultan en pantallas medianas.
	 *
	 * Con `table-layout:fixed` y 13 columnas sin anchos, WordPress repartía 93 px por celda: el
	 * nombre en 2-3 líneas, las acciones en 5 y la fila en 148-191 px frente a los 73 px de
	 * `edit.php` a 1440 (members#240). Medido en navegador tras el arreglo: 70 px por fila.
	 */
	public function test_las_columnas_tienen_ancho_de_su_dato(): void {
		$css = $this->css();

		$this->assertMatchesRegularExpression( '/\.conv-members-page\s+\.wp-list-table\s*\{[^}]*table-layout:\s*fixed/s', $css );
		foreach ( array( 'numero', 'email', 'telefono', 'whatsapp', 'estado', 'consentimiento', 'plan', 'cuota', 'fecha' ) as $columna ) {
			$this->assertMatchesRegularExpression(
				'/\.conv-members-page\s+\.wp-list-table\s+\.column-' . $columna . '\s*\{[^}]*width:\s*\d+px/s',
				$css,
				"la columna {$columna} tiene que llevar su ancho"
			);
		}
		foreach ( array( 'tipo', 'renueva_horas', 'recurrente' ) as $secundaria ) {
			$this->assertMatchesRegularExpression(
				'/@media\s*\(max-width:\s*1600px\)\s*\{[^}]*\.column-' . $secundaria . '/s',
				$css,
				"la columna secundaria {$secundaria} se oculta por debajo de 1600 px"
			);
		}
	}

	/**
	 * La acción «🪪 Tarjeta» es `tarjeta`, no `card`: `forms.css` de WordPress da a `.card` 255 px
	 * de ancho mínimo, y WordPress pinta cada acción como `<span class="clave">`.
	 */
	public function test_la_accion_tarjeta_no_colisiona_con_la_clase_card(): void {
		$fuente = (string) file_get_contents( dirname( __DIR__, 2 ) . '/admin/class-admin-list.php' );

		$this->assertStringNotContainsString( "\$actions['card']", $fuente, 'la clave card hereda el estilo de tarjeta de WordPress' );
		$this->assertStringContainsString( "\$actions['tarjeta']", $fuente );
	}
}
