<?php
/**
 * Optional WP site search results below structured AI Layer hits.
 *
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

class WordPressPageSearchAppender {

	/**
	 * @param list<array{title: string, content: string, source: string, score: float, type: string}> $structured
	 * @return list<array{title: string, content: string, source: string, score: float, type: string}>
	 */
	public function append( string $query, int $limit, array $structured ): array {
		if ( ! AgentSearchSettings::includes_wp_pages() || $limit <= 0 ) {
			return $structured;
		}

		$remaining = $limit - count( $structured );
		if ( $remaining <= 0 ) {
			return $structured;
		}

		$pages = $this->fetch_posts( $query, $remaining );
		if ( empty( $pages ) ) {
			return $structured;
		}

		$score = $this->starting_score( $structured );
		foreach ( $pages as $post ) {
			$structured[] = [
				'title'   => $post['title'],
				'content' => $post['content'],
				'source'  => $post['url'],
				'score'   => round( max( 0.05, $score ), 2 ),
				'type'    => $post['type'],
			];
			$score -= 0.04;
		}

		return $structured;
	}

	/**
	 * @return list<array{title: string, content: string, url: string, type: string}>
	 */
	private function fetch_posts( string $query, int $count ): array {
		$q = new \WP_Query(
			[
				's'                   => $query,
				'post_type'           => [ 'post', 'page' ],
				'post_status'         => 'publish',
				'posts_per_page'      => $count,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			]
		);

		$out = [];
		foreach ( $q->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$out[] = [
				'title'   => get_the_title( $post ),
				'content' => $this->excerpt( $post ),
				'url'     => (string) get_permalink( $post ),
				'type'    => 'page' === $post->post_type ? 'page' : 'post',
			];
		}

		return $out;
	}

	private function excerpt( \WP_Post $post ): string {
		$text = $post->post_excerpt;
		if ( '' === trim( $text ) ) {
			$text = $post->post_content;
		}
		$text = wp_strip_all_tags( $text );
		$text = preg_replace( '/\s+/', ' ', $text ) ?? $text;

		return trim( wp_trim_words( $text, 45, '…' ) );
	}

	/**
	 * @param list<array{title: string, content: string, source: string, score: float, type: string}> $structured
	 */
	private function starting_score( array $structured ): float {
		if ( empty( $structured ) ) {
			return 0.4;
		}

		$min = min( array_column( $structured, 'score' ) );

		return max( 0.05, $min - 0.08 );
	}
}