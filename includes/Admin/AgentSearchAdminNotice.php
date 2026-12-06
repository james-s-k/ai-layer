<?php
/**
 * @package WPAIL\Admin
 */

declare(strict_types=1);

namespace WPAIL\Admin;

use WPAIL\Discovery\Search\SearchEndpointStatus;

class AgentSearchAdminNotice {

	public function register(): void {
		add_action( 'admin_notices', [ $this, 'render' ] );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( ! SearchEndpointStatus::should_show_admin_notice() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && str_contains( (string) ( $screen->id ?? '' ), 'wpail_setup_wizard' ) ) {
			return;
		}

		$status = SearchEndpointStatus::get();
		$msg    = trim( (string) ( $status['message'] ?? '' ) );
		if ( '' === $msg ) {
			return;
		}

		$class = 'notice notice-warning';
		if ( $status['external_clash'] ) {
			$class = 'notice notice-warning';
		}

		echo '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( $msg ) . '</p></div>';
	}
}