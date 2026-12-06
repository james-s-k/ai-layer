<?php
/**
 * @package WPAIL\Discovery\Mcp
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Mcp;

use WPAIL\Repositories\BusinessRepository;
use WPAIL\Support\McpAdapter;

class McpServerCardGenerator {

	/** @return array<string, mixed> */
	public function generate(): array {
		$profile     = ( new BusinessRepository() )->get();
		$site_name   = ! empty( $profile->name ) ? $profile->name : get_bloginfo( 'name' );
		$host        = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'localhost';
		$host_key    = str_replace( '.', '-', (string) $host );
		$description = ! empty( $profile->short_summary )
			? $profile->short_summary
			: get_bloginfo( 'description' );
		$description = mb_substr( trim( (string) $description ), 0, 100 );

		return [
			'$schema'     => 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json',
			'name'        => 'com.' . sanitize_key( $host_key ) . '/ai-layer',
			'version'     => WPAIL_VERSION,
			'title'       => $site_name . ' — AI Layer',
			'description' => $description ?: 'Structured business knowledge for this WordPress site.',
			'websiteUrl'  => home_url( '/' ),
			'remotes'     => [
				[
					'type'                      => 'streamable-http',
					'url'                       => McpAdapter::default_server_url(),
					'supportedProtocolVersions' => [ '2025-11-25' ],
				],
			],
			'tools'       => PublicMcpTools::names(),
		];
	}
}