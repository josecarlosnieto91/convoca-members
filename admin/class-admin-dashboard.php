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
 * Admin Dashboard Widget for Convoca alerts and quick stats.
 *
 * Displays:
 * - Key metrics (active members, pending payments, expiring soon)
 * - Action items requiring attention
 * - Recent system events
 *
 * @package Convoca\Members
 */

namespace Convoca\Members;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Dashboard {

	public function __construct() {
		add_action( 'wp_dashboard_setup', array( $this, 'register_widget' ) );
		add_action( 'admin_head', array( $this, 'widget_styles' ) );
	}

	/**
	 * Register the dashboard widget.
	 */
	public function register_widget(): void {
		// Con `edit_posts` el widget dependía de una capacidad del blog que el monitor ya no tiene
		// (core#148); lo que gobierna esta pantalla es la gestión de personas.
		if ( ! current_user_can( 'gestionar_miembros' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'convoca_dashboard_alerts',
			'🌿 ' . get_bloginfo( 'name' ) . ' — ' . __( 'Panel de control', 'convoca-members' ),
			array( $this, 'render_widget' )
		);
	}

	/**
	 * Render the dashboard widget content.
	 */
	public function render_widget(): void {
		$stats  = $this->get_stats();
		$alerts = $this->get_alerts( $stats );
		$recent = $this->get_recent_events();

		echo '<div class="conv-dashboard-widget">';

		// Quick stats row.
		echo '<div class="conv-dash-stats">';
		$this->render_stat( '👥', $stats['total_active'], 'Activos' );
		$this->render_stat( '⏳', $stats['pending_payment'], 'Pend. pago' );
		$this->render_stat( '⚠️', $stats['expiring_soon'], 'Vencen pronto' );
		$this->render_stat( '🕐', $stats['hours_month'] . 'h', 'Voluntariado (mes)' );
		echo '</div>';

		// Alerts section.
		if ( ! empty( $alerts ) ) {
			echo '<div class="conv-dash-alerts">';
			echo '<h4>' . esc_html__( '⚡ Requiere atención', 'convoca-members' ) . '</h4>';
			echo '<ul>';
			foreach ( $alerts as $alert ) {
				printf(
					'<li class="conv-alert--%s"><span class="conv-alert__icon">%s</span> %s %s</li>',
					esc_attr( $alert['severity'] ),
					esc_html( $alert['icon'] ),
					esc_html( $alert['message'] ),
					! empty( $alert['link'] ) ? '<a href="' . esc_url( $alert['link'] ) . '">Ver →</a>' : ''
				);
			}
			echo '</ul>';
			echo '</div>';
		} else {
			echo '<div class="conv-dash-ok"><span>✅</span> Todo en orden. No hay alertas pendientes.</div>';
		}

		// Recent events.
		if ( ! empty( $recent ) ) {
			echo '<div class="conv-dash-recent">';
			echo '<h4>' . esc_html__( '📋 Actividad reciente', 'convoca-members' ) . '</h4>';
			echo '<table class="conv-dash-table">';
			foreach ( $recent as $event ) {
				printf(
					'<tr><td class="conv-dash-time">%s</td><td>%s</td></tr>',
					esc_html( $event['time'] ),
					esc_html( $event['message'] )
				);
			}
			echo '</table>';
			echo '</div>';
		}

		// Quick links.
		echo '<div class="conv-dash-links">';
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=conv-members' ) ) . '" class="button">Gestionar socios</a> ';
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=conv-members-settings' ) ) . '" class="button">Ajustes</a> ';
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=conv-horas' ) ) . '" class="button">' . esc_html__( 'Horas voluntariado', 'convoca-members' ) . '</a>';
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render a single stat box.
	 */
	private function render_stat( string $icon, mixed $value, string $label ): void {
		printf(
			'<div class="conv-dash-stat"><span class="conv-dash-stat__icon">%s</span><span class="conv-dash-stat__value">%s</span><span class="conv-dash-stat__label">%s</span></div>',
			esc_html( $icon ),
			esc_html( $value ),
			esc_html( $label )
		);
	}

	/**
	 * Get current statistics.
	 *
	 * @return array<string, mixed>
	 */
	/**
	 * Cuenta socios en un estado, con el criterio del listado de socios.
	 *
	 * Única fuente de la cifra: la usan el widget del panel de members y el aviso del panel del
	 * ecosistema (core#150), para que no puedan discrepar.
	 *
	 * @param string $estado Estado del socio (`pendiente_pago`, `pendiente_documentacion`…).
	 * @return int
	 */
	private static function contar_por_estado( string $estado ): int {
		global $wpdb;

		// El valor legado (`pendiente`) también es `pendiente_documentacion` (members#232): si no se
		// suma aquí, el aviso del Escritorio y la barra del listado se contradicen con la tabla.
		$valores = array( $estado );
		foreach ( \Convoca\Members\Estados::ESTADOS_LEGADOS as $legado => $valido ) {
			if ( $valido === $estado ) {
				$valores[] = $legado;
			}
		}
		$marcadores = implode( ', ', array_fill( 0, count( $valores ), '%s' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- marcadores generados, no datos.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- marcadores generados, no datos.
				"SELECT COUNT(*) FROM {$wpdb->posts} p
                 JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                 WHERE p.post_type = 'miembro' AND p.post_status = 'publish'
                 AND pm.meta_key = '_convoca_estado_miembro' AND pm.meta_value IN ( {$marcadores} )",
				$valores
			)
		);
	}

	/**
	 * Aporta al panel del ecosistema las altas que esperan algo (core#150).
	 *
	 * Dos avisos separados, no una suma: cada uno enlaza a su listado filtrado y su cifra tiene que
	 * cuadrar con él por separado.
	 *
	 * @param array<string, array{texto: string, cuenta: int, url: string}> $items Avisos ya aportados.
	 * @return array<string, array{texto: string, cuenta: int, url: string}>
	 */
	public static function anunciar_pendientes( array $items ): array {
		if ( ! current_user_can( 'gestionar_miembros' ) ) {
			return $items;
		}

		$items['socios_pendientes_pago'] = array(
			'texto'  => __( 'socios pendientes de pago', 'convoca-members' ),
			'cuenta' => self::contar_por_estado( 'pendiente_pago' ),
			'url'    => admin_url( 'admin.php?page=conv-members&status=pendiente_pago' ),
		);

		$items['socios_pendientes_documentacion'] = array(
			'texto'  => __( 'socios pendientes de documentación', 'convoca-members' ),
			'cuenta' => self::contar_por_estado( 'pendiente_documentacion' ),
			'url'    => admin_url( 'admin.php?page=conv-members&status=pendiente_documentacion' ),
		);

		return $items;
	}

	/**
	 * Cifras del panel de members.
	 *
	 * @return array<string, int|float>
	 */
	private function get_stats(): array {
		global $wpdb;

		$default_stats = array(
			'total_active'    => 0,
			'pending_payment' => 0,
			'expiring_soon'   => 0,
			'hours_month'     => 0,
			'new_month'       => 0,
			'pending_docs'    => 0,
			'recent_errors'   => 0,
		);

		try {
			$today      = wp_date( 'Y-m-d' );
			$week_later = wp_date( 'Y-m-d', strtotime( '+7 days' ) );
			$month_ago  = wp_date( 'Y-m-d', strtotime( '-30 days' ) );

			// Active members.
			$total_active = (int) $wpdb->get_var(
				"SELECT COUNT(*) FROM {$wpdb->posts} p
                 JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                 WHERE p.post_type = 'miembro' AND p.post_status = 'publish'
                 AND pm.meta_key = '_convoca_estado_miembro' AND pm.meta_value = 'activo'"
			);

			// Pending payment.
			$pending_payment = self::contar_por_estado( 'pendiente_pago' );

			// Expiring within 7 days.
			$expiring_soon = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->posts} p
                 JOIN {$wpdb->postmeta} pm_e ON p.ID = pm_e.post_id AND pm_e.meta_key = '_convoca_estado_miembro' AND pm_e.meta_value = 'activo'
                 JOIN {$wpdb->postmeta} pm_r ON p.ID = pm_r.post_id AND pm_r.meta_key = '_convoca_fecha_renovacion'
                 WHERE p.post_type = 'miembro' AND p.post_status = 'publish'
                 AND CAST(pm_r.meta_value AS DATE) BETWEEN %s AND %s",
					$today,
					$week_later
				)
			);

			// Volunteer hours this month.
			$hours_month = (float) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COALESCE(SUM(pm.meta_value), 0) FROM {$wpdb->posts} p
                 JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_convoca_horas'
                 WHERE p.post_type = 'registro_hora' AND p.post_status = 'publish'
                 AND p.post_date >= %s",
					$month_ago . ' 00:00:00'
				)
			);

			// New members this month.
			$new_month = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->posts}
                 WHERE post_type = 'miembro' AND post_status = 'publish'
                 AND post_date >= %s",
					$month_ago . ' 00:00:00'
				)
			);

			// Pending documentation.
			$pending_docs = self::contar_por_estado( 'pendiente_documentacion' );

			// System errors (last 24h).
			$table_logs    = $wpdb->prefix . 'convoca_logs';
			$recent_errors = 0;
			// Basic check if table exists.
			$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_logs ) ) === $table_logs;

			if ( $table_exists ) {
				$recent_errors = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(*) FROM $table_logs
                     WHERE level = 'error' AND created_at >= %s",
						wp_date( 'Y-m-d H:i:s', strtotime( '-24 hours' ) )
					)
				);
			}

			return compact(
				'total_active',
				'pending_payment',
				'expiring_soon',
				'hours_month',
				'new_month',
				'pending_docs',
				'recent_errors'
			);
		} catch ( \Throwable $e ) {
			\Convoca\Core\Logger::error( 'Convoca Dashboard Stats Error: ' . $e->getMessage(), 'Dashboard' );
			return $default_stats;
		}
	}

	/**
	 * Generate actionable alerts from stats.
	 *
	 * @param array<string, mixed> $stats
	 * @return array<int, array<string, mixed>>
	 */
	private function get_alerts( array $stats ): array {
		$alerts = array();

		// Supresiones pedidas y sin resolver (members#42). El socio las pide desde su panel y la junta recibe
		// correo, pero el aviso del escritorio es lo que hace que no se queden ahí.
		$supresiones = \Convoca\Members\GDPR_Tools::contar_supresiones_pendientes();
		if ( $supresiones > 0 ) {
			$alerts[] = array(
				'severity' => 'warning',
				'icon'     => '🗑️',
				'message'  => $supresiones . ' socio(s) han pedido la supresión de sus datos: hay que resolverla con el borrador de datos personales.',
				'link'     => admin_url( 'edit.php?post_type=miembro&privacidad_filter=supresion' ),
			);
		}

		// Consentimiento sin registrar (members#41): el RGPD pide poder demostrarlo, así que mientras haya
		// socios activos sin constancia, esto es un aviso de verdad y no un adorno del escritorio.
		$sin_consentimiento = \Convoca\Members\GDPR_Tools::contar_sin_consentimiento();
		if ( $sin_consentimiento > 0 ) {
			$alerts[] = array(
				'severity' => 'warning',
				'icon'     => '🔏',
				'message'  => $sin_consentimiento . ' socio(s) activo(s) sin consentimiento registrado.',
				'link'     => admin_url( 'edit.php?post_type=miembro&consentimiento_filter=sin' ),
			);
		}

		if ( $stats['expiring_soon'] > 0 ) {
			$alerts[] = array(
				'severity' => 'warning',
				'icon'     => '⚠️',
				'message'  => $stats['expiring_soon'] . ' membresía(s) vencen en los próximos 7 días.',
				'link'     => admin_url( 'admin.php?page=conv-members&status=activo' ),
			);
		}

		if ( $stats['pending_payment'] > 0 ) {
			$alerts[] = array(
				'severity' => 'warning',
				'icon'     => '💳',
				'message'  => $stats['pending_payment'] . ' socio(s) con pago pendiente.',
				'link'     => admin_url( 'admin.php?page=conv-members&status=pendiente_pago' ),
			);
		}

		if ( $stats['pending_docs'] > 0 ) {
			$alerts[] = array(
				'severity' => 'info',
				'icon'     => '📄',
				'message'  => $stats['pending_docs'] . ' solicitud(es) pendiente(s) de documentación.',
				'link'     => admin_url( 'admin.php?page=conv-members&status=pendiente_documentacion' ),
			);
		}

		if ( $stats['recent_errors'] > 0 ) {
			$alerts[] = array(
				'severity' => 'error',
				'icon'     => '🔴',
				'message'  => $stats['recent_errors'] . ' error(es) del sistema en las últimas 24h.',
				'link'     => admin_url( 'admin.php?page=conv-members-logs' ),
			);
		}

		return $alerts;
	}

	/**
	 * Get recent system events for the dashboard.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_recent_events(): array {
		$logs = \Convoca\Core\Logger::get_logs(
			array(
				'limit' => 8,
			)
		);

		$events = array();
		foreach ( $logs as $log ) {
			$time = '';
			if ( ! empty( $log['created_at'] ) ) {
				$diff = human_time_diff( strtotime( $log['created_at'] ), time() );
				$time = 'hace ' . $diff;
			}

			$events[] = array(
				'time'    => $time,
				'message' => mb_substr( $log['message'] ?? '', 0, 80 ),
			);
		}

		return $events;
	}

	/**
	 * Inline styles for the dashboard widget.
	 */
	public function widget_styles(): void {
		$screen = get_current_screen();
		if ( ! $screen || $screen->id !== 'dashboard' ) {
			return;
		}

		echo '<style>
        .conv-dashboard-widget { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }

        .conv-dash-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 15px;
        }
        .conv-dash-stat {
            text-align: center;
            padding: 12px 8px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }
        .conv-dash-stat__icon { display: block; font-size: 20px; margin-bottom: 4px; }
        .conv-dash-stat__value { display: block; font-size: 22px; font-weight: 700; color: #2c5e3e; }
        .conv-dash-stat__label { display: block; font-size: 11px; color: #50575e; margin-top: 2px; }

        .conv-dash-alerts { margin-bottom: 15px; }
        .conv-dash-alerts h4 { margin: 0 0 8px; font-size: 14px; }
        .conv-dash-alerts ul { margin: 0; padding: 0; list-style: none; }
        .conv-dash-alerts li {
            padding: 8px 12px;
            margin-bottom: 4px;
            border-radius: 6px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .conv-dash-alerts li a { margin-left: auto; font-size: 12px; text-decoration: none; }
        .conv-alert--warning { background: #fff3cd; border: 1px solid #ffc107; }
        .conv-alert--error { background: #f8d7da; border: 1px solid #f5c6cb; }
        /* El enlace del aviso heredaba el azul de marca sobre rosa (4,2:1, members#233). */
        .conv-alert--error a { color: #1e40af; }
        .conv-alert--info { background: #d1ecf1; border: 1px solid #bee5eb; }

        .conv-dash-ok {
            text-align: center;
            padding: 15px;
            background: #d4edda;
            border-radius: 8px;
            color: #155724;
            margin-bottom: 15px;
        }

        .conv-dash-recent { margin-bottom: 15px; }
        .conv-dash-recent h4 { margin: 0 0 8px; font-size: 14px; }
        .conv-dash-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .conv-dash-table tr { border-bottom: 1px solid #f0f0f0; }
        .conv-dash-table td { padding: 5px 0; }
        .conv-dash-time { color: #50575e; white-space: nowrap; width: 80px; }

        .conv-dash-links { padding-top: 10px; border-top: 1px solid #e9ecef; }
        .conv-dash-links .button { font-size: 12px; }
        </style>';
	}
}
