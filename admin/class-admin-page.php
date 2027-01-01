<?php

/**
 * Convoca Members
 *
 * @package    Convoca\Members
 * @subpackage Admin
 *
 * @copyright  Copyright (C) 2026 Jose Carlos Nieto Ramos
 * @license    GPL-2.0-or-later
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 */

/**
 * Admin page: menu registration, dashboard widget, and member detail view.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Page extends \Convoca\Core\Admin\Pantalla_Admin {


	/**
	 * Ganchos de la pantalla, en una lista en vez del constructor copiado.
	 *
	 * Los ganchos, el orden y las prioridades son los de antes; lo que cambia es dónde está escrito el
	 * constructor, que era el mismo (copiado) en las seis pantallas del ecosistema. Esta clase hereda de
	 * `\WP_List_Table`, así que usa el trait: PHP no tiene herencia múltiple y el andamiaje compartido
	 * vive en un solo sitio (`Convoca\Core\Admin\Andamiaje_Admin`).
	 *
	 * @return array<string, string> Gancho => método de esta clase.
	 */
	protected function ganchos(): array {
		return array(
			'admin_menu'                                  => 'register_menu',
			'admin_enqueue_scripts'                       => 'enqueue_assets',
			'wp_dashboard_setup'                          => 'dashboard_widget',
			// Quick state-change AJAX.
			'wp_ajax_convoca_change_state'                => 'ajax_change_state',
			'wp_ajax_convoca_log_whatsapp'                => 'ajax_log_whatsapp',
			'admin_post_convoca_export_members_pdf'       => 'handle_export_members_pdf',
		);
	}

	/* ── Menu ──────────────────────────────────── */

	public function register_menu(): void {
		add_menu_page(
			__( 'Miembros Convoca', 'convoca-members' ),
			__( 'Miembros', 'convoca-members' ),
			'gestionar_miembros',
			'conv-members',
			array( $this, 'render_list_page' ),
			'dashicons-groups',
			26
		);

		$this->registrar_subpagina(
			'conv-members',
			__( 'Todos los Miembros', 'convoca-members' ),
			__( 'Todos los Miembros', 'convoca-members' ),
			'gestionar_miembros',
			'conv-members',
			array( $this, 'render_list_page' )
		);

		$this->registrar_subpagina(
			'conv-members',
			__( 'Añadir nuevo Miembro', 'convoca-members' ),
			__( 'Añadir nuevo', 'convoca-members' ),
			'gestionar_miembros',
			Admin_Member_Editor::SLUG,
			array( new Admin_Member_Editor(), 'render' )
		);

		// Página única de voluntariado: solicitudes (aprobar/revocar) + voluntarios
		// activos. Antes había dos entradas de menú («Voluntarios» y «Gestionar
		// Voluntarios») apuntando a lo mismo desde ángulos distintos.
		$this->registrar_subpagina(
			'conv-members',
			__( 'Voluntarios', 'convoca-members' ),
			__( 'Voluntarios', 'convoca-members' ),
			'gestionar_miembros',
			Admin_Voluntariado::SLUG,
			array( $this, 'render_list_page' )
		);

		// «Añadir voluntario» NO es un submenú: es la misma pantalla de alta con `?voluntario=1`,
		// que marca la casilla y cambia el título. Un duplicado de menú hacía creer que había dos
		// flujos distintos (members#221). La URL sigue funcionando y el botón del listado
		// «Voluntarios» es quien lleva el parámetro.

		// Y las URL viejas siguen llevando a algún sitio: un marcador de «Añadir nuevo Voluntario»
		// apuntaba a `page=conv-member-editor-voluntario`, que ya no existe.
		add_action(
			'admin_init',
			static function (): void {
				$pagina = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
				if ( Admin_Member_Editor::SLUG . '-voluntario' === $pagina ) {
					wp_safe_redirect( admin_url( 'admin.php?page=' . Admin_Member_Editor::SLUG . '&voluntario=1' ) );
					exit;
				}
			}
		);

		$this->registrar_subpagina(
			'conv-members',
			__( 'Ajustes', 'convoca-members' ),
			__( 'Ajustes', 'convoca-members' ),
			'manage_options',
			'conv-members-settings',
			array( $this, 'render_settings_page' )
		);

		// Una sola pantalla de registros y un solo diagnóstico en todo el ecosistema (core#144): las de
		// este plugin eran **subconjuntos** de la consolidada de Core, con su propio botón de purga y
		// otra fecha. El menú ya no las ofrece; las URL viejas redirigen con el filtro puesto, así que
		// un marcador sigue llevando a algo útil.
		add_action(
			'admin_init',
			static function (): void {
				$pagina = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

				// `admin_init` corre antes de que WordPress compruebe si la página existe, así que la
				// URL vieja redirige sin registrar una pantalla oculta.
				if ( 'conv-members-logs' === $pagina ) {
					wp_safe_redirect( admin_url( 'admin.php?page=conv-logs-central&filter_context=Members' ) );
					exit;
				}

				if ( 'conv-members-status' === $pagina ) {
					wp_safe_redirect( admin_url( 'admin.php?page=convoca-core' ) );
					exit;
				}
			}
		);
	}

	/* ── Assets ────────────────────────────────── */

	public function enqueue_assets( string $hook ): void {
		// La pantalla de importar CSV tiene el hook `miembros_page_conv-import-csv` (no lleva
		// «conv-members» en el nombre) y se quedaba sin la hoja del plugin: el botón «Descargar
		// plantilla CSV» salía con el par de Core (1,05:1) (members#233, members#235).
		if ( ! str_contains( $hook, 'conv-members' ) && ! str_contains( $hook, 'conv-import-csv' ) ) {
			return;
		}
		wp_enqueue_style(
			'conv-members-admin',
			CONVOCA_MEMBERS_URL . 'assets/css/convoca-members-admin.css',
			array( 'convoca-core' ),
			CONVOCA_MEMBERS_VERSION
		);
		wp_enqueue_script(
			'conv-members-admin',
			CONVOCA_MEMBERS_URL . 'assets/js/convoca-members-admin.js',
			array( 'convoca-common-admin-js' ),
			CONVOCA_MEMBERS_VERSION,
			true
		);
		wp_localize_script(
			'conv-members-admin',
			'convAdmin',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'convoca_admin_nonce' ),
				'csvNonce'       => wp_create_nonce( 'convoca_export_csv' ),
				'allColumns'     => CSV_Exporter::get_available_columns(),
				'defaultColumns' => CSV_Exporter::get_default_columns(),
				'userColumns'    => CSV_Exporter::get_user_columns(),
				'columnsUrl'     => admin_url( 'admin-ajax.php?action=convoca_export_csv&nonce=' . wp_create_nonce( 'convoca_export_csv' ) ),
			)
		);
	}

	/* ── List page ─────────────────────────────── */

	public function render_list_page(): void {
		// Detail view.
		if ( isset( $_GET['member_id'] ) ) {
			$this->render_detail( (int) $_GET['member_id'] );
			return;
		}

		// Mostrar mensajes de feedback después de acciones admin-post.
		$msg = sanitize_text_field( wp_unslash( $_GET['msg'] ?? '' ) );
		if ( $msg === 'approved' ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Miembro aprobado correctamente.', 'convoca-members' ) . '</p></div>';
		} elseif ( $msg === 'baja' ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Socio dado de baja: la ficha se conserva y ya no cuenta como socio activo. Se puede reactivar.', 'convoca-members' ) . '</p></div>';
		} elseif ( $msg === 'deleted_forever' ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Ficha eliminada definitivamente, con sus cuotas, sus horas y sus inscripciones.', 'convoca-members' ) . '</p></div>';
		} elseif ( $msg === 'error' ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Error al procesar la acción. Inténtalo de nuevo.', 'convoca-members' ) . '</p></div>';
		}

		$is_voluntarios = ! empty( $_GET['voluntarios'] ) || ( isset( $_GET['page'] ) && $_GET['page'] === 'conv-members-voluntarios' );
		// La pantalla de Voluntarios ya pinta el circuito con todas las personas voluntarias
		// (`Circuito_Voluntariado::personas()`); el listado de socios del pie filtra por
		// `_convoca_es_voluntario=1` y repetía a las mismas 20 personas (members#234). En esa
		// pantalla no se imprime el listado filtrado.
		$list = null;
		if ( ! $is_voluntarios ) {
			$list = new Admin_List();
			$list->prepare_items();
		}
		?>
		<div class="wrap conv-members-page">
			<h1 class="wp-heading-inline">
				<?php
				if ( $is_voluntarios ) :
					esc_html_e( 'Voluntarios', 'convoca-members' ); else :
						esc_html_e( 'Miembros Convoca', 'convoca-members' ); endif;
					?>
			</h1>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=miembro' . ( $is_voluntarios ? '&es_voluntario=1' : '' ) ) ); ?>" class="page-title-action">
				<?php esc_html_e( 'Añadir nuevo', 'convoca-members' ); ?>
			</a>
			<hr class="wp-header-end">

			<?php if ( $is_voluntarios ) : ?>
				<?php
				// Gestión de voluntariado (solicitudes, circuito y activos) en la misma página. Aquí
				// no se pinta además el listado de socios filtrado: repetía a los mismos voluntarios.
				Admin_Voluntariado::render_management();
				?>
			<?php else : ?>
				<!-- Stats bar -->
				<?php $this->render_stats_bar(); ?>

				<!-- Filters -->
				<form method="get">
					<input type="hidden" name="page" value="conv-members">
					<?php wp_nonce_field( 'bulk-members', '_convoca_nonce', true, false ); ?>
					<?php $list->search_box( __( 'Buscar', 'convoca-members' ), 'conv-search' ); ?>
					<?php $list->display(); ?>
				</form>

				<!-- CSV / PDF export -->
				<p style="margin-top:1rem">
					<button type="button" id="conv-csv-export-btn"
						class="convoca-btn convoca-btn-outline">📥
						<?php esc_html_e( 'Exportar CSV', 'convoca-members' ); ?>
					</button>
					<?php if ( \Convoca\Core\License_Manager::has_pro( 'pdf_memories' ) && current_user_can( 'convoca_export_members' ) ) : ?>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=convoca_export_members_pdf' ), 'convoca_export_members_pdf' ) ); ?>"
						class="convoca-btn convoca-btn-outline" style="margin-left:5px;">📄
						<?php esc_html_e( 'Exportar PDF', 'convoca-members' ); ?>
					</a>
					<?php else : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=convoca-license' ) ); ?>"
						class="convoca-btn convoca-btn-outline convoca-btn--pro" style="margin-left:5px;" title="<?php esc_attr_e( 'Disponible en PRO', 'convoca-members' ); ?>">🔒
						<?php esc_html_e( 'Exportar PDF (PRO)', 'convoca-members' ); ?>
					</a>
					<?php endif; ?>
				</p>

				<?php $this->render_csv_modal(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ── Stats bar ─────────────────────────────── */

	private function render_stats_bar(): void {
		global $wpdb;

		// Los mismos estados que lista la tabla: si el contador miraba solo `publish`, una ficha en
		// `pending` salía en la tabla y no sumaba en ningún marcador (Total 0 con una fila).
		$estados_sql = implode( ', ', array_fill( 0, count( Admin_List::ESTADOS_LISTADOS ), '%s' ) );

		// Una consulta agrupada por el valor guardado y la categoría se decide en PHP con
		// `Estados::categoria()`: el estado legado `pendiente` cuenta en Pendientes y no queda en 0
		// (members#232).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders generados, no datos.
		$filas = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.meta_value AS estado, COUNT(*) AS total FROM {$wpdb->postmeta} pm
				 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = '_convoca_estado_miembro'
				   AND p.post_type = 'miembro' AND p.post_status IN ( {$estados_sql} )
				 GROUP BY pm.meta_value",
				Admin_List::ESTADOS_LISTADOS
			)
		);

		$por_categoria = array(
			'activo'    => 0,
			'pendiente' => 0,
			'baja'      => 0,
			'otro'      => 0,
		);
		foreach ( (array) $filas as $fila ) {
			$categoria                    = Estados::categoria( (string) ( $fila->estado ?? '' ) );
			$por_categoria[ $categoria ] += (int) ( $fila->total ?? 0 );
		}

		// Members without any estado meta are treated as "pendiente_documentacion".
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders generados, no datos.
		$sin_estado = (int) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders generados, no datos.
				"SELECT COUNT(*) FROM {$wpdb->posts} p
				 WHERE p.post_type = 'miembro' AND p.post_status IN ( {$estados_sql} )
				   AND NOT EXISTS (
					   SELECT 1 FROM {$wpdb->postmeta} pm
					    WHERE pm.post_id = p.ID AND pm.meta_key = '_convoca_estado_miembro'
				   )",
				Admin_List::ESTADOS_LISTADOS
			)
		);
		$por_categoria['pendiente'] += $sin_estado;

		// Total = todas las fichas listadas (lo mismo que suma la tabla).
		$total = array_sum( $por_categoria );
		?>
		<div class="conv-stats-bar">
			<div class="conv-stat"><span class="conv-stat-num">
					<?php echo (int) $por_categoria['activo']; ?>
				</span> <?php esc_html_e( 'Activos', 'convoca-members' ); ?></div>
			<div class="conv-stat"><span class="conv-stat-num">
					<?php echo (int) $por_categoria['pendiente']; ?>
				</span> <?php esc_html_e( 'Pendientes', 'convoca-members' ); ?></div>
			<div class="conv-stat"><span class="conv-stat-num">
					<?php echo (int) $por_categoria['baja']; ?>
				</span> <?php esc_html_e( 'Bajas', 'convoca-members' ); ?></div>
			<div class="conv-stat"><span class="conv-stat-num">
					<?php echo (int) $total; ?>
				</span> <?php esc_html_e( 'Total', 'convoca-members' ); ?></div>
		</div>
		<?php
	}

	/* ── Detail view ───────────────────────────── */

	private function render_detail( int $post_id ): void {
		$post = get_post( $post_id );
		if ( ! $post || $post->post_type !== 'miembro' ) {
			echo '<div class="wrap conv-members-page"><p>Miembro no encontrado.</p></div>';
			return;
		}

		$meta = fn( string $key ) => get_post_meta( $post_id, '_convoca_' . $key, true );
		// Normaliza valores legados (`pendiente` → `pendiente_documentacion`, members#228): sin esto el
		// desplegable «Cambiar estado» salía vacío y el cambio respondía «Estado no válido.».
		$estado             = Estados::normalizar( (string) ( $meta( 'estado_miembro' ) ?: 'pendiente_documentacion' ) );
		$estado_desconocido = ! in_array( $estado, Estados::STATES, true );
		$transiciones       = Estados::TRANSITIONS[ $estado ] ?? Estados::TRANSITIONS['pendiente_documentacion'];
		$history            = Estados::get_history( $post_id );
		// El mismo origen que el listado: si no, la ficha y la lista se contradicen (members#28).
		$tipo_miembro = \Convoca\Members\Roles_Miembro::etiqueta_tipo_miembro( (int) $post_id );
		?>
		<div class="wrap conv-members-page">
			<p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=conv-members' ) ); ?>">← <?php esc_html_e( 'Listado', 'convoca-members' ); ?></a>
			</p>
			<h1>
				<?php echo esc_html( $post->post_title ); ?>
				<?php echo wp_kses_post( Estados::badge_html( $estado ) ); ?>
			</h1>
			<?php
			// El carnet digital va en el plan gratuito —es uno de sus ganchos y así lo anuncia la web— así
			// que se sirve sin licencia. Estaba detrás de `pdf_memories`, que es la clave de las memorias
			// PDF: la puerta equivocada (issue core#17).
			?>
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=convoca_pdf_card&member_id=' . $post_id ), 'convoca_pdf_card_' . $post_id ) ); ?>"
				class="page-title-action" target="_blank">🪪 <?php esc_html_e( 'Ver Tarjeta', 'convoca-members' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Admin_Member_Editor::SLUG . '&id=' . $post_id ) ); ?>"
				class="page-title-action"><?php esc_html_e( '✏️ Editar', 'convoca-members' ); ?></a>
			<hr class="wp-header-end">

			<div class="conv-detail-grid">
				<div class="conv-detail-card">
					<h2><?php esc_html_e( 'Datos personales', 'convoca-members' ); ?></h2>
					<table class="widefat striped">
						<tr>
							<th><?php esc_html_e( 'Email', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'email' ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'DNI', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'dni' ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Teléfono', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'telefono' ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'WhatsApp', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'whatsapp' ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Dirección', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'direccion' ) . ', ' . $meta( 'municipio' ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'F. Nacimiento', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'fecha_nacimiento' ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Tipo', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $tipo_miembro ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Plan', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( CPT_Miembro::etiqueta_plan( (string) ( $meta( 'sub_plan' ) ?: $meta( 'plan' ) ) ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Forma de pago', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'forma_pago' ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Alta', 'convoca-members' ); ?></th>
							<td>
								<?php echo get_the_date( 'd/m/Y', $post ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Renovación', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'fecha_renovacion' ) ); ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'RGPD', 'convoca-members' ); ?></th>
							<td>
								<?php echo esc_html( $meta( 'rgpd_version' ) ); ?> —
								<?php echo esc_html( $meta( 'rgpd_timestamp' ) ); ?>
							</td>
						</tr>
					</table>
				</div>

				<div class="conv-detail-card">
					<h2><?php esc_html_e( 'Cambiar estado', 'convoca-members' ); ?></h2>
					<?php if ( $estado_desconocido ) : ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: valor guardado del estado. */
								esc_html__( 'El estado guardado («%s») no es un estado de la máquina actual. Se ofrecen las transiciones del estado pendiente de documentación; al guardar el cambio quedará regularizado.', 'convoca-members' ),
								esc_html( $estado )
							);
							?>
						</p>
					<?php endif; ?>
					<form id="conv-members-state-form">
						<input type="hidden" name="post_id" value="<?php echo (int) $post_id; ?>">
						<label for="conv-new-state"><?php esc_html_e( 'Nuevo estado', 'convoca-members' ); ?></label>
						<select id="conv-new-state" name="nuevo_estado">
							<?php foreach ( $transiciones as $target ) : ?>
								<option value="<?php echo esc_attr( $target ); ?>">
									<?php echo esc_html( Estados::labels()[ $target ] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<label for="conv-state-nota"><?php esc_html_e( 'Nota (opcional)', 'convoca-members' ); ?></label>
						<input type="text" id="conv-state-nota" name="nota" placeholder="<?php esc_attr_e( 'Nota (opcional)', 'convoca-members' ); ?>" style="margin-top:.5rem;width:100%">
						<button type="submit" class="button button-primary" style="margin-top:.5rem"><?php esc_html_e( 'Cambiar estado', 'convoca-members' ); ?></button>
					</form>

					<h2 style="margin-top:1.5rem"><?php esc_html_e( 'Historial', 'convoca-members' ); ?></h2>
					<?php if ( empty( $history ) ) : ?>
						<p><?php esc_html_e( 'Sin historial todavía.', 'convoca-members' ); ?></p>
					<?php else : ?>
						<table class="widefat striped">
							<thead>
								<tr>
									<th><?php esc_html_e( 'De', 'convoca-members' ); ?></th>
									<th><?php esc_html_e( 'A', 'convoca-members' ); ?></th>
									<th><?php esc_html_e( 'Fecha', 'convoca-members' ); ?></th>
									<th><?php esc_html_e( 'Nota', 'convoca-members' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( array_reverse( $history ) as $entry ) : ?>
									<tr>
										<td>
											<?php echo esc_html( Estados::labels()[ $entry['de'] ] ?? $entry['de'] ); ?>
										</td>
										<td>
											<?php echo esc_html( Estados::labels()[ $entry['a'] ] ?? $entry['a'] ); ?>
										</td>
										<td>
											<?php echo esc_html( $entry['fecha'] ); ?>
										</td>
										<td>
											<?php echo esc_html( $entry['nota'] ); ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			</div>

			<!-- Logs Section -->
			<div class="conv-detail-card" style="margin-top: 2rem;">
				<h2><?php esc_html_e( 'Registros de actividad', 'convoca-members' ); ?></h2>
				<?php
				global $wpdb;
				$table_logs = $wpdb->prefix . 'convoca_logs';
				$logs       = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM $table_logs WHERE object_id = %d ORDER BY created_at DESC LIMIT 20",
						$post_id
					)
				);

				if ( $logs ) :
					?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th style="width: 170px;"><?php esc_html_e( 'Fecha', 'convoca-members' ); ?></th>
								<th style="width: 100px;"><?php esc_html_e( 'Nivel', 'convoca-members' ); ?></th>
								<th><?php esc_html_e( 'Mensaje', 'convoca-members' ); ?></th>
								<th><?php esc_html_e( 'Contexto', 'convoca-members' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $logs as $log ) : ?>
								<tr>
									<td><?php echo esc_html( $log->created_at ); ?></td>
									<td>
										<span style="padding: 2px 6px; border-radius: 3px; font-weight: bold; background:
										<?php
											echo $log->level === 'error' ? '#d63638' : ( $log->level === 'warning' ? '#eba313' : '#72aee6' );
										?>
										; color: #fff; font-size: 10px;">
											<?php echo esc_html( strtoupper( $log->level ) ); ?>
										</span>
									</td>
									<td><?php echo esc_html( $log->message ); ?></td>
									<td><code><?php echo esc_html( $log->context ); ?></code></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p><?php esc_html_e( 'No hay registros de actividad para este miembro.', 'convoca-members' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/* ── Settings page (delegates) ─────────────── */

	public function render_settings_page(): void {
		$settings = new Admin_Settings();
		$settings->render();
	}

	public function render_logs_page(): void {
		Admin_Logs::render();
	}

	/* ── Dashboard widget ──────────────────────── */

	public function dashboard_widget(): void {
		wp_add_dashboard_widget(
			'convoca_members_widget',
			__( '🍁 Miembros Convoca', 'convoca-members' ),
			function () {
				global $wpdb;

				// Mismos estados que la tabla y la barra de arriba: este widget también decía «0 de 0»
				// con fichas que sí salían en el listado.
				$estados = implode( ', ', array_fill( 0, count( Admin_List::ESTADOS_LISTADOS ), '%s' ) );
				$total   = (int) $wpdb->get_var(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders generados, no datos.
						"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'miembro' AND post_status IN ( {$estados} )",
						Admin_List::ESTADOS_LISTADOS
					)
				);
				$activos = (int) $wpdb->get_var(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders generados, no datos.
						"SELECT COUNT(*) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
						 WHERE pm.meta_key = '_convoca_estado_miembro' AND pm.meta_value = 'activo'
						   AND p.post_type = 'miembro' AND p.post_status IN ( {$estados} )",
						Admin_List::ESTADOS_LISTADOS
					)
				);
				echo '<p>' . wp_kses(
					/* translators: 1: active count, 2: total count */
					sprintf( __( '<strong>%1$d</strong> activos de <strong>%2$d</strong> registrados.', 'convoca-members' ), (int) $activos, (int) $total ),
					array( 'strong' => array() )
				) . '</p>';
				echo '<a href="' . esc_url( admin_url( 'admin.php?page=conv-members' ) ) . '" class="button">' . esc_html__( 'Ver listado completo', 'convoca-members' ) . '</a>';
			}
		);
	}

	/* ── AJAX: Quick state change ──────────────── */

	public function ajax_change_state(): void {
		check_ajax_referer( 'convoca_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'gestionar_miembros' ) ) {
			wp_send_json_error( __( 'Sin permisos.', 'convoca-members' ) );
		}

		$post_data = wp_unslash( $_POST );
		$post_id   = (int) ( $post_data['post_id'] ?? 0 );
		$state     = sanitize_text_field( $post_data['nuevo_estado'] ?? '' );
		$note      = sanitize_text_field( $post_data['nota'] ?? '' );

		$result = Estados::change( $post_id, $state, $note );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		wp_send_json_success(
			array(
				'estado' => $state,
				'badge'  => Estados::badge_html( $state ),
			)
		);
	}



	public function ajax_log_whatsapp(): void {
		check_ajax_referer( 'convoca_admin_nonce', 'nonce' );
		// `?? 0` aquí no protege de nada: se evalúa **después** de leer la clave. Si no existe, PHP 8 emite
		// `Undefined array key "post_id"` y sigue con `null`. En producción es un warning por petición
		// (members#68).
		$post_id = isset( $_POST['post_id'] ) ? (int) wp_unslash( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'No tienes permisos.', 'convoca-members' ) );
		}

		$now = current_time( 'mysql' );
		update_post_meta( $post_id, '_convoca_ultimo_contacto_whatsapp', $now );
		update_post_meta( $post_id, '_convoca_ultimo_contacto', $now );

		\Convoca\Core\Logger::info(
			__( 'Se ha iniciado contacto por WhatsApp desde el panel de administración.', 'convoca-members' ),
			'Members/Audit',
			$post_id
		);
		wp_send_json_success();
	}

	/* ── CSV export modal ──────────────────────── */

	private function render_csv_modal(): void {
		$columns = CSV_Exporter::get_available_columns();
		$saved   = CSV_Exporter::get_user_columns();
		?>
		<div id="conv-csv-modal" class="conv-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="conv-csv-modal-title" style="display:none;">
			<div class="conv-modal-content">
				<div class="conv-modal-header">
					<h2 id="conv-csv-modal-title"><?php esc_html_e( '📥 Exportar CSV — Seleccionar columnas', 'convoca-members' ); ?></h2>
					<button type="button" class="conv-modal-close" aria-label="<?php esc_attr_e( 'Cerrar', 'convoca-members' ); ?>">&times;</button>
				</div>
				<div class="conv-modal-body">
					<p class="description"><?php esc_html_e( 'Selecciona las columnas que quieres incluir en la exportación.', 'convoca-members' ); ?></p>
					<div class="conv-columns-grid">
						<?php foreach ( $columns as $key => $label ) : ?>
							<label class="conv-column-checkbox">
								<input type="checkbox" name="csv_col[]" value="<?php echo esc_attr( $key ); ?>"
									<?php checked( in_array( $key, $saved ?? array_keys( $columns ), true ) ); ?>>
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="conv-modal-footer">
					<button type="button" id="conv-csv-export-selected" class="button button-primary">
						<?php esc_html_e( 'Exportar seleccionadas', 'convoca-members' ); ?>
					</button>
					<button type="button" id="conv-csv-export-all" class="button">
						<?php esc_html_e( 'Exportar todo', 'convoca-members' ); ?>
					</button>
					<button type="button" id="conv-csv-restore-default" class="button">
						<?php esc_html_e( 'Restaurar defecto', 'convoca-members' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	public function handle_export_members_pdf(): void {
		if ( ! wp_verify_nonce( wp_unslash( $_GET['_wpnonce'] ?? '' ), 'convoca_export_members_pdf' ) ) {
			wp_die( esc_html__( 'Nonce inválido.', 'convoca-members' ) );
		}
		// El mismo permiso que el CSV: el PDF lleva el censo completo (DNI, correo y teléfono), así
		// que no puede valer menos que la exportación a CSV (auditoría 2026-12, members#185).
		if ( ! current_user_can( 'convoca_export_members' ) ) {
			wp_die( esc_html__( 'No tienes permisos.', 'convoca-members' ) );
		}

		$args  = array(
			'post_type'      => 'miembro',
			'posts_per_page' => 5000,
			'post_status'    => 'publish',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		);
		$query = new \WP_Query( $args );

		$headers = array( __( 'Nombre', 'convoca-members' ), __( 'Email', 'convoca-members' ), __( 'DNI', 'convoca-members' ), __( 'Plan', 'convoca-members' ), __( 'Estado', 'convoca-members' ), __( 'Teléfono', 'convoca-members' ) );
		$rows    = array();
		foreach ( (array) $query->posts as $post ) {
			$rows[] = array(
				$post->post_title,
				get_post_meta( $post->ID, '_convoca_email', true ),
				// Por `dni()` y no por `leer_meta()`: descifrar un DNI deja rastro de auditoría
				// («DNI descifrado»), y saltárselo dejaba la exportación invisible en los registros.
				Datos_Socio::dni( (int) $post->ID, 'export' ),
				get_post_meta( $post->ID, '_convoca_plan', true ),
				get_post_meta( $post->ID, '_convoca_estado_miembro', true ) ?: '—',
				get_post_meta( $post->ID, '_convoca_telefono', true ),
			);
		}

		\Convoca\Core\convoca_export_pdf( __( 'Listado de Miembros', 'convoca-members' ), $headers, $rows, 'socios-convoca' );
	}
}
