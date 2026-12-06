<?php
/**
 * @package WPAIL\Discovery\Nlweb
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Nlweb;

use WPAIL\Analytics\AnalyticsTable;
use WPAIL\Licensing\Features;
use WPAIL\Support\AnswerEngine;

class NlwebAskHandler {

	private NlwebResponseMapper $mapper;

	public function __construct() {
		$this->mapper = new NlwebResponseMapper();
	}

	/**
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>|\WP_Error
	 */
	public function handle( array $params ): array|\WP_Error {
		if ( ! Features::answers_enabled() ) {
			return new \WP_Error(
				'upgrade_required',
				__( 'The answer engine is not available.', 'ai-layer' ),
				[ 'status' => 402 ]
			);
		}

		if ( ! $this->rate_limit_ok() ) {
			return new \WP_Error(
				'wpail_rate_limited',
				__( 'Too many requests. Please try again shortly.', 'ai-layer' ),
				[ 'status' => 429 ]
			);
		}

		$query = sanitize_text_field( (string) ( $params['query'] ?? '' ) );
		if ( '' === $query ) {
			return new \WP_Error( 'missing_query', __( 'query is required.', 'ai-layer' ), [ 'status' => 400 ] );
		}

		$result = ( new AnswerEngine() )->query(
			$query,
			(int) ( $params['service'] ?? 0 ),
			(int) ( $params['location'] ?? 0 )
		);

		$query_id = sanitize_text_field( (string) ( $params['query_id'] ?? '' ) );
		if ( '' === $query_id ) {
			$query_id = wp_generate_uuid4();
		}

		if ( null === $result ) {
			$this->log_analytics( $query, 0 );
			return new \WP_Error(
				'not_found',
				__( 'No matching answer found for this query.', 'ai-layer' ),
				[ 'status' => 404 ]
			);
		}

		$this->log_analytics( $query, 1, (string) ( $result['confidence'] ?? '' ), (string) ( $result['source'] ?? '' ) );

		return $this->mapper->map( $query, $query_id, $result );
	}

	private function rate_limit_ok(): bool {
		if ( is_user_logged_in() && current_user_can( WPAIL_CAP_WRITE ) ) {
			return true;
		}

		$key   = 'wpail_ask_rl_' . md5( $this->client_ip() );
		$count = (int) get_transient( $key );
		if ( $count >= 30 ) {
			return false;
		}

		set_transient( $key, $count + 1, 60 );
		return true;
	}

	private function client_ip(): string {
		return sanitize_text_field( wp_unslash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) ) );
	}

	private function log_analytics( string $query, int $matched, ?string $confidence = null, ?string $source = null ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) ) {
			return;
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			AnalyticsTable::table_name(),
			[
				'endpoint'   => 'ask',
				'query_text' => mb_substr( $query, 0, 500 ),
				'matched'    => $matched,
				'confidence' => $confidence,
				'source'     => $source,
				'created_at' => current_time( 'mysql', true ),
			],
			[ '%s', '%s', '%d', '%s', '%s', '%s' ]
		);
	}
}