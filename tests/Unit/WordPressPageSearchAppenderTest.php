<?php

declare(strict_types=1);

namespace WPAIL\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPAIL\Discovery\Search\WordPressPageSearchAppender;

class WordPressPageSearchAppenderTest extends TestCase {

	public function test_append_returns_structured_unchanged_when_limit_reached(): void {
		$structured = [
			[
				'title'   => 'A',
				'content' => 'B',
				'source'  => 'https://example.com',
				'score'   => 0.9,
				'type'    => 'faq',
			],
		];
		$appender = new WordPressPageSearchAppender();
		$result   = $appender->append( 'test', 1, $structured );
		$this->assertSame( $structured, $result );
	}
}