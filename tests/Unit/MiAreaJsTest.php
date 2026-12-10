<?php
/**
 * Integridad del panel de Mi Área (members#144).
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class MiAreaJsTest extends TestCase {

	/**
	 * El buscador tiene nombre accesible y anuncia resultados (#141).
	 */
	public function test_el_buscador_tiene_nombre_y_region_de_estado(): void {
		$src = (string) file_get_contents( dirname( __DIR__, 2 ) . '/public/assets/mi-area.js' );

		$this->assertStringContainsString( 'for="conv-search-input"', $src );
		$this->assertStringContainsString( 'aria-label="', $src );
		$this->assertStringContainsString( 'id="conv-search-status"', $src );
		$this->assertStringContainsString( 'role="status"', $src );
		$this->assertStringContainsString( 'status.textContent', $src );
	}


	/**
	 * El botón de renovar llama al endpoint de renovación, no a la raíz del API (members#214).
	 *
	 * La URL se compone en PHP y se embebe entera. El ternario dentro del `fetch` añadía
	 * «/me/renovar» solo cuando `convMiArea` no existía —y siempre existe—, así que la petición
	 * salía a la raíz del API y el botón no renovaba nunca.
	 */
	public function test_el_boton_de_renovar_llama_al_endpoint(): void {
		$src = (string) file_get_contents( dirname( __DIR__, 2 ) . '/public/class-mi-area.php' );

		$this->assertStringContainsString( "rest_url( 'convoca-members/v1/me/renovar' )", $src, 'la ruta va entera' );
		$this->assertStringContainsString( 'fetch(\'<?php echo esc_url( $url_renovar ); ?>\'', $src, 'y es lo que se pide' );
		$this->assertStringNotContainsString( "apiUrl :", $src, 'nada de ternarios dentro del fetch' );
		$this->assertStringNotContainsString( "class=\"button button-primary\"", $src, 'el gris del escritorio no se carga en el front' );
		$this->assertStringContainsString( "id=\"conv-btn-renovar\" class=\"convoca-boton\"", $src, 'botón del producto' );
	}

	/**
	 * Un fallo real explica qué pasó y qué hacer, no «Error» a secas (members#214).
	 */
	public function test_los_fallos_de_renovacion_se_traducen(): void {
		$src = (string) file_get_contents( dirname( __DIR__, 2 ) . '/public/class-mi-area.php' );

		$this->assertStringContainsString( 'sesión ha caducado', $src );
		$this->assertStringContainsString( 'pasarela de pago', $src );
		$this->assertStringNotContainsString( "d.error || '<?php echo esc_js( __( 'Error', 'convoca-members' ) ); ?>'", $src );
	}

	/**
	 * `fetchProfile` se define una sola vez: el stub sobrescrito confundía el mantenimiento.
	 */
	public function test_fetch_profile_tiene_una_sola_definicion(): void {
		$src = (string) file_get_contents( dirname( __DIR__, 2 ) . '/public/assets/mi-area.js' );

		$this->assertSame( 1, substr_count( $src, 'fetchProfile: function()' ) );
		$this->assertStringNotContainsString( 'TODO: implementar carga del perfil', $src );
	}
}
