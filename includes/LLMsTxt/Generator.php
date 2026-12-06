<?php
/**
 * Generates the llms.txt file content from canonical plugin data.
 *
 * @package WPAIL\LLMsTxt
 */

declare(strict_types=1);

namespace WPAIL\LLMsTxt;

use WPAIL\Discovery\AgentSkills\AgentSkillsController;
use WPAIL\Discovery\KnowledgePage;
use WPAIL\Discovery\Nlweb\NlwebAskController;
use WPAIL\Repositories\BusinessRepository;
use WPAIL\Admin\SettingsPage;
use WPAIL\Licensing\Features;
use WPAIL\Support\McpAdapter;

class Generator {

	private BusinessRepository $business_repo;

	public function __construct() {
		$this->business_repo = new BusinessRepository();
	}

	public function generate(): string {
		$opts    = LLMsTxtSettings::get_all();
		$profile = $this->business_repo->get();
		$base    = rtrim( rest_url( WPAIL_REST_NS ), '/' );

		$lines = [];

		// H1 — business name.
		$name = ! empty( $profile->name ) ? $profile->name : get_bloginfo( 'name' );
		if ( '' === trim( $name ) ) {
			$name = get_bloginfo( 'name' ) ?: __( 'This site', 'ai-layer' );
		}
		$lines[] = '# ' . $name;
		$lines[] = '';

		// Blockquote — short summary.
		$summary = ! empty( $profile->short_summary ) ? $profile->short_summary : get_bloginfo( 'description' );
		if ( '' === trim( (string) $summary ) ) {
			$summary = __( 'Structured business knowledge is available via AI Layer.', 'ai-layer' );
		}
		if ( $summary ) {
			$lines[] = '> ' . $summary;
			$lines[] = '';
		}

		// Optional custom intro paragraph.
		$custom_intro = trim( $opts['custom_intro'] );
		if ( $custom_intro !== '' ) {
			$lines[] = $custom_intro;
			$lines[] = '';
		}

		// AI Layer endpoints section.
		if ( $opts['include_endpoints'] ) {
			$discovery_mode = SettingsPage::get( SettingsPage::SETTING_AI_DISCOVERY_MODE, SettingsPage::AI_DISCOVERY_WELL_KNOWN );

			$lines[] = '## AI Layer Structured Endpoints';
			$lines[] = '';

			if ( KnowledgePage::is_enabled() ) {
				$knowledge_html = KnowledgePage::html_url();
				$knowledge_md   = KnowledgePage::markdown_url();
				$lines[] = "Complete business knowledge (HTML): [{$knowledge_html}]({$knowledge_html})";
				$lines[] = "Complete business knowledge (Markdown): [{$knowledge_md}]({$knowledge_md})";
				$lines[] = '';
			}

			$lines[] = "Canonical manifest (JSON): [{$base}/manifest]({$base}/manifest)";
			$lines[] = "OpenAPI specification: [{$base}/openapi]({$base}/openapi)";

			if ( NlwebAskController::is_enabled() ) {
				$ask_url = NlwebAskController::ask_url();
				$lines[] = "NLWeb ask endpoint: [{$ask_url}]({$ask_url})";
			}

			if ( \WPAIL\Discovery\Search\AgentSearchSettings::is_endpoint_enabled() ) {
				$search_url = \WPAIL\Discovery\Search\AgentSearchSettings::advertised_search_url();
				$lines[]    = "Agent search (Cloudflare-compatible): [{$search_url}]({$search_url})";
			}

			if (
				SettingsPage::is_mcp_ard_enabled()
				&& McpAdapter::is_available()
			) {
				$ard = home_url( '/.well-known/ard.json' );
				$lines[] = "MCP ARD catalog: [{$ard}]({$ard})";
				$card = McpAdapter::server_card_url();
				$lines[] = "MCP server card: [{$card}]({$card})";
			}

			if ( AgentSkillsController::is_enabled() ) {
				$skills = home_url( '/.well-known/agent-skills/index.json' );
				$lines[] = "Agent skills index: [{$skills}]({$skills})";
			}

			$lines[] = '';

			if ( $discovery_mode === SettingsPage::AI_DISCOVERY_WELL_KNOWN ) {
				// Well-known mode: llms.txt is a pointer only — the JSON document is the source of truth.
				$well_known_url = home_url( '/.well-known/ai-layer' );
				$lines[] = "Machine-readable endpoint index (JSON): [/.well-known/ai-layer]({$well_known_url})";
			} else {
				// llms.txt-only mode: list all endpoints directly.
				$lines[] = 'Structured, machine-readable business data is available at the following endpoints:';
				$lines[] = '';
				$lines[] = "- [Business Profile]({$base}/profile): Business name, contact details, and description.";
				$lines[] = "- [Services]({$base}/services): Services and products offered.";
				$lines[] = "- [Locations]({$base}/locations): Locations and service areas.";
				$lines[] = "- [FAQs]({$base}/faqs): Frequently asked questions and answers.";
				$lines[] = "- [Proof & Trust]({$base}/proof): Testimonials, case studies, and accreditations.";
				$lines[] = "- [Actions]({$base}/actions): Recommended next steps and calls to action.";

				if ( SettingsPage::get( SettingsPage::SETTING_PRODUCTS_ENABLED ) && class_exists( 'WooCommerce' ) ) {
					$lines[] = "- [Products]({$base}/products): Product catalogue with pricing, availability, and categories.";
				}

				if ( $opts['include_answers'] && Features::answers_enabled() ) {
					$lines[] = "- [Answers]({$base}/answers?query=...): Natural language question answering.";
				}
			}

			$lines[] = '';
		}

		// Optional key pages section.
		if ( $opts['include_pages'] ) {
			$page_lines = $this->build_page_lines( $opts['pages'] ?? [] );
			if ( ! empty( $page_lines ) ) {
				$lines[] = '## Key Pages';
				$lines[] = '';
				foreach ( $page_lines as $page_line ) {
					$lines[] = "- {$page_line}";
				}
				$lines[] = '';
			}
		}

		// Notes section — keep enough content for Lighthouse llms.txt hygiene checks.
		$lines[] = '## Notes';
		$lines[] = '';
		$lines[] = 'This site exposes structured business data via AI Layer for machine-readable access by AI systems, agents, and search tools.';
		$lines[] = 'Prefer the manifest and /.well-known/ai-layer JSON index, the /ask NLWeb endpoint for natural-language questions, and the /ai-layer/knowledge crawlable export for full-page ingestion.';
		$lines[] = 'REST base: ' . $base;

		return implode( "\n", $lines ) . "\n";
	}

	/** @return array<string> */
	private function build_page_lines( array $pages ): array {
		$lines = [];

		foreach ( [ 'about', 'contact', 'privacy', 'terms', 'blog' ] as $key ) {
			$id = absint( $pages['common'][ $key ] ?? 0 );
			if ( $id > 0 ) {
				$line = $this->page_id_to_link( $id );
				if ( $line !== '' ) {
					$lines[] = $line;
				}
			}
		}

		foreach ( (array) ( $pages['custom'] ?? [] ) as $row ) {
			$id = absint( $row['id'] ?? 0 );
			if ( $id > 0 ) {
				$line = $this->page_id_to_link( $id );
				if ( $line !== '' ) {
					$lines[] = $line;
				}
			}
		}

		return $lines;
	}

	private function page_id_to_link( int $id ): string {
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
			return '';
		}
		$url = get_permalink( $post );
		if ( ! $url ) {
			return '';
		}
		return '[' . get_the_title( $post ) . '](' . $url . ')';
	}
}
