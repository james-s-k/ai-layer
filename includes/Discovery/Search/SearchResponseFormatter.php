<?php
/**
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class SearchResponseFormatter {

	/**
	 * @param list<array{title: string, content: string, source: string, score: float, type: string}> $results
	 */
	public function to_json( string $query, array $results ): array {
		return [
			'query'   => $query,
			'results' => $results,
		];
	}

	/**
	 * @param list<array{title: string, content: string, source: string, score: float, type: string}> $results
	 */
	public function to_markdown( string $query, array $results, string $manifest_url ): string {
		if ( '' === trim( $query ) ) {
			return $this->usage_markdown();
		}

		$lines   = [];
		$lines[] = '# ' . sprintf(
			/* translators: %s: search query */
			__( 'Results for "%s"', 'ai-layer' ),
			$query
		);
		$lines[] = '';

		if ( empty( $results ) ) {
			$lines[] = __( 'No matching approved entries were found for this question.', 'ai-layer' );
			$lines[] = '';
			$lines[] = __( 'Try the AI Layer manifest for available endpoints:', 'ai-layer' );
			$lines[] = $manifest_url;
			return implode( "\n", $lines );
		}

		foreach ( $results as $row ) {
			$lines[] = '## ' . $row['title'];
			if ( $this->body_differs_from_title( $row['title'], $row['content'] ) ) {
				$lines[] = $row['content'];
			}
			$lines[] = '';
			$lines[] = 'Source: ' . $row['source'];
			$lines[] = sprintf( 'Score: %s', (string) $row['score'] );
			$lines[] = 'Type: ' . $row['type'];
			$lines[] = '';
		}

		return rtrim( implode( "\n", $lines ) ) . "\n";
	}

	private function body_differs_from_title( string $title, string $content ): bool {
		return $this->normalise_result_text( $title ) !== $this->normalise_result_text( $content );
	}

	private function normalise_result_text( string $text ): string {
		$text = wp_strip_all_tags( $text );
		$text = preg_replace( '/\s+/u', ' ', $text ) ?? $text;

		return trim( $text );
	}

	public function usage_markdown(): string {
		$advertised = AgentSearchSettings::advertised_search_url();
		$rest       = AgentSearchSettings::rest_url();

		$lines   = [];
		$lines[] = '# ' . __( 'Agent search', 'ai-layer' );
		$lines[] = '';
		$lines[] = __( 'Provide a question using the `q` query parameter (GET) or a JSON/plain body (POST / QUERY).', 'ai-layer' );
		$lines[] = '';
		$lines[] = 'GET ' . $advertised . '?q=your+question';
		if ( $advertised !== $rest ) {
			$lines[] = 'GET ' . $rest . '?q=your+question';
		}
		$lines[] = '';

		return implode( "\n", $lines ) . "\n";
	}
}