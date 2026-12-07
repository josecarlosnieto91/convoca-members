<?php

/**
 * Convoca Members
 *
 * @package    Convoca\Members
 * @subpackage Public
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
 * Public verification page for certificates.
 * Shortcode: [convoca_verificar_certificado]
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Verificar_Certificado {

	public function __construct() {
		add_shortcode( 'convoca_verificar_certificado', array( $this, 'render' ) );
	}

	/** Intentos de verificación por visitante y hora. */
	private const INTENTOS_POR_HORA = 20;

	/**
	 * Comprueba y consume un intento de verificación para esta IP.
	 *
	 * Los identificadores son cortos y no llevan sesión: sin tope, un script comprueba miles por minuto y
	 * con paciencia acaba dando con uno, revelando nombre y horas del voluntario (members#200).
	 *
	 * El tope es el mismo para todos, también para quien administra: una excepción por capacidad deja el
	 * agujero abierto para cualquiera que consiga esa capacidad, y se salta con `delete_transient` si
	 * alguna vez estorba.
	 *
	 * @return bool
	 */
	private static function dentro_del_limite(): bool {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( '' === $ip ) {
			return true;
		}

		$clave    = 'convoca_cert_intentos_' . md5( $ip );
		$intentos = (int) get_transient( $clave );

		if ( $intentos >= self::INTENTOS_POR_HORA ) {
			return false;
		}

		set_transient( $clave, $intentos + 1, HOUR_IN_SECONDS );

		return true;
	}

	public function render(): string {
		// La hoja del formulario público, no el área privada: esta página la visita
		// cualquiera con el código del certificado y hasta ahora se llevaba 13 KB de
		// CSS + 61 KB de JS de la zona de socios, que no usa.
		wp_enqueue_style( 'conv-members-public' );

		$cert_id = isset( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : '';
		$search  = isset( $_POST['certificado_id'] ) ? sanitize_text_field( wp_unslash( $_POST['certificado_id'] ) ) : $cert_id;

		ob_start();

		echo '<div class="conv-verify-container">';

		$bloqueado = false;

		if ( $search && ! self::dentro_del_limite() ) {
			$bloqueado = true;
			?>
			<div class="convoca-alert convoca-alert--danger convoca-card">
				<div class="conv-cert-header">
					<span class="conv-cert-icon">⏳</span>
					<h2><?php esc_html_e( 'Demasiados intentos', 'convoca-members' ); ?></h2>
				</div>
				<p><?php esc_html_e( 'Has hecho muchas comprobaciones seguidas. Espera un rato y vuelve a intentarlo.', 'convoca-members' ); ?></p>
			</div>
			<?php
		}

		if ( $search && ! $bloqueado ) {
			$result = Certificate_Generator::verify( $search );

			if ( $result ) {
				$caducado     = ( $result['estado'] ?? 'vigente' ) === 'caducado';
				$valido_hasta = ! empty( $result['valido_hasta'] ) ? wp_date( 'd/m/Y', strtotime( $result['valido_hasta'] ) ) : '';
				?>
				<div class="convoca-alert <?php echo $caducado ? 'convoca-alert--warning convoca-card conv-cert-result' : 'convoca-alert--ok convoca-card conv-cert-result'; ?>">
					<div class="conv-cert-header">
						<span class="conv-cert-icon"><?php echo $caducado ? '⚠️' : '✅'; ?></span>
						<h2 class="text-gradient"><?php echo $caducado ? esc_html__( 'Certificado Caducado', 'convoca-members' ) : esc_html__( 'Certificado Válido', 'convoca-members' ); ?></h2>
					</div>
					<div class="conv-cert-details">
						<div class="detail-row">
							<span class="detail-label"><?php esc_html_e( 'Nombre:', 'convoca-members' ); ?></span>
							<span class="detail-value"><?php echo esc_html( $result['nombre'] ); ?></span>
						</div>
						<div class="detail-row">
							<span class="detail-label"><?php esc_html_e( 'Horas:', 'convoca-members' ); ?></span>
							<span class="detail-value"><?php echo esc_html( Texto_PDF::horas( (float) $result['horas'] ) ); ?> h</span>
						</div>
						<div class="detail-row">
							<span class="detail-label"><?php esc_html_e( 'Emisión:', 'convoca-members' ); ?></span>
							<span class="detail-value"><?php echo esc_html( $result['emitido'] ? (string) wp_date( 'd/m/Y', (int) strtotime( (string) $result['emitido'] ) ) : '—' ); ?></span>
						</div>
						<?php if ( $valido_hasta ) : ?>
						<div class="detail-row">
							<span class="detail-label"><?php esc_html_e( 'Válido hasta:', 'convoca-members' ); ?></span>
							<span class="detail-value"><?php echo esc_html( $valido_hasta ); ?></span>
						</div>
						<?php endif; ?>
						<div class="detail-row">
							<span class="detail-label"><?php esc_html_e( 'ID:', 'convoca-members' ); ?></span>
							<span class="detail-value"><code><?php echo esc_html( $result['certificado_id'] ); ?></code></span>
						</div>
					</div>
				</div>
				<?php
			} else {
				?>
				<div class="convoca-alert convoca-alert--danger convoca-card">
					<div class="conv-cert-header">
						<span class="conv-cert-icon">❌</span>
						<h2><?php esc_html_e( 'Certificado No Encontrado', 'convoca-members' ); ?></h2>
					</div>
					<p><?php esc_html_e( 'El ID de certificado proporcionado no es válido o no existe en nuestros registros.', 'convoca-members' ); ?></p>
				</div>
				<?php
			}
		}

		?>
		<div class="convoca-card convoca-form conv-verify-card">
			<h2 class="text-gradient">🔍 <?php esc_html_e( 'Verificar Certificado', 'convoca-members' ); ?></h2>
			<p class="subtitle"><?php esc_html_e( 'Introduce el ID del certificado para verificar su autenticidad y validez oficial.', 'convoca-members' ); ?></p>

			<form method="post" class="conv-verify-form">
				<div class="form-group">
					<label for="certificado_id"><?php esc_html_e( 'ID del Certificado', 'convoca-members' ); ?></label>
					<input type="text" id="certificado_id" name="certificado_id"
							placeholder="<?php esc_attr_e( 'Ej: VOL-2026-XXXXXXXXXX', 'convoca-members' ); ?>"
							value="<?php echo esc_attr( $search ); ?>" required>
				</div>
				<div class="form-actions">
					<button type="submit" class="wp-block-button__link">
						<?php esc_html_e( 'Verificar Ahora', 'convoca-members' ); ?>
					</button>
				</div>
			</form>
		</div>
		</div>
		<?php

		return (string) ob_get_clean();
	}
}
