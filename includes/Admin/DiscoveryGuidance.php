<?php
/**
 * Recommended / caution copy for AI Discovery settings.
 *
 * @package WPAIL\Admin
 */

declare(strict_types=1);

namespace WPAIL\Admin;

use WPAIL\Support\McpAdapter;

class DiscoveryGuidance {

	/**
	 * @param array{mcp_adapter_active?: bool, knowledge_page_enabled?: bool} $context
	 */
	public static function render_badge( string $key, array $context = [] ): void {
		$meta = self::meta( $key, $context );
		if ( '' === ( $meta['badge'] ?? '' ) ) {
			return;
		}

		$modifier = (string) ( $meta['badge_modifier'] ?? 'green' );
		printf(
			'<span class="wpail-badge wpail-badge--%s">%s</span>',
			esc_attr( $modifier ),
			esc_html( (string) $meta['badge'] )
		);
	}

	/**
	 * @param array{mcp_adapter_active?: bool, knowledge_page_enabled?: bool} $context
	 */
	public static function render_caveat( string $key, array $context = [] ): void {
		$meta = self::meta( $key, $context );
		$caveat = (string) ( $meta['caveat'] ?? '' );
		if ( '' === $caveat ) {
			return;
		}

		$modifier = (string) ( $meta['caveat_modifier'] ?? 'note' );
		printf(
			'<p class="description wpail-discovery-caveat wpail-discovery-caveat--%s">%s</p>',
			esc_attr( $modifier ),
			wp_kses_post( $caveat )
		);
	}

	/**
	 * @param array{mcp_adapter_active?: bool, knowledge_page_enabled?: bool} $context
	 * @return array{badge?: string, badge_modifier?: string, caveat?: string, caveat_modifier?: string}
	 */
	private static function meta( string $key, array $context ): array {
		$mcp_active = array_key_exists( 'mcp_adapter_active', $context )
			? (bool) $context['mcp_adapter_active']
			: McpAdapter::is_available();

		return match ( $key ) {
			'discovery_well_known' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
			],
			'discovery_llmstxt_only' => [
				'badge'            => __( 'Caution', 'ai-layer' ),
				'badge_modifier'   => 'red',
				'caveat'           => __( 'Use only if you want a single plain-text discovery file. <code>/.well-known/ai-layer</code> will not respond and some agent tools expect that URL.', 'ai-layer' ),
				'caveat_modifier'  => 'caution',
			],
			'llmstxt' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => __( 'Safe default for almost all sites. Resolve any llms.txt warnings above before relying on this URL.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			'aitxt' => [
				'badge'            => __( 'Beta', 'ai-layer' ),
				'badge_modifier'   => 'orange',
				'caveat'           => __( 'Optional — only needed if you want to declare crawling, training, and attribution policy. Skipping it does not affect REST, /ask, or search.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			'knowledge_page' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => __( 'Primary crawl target for AI ingest. Keep noindex enabled below unless you intentionally want search engines to index this duplicate export.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			'knowledge_noindex' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => empty( $context['knowledge_page_enabled'] )
					? ''
					: __( 'Unchecking may create duplicate indexed content if the same information already exists on marketing pages. AI crawlers can still use the URL via llms.txt and direct links.', 'ai-layer' ),
				'caveat_modifier'  => 'caution',
			],
			'ai_layer_page' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
			],
			'sitemap' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => __( 'Added to Yoast’s sitemap index when Yoast is active — usually harmless. Disable if another plugin already lists the same AI Layer URLs.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			'head_links' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => __( 'Low overhead. Turn off only if another plugin already emits conflicting <code>rel=</code> discovery links.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			'robots_injection' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => __( 'Appends directives to the virtual robots.txt only — does not edit files on disk.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			'http_headers' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => __( 'Disable if your CDN or cache strips <code>Link</code> headers on HTML responses.', 'ai-layer' ),
				'caveat_modifier'  => 'caution',
			],
			'nlweb_ask' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
			],
			'agent_search' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => __( 'If Cloudflare or another host owns <code>/.well-known/search</code>, AI Layer advertises the REST mirror automatically — no manual change needed.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			'agent_search_meta' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
				'caveat'           => __( 'Meta tags are suppressed when a clash is detected so agents are not misled.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			'agent_search_pages' => [
				'badge'            => __( 'Optional', 'ai-layer' ),
				'badge_modifier'   => 'orange',
				'caveat'           => __( 'Off by default. Mixing WordPress posts/pages can dilute structured AI Layer results — enable only when you want general site search mixed in.', 'ai-layer' ),
				'caveat_modifier'  => 'caution',
			],
			'agent_skills' => [
				'badge'          => __( 'Recommended', 'ai-layer' ),
				'badge_modifier' => 'green',
			],
			'mcp_public' => $mcp_active
				? [
					'badge'          => __( 'Recommended', 'ai-layer' ),
					'badge_modifier' => 'green',
					'caveat'           => __( 'Read-only tools only — write/delete abilities are never public.', 'ai-layer' ),
					'caveat_modifier'  => 'note',
				]
				: [
					'badge'            => __( 'Requires MCP Adapter', 'ai-layer' ),
					'badge_modifier'   => 'orange',
					'caveat'           => __( 'No effect until WordPress MCP Adapter is installed and active.', 'ai-layer' ),
					'caveat_modifier'  => 'note',
				],
			'mcp_ard' => $mcp_active
				? [
					'badge'          => __( 'Recommended', 'ai-layer' ),
					'badge_modifier' => 'green',
					'caveat'           => __( 'Best enabled together with public MCP tools so hosts can discover your catalog.', 'ai-layer' ),
					'caveat_modifier'  => 'note',
				]
				: [
					'badge'            => __( 'Requires MCP Adapter', 'ai-layer' ),
					'badge_modifier'   => 'orange',
					'caveat'           => __( 'No effect until WordPress MCP Adapter is installed and active.', 'ai-layer' ),
					'caveat_modifier'  => 'note',
				],
			'webmcp' => [
				'badge'            => __( 'Experimental', 'ai-layer' ),
				'badge_modifier'   => 'orange',
				'caveat'           => __( 'Only useful if you target WebMCP-capable clients. Leave off unless you have a specific Action form to annotate.', 'ai-layer' ),
				'caveat_modifier'  => 'caution',
			],
			'content_usage' => [
				'badge'            => __( 'Experimental', 'ai-layer' ),
				'badge_modifier'   => 'orange',
				'caveat'           => __( 'Draft-style header for future content-usage norms. Safe to leave off — enabling does not change site behaviour for visitors.', 'ai-layer' ),
				'caveat_modifier'  => 'note',
			],
			default => [],
		};
	}
}