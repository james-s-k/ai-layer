<?php
/**
 * Settings helpers for /.well-known/search.
 *
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

use WPAIL\Admin\SettingsPage;
use WPAIL\Licensing\Features;

class AgentSearchSettings {

	public const CLASH_CHECK_QUERY = 'ai-layer-check';

	public const MAX_LIMIT = 10;

	public const DEFAULT_LIMIT = 5;

	public static function is_endpoint_enabled(): bool {
		if ( ! Features::answers_enabled() ) {
			return false;
		}

		if ( ! (bool) get_option( 'blog_public', 1 ) ) {
			return false;
		}

		return (bool) SettingsPage::get( SettingsPage::SETTING_AGENT_SEARCH_ENABLED, true );
	}

	public static function is_meta_enabled(): bool {
		return self::is_endpoint_enabled()
			&& (bool) SettingsPage::get( SettingsPage::SETTING_AGENT_SEARCH_META_ENABLED, true );
	}

	public static function includes_wp_pages(): bool {
		return (bool) SettingsPage::get( SettingsPage::SETTING_AGENT_SEARCH_INCLUDE_PAGES, false );
	}

	public static function default_limit(): int {
		$limit = (int) SettingsPage::get( SettingsPage::SETTING_AGENT_SEARCH_DEFAULT_LIMIT, self::DEFAULT_LIMIT );
		return max( 1, min( self::MAX_LIMIT, $limit ) );
	}

	public static function well_known_url(): string {
		return home_url( '/.well-known/search' );
	}

	public static function rest_url(): string {
		return rest_url( WPAIL_REST_NS . '/search' );
	}

	/** URL advertised in manifest, llms.txt, and OpenAPI when discovery is enabled. */
	public static function advertised_search_url(): string {
		if ( SearchEndpointStatus::mirror_only_discovery() ) {
			return self::rest_url();
		}

		return self::well_known_url();
	}

	public static function is_clash_check_query( string $q ): bool {
		return self::CLASH_CHECK_QUERY === trim( $q );
	}
}