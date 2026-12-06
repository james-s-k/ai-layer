<?php
/**
 * Public MCP tool names advertised in the server card.
 *
 * @package WPAIL\Discovery\Mcp
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Mcp;

use WPAIL\Abilities\AbilityMcpMeta;
use WPAIL\Licensing\Features;
use WPAIL\Support\McpAdapter;

class PublicMcpTools {

	/** @return array<int, string> Sanitized MCP tool slugs. */
	public static function names(): array {
		if ( ! AbilityMcpMeta::public_exposure_enabled() || ! McpAdapter::is_available() ) {
			return [];
		}

		$tools = [
			'ai-layer-get-profile',
			'ai-layer-list-services',
			'ai-layer-get-service',
			'ai-layer-list-locations',
			'ai-layer-get-location',
			'ai-layer-list-faqs',
			'ai-layer-get-faq',
			'ai-layer-list-proof',
			'ai-layer-get-proof',
			'ai-layer-list-actions',
			'ai-layer-get-action',
		];

		if ( Features::answers_enabled() ) {
			$tools[] = 'ai-layer-query-answers';
			$tools[] = 'ai-layer-ask-site';
		}

		return $tools;
	}
}