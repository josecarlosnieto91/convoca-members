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
}
