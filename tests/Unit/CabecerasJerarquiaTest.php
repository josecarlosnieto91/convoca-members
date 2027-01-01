<?php
/**
 * Jerarquía de encabezados en admin y Mi área (members#239).
 *
 * La ficha metía enlaces y botones dentro del `<h1>` y las tarjetas empezaban en `<h3>`; el editor
 * y los ajustes saltaban de h1 a h3; Mi área tenía dos `<h1>` (título del tema y saludo) y un
 * `role="tabpanel"` sobre `<main>` (axe: aria-allowed-role).
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use Convoca\Members\Mi_Area;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/public/class-mi-area.php';
require_once dirname( __DIR__, 2 ) . '/includes/Member_Auth.php';
require_once dirname( __DIR__, 2 ) . '/includes/CPT_Miembro.php';
require_once dirname( __DIR__, 2 ) . '/includes/Estados.php';

final class CabecerasJerarquiaTest extends TestCase {

	private function leer( string $relativo ): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $relativo );
	}

	public function test_el_h1_de_la_ficha_no_lleva_controles_dentro(): void {
		$pagina = $this->leer( 'admin/class-admin-page.php' );

		$this->assertMatchesRegularExpression( '/<h1[^>]*>\s*<\?php echo esc_html\( \$post->post_title \); \?>/', $pagina, 'el h1 es el nombre de la ficha, sin enlaces ni botones' );
		if ( preg_match( '/<h1[^>]*>.*?<\/h1>/s', $pagina, $m ) ) {
			$this->assertStringNotContainsString( '<a ', $m[0], 'el enlace «← Listado» no va dentro del h1' );
			$this->assertStringNotContainsString( '<button', $m[0] );
		}
		$this->assertStringNotContainsString( '<h3', $pagina, 'las tarjetas de la ficha empiezan en h2' );
	}

	public function test_el_editor_y_los_ajustes_no_saltan_de_h1_a_h3(): void {
		$editor = $this->leer( 'admin/class-admin-member-editor.php' );
		$this->assertStringNotContainsString( '<h3', $editor, 'las secciones del editor son h2' );

		$ajustes = $this->leer( 'admin/class-admin-settings.php' );
		foreach ( array( 'Proveedor de email', 'Ciclo de vida de la membresía', 'Tema de los documentos', 'Añadir Nuevo Plan' ) as $titulo ) {
			$this->assertStringNotContainsString( "<h3<?php esc_html_e( '{$titulo}'", str_replace( array( '>', ' ' ), array( '>', ' ' ), $ajustes ) );
			$this->assertDoesNotMatchRegularExpression(
				'/<h3[^>]*>\s*<\?php esc_html_e\( \'' . preg_quote( $titulo, '/' ) . '\'/',
				$ajustes,
				"«{$titulo}» tiene que ser h2 (va tras un h1 sin h2 entre medias)"
			);
		}
	}

	public function test_mi_area_tiene_un_solo_h1_y_el_tabpanel_no_va_en_main(): void {
		$css = $this->leer( 'public/class-mi-area.php' );
		$this->assertStringNotContainsString( '<main class="conv-panel-content card-glass" id="conv-main-content" role="tabpanel"', $css );
		$this->assertStringContainsString( '<div id="conv-main-content" role="tabpanel"', $css );
		$this->assertStringNotContainsString( '<h1><?php /* translators: %s es el nombre de la persona socia. */', $css, 'el saludo es h2' );

		$GLOBALS['_wp_stores'] = array(
			'options'    => array(),
			'post_meta'  => array(),
			'transients' => array( 'convoca_member_session_testigo' => array( 'id' => 55, 'last_renewal' => time() ) ),
			'user_meta'  => array(),
			'posts'      => array(),
		);
		$post              = new \WP_Post();
		$post->ID          = 55;
		$post->post_type   = 'miembro';
		$post->post_status = 'publish';
		$post->post_title  = 'Ada Lovelace';
		$GLOBALS['_wp_stores']['posts'][55]     = $post;
		$GLOBALS['_wp_stores']['post_meta'][55] = array( '_convoca_estado_miembro' => 'activo' );
		$GLOBALS['_test_caps']                  = array();
		$_COOKIE['convoca_member_session']      = 'testigo';
		if ( ! defined( 'CONVOCA_MEMBERS_URL' ) ) {
			define( 'CONVOCA_MEMBERS_URL', 'https://example.test/wp-content/plugins/convoca-members/' );
		}
		if ( ! defined( 'CONVOCA_MEMBERS_VERSION' ) ) {
			define( 'CONVOCA_MEMBERS_VERSION', '2.16.62' );
		}
		try {
			$html = ( new Mi_Area() )->render();
		} finally {
			unset( $_COOKIE['convoca_member_session'] );
		}

		$this->assertSame( 0, substr_count( $html, '<h1' ), 'el saludo ya no es un segundo h1' );
		$this->assertStringContainsString( '<h2>', $html );
		$this->assertDoesNotMatchRegularExpression( '/<main[^>]*role="tabpanel"/', $html );
	}

	/**
	 * `/mi-perfil/` enseña la etiqueta del estado, no el valor crudo «Pendiente_pago».
	 *
	 * El estado se guarda como `pendiente_pago` y la ficha salía con `ucfirst()`, que deja el
	 * guion bajo a la vista (observación de la re-prueba 08 sobre members#233/#238).
	 */
	public function test_mi_perfil_usa_la_etiqueta_del_estado(): void {
		$GLOBALS['_wp_stores'] = array(
			'options'    => array(),
			'post_meta'  => array(),
			'transients' => array( 'convoca_member_session_testigo' => array( 'id' => 55, 'last_renewal' => time() ) ),
			'user_meta'  => array(),
			'posts'      => array(),
		);
		$post                                  = new \WP_Post();
		$post->ID                              = 55;
		$post->post_type                       = 'miembro';
		$post->post_status                     = 'publish';
		$post->post_title                      = 'Ada Lovelace';
		$GLOBALS['_wp_stores']['posts'][55]    = $post;
		$GLOBALS['_wp_stores']['post_meta'][55] = array(
			'_convoca_estado_miembro' => 'pendiente_pago',
			'_convoca_plan'           => 'bronze',
		);
		$GLOBALS['_test_caps']                 = array();
		$_COOKIE['convoca_member_session']     = 'testigo';
		try {
			$html = ( new Mi_Area() )->render_perfil();
		} finally {
			unset( $_COOKIE['convoca_member_session'] );
		}

		$this->assertStringContainsString( 'Pendiente pago', $html, 'la etiqueta legible del estado' );
		$this->assertStringNotContainsString( 'Pendiente_pago', $html, 'el valor crudo no se enseña' );
	}
}
