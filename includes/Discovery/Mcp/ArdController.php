<?php
/**
 * Serves /.well-known/ard.json and /.well-known/ai-catalog.json.
 *
 * @package WPAIL\Discovery\Mcp
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Mcp;

use WPAIL\Abilities\AbilityMcpMeta;
use WPAIL\Admin\SettingsPage;
use WPAIL\Support\EndpointCache;
use WPAIL\Support\McpAdapter;

class ArdController {

	private const TRANSIENT = 'wpail_ard_content';

	public function register(): void {
		add_action( 'init', [ $this, 'add_rewrite_rules' ] );
		add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ] );
	}

	public function add_rewrite_rules(): void {
		add_rewrite_rule( '^\.well-known/ard\.json$', 'index.php?wpail_ard_json=1', 'top' );
		add_rewrite_rule( '^\.well-known/ai-catalog\.json$', 'index.php?wpail_ai_catalog=1', 'top' );
	}

	/** @param array<string> $vars */
	public function add_query_vars( array $vars ): array {
		$vars[] = 'wpail_ard_json';
		$vars[] = 'wpail_ai_catalog';
		return $vars;
	}

	public function maybe_serve(): void {
		if ( ! get_query_var( 'wpail_ard_json' ) && ! get_query_var( 'wpail_ai_catalog' ) ) {
			return;
		}

		if ( ! $this->is_enabled() ) {
			status_header( 404 );
			exit;
		}

		$data = $this->get_cached();
		$type = get_query_var( 'wpail_ai_catalog' ) ? 'application/ai-catalog+json' : 'application/json';

		header( 'Content-Type: ' . $type . '; charset=utf-8' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Cache-Control: ' . EndpointCache::header_value() );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	private function is_enabled(): bool {
		if ( ! SettingsPage::is_mcp_ard_enabled() ) {
			return false;
		}

		return McpAdapter::is_available() && AbilityMcpMeta::public_exposure_enabled();
	}

	/** @return array<string, mixed> */
	private function get_cached(): array {
		$cached = get_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$data = ( new ArdGenerator() )->generate();
		set_transient( self::TRANSIENT, $data, EndpointCache::max_age() );
		return $data;
	}

	public static function flush_cache(): void {
		delete_transient( self::TRANSIENT );
	}
}