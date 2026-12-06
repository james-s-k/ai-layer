<?php
/**
 * Self-check whether AI Layer owns /.well-known/search.
 *
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class SearchEndpointProbe {

	public static function run_and_persist(): array {
		$result = self::probe();
		SearchEndpointStatus::save( $result );
		return $result;
	}

	/**
	 * @return array{
	 *   external_clash: bool,
	 *   likely_cloudflare: bool,
	 *   plain_permalinks: bool,
	 *   owns_well_known: bool,
	 *   message: string,
	 *   checked_at: string
	 * }
	 */
	public static function probe(): array {
		$plain = '' === (string) get_option( 'permalink_structure', '' );
		$at    = gmdate( 'c' );

		if ( $plain ) {
			return [
				'external_clash'    => false,
				'likely_cloudflare' => false,
				'plain_permalinks'  => true,
				'owns_well_known'   => false,
				'message'           => __( 'Plain permalinks — use the REST /search mirror in discovery URLs.', 'ai-layer' ),
				'checked_at'        => $at,
			];
		}

		if ( ! AgentSearchSettings::is_endpoint_enabled() ) {
			return [
				'external_clash'    => false,
				'likely_cloudflare' => false,
				'plain_permalinks'  => false,
				'owns_well_known'   => false,
				'message'           => __( 'Agent search is disabled in settings.', 'ai-layer' ),
				'checked_at'        => $at,
			];
		}

		$url = add_query_arg( 'q', AgentSearchSettings::CLASH_CHECK_QUERY, AgentSearchSettings::well_known_url() );

		add_filter( 'pre_http_request', [ self::class, 'short_circuit_loopback_probe' ], 10, 3 );
		$response = wp_remote_get(
			$url,
			[
				'timeout'     => 8,
				'redirection' => 3,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				'headers'     => [
					'Accept' => 'text/markdown',
				],
			]
		);
		remove_filter( 'pre_http_request', [ self::class, 'short_circuit_loopback_probe' ], 10 );

		if ( is_wp_error( $response ) ) {
			$fallback = self::probe_without_http( $at );
			if ( null !== $fallback ) {
				return $fallback;
			}

			return [
				'external_clash'    => false,
				'likely_cloudflare' => false,
				'plain_permalinks'  => false,
				'owns_well_known'   => false,
				'message'           => $response->get_error_message(),
				'checked_at'        => $at,
			];
		}

		$ai_layer = strtolower( (string) wp_remote_retrieve_header( $response, 'x-ai-layer' ) );
		$owns     = 'search' === $ai_layer;

		$cf_ray = (string) wp_remote_retrieve_header( $response, 'cf-ray' );

		$likely_cf = '' !== $cf_ray && ! $owns;

		if ( $owns ) {
			return [
				'external_clash'    => false,
				'likely_cloudflare' => false,
				'plain_permalinks'  => false,
				'owns_well_known'   => true,
				'message'           => __( 'AI Layer is serving /.well-known/search.', 'ai-layer' ),
				'checked_at'        => $at,
			];
		}

		$message = __( 'Another service is answering /.well-known/search — discovery uses the REST mirror and agent meta tags are suppressed.', 'ai-layer' );
		if ( $likely_cf ) {
			$message = __( 'Cloudflare Search for Agents (or another Cloudflare handler) may be answering /.well-known/search before WordPress. AI Layer advertises /wp-json/ai-layer/v1/search instead. Your /ai-layer and knowledge Markdown exports remain accurate structured sources for indexing.', 'ai-layer' );
		}

		return [
			'external_clash'    => true,
			'likely_cloudflare' => $likely_cf,
			'plain_permalinks'  => false,
			'owns_well_known'   => false,
			'message'           => $message,
			'checked_at'        => $at,
		];
	}

	/**
	 * Avoid HTTP loopback deadlocks (common on local MAMP / single-worker PHP) by serving the probe inline.
	 *
	 * @param false|array<string, mixed>|\WP_Error $preempt
	 * @param array<string, mixed>                $parsed_args
	 * @return false|array<string, mixed>
	 */
	public static function short_circuit_loopback_probe( $preempt, array $parsed_args, string $url ) {
		if ( false !== $preempt ) {
			return $preempt;
		}

		if ( ! self::is_well_known_search_probe_url( $url ) || ! self::is_same_site_url( $url ) ) {
			return false;
		}

		$handled = ( new SearchRequestHandler() )->handle(
			AgentSearchSettings::CLASH_CHECK_QUERY,
			AgentSearchSettings::default_limit(),
			false,
			false
		);

		return [
			'headers'  => array_merge(
				[
					'x-ai-layer' => 'search',
				],
				$handled['extra_headers'] ?? []
			),
			'body'     => $handled['body'],
			'response' => [
				'code'    => $handled['status'],
				'message' => 'OK',
			],
			'cookies'  => [],
			'filename' => null,
		];
	}

	/**
	 * When outbound HTTP fails entirely, verify handler + rewrites without another HTTP round-trip.
	 *
	 * @return array{external_clash: bool, likely_cloudflare: bool, plain_permalinks: bool, owns_well_known: bool, message: string, checked_at: string}|null
	 */
	private static function probe_without_http( string $checked_at ): ?array {
		$handled = ( new SearchRequestHandler() )->handle(
			AgentSearchSettings::CLASH_CHECK_QUERY,
			AgentSearchSettings::default_limit(),
			false,
			false
		);

		if ( 200 !== $handled['status'] ) {
			return null;
		}

		if ( ! self::has_well_known_rewrite_rule() ) {
			return [
				'external_clash'    => false,
				'likely_cloudflare' => false,
				'plain_permalinks'  => false,
				'owns_well_known'   => false,
				'message'           => __(
					'Search handler works, but the /.well-known/search rewrite rule is missing. Save Settings → Permalinks once to flush rewrite rules.',
					'ai-layer'
				),
				'checked_at'        => $checked_at,
			];
		}

		return [
			'external_clash'    => false,
			'likely_cloudflare' => false,
			'plain_permalinks'  => false,
			'owns_well_known'   => true,
			'message'           => __(
				'AI Layer search is configured; the HTTP self-check timed out (common on local or single-worker hosts). Open /.well-known/search in your browser to confirm the public URL.',
				'ai-layer'
			),
			'checked_at'        => $checked_at,
		];
	}

	private static function is_well_known_search_probe_url( string $url ): bool {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		return (bool) preg_match( '#/.well-known/search/?$#', $path );
	}

	private static function is_same_site_url( string $url ): bool {
		$target = wp_parse_url( $url );
		if ( ! is_array( $target ) ) {
			return false;
		}

		$req_host = strtolower( (string) ( $target['host'] ?? '' ) );
		$req_port = (int) ( $target['port'] ?? ( 'https' === ( $target['scheme'] ?? '' ) ? 443 : 80 ) );

		foreach ( [ home_url(), site_url() ] as $base ) {
			$parsed = wp_parse_url( $base );
			if ( ! is_array( $parsed ) ) {
				continue;
			}
			$host = strtolower( (string) ( $parsed['host'] ?? '' ) );
			$port = (int) ( $parsed['port'] ?? ( 'https' === ( $parsed['scheme'] ?? '' ) ? 443 : 80 ) );
			if ( self::hosts_are_loopback_equivalent( $host, $req_host ) && $port === $req_port ) {
				return true;
			}
		}

		return false;
	}

	private static function hosts_are_loopback_equivalent( string $a, string $b ): bool {
		if ( $a === $b ) {
			return true;
		}

		$loopback = [ 'localhost', '127.0.0.1', '::1' ];
		return in_array( $a, $loopback, true ) && in_array( $b, $loopback, true );
	}

	private static function has_well_known_rewrite_rule(): bool {
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) ) {
			return false;
		}

		foreach ( array_keys( $rules ) as $pattern ) {
			if ( str_contains( (string) $pattern, 'well-known/search' ) ) {
				return true;
			}
		}

		return false;
	}
}