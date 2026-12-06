<?php

declare(strict_types=1);

namespace WPAIL\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPAIL\Discovery\Search\AgentSearchMetaTags;

class AgentSearchMetaTagsTest extends TestCase {

	public function test_html_fragment_contains_agent_endpoint_when_rendering_allowed(): void {
		$fragment = AgentSearchMetaTags::html_fragment();
		if ( '' === $fragment ) {
			$this->markTestSkipped( 'Meta tags disabled or external clash in this environment.' );
		}
		$this->assertStringContainsString( 'agent:endpoint', $fragment );
		$this->assertStringContainsString( 'agent:method', $fragment );
	}
}