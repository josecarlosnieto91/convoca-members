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
 * Admin view for volunteering hours.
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

class Admin_Horas extends \WP_List_Table {

	use \Convoca\Core\Admin\Andamiaje_Admin;

	/** Cuántos socios caben en el desplegable del editor antes de pasar a la busqueda. */
	private const MAX_SOCIOS_DESPLEGABLE = 500;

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
			'admin_menu'                          => 'add_menu',
			'admin_post_convoca_process_horas'    => 'process_action',
			'admin_post_convoca_save_hours_admin' => 'handle_save_admin',
			'admin_enqueue_scripts'               => 'enqueue_assets',
			'load-post-new.php'                   => 'redirect_to_custom_editor',
			'load-post.php'                       => 'redirect_to_custom_editor',
			'admin_post_convoca_export_horas_csv' => 'handle_export_csv',
		);
	}

	/**
	 * Register submenu pages under Miembros (list + hidden custom editor).
	 * The dashboard "Horas voluntariado" button points to page=conv-horas;
	 * load-post-(new).php redirects registro_hora to page=conv-horas-editor.
	 */
	public function add_menu(): void {
		$this->registrar_subpagina(
			'conv-members',
			__( 'Horas de Voluntariado', 'convoca-members' ),
			__( 'Horas', 'convoca-members' ),
			'gestionar_miembros',
			'conv-horas',
			array( $this, 'render_page' )
		);

		// El alta no es un submenú: es una acción del listado de Horas (botón «Añadir nuevo»), como
		// en Voluntarios (members#221). La página sigue existiendo, oculta, para su URL directa.
		$this->registrar_subpagina(
			null,
			__( 'Añadir horas de voluntariado', 'convoca-members' ),
			__( 'Añadir horas', 'convoca-members' ),
			'gestionar_miembros',
			'conv-horas-editor',
			array( $this, 'render_editor_page' )
		);
	}

	/**
	 * Initialize WP_List_Table (must be called after admin screen is available).
	 */
	private function init_table(): void {
		parent::__construct(
			array(
				'singular' => 'hora',
				'plural'   => 'horas',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Enqueue assets for the custom editor.
	 */
	public function enqueue_assets( mixed $hook ): void {
		if ( strpos( $hook, 'conv-horas-editor' ) !== false ) {
			$this->encolar_estilo_comun();
		}
	}

	/**
	 * Redirect standard post editor to custom editor.
	 */
	public function redirect_to_custom_editor(): void {
		$screen = get_current_screen();
		if ( $screen && $screen->id === 'registro_hora' ) {
			if ( $screen->action === 'add' ) {
				wp_safe_redirect( admin_url( 'admin.php?page=conv-horas-editor' ) );
				exit;
			} else {
				$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
				if ( $post_id ) {
					wp_safe_redirect( admin_url( 'admin.php?page=conv-horas-editor&id=' . $post_id ) );
					exit;
				}
			}
		}
	}

	/**
	 * Handle save from admin form.
	 */
	public function handle_save_admin(): void {
		check_admin_referer( 'convoca_save_hours_nonce' );

		if ( ! current_user_can( 'gestionar_miembros' ) ) {
			wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'convoca-members' ) );
		}

		$data = array(
			'id'           => isset( $_POST['id'] ) ? (int) $_POST['id'] : 0,
			'miembro_id'   => (int) $_POST['miembro_id'],
			'fecha'        => sanitize_text_field( wp_unslash( $_POST['fecha'] ) ),
			'horas'        => (float) $_POST['horas'],
			// Sin proyectos el desplegable no se pinta: el campo puede no venir (members#215).
			'proyecto_id'  => isset( $_POST['proyecto_id'] ) ? (int) $_POST['proyecto_id'] : 0,
			// Opcional como `proyecto_id`: sin actividad el campo no viene y PHP 8 avisaba
			// «Undefined array key» en cada guardado (members#220).
			'actividad_id' => isset( $_POST['actividad_id'] ) ? (int) $_POST['actividad_id'] : 0,
			'tareas'       => sanitize_textarea_field( wp_unslash( $_POST['tareas'] ) ),
			'descripcion'  => sanitize_textarea_field( wp_unslash( $_POST['descripcion'] ) ),
			'estado'       => sanitize_text_field( wp_unslash( $_POST['estado'] ) ),
			'nota_admin'   => isset( $_POST['nota_admin'] ) ? sanitize_textarea_field( wp_unslash( $_POST['nota_admin'] ) ) : '',
		);

		// Validar autoridad de aprobación también en el editor admin.
		$estado_solicitado = $data['estado'];
		if ( in_array( $estado_solicitado, array( 'aprobada', 'rechazada' ), true ) ) {
			$current_user_id = get_current_user_id();
			$current_user    = wp_get_current_user();
			$current_roles   = (array) $current_user->roles;
			$is_admin        = in_array( 'administrator', $current_roles, true );
			$is_monitor      = in_array( 'monitor_actividad', $current_roles, true );

			// Identificar a qué usuario pertenece este registro.
			$record_user_id = 0;
			$record_id      = $data['id'];
			if ( $record_id ) {
				$record_user_id = (int) get_post_meta( $record_id, '_convoca_usuario_id', true );
			}
			if ( ! $record_user_id ) {
				// El vínculo canónico de la ficha, no el correo: una ficha con otro correo que el
				// de su cuenta dejaba la identidad a 0 y se saltaba la regla de no autoaprobar
				// (members#188).
				$record_user_id = (int) get_post_meta( (int) $data['miembro_id'], '_convoca_user_id', true );
			}

			if ( ! $record_user_id && ! $is_admin ) {
				wp_die( esc_html__( 'No se puede identificar al voluntario de este registro: no se aprueba a ciegas.', 'convoca-members' ) );
			}

			$record_user       = $record_user_id ? get_userdata( $record_user_id ) : null;
			$record_roles      = $record_user ? (array) $record_user->roles : array();
			$record_is_monitor = in_array( 'monitor_actividad', $record_roles, true );

			if ( ! $is_admin ) {
				// No-admin aprobando/rechazando:.
				if ( $record_user_id > 0 && $record_user_id === $current_user_id ) {
					wp_die( esc_html__( 'No puedes aprobar o rechazar tus propias horas de voluntariado.', 'convoca-members' ) );
				}
				if ( $record_is_monitor ) {
					wp_die( esc_html__( 'Solo un administrador puede aprobar o rechazar las horas de los monitores.', 'convoca-members' ) );
				}
			}
		}

		$post_id = Hours_Manager::save_hours_record( $data, true );

		if ( is_wp_error( $post_id ) ) {
			// Una validación de formulario no es un 500 (members#215): se vuelve al editor con el
			// aviso y con lo que la persona había escrito, sin obligarla a rellenarlo otra vez.
			set_transient(
				'convoca_horas_form_' . get_current_user_id(),
				array(
					'error' => $post_id->get_error_message(), 'datos' => $data
				),
				5 * MINUTE_IN_SECONDS
			);

			$destino = admin_url( 'admin.php?page=conv-horas-editor' );
			if ( ! empty( $data['id'] ) ) {
				$destino = add_query_arg( 'id', (int) $data['id'], $destino );
			}

			wp_safe_redirect( $destino );
			exit;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=conv-horas&message=saved' ) );
		exit;
	}

	public function render_editor_page(): void {
		$record_id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$record    = $record_id ? get_post( $record_id ) : null;

		$miembro_id   = $record ? (int) get_post_meta( $record_id, '_convoca_member_id', true ) : 0;
		$fecha        = $record ? get_post_meta( $record_id, '_convoca_fecha', true ) : current_time( 'Y-m-d' );
		$horas        = $record ? get_post_meta( $record_id, '_convoca_horas', true ) : '';
		$proyecto_id  = $record ? (int) get_post_meta( $record_id, '_convoca_proyecto_id', true ) : 0;
		$actividad_id = $record ? (int) get_post_meta( $record_id, '_convoca_actividad_id', true ) : 0;
		$tareas       = $record ? get_post_meta( $record_id, '_convoca_tareas', true ) : '';
		$descripcion  = $record ? $record->post_content : '';
		$estado       = $record ? get_post_meta( $record_id, '_convoca_estado', true ) : 'pendiente';
		$nota_admin   = $record ? get_post_meta( $record_id, '_convoca_nota_admin', true ) : '';

		// Aviso de la vuelta anterior, con lo que se había escrito (members#215).
		$error_form = '';
		$previo     = get_transient( 'convoca_horas_form_' . get_current_user_id() );
		if ( is_array( $previo ) ) {
			delete_transient( 'convoca_horas_form_' . get_current_user_id() );
			$error_form = (string) ( $previo['error'] ?? '' );
			$datos      = is_array( $previo['datos'] ?? null ) ? $previo['datos'] : array();

			$miembro_id   = (int) ( $datos['miembro_id'] ?? $miembro_id );
			$fecha        = (string) ( $datos['fecha'] ?? $fecha );
			$horas        = (string) ( $datos['horas'] ?? $horas );
			$proyecto_id  = (int) ( $datos['proyecto_id'] ?? $proyecto_id );
			$actividad_id = (int) ( $datos['actividad_id'] ?? $actividad_id );
			$tareas       = (string) ( $datos['tareas'] ?? $tareas );
			$descripcion  = (string) ( $datos['descripcion'] ?? $descripcion );
			$estado       = (string) ( $datos['estado'] ?? $estado );
			$nota_admin   = (string) ( $datos['nota_admin'] ?? $nota_admin );
		}

		// Fetch options.
		// El desplegable traía **todas** las fichas en cada visita, con sus metas (members#211). Se acota
		// el lote y se apagan las cachés que no se usan: el desplegable solo necesita título e ID. Por
		// encima de este tope, el formulario usa la búsqueda de socios en vez del desplegable.
		$members  = get_posts(
			array(
				'post_type'              => 'miembro',
				'posts_per_page'         => self::MAX_SOCIOS_DESPLEGABLE,
				'post_status'            => 'publish',
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$projects = get_posts(
			array(
				'post_type'      => 'proyecto',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		// Fetch recent activities.
		$activities = get_posts(
			array(
				'post_type'      => 'actividad',
				'posts_per_page' => 30,
				'post_status'    => 'publish',
				'meta_key'       => '_convoca_fecha_inicio',
				'orderby'        => 'meta_value',
				'order'          => 'DESC',
			)
		);

		?>
		<div class="wrap">
			<h1><?php echo $record_id ? esc_html__( 'Editar Registro de Horas', 'convoca-members' ) : esc_html__( 'Añadir Registro de Horas', 'convoca-members' ); ?></h1>
			<hr class="wp-header-end">

			<?php if ( '' !== $error_form ) : ?>
				<div class="notice notice-error inline" style="max-width: 800px; margin: 16px 0 0;">
					<p><?php echo esc_html( $error_form ); ?></p>
				</div>
			<?php endif; ?>

			<div class="convoca-diagnostic" style="max-width: 800px; margin-top: 20px;">
				<div class="convoca-diagnostic-header">
					<div class="convoca-diagnostic-summary">
						<h3><?php esc_html_e( 'Datos del Registro', 'convoca-members' ); ?></h3>
						<p><?php esc_html_e( 'Introduce la información del voluntariado realizado.', 'convoca-members' ); ?></p>
					</div>
				</div>

				<div class="convoca-diagnostic-results" style="padding: 20px;">
					<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
						<input type="hidden" name="action" value="convoca_save_hours_admin">
						<input type="hidden" name="id" value="<?php echo (int) $record_id; ?>">
						<?php wp_nonce_field( 'convoca_save_hours_nonce' ); ?>

						<div class="convoca-grid-2">
							<div class="convoca-field">
								<label for="miembro_id"><?php esc_html_e( 'Socio', 'convoca-members' ); ?></label>
								<select name="miembro_id" id="miembro_id" required>
									<option value=""><?php esc_html_e( '— Seleccionar socio —', 'convoca-members' ); ?></option>
									<?php foreach ( $members as $m ) : ?>
										<option value="<?php echo (int) $m->ID; ?>" <?php selected( $miembro_id, $m->ID ); ?>>
											<?php echo esc_html( $m->post_title ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="convoca-field">
								<label for="fecha"><?php esc_html_e( 'Fecha', 'convoca-members' ); ?></label>
								<input type="date" name="fecha" id="fecha" value="<?php echo esc_attr( $fecha ); ?>" required>
							</div>
						</div>

						<div class="convoca-grid-2">
							<div class="convoca-field">
								<label for="proyecto_id"><?php esc_html_e( 'Proyecto', 'convoca-members' ); ?></label>
								<?php if ( empty( $projects ) ) : ?>
									<?php /* Un desplegable vacío no dice nada: se explica qué falta y se lleva a crearlo (members#215). */ ?>
									<p class="description" style="margin: 0;">
										<?php esc_html_e( 'Todavía no hay ningún proyecto dado de alta, y una hora de la junta necesita uno.', 'convoca-members' ); ?>
										<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=proyecto' ) ); ?>"><?php esc_html_e( 'Crear el primero', 'convoca-members' ); ?></a>.
									</p>
								<?php else : ?>
									<select name="proyecto_id" id="proyecto_id" required>
										<option value=""><?php esc_html_e( '— Seleccionar proyecto —', 'convoca-members' ); ?></option>
										<?php foreach ( $projects as $p ) : ?>
											<option value="<?php echo (int) $p->ID; ?>" <?php selected( $proyecto_id, $p->ID ); ?>>
												<?php echo esc_html( $p->post_title ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								<?php endif; ?>
							</div>
							<div class="convoca-field">
								<label for="horas"><?php esc_html_e( 'Horas', 'convoca-members' ); ?></label>
								<input type="number" name="horas" id="horas" step="0.25" min="0.25" value="<?php echo esc_attr( $horas ); ?>" required>
							</div>
						</div>

						<div class="convoca-field">
							<label for="actividad_id"><?php esc_html_e( 'Actividad (Opcional)', 'convoca-members' ); ?></label>
							<select name="actividad_id" id="actividad_id">
								<option value="0"><?php esc_html_e( '— Ninguna actividad específica —', 'convoca-members' ); ?></option>
								<?php foreach ( $activities as $a ) : ?>
									<option value="<?php echo (int) $a->ID; ?>" <?php selected( $actividad_id, $a->ID ); ?>>
										<?php echo esc_html( $a->post_title ); ?> (<?php echo esc_html( \Convoca\Core\Utils::format_date( get_post_meta( $a->ID, '_convoca_fecha_inicio', true ), 'd/m/Y' ) ); ?>)
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="convoca-field">
							<label for="tareas"><?php esc_html_e( 'Tareas realizadas', 'convoca-members' ); ?></label>
							<textarea name="tareas" id="tareas" rows="2" placeholder="<?php esc_attr_e( 'Ej: Limpieza de sendero, Atención en mesa...', 'convoca-members' ); ?>" required><?php echo esc_textarea( $tareas ); ?></textarea>
						</div>

						<div class="convoca-field">
							<label for="descripcion"><?php esc_html_e( 'Descripción detallada', 'convoca-members' ); ?></label>
							<textarea name="descripcion" id="descripcion" rows="4"><?php echo esc_textarea( $descripcion ); ?></textarea>
						</div>

						<div class="convoca-grid-2">
							<div class="convoca-field">
								<label for="estado"><?php esc_html_e( 'Estado', 'convoca-members' ); ?></label>
								<select name="estado" id="estado">
									<option value="pendiente" <?php selected( $estado, 'pendiente' ); ?>><?php esc_html_e( 'Pendiente', 'convoca-members' ); ?></option>
									<option value="aprobada" <?php selected( $estado, 'aprobada' ); ?>><?php esc_html_e( 'Aprobada', 'convoca-members' ); ?></option>
									<option value="rechazada" <?php selected( $estado, 'rechazada' ); ?>><?php esc_html_e( 'Rechazada', 'convoca-members' ); ?></option>
								</select>
							</div>
							<div class="convoca-field">
								<label for="nota_admin"><?php esc_html_e( 'Nota interna (Admin)', 'convoca-members' ); ?></label>
								<input type="text" name="nota_admin" id="nota_admin" value="<?php echo esc_attr( $nota_admin ); ?>">
							</div>
						</div>

						<div style="margin-top: 20px; display: flex; gap: 10px;">
							<button type="submit" class="convoca-btn convoca-btn-primary">
								<?php echo $record_id ? esc_html__( 'Guardar Cambios', 'convoca-members' ) : esc_html__( 'Crear Registro', 'convoca-members' ); ?>
							</button>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=conv-horas' ) ); ?>" class="convoca-btn convoca-btn-outline">
								<?php esc_html_e( 'Cancelar', 'convoca-members' ); ?>
							</a>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_page(): void {
		$this->init_table();
		$this->prepare_items();

		$proyectos       = CPT_Proyecto::get_active_proyectos( true );
		$filter_proyecto = isset( $_GET['filter_proyecto'] ) ? (int) $_GET['filter_proyecto'] : 0;

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Horas de Voluntariado', 'convoca-members' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=registro_hora' ) ); ?>" class="page-title-action">
				<?php esc_html_e( 'Añadir Registro', 'convoca-members' ); ?>
			</a>
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=convoca_export_horas_csv&filter_proyecto=' . ( $filter_proyecto ?: '' ) ), 'convoca_export_horas' ) ); ?>" class="convoca-btn convoca-btn-outline" style="margin-left:10px;">
				📥 <?php esc_html_e( 'Exportar CSV', 'convoca-members' ); ?>
			</a>
			<hr class="wp-header-end">

			<?php
			// Aviso de guardado: la pantalla se recarga tras guardar y sin esto no dice nada (members#35).
			$convoca_aviso = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : '';
			if ( 'saved' === $convoca_aviso ) :
				?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Registro guardado.', 'convoca-members' ); ?></p>
				</div>
				<?php
			endif;
			?>

			<form method="get">
				<input type="hidden" name="post_type" value="miembro">
				<input type="hidden" name="page" value="conv-horas">

				<div class="tablenav top">
					<div class="alignleft actions">
						<select name="filter_proyecto">
							<option value="0"><?php esc_html_e( 'Todos los proyectos', 'convoca-members' ); ?></option>
							<?php foreach ( $proyectos as $id => $title ) : ?>
								<option value="<?php echo esc_attr( (string) $id ); ?>" <?php selected( $filter_proyecto, $id ); ?>>
									<?php echo esc_html( $title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<input type="submit" class="convoca-btn convoca-btn-outline" value="<?php esc_attr_e( 'Filtrar', 'convoca-members' ); ?>">
					</div>
					<?php $this->search_box( __( 'Buscar registros', 'convoca-members' ), 'horas' ); ?>
				</div>

				<?php $this->display(); ?>
			</form>
		</div>
		<style>
			.column-horas { width: 80px; }
			.column-estado { width: 120px; }
			.column-proyecto { width: 150px; }
			.column-tareas { width: 200px; }
			.status-pendiente { color: #d63638; font-weight: bold; }
			.status-aprobada { color: #00a32a; font-weight: bold; }
			.status-rechazada { color: #646970; }
		</style>
		<?php
	}

	public function handle_export_csv(): void {
		if ( ! wp_verify_nonce( wp_unslash( $_GET['_wpnonce'] ?? '' ), 'convoca_export_horas' ) ) {
			wp_die( esc_html__( 'Nonce inválido.', 'convoca-members' ) );
		}
		if ( ! current_user_can( 'gestionar_miembros' ) ) {
			wp_die( esc_html__( 'No tienes permisos.', 'convoca-members' ) );
		}

		$filter_proyecto = isset( $_GET['filter_proyecto'] ) ? (int) $_GET['filter_proyecto'] : 0;
		$search          = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );

		$args = array(
			'post_type'      => 'registro_hora',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( $search ) {
			$args['s'] = $search;
		}
		if ( $filter_proyecto > 0 ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_convoca_proyecto_id',
					'value' => $filter_proyecto,
				),
			);
		}

		$query    = new \WP_Query( $args );
		$filename = 'convoca-horas-' . wp_date( 'Y-m-d' ) . '.csv';

		// La ceremonia del CSV vive en el núcleo (cabeceras, BOM, separador y escapado por celda en
		// un solo flujo). Aquí salía con el separador por omisión de PHP, que Excel en español no
		// reconoce, y con las celdas que no pasaban por el ayudante sin protección.
		\Convoca\Core\Utils::stream_csv(
			$filename,
			array(
				__( 'Fecha', 'convoca-members' ),
				__( 'Socio', 'convoca-members' ),
				__( 'Proyecto', 'convoca-members' ),
				__( 'Tareas', 'convoca-members' ),
				__( 'Actividad', 'convoca-members' ),
				__( 'Horas', 'convoca-members' ),
				__( 'Descripción', 'convoca-members' ),
				__( 'Estado', 'convoca-members' ),
			),
			( static function () use ( $query ) {
				foreach ( (array) $query->posts as $post ) {
					$socio_id = get_post_meta( $post->ID, '_convoca_member_id', true );
					$socio    = $socio_id ? ( get_post( $socio_id )?->post_title ?? '' ) : '';

					$proyecto_id = get_post_meta( $post->ID, '_convoca_proyecto_id', true );
					$proyecto    = $proyecto_id ? ( get_post( $proyecto_id )?->post_title ?? '' ) : '';

					$act_id    = get_post_meta( $post->ID, '_convoca_actividad_id', true );
					$actividad = $act_id ? ( get_post( $act_id )?->post_title ?? '' ) : '';

					yield array(
						get_post_meta( $post->ID, '_convoca_fecha', true ) ?: get_the_date( 'Y-m-d', $post->ID ),
						$socio,
						$proyecto,
						get_post_meta( $post->ID, '_convoca_tareas', true ),
						$actividad,
						get_post_meta( $post->ID, '_convoca_horas', true ),
						$post->post_content,
						get_post_meta( $post->ID, '_convoca_estado', true ) ?: 'pendiente',
					);
				}
			} )()
		);

		exit;
	}

	public function get_columns() {
		return array(
			'cb'          => __( '<input type="checkbox" />', 'convoca-members' ),
			'fecha'       => __( 'Fecha', 'convoca-members' ),
			'socio'       => __( 'Socio', 'convoca-members' ),
			'proyecto'    => __( 'Proyecto', 'convoca-members' ),
			'tareas'      => __( 'Tareas', 'convoca-members' ),
			'actividad'   => __( 'Actividad', 'convoca-members' ),
			'horas'       => __( 'Horas', 'convoca-members' ),
			'descripcion' => __( 'Descripción', 'convoca-members' ),
			'estado'      => __( 'Estado', 'convoca-members' ),
			'acciones'    => __( 'Acciones', 'convoca-members' ),
		);
	}

	protected function get_sortable_columns() {
		return array(
			'fecha' => array( 'fecha', true ),
			'socio' => array( 'socio', false ),
			'horas' => array( 'horas', false ),
		);
	}

	public function prepare_items(): void {
		// Las cabeceras de columna son obligatorias para `WP_List_Table`: sin esto, `get_column_info()`
		// devuelve el array vacío del constructor y la tabla sale con las filas VACÍAS —sin una sola
		// celda, ni siquiera en la cabecera— aunque la consulta encuentre registros (issue #32). Es el
		// sitio donde vive el botón «Aprobar» de las horas, así que sin celdas no se puede aprobar nada.
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );

		$per_page        = 20;
		$current_page    = $this->get_pagenum();
		$search          = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		$filter_proyecto = isset( $_REQUEST['filter_proyecto'] ) ? (int) $_REQUEST['filter_proyecto'] : 0;

		$args = array(
			'post_type'      => 'registro_hora',
			'post_status'    => 'any',
			'posts_per_page' => $per_page,
			'offset'         => ( $current_page - 1 ) * $per_page,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( $search ) {
			$args['s'] = $search;
		}

		if ( $filter_proyecto > 0 ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_convoca_proyecto_id',
					'value' => $filter_proyecto,
				),
			);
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
	public function column_fecha( $item ) {
		$fecha = get_post_meta( $item->ID, '_convoca_fecha', true );
		return $fecha ?: get_the_date( '', $item->ID );
	}
	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	public function column_socio( mixed $item ) {
		$socio_id = get_post_meta( $item->ID, '_convoca_member_id', true );
		if ( ! $socio_id ) {
			return '—';
		}
		$socio = get_post( $socio_id );
		if ( ! $socio ) {
			return 'Socio eliminado';
		}

		// El enlace de edición puede no existir (ficha borrada o no editable): `get_edit_post_link()`
		// devuelve null y pasarlo a `esc_url()` suelta un `PHP Deprecated` en cada carga.
		$convoca_enlace = get_edit_post_link( $socio_id );
		if ( ! $convoca_enlace ) {
			return sprintf( '<strong>%s</strong>', esc_html( $socio->post_title ) );
		}

		return sprintf(
			'<a href="%s"><strong>%s</strong></a>',
			esc_url( $convoca_enlace ),
			esc_html( $socio->post_title )
		);
	}

	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	public function column_actividad( mixed $item ) {
		$act_id = get_post_meta( $item->ID, '_convoca_actividad_id', true );
		if ( ! $act_id ) {
			return 'General/Otros';
		}
		$act = get_post( $act_id );
		if ( ! $act ) {
			return 'Actividad eliminada';
		}

		// Igual que en `column_socio()`: sin enlace de edición se pinta el texto, no un `<a href="">`.
		$convoca_enlace = get_edit_post_link( $act_id );
		if ( ! $convoca_enlace ) {
			return esc_html( $act->post_title );
		}

		return sprintf(
			'<a href="%s">%s</a>',
			esc_url( $convoca_enlace ),
			esc_html( $act->post_title )
		);
	}

	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	public function column_proyecto( mixed $item ) {
		$proyecto_id = get_post_meta( $item->ID, '_convoca_proyecto_id', true );
		if ( ! $proyecto_id ) {
			return '—';
		}
		$proyecto = get_post( $proyecto_id );
		if ( ! $proyecto ) {
			return 'Proyecto eliminado';
		}

		return esc_html( $proyecto->post_title );
	}

	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	public function column_tareas( mixed $item ) {
		$tareas = get_post_meta( $item->ID, '_convoca_tareas', true );
		if ( ! $tareas ) {
			return '—';
		}
		return esc_html( mb_substr( $tareas, 0, 60 ) ) . ( mb_strlen( $tareas ) > 60 ? '...' : '' );
	}

	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	public function column_horas( mixed $item ) {
		// Numérica por origen (`(float) $_POST['horas']`), pero toda salida se escapa: es la única columna del
		// fichero que devolvía texto sin pasar por `esc_html()`.
		return esc_html( get_post_meta( $item->ID, '_convoca_horas', true ) . 'h' );
	}

	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	public function column_descripcion( mixed $item ) {
		return esc_html( $item->post_content );
	}

	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	public function column_estado( mixed $item ) {
		$estado = (string) get_post_meta( $item->ID, '_convoca_estado', true );

		// Lista blanca **y** escape. El estado llega de un campo de texto: `sanitize_text_field()` quita etiquetas
		// pero NO comillas, así que guardado como `x" onclick="alert(1)` salía
		// `<span class="status-x" onclick="alert(1)">` — un atributo de verdad, no texto (members#75). Es XSS
		// almacenado de quien tiene permiso de gestión contra quien administra el sitio.
		//
		// Y de paso: un estado que no existe producía una clase CSS inventada que no tiene estilo, así que la fila
		// salía sin color y nadie sabía por qué. Se pinta como pendiente, que es el estado por defecto.
		if ( ! in_array( $estado, array( 'pendiente', 'aprobada', 'rechazada' ), true ) ) {
			$estado = 'pendiente';
		}

		return sprintf(
			'<span class="%s">%s</span>',
			esc_attr( 'status-' . $estado ),
			esc_html( ucfirst( $estado ) )
		);
	}

	/**
	 * Documentación del método.
	 *
	 * @return mixed
	 */
	public function column_acciones( mixed $item ) {
		$estado  = get_post_meta( $item->ID, '_convoca_estado', true ) ?: 'pendiente';
		$actions = array();

		if ( $estado !== 'aprobada' ) {
			$url       = admin_url( 'admin-post.php?action=convoca_process_horas&record_id=' . $item->ID . '&new_status=aprobada' );
			$url       = wp_nonce_url( $url, 'process_horas_' . $item->ID );
			$actions[] = sprintf( '<a href="%s" style="color: green;">%s</a>', esc_url( $url ), esc_html__( 'Aprobar', 'convoca-members' ) );
		}

		if ( $estado !== 'rechazada' ) {
			$url       = admin_url( 'admin-post.php?action=convoca_process_horas&record_id=' . $item->ID . '&new_status=rechazada' );
			$url       = wp_nonce_url( $url, 'process_horas_' . $item->ID );
			$actions[] = sprintf( '<a href="%s" style="color: red;">%s</a>', esc_url( $url ), esc_html__( 'Rechazar', 'convoca-members' ) );
		}

		return implode( ' | ', $actions );
	}

	public function process_action(): void {
		if ( ! current_user_can( 'gestionar_miembros' ) ) {
			wp_die( esc_html__( 'No tienes permisos.', 'convoca-members' ) );
		}

		$get_data   = wp_unslash( $_GET );
		$record_id  = (int) ( $get_data['record_id'] ?? 0 );
		$new_status = sanitize_text_field( $get_data['new_status'] ?? '' );

		check_admin_referer( 'process_horas_' . $record_id );

		if ( $record_id && in_array( $new_status, array( 'aprobada', 'rechazada' ), true ) ) {
			$miembro_id      = (int) get_post_meta( $record_id, '_convoca_member_id', true );
			$current_user_id = get_current_user_id();

			// Robust identification of the volunteer user ID.
			$volunteer_user_id = (int) get_post_meta( $record_id, '_convoca_usuario_id', true );

			// Vínculo canónico ficha → cuenta. Ni el correo ni el autor del post: con una ficha de
			// otro correo, esos atajos identificaban a la persona equivocada y la regla de no
			// autoaprobar se quedaba en nada (members#188).
			if ( ! $volunteer_user_id && $miembro_id ) {
				$volunteer_user_id = (int) get_post_meta( $miembro_id, '_convoca_user_id', true );
			}

			// --- Approval authority check ---
			$current_user  = wp_get_current_user();
			$current_roles = (array) $current_user->roles;
			$is_admin      = in_array( 'administrator', $current_roles, true );
			$is_monitor    = in_array( 'monitor_actividad', $current_roles, true );

			// Determine the submitting user's roles to see if they are a monitor.
			$volunteer_user  = $volunteer_user_id ? get_userdata( $volunteer_user_id ) : null;
			$volunteer_roles = $volunteer_user ? (array) $volunteer_user->roles : array();
			$vol_is_monitor  = in_array( 'monitor_actividad', $volunteer_roles, true );

			if ( $is_admin ) {
				// Admin puede aprobar cualquier hora (propias inclusive).
				// no-op.
			} elseif ( 0 === $volunteer_user_id ) {
				// Sin vínculo ficha → cuenta no hay forma de saber si son sus horas: no se aprueba
				// a ciegas. Un admin sí puede, y queda con su nombre en el registro (members#188).
				wp_die( esc_html__( 'No se puede identificar al voluntario de este registro: enlaza la ficha con su cuenta antes de aprobar.', 'convoca-members' ) );
			} elseif ( $is_monitor ) {
				// Monitor no puede aprobar sus propias horas.
				if ( $volunteer_user_id > 0 && $volunteer_user_id === $current_user_id ) {
					\Convoca\Core\Logger::warning(
						"Monitor intentó auto-aprobarse horas. Usuario: $current_user_id, Registro: $record_id",
						'Members/Hours',
						$miembro_id
					);
					wp_die( esc_html__( 'No puedes aprobar tus propias horas de voluntariado.', 'convoca-members' ) );
				}
				// Monitor no puede aprobar horas de otro monitor.
				if ( $vol_is_monitor ) {
					\Convoca\Core\Logger::warning(
						"Monitor intentó aprobar horas de otro monitor. Aprobador: $current_user_id, Objetivo: $volunteer_user_id, Registro: $record_id",
						'Members/Hours',
						$miembro_id
					);
					wp_die( esc_html__( 'Solo un administrador puede aprobar las horas de los monitores.', 'convoca-members' ) );
				}
			} else {
				// Otros roles con gestionar_miembros (p.ej. shop_manager) → mismo límite que monitor.
				if ( $volunteer_user_id > 0 && $volunteer_user_id === $current_user_id ) {
					wp_die( esc_html__( 'No puedes aprobar tus propias horas de voluntariado.', 'convoca-members' ) );
				}
				if ( $vol_is_monitor ) {
					wp_die( esc_html__( 'Solo un administrador puede aprobar las horas de los monitores.', 'convoca-members' ) );
				}
			}

			// Transición atómica condicional: solo el primer hilo que cambie el estado dispara el hook.
			global $wpdb;
			$updated = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} SET meta_value = %s
                     WHERE post_id = %d AND meta_key = '_convoca_estado' AND meta_value != %s",
					$new_status,
					$record_id,
					$new_status
				)
			);

			if ( ! $updated ) {
				// Puede que la meta no exista aún (registros antiguos sin meta explícita).
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_convoca_estado'",
						$record_id
					)
				);
				if ( ! $exists ) {
					$wpdb->insert(
						$wpdb->postmeta,
						array(
							'post_id'    => $record_id,
							'meta_key'   => '_convoca_estado',
							'meta_value' => $new_status,
						),
						array( '%d', '%s', '%s' )
					);
				} else {
					// Ya estaba en el estado objetivo (otro hilo) → no repetir el hook.
					wp_safe_redirect( admin_url( 'admin.php?page=conv-horas' ) );
					exit;
				}
			}

			update_post_meta( $record_id, '_convoca_aprobada_por', get_current_user_id() );

			if ( $new_status === 'aprobada' ) {
				do_action( 'convoca_members_hora_aprobada', $record_id, $miembro_id );
			} elseif ( $new_status === 'rechazada' ) {
				do_action( 'convoca_members_hora_rechazada', $record_id, $miembro_id );
			}

			// Log activity.
			$socio_id = get_post_meta( $record_id, '_convoca_member_id', true );
			\Convoca\Core\Logger::log( "Registro de horas $record_id marcado como $new_status por admin " . get_current_user_id(), 'Members/Hours', $socio_id );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=conv-horas' ) );
		exit;
	}
}
