<?php
/**
 * WordPress MCP Adapter endpoint helpers.
 *
 * @package WPAIL\Support
 */

declare(strict_types=1);

namespace WPAIL\Support;

class McpAdapter {

	public const DEFAULT_SERVER_PATH = '/wp-json/mcp/mcp-adapter-default-server';

	/**
	 * True when core Abilities API and an MCP HTTP route (typically MCP Adapter) are present.
	 */
	public static function is_available(): bool {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return false;
		}

		if ( ! function_exists( 'rest_get_server' ) ) {
			return false;
		}

		$server = rest_get_server();
		if ( ! $server ) {
			return false;
		}

		foreach ( array_keys( $server->get_routes() ) as $route ) {
			if ( str_contains( $route, '/mcp/' ) ) {
				return true;
			}
		}

		return false;
	}

	public static function default_server_url(): string {
		return rest_url( 'mcp/mcp-adapter-default-server' );
	}

	public static function server_card_url(): string {
		return rest_url( WPAIL_REST_NS . '/mcp-server-card' );
	}
}