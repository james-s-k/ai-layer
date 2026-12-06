<?php
/**
 * Optional Content-Usage signals (IETF draft — experimental).
 *
 * @package WPAIL\Discovery
 */

declare(strict_types=1);

namespace WPAIL\Discovery;

use WPAIL\Admin\SettingsPage;

class ContentUsageHeaders {

	public function register(): void {
		add_action( 'send_headers', [ $this, 'maybe_send' ], 20 );
	}

	public function maybe_send(): void {
		if ( is_admin() || ! (bool) SettingsPage::get( SettingsPage::SETTING_CONTENT_USAGE_ENABLED, false ) ) {
			return;
		}

		// Draft header name; update when IETF standard stabilises.
		header( 'Content-Usage: search=yes, ai-training=no', false );
	}
}