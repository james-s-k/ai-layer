<?php
/**
 * REST: MCP Server Card (SEP-2127 style, hosted by AI Layer).
 *
 * @package WPAIL\Rest
 */

declare(strict_types=1);

namespace WPAIL\Rest;

use WPAIL\Abilities\AbilityMcpMeta;
use WPAIL\Admin\SettingsPage;
use WPAIL\Discovery\Mcp\McpServerCardGenerator;
use WPAIL\Support\EndpointCache;
use WPAIL\Support\McpAdapter;

class McpServerCardController extends BaseController {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/mcp-server-card',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'get_card' ],
				'permission_callback' => '__return_true',
			]
		);
	}

	public function get_card( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		if ( ! $this->is_enabled() ) {
			return new \WP_Error( 'not_found', __( 'MCP server card is not available.', 'ai-layer' ), [ 'status' => 404 ] );
		}

		$cached = get_transient( 'wpail_mcp_server_card' );
		if ( ! is_array( $cached ) ) {
			$cached = ( new McpServerCardGenerator() )->generate();
			set_transient( 'wpail_mcp_server_card', $cached, EndpointCache::max_age() );
		}

		$response = new \WP_REST_Response( $cached, 200 );
		$response->header( 'Content-Type', 'application/mcp-server-card+json; charset=utf-8' );
		$response->header( 'Access-Control-Allow-Origin', '*' );
		$response->header( 'Cache-Control', EndpointCache::header_value() );
		return $response;
	}

	private function is_enabled(): bool {
		if ( ! SettingsPage::is_mcp_ard_enabled() ) {
			return false;
		}

		return McpAdapter::is_available() && AbilityMcpMeta::public_exposure_enabled();
	}

	public static function flush_cache(): void {
		delete_transient( 'wpail_mcp_server_card' );
	}
}