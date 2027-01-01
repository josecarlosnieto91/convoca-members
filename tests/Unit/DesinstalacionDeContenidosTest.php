<?php
/**
 * Contrato de desinstalación: los contenidos de los CPT propios y sus ficheros se borran (members#223).
 *
 * El plugin registra cuatro tipos de contenido (`miembro`, `proyecto`, `registro_hora`,
 * `convoca_documento`). Los tipos se leen de los `register_post_type()` del código: si mañana se
 * añade otro CPT, esta prueba lo exige en `uninstall.php` sin que nadie tenga que acordarse.
 * Y la carpeta de documentos generados (`uploads/convoca-documentos`) tiene decisión escrita:
 * se borra al desinstalar (contiene acuerdos firmados con datos personales).
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

final class DesinstalacionDeContenidosTest extends TestCase {

	private function raiz(): string {
		return dirname( __DIR__, 2 );
	}

	/** Tipos de contenido registrados por el plugin, leídos de su código. */
	private function tiposRegistrados(): array {
		$tipos = array();
		foreach ( (array) glob( $this->raiz() . '/includes/*.php' ) as $ruta ) {
			$txt = (string) file_get_contents( $ruta );
			if ( ! preg_match_all( '/register_post_type\s*\(\s*(?:self::([A-Z_]+)|\\\'([a-z0-9_]+)\\\')/', $txt, $m, PREG_SET_ORDER ) ) {
				continue;
			}
			$consts = array();
			if ( preg_match_all( '/\bconst\s+([A-Z_]+)\s*=\s*\'([a-z0-9_]+)\'/', $txt, $c, PREG_SET_ORDER ) ) {
				foreach ( $c as $par ) {
					$consts[ $par[1] ] = $par[2];
				}
			}
			foreach ( $m as $hit ) {
				if ( ! empty( $hit[1] ) ) {
					if ( ! isset( $consts[ $hit[1] ] ) ) {
						$this->fail( "No se resuelve la constante {$hit[1]} de " . basename( $ruta ) );
					}
					$tipos[ $consts[ $hit[1] ] ] = true;
				} else {
					$tipos[ $hit[2] ] = true;
				}
			}
		}
		return array_keys( $tipos );
	}

	public function test_el_contrato_encuentra_los_cuatro_cpt(): void {
		$tipos = $this->tiposRegistrados();

		foreach ( array( 'miembro', 'proyecto', 'registro_hora', 'convoca_documento' ) as $esperado ) {
			$this->assertContains( $esperado, $tipos, "Falta {$esperado} en los CPT registrados: ¿la prueba mira donde debe?" );
		}
	}

	public function test_el_uninstall_borra_los_posts_de_todos_los_cpt(): void {
		$desinstalador = (string) file_get_contents( $this->raiz() . '/uninstall.php' );

		foreach ( $this->tiposRegistrados() as $tipo ) {
			$this->assertMatchesRegularExpression(
				'/[\'"]' . preg_quote( $tipo, '/' ) . '[\'"]/',
				$desinstalador,
				"uninstall.php no borra los contenidos del CPT {$tipo} (members#223)."
			);
		}

		// Y no basta con nombrarlos: se borran con wp_delete_post en un bucle por tipo.
		$this->assertMatchesRegularExpression( '/\$convoca_tipos\s*=\s*array\(/', $desinstalador, 'la lista de tipos a borrar no existe en uninstall.php' );
		$this->assertMatchesRegularExpression( '/wp_delete_post\s*\(/', $desinstalador );
	}

	public function test_el_uninstall_borra_la_carpeta_de_documentos_generados(): void {
		$desinstalador = (string) file_get_contents( $this->raiz() . '/uninstall.php' );

		// La carpeta la nombra PDF_Document al generar los acuerdos; es la decisión: se borra.
		$this->assertStringContainsString( 'convoca-documentos', $desinstalador, 'uninstall.php no trata uploads/convoca-documentos (members#223).' );
		$this->assertMatchesRegularExpression( '/wp_upload_dir\s*\(/', $desinstalador, 'la carpeta se resuelve por wp_upload_dir(), no con una ruta fija.' );
	}
}
