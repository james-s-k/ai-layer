<?php
/**
 * Cloudflare-compatible /.well-known/search endpoint.
 *
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class WellKnownSearchController {

	public function register(): void {
		add_action( 'init', [ $this, 'add_rewrite_rule' ] );
		add_filter( 'query_vars', [ $this, 'add_query_var' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ], 0 );
	}

	public function add_rewrite_rule(): void {
		add_rewrite_rule( '^\.well-known/search/?$', 'index.php?wpail_well_known_search=1', 'top' );
	}

	/** @param array<string> $vars */
	public function add_query_var( array $vars ): array {
		$vars[] = 'wpail_well_known_search';
		return $vars;
	}

	public function maybe_serve(): void {
		if ( ! get_query_var( 'wpail_well_known_search' ) ) {
			return;
		}

		$method = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );
		if ( 'OPTIONS' === $method ) {
			$this->send_cors_preflight();
			exit;
		}

		$input      = SearchRequestHandler::parse_request_input();
		$wants_json = $this->wants_json();
		$response   = ( new SearchRequestHandler() )->handle(
			$input['q'],
			$input['limit'],
			$wants_json,
			true
		);

		$this->emit_response( $response, $method );
		exit;
	}

	private function wants_json(): bool {
		if ( ! isset( $_SERVER['HTTP_ACCEPT'] ) ) {
			return false;
		}
		$accept = strtolower( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_ACCEPT'] ) ) );
		return str_contains( $accept, 'application/json' );
	}

	/** @param array{status: int, body: string, content_type: string, extra_headers?: array<string, string>} $response */
	private function emit_response( array $response, string $method ): void {
		status_header( $response['status'] );
		header( 'Content-Type: ' . $response['content_type'] );
		header( 'X-AI-Layer: search' );
		header( 'Cache-Control: public, max-age=300' );
		header( 'Vary: Accept' );

		if ( 'GET' === $method ) {
			header( 'Access-Control-Allow-Origin: *' );
			header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
		}

		foreach ( $response['extra_headers'] ?? [] as $name => $value ) {
			header( $name . ': ' . $value );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $response['body'];
	}

	private function send_cors_preflight(): void {
		status_header( 204 );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
		header( 'Access-Control-Allow-Headers: Content-Type, Accept' );
	}
}