<?php
/**
 * Persisted probe result for /.well-known/search ownership.
 *
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class SearchEndpointStatus {

	public const OPTION = 'wpail_search_endpoint_status';

	/**
	 * @return array{
	 *   external_clash: bool,
	 *   likely_cloudflare: bool,
	 *   plain_permalinks: bool,
	 *   owns_well_known: bool,
	 *   message: string,
	 *   checked_at: string
	 * }
	 */
	public static function get(): array {
		$stored = get_option( self::OPTION, [] );
		if ( ! is_array( $stored ) ) {
			$stored = [];
		}

		return array_merge( self::defaults(), $stored );
	}

	/** @param array<string, mixed> $data */
	public static function save( array $data ): void {
		update_option( self::OPTION, array_merge( self::get(), $data ), false );
	}

	/** @return array{external_clash: bool, likely_cloudflare: bool, plain_permalinks: bool, owns_well_known: bool, message: string, checked_at: string} */
	private static function defaults(): array {
		return [
			'external_clash'    => false,
			'likely_cloudflare' => false,
			'plain_permalinks'  => '' === (string) get_option( 'permalink_structure', '' ),
			'owns_well_known'   => true,
			'message'           => '',
			'checked_at'        => '',
		];
	}

	public static function has_external_clash(): bool {
		return (bool) self::get()['external_clash'];
	}

	public static function mirror_only_discovery(): bool {
		$status = self::get();
		return $status['plain_permalinks'] || $status['external_clash'];
	}

	/** Whether a full-width admin notice should surface (warnings only — not “all good”). */
	public static function should_show_admin_notice(): bool {
		if ( ! AgentSearchSettings::is_endpoint_enabled() ) {
			return false;
		}

		$status = self::get();
		if ( $status['external_clash'] || $status['plain_permalinks'] ) {
			return true;
		}

		return ! $status['owns_well_known'] && '' !== trim( (string) ( $status['message'] ?? '' ) );
	}
}