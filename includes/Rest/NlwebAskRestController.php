<?php
/**
 * REST alias for NLWeb-style ask.
 *
 * @package WPAIL\Rest
 */

declare(strict_types=1);

namespace WPAIL\Rest;

use WPAIL\Discovery\Nlweb\NlwebAskHandler;

class NlwebAskRestController extends BaseController {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/ask',
			[
				'methods'             => [ 'POST', 'GET' ],
				'callback'            => [ $this, 'handle' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'query'    => [
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					],
					'service'  => [ 'type' => 'integer', 'sanitize_callback' => 'absint' ],
					'location' => [ 'type' => 'integer', 'sanitize_callback' => 'absint' ],
					'query_id' => [ 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ],
				],
			]
		);
	}

	public function handle( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		$params = [
			'query'    => $request->get_param( 'query' ),
			'service'  => $request->get_param( 'service' ),
			'location' => $request->get_param( 'location' ),
			'query_id' => $request->get_param( 'query_id' ),
		];

		if ( 'POST' === $request->get_method() ) {
			$body = (array) ( $request->get_json_params() ?? [] );
			$params = array_merge( $params, $body );
		}

		$result = ( new NlwebAskHandler() )->handle( $params );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new \WP_REST_Response( $result, 200 );
	}
}