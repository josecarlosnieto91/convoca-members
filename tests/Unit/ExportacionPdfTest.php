<?php
/**
 * La exportación del censo exige el permiso de exportación, también en PDF.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Auditoría 2026-12 (members#185): el CSV pedía `convoca_export_members`, pero el PDF solo
 * `gestionar_miembros`, así que un monitor descargaba el censo entero con DNI, correo y teléfono.
 * Además leía los DNI con `leer_meta()`, saltándose el rastro de auditoría de `Datos_Socio::dni()`.
 *
 * Prueba de contrato: en el arnés `current_user_can()` devuelve siempre true, así que no se puede
 * distinguir un permiso de otro ejecutando el manejador. Lo que se vigila es la capacidad que pide
 * y por dónde lee los DNI.
 */
class ExportacionPdfTest extends TestCase {

	/**
	 * Lee un fichero del plugin.
	 *
	 * @param string $rel Ruta relativa.
	 * @return string
	 */
	private function leer( string $rel ): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichero local.
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $rel );
	}

	/**
	 * El manejador del PDF pide el permiso de exportación, no el de gestión.
	 */
	public function test_el_pdf_exige_el_permiso_de_exportacion(): void {
		$fuente = $this->leer( 'admin/class-admin-page.php' );

		$pos = strpos( $fuente, 'public function handle_export_members_pdf' );
		$this->assertNotFalse( $pos );

		$bloque = substr( $fuente, $pos, 1200 );

		$this->assertStringContainsString( "current_user_can( 'convoca_export_members' )", $bloque );
		$this->assertStringNotContainsString( "current_user_can( 'gestionar_miembros' )", $bloque, 'el PDF no puede valer menos que el CSV' );
	}

	/**
	 * Los DNI se leen por el camino que deja auditoría.
	 */
	public function test_los_dni_se_leen_con_auditoria(): void {
		$fuente = $this->leer( 'admin/class-admin-page.php' );

		$pos = strpos( $fuente, 'public function handle_export_members_pdf' );
		$bloque = substr( $fuente, $pos, 1600 );

		$this->assertStringContainsString( "Datos_Socio::dni( (int) \$post->ID, 'export' )", $bloque );
		$this->assertStringNotContainsString( "leer_meta( \$post->ID, 'dni' )", $bloque );
	}

	/**
	 * `dni()` acepta el permiso de exportación, o el PDF saldría sin DNI.
	 */
	public function test_dni_acepta_el_permiso_de_exportacion(): void {
		$fuente = $this->leer( 'includes/Datos_Socio.php' );

		$pos = strpos( $fuente, 'public static function dni(' );
		$bloque = substr( $fuente, $pos, 1200 );

		$this->assertStringContainsString( "current_user_can( 'convoca_export_members' )", $bloque );
	}

	/**
	 * El botón no se le pinta a quien no puede usarlo.
	 */
	public function test_el_boton_solo_aparece_con_permiso(): void {
		$fuente = $this->leer( 'admin/class-admin-page.php' );

		$pos = strpos( $fuente, "'pdf_memories'" );
		$bloque = substr( $fuente, $pos - 100, 260 );

		$this->assertStringContainsString( "current_user_can( 'convoca_export_members' )", $bloque );
	}
}
