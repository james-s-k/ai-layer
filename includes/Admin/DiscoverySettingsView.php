<?php
/**
 * Shared AI Discovery settings UI and POST handling (Settings + Setup Wizard).
 *
 * @package WPAIL\Admin
 */

declare(strict_types=1);

namespace WPAIL\Admin;

use WPAIL\AiTxt\AiTxtController;
use WPAIL\AiTxt\AiTxtSettings;
use WPAIL\Discovery\AgentSkills\AgentSkillsController;
use WPAIL\Discovery\KnowledgePage;
use WPAIL\Discovery\Mcp\ArdController;
use WPAIL\Discovery\Search\AgentSearchSettings;
use WPAIL\Discovery\Search\SearchEndpointProbe;
use WPAIL\LLMsTxt\LLMsTxtController;
use WPAIL\LLMsTxt\LLMsTxtSettings;
use WPAIL\Rest\McpServerCardController;
use WPAIL\Support\McpAdapter;
use WPAIL\WellKnown\AiLayerController;

class DiscoverySettingsView {

	public const LAYOUT_SETTINGS = 'settings';
	public const LAYOUT_WIZARD    = 'wizard';

	public const POST_LLMSTXT_ENABLED = 'wpail_llmstxt_enabled';
	public const POST_AITXT_ENABLED   = 'wpail_aitxt_enabled';

	/** @return array<string, mixed> */
	public static function get_state(): array {
		$knowledge = (bool) SettingsPage::get( SettingsPage::SETTING_KNOWLEDGE_PAGE_ENABLED, true );
		$mcp_active = McpAdapter::is_available();

		return [
			'ai_discovery_mode'   => (string) SettingsPage::get( SettingsPage::SETTING_AI_DISCOVERY_MODE, SettingsPage::AI_DISCOVERY_WELL_KNOWN ),
			'head_links'            => (bool) SettingsPage::get( SettingsPage::SETTING_HEAD_LINKS_ENABLED, true ),
			'robots_injection'      => (bool) SettingsPage::get( SettingsPage::SETTING_ROBOTS_INJECTION_ENABLED, true ),
			'http_headers'          => (bool) SettingsPage::get( SettingsPage::SETTING_HTTP_HEADERS_ENABLED, true ),
			'ai_layer_page'         => (bool) SettingsPage::get( SettingsPage::SETTING_AI_LAYER_PAGE_ENABLED, true ),
			'knowledge_page'        => $knowledge,
			'knowledge_noindex'     => (bool) SettingsPage::get( SettingsPage::SETTING_KNOWLEDGE_PAGE_NOINDEX, SettingsPage::DEFAULT_KNOWLEDGE_PAGE_NOINDEX ),
			'sitemap_enabled'       => (bool) SettingsPage::get( SettingsPage::SETTING_SITEMAP_ENABLED, true ),
			'mcp_public'            => SettingsPage::is_mcp_public_tools_enabled(),
			'mcp_ard'               => SettingsPage::is_mcp_ard_enabled(),
			'mcp_adapter_active'    => $mcp_active,
			'nlweb_ask'             => (bool) SettingsPage::get( SettingsPage::SETTING_NLWEB_ASK_ENABLED, true ),
			'agent_skills'          => (bool) SettingsPage::get( SettingsPage::SETTING_AGENT_SKILLS_ENABLED, true ),
			'agent_search'          => (bool) SettingsPage::get( SettingsPage::SETTING_AGENT_SEARCH_ENABLED, true ),
			'agent_search_meta'     => (bool) SettingsPage::get( SettingsPage::SETTING_AGENT_SEARCH_META_ENABLED, true ),
			'agent_search_pages'    => (bool) SettingsPage::get( SettingsPage::SETTING_AGENT_SEARCH_INCLUDE_PAGES, false ),
			'agent_search_limit'    => (int) SettingsPage::get( SettingsPage::SETTING_AGENT_SEARCH_DEFAULT_LIMIT, 5 ),
			'webmcp_enabled'        => (bool) SettingsPage::get( SettingsPage::SETTING_WEBMCP_ENABLED, false ),
			'webmcp_action_id'      => (int) SettingsPage::get( SettingsPage::SETTING_WEBMCP_ACTION_ID, 0 ),
			'content_usage'         => (bool) SettingsPage::get( SettingsPage::SETTING_CONTENT_USAGE_ENABLED, false ),
			'llmstxt_enabled'       => (bool) LLMsTxtSettings::get( 'enabled', true ),
			'aitxt_enabled'         => (bool) AiTxtSettings::get( 'enabled', false ),
		];
	}

	/** @param array<string, mixed> $state */
	public static function guidance_context( array $state ): array {
		return [
			'mcp_adapter_active'     => (bool) ( $state['mcp_adapter_active'] ?? false ),
			'knowledge_page_enabled' => (bool) ( $state['knowledge_page'] ?? false ),
		];
	}

	public static function render_badge_legend(): void {
		?>
		<p class="description" style="margin-bottom:16px;">
			<?php esc_html_e( 'Badge colours: green = recommended (leave on); orange = optional, experimental, or needs MCP Adapter; red = caution (may limit compatibility). Amber notes add detail below a setting.', 'ai-layer' ); ?>
		</p>
		<?php
	}

	/**
	 * @param array{conflicts?: list<array{severity: string, message: string}>} $options
	 */
	public static function render( string $layout, array $options = [] ): void {
		$state  = self::get_state();
		$ctx    = self::guidance_context( $state );
		$wizard = self::LAYOUT_WIZARD === $layout;

		if ( $wizard ) {
			self::render_wizard_minimal( $state, $ctx );
			return;
		}

		self::render_mode_settings( $state, $ctx );
		self::render_section_published( $layout, $state, $ctx );
		self::render_section_signals( $layout, $state, $ctx );
		self::render_section_agents( $layout, $state, $ctx );
		self::render_section_experimental( $state, $ctx );
	}

	/**
	 * Merge discovery keys into wpail_settings from POST.
	 *
	 * @param array<string, mixed> $post
	 * @param array<string, mixed> $existing_settings
	 * @return array<string, mixed>
	 */
	public static function patch_settings_from_post( array $post, array $existing_settings, bool $wizard_compact ): array {
		if ( $wizard_compact ) {
			return [
				SettingsPage::SETTING_KNOWLEDGE_PAGE_ENABLED => self::post_checked( $post, SettingsPage::SETTING_KNOWLEDGE_PAGE_ENABLED, 'knowledge_page_enabled' ),
				SettingsPage::SETTING_KNOWLEDGE_PAGE_NOINDEX   => self::post_checked( $post, SettingsPage::SETTING_KNOWLEDGE_PAGE_NOINDEX, 'knowledge_page_noindex' ),
			];
		}

		$mcp_active = McpAdapter::is_available();
		$mode_raw   = self::post_string( $post, SettingsPage::SETTING_AI_DISCOVERY_MODE, 'ai_discovery_mode' );

		$search_on = self::post_checked( $post, SettingsPage::SETTING_AGENT_SEARCH_ENABLED, 'agent_search_enabled' );

		$patch = [
			SettingsPage::SETTING_AI_DISCOVERY_MODE => in_array(
				$mode_raw,
				[ SettingsPage::AI_DISCOVERY_WELL_KNOWN, SettingsPage::AI_DISCOVERY_LLMSTXT ],
				true
			) ? $mode_raw : SettingsPage::AI_DISCOVERY_WELL_KNOWN,
			SettingsPage::SETTING_HEAD_LINKS_ENABLED       => self::post_checked( $post, SettingsPage::SETTING_HEAD_LINKS_ENABLED, 'head_links_enabled' ),
			SettingsPage::SETTING_ROBOTS_INJECTION_ENABLED => self::post_checked( $post, SettingsPage::SETTING_ROBOTS_INJECTION_ENABLED, 'robots_injection_enabled' ),
			SettingsPage::SETTING_HTTP_HEADERS_ENABLED     => self::post_checked( $post, SettingsPage::SETTING_HTTP_HEADERS_ENABLED, 'http_headers_enabled' ),
			SettingsPage::SETTING_AI_LAYER_PAGE_ENABLED    => self::post_checked( $post, SettingsPage::SETTING_AI_LAYER_PAGE_ENABLED, 'ai_layer_page_enabled' ),
			SettingsPage::SETTING_KNOWLEDGE_PAGE_ENABLED   => self::post_checked( $post, SettingsPage::SETTING_KNOWLEDGE_PAGE_ENABLED, 'knowledge_page_enabled' ),
			SettingsPage::SETTING_KNOWLEDGE_PAGE_NOINDEX   => self::post_checked( $post, SettingsPage::SETTING_KNOWLEDGE_PAGE_NOINDEX, 'knowledge_page_noindex' ),
			SettingsPage::SETTING_SITEMAP_ENABLED          => self::post_checked( $post, SettingsPage::SETTING_SITEMAP_ENABLED, 'sitemap_enabled' ),
			SettingsPage::SETTING_NLWEB_ASK_ENABLED        => self::post_checked( $post, SettingsPage::SETTING_NLWEB_ASK_ENABLED, 'nlweb_ask_enabled' ),
			SettingsPage::SETTING_AGENT_SKILLS_ENABLED     => self::post_checked( $post, SettingsPage::SETTING_AGENT_SKILLS_ENABLED, 'agent_skills_enabled' ),
			SettingsPage::SETTING_AGENT_SEARCH_ENABLED     => $search_on,
			SettingsPage::SETTING_AGENT_SEARCH_META_ENABLED => $search_on && self::post_checked( $post, SettingsPage::SETTING_AGENT_SEARCH_META_ENABLED, 'agent_search_meta_enabled' ),
		];

		if ( $mcp_active ) {
			$patch[ SettingsPage::SETTING_MCP_PUBLIC_TOOLS_ENABLED ] = self::post_checked( $post, SettingsPage::SETTING_MCP_PUBLIC_TOOLS_ENABLED, 'mcp_public_tools_enabled' );
			$patch[ SettingsPage::SETTING_MCP_ARD_ENABLED ]          = self::post_checked( $post, SettingsPage::SETTING_MCP_ARD_ENABLED, 'mcp_ard_enabled' );
		} else {
			$patch[ SettingsPage::SETTING_MCP_PUBLIC_TOOLS_ENABLED ] = (bool) ( $existing_settings[ SettingsPage::SETTING_MCP_PUBLIC_TOOLS_ENABLED ] ?? false );
			$patch[ SettingsPage::SETTING_MCP_ARD_ENABLED ]          = (bool) ( $existing_settings[ SettingsPage::SETTING_MCP_ARD_ENABLED ] ?? false );
		}

		$patch[ SettingsPage::SETTING_WEBMCP_ENABLED ]        = self::post_checked( $post, SettingsPage::SETTING_WEBMCP_ENABLED );
		$patch[ SettingsPage::SETTING_WEBMCP_ACTION_ID ]      = absint( $post[ SettingsPage::SETTING_WEBMCP_ACTION_ID ] ?? 0 );
		$patch[ SettingsPage::SETTING_CONTENT_USAGE_ENABLED ] = self::post_checked( $post, SettingsPage::SETTING_CONTENT_USAGE_ENABLED );
		$patch[ SettingsPage::SETTING_AGENT_SEARCH_INCLUDE_PAGES ] = $search_on && self::post_checked( $post, SettingsPage::SETTING_AGENT_SEARCH_INCLUDE_PAGES );
		$patch[ SettingsPage::SETTING_AGENT_SEARCH_DEFAULT_LIMIT ] = max(
			1,
			min( 10, absint( $post[ SettingsPage::SETTING_AGENT_SEARCH_DEFAULT_LIMIT ] ?? (int) ( $existing_settings[ SettingsPage::SETTING_AGENT_SEARCH_DEFAULT_LIMIT ] ?? 5 ) ) )
		);

		return $patch;
	}

	/** @param array<string, mixed> $post */
	public static function save_llms_and_aitxt_from_post( array $post ): void {
		if ( array_key_exists( self::POST_LLMSTXT_ENABLED, $post ) || array_key_exists( 'llmstxt_enabled', $post ) ) {
			$llms            = LLMsTxtSettings::get_all();
			$llms['enabled'] = ! empty( $post[ self::POST_LLMSTXT_ENABLED ] ?? $post['llmstxt_enabled'] ?? null );
			LLMsTxtSettings::save( $llms );
		}

		if ( array_key_exists( self::POST_AITXT_ENABLED, $post ) || array_key_exists( 'aitxt_enabled', $post ) ) {
			$aitxt            = AiTxtSettings::get_all();
			$aitxt['enabled'] = ! empty( $post[ self::POST_AITXT_ENABLED ] ?? $post['aitxt_enabled'] ?? null );
			AiTxtSettings::save( $aitxt );
		}
	}

	public static function flush_discovery_caches( bool $run_search_probe = false ): void {
		AiLayerController::flush_cache();
		LLMsTxtController::flush_cache();
		KnowledgePage::flush_cache();
		ArdController::flush_cache();
		McpServerCardController::flush_cache();
		AgentSkillsController::flush_cache();
		AiTxtController::flush_cache();

		if ( $run_search_probe && class_exists( SearchEndpointProbe::class ) ) {
			SearchEndpointProbe::run_and_persist();
			LLMsTxtController::flush_cache();
			AiLayerController::flush_cache();
		}
	}

	/** @param array<string, mixed> $state */
	private static function render_mode_settings( array $state, array $ctx ): void {
		$mode = (string) $state['ai_discovery_mode'];
		?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Endpoint discovery mode', 'ai-layer' ); ?></th>
			<td>
				<fieldset>
					<label style="display:block; margin-bottom:12px;">
						<input type="radio"
							name="<?php echo esc_attr( SettingsPage::SETTING_AI_DISCOVERY_MODE ); ?>"
							value="<?php echo esc_attr( SettingsPage::AI_DISCOVERY_WELL_KNOWN ); ?>"
							<?php checked( $mode, SettingsPage::AI_DISCOVERY_WELL_KNOWN ); ?>>
						<strong><?php esc_html_e( '/.well-known/ai-layer', 'ai-layer' ); ?></strong>
						<?php DiscoveryGuidance::render_badge( 'discovery_well_known', $ctx ); ?>
						<span class="description" style="display:block; margin-left:22px; margin-top:3px;">
							<?php
							printf(
								esc_html__( 'Endpoints defined as machine-readable JSON at %s — the single source of truth. /llms.txt links to it. Best for agents and tools that query the discovery document directly.', 'ai-layer' ),
								'<code>' . esc_html( home_url( '/.well-known/ai-layer' ) ) . '</code>'
							);
							?>
						</span>
					</label>
					<label style="display:block;">
						<input type="radio"
							name="<?php echo esc_attr( SettingsPage::SETTING_AI_DISCOVERY_MODE ); ?>"
							value="<?php echo esc_attr( SettingsPage::AI_DISCOVERY_LLMSTXT ); ?>"
							<?php checked( $mode, SettingsPage::AI_DISCOVERY_LLMSTXT ); ?>>
						<strong><?php esc_html_e( '/llms.txt only', 'ai-layer' ); ?></strong>
						<?php DiscoveryGuidance::render_badge( 'discovery_llmstxt_only', $ctx ); ?>
						<span class="description" style="display:block; margin-left:22px; margin-top:3px;">
							<?php esc_html_e( 'Endpoints listed directly in /llms.txt. /.well-known/ai-layer returns 404. Use this if you prefer a single plain-text discovery file.', 'ai-layer' ); ?>
						</span>
						<span style="display:block; margin-left:22px;">
							<?php DiscoveryGuidance::render_caveat( 'discovery_llmstxt_only', $ctx ); ?>
						</span>
					</label>
				</fieldset>
				<p class="description" style="margin-top:12px;">
					<?php
					echo wp_kses_post(
						sprintf(
							__( 'Root discovery files: configure %1$s and %2$s on their dedicated admin screens.', 'ai-layer' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=wpail_llmstxt' ) ) . '">llms.txt</a>',
							'<a href="' . esc_url( admin_url( 'admin.php?page=wpail_aitxt' ) ) . '">AI.txt</a>'
						)
					);
					?>
				</p>
			</td>
		</tr>
		<?php
	}

	/** @param array<string, mixed> $state @param array<string, mixed> $ctx */
	private static function render_wizard_minimal( array $state, array $ctx ): void {
		self::render_wizard_routing_summary( $state );
		self::render_standard_files_wizard( $state, $ctx );
		?>
		<h3 style="margin-top: 28px;"><?php esc_html_e( 'Knowledge export', 'ai-layer' ); ?></h3>
		<p class="description" style="margin-bottom: 12px;"><?php esc_html_e( 'The main crawlable page agents use to read your business data.', 'ai-layer' ); ?></p>
		<?php
		self::render_field_knowledge_wizard( $state, $ctx );
		self::render_wizard_signals_summary( $state );
		self::render_wizard_agents_summary( $state );
	}

	/** @param array<string, mixed> $state */
	private static function render_wizard_routing_summary( array $state ): void {
		$mode = (string) $state['ai_discovery_mode'];
		$settings_url = admin_url( 'admin.php?page=wpail_settings' );
		?>
		<p class="description" style="margin-top: 8px;">
			<?php if ( SettingsPage::AI_DISCOVERY_LLMSTXT === $mode ) : ?>
				<?php esc_html_e( 'Endpoint discovery uses llms.txt only (advanced).', 'ai-layer' ); ?>
			<?php else : ?>
				<?php
				printf(
					esc_html__( 'Endpoint discovery uses the standard %s JSON document (recommended).', 'ai-layer' ),
					'<code>' . esc_html( home_url( '/.well-known/ai-layer' ) ) . '</code>'
				);
				?>
			<?php endif; ?>
			<?php
			echo ' ';
			echo wp_kses_post(
				sprintf(
					/* translators: %s: Settings URL */
					__( '<a href="%s">Change discovery mode and more</a> in Settings.', 'ai-layer' ),
					esc_url( $settings_url )
				)
			);
			?>
		</p>
		<?php
	}

	/** @param array<string, mixed> $state @param array<string, mixed> $ctx */
	private static function render_standard_files_wizard( array $state, array $ctx ): void {
		$llms_url = home_url( '/llms.txt' );
		?>
		<h3 style="margin-top: 24px;"><?php esc_html_e( 'llms.txt', 'ai-layer' ); ?></h3>
		<p class="description" style="margin-bottom: 16px;">
			<?php esc_html_e( 'Served dynamically at your site root — no file is written to disk.', 'ai-layer' ); ?>
		</p>
		<div class="wpail-wizard__file-cards">
			<div class="wpail-wizard__file-card wpail-wizard__file-card--featured">
				<div class="wpail-wizard__file-card-head">
					<label class="wpail-wizard__field-check">
						<input type="checkbox" name="<?php echo esc_attr( self::POST_LLMSTXT_ENABLED ); ?>" value="1" <?php checked( (bool) $state['llmstxt_enabled'] ); ?>>
						<span class="wpail-wizard__field-label">
							<?php esc_html_e( 'Enable llms.txt', 'ai-layer' ); ?>
							<?php DiscoveryGuidance::render_badge( 'llmstxt', $ctx ); ?>
						</span>
					</label>
				</div>
				<p class="description"><?php esc_html_e( 'Points AI crawlers to your knowledge export, REST endpoints, and key URLs.', 'ai-layer' ); ?></p>
				<?php DiscoveryGuidance::render_caveat( 'llmstxt', $ctx ); ?>
				<p class="wpail-wizard__file-url"><code><?php echo esc_html( $llms_url ); ?></code></p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpail_llmstxt' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Configure llms.txt', 'ai-layer' ); ?></a>
			</div>
		</div>
		<?php
	}

	/** @param array<string, mixed> $state */
	private static function render_wizard_signals_summary( array $state ): void {
		$settings_url = admin_url( 'admin.php?page=wpail_settings' );
		$on           = (bool) $state['head_links'] && (bool) $state['robots_injection'] && (bool) $state['http_headers'];
		?>
		<h3 style="margin-top: 28px;"><?php esc_html_e( 'Site-wide discovery signals', 'ai-layer' ); ?></h3>
		<p class="description">
			<?php if ( $on ) : ?>
				<?php esc_html_e( 'Recommended signals are on: discovery link tags, robots.txt directives, and HTTP headers on every front-end page.', 'ai-layer' ); ?>
			<?php else : ?>
				<?php esc_html_e( 'Some recommended discovery signals are off.', 'ai-layer' ); ?>
			<?php endif; ?>
			<?php
			echo ' ';
			echo wp_kses_post(
				sprintf(
					__( '<a href="%s">Customize in Settings</a>.', 'ai-layer' ),
					esc_url( $settings_url )
				)
			);
			?>
		</p>
		<?php
	}

	/** @param array<string, mixed> $state */
	private static function render_wizard_agents_summary( array $state ): void {
		$settings_url  = admin_url( 'admin.php?page=wpail_settings' );
		$mcp_active    = (bool) $state['mcp_adapter_active'];
		$search_url    = AgentSearchSettings::advertised_search_url();
		?>
		<h3 style="margin-top: 28px;"><?php esc_html_e( 'Agent endpoints', 'ai-layer' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Search, natural-language /ask, and the agent skills index use the recommended defaults for new sites.', 'ai-layer' ); ?>
			<?php if ( (bool) $state['agent_search'] ) : ?>
				<?php
				echo ' ';
				printf(
					'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
					esc_url( add_query_arg( 'q', AgentSearchSettings::CLASH_CHECK_QUERY, $search_url ) ),
					esc_html__( 'Try search', 'ai-layer' )
				);
				?>
			<?php endif; ?>
			<?php
			echo ' ';
			echo wp_kses_post(
				sprintf(
					__( '<a href="%s">Adjust agent surfaces in Settings</a>.', 'ai-layer' ),
					esc_url( $settings_url )
				)
			);
			?>
		</p>
		<?php if ( $mcp_active ) : ?>
			<p class="description">
				<?php esc_html_e( 'MCP Adapter is active — you can expose public read tools and ARD under Settings → AI Discovery.', 'ai-layer' ); ?>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * @param array<string, mixed> $state
	 * @param array<string, mixed> $ctx
	 */
	private static function render_section_published( string $layout, array $state, array $ctx ): void {
		?>
		<tr class="wpail-form-section">
			<td colspan="2">
				<h3 class="wpail-form-section__title"><?php esc_html_e( 'Published pages', 'ai-layer' ); ?></h3>
				<p class="description" style="margin:6px 0 0;"><?php esc_html_e( 'Crawlable URLs that expose your structured data on the site.', 'ai-layer' ); ?></p>
			</td>
		</tr>
		<?php
		self::render_row_knowledge_settings( $state, $ctx );
		self::render_row_checkbox_settings(
			__( '/ai-layer discovery page', 'ai-layer' ),
			'ai_layer_page',
			SettingsPage::SETTING_AI_LAYER_PAGE_ENABLED,
			$state['ai_layer_page'],
			$ctx,
			sprintf(
				__( 'Human and agent-readable endpoint listing at %1$s (HTML) and %2$s (Markdown).', 'ai-layer' ),
				'<code>' . esc_html( home_url( '/ai-layer' ) ) . '</code>',
				'<code>' . esc_html( home_url( '/ai-layer.md' ) ) . '</code>'
			)
		);
		self::render_row_checkbox_settings(
			__( 'AI Layer sitemap', 'ai-layer' ),
			'sitemap',
			SettingsPage::SETTING_SITEMAP_ENABLED,
			$state['sitemap_enabled'],
			$ctx,
			sprintf(
				__( 'Dedicated sitemap at %s listing the manifest, knowledge page, OpenAPI spec, and key endpoints.', 'ai-layer' ),
				'<code>' . esc_html( home_url( '/ai-layer-sitemap.xml' ) ) . '</code>'
			),
			true
		);
	}

	/** @param array<string, mixed> $state @param array<string, mixed> $ctx */
	private static function render_section_signals( string $layout, array $state, array $ctx ): void {
		?>
		<tr class="wpail-form-section">
			<td colspan="2">
				<h3 class="wpail-form-section__title"><?php esc_html_e( 'Site-wide discovery signals', 'ai-layer' ); ?></h3>
				<p class="description" style="margin:6px 0 0;"><?php esc_html_e( 'Help crawlers find AI Layer from any front-end page without knowing URLs in advance.', 'ai-layer' ); ?></p>
			</td>
		</tr>
		<?php
		?>
		<tr>
			<th scope="row">
				<?php esc_html_e( 'Discovery link tags', 'ai-layer' ); ?>
				<?php DiscoveryGuidance::render_badge( 'head_links', $ctx ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_HEAD_LINKS_ENABLED ); ?>" value="1" <?php checked( (bool) $state['head_links'] ); ?>>
					<?php esc_html_e( 'Output AI discovery', 'ai-layer' ); ?>
					<code>&lt;link&gt;</code>
					<?php esc_html_e( 'tags in every page', 'ai-layer' ); ?>
					<code>&lt;head&gt;</code>
				</label>
				<p class="description"><?php esc_html_e( 'Signals to AI crawlers and agents where to find machine-readable business data. Outputs link tags for /.well-known/ai-layer (when active), /ai-layer/knowledge (when enabled), and /llms.txt (when enabled). Enabled by default.', 'ai-layer' ); ?></p>
				<?php DiscoveryGuidance::render_caveat( 'head_links', $ctx ); ?>
			</td>
		</tr>
		<?php
		self::render_row_checkbox_settings( __( 'robots.txt injection', 'ai-layer' ), 'robots_injection', SettingsPage::SETTING_ROBOTS_INJECTION_ENABLED, $state['robots_injection'], $ctx, __( 'Appends AI-Layer:, AI-Layer-Manifest:, AI-Layer-OpenAPI:, and AI-Layer-Knowledge: directives to the dynamically generated robots.txt. Does not modify any physical file.', 'ai-layer' ), true );
		self::render_row_checkbox_settings( __( 'HTTP discovery headers', 'ai-layer' ), 'http_headers', SettingsPage::SETTING_HTTP_HEADERS_ENABLED, $state['http_headers'], $ctx, sprintf( __( 'Injects %s headers pointing to the manifest and OpenAPI spec. Allows agents to discover AI Layer without parsing HTML.', 'ai-layer' ), '<code>Link: rel="service"</code>, <code>Link: rel="service-desc"</code>, <code>X-AI-Layer</code>' ), true );
	}

	/** @param array<string, mixed> $state @param array<string, mixed> $ctx */
	private static function render_section_agents( string $layout, array $state, array $ctx ): void {
		$mcp_off = ! (bool) $state['mcp_adapter_active'];

		?>
		<tr class="wpail-form-section">
			<td colspan="2">
				<h3 class="wpail-form-section__title"><?php esc_html_e( 'Agent surfaces', 'ai-layer' ); ?></h3>
				<p class="description" style="margin:6px 0 0;"><?php esc_html_e( 'Endpoints agents use to ask questions, search, load skills, or call tools.', 'ai-layer' ); ?></p>
			</td>
		</tr>
		<?php
		self::render_row_checkbox_settings(
			__( 'NLWeb /ask', 'ai-layer' ),
			'nlweb_ask',
			SettingsPage::SETTING_NLWEB_ASK_ENABLED,
			$state['nlweb_ask'],
			$ctx,
			sprintf( __( 'Enable %s and rel="nlweb" discovery', 'ai-layer' ), '<code>' . esc_html( home_url( '/ask' ) ) . '</code>' )
		);
		self::render_agent_search_settings( $state, $ctx );
		?>
		<tr>
			<th scope="row">
				<?php esc_html_e( 'Agent skills index', 'ai-layer' ); ?>
				<?php DiscoveryGuidance::render_badge( 'agent_skills', $ctx ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_AGENT_SKILLS_ENABLED ); ?>" value="1" <?php checked( (bool) $state['agent_skills'] ); ?>>
					<?php esc_html_e( 'Publish /.well-known/agent-skills/index.json', 'ai-layer' ); ?>
				</label>
			</td>
		</tr>
		<?php
		self::render_row_checkbox_settings( __( 'MCP public tools', 'ai-layer' ), 'mcp_public', SettingsPage::SETTING_MCP_PUBLIC_TOOLS_ENABLED, (bool) $state['mcp_public'], $ctx, __( 'Expose read-only MCP tools (ask-site, list/get, query) on the public MCP server', 'ai-layer' ), true, $mcp_off );
		self::render_row_checkbox_settings( __( 'MCP ARD catalog', 'ai-layer' ), 'mcp_ard', SettingsPage::SETTING_MCP_ARD_ENABLED, (bool) $state['mcp_ard'], $ctx, __( 'Publish /.well-known/ard.json and MCP server card', 'ai-layer' ), true, $mcp_off );
	}

	/** @param array<string, mixed> $state @param array<string, mixed> $ctx */
	private static function render_section_experimental( array $state, array $ctx ): void {
		?>
		<tr class="wpail-form-section">
			<td colspan="2">
				<h3 class="wpail-form-section__title"><?php esc_html_e( 'Experimental', 'ai-layer' ); ?></h3>
			</td>
		</tr>
		<tr>
			<th scope="row">
				<?php esc_html_e( 'WebMCP form hints', 'ai-layer' ); ?>
				<?php DiscoveryGuidance::render_badge( 'webmcp', $ctx ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_WEBMCP_ENABLED ); ?>" value="1" <?php checked( (bool) $state['webmcp_enabled'] ); ?>>
					<?php esc_html_e( 'Add declarative WebMCP attributes to the primary Action form', 'ai-layer' ); ?>
				</label>
				<?php DiscoveryGuidance::render_caveat( 'webmcp', $ctx ); ?>
				<p>
					<label for="wpail_webmcp_action_id"><?php esc_html_e( 'Primary Action post ID', 'ai-layer' ); ?></label>
					<input type="number" class="small-text" id="wpail_webmcp_action_id" name="<?php echo esc_attr( SettingsPage::SETTING_WEBMCP_ACTION_ID ); ?>" value="<?php echo esc_attr( (string) (int) $state['webmcp_action_id'] ); ?>" min="0" step="1">
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row">
				<?php esc_html_e( 'Content-Usage header', 'ai-layer' ); ?>
				<?php DiscoveryGuidance::render_badge( 'content_usage', $ctx ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_CONTENT_USAGE_ENABLED ); ?>" value="1" <?php checked( (bool) $state['content_usage'] ); ?>>
					<?php esc_html_e( 'Send experimental Content-Usage header (search=yes, ai-training=no)', 'ai-layer' ); ?>
				</label>
				<?php DiscoveryGuidance::render_caveat( 'content_usage', $ctx ); ?>
			</td>
		</tr>
		<?php
	}

	/** @param array<string, mixed> $state @param array<string, mixed> $ctx */
	private static function render_field_knowledge_wizard( array $state, array $ctx ): void {
		$knowledge = (bool) $state['knowledge_page'];
		?>
		<div class="wpail-wizard__field">
			<label class="wpail-wizard__field-check">
				<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_KNOWLEDGE_PAGE_ENABLED ); ?>" value="1" <?php checked( $knowledge ); ?>>
				<span class="wpail-wizard__field-label">
					<?php esc_html_e( 'Enable /ai-layer/knowledge export', 'ai-layer' ); ?>
					<?php DiscoveryGuidance::render_badge( 'knowledge_page', $ctx ); ?>
				</span>
			</label>
			<div class="wpail-wizard__field-body">
				<p class="description">
					<?php
					printf(
						esc_html__( 'Publishes your complete business knowledge as one crawlable page at %1$s (HTML) and %2$s (Markdown).', 'ai-layer' ),
						'<code>' . esc_html( home_url( '/ai-layer/knowledge' ) ) . '</code>',
						'<code>' . esc_html( home_url( '/ai-layer/knowledge.md' ) ) . '</code>'
					);
					?>
				</p>
				<?php DiscoveryGuidance::render_caveat( 'knowledge_page', $ctx ); ?>
				<label class="wpail-wizard__field-check" style="margin-top:10px;">
					<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_KNOWLEDGE_PAGE_NOINDEX ); ?>" value="1"
						<?php checked( (bool) $state['knowledge_noindex'] ); ?> <?php disabled( ! $knowledge ); ?>>
					<span class="wpail-wizard__field-label">
						<?php esc_html_e( 'Discourage search indexing (noindex)', 'ai-layer' ); ?>
						<?php DiscoveryGuidance::render_badge( 'knowledge_noindex', $ctx ); ?>
					</span>
				</label>
				<p class="description"><?php esc_html_e( 'Prevents duplicate content in search results while keeping the page available for AI crawlers and llms.txt. On by default.', 'ai-layer' ); ?></p>
				<?php DiscoveryGuidance::render_caveat( 'knowledge_noindex', $ctx ); ?>
			</div>
		</div>
		<?php
	}

	/** @param array<string, mixed> $state @param array<string, mixed> $ctx */
	private static function render_agent_search_settings( array $state, array $ctx ): void {
		$search_on = (bool) $state['agent_search'];
		?>
		<tr>
			<th scope="row">
				<?php esc_html_e( 'Agent search (/.well-known/search)', 'ai-layer' ); ?>
				<?php DiscoveryGuidance::render_badge( 'agent_search', $ctx ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_AGENT_SEARCH_ENABLED ); ?>" value="1" <?php checked( $search_on ); ?>>
					<?php
					printf(
						esc_html__( 'Enable Cloudflare-compatible search at %s (and REST /search)', 'ai-layer' ),
						'<code>' . esc_html( home_url( '/.well-known/search' ) ) . '</code>'
					);
					?>
				</label>
				<?php DiscoveryGuidance::render_caveat( 'agent_search', $ctx ); ?>
				<p>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_AGENT_SEARCH_META_ENABLED ); ?>" value="1" <?php checked( (bool) $state['agent_search_meta'] ); ?> <?php disabled( ! $search_on ); ?>>
						<?php esc_html_e( 'Add agent:* meta tags in <head>', 'ai-layer' ); ?>
						<?php DiscoveryGuidance::render_badge( 'agent_search_meta', $ctx ); ?>
					</label>
				</p>
				<?php DiscoveryGuidance::render_caveat( 'agent_search_meta', $ctx ); ?>
				<p>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_AGENT_SEARCH_INCLUDE_PAGES ); ?>" value="1" <?php checked( (bool) $state['agent_search_pages'] ); ?> <?php disabled( ! $search_on ); ?>>
						<?php esc_html_e( 'After AI Layer results, append matching published posts and pages (lower scores).', 'ai-layer' ); ?>
						<?php DiscoveryGuidance::render_badge( 'agent_search_pages', $ctx ); ?>
					</label>
				</p>
				<?php DiscoveryGuidance::render_caveat( 'agent_search_pages', $ctx ); ?>
				<p>
					<label for="wpail_agent_search_limit"><?php esc_html_e( 'Default number of results', 'ai-layer' ); ?></label>
					<input type="number" class="small-text" id="wpail_agent_search_limit" name="<?php echo esc_attr( SettingsPage::SETTING_AGENT_SEARCH_DEFAULT_LIMIT ); ?>" value="<?php echo esc_attr( (string) max( 1, min( 10, (int) $state['agent_search_limit'] ) ) ); ?>" min="1" max="10" step="1" <?php disabled( ! $search_on ); ?>>
				</p>
			</td>
		</tr>
		<?php
	}

	/** @param array<string, mixed> $ctx */
	private static function render_row_knowledge_settings( array $state, array $ctx ): void {
		$knowledge = (bool) $state['knowledge_page'];
		?>
		<tr>
			<th scope="row">
				<?php esc_html_e( 'Knowledge page', 'ai-layer' ); ?>
				<?php DiscoveryGuidance::render_badge( 'knowledge_page', $ctx ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_KNOWLEDGE_PAGE_ENABLED ); ?>" value="1" <?php checked( $knowledge ); ?>>
					<?php esc_html_e( 'Enable the /ai-layer/knowledge full business export', 'ai-layer' ); ?>
				</label>
				<p class="description">
					<?php
					printf(
						esc_html__( 'Single crawlable page with your complete profile, services, FAQs, locations, proof, actions, and relationships in HTML (%1$s) and Markdown (%2$s).', 'ai-layer' ),
						'<code>' . esc_html( home_url( '/ai-layer/knowledge' ) ) . '</code>',
						'<code>' . esc_html( home_url( '/ai-layer/knowledge.md' ) ) . '</code>'
					);
					?>
				</p>
				<?php DiscoveryGuidance::render_caveat( 'knowledge_page', $ctx ); ?>
				<label style="display:block;margin-top:12px;">
					<input type="checkbox" name="<?php echo esc_attr( SettingsPage::SETTING_KNOWLEDGE_PAGE_NOINDEX ); ?>" value="1"
						<?php checked( (bool) $state['knowledge_noindex'] ); ?> <?php disabled( ! $knowledge ); ?>>
					<?php esc_html_e( 'Discourage search engine indexing (noindex)', 'ai-layer' ); ?>
					<?php DiscoveryGuidance::render_badge( 'knowledge_noindex', $ctx ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Prevents duplicate content in search results by adding noindex/nofollow and removing the page from the AI Layer sitemap. The export stays available for AI crawlers, llms.txt, and direct links.', 'ai-layer' ); ?></p>
				<?php DiscoveryGuidance::render_caveat( 'knowledge_noindex', $ctx ); ?>
			</td>
		</tr>
		<?php
	}

	/** @param array<string, mixed> $ctx */
	private static function render_row_checkbox_settings( string $row_label, string $guidance_key, string $name, bool $checked, array $ctx, string $description = '', bool $caveat = false, bool $disabled = false ): void {
		?>
		<tr>
			<th scope="row">
				<?php echo esc_html( $row_label ); ?>
				<?php DiscoveryGuidance::render_badge( $guidance_key, $ctx ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?> <?php disabled( $disabled ); ?>>
					<?php echo wp_kses_post( $description ); ?>
				</label>
				<?php if ( $caveat ) {
					DiscoveryGuidance::render_caveat( $guidance_key, $ctx );
				} ?>
			</td>
		</tr>
		<?php
	}

	/** @param array<string, mixed> $post */
	private static function post_checked( array $post, string $primary_key, ?string $legacy_key = null ): bool {
		if ( array_key_exists( $primary_key, $post ) ) {
			return ! empty( $post[ $primary_key ] );
		}
		if ( null !== $legacy_key && array_key_exists( $legacy_key, $post ) ) {
			return ! empty( $post[ $legacy_key ] );
		}
		return false;
	}

	/** @param array<string, mixed> $post */
	private static function post_string( array $post, string $primary_key, ?string $legacy_key = null ): string {
		if ( isset( $post[ $primary_key ] ) ) {
			return sanitize_key( (string) wp_unslash( $post[ $primary_key ] ) );
		}
		if ( null !== $legacy_key && isset( $post[ $legacy_key ] ) ) {
			return sanitize_key( (string) wp_unslash( $post[ $legacy_key ] ) );
		}
		return '';
	}
}