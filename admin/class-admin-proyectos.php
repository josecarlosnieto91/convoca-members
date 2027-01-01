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
 * Admin view for volunteer projects.
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Admin_Proyectos extends \WP_List_Table {

	use \Convoca\Core\Admin\Andamiaje_Admin;

	/**
	 * Ganchos de la pantalla, en una lista en vez del constructor copiado.
	 *
	 * Los ganchos, el orden y las prioridades son los de antes; lo que cambia es dónde está escrito el
	 * constructor, que era el mismo (copiado) en las seis pantallas del ecosistema. Esta clase hereda de
	 * `\WP_List_Table`, así que usa el trait: PHP no tiene herencia múltiple y el andamiaje compartido
	 * vive en un solo sitio (`Convoca\Core\Admin\Andamiaje_Admin`).
	 *
	 * @return array<string, string|array<int, int|string>> Gancho => método de esta clase (o [método, prioridad]).
	 */
	protected function ganchos(): array {
		return array(
			'admin_menu'                                => 'add_menu',
			'admin_post_convoca_save_proyecto_admin'    => 'handle_save_admin',
			'admin_enqueue_scripts'                     => 'enqueue_assets',
			// El editor propio al que se llevan post.php y post-new.php.
			'load-post-new.php'                         => 'redirigir_editor_propio',
			'load-post.php'                             => 'redirigir_editor_propio',
			'admin_bar_menu'                            => array( 'apuntar_nodo_barra', 80 ),
			'admin_post_convoca_export_proyectos_csv'   => 'handle_export_csv',
		);
	}

	/**
	 * Editor propio de los proyectos: al que se lleva el editor estándar de WordPress.
	 *
	 * @return array{tipo: string, slug: string}
	 */
	protected function editor_propio(): ?array {
		return array(
			'tipo' => CPT_Proyecto::POST_TYPE,
			'slug' => 'conv-proyecto-editor',
		);
	}

	/**
	 * Nodo «Añadir nuevo» de la barra de administración.
	 *
	 * @return array{nodo: string, slug: string}
	 */
	protected function nodo_barra(): ?array {
		return array(
			'nodo' => 'new-proyecto',
			'slug' => 'conv-proyecto-editor',
		);
	}

	/**
	 * Enqueue assets for the custom editor.
	 */
	public function enqueue_assets( mixed $hook ): void {
		if ( strpos( $hook, 'conv-proyecto-editor' ) !== false ) {
			$this->encolar_estilo_comun();
		}
	}

	/**
	 * Initialize WP_List_Table (must be called after admin screen is available).
	 */
	private function init_table(): void {
		parent::__construct(
			array(
				'singular' => 'proyecto',
				'plural'   => 'proyectos',
				'ajax'     => false,
			)
		);
	}

	public function add_menu(): void {
		$this->registrar_subpagina(
			'conv-members',
			__( 'Proyectos', 'convoca-members' ),
			__( 'Proyectos', 'convoca-members' ),
			'gestionar_miembros',
			'conv-proyectos',
			array( $this, 'render_page' )
		);

		// El alta no es un submenú: es una acción del listado de Proyectos (botón «Añadir nuevo»),
		// como en Voluntarios (members#221). La página sigue existiendo, oculta, para su URL directa.
		$this->registrar_subpagina(
			null,
			__( 'Añadir proyecto', 'convoca-members' ),
			__( 'Añadir proyecto', 'convoca-members' ),
			'gestionar_miembros',
			'conv-proyecto-editor',
			array( $this, 'render_editor' )
		);
	}

	public function render_page(): void {
		$this->init_table();
		$this->prepare_items();
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Proyectos de Voluntariado', 'convoca-members' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=proyecto' ) ); ?>" class="page-title-action">
				<?php esc_html_e( 'Añadir nuevo', 'convoca-members' ); ?>
			</a>
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=convoca_export_proyectos_csv' ), 'convoca_export_proyectos' ) ); ?>" class="convoca-btn convoca-btn-outline" style="margin-left:10px;">
				📥 <?php esc_html_e( 'Exportar CSV', 'convoca-members' ); ?>
			</a>
			<hr class="wp-header-end">

			<form method="get">
				<input type="hidden" name="post_type" value="miembro">
				<input type="hidden" name="page" value="conv-proyectos">
				<?php
				$this->search_box( __( 'Buscar proyectos', 'convoca-members' ), 'proyecto' );
				$this->display();
				?>
			</form>
		</div>
		<style>
			.column-fecha_inicio, .column-fecha_fin { width: 120px; }
			.column-responsable { width: 150px; }
			.column-activo { width: 80px; }
		</style>
		<?php
	}

	public function handle_export_csv(): void {
		if ( ! wp_verify_nonce( wp_unslash( $_GET['_wpnonce'] ?? '' ), 'convoca_export_proyectos' ) ) {
			wp_die( esc_html__( 'Nonce inválido.', 'convoca-members' ) );
		}
		if ( ! current_user_can( 'gestionar_miembros' ) ) {
			wp_die( esc_html__( 'No tienes permisos.', 'convoca-members' ) );
		}

		$args = array(
			'post_type'      => CPT_Proyecto::POST_TYPE,
			'posts_per_page' => -1,
			'post_status'    => array( 'publish', 'draft' ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$search = sanitize_text_field( $_GET['s'] ?? '' );
		if ( $search ) {
			$args['s'] = $search;
		}

		$query    = new \WP_Query( $args );
		$filename = 'convoca-proyectos-' . wp_date( 'Y-m-d' ) . '.csv';

		// La ceremonia del CSV vive en el núcleo: cabeceras, BOM, separador y escapado por celda en
		// un solo flujo. Aquí salía con el separador por omisión de PHP y con celdas sin proteger.
		\Convoca\Core\Utils::stream_csv(
			$filename,
			array(
				__( 'Título', 'convoca-members' ),
				__( 'Inicio', 'convoca-members' ),
				__( 'Fin', 'convoca-members' ),
				__( 'Responsable', 'convoca-members' ),
				__( 'Activo', 'convoca-members' ),
				__( 'Descripción', 'convoca-members' ),
			),
			( static function () use ( $query ) {
				foreach ( (array) $query->posts as $post ) {
					$responsable_id   = (int) get_post_meta( $post->ID, '_convoca_responsable', true );
					$responsable_user = $responsable_id ? get_userdata( $responsable_id ) : false;
					$responsable      = $responsable_user instanceof \WP_User ? $responsable_user->display_name : '';

					yield array(
						$post->post_title,
						get_post_meta( $post->ID, '_convoca_fecha_inicio', true ),
						get_post_meta( $post->ID, '_convoca_fecha_fin', true ),
						$responsable,
						get_post_meta( $post->ID, '_convoca_activo', true ) === '1' ? __( 'Sí', 'convoca-members' ) : __( 'No', 'convoca-members' ),
						wp_trim_words( $post->post_content, 30 ),
					);
				}
			} )()
		);

		exit;
	}

	public function get_columns() {
		return array(
			'cb'           => __( '<input type="checkbox" />', 'convoca-members' ),
			'title'        => __( 'Título', 'convoca-members' ),
			'fecha_inicio' => __( 'Inicio', 'convoca-members' ),
			'fecha_fin'    => __( 'Fin', 'convoca-members' ),
			'responsable'  => __( 'Responsable', 'convoca-members' ),
			'activo'       => __( 'Activo', 'convoca-members' ),
		);
	}

	protected function get_sortable_columns() {
		return array(
			'title'        => array( 'title', false ),
			'fecha_inicio' => array( 'fecha_inicio', false ),
			'fecha_fin'    => array( 'fecha_fin', false ),
		);
	}

	public function prepare_items(): void {
		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$search       = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';

		$args = array(
			'post_type'      => CPT_Proyecto::POST_TYPE,
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => $per_page,
			'offset'         => ( $current_page - 1 ) * $per_page,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);

		if ( $search ) {
			$args['s'] = $search;
		}

		$query       = new \WP_Query( $args );
		$this->items = (array) $query->posts;

		$this->set_pagination_args(
			array(
				'total_items' => $query->found_posts,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $query->found_posts / $per_page ),
			)
		);

		$this->_column_headers = array(
			$this->get_columns(),
			array(),
			$this->get_sortable_columns(),
		);
	}

	/**
	 * Render a table column.
	 *
	 * @param \WP_Post $item Row item.
	 * @return mixed
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="bulk-delete[]" value="%s" />', $item->ID );
	}

	/**
	 * Render a table column.
	 *
	 * @param \WP_Post $item Row item.
	 * @return mixed
	 */
	public function column_default( $item, $column_name ) {
		$meta = CPT_Proyecto::get_meta( $item->ID );

		switch ( $column_name ) {
			case 'title':
				$edit_link = (string) get_edit_post_link( $item->ID );

				// El CPT `proyecto` no es público, así que `get_edit_post_link()` devuelve vacío y el
				// título se pintaba como `<a href="">`: un enlace que no lleva a ningún sitio
				// (members#218). La ficha propia del producto sí tiene URL.
				if ( '' === $edit_link ) {
					$edit_link = admin_url( 'admin.php?page=conv-proyecto-editor&id=' . (int) $item->ID );
				}

				return sprintf(
					'<strong><a href="%s">%s</a></strong>',
					esc_url( $edit_link ),
					esc_html( $item->post_title )
				);

			case 'fecha_inicio':
				// `?? '—'` solo cubre la clave ausente: si existe **vacía** devuelve `''` y la celda sale en blanco
				// mientras «Fin» pinta raya. Las dos fechas se pintan igual (members#69).
				$inicio = $meta['fecha_inicio'] ?? '';
				return $inicio ? esc_html( $inicio ) : '—';

			case 'fecha_fin':
				$fin = $meta['fecha_fin'] ?? '';
				if ( $fin && $fin < current_time( 'mysql' ) ) {
					return '<span style="color:#d63638;">' . esc_html( $fin ) . '</span>';
				}
				return $fin ?: '—';

			case 'responsable':
				$resp_id = $meta['responsable'] ?? '';
				if ( $resp_id ) {
					$user = get_userdata( $resp_id );
					return $user ? esc_html( $user->display_name ) : '—';
				}
				return '—';

			case 'activo':
				$activo = $meta['activo'] ?? '0';
				return $activo === '1'
					? '<span style="color:#00a32a;">✓ ' . __( 'Sí', 'convoca-members' ) . '</span>'
					: '<span style="color:#646970;">—</span>';

			default:
				return '';
		}
	}

	public function no_items(): void {
		esc_html_e( 'No se encontraron proyectos.', 'convoca-members' );
	}

	/**
	 * Render the custom editor page.
	 */
	public function render_editor(): void {
		$post_id  = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$proyecto = $post_id ? get_post( $post_id ) : null;
		$meta     = $post_id ? CPT_Proyecto::get_meta( $post_id ) : array(
			'fecha_inicio' => wp_date( 'Y-m-d' ),
			'fecha_fin'    => '',
			'responsable'  => get_current_user_id(),
			'activo'       => '1',
		);

		$title = $proyecto ? __( 'Editar Proyecto', 'convoca-members' ) : __( 'Nuevo Proyecto', 'convoca-members' );
		$users = get_users( array( 'role__in' => array( 'administrator', 'shop_manager', 'monitor' ) ) );

		?>
		<div class="wrap convoca-admin">
			<h1><?php echo esc_html( $title ); ?></h1>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="conv-form-custom">
				<input type="hidden" name="action" value="convoca_save_proyecto_admin">
				<input type="hidden" name="id" value="<?php echo esc_attr( (string) $post_id ); ?>">
				<?php wp_nonce_field( 'convoca_save_proyecto_nonce' ); ?>

				<div class="conv-grid conv-grid--2">
					<div class="conv-card">
						<div class="conv-card-header">
							<h2><?php esc_html_e( 'Información General', 'convoca-members' ); ?></h2>
						</div>
						<div class="conv-card-body">
							<div class="conv-field">
								<label for="title"><?php esc_html_e( 'Nombre del Proyecto', 'convoca-members' ); ?> *</label>
								<input type="text" name="post_title" id="title" value="<?php echo $proyecto ? esc_attr( $proyecto->post_title ) : ''; ?>" required class="widefat">
							</div>

							<div class="convoca-field">
								<label for="description"><?php esc_html_e( 'Descripción / Objetivos', 'convoca-members' ); ?></label>
								<textarea name="post_content" id="description" rows="10"><?php echo $proyecto ? esc_textarea( $proyecto->post_content ) : ''; ?></textarea>
							</div>
						</div>
					</div>

					<div class="conv-card">
						<div class="conv-card-header">
							<h2><?php esc_html_e( 'Configuración y Fechas', 'convoca-members' ); ?></h2>
						</div>
						<div class="conv-card-body">
							<div class="conv-field">
								<label for="fecha_inicio"><?php esc_html_e( 'Fecha de Inicio', 'convoca-members' ); ?> *</label>
								<input type="date" name="fecha_inicio" id="fecha_inicio" value="<?php echo esc_attr( $meta['fecha_inicio'] ); ?>" required>
							</div>

							<div class="conv-field">
								<label for="fecha_fin"><?php esc_html_e( 'Fecha de Fin (opcional)', 'convoca-members' ); ?></label>
								<input type="date" name="fecha_fin" id="fecha_fin" value="<?php echo esc_attr( $meta['fecha_fin'] ); ?>">
							</div>

							<div class="conv-field">
								<label for="responsable"><?php esc_html_e( 'Responsable', 'convoca-members' ); ?></label>
								<select name="responsable" id="responsable">
									<?php foreach ( $users as $user ) : ?>
										<option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $meta['responsable'], $user->ID ); ?>>
											<?php echo esc_html( $user->display_name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="conv-field">
								<label>
									<input type="checkbox" name="activo" value="1" <?php checked( $meta['activo'], '1' ); ?>>
									<?php esc_html_e( 'Proyecto Activo', 'convoca-members' ); ?>
								</label>
							</div>
						</div>
					</div>
				</div>

				<div class="conv-form-actions">
					<?php submit_button( __( 'Guardar Proyecto', 'convoca-members' ), 'primary', 'submit', false ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=conv-proyectos' ) ); ?>" class="button"><?php esc_html_e( 'Cancelar', 'convoca-members' ); ?></a>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle save from admin form.
	 */
	public function handle_save_admin(): void {
		check_admin_referer( 'convoca_save_proyecto_nonce' );

		if ( ! current_user_can( 'gestionar_miembros' ) ) {
			wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'convoca-members' ) );
		}

		$post_id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$title   = sanitize_text_field( wp_unslash( $_POST['post_title'] ) );
		$content = wp_kses_post( wp_unslash( $_POST['post_content'] ) );

		$post_data = array(
			'post_type'    => CPT_Proyecto::POST_TYPE,
			'post_title'   => $title,
			'post_content' => $content,
			'post_status'  => 'publish',
		);

		if ( $post_id ) {
			$post_data['ID'] = $post_id;
			$result          = wp_update_post( $post_data, true );
		} else {
			$result  = wp_insert_post( $post_data, true );
			$post_id = $result;
		}

		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}

		$post_id = (int) $result;

		// Save Meta.
		update_post_meta( $post_id, '_convoca_fecha_inicio', sanitize_text_field( wp_unslash( $_POST['fecha_inicio'] ) ) );
		update_post_meta( $post_id, '_convoca_fecha_fin', sanitize_text_field( wp_unslash( $_POST['fecha_fin'] ) ) );
		update_post_meta( $post_id, '_convoca_responsable', (int) $_POST['responsable'] );
		update_post_meta( $post_id, '_convoca_activo', isset( $_POST['activo'] ) ? '1' : '0' );

		wp_safe_redirect( admin_url( 'admin.php?page=conv-proyectos&message=saved' ) );
		exit;
	}
}
