<?php
/**
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

use WPAIL\Analytics\AnalyticsTable;

class SearchRequestHandler {

	private SearchResultBuilder $builder;
	private SearchResponseFormatter $formatter;

	public function __construct() {
		$this->builder   = new SearchResultBuilder();
		$this->formatter = new SearchResponseFormatter();
	}

	/**
	 * @return array{status: int, body: string, content_type: string, extra_headers?: array<string, string>}
	 */
	public function handle( string $q, int $limit, bool $wants_json, bool $apply_rate_limit = true ): array {
		if ( ! AgentSearchSettings::is_endpoint_enabled() ) {
			return [
				'status'       => 404,
				'body'         => '',
				'content_type' => 'text/plain; charset=utf-8',
			];
		}

		if ( $apply_rate_limit && ! SearchRateLimiter::allowed() ) {
			return [
				'status'         => 429,
				'body'           => __( 'Too many requests. Please try again shortly.', 'ai-layer' ),
				'content_type'   => 'text/plain; charset=utf-8',
				'extra_headers'  => [
					'Retry-After' => (string) SearchRateLimiter::retry_after_seconds(),
				],
			];
		}

		$q = mb_substr( sanitize_text_field( $q ), 0, 500 );

		if ( '' === $q ) {
			return [
				'status'       => 400,
				'body'         => $this->formatter->usage_markdown(),
				'content_type' => 'text/markdown; charset=utf-8',
			];
		}

		if ( $apply_rate_limit ) {
			SearchRateLimiter::record_hit();
		}

		$limit   = max( 1, min( AgentSearchSettings::MAX_LIMIT, $limit ) );
		$results = $this->builder->build( $q, $limit );
		$manifest = rest_url( WPAIL_REST_NS . '/manifest' );

		if ( ! AgentSearchSettings::is_clash_check_query( $q ) ) {
			$this->log_analytics( $q, $results );
		}

		if ( $wants_json ) {
			return [
				'status'       => 200,
				'body'         => wp_json_encode( $this->formatter->to_json( $q, $results ), JSON_UNESCAPED_SLASHES ) ?: '{}',
				'content_type' => 'application/json; charset=utf-8',
			];
		}

		return [
			'status'       => 200,
			'body'         => $this->formatter->to_markdown( $q, $results, $manifest ),
			'content_type' => 'text/markdown; charset=utf-8',
		];
	}

	/**
	 * @param list<array{title: string, content: string, source: string, score: float, type: string}> $results
	 */
	private function log_analytics( string $q, array $results ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) ) {
			return;
		}

		$top_type = $results[0]['type'] ?? null;

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			AnalyticsTable::table_name(),
			[
				'endpoint'   => 'search',
				'query_text' => $q,
				'matched'    => empty( $results ) ? 0 : 1,
				'confidence' => null,
				'source'     => $top_type ? 'well-known-search:' . $top_type : 'well-known-search',
				'created_at' => current_time( 'mysql', true ),
			],
			[ '%s', '%s', '%d', '%s', '%s', '%s' ]
		);
	}

	/** @return array{q: string, limit: int} */
	public static function parse_request_input(): array {
		$method = strtoupper( sanitize_text_field( wp_unslash( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) ) );
		$q      = '';
		$limit  = AgentSearchSettings::default_limit();

		if ( 'GET' === $method ) {
			$q = sanitize_text_field( wp_unslash( (string) ( $_GET['q'] ?? '' ) ) );
			if ( isset( $_GET['limit'] ) ) {
				$limit = absint( $_GET['limit'] );
			}
			return compact( 'q', 'limit' );
		}

		if ( in_array( $method, [ 'POST', 'QUERY' ], true ) ) {
			$raw = file_get_contents( 'php://input' );
			if ( is_string( $raw ) && '' !== $raw ) {
				$json = json_decode( $raw, true );
				if ( is_array( $json ) && isset( $json['q'] ) ) {
					$q = sanitize_text_field( (string) $json['q'] );
					if ( isset( $json['limit'] ) ) {
						$limit = absint( $json['limit'] );
					}
					return compact( 'q', 'limit' );
				}
				$q = sanitize_text_field( $raw );
			}
		}

		return compact( 'q', 'limit' );
	}
}