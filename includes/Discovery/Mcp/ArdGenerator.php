<?php
/**
 * @package WPAIL\Discovery\Mcp
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Mcp;

use WPAIL\Repositories\BusinessRepository;
use WPAIL\Support\McpAdapter;

class ArdGenerator {

	/** @return array<string, mixed> */
	public function generate(): array {
		$profile   = ( new BusinessRepository() )->get();
		$site_name = ! empty( $profile->name ) ? $profile->name : get_bloginfo( 'name' );
		$host      = wp_parse_url( home_url(), PHP_URL_HOST ) ?: 'localhost';

		return [
			'specVersion' => '1.0',
			'entries'     => [
				[
					'identifier'  => 'urn:air:' . $host . ':mcp:ai-layer',
					'displayName' => $site_name . ' — AI Layer',
					'type'        => 'application/mcp-server-card+json',
					'url'         => McpAdapter::server_card_url(),
				],
			],
		];
	}
}