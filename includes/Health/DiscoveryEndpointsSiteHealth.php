<?php
/**
 * Site Health: bundled checks for AI Layer discovery URLs.
 *
 * @package WPAIL\Health
 */

declare(strict_types=1);

namespace WPAIL\Health;

class DiscoveryEndpointsSiteHealth {

	public function register(): void {
		add_filter( 'site_status_tests', [ $this, 'add_test' ] );
	}

	/** @param array<string, mixed> $tests */
	public function add_test( array $tests ): array {
		$tests['direct']['wpail_discovery_endpoints'] = [
			'label' => __( 'AI Layer discovery endpoints', 'ai-layer' ),
			'test'  => [ $this, 'run_test' ],
		];
		return $tests;
	}

	/**
	 * @return array{label: string, status: string, badge: array{color: string, label: string}, description: string, actions: string, test: string}
	 */
	public function run_test(): array {
		$rows   = DiscoveryEndpointVerifier::run_cached( true );
		$worst  = 'good';
		$lines  = [ '<ul>' ];

		foreach ( $rows as $row ) {
			$worst = self::worse_status( $worst, (string) $row['status'] );
			$lines[] = sprintf(
				'<li><strong>%s</strong> — %s <a href="%s" target="_blank" rel="noopener noreferrer">%s</a></li>',
				esc_html( (string) $row['label'] ),
				esc_html( (string) $row['detail'] ),
				esc_url( (string) $row['url'] ),
				esc_html__( 'Open', 'ai-layer' )
			);
		}

		$lines[] = '</ul>';
		$lines[] = '<p>' . esc_html__( 'Includes manifest, OpenAPI, enabled discovery URLs, llms conflicts, and agent search status when search is on. A separate Site Health test still reports search in detail.', 'ai-layer' ) . '</p>';

		$badge_color = match ( $worst ) {
			'critical' => 'red',
			'recommended' => 'orange',
			default => 'green',
		};

		$label = match ( $worst ) {
			'critical' => __( 'Some AI Layer discovery URLs are not reachable', 'ai-layer' ),
			'recommended' => __( 'AI Layer discovery endpoints need attention', 'ai-layer' ),
			default => __( 'AI Layer discovery endpoints are responding', 'ai-layer' ),
		};

		return [
			'label'       => $label,
			'status'      => $worst,
			'badge'       => [
				'label' => __( 'AI Layer', 'ai-layer' ),
				'color' => $badge_color,
			],
			'description' => implode( "\n", $lines ),
			'actions'     => sprintf(
				'<p><a href="%s">%s</a> · <a href="%s">%s</a></p>',
				esc_url( admin_url( 'admin.php?page=wpail_settings' ) ),
				esc_html__( 'AI Discovery settings', 'ai-layer' ),
				esc_url( admin_url( 'admin.php?page=wpail_dashboard' ) ),
				esc_html__( 'Overview', 'ai-layer' )
			),
			'test'        => 'wpail_discovery_endpoints',
		];
	}

	private static function worse_status( string $current, string $candidate ): string {
		$rank = [ 'good' => 0, 'recommended' => 1, 'critical' => 2 ];
		$c    = $rank[ $current ] ?? 0;
		$n    = $rank[ $candidate ] ?? 0;

		return $n > $c ? $candidate : $current;
	}
}