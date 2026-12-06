<?php
/**
 * /.well-known/agent-skills/index.json and skill files.
 *
 * @package WPAIL\Discovery\AgentSkills
 */

declare(strict_types=1);

namespace WPAIL\Discovery\AgentSkills;

use WPAIL\Admin\SettingsPage;
use WPAIL\Support\EndpointCache;

class AgentSkillsController {

	private AgentSkillsGenerator $generator;

	public function __construct() {
		$this->generator = new AgentSkillsGenerator();
	}

	public function register(): void {
		add_action( 'init', [ $this, 'add_rewrite_rules' ] );
		add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
		add_action( 'template_redirect', [ $this, 'maybe_serve' ] );
	}

	public function add_rewrite_rules(): void {
		$name = AgentSkillsGenerator::SKILL_NAME;
		add_rewrite_rule( '^\.well-known/agent-skills/index\.json$', 'index.php?wpail_agent_skills=index', 'top' );
		add_rewrite_rule(
			'^\.well-known/agent-skills/' . preg_quote( $name, '/' ) . '/SKILL\.md$',
			'index.php?wpail_agent_skills=skill',
			'top'
		);
	}

	/** @param array<string> $vars */
	public function add_query_vars( array $vars ): array {
		$vars[] = 'wpail_agent_skills';
		return $vars;
	}

	public function maybe_serve(): void {
		$which = get_query_var( 'wpail_agent_skills' );
		if ( ! $which || ! self::is_enabled() ) {
			if ( $which ) {
				status_header( 404 );
				exit;
			}
			return;
		}

		if ( 'index' === $which ) {
			$this->serve_index();
			return;
		}

		$this->serve_skill();
	}

	public static function is_enabled(): bool {
		return (bool) SettingsPage::get( SettingsPage::SETTING_AGENT_SKILLS_ENABLED, true );
	}

	private function serve_index(): void {
		$cached = get_transient( 'wpail_agent_skills_index' );
		if ( ! is_array( $cached ) ) {
			$cached = $this->generator->index();
			set_transient( 'wpail_agent_skills_index', $cached, EndpointCache::max_age() );
		}

		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Cache-Control: ' . EndpointCache::header_value() );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo wp_json_encode( $cached, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	private function serve_skill(): void {
		$body = get_transient( 'wpail_agent_skills_md' );
		if ( ! is_string( $body ) ) {
			$body = $this->generator->skill_markdown();
			set_transient( 'wpail_agent_skills_md', $body, EndpointCache::max_age() );
		}

		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'Cache-Control: ' . EndpointCache::header_value() );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markdown body
		echo $body;
		exit;
	}

	public static function flush_cache(): void {
		delete_transient( 'wpail_agent_skills_index' );
		delete_transient( 'wpail_agent_skills_md' );
	}
}