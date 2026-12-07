<?php

/**
 * Permisos, límites y carreras de la auditoría del 05/12/2026.
 *
 * Diez hallazgos Bajos de `convoca-members`. Casi todos se verifican en el fuente porque lo que hay que
 * fijar es una **decisión** —qué capacidad, en qué orden, con qué tope— y no un resultado calculable.
 *
 * @package Convoca\Members\Tests
 */

namespace Convoca\Members\Tests;

use PHPUnit\Framework\TestCase;

/**
 * #198, #201, #202, #203, #204, #205, #207, #208, #209 y #211.
 */
final class PermisosYLimitesTest extends TestCase {

	/**
	 * El fuente de un fichero del plugin.
	 *
	 * @param string $relativo Ruta relativa.
	 * @return string
	 */
	private function fuente( string $relativo ): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $relativo );
	}

	/**
	 * #207: reconciliar la ficha exige la capacidad del plugin, no `edit_posts`.
	 */
	public function test_reconciliar_pide_gestionar_miembros(): void {
		$fuente = $this->fuente( 'admin/class-admin-list.php' );

		$ini = strpos( $fuente, 'public static function handle_reconciliar(' );
		$this->assertNotFalse( $ini );
		$cuerpo = substr( $fuente, $ini, 1200 );

		$this->assertStringContainsString( "current_user_can( 'gestionar_miembros' )", $cuerpo );
		$this->assertStringNotContainsString( "current_user_can( 'edit_posts' )", $cuerpo, 'un autor no reconcilia' );
	}

	/**
	 * #208: el editor comprueba que el post es una ficha antes de escribir sus metas.
	 */
	public function test_el_editor_comprueba_el_tipo(): void {
		$fuente = $this->fuente( 'admin/class-admin-member-editor.php' );

		$this->assertStringContainsString( 'CPT_Miembro::SLUG !== get_post_type( $post_id )', $fuente );
	}

	/**
	 * Y el orden importa: el tipo se mira **antes** de tocar nada.
	 */
	public function test_el_tipo_se_comprueba_antes_de_guardar(): void {
		$fuente = $this->fuente( 'admin/class-admin-member-editor.php' );

		$pos_tipo   = strpos( $fuente, 'CPT_Miembro::SLUG !== get_post_type( $post_id )' );
		$pos_guarda = strpos( $fuente, 'update_post_meta( $post_id' );

		$this->assertNotFalse( $pos_tipo );
		if ( false !== $pos_guarda ) {
			$this->assertLessThan( $pos_guarda, $pos_tipo );
		}
	}

	/**
	 * #198: un teléfono nuevo no hereda la verificación del anterior.
	 */
	public function test_cambiar_el_telefono_borra_la_verificacion(): void {
		$fuente = $this->fuente( 'includes/Rest_API.php' );

		$ini = strpos( $fuente, '// ── Teléfono ──' );
		$this->assertNotFalse( $ini );
		$cuerpo = substr( $fuente, $ini, 900 );

		$this->assertStringContainsString( 'delete_post_meta( $member_id, \'_convoca_telefono_verificado\' )', $cuerpo );
		$this->assertStringContainsString( '$telefono !== $anterior', $cuerpo, 'solo si cambia de verdad' );
	}

	/**
	 * #201: el origen se mira **antes** de tomar el cerrojo de deduplicación.
	 *
	 * Si no, un pago de otro producto con el mismo identificador deja el cerrojo tomado y el pago de
	 * members se descarta como «ya procesado».
	 */
	public function test_el_origen_va_antes_del_cerrojo(): void {
		$fuente = $this->fuente( 'includes/Payment_Listener.php' );

		$pos_origen = strpos( $fuente, "\$origin !== 'members'" );
		$pos_lock   = strpos( $fuente, 'acquire_lock( $transient_key' );

		$this->assertNotFalse( $pos_origen );
		$this->assertNotFalse( $pos_lock );
		$this->assertLessThan( $pos_lock, $pos_origen, 'primero de quién es el pago' );
	}

	/**
	 * #202: la desinstalación borra el hook entero, con argumentos o sin ellos.
	 */
	public function test_la_desinstalacion_borra_todas_las_ocurrencias(): void {
		$fuente = $this->fuente( 'uninstall.php' );

		$this->assertStringContainsString( "wp_unschedule_hook( 'convoca_members_reintentar_pago' )", $fuente );
		$this->assertStringNotContainsString( "wp_clear_scheduled_hook( 'convoca_members_reintentar_pago' )", $fuente );
	}

	/**
	 * #203: el límite de avisos tiene tope.
	 */
	public function test_el_limite_de_avisos_tiene_tope(): void {
		$fuente = $this->fuente( 'includes/Rest/Notificaciones.php' );

		$this->assertStringContainsString( 'min( $limit, self::MAXIMO )', $fuente );
		$this->assertStringContainsString( 'private const MAXIMO', $fuente );
		$this->assertStringNotContainsString( "?: 10;", $fuente, 'sin el atajo que no acota' );
	}

	/**
	 * #204: sin objetivo de horas no hay «completado».
	 */
	public function test_sin_objetivo_no_esta_completado(): void {
		$fuente = $this->fuente( 'includes/Rest/Certificados.php' );

		$this->assertStringContainsString( '$objetivo > 0 && $horas_aprobadas >= $objetivo', $fuente );
		$this->assertStringNotContainsString( '$completado      = $horas_aprobadas >= $objetivo;', $fuente );
	}

	/**
	 * #205: el mensaje dice lo mismo que la condición.
	 */
	public function test_el_mensaje_juvenil_coincide(): void {
		$fuente = $this->fuente( 'includes/Process_Member.php' );

		$this->assertStringContainsString( '30 años o menos', $fuente, 'el mensaje, alineado con $age > 30' );
		$this->assertStringNotContainsString( 'reservada para menores de 30 años', $fuente );
		$this->assertStringContainsString( 'if ( $age > 30 )', $fuente, 'la condición no cambia: no deja fuera a quien hoy entra' );
	}

	/**
	 * #209: el número de socio de respaldo se pide en una sola sentencia atómica.
	 */
	public function test_el_numero_de_socio_no_se_puede_duplicar(): void {
		$fuente = $this->fuente( 'includes/CPT_Miembro.php' );

		$this->assertStringContainsString( 'ON DUPLICATE KEY UPDATE option_value = LAST_INSERT_ID(', $fuente );
		// Comprobado en la demo: `LAST_INSERT_ID(1)` en el VALUES no fija nada cuando la fila se crea.
		// La rama se distingue por `rows_affected`: 1 insertó (el número es 1), 2 actualizó.
		$this->assertStringContainsString( '2 === (int) $wpdb->rows_affected', $fuente, 'las dos ramas, separadas' );
		$this->assertStringNotContainsString( "LAST_INSERT_ID(1), 'no')", $fuente, 'la expresión en el VALUES no sirve' );
		$this->assertStringContainsString( "SELECT LAST_INSERT_ID()", $fuente );
		$this->assertStringNotContainsString( 'FOR UPDATE', $fuente, 'sin leer-y-luego-escribir' );
	}

	/**
	 * #211: la exportación va por lotes y prima las metas del lote.
	 */
	public function test_la_exportacion_va_por_lotes(): void {
		$fuente = $this->fuente( 'admin/class-csv-exporter.php' );

		$this->assertStringContainsString( 'self::LOTE_EXPORTACION', $fuente );
		$this->assertStringContainsString( "update_meta_cache( 'post', \$lote )", $fuente );
		$this->assertStringNotContainsString( "'posts_per_page' => -1", $fuente );
	}

	/**
	 * Y el desplegable del editor de horas, también acotado.
	 */
	public function test_el_desplegable_de_horas_esta_acotado(): void {
		$fuente = $this->fuente( 'admin/class-admin-horas.php' );

		$this->assertStringContainsString( 'self::MAX_SOCIOS_DESPLEGABLE', $fuente );
		$this->assertStringContainsString( "'no_found_rows'          => true", $fuente );
	}
}
