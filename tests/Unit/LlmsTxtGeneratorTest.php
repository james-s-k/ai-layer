<?php

declare(strict_types=1);

namespace WPAIL\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPAIL\LLMsTxt\Generator;

class LlmsTxtGeneratorTest extends TestCase {

	public function test_generated_file_has_h1_and_links(): void {
		if ( ! function_exists( 'get_bloginfo' ) ) {
			$this->markTestSkipped( 'WordPress not loaded.' );
		}

		$text = ( new Generator() )->generate();

		$this->assertMatchesRegularExpression( '/^# .+/m', $text );
		$this->assertStringContainsString( 'http', $text );
		$this->assertStringContainsString( '## AI Layer Structured Endpoints', $text );
		$this->assertGreaterThan( 120, strlen( $text ) );
	}
}