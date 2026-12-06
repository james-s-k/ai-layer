<?php
/**
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class AgentSearchMetaInjector {

	public function register(): void {
		add_action( 'wp_head', [ $this, 'render' ], 2 );
	}

	public function render(): void {
		if ( is_admin() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo AgentSearchMetaTags::html_fragment();
	}
}