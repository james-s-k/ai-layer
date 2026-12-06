<?php
/**
 * @package WPAIL\Discovery\AgentSkills
 */

declare(strict_types=1);

namespace WPAIL\Discovery\AgentSkills;

use WPAIL\Discovery\Nlweb\NlwebAskController;
use WPAIL\Discovery\KnowledgePage;
use WPAIL\Repositories\BusinessRepository;
use WPAIL\Support\McpAdapter;

class AgentSkillsGenerator {

	public const SKILL_NAME = 'ask-this-business';

	public function skill_markdown(): string {
		$base    = rtrim( rest_url( WPAIL_REST_NS ), '/' );
		$profile = ( new BusinessRepository() )->get();
		$name    = ! empty( $profile->name ) ? $profile->name : get_bloginfo( 'name' );

		$lines = [
			'---',
			'name: ' . self::SKILL_NAME,
			'description: Ask factual questions about ' . $name . ' using AI Layer structured data instead of guessing from marketing HTML.',
			'---',
			'',
			'# Ask ' . $name,
			'',
			'Use this skill when you need **grounded business facts** for this WordPress site.',
			'',
			'## Preferred order',
			'',
			'1. `POST ' . NlwebAskController::ask_url() . '` with JSON `{ "query": "your question" }` (NLWeb-style ask).',
			'2. `GET ' . $base . '/answers?query=...` — same answer engine via REST.',
			'3. `' . KnowledgePage::html_url() . '` — complete crawlable export (HTML).',
			'4. `' . $base . '/manifest` — discovery index.',
			'',
			'## Example queries',
			'',
			'- What services do you offer?',
			'- Do you serve [city]?',
			'- What are your opening hours?',
			'',
			'## MCP',
			'',
			'When the WordPress MCP Adapter is active, use public tools `ai-layer/ask-site` or `ai-layer/query-answers`.',
			'Server card: `' . McpAdapter::server_card_url() . '`.',
			'',
		];

		return implode( "\n", $lines ) . "\n";
	}

	/** @return array<string, mixed> */
	public function index(): array {
		$body   = $this->skill_markdown();
		$url    = home_url( '/.well-known/agent-skills/' . self::SKILL_NAME . '/SKILL.md' );

		return [
			'$schema' => 'https://schemas.agentskills.io/discovery/0.2.0/schema.json',
			'skills'  => [
				[
					'name'        => self::SKILL_NAME,
					'type'        => 'skill-md',
					'description' => 'Ask this business factual questions via AI Layer /ask, REST, or MCP.',
					'url'         => $url,
					'digest'      => 'sha256:' . hash( 'sha256', $body ),
				],
			],
		];
	}
}