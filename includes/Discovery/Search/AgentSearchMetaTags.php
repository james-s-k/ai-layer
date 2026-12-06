<?php
/**
 * Cloudflare-style agent:* discovery tags.
 *
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class AgentSearchMetaTags {

	public static function should_render(): bool {
		if ( ! AgentSearchSettings::is_meta_enabled() ) {
			return false;
		}

		if ( SearchEndpointStatus::has_external_clash() ) {
			return false;
		}

		return true;
	}

	public static function endpoint_url_for_meta(): string {
		if ( SearchEndpointStatus::mirror_only_discovery() ) {
			return AgentSearchSettings::rest_url() . '?q={query}';
		}

		return AgentSearchSettings::well_known_url() . '?q={query}';
	}

	public static function documentation_url(): string {
		return home_url( '/ai-layer.md' );
	}

	/** HTML fragment for <head> (no outer wrapper). */
	public static function html_fragment(): string {
		if ( ! self::should_render() ) {
			return '';
		}

		$instructions = __( 'Ask questions about this business. Answers come from facts approved by the owner.', 'ai-layer' );
		$endpoint     = self::endpoint_url_for_meta();
		$docs         = self::documentation_url();

		$lines   = [];
		$lines[] = sprintf(
			'<meta name="agent:instructions" content="%s">',
			esc_attr( $instructions )
		);
		$lines[] = sprintf(
			'<meta name="agent:endpoint" content="%s">',
			esc_attr( $endpoint )
		);
		$lines[] = '<meta name="agent:method" content="GET">';
		$lines[] = sprintf(
			'<meta name="agent:documentation" content="%s">',
			esc_url( $docs )
		);

		return implode( "\n", $lines ) . "\n";
	}

	/** YAML front matter prefix for Markdown exports. */
	public static function yaml_front_matter(): string {
		if ( ! self::should_render() ) {
			return '';
		}

		$instructions = __( 'Ask questions about this business. Answers come from facts approved by the owner.', 'ai-layer' );
		$endpoint     = self::endpoint_url_for_meta();
		$docs         = self::documentation_url();

		$lines   = [];
		$lines[] = '---';
		$lines[] = 'agent:instructions: "' . self::yaml_escape( $instructions ) . '"';
		$lines[] = 'agent:endpoint: "' . self::yaml_escape( $endpoint ) . '"';
		$lines[] = 'agent:method: "GET"';
		$lines[] = 'agent:documentation: "' . self::yaml_escape( $docs ) . '"';
		$lines[] = '---';
		$lines[] = '';

		return implode( "\n", $lines );
	}

	private static function yaml_escape( string $value ): string {
		return str_replace( '"', '\\"', $value );
	}
}