<?php
/**
 * REST mirror for /.well-known/search.
 *
 * @package WPAIL\Rest
 */

declare(strict_types=1);

namespace WPAIL\Rest;

use WPAIL\Discovery\Search\AgentSearchSettings;
use WPAIL\Discovery\Search\SearchRequestHandler;

class SearchRestController extends BaseController {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/search',
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'handle_get' ],
					'permission_callback' => '__return_true',
					'args'                => $this->get_args(),
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'handle_post' ],
					'permission_callback' => '__return_true',
					'args'                => $this->get_args(),
				],
			]
		);
	}

	/** @return array<string, array<string, mixed>> */
	private function get_args(): array {
		return [
			'q'     => [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			],
			'limit' => [
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => AgentSearchSettings::default_limit(),
			],
		];
	}

	public function handle_get( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		return $this->dispatch( $request );
	}

	public function handle_post( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		return $this->dispatch( $request );
	}

	private function dispatch( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$q = trim( (string) $request->get_param( 'q' ) );
		if ( '' === $q && 'POST' === $request->get_method() ) {
			$body = (array) ( $request->get_json_params() ?? [] );
			$q    = trim( (string) ( $body['q'] ?? '' ) );
		}

		$limit = (int) $request->get_param( 'limit' );
		if ( $limit <= 0 ) {
			$limit = AgentSearchSettings::default_limit();
		}

		$response = ( new SearchRequestHandler() )->handle( $q, $limit, true, false );

		$rest_response = new \WP_REST_Response( null, $response['status'] );

		if ( 200 === $response['status'] && str_contains( $response['content_type'], 'json' ) ) {
			$data = json_decode( $response['body'], true );
			$rest_response->set_data( is_array( $data ) ? $data : [] );
		}

		$rest_response->header( 'Content-Type', $response['content_type'] );
		$rest_response->header( 'X-AI-Layer', 'search' );
		$rest_response->header( 'Cache-Control', 'public, max-age=300' );
		$rest_response->header( 'Vary', 'Accept' );
		$rest_response->header( 'Access-Control-Allow-Origin', '*' );

		foreach ( $response['extra_headers'] ?? [] as $name => $value ) {
			$rest_response->header( $name, $value );
		}

		if ( 429 === $response['status'] ) {
			return new \WP_Error(
				'wpail_rate_limited',
				$response['body'],
				[ 'status' => 429, 'headers' => $response['extra_headers'] ?? [] ]
			);
		}

		if ( 400 === $response['status'] ) {
			return new \WP_Error( 'missing_q', $response['body'], [ 'status' => 400 ] );
		}

		if ( 404 === $response['status'] ) {
			return new \WP_Error( 'not_found', '', [ 'status' => 404 ] );
		}

		return $rest_response;
	}
}