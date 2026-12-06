<?php

declare(strict_types=1);

namespace WPAIL\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPAIL\Abilities\AbilityMcpMeta;

class AbilityMcpMetaTest extends TestCase {

	public function test_authenticated_tool_is_never_public(): void {
		$meta = AbilityMcpMeta::authenticated_tool();
		$this->assertFalse( $meta['mcp']['public'] );
	}
}