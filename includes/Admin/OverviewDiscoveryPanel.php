<?php
/**
 * Compact discovery status for Overview sidebar.
 *
 * @package WPAIL\Admin
 */

declare(strict_types=1);

namespace WPAIL\Admin;

use WPAIL\AiTxt\AiTxtSettings;
use WPAIL\Discovery\KnowledgePage;
use WPAIL\Discovery\Search\AgentSearchSettings;
use WPAIL\Discovery\Search\SearchEndpointStatus;
use WPAIL\Health\DiscoveryEndpointVerifier;
use WPAIL\LLMsTxt\ConflictDetector;
use WPAIL\LLMsTxt\LLMsTxtSettings;

class OverviewDiscoveryPanel {

	public static function render_main_strip(): void {
		$settings_url = admin_url( 'admin.php?page=wpail_settings' );
		$sections     = self::settings_mirror_sections();
		?>
		<div class="wpail-overview__discovery-strip">
			<div class="wpail-overview__discovery-strip-top">
				<strong class="wpail-overview__discovery-strip-label"><?php esc_html_e( 'AI Discovery', 'ai-layer' ); ?></strong>
				<a class="wpail-overview__discovery-strip-link" href="<?php echo esc_url( $settings_url ); ?>">
					<?php esc_html_e( 'AI Discovery settings', 'ai-layer' ); ?>
				</a>
			</div>
			<p class="description wpail-overview__discovery-strip-lead">
				<?php esc_html_e( 'What you have turned on in Settings (On/Off).', 'ai-layer' ); ?>
			</p>

			<?php foreach ( $sections as $section ) : ?>
				<div class="wpail-overview__discovery-strip-group">
					<h3 class="wpail-overview__discovery-strip-heading"><?php echo esc_html( (string) $section['title'] ); ?></h3>
					<?php self::render_chip_row_toggles( $section['items'] ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	public static function render(): void {
		$checks     = DiscoveryEndpointVerifier::run_cached();
		$conflicts  = ( new ConflictDetector() )->get_conflicts();
		$worst      = self::worst_status( $checks );
		$settings_url = admin_url( 'admin.php?page=wpail_settings' );
		$refresh_url  = wp_nonce_url(
			add_query_arg( 'wpail_refresh_discovery_checks', '1', admin_url( 'admin.php?page=wpail_dashboard' ) ),
			'wpail_refresh_discovery'
		);

		$extras = self::extra_toggles();
		?>
		<div class="wpail-card wpail-overview__discovery-card">
			<div class="wpail-overview__discovery-card-head">
				<h2 class="wpail-overview__discovery-title"><?php esc_html_e( 'Live URL checks', 'ai-layer' ); ?></h2>
				<?php echo self::http_checks_badge( $worst, $checks ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<p class="description wpail-overview__discovery-lead">
				<?php esc_html_e( 'HTTP probes for enabled discovery URLs (not the same as On/Off in the main column). Cached ~15 minutes.', 'ai-layer' ); ?>
			</p>

			<?php foreach ( $conflicts as $conflict ) : ?>
				<div class="notice notice-warning inline wpail-overview__discovery-conflict">
					<p><?php echo wp_kses_post( $conflict['message'] ); ?></p>
				</div>
			<?php endforeach; ?>

			<?php if ( 'critical' === $worst ) : ?>
				<div class="notice notice-error inline wpail-overview__discovery-conflict">
					<p><?php esc_html_e( 'At least one URL failed — fix conflicts or hosting rules below.', 'ai-layer' ); ?></p>
				</div>
			<?php endif; ?>

			<table class="widefat striped wpail-overview__discovery-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Endpoint', 'ai-layer' ); ?></th>
						<th scope="col"><?php esc_html_e( 'HTTP', 'ai-layer' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $checks as $row ) : ?>
						<tr>
							<td>
								<a href="<?php echo esc_url( (string) $row['url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo esc_html( (string) $row['label'] ); ?>
								</a>
							</td>
							<td><?php self::render_http_badge( (string) $row['status'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( ! empty( $extras ) ) : ?>
				<p class="description wpail-overview__discovery-extras">
					<strong><?php esc_html_e( 'Also:', 'ai-layer' ); ?></strong>
					<?php echo esc_html( implode( ' · ', $extras ) ); ?>
				</p>
			<?php endif; ?>

			<div class="wpail-overview__discovery-actions">
				<a href="<?php echo esc_url( $refresh_url ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Re-run checks', 'ai-layer' ); ?>
				</a>
				<a href="<?php echo esc_url( $settings_url ); ?>" class="button button-link">
					<?php esc_html_e( 'AI Discovery settings', 'ai-layer' ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings sections reflected on Overview (same order as DiscoverySettingsView).
	 *
	 * @return list<array{title: string, items: list<array{label: string, on: bool, inactive?: bool, inactive_label?: string}>}>
	 */
	private static function settings_mirror_sections(): array {
		$state = DiscoverySettingsView::get_state();
		$well_known_mode = SettingsPage::AI_DISCOVERY_WELL_KNOWN === (string) ( $state['ai_discovery_mode'] ?? '' );

		$sections = [
			[
				'title' => __( 'Routing', 'ai-layer' ),
				'items' => [
					[
						'label' => $well_known_mode
							? __( '/.well-known/ai-layer (recommended)', 'ai-layer' )
							: __( '/llms.txt only mode', 'ai-layer' ),
						'on'    => true,
					],
					[
						'label' => 'llms.txt',
						'on'    => (bool) ( $state['llmstxt_enabled'] ?? false ),
					],
					[
						'label' => 'AI.txt',
						'on'    => (bool) ( $state['aitxt_enabled'] ?? false ),
					],
				],
			],
			[
				'title' => __( 'Published pages', 'ai-layer' ),
				'items' => [
					[
						'label' => __( 'Knowledge page', 'ai-layer' ),
						'on'    => (bool) ( $state['knowledge_page'] ?? false ),
					],
					[
						'label' => __( 'Knowledge noindex', 'ai-layer' ),
						'on'    => (bool) ( $state['knowledge_noindex'] ?? false ),
					],
					[
						'label' => __( '/ai-layer discovery page', 'ai-layer' ),
						'on'    => (bool) ( $state['ai_layer_page'] ?? false ),
					],
					[
						'label' => __( 'AI Layer sitemap', 'ai-layer' ),
						'on'    => (bool) ( $state['sitemap_enabled'] ?? false ),
					],
				],
			],
			[
				'title' => __( 'Site-wide discovery signals', 'ai-layer' ),
				'items' => [
					[
						'label' => __( 'Discovery link tags', 'ai-layer' ),
						'on'    => (bool) ( $state['head_links'] ?? false ),
					],
					[
						'label' => __( 'robots.txt injection', 'ai-layer' ),
						'on'    => (bool) ( $state['robots_injection'] ?? false ),
					],
					[
						'label' => __( 'HTTP discovery headers', 'ai-layer' ),
						'on'    => (bool) ( $state['http_headers'] ?? false ),
					],
				],
			],
			[
				'title' => __( 'Agent surfaces', 'ai-layer' ),
				'items' => [
					[
						'label' => __( 'NLWeb /ask', 'ai-layer' ),
						'on'    => (bool) ( $state['nlweb_ask'] ?? false ),
					],
					[
						'label' => __( 'Agent search', 'ai-layer' ),
						'on'    => (bool) ( $state['agent_search'] ?? false ),
					],
					[
						'label' => __( 'Agent search meta tags', 'ai-layer' ),
						'on'    => (bool) ( $state['agent_search_meta'] ?? false ),
					],
					[
						'label' => __( 'Search includes WP posts/pages', 'ai-layer' ),
						'on'    => (bool) ( $state['agent_search_pages'] ?? false ),
					],
					[
						'label' => __( 'Agent skills index', 'ai-layer' ),
						'on'    => (bool) ( $state['agent_skills'] ?? false ),
					],
					[
						'label'          => __( 'MCP public tools', 'ai-layer' ),
						'on'             => (bool) ( $state['mcp_public'] ?? false ),
						'inactive'       => empty( $state['mcp_adapter_active'] ),
						'inactive_label' => __( 'Needs MCP Adapter', 'ai-layer' ),
					],
					[
						'label'          => __( 'MCP ARD catalog', 'ai-layer' ),
						'on'             => (bool) ( $state['mcp_ard'] ?? false ),
						'inactive'       => empty( $state['mcp_adapter_active'] ),
						'inactive_label' => __( 'Needs MCP Adapter', 'ai-layer' ),
					],
				],
			],
			[
				'title' => __( 'Experimental', 'ai-layer' ),
				'items' => [
					[
						'label' => __( 'WebMCP form hints', 'ai-layer' ),
						'on'    => (bool) ( $state['webmcp_enabled'] ?? false ),
					],
					[
						'label' => __( 'Content-Usage header', 'ai-layer' ),
						'on'    => (bool) ( $state['content_usage'] ?? false ),
					],
				],
			],
		];

		return $sections;
	}

	/** @param list<array{label: string, on: bool, inactive?: bool, inactive_label?: string}> $items */
	private static function render_chip_row_toggles( array $items ): void {
		?>
		<div class="wpail-overview__discovery-chips" role="list">
			<?php foreach ( $items as $item ) : ?>
				<span class="wpail-overview__discovery-chip wpail-overview__discovery-chip--config" role="listitem">
					<span><?php echo esc_html( (string) $item['label'] ); ?></span>
					<?php self::render_toggle_badge( $item ); ?>
				</span>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/** @param array{label: string, on: bool, inactive?: bool, inactive_label?: string} $item */
	private static function render_toggle_badge( array $item ): void {
		if ( ! empty( $item['inactive'] ) ) {
			printf(
				'<span class="wpail-wizard__file-status-badge is-muted" title="%1$s">%2$s</span>',
				esc_attr__( 'Install and activate WordPress MCP Adapter to use this setting.', 'ai-layer' ),
				esc_html( (string) ( $item['inactive_label'] ?? __( 'Unavailable', 'ai-layer' ) ) )
			);
			return;
		}

		$on = (bool) ( $item['on'] ?? false );
		printf(
			'<span class="wpail-wizard__file-status-badge %1$s">%2$s</span>',
			$on ? 'is-on' : 'is-off',
			esc_html( $on ? __( 'On', 'ai-layer' ) : __( 'Off', 'ai-layer' ) )
		);
	}

	/** @param list<array{status: string}> $checks */
	private static function worst_status( array $checks ): string {
		$worst = 'good';
		foreach ( $checks as $row ) {
			if ( 'critical' === $row['status'] ) {
				return 'critical';
			}
			if ( 'recommended' === $row['status'] ) {
				$worst = 'recommended';
			}
		}
		return $worst;
	}

	/** @param list<array{status: string}> $checks */
	private static function http_checks_badge( string $worst, array $checks ): string {
		$total = count( $checks );
		$ok    = count( array_filter( $checks, static fn( array $r ): bool => 'good' === $r['status'] ) );

		$class = match ( $worst ) {
			'critical' => 'wpail-overview__summary-badge--fail',
			'recommended' => 'wpail-overview__summary-badge--warn',
			default => 'wpail-overview__summary-badge--ok',
		};

		$text = match ( $worst ) {
			'critical' => __( 'URL check failed', 'ai-layer' ),
			'recommended' => __( 'Review URL checks', 'ai-layer' ),
			default => 0 === $total
				? __( 'No URL checks', 'ai-layer' )
				: sprintf(
					/* translators: 1: passing count, 2: total HTTP checks run */
					__( '%1$d / %2$d URL checks passing', 'ai-layer' ),
					$ok,
					$total
				),
		};

		return sprintf( '<span class="wpail-overview__summary-badge %s">%s</span>', esc_attr( $class ), esc_html( $text ) );
	}

	private static function render_http_badge( string $status ): void {
		$class = match ( $status ) {
			'good' => 'is-on',
			'critical' => 'is-off',
			default => 'is-warn',
		};
		$label = match ( $status ) {
			'good' => __( 'OK', 'ai-layer' ),
			'critical' => __( 'Fail', 'ai-layer' ),
			default => __( 'Check', 'ai-layer' ),
		};
		printf(
			'<span class="wpail-wizard__file-status-badge %s">%s</span>',
			esc_attr( $class ),
			esc_html( $label )
		);
	}

	/** @return list<string> */
	private static function extra_toggles(): array {
		$bits = [];
		if ( (bool) AiTxtSettings::get( 'enabled', false ) ) {
			$bits[] = 'AI.txt';
		}
		if ( \WPAIL\Discovery\Nlweb\NlwebAskController::is_enabled() ) {
			$bits[] = 'POST /ask';
		}
		if ( SettingsPage::is_mcp_ard_enabled() && SettingsPage::is_mcp_public_tools_enabled() ) {
			$bits[] = 'MCP ARD';
		}
		if ( \WPAIL\Discovery\AgentSkills\AgentSkillsController::is_enabled() ) {
			$bits[] = __( 'Agent skills', 'ai-layer' );
		}
		$search = SearchEndpointStatus::get();
		if ( AgentSearchSettings::is_endpoint_enabled() && ( $search['external_clash'] || $search['plain_permalinks'] ) ) {
			$bits[] = __( 'Search uses REST mirror', 'ai-layer' );
		}
		if ( KnowledgePage::is_enabled() && KnowledgePage::is_noindex() ) {
			$bits[] = __( 'Knowledge: noindex', 'ai-layer' );
		}
		if ( ! (bool) LLMsTxtSettings::get( 'enabled', false ) ) {
			$bits[] = __( 'llms.txt off', 'ai-layer' );
		}

		return $bits;
	}
}