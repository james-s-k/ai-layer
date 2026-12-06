<?php
/**
 * @package WPAIL\Support
 */

declare(strict_types=1);

namespace WPAIL\Support;

class ContentNegotiation {

	public static function wants_markdown(): bool {
		if ( ! isset( $_SERVER['HTTP_ACCEPT'] ) ) {
			return false;
		}

		$accept = strtolower( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_ACCEPT'] ) ) );

		return str_contains( $accept, 'text/markdown' );
	}
}