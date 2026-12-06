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

namespace Convoca\Members;

/**
 * Admin Metaboxes for CPT Miembro.
 *
 * @package Convoca\Members
 */

use Convoca\Gateway\Payment_Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Metaboxes {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_metaboxes' ) );
		add_action( 'save_post_miembro', array( $this, 'save_metaboxes' ) );

		// AJAX Handlers.
		add_action( 'wp_ajax_convoca_send_payment_link', array( $this, 'ajax_send_payment_link' ) );
		add_action( 'wp_ajax_convoca_send_reminder', array( $this, 'ajax_send_reminder' ) );
		add_action( 'wp_ajax_convoca_export_member_data', array( $this, 'ajax_export_member_data' ) );
		add_action( 'wp_ajax_convoca_delete_member_data', array( $this, 'ajax_delete_member_data' ) );
		add_action( 'admin_post_convoca_guardar_caducidad', array( $this, 'guardar_caducidad' ) );

		// User Profile (for Volunteers).
		add_action( 'show_user_profile', array( $this, 'render_user_documents_section' ), 10, 1 );
		add_action( 'edit_user_profile', array( $this, 'render_user_documents_section' ), 10, 1 );
	}

	public function add_metaboxes(): void {
		add_meta_box(
			'convoca_miembro_details',
			'Datos del Miembro',
			array( $this, 'render_metabox' ),
			'miembro',
			'normal',
			'high'
		);

		add_meta_box(
			'convoca_miembro_actions',
			'Acciones y Pagos',
			array( $this, 'render_actions_metabox' ),
			'miembro',
			'side',
			'high'
		);
	}

	public function render_user_documents_section( \WP_User $user ): void {
		if ( ! current_user_can( 'gestionar_documentos_voluntariado' ) && get_current_user_id() !== $user->ID ) {
			return;
		}

		$docs = get_posts(
			array(
				'post_type'      => 'convoca_documento',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => '_convoca_usuario_id',
				'meta_value'     => (string) $user->ID,
			)
		);

		?>
		<h2><?php esc_html_e( 'Documentos de Voluntariado', 'convoca-members' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label><?php esc_html_e( 'Documentos Generados', 'convoca-members' ); ?></label></th>
				<td>
					<?php if ( empty( $docs ) ) : ?>
						<p><?php esc_html_e( 'No hay documentos asociados a este usuario.', 'convoca-members' ); ?></p>
					<?php else : ?>
						<ul>
							<?php foreach ( $docs as $doc ) : ?>
								<?php $url = get_post_meta( $doc->ID, '_convoca_documento_url', true ); ?>
								<li style="margin-bottom: 10px;">
									<strong><?php echo esc_html( get_the_title( $doc ) ); ?></strong>
									<?php if ( $url ) : ?>
										- <a href="<?php echo esc_url( $url ); ?>" target="_blank" class="button button-small"><?php esc_html_e( 'Ver PDF', 'convoca-members' ); ?></a>
									<?php endif; ?>
									<span style="color: #666; font-size: 0.9em; margin-left: 10px;">
										(Generado el <?php echo esc_html( (string) get_the_date( 'd/m/Y H:i', $doc ) ); ?>)
									</span>
									<?php
									// Vigencia del documento (issue #31). La web prometía «control de vigencia» y el tipo
									// no tenía ni noción de caducidad. El tipo no tiene pantalla propia (`show_ui` falso),
									// así que el control vive donde la asociación mira los documentos: aquí.
									$conv_estado  = \Convoca\Members\CPT_Documento::estado_caducidad( $doc->ID );
									$conv_colores = array(
										'caducado'     => '#b32d2e',
										'caduca_pronto' => '#996800',
										'vigente'      => '#1a7a3c',
										'sin_fecha'    => '#646970',
									);
									?>
									<div style="margin-top:4px;">
										<span style="font-weight:600;color:<?php echo esc_attr( $conv_colores[ $conv_estado['estado'] ] ?? '#646970' ); ?>;">
											<?php
											echo 'caducado' === $conv_estado['estado'] ? '⚠ ' : '';
											echo esc_html( $conv_estado['etiqueta'] );
											?>
										</span>
									</div>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px;align-items:center;margin-top:4px;">
										<input type="hidden" name="action" value="convoca_guardar_caducidad">
										<input type="hidden" name="documento_id" value="<?php echo esc_attr( (string) $doc->ID ); ?>">
										<?php wp_nonce_field( 'convoca_guardar_caducidad_' . $doc->ID ); ?>
										<input type="date" name="fecha_caducidad" value="<?php echo esc_attr( $conv_estado['fecha'] ); ?>" aria-label="<?php esc_attr_e( 'Fecha de caducidad', 'convoca-members' ); ?>">
										<button type="submit" class="button button-small"><?php esc_html_e( 'Guardar vigencia', 'convoca-members' ); ?></button>
									</form>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<?php
	}

	public function render_actions_metabox( \WP_Post $post ): void {
		$pago_id   = get_post_meta( $post->ID, '_convoca_pago_id', true );
		$pago_link = '';
		if ( $pago_id ) {
			$pago_link = Payment_Handler::build_payment_url( (int) $pago_id );
		}

		$estado_cuota = get_post_meta( $post->ID, '_convoca_estado_cuota', true );
		?>
		<div class="conv-actions-panel">
			<p><strong><?php esc_html_e( 'Estado Cuota:', 'convoca-members' ); ?></strong> <?php echo esc_html( ucfirst( $estado_cuota ?: 'pendiente' ) ); ?></p>

			<?php if ( $pago_id ) : ?>
				<p>
					<strong><?php esc_html_e( 'Pago Activo:', 'convoca-members' ); ?></strong> #<?php echo esc_html( $pago_id ); ?>
					<br>
					<a href="<?php echo esc_url( $pago_link ); ?>" target="_blank" style="text-decoration:none;"><?php esc_html_e( '🔗 Ver enlace de pago', 'convoca-members' ); ?></a>
				</p>
			<?php endif; ?>

			<button type="button" class="convoca-btn convoca-btn-primary convoca-btn--full" id="conv-send-payment-link" style="margin-bottom:10px;">
				<?php esc_html_e( 'Generar y Enviar Link de Pago', 'convoca-members' ); ?>
			</button>

			<button type="button" class="convoca-btn convoca-btn-secondary convoca-btn--full" id="conv-send-reminder">
				<?php esc_html_e( 'Enviar Recordatorio', 'convoca-members' ); ?>
			</button>

			<div id="conv-ajax-response" style="margin-top:10px;"></div>

			<hr>

			<h4 style="margin:15px 0 10px 0;"><?php esc_html_e( 'RGPD', 'convoca-members' ); ?></h4>
			<button type="button" class="convoca-btn convoca-btn-outline convoca-btn--full" id="conv-export-data" style="margin-bottom:5px;">
				<?php esc_html_e( '📥 Exportar datos (JSON)', 'convoca-members' ); ?>
			</button>
			<button type="button" class="convoca-btn convoca-btn-outline convoca-btn--full convoca-btn--danger" id="conv-delete-data">
				<?php esc_html_e( '🗑️  Eliminar todos los datos', 'convoca-members' ); ?>
			</button>

			<div id="conv-rgpd-response" style="margin-top:10px;"></div>
		</div>

		<script>
			document.addEventListener('DOMContentLoaded', function () {
				var postId = <?php echo (int) $post->ID; ?>;
				var nonce = '<?php echo esc_js( wp_create_nonce( 'convoca_actions_' . $post->ID ) ); ?>';
				var msgBox = document.getElementById('conv-ajax-response');
				var rgpdMsgBox = document.getElementById('conv-rgpd-response');

				/* Escapa el texto antes de inyectarlo: los mensajes vienen del servidor. */
				var escapar = function (t) {
					var d = document.createElement('div');
					d.textContent = String(t || '');
					return d.innerHTML;
				};
				var textoError = function (res) {
					if (window.convocaAdmin && window.convocaAdmin.normalizarError) {
						var d = window.convocaAdmin.normalizarError(res).data;
						return d.errors ? d.errors.join(' · ') : d.message;
					}
					return '<?php echo esc_js( __( 'No se ha podido completar la operación. Vuelve a intentarlo; si el problema continúa, avisa a la asociación.', 'convoca-members' ) ); ?>';
				};
				var textoConexion = (window.convocaAdmin && window.convocaAdmin.mensajes)
					? window.convocaAdmin.mensajes.sinConexion
					: '<?php echo esc_js( __( 'No se ha podido conectar con el servidor. Comprueba tu conexión y vuelve a intentarlo.', 'convoca-members' ) ); ?>';

				function convoca_ajax_action(action, btn) {
					var etiqueta = action === 'convoca_send_payment_link' ? 'Generar y Enviar Link de Pago' : 'Enviar Recordatorio';
					var restaurar = function () {
						btn.disabled = false;
						btn.textContent = etiqueta;
					};
					btn.disabled = true;
					btn.textContent = 'Procesando...';
					msgBox.innerHTML = '';

					/* El texto de error lo resuelve la capa común (convoca-common-admin.js): dice
						QUÉ HACER y traduce el `0` / `-1` de admin-ajax, que antes llegaban aquí como
						«Error desconocido». El texto se escapa antes de pintarlo: viene del servidor. */
					var pintarError = function (texto) {
						msgBox.innerHTML = '<div class="notice notice-error inline"><p>' + escapar(texto) + '</p></div>';
					};

					if (!window.convocaAdmin || !window.convocaAdmin.ajaxPost) {
						restaurar();
						pintarError('<?php echo esc_js( __( 'No se ha podido completar la operación. Recarga la página y vuelve a intentarlo.', 'convoca-members' ) ); ?>');
						return;
					}

					convocaAdmin.ajaxPost(action, { post_id: postId, nonce: nonce }, nonce,
						function (res) {
							restaurar();
							msgBox.innerHTML = '<div class="notice notice-success inline"><p>' + escapar(res.data.message) + '</p></div>';
							if (res.data.reload) setTimeout(function () { location.reload(); }, 1500);
						},
						function (res) {
							restaurar();
							pintarError(textoError(res));
						}
					);
				}

				var btnPaymentLink = document.getElementById('conv-send-payment-link');
				if (btnPaymentLink) {
					btnPaymentLink.addEventListener('click', function () {
						if (confirm('<?php echo esc_js( __( '¿Generar un nuevo pago en Redsys y enviar email al socio?', 'convoca-members' ) ); ?>')) {
							convoca_ajax_action('convoca_send_payment_link', this);
						}
					});
				}

				var btnReminder = document.getElementById('conv-send-reminder');
				if (btnReminder) {
					btnReminder.addEventListener('click', function () {
						if (confirm('<?php echo esc_js( __( '¿Reenviar el recordatorio de pago?', 'convoca-members' ) ); ?>')) {
							convoca_ajax_action('convoca_send_reminder', this);
						}
					});
				}

				var btnExportData = document.getElementById('conv-export-data');
				if (btnExportData) {
					btnExportData.addEventListener('click', function () {
						if (!confirm('<?php echo esc_js( __( '¿Exportar todos los datos de este miembro en formato JSON?', 'convoca-members' ) ); ?>')) return;

						var fd = new FormData();
						fd.append('action', 'convoca_export_member_data');
						fd.append('post_id', postId);
						fd.append('nonce', nonce);

						fetch(ajaxurl, {
							method: 'POST',
							body: fd
						}).then(r => r.json()).then(res => {
							if (res.success) {
								var blob = new Blob([JSON.stringify(res.data, null, 2)], {type: 'application/json'});
								var url = URL.createObjectURL(blob);
								var a = document.createElement('a');
								a.href = url;
								a.download = 'miembro-' + postId + '-datos.json';
								a.click();
								URL.revokeObjectURL(url);
								rgpdMsgBox.innerHTML = '<div class="notice notice-success inline"><p><?php echo esc_js( __( 'Datos exportados correctamente.', 'convoca-members' ) ); ?></p></div>';
							} else {
								rgpdMsgBox.innerHTML = '<div class="notice notice-error inline"><p>' + escapar(textoError(res)) + '</p></div>';
							}
						}).catch(function(err) {
							rgpdMsgBox.innerHTML = '<div class="notice notice-error inline"><p>' + escapar(textoConexion) + '</p></div>';
						});
					});
				}

				var btnDeleteData = document.getElementById('conv-delete-data');
				if (btnDeleteData) {
					btnDeleteData.addEventListener('click', function () {
						if (!confirm('<?php echo esc_js( __( '⚠️ ¿Estás seguro? Esta acción eliminará PERMANENTEMENTE todos los datos del miembro (incluyendo inscripciones, pagos y logs). Esta acción no se puede deshacer.', 'convoca-members' ) ); ?>')) return;
						if (!confirm('<?php echo esc_js( __( '¿Confirmas definitivamente la eliminación de todos los datos?', 'convoca-members' ) ); ?>')) return;

						var fd = new FormData();
						fd.append('action', 'convoca_delete_member_data');
						fd.append('post_id', postId);
						fd.append('nonce', nonce);

						fetch(ajaxurl, {
							method: 'POST',
							body: fd
						}).then(r => r.json()).then(res => {
							if (res.success) {
								rgpdMsgBox.innerHTML = '<div class="notice notice-success inline"><p>' + res.data.message + '</p></div>';
								setTimeout(function () { location.href = '<?php echo esc_url_raw( admin_url( 'edit.php?post_type=miembro' ) ); ?>'; }, 2000);
							} else {
								rgpdMsgBox.innerHTML = '<div class="notice notice-error inline"><p>' + escapar(textoError(res)) + '</p></div>';
							}
						}).catch(function(err) {
							rgpdMsgBox.innerHTML = '<div class="notice notice-error inline"><p>' + escapar(textoConexion) + '</p></div>';
						});
					});
				}
			});
		</script>
		<?php
	}

	public function render_metabox( \WP_Post $post ): void {
		wp_nonce_field( 'convoca_save_miembro', 'convoca_miembro_nonce' );

		$get   = fn( $k ) => get_post_meta( $post->ID, '_convoca_' . $k, true );
		$plans = CPT_Miembro::get_plans();
		?>
		<div class="convoca-grid-2">
			<!-- Status & Plan -->
			<h3 class="convoca-field" style="grid-column: 1 / -1; margin-top: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--convoca-border, #ccc);"><?php esc_html_e( 'Estado y Plan', 'convoca-members' ); ?></h3>

			<div class="convoca-field">
				<label for="convoca_estado_miembro"><?php esc_html_e( 'Estado', 'convoca-members' ); ?></label>
				<select name="convoca_estado_miembro" id="convoca_estado_miembro">
					<?php foreach ( Estados::labels() as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $get( 'estado_miembro' ), $slug ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="convoca-field">
				<label for="convoca_plan"><?php esc_html_e( 'Plan', 'convoca-members' ); ?></label>
				<select name="convoca_plan" id="convoca_plan">
					<option value=""><?php esc_html_e( '— Seleccionar —', 'convoca-members' ); ?></option>
					<?php foreach ( $plans as $slug => $data ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $get( 'plan' ), $slug ); ?>>
							<?php echo esc_html( $data['label'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="convoca-field">
				<label for="convoca_sub_plan"><?php esc_html_e( 'Sub-plan (si aplica)', 'convoca-members' ); ?></label>
				<input type="text" name="convoca_sub_plan" value="<?php echo esc_attr( $get( 'sub_plan' ) ); ?>"
					placeholder="e.g. familiar">
			</div>

			<div class="convoca-field">
				<label for="convoca_forma_pago"><?php esc_html_e( 'Forma de pago', 'convoca-members' ); ?></label>
				<select name="convoca_forma_pago">
					<option value="cuota" <?php selected( $get( 'forma_pago' ), 'cuota' ); ?>><?php esc_html_e( 'Cuota económica', 'convoca-members' ); ?></option>
					<option value="voluntariado" <?php selected( $get( 'forma_pago' ), 'voluntariado' ); ?>><?php esc_html_e( 'Voluntariado', 'convoca-members' ); ?></option>
				</select>
			</div>

			<div class="convoca-field">
				<div class="convoca-check-group">
					<input type="checkbox" name="convoca_pago_recurrente" value="1" <?php checked( $get( 'pago_recurrente' ), '1' ); ?>>
					<label><?php esc_html_e( 'Renovación automática anual', 'convoca-members' ); ?></label>
				</div>
			</div>

			<!-- Personal Data -->
			<h3 class="convoca-field" style="grid-column: 1 / -1; margin-top: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--convoca-border, #ccc);"><?php esc_html_e( 'Datos Personales', 'convoca-members' ); ?></h3>

			<div class="convoca-field">
				<label for="conv_email"><?php esc_html_e( 'Email', 'convoca-members' ); ?></label>
				<input type="email" name="convoca_email" value="<?php echo esc_attr( $get( 'email' ) ); ?>">
			</div>

			<div class="convoca-field">
				<label for="convoca_dni"><?php esc_html_e( 'DNI / NIE', 'convoca-members' ); ?></label>
				<input type="text" name="convoca_dni" value="<?php echo esc_attr( $get( 'dni' ) ); ?>">
			</div>

			<div class="convoca-field">
				<label for="convoca_telefono"><?php esc_html_e( 'Teléfono', 'convoca-members' ); ?></label>
				<input type="text" name="convoca_telefono" value="<?php echo esc_attr( $get( 'telefono' ) ); ?>">
			</div>

			<div class="convoca-field">
				<label for="convoca_fecha_nacimiento"><?php esc_html_e( 'Fecha de nacimiento', 'convoca-members' ); ?></label>
				<input type="date" name="convoca_fecha_nacimiento" value="<?php echo esc_attr( $get( 'fecha_nacimiento' ) ); ?>">
			</div>

			<!-- Address -->
			<h3 class="convoca-field" style="grid-column: 1 / -1; margin-top: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--convoca-border, #ccc);"><?php esc_html_e( 'Dirección', 'convoca-members' ); ?></h3>

			<div class="convoca-field">
				<label for="convoca_direccion"><?php esc_html_e( 'Dirección', 'convoca-members' ); ?></label>
				<input type="text" name="convoca_direccion" value="<?php echo esc_attr( $get( 'direccion' ) ); ?>">
			</div>

			<div class="convoca-field">
				<label for="convoca_municipio"><?php esc_html_e( 'Municipio', 'convoca-members' ); ?></label>
				<input type="text" name="convoca_municipio" value="<?php echo esc_attr( $get( 'municipio' ) ); ?>">
			</div>

			<!-- Notes -->
			<h3 class="convoca-field" style="grid-column: 1 / -1; margin-top: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--convoca-border, #ccc);"><?php esc_html_e( 'Notas Internas', 'convoca-members' ); ?></h3>

			<div class="convoca-field" style="grid-column: 1 / -1;">
				<label for="convoca_observaciones"><?php esc_html_e( 'Observaciones', 'convoca-members' ); ?></label>
				<textarea name="convoca_observaciones" rows="4"><?php echo esc_textarea( $get( 'observaciones' ) ); ?></textarea>
			</div>

			<!-- Voluntariado -->
			<h3 class="convoca-field" style="grid-column: 1 / -1; margin-top: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--convoca-border, #ccc);"><?php esc_html_e( 'Voluntariado', 'convoca-members' ); ?></h3>

			<div class="convoca-field">
				<div class="convoca-check-group">
					<?php
					$is_vol = $get( 'es_voluntario' );
					// If creating new and es_voluntario=1 in URL.
					if ( $post->post_status === 'auto-draft' && isset( $_GET['es_voluntario'] ) ) {
						$is_vol = '1';
					}
					?>
					<input type="checkbox" name="convoca_es_voluntario" value="1" <?php checked( $is_vol, '1' ); ?>>
					<label><?php esc_html_e( '¿Es voluntario?', 'convoca-members' ); ?></label>
				</div>
			</div>

			<div class="convoca-field">
				<label for="convoca_intereses"><?php esc_html_e( 'Intereses / Áreas', 'convoca-members' ); ?></label>
				<input type="text" name="convoca_intereses" value="<?php echo esc_attr( $get( 'intereses' ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. Educación, Aves, Marina', 'convoca-members' ); ?>">
			</div>

			<div class="convoca-field">
				<label for="convoca_disponibilidad"><?php esc_html_e( 'Disponibilidad', 'convoca-members' ); ?></label>
				<input type="text" name="convoca_disponibilidad" value="<?php echo esc_attr( $get( 'disponibilidad' ) ); ?>">
			</div>

			<div class="convoca-field">
				<label for="convoca_tipo_voluntariado"><?php esc_html_e( 'Tipo de voluntariado', 'convoca-members' ); ?></label>
				<input type="text" name="convoca_tipo_voluntariado" value="<?php echo esc_attr( $get( 'tipo_voluntariado' ) ); ?>">
			</div>

			<div class="convoca-field" style="grid-column: 1 / -1;">
				<label for="conv_experiencia"><?php esc_html_e( 'Experiencia previa', 'convoca-members' ); ?></label>
				<textarea name="convoca_experiencia" rows="2"><?php echo esc_textarea( $get( 'experiencia' ) ); ?></textarea>
			</div>

			<div class="convoca-field" style="grid-column: 1 / -1;">
				<label for="convoca_motivacion"><?php esc_html_e( 'Motivación', 'convoca-members' ); ?></label>
				<textarea name="convoca_motivacion" rows="2"><?php echo esc_textarea( $get( 'motivacion' ) ); ?></textarea>
			</div>
		</div>
		<?php
	}

	public function ajax_send_payment_link(): void {
		$this->verify_ajax();
		$data    = wp_unslash( $_POST );
		$post_id = (int) $data['post_id'];

		// Get Plan and Price.
		$plan_key = get_post_meta( $post_id, '_convoca_plan', true );
		$plan     = CPT_Miembro::get_plan( $plan_key );

		if ( ! $plan ) {
			wp_send_json_error( array( 'message' => __( 'Plan no válido o no asignado.', 'convoca-members' ) ) );
		}

		// El importe de la renovación, no el del plan: es el que se cobra de verdad, y redondeado
		// (un `(int) ( 19.99 * 100 )` daba 1998, un céntimo de menos). members#194.
		$amount = CPT_Miembro::precio_renovacion( $post_id );
		if ( $amount <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Este plan no tiene coste económico.', 'convoca-members' ) ) );
		}

		// Si ya hay un pago pendiente, se reutiliza su enlace en vez de apilar otro.
		$pendiente = CPT_Miembro::pago_pendiente( $post_id );
		if ( $pendiente > 0 ) {
			$url = (string) get_post_meta( $pendiente, '_convoca_members_payment_url', true );
			if ( '' !== $url ) {
				$email_manager = new Email_Manager();
				$email_manager->send_recordatorio_pago( $post_id, array( '{link_pago}' => $url ) );

				wp_send_json_success(
					array(
						'message' => __( 'Ya había un enlace pendiente: se ha reenviado el mismo.', 'convoca-members' ),
						'reload'  => true,
					)
				);
			}
		}

		// Create Payment in Gateway.
		if ( ! \Convoca\Core\Features::is_gateway_active() || ! function_exists( 'Convoca\Gateway\convoca_gateway_create_payment' ) ) {
			wp_send_json_error( array( 'message' => __( 'Gateway no activo.', 'convoca-members' ) ) );
		}

		$result = \Convoca\Gateway\convoca_gateway_create_payment(
			array(
				'amount_cents' => (int) round( $amount * 100 ),
				'origin'       => 'members',
				'origin_id'    => $post_id,
				'product_desc' => 'Cuota Socio: ' . $plan['label'],
				'payer_email'  => get_post_meta( $post_id, '_convoca_email', true ),
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		// Save Payment ID to Member.
		update_post_meta( $post_id, '_convoca_pago_id', $result['pago_id'] );
		update_post_meta( $result['pago_id'], '_convoca_members_payment_url', (string) $result['payment_url'] );
		update_post_meta( $post_id, '_convoca_estado_cuota', 'pendiente' );

		// Send Email.
		$email_manager = new Email_Manager();
		$email_manager->send_recordatorio_pago( $post_id, array( '{link_pago}' => $result['payment_url'] ) );

		wp_send_json_success(
			array(
				'message' => __( 'Enlace generado y enviado correctamente. Recargando...', 'convoca-members' ),
				'reload'  => true,
			)
		);
	}

	public function ajax_send_reminder(): void {
		$this->verify_ajax();
		$data    = wp_unslash( $_POST );
		$post_id = (int) $data['post_id'];

		$pago_id = get_post_meta( $post_id, '_convoca_pago_id', true );
		if ( ! $pago_id ) {
			wp_send_json_error( array( 'message' => __( 'No hay un pago activo. Genera uno primero.', 'convoca-members' ) ) );
		}

		$payment_url = Payment_Handler::build_payment_url( (int) $pago_id );

		// Send Email using existing functionality.
		$email_manager = new Email_Manager();
		$email_manager->send_recordatorio_pago( $post_id, array( '{link_pago}' => $payment_url ) );

		wp_send_json_success( array( 'message' => __( 'Recordatorio enviado correctamente.', 'convoca-members' ) ) );
	}

	private function verify_ajax(): void {
		$data    = wp_unslash( $_POST );
		$post_id = isset( $data['post_id'] ) ? (int) $data['post_id'] : 0;
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Sin permisos sobre este registro.', 'convoca-members' ) ) );
		}
		if ( ! isset( $data['nonce'] ) || ! wp_verify_nonce( $data['nonce'], 'convoca_actions_' . $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Nonce inválido.', 'convoca-members' ) ) );
		}
	}

	public function save_metaboxes( int $post_id ): void {
		$data = wp_unslash( $_POST );
		if ( ! isset( $data['convoca_miembro_nonce'] ) || ! wp_verify_nonce( $data['convoca_miembro_nonce'], 'convoca_save_miembro' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'plan',
			'sub_plan',
			'forma_pago',
			'email',
			'dni',
			'telefono',
			'fecha_nacimiento',
			'direccion',
			'municipio',
			'observaciones',
			'pago_recurrente',
			'es_voluntario',
			'intereses',
			'disponibilidad',
			'tipo_voluntariado',
			'experiencia',
			'motivacion',
		);

		foreach ( $fields as $field ) {
			if ( $field === 'pago_recurrente' || $field === 'es_voluntario' ) {
				$val = isset( $data[ 'convoca_' . $field ] ) ? '1' : '0';
			} else {
				$val = isset( $data[ 'convoca_' . $field ] ) ? sanitize_text_field( $data[ 'convoca_' . $field ] ) : '';
			}
			Datos_Socio::guardar_meta( $post_id, $field, $val );
		}

		// Handle State Change via State Machine.
		$new_state = isset( $data['convoca_estado_miembro'] ) ? sanitize_text_field( $data['convoca_estado_miembro'] ) : '';
		$old_state = get_post_meta( $post_id, '_convoca_estado_miembro', true );

		if ( $new_state && $new_state !== $old_state ) {
			// El número va ANTES del cambio: la bienvenida sale con él (#120). Y el cambio puede
			// rechazarse: si se rechaza, no se toca ni número ni cuota (members#195).
			if ( $new_state === 'activo' && '' === (string) get_post_meta( $post_id, '_convoca_numero_socio', true ) ) {
				$num = CPT_Miembro::get_next_member_number( $post_id );
				if ( $num ) {
					update_post_meta( $post_id, '_convoca_numero_socio', $num );
					\Convoca\Core\Logger::info( "Número de socio #$num asignado automáticamente al activar.", 'Members/Admin', $post_id );
				}
			}

			$cambio = Estados::change( $post_id, $new_state, __( 'Cambio manual desde edición de miembro.', 'convoca-members' ) );

			if ( is_wp_error( $cambio ) ) {
				// Transición prohibida: la ficha se queda como estaba. El aviso lo da el editor.
				\Convoca\Core\Logger::warning(
					sprintf( 'Cambio de estado rechazado en la ficha #%d (%s → %s): %s', $post_id, $old_state, $new_state, $cambio->get_error_message() ),
					'Members/Admin',
					$post_id
				);

				return;
			}

			// Activada de verdad: la cuota se marca después, no antes.
			if ( $new_state === 'activo' && 'activa' !== get_post_meta( $post_id, '_convoca_estado_cuota', true ) ) {
				update_post_meta( $post_id, '_convoca_estado_cuota', 'activa' );
				\Convoca\Core\Logger::info( "Estado de cuota marcado como 'Activa' al activar miembro manualmente.", 'Members/Admin', $post_id );
			}
		}

		// Handle title sync if needed (optional).
		if ( isset( $_POST['post_title'] ) && empty( $_POST['post_title'] ) ) {
			// Could auto-generate title from name if we had a separate name field, currently post_title is Name.
		}
	}

	public function ajax_export_member_data(): void {
		$data = wp_unslash( $_POST );
		check_ajax_referer( 'convoca_actions_' . $data['post_id'], 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Sin permisos', 'convoca-members' ) ) );
		}

		$member_id = absint( $data['post_id'] );
		$member    = get_post( $member_id );

		if ( ! $member || $member->post_type !== 'miembro' ) {
			wp_send_json_error( array( 'message' => __( 'Miembro no encontrado', 'convoca-members' ) ) );
		}

		$data = array(
			'member'          => array(
				'id'         => $member->ID,
				'name'       => $member->post_title,
				'email'      => get_post_meta( $member_id, '_convoca_email', true ),
				'dni'        => Datos_Socio::leer_meta( $member_id, 'dni' ),
				'telefono'   => get_post_meta( $member_id, '_convoca_telefono', true ),
				'estado'     => get_post_meta( $member_id, '_convoca_estado_miembro', true ),
				'plan'       => get_post_meta( $member_id, '_convoca_plan', true ),
				'fecha_alta' => $member->post_date,
			),
			'inscriptions'    => array(),
			'payments'        => array(),
			'volunteer_hours' => array(),
		);

		$inscriptions = get_posts(
			array(
				'post_type'      => 'inscripcion',
				'posts_per_page' => -1,
				'meta_key'       => '_convoca_email',
				'meta_value'     => get_post_meta( $member_id, '_convoca_email', true ),
			)
		);
		foreach ( $inscriptions as $insc ) {
			$data['inscriptions'][] = array(
				'id'        => $insc->ID,
				'actividad' => get_the_title( get_post_meta( $insc->ID, '_convoca_actividad_id', true ) ),
				'estado'    => get_post_meta( $insc->ID, '_convoca_estado', true ),
				'fecha'     => $insc->post_date,
			);
		}

		$hours = \get_posts(
			array(
				'post_type'      => 'registro_hora',
				'posts_per_page' => -1,
				'meta_key'       => '_convoca_member_id',
				'meta_value'     => (string) $member_id,
			)
		);
		foreach ( $hours as $hour ) {
			$proyecto_id               = \get_post_meta( $hour->ID, '_convoca_proyecto_id', true );
			$data['volunteer_hours'][] = array(
				'id'          => $hour->ID,
				'horas'       => \get_post_meta( $hour->ID, '_convoca_horas', true ),
				'proyecto'    => $proyecto_id ? \get_the_title( $proyecto_id ) : '',
				'descripcion' => \get_post_meta( $hour->ID, '_convoca_descripcion', true ),
				'estado'      => \get_post_meta( $hour->ID, '_convoca_estado', true ),
				'fecha'       => $hour->post_date,
			);
		}

		wp_send_json_success( $data );
	}

	public function ajax_delete_member_data(): void {
		$data = wp_unslash( $_POST );
		check_ajax_referer( 'convoca_actions_' . $data['post_id'], 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Sin permisos', 'convoca-members' ) ) );
		}

		$member_id = absint( $data['post_id'] );
		$member    = get_post( $member_id );

		if ( ! $member || $member->post_type !== 'miembro' ) {
			wp_send_json_error( array( 'message' => __( 'Miembro no encontrado', 'convoca-members' ) ) );
		}

		global $wpdb;

		$email = get_post_meta( $member_id, '_convoca_email', true );

		// **Sin correo no se buscan inscripciones.** Se buscan por `_convoca_email`, así que con la cadena vacía lo que
		// casa son las inscripciones sin correo — que son de otras personas. Medido: una ficha sin correo se llevaba
		// por delante la inscripción de un tercero (members#80). Sin correo no se puede afirmar que sean suyas, así
		// que no se tocan. Sus horas sí se borran: esas van por `_convoca_member_id`, que es inequívoco.
		$inscriptions = array();
		if ( '' !== (string) $email ) {
			$inscriptions = get_posts(
				array(
					'post_type'      => 'inscripcion',
					'posts_per_page' => -1,
					'meta_key'       => '_convoca_email',
					'meta_value'     => $email,
				)
			);
		}
		foreach ( $inscriptions as $insc ) {
			wp_delete_post( $insc->ID, true );
		}

		$hours = get_posts(
			array(
				'post_type'      => 'registro_hora',
				'posts_per_page' => -1,
				'meta_key'       => '_convoca_member_id',
				'meta_value'     => (string) $member_id,
			)
		);
		foreach ( $hours as $hour ) {
			wp_delete_post( $hour->ID, true );
		}

		wp_delete_post( $member_id, true );

		// El listado cachea cinco minutos: sin esto la ficha seguía apareciendo (y el enlace daba
		// «Miembro no encontrado» al reintentar, porque ya no existía).
		Listado_Cache::invalidar();

		wp_send_json_success( array( 'message' => __( 'Todos los datos del miembro han sido eliminados.', 'convoca-members' ) ) );
	}

	/**
	 * Guarda la fecha de caducidad de un documento (issue #31).
	 *
	 * Lo lanza el formulario que hay junto a cada documento en la ficha. Solo quien gestiona el voluntariado:
	 * un socio no decide cuándo caduca su propio DNI.
	 */
	public function guardar_caducidad(): void {
		$doc = isset( $_POST['documento_id'] ) ? absint( wp_unslash( $_POST['documento_id'] ) ) : 0;

		if ( $doc <= 0 || 'convoca_documento' !== get_post_type( $doc ) ) {
			wp_die( esc_html__( 'Documento no encontrado.', 'convoca-members' ) );
		}

		if ( ! current_user_can( 'gestionar_documentos_voluntariado' ) ) {
			wp_die( esc_html__( 'No tienes permiso para cambiar la vigencia de los documentos.', 'convoca-members' ) );
		}

		check_admin_referer( 'convoca_guardar_caducidad_' . $doc );

		$fecha = isset( $_POST['fecha_caducidad'] ) ? sanitize_text_field( wp_unslash( $_POST['fecha_caducidad'] ) ) : '';

		// El patrón solo no basta: `2026-13-45` lo cumple (trece meses, cuarenta y cinco días) y dejaba el documento con
		// una vigencia que no existe, dejando a quien compara contra hoy sin saber qué hacer con ella (members#80).
		// `checkdate()` es quien dice si el día existe de verdad.
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $partes ) && checkdate( (int) $partes[2], (int) $partes[3], (int) $partes[1] ) ) {
			$fecha = sprintf( '%04d-%02d-%02d', (int) $partes[1], (int) $partes[2], (int) $partes[3] );
		} else {
			$fecha = '';
		}

		if ( '' === $fecha ) {
			delete_post_meta( $doc, '_convoca_fecha_caducidad' );
		} else {
			update_post_meta( $doc, '_convoca_fecha_caducidad', $fecha );
		}

		$destino = wp_get_referer();
		wp_safe_redirect( $destino ? $destino : admin_url() );
		exit;
	}
}
