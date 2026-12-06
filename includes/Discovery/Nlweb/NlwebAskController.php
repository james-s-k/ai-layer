<?php
/**
 * Site-root /ask endpoint (NLWeb convention).
 *
 * @package WPAIL\Discovery\Nlweb
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Nlweb;

use WPAIL\Admin\SettingsPage;

class NlwebAskController {

	public function register(): void {
		add_action( 'init', [ $this, 'add_rewrite_rule' ] );
		add_filter( 'query_vars', [ $this, 'add_query_var' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ] );
	}

	public function add_rewrite_rule(): void {
		add_rewrite_rule( '^ask$', 'index.php?wpail_nlweb_ask=1', 'top' );
	}

	/** @param array<string> $vars */
	public function add_query_var( array $vars ): array {
		$vars[] = 'wpail_nlweb_ask';
		return $vars;
	}

	public function maybe_serve(): void {
		if ( ! get_query_var( 'wpail_nlweb_ask' ) ) {
			return;
		}

		if ( ! self::is_enabled() ) {
			status_header( 404 );
			exit;
		}

		$params = $this->parse_input();
		$result = ( new NlwebAskHandler() )->handle( $params );

		header( 'Content-Type: application/json; charset=utf-8' );
		if ( is_wp_error( $result ) ) {
			status_header( (int) ( $result->get_error_data()['status'] ?? 400 ) );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo wp_json_encode(
				[
					'error'   => $result->get_error_code(),
					'message' => $result->get_error_message(),
				]
			);
			exit;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo wp_json_encode( $result, JSON_UNESCAPED_SLASHES );
		exit;
	}

	public static function is_enabled(): bool {
		return (bool) SettingsPage::get( SettingsPage::SETTING_NLWEB_ASK_ENABLED, true );
	}

	public static function ask_url(): string {
		return home_url( '/ask' );
	}

	/** @return array<string, mixed> */
	private function parse_input(): array {
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
			$raw  = file_get_contents( 'php://input' );
			$json = is_string( $raw ) ? json_decode( $raw, true ) : null;
			if ( is_array( $json ) ) {
				return $json;
			}

			return [
				'query'    => sanitize_text_field( wp_unslash( (string) ( $_POST['query'] ?? '' ) ) ),
				'service'  => absint( $_POST['service'] ?? 0 ),
				'location' => absint( $_POST['location'] ?? 0 ),
				'query_id' => sanitize_text_field( wp_unslash( (string) ( $_POST['query_id'] ?? '' ) ) ),
				'mode'     => sanitize_text_field( wp_unslash( (string) ( $_POST['mode'] ?? 'list' ) ) ),
			];
		}

		return [
			'query'    => sanitize_text_field( wp_unslash( (string) ( $_GET['query'] ?? '' ) ) ),
			'service'  => absint( $_GET['service'] ?? 0 ),
			'location' => absint( $_GET['location'] ?? 0 ),
			'query_id' => sanitize_text_field( wp_unslash( (string) ( $_GET['query_id'] ?? '' ) ) ),
		];
	}
}