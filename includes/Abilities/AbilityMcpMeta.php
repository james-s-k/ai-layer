<?php
/**
 * Builds meta.mcp for WordPress Abilities exposed via MCP Adapter.
 *
 * @package WPAIL\Abilities
 */

declare(strict_types=1);

namespace WPAIL\Abilities;

use WPAIL\Admin\SettingsPage;
use WPAIL\Support\McpAdapter;

class AbilityMcpMeta {

	/**
	 * Read-only tool eligible for anonymous MCP exposure when enabled in settings.
	 *
	 * @return array{mcp: array{public: bool, type: string}}
	 */
	public static function public_read_tool(): array {
		return [
			'mcp' => [
				'public' => self::public_exposure_enabled(),
				'type'   => 'tool',
			],
		];
	}

	/**
	 * Write/delete tools — never exposed on the public MCP server.
	 *
	 * @return array{mcp: array{public: bool, type: string}}
	 */
	public static function authenticated_tool(): array {
		return [
			'mcp' => [
				'public' => false,
				'type'   => 'tool',
			],
		];
	}

	public static function public_exposure_enabled(): bool {
		if ( ! McpAdapter::is_available() ) {
			return false;
		}

		return SettingsPage::is_mcp_public_tools_enabled();
	}
}