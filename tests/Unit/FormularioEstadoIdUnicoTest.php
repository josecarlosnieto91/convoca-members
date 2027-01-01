<?php
/**
 * El formulario «Cambiar estado» de la ficha no choca con convoca-enroll (members#229).
 *
 * `convoca-enroll` encola su script en todo el admin y busca `#conv-state-form`: el mismo id que usaba
 * Members, así que un clic disparaba dos peticiones y un alert falso de «sesión caducada» (nonce
 * vacío → 403). El id pasa a ser propio de Members y el fallo se avisa dentro de la página.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class FormularioEstadoIdUnicoTest extends TestCase {

	private function leer( string $relativo ): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $relativo );
	}

	public function test_la_ficha_usa_un_id_propio(): void {
		$pagina = $this->leer( 'admin/class-admin-page.php' );

		$this->assertStringContainsString( 'id="conv-members-state-form"', $pagina );
		$this->assertStringNotContainsString( 'id="conv-state-form"', $pagina, 'el id compartido con convoca-enroll provoca doble petición' );
	}

	public function test_el_js_escucha_su_formulario_y_avisa_en_la_pagina(): void {
		$js = $this->leer( 'assets/js/convoca-members-admin.js' );

		$this->assertStringContainsString( "getElementById('conv-members-state-form')", $js );
		$this->assertStringNotContainsString( 'conv-state-form', $js );
		$this->assertStringNotContainsString( 'alert(res.data', $js, 'el fallo del cambio de estado se avisa dentro de la página, no con alert()' );
		$this->assertMatchesRegularExpression( "/setAttribute\\(\\s*'role'\\s*,\\s*'alert'\\s*\\)|role=\\\\\"alert\\\\\"/", $js );
	}
}
