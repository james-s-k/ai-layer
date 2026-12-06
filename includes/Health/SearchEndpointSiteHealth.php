<?php
/**
 * Site Health test for /.well-known/search ownership.
 *
 * @package WPAIL\Health
 */

declare(strict_types=1);

namespace WPAIL\Health;

use WPAIL\Discovery\Search\AgentSearchSettings;
use WPAIL\Discovery\Search\SearchEndpointProbe;
use WPAIL\Discovery\Search\SearchEndpointStatus;

class SearchEndpointSiteHealth {

	public function register(): void {
		add_filter( 'site_status_tests', [ $this, 'add_test' ] );
	}

	/** @param array<string, mixed> $tests */
	public function add_test( array $tests ): array {
		$tests['direct']['wpail_agent_search'] = [
			'label' => __( 'AI Layer agent search endpoint', 'ai-layer' ),
			'test'  => [ $this, 'run_test' ],
		];
		return $tests;
	}

	/**
	 * @return array{label: string, status: string, badge: array{color: string, label: string}, description: string, actions: string, test: string}
	 */
	public function run_test(): array {
		if ( ! AgentSearchSettings::is_endpoint_enabled() ) {
			return [
				'label'       => __( 'AI Layer agent search is disabled', 'ai-layer' ),
				'status'      => 'recommended',
				'badge'       => [
					'label' => __( 'AI Layer', 'ai-layer' ),
					'color' => 'blue',
				],
				'description' => sprintf(
					'<p>%s</p>',
					esc_html__( 'Enable agent search under AI Layer → Settings → AI Discovery if you want Cloudflare-compatible /.well-known/search.', 'ai-layer' )
				),
				'actions'     => '',
				'test'        => 'wpail_agent_search',
			];
		}

		$status = SearchEndpointStatus::get();
		if ( '' === ( $status['checked_at'] ?? '' ) ) {
			$status = SearchEndpointProbe::run_and_persist();
		}

		if ( $status['owns_well_known'] ) {
			return [
				'label'       => __( 'AI Layer serves /.well-known/search', 'ai-layer' ),
				'status'      => 'good',
				'badge'       => [
					'label' => __( 'AI Layer', 'ai-layer' ),
					'color' => 'green',
				],
				'description' => sprintf(
					'<p>%s</p>',
					esc_html( (string) $status['message'] )
				),
				'actions'     => '',
				'test'        => 'wpail_agent_search',
			];
		}

		if ( $status['plain_permalinks'] ) {
			return [
				'label'       => __( 'Agent search uses REST mirror (plain permalinks)', 'ai-layer' ),
				'status'      => 'recommended',
				'badge'       => [
					'label' => __( 'AI Layer', 'ai-layer' ),
					'color' => 'orange',
				],
				'description' => sprintf(
					'<p>%s</p><p><code>%s</code></p>',
					esc_html( (string) $status['message'] ),
					esc_html( AgentSearchSettings::rest_url() )
				),
				'actions'     => sprintf(
					'<p><a href="%s">%s</a></p>',
					esc_url( admin_url( 'options-permalink.php' ) ),
					esc_html__( 'Change permalink structure', 'ai-layer' )
				),
				'test'        => 'wpail_agent_search',
			];
		}

		if ( $status['external_clash'] ) {
			return [
				'label'       => __( 'Another handler owns /.well-known/search', 'ai-layer' ),
				'status'      => 'critical',
				'badge'       => [
					'label' => __( 'AI Layer', 'ai-layer' ),
					'color' => 'red',
				],
				'description' => sprintf(
					'<p>%s</p><p><code>%s</code></p>',
					esc_html( (string) $status['message'] ),
					esc_html( AgentSearchSettings::rest_url() )
				),
				'actions'     => sprintf(
					'<p><a href="%s">%s</a></p>',
					esc_url( admin_url( 'admin.php?page=wpail_settings' ) ),
					esc_html__( 'AI Layer settings', 'ai-layer' )
				),
				'test'        => 'wpail_agent_search',
			];
		}

		return [
			'label'       => __( 'Could not verify /.well-known/search', 'ai-layer' ),
			'status'      => 'recommended',
			'badge'       => [
				'label' => __( 'AI Layer', 'ai-layer' ),
				'color' => 'orange',
			],
			'description' => sprintf( '<p>%s</p>', esc_html( (string) $status['message'] ) ),
			'actions'     => '',
			'test'        => 'wpail_agent_search',
		];
	}
}