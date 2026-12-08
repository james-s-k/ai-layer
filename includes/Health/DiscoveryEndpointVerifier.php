<?php
/**
 * HTTP checks for AI Layer discovery URLs (Site Health).
 *
 * @package WPAIL\Health
 */

declare(strict_types=1);

namespace WPAIL\Health;

use WPAIL\Admin\SettingsPage;
use WPAIL\Discovery\KnowledgePage;
use WPAIL\Discovery\Search\AgentSearchSettings;
use WPAIL\Discovery\Search\SearchEndpointStatus;
use WPAIL\LLMsTxt\ConflictDetector;
use WPAIL\LLMsTxt\LLMsTxtSettings;

class DiscoveryEndpointVerifier {

	private const CACHE_KEY = 'wpail_discovery_verify';
	private const CACHE_TTL = 900;

	/**
	 * @return list<array{id: string, label: string, status: string, detail: string, url: string}>
	 */
	public static function run_cached( bool $force = false ): array {
		if ( ! $force ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$results = self::run();
		set_transient( self::CACHE_KEY, $results, self::CACHE_TTL );

		return $results;
	}

	public static function flush_cache(): void {
		delete_transient( self::CACHE_KEY );
	}

	/** @return list<array{id: string, label: string, status: string, detail: string, url: string}> */
	public static function run(): array {
		$results = [];

		$results[] = self::check_manifest();
		$results[] = self::check_url(
			'openapi',
			__( 'OpenAPI spec', 'ai-layer' ),
			rest_url( WPAIL_REST_NS . '/openapi' ),
			static fn( int $code, string $body ): ?string => ( 200 === $code && str_contains( $body, 'openapi' ) )
				? null
				: __( 'Expected HTTP 200 OpenAPI JSON.', 'ai-layer' )
		);

		if ( (bool) LLMsTxtSettings::get( 'enabled', false ) ) {
			foreach ( ( new ConflictDetector() )->get_conflicts() as $conflict ) {
				if ( 'error' !== ( $conflict['severity'] ?? '' ) ) {
					continue;
				}
				$results[] = [
					'id'     => 'llms_conflict_' . sanitize_key( (string) ( $conflict['type'] ?? 'conflict' ) ),
					'label'  => __( 'llms.txt configuration', 'ai-layer' ),
					'status' => 'critical',
					'detail' => wp_strip_all_tags( (string) ( $conflict['message'] ?? '' ) ),
					'url'    => admin_url( 'admin.php?page=wpail_llmstxt' ),
				];
			}
			$results[] = self::check_url(
				'llms_txt',
				'llms.txt',
				home_url( '/llms.txt' ),
				static fn( int $code, string $body ): ?string => ( 200 === $code && str_contains( strtolower( $body ), 'ai-layer' ) )
					? null
					: __( 'Expected HTTP 200 and AI Layer content at /llms.txt.', 'ai-layer' )
			);
		}

		$mode = (string) SettingsPage::get( SettingsPage::SETTING_AI_DISCOVERY_MODE, SettingsPage::AI_DISCOVERY_WELL_KNOWN );
		if ( SettingsPage::AI_DISCOVERY_WELL_KNOWN === $mode ) {
			$results[] = self::check_url(
				'well_known',
				'/.well-known/ai-layer',
				home_url( '/.well-known/ai-layer' ),
				static fn( int $code, string $body ): ?string => ( 200 === $code && str_contains( $body, '{' ) )
					? null
					: __( 'Expected HTTP 200 JSON at /.well-known/ai-layer.', 'ai-layer' )
			);
		}

		if ( KnowledgePage::is_enabled() ) {
			$results[] = self::check_url(
				'knowledge',
				__( 'Knowledge page', 'ai-layer' ),
				KnowledgePage::html_url(),
				static fn( int $code, string $body ): ?string => 200 === $code ? null : __( 'Expected HTTP 200 at /ai-layer/knowledge.', 'ai-layer' )
			);
		}

		if ( AgentSearchSettings::is_endpoint_enabled() ) {
			$results[] = self::check_agent_search();
		}

		return $results;
	}

	/** @return array{id: string, label: string, status: string, detail: string, url: string} */
	private static function check_agent_search(): array {
		$status = SearchEndpointStatus::get();
		$url    = AgentSearchSettings::advertised_search_url();

		if ( $status['owns_well_known'] ) {
			return [
				'id'     => 'agent_search',
				'label'  => __( 'Agent search', 'ai-layer' ),
				'status' => 'good',
				'detail' => (string) $status['message'],
				'url'    => $url,
			];
		}

		if ( $status['external_clash'] ) {
			return [
				'id'     => 'agent_search',
				'label'  => __( 'Agent search', 'ai-layer' ),
				'status' => 'critical',
				'detail' => (string) $status['message'],
				'url'    => AgentSearchSettings::rest_url(),
			];
		}

		if ( $status['plain_permalinks'] ) {
			return [
				'id'     => 'agent_search',
				'label'  => __( 'Agent search', 'ai-layer' ),
				'status' => 'recommended',
				'detail' => (string) $status['message'],
				'url'    => AgentSearchSettings::rest_url(),
			];
		}

		return [
			'id'     => 'agent_search',
			'label'  => __( 'Agent search', 'ai-layer' ),
			'status' => 'recommended',
			'detail' => '' !== ( $status['message'] ?? '' )
				? (string) $status['message']
				: __( 'Run Site Health or save AI Discovery settings to refresh the search probe.', 'ai-layer' ),
			'url'    => $url,
		];
	}

	/** @return array{id: string, label: string, status: string, detail: string, url: string} */
	private static function check_manifest(): array {
		return self::check_url(
			'manifest',
			__( 'REST manifest', 'ai-layer' ),
			rest_url( WPAIL_REST_NS . '/manifest' ),
			static fn( int $code, string $body ): ?string => ( 200 === $code && str_contains( $body, '"entities"' ) )
				? null
				: __( 'Expected HTTP 200 AI Layer manifest JSON (entities key).', 'ai-layer' )
		);
	}

	/**
	 * @param callable(int, string): ?string $validate Return error message or null on success.
	 * @return array{id: string, label: string, status: string, detail: string, url: string}
	 */
	private static function check_url( string $id, string $label, string $url, callable $validate ): array {
		$response = wp_remote_get(
			$url,
			[
				'timeout'     => 6,
				'redirection' => 3,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
			]
		);

		if ( is_wp_error( $response ) ) {
			return [
				'id'     => $id,
				'label'  => $label,
				'status' => 'recommended',
				'detail' => sprintf(
					/* translators: %s: error message */
					__( 'Could not verify (HTTP check failed: %s). Open the URL in a browser if the site blocks loopback requests.', 'ai-layer' ),
					$response->get_error_message()
				),
				'url'    => $url,
			];
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		$err  = $validate( $code, $body );

		if ( null === $err ) {
			return [
				'id'     => $id,
				'label'  => $label,
				'status' => 'good',
				'detail' => sprintf(
					/* translators: %d: HTTP status code */
					__( 'Responding (HTTP %d).', 'ai-layer' ),
					$code
				),
				'url'    => $url,
			];
		}

		$status = 403 === $code || 404 === $code ? 'critical' : 'recommended';

		return [
			'id'     => $id,
			'label'  => $label,
			'status' => $status,
			'detail' => $err . ' ' . sprintf(
				/* translators: %d: HTTP status code */
				__( 'Got HTTP %d.', 'ai-layer' ),
				$code
			),
			'url'    => $url,
		];
	}
}