<?php

declare(strict_types=1);

namespace WPAIL\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPAIL\Discovery\Search\SearchResponseFormatter;

class SearchResponseFormatterTest extends TestCase {

	public function test_markdown_includes_result_blocks(): void {
		$formatter = new SearchResponseFormatter();
		$md        = $formatter->to_markdown(
			'test query',
			[
				[
					'title'   => 'SEO',
					'content' => 'We offer SEO.',
					'source'  => 'https://example.com/#service-seo',
					'score'   => 0.9,
					'type'    => 'service',
				],
			],
			'https://example.com/wp-json/ai-layer/v1/manifest'
		);

		$this->assertStringContainsString( 'Results for "test query"', $md );
		$this->assertStringContainsString( '## SEO', $md );
		$this->assertStringContainsString( 'Score: 0.9', $md );
		$this->assertStringContainsString( 'Type: service', $md );
	}

	public function test_markdown_omits_body_when_same_as_title(): void {
		$formatter = new SearchResponseFormatter();
		$md        = $formatter->to_markdown(
			'do you offer seo',
			[
				[
					'title'   => 'do you offer seo',
					'content' => 'Yes we do!',
					'source'  => 'https://example.com/#answer-1',
					'score'   => 0.99,
					'type'    => 'answer',
				],
				[
					'title'   => 'Yes we do!',
					'content' => 'Yes we do!',
					'source'  => 'https://example.com/#answer-2',
					'score'   => 0.5,
					'type'    => 'answer',
				],
			],
			'https://example.com/manifest'
		);

		$this->assertStringContainsString( "## do you offer seo\nYes we do!\n", $md );
		$this->assertStringContainsString( "## Yes we do!\n\nSource:", $md );
		$this->assertStringNotContainsString( "## Yes we do!\nYes we do!\n", $md );
	}
}