<?php
/**
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class SearchProbeCron {

	public const HOOK = 'wpail_daily_search_probe';

	public function register(): void {
		add_action( self::HOOK, [ SearchEndpointProbe::class, 'run_and_persist' ] );
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time(), 'daily', self::HOOK );
		}
	}

	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}
}