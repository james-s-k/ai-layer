<?php
/**
 * Maps AnswerEngine output to an NLWeb-style JSON envelope (mode=list).
 *
 * @package WPAIL\Discovery\Nlweb
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Nlweb;

class NlwebResponseMapper {

	/**
	 * @param array<string, mixed> $engine_data
	 * @return array<string, mixed>
	 */
	public function map( string $query, string $query_id, array $engine_data ): array {
		$short = (string) ( $engine_data['answer_short'] ?? '' );
		$long  = (string) ( $engine_data['answer_long'] ?? '' );
		$desc  = $short !== '' ? $short : $long;

		$results   = [];
		$results[] = [
			'name'           => mb_substr( $desc, 0, 120 ) ?: $query,
			'url'            => home_url( '/' ),
			'site'           => wp_parse_url( home_url(), PHP_URL_HOST ),
			'score'          => $this->confidence_score( (string) ( $engine_data['confidence'] ?? 'medium' ) ),
			'description'    => $desc,
			'schema_object'  => [
				'@type'       => 'Answer',
				'text'        => $desc,
				'description' => $long ?: $short,
			],
		];

		foreach ( (array) ( $engine_data['source_faqs'] ?? [] ) as $faq ) {
			if ( ! is_array( $faq ) ) {
				continue;
			}
			$results[] = $this->item_from_summary( $faq, 'FAQPage', 'question' );
		}

		foreach ( (array) ( $engine_data['services'] ?? [] ) as $service ) {
			if ( is_array( $service ) ) {
				$results[] = $this->item_from_summary( $service, 'Service', 'name' );
			}
		}

		return [
			'query_id' => $query_id,
			'query'    => $query,
			'mode'     => 'list',
			'results'  => array_values( $results ),
		];
	}

	private function confidence_score( string $confidence ): float {
		return match ( $confidence ) {
			'high'   => 0.95,
			'low'    => 0.55,
			default  => 0.75,
		};
	}

	/**
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	private function item_from_summary( array $row, string $schema_type, string $name_key ): array {
		$name = (string) ( $row[ $name_key ] ?? $row['name'] ?? '' );
		$url  = ! empty( $row['url'] ) ? (string) $row['url'] : home_url( '/' );

		return [
			'name'          => $name ?: $schema_type,
			'url'           => $url,
			'site'          => wp_parse_url( home_url(), PHP_URL_HOST ),
			'description'   => (string) ( $row['short_summary'] ?? $row['short_answer'] ?? $name ),
			'schema_object' => array_merge( [ '@type' => $schema_type ], $row ),
		];
	}
}