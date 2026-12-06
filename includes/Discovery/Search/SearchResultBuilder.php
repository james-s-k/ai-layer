<?php
/**
 * Builds ranked search results from published AI Layer entities.
 *
 * @package WPAIL\Discovery\Search
 */

declare(strict_types=1);

namespace WPAIL\Discovery\Search;

use WPAIL\Discovery\KnowledgePage;
use WPAIL\Models\ActionModel;
use WPAIL\Models\AnswerModel;
use WPAIL\Models\FaqModel;
use WPAIL\Models\LocationModel;
use WPAIL\Models\ProofModel;
use WPAIL\Models\ServiceModel;
use WPAIL\Repositories\ActionRepository;
use WPAIL\Repositories\AnswerRepository;
use WPAIL\Repositories\FaqRepository;
use WPAIL\Repositories\LocationRepository;
use WPAIL\Repositories\ProofRepository;
use WPAIL\Repositories\ServiceRepository;
use WPAIL\Support\AnswerEngine;

class SearchResultBuilder {

	/**
	 * @return list<array{title: string, content: string, source: string, score: float, type: string, raw_score: int}>
	 */
	public function build( string $query, int $limit ): array {
		$query = trim( $query );
		if ( '' === $query ) {
			return [];
		}

		$engine = new AnswerEngine();
		$terms  = $engine->tokenise_query( $query );
		if ( empty( $terms ) ) {
			$terms = array_values( array_filter( preg_split( '/\s+/', strtolower( $query ) ) ?: [] ) );
		}

		$candidates = [];

		$manual = ( new AnswerRepository() )->find_by_query( $query );
		if ( $manual instanceof AnswerModel ) {
			$candidates[] = $this->candidate_from_answer( $manual, 1000, $query );
		}

		$faq_repo = new FaqRepository();
		foreach ( $faq_repo->find_by_terms( $terms ) as $i => $faq ) {
			$candidates[] = $this->candidate_from_faq( $faq, max( 1, 500 - $i ) );
		}

		$service_repo = new ServiceRepository();
		foreach ( $service_repo->find_by_terms( $terms ) as $i => $service ) {
			$candidates[] = $this->candidate_from_service( $service, max( 1, 400 - $i ) );
		}

		$location_repo = new LocationRepository();
		$seen_locations = [];
		foreach ( $terms as $term ) {
			foreach ( $location_repo->find_by_term( $term ) as $location ) {
				if ( isset( $seen_locations[ $location->id ] ) ) {
					continue;
				}
				$seen_locations[ $location->id ] = true;
				$candidates[] = $this->candidate_from_location( $location, 350 );
			}
		}

		$proof_repo = new ProofRepository();
		foreach ( $proof_repo->get_all() as $proof ) {
			$score = $this->score_text_fields( $terms, $proof->headline, $proof->content );
			if ( $score > 0 ) {
				$candidates[] = $this->candidate_from_proof( $proof, $score );
			}
		}

		$action_repo = new ActionRepository();
		foreach ( $action_repo->get_all() as $action ) {
			$score = $this->score_text_fields( $terms, $action->label, $action->description );
			if ( $score > 0 ) {
				$candidates[] = $this->candidate_from_action( $action, $score );
			}
		}

		if ( empty( $candidates ) ) {
			$assembled = $engine->query( $query );
			if ( is_array( $assembled ) ) {
				$candidates = array_merge( $candidates, $this->candidates_from_engine( $assembled ) );
			}
		}

		$candidates = $this->dedupe( $candidates );
		usort( $candidates, static fn( array $a, array $b ): int => $b['raw_score'] <=> $a['raw_score'] );

		$top_raw = $candidates[0]['raw_score'] ?? 1;
		$top_raw = max( 1, $top_raw );

		$out = [];
		foreach ( array_slice( $candidates, 0, $limit ) as $row ) {
			$row['score'] = round( min( 0.99, 0.55 + ( $row['raw_score'] / $top_raw ) * 0.44 ), 2 );
			unset( $row['raw_score'] );
			$out[] = $row;
		}

		return ( new WordPressPageSearchAppender() )->append( $query, $limit, $out );
	}

	/**
	 * @param array<string, mixed> $assembled
	 * @return list<array{title: string, content: string, source: string, score: float, type: string, raw_score: int}>
	 */
	private function candidates_from_engine( array $assembled ): array {
		$out = [];
		$short = (string) ( $assembled['answer_short'] ?? '' );
		if ( '' !== $short ) {
			$out[] = [
				'title'     => __( 'Answer', 'ai-layer' ),
				'content'   => $short,
				'source'    => home_url( '/ai-layer' ),
				'score'     => 0.0,
				'type'      => 'answer',
				'raw_score' => 300,
			];
		}

		foreach ( (array) ( $assembled['source_faqs'] ?? [] ) as $faq ) {
			if ( ! is_array( $faq ) ) {
				continue;
			}
			$id = (int) ( $faq['id'] ?? 0 );
			$model = ( new FaqRepository() )->find_public_by_id( $id );
			if ( $model ) {
				$out[] = $this->candidate_from_faq( $model, 280 );
			}
		}

		foreach ( (array) ( $assembled['services'] ?? [] ) as $service ) {
			if ( ! is_array( $service ) ) {
				continue;
			}
			$id = (int) ( $service['id'] ?? 0 );
			$model = ( new ServiceRepository() )->find_by_id( $id );
			if ( $model ) {
				$out[] = $this->candidate_from_service( $model, 260 );
			}
		}

		return $out;
	}

	/**
	 * @param list<array{title: string, content: string, source: string, score: float, type: string, raw_score: int}> $candidates
	 * @return list<array{title: string, content: string, source: string, score: float, type: string, raw_score: int}>
	 */
	private function dedupe( array $candidates ): array {
		$seen = [];
		$out  = [];
		foreach ( $candidates as $row ) {
			$key = $row['type'] . ':' . md5( $row['title'] . $row['source'] );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$out[]        = $row;
		}
		return $out;
	}

	/** @param array<string> $terms */
	private function score_text_fields( array $terms, string ...$fields ): int {
		$score = 0;
		$hay   = strtolower( implode( ' ', $fields ) );
		foreach ( $terms as $term ) {
			if ( str_contains( $hay, strtolower( $term ) ) ) {
				$score += 5;
			}
		}
		return $score;
	}

	/** @return array{title: string, content: string, source: string, score: float, type: string, raw_score: int} */
	private function candidate_from_faq( FaqModel $faq, int $raw_score ): array {
		return [
			'title'     => $faq->question,
			'content'   => $faq->short_answer ?: $faq->long_answer,
			'source'    => $this->entity_url( 'faq', (string) $faq->id, '' ),
			'score'     => 0.0,
			'type'      => 'faq',
			'raw_score' => $raw_score,
		];
	}

	/** @return array{title: string, content: string, source: string, score: float, type: string, raw_score: int} */
	private function candidate_from_service( ServiceModel $service, int $raw_score ): array {
		return [
			'title'     => $service->name,
			'content'   => $service->short_summary ?: $service->long_summary,
			'source'    => $this->entity_url( 'service', $service->slug, $service->linked_page_url ),
			'score'     => 0.0,
			'type'      => 'service',
			'raw_score' => $raw_score,
		];
	}

	/** @return array{title: string, content: string, source: string, score: float, type: string, raw_score: int} */
	private function candidate_from_location( LocationModel $location, int $raw_score ): array {
		$content = $location->summary ?: $location->name;
		return [
			'title'     => $location->name,
			'content'   => $content,
			'source'    => $this->entity_url( 'location', $location->slug, $location->linked_page_url ),
			'score'     => 0.0,
			'type'      => 'location',
			'raw_score' => $raw_score,
		];
	}

	/** @return array{title: string, content: string, source: string, score: float, type: string, raw_score: int} */
	private function candidate_from_proof( ProofModel $proof, int $raw_score ): array {
		return [
			'title'     => $proof->headline ?: $proof->proof_type,
			'content'   => $proof->content ?: $proof->headline,
			'source'    => $this->entity_url( 'proof', (string) $proof->id, '' ),
			'score'     => 0.0,
			'type'      => 'proof',
			'raw_score' => $raw_score,
		];
	}

	/** @return array{title: string, content: string, source: string, score: float, type: string, raw_score: int} */
	private function candidate_from_action( ActionModel $action, int $raw_score ): array {
		$content = $action->description ?: $action->label;
		if ( $action->url ) {
			$content .= ' ' . $action->url;
		}
		return [
			'title'     => $action->label,
			'content'   => trim( $content ),
			'source'    => $this->entity_url( 'action', (string) $action->id, $action->url ),
			'score'     => 0.0,
			'type'      => 'action',
			'raw_score' => $raw_score,
		];
	}

	/** @return array{title: string, content: string, source: string, score: float, type: string, raw_score: int} */
	private function candidate_from_answer( AnswerModel $answer, int $raw_score, string $matched_query = '' ): array {
		$content = trim( $answer->short_answer );
		if ( '' === $content ) {
			$content = trim( $answer->long_answer );
		}

		return [
			'title'     => $this->answer_result_title( $answer, $matched_query ),
			'content'   => $content,
			'source'    => $this->entity_url( 'answer', (string) ( $answer->post_id ?? 0 ), '' ),
			'score'     => 0.0,
			'type'      => 'answer',
			'raw_score' => $raw_score,
		];
	}

	private function answer_result_title( AnswerModel $answer, string $matched_query ): string {
		$query = trim( $matched_query );
		if ( '' !== $query ) {
			return $query;
		}

		foreach ( $answer->query_patterns as $pattern ) {
			$pattern = trim( (string) $pattern );
			if ( '' !== $pattern ) {
				return $pattern;
			}
		}

		$short = trim( $answer->short_answer );
		if ( '' === $short ) {
			return __( 'Answer', 'ai-layer' );
		}

		if ( mb_strlen( $short ) > 80 ) {
			return mb_substr( $short, 0, 77 ) . '...';
		}

		return $short;
	}

	private function entity_url( string $type, string $slug_or_id, string $linked_page ): string {
		if ( '' !== $linked_page && filter_var( $linked_page, FILTER_VALIDATE_URL ) ) {
			return $linked_page;
		}

		$base = KnowledgePage::is_enabled() ? KnowledgePage::html_url() : home_url( '/ai-layer' );
		$fragment = $type . '-' . $slug_or_id;

		return $base . '#' . $fragment;
	}
}