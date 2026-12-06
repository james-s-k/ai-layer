<?php
/**
 * Extra discovery URLs for manifest and well-known documents.
 *
 * @package WPAIL\Discovery
 */

declare(strict_types=1);

namespace WPAIL\Discovery;

use WPAIL\Abilities\AbilityMcpMeta;
use WPAIL\Admin\SettingsPage;
use WPAIL\Discovery\AgentSkills\AgentSkillsController;
use WPAIL\Discovery\Nlweb\NlwebAskController;
use WPAIL\Discovery\Search\AgentSearchSettings;
use WPAIL\Discovery\Search\SearchEndpointStatus;
use WPAIL\Support\McpAdapter;

class AgentDiscoveryExtras {

	/** @return array<string, string> */
	public static function urls(): array {
		$extra = [];

		if ( NlwebAskController::is_enabled() ) {
			$extra['ask']   = NlwebAskController::ask_url();
			$extra['nlweb'] = NlwebAskController::ask_url();
		}

		if ( AgentSearchSettings::is_endpoint_enabled() ) {
			$extra['search']       = AgentSearchSettings::advertised_search_url();
			$extra['agent_search'] = AgentSearchSettings::rest_url();
			if ( ! SearchEndpointStatus::mirror_only_discovery() ) {
				$extra['well_known_search'] = AgentSearchSettings::well_known_url();
			}
		}

		if (
			SettingsPage::is_mcp_ard_enabled()
			&& McpAdapter::is_available()
			&& AbilityMcpMeta::public_exposure_enabled()
		) {
			$extra['ard']              = home_url( '/.well-known/ard.json' );
			$extra['ai_catalog']       = home_url( '/.well-known/ai-catalog.json' );
			$extra['mcp_server_card']  = McpAdapter::server_card_url();
		}

		if ( AgentSkillsController::is_enabled() ) {
			$extra['agent_skills'] = home_url( '/.well-known/agent-skills/index.json' );
		}

		$extra['content_negotiation_markdown'] = 'Accept: text/markdown on /ai-layer and /ai-layer/knowledge HTML URLs';

		return $extra;
	}
}