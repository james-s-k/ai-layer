<?php
/**
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class SearchRateLimiter {

	private const WINDOW_SECONDS = 60;
	private const LIMIT          = 60;

	public static function allowed(): bool {
		if ( is_user_logged_in() && current_user_can( WPAIL_CAP_WRITE ) ) {
			return true;
		}

		$key   = 'wpail_search_rl_' . md5( self::client_ip() );
		$count = (int) get_transient( $key );

		return $count < self::LIMIT;
	}

	public static function record_hit(): void {
		if ( is_user_logged_in() && current_user_can( WPAIL_CAP_WRITE ) ) {
			return;
		}

		$key   = 'wpail_search_rl_' . md5( self::client_ip() );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, self::WINDOW_SECONDS );
	}

	public static function retry_after_seconds(): int {
		return self::WINDOW_SECONDS;
	}

	private static function client_ip(): string {
		return sanitize_text_field( wp_unslash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) ) );
	}
}