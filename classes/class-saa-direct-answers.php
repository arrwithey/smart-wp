<?php
/**
 * Direct Answers Manager
 *
 * Allows admins to define Q&A pairs that are served instantly
 * WITHOUT calling OpenAI — saving cost and response time.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SAA_Direct_Answers
 *
 * Matching algorithm:
 *  1. Check admin-defined keywords (exact word match) → high priority.
 *  2. Calculate word-overlap similarity between user question and stored question.
 *  3. Return the best match if score ≥ configured threshold.
 */
final class SAA_Direct_Answers {

	/** DB table name helper. */
	private static function table(): string {
		return SAA_Database::table( 'direct_answers' );
	}

	// =========================================================
	// Public API
	// =========================================================

	/**
	 * Try to find a direct answer for a user message.
	 * Returns null if no match found or feature is disabled.
	 *
	 * @param string $user_message The user's raw message.
	 * @return string|null The answer text or null.
	 */
	public static function find( string $user_message ): ?string {
		if ( ! (bool) SAA_Settings::get( 'enable_direct_answers', true ) ) {
			return null;
		}

		$threshold = (float) SAA_Settings::get( 'direct_answer_threshold', 0.40 );
		$entries   = self::get_active();

		if ( empty( $entries ) ) {
			return null;
		}

		$user_tokens = self::tokenize( $user_message );
		$best_score  = 0.0;
		$best_answer = null;
		$best_id     = 0;

		foreach ( $entries as $entry ) {
			$score = self::score( $user_message, $user_tokens, $entry );
			if ( $score > $best_score ) {
				$best_score  = $score;
				$best_answer = $entry['answer'];
				$best_id     = (int) $entry['id'];
			}
		}

		if ( $best_score >= $threshold && null !== $best_answer ) {
			self::increment_hits( $best_id );
			SAA_Logger::log( 'info', 'Direct answer served.', array( 'id' => $best_id, 'score' => $best_score ) );
			return $best_answer;
		}

		return null;
	}

	// =========================================================
	// CRUD
	// =========================================================

	/**
	 * Get all active direct answers (cached).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_active(): array {
		$cache_key = 'saa_direct_answers_active';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$rows = $wpdb->get_results(
			"SELECT * FROM " . self::table() . " WHERE status = 'active' ORDER BY sort_order ASC, id ASC",
			ARRAY_A
		);

		$result = is_array( $rows ) ? $rows : array();
		set_transient( $cache_key, $result, 300 );
		return $result;
	}

	/**
	 * Get all direct answers (for admin listing).
	 *
	 * @param int $page     Page number (1-based).
	 * @param int $per_page Items per page.
	 * @return array{items: array<array<string,mixed>>, total: int}
	 */
	public static function get_all( int $page = 1, int $per_page = 20 ): array {
		global $wpdb;
		$offset = ( $page - 1 ) * $per_page;
		$table  = self::table();

		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} ORDER BY sort_order ASC, id ASC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			),
			ARRAY_A
		);

		return array( 'items' => is_array( $items ) ? $items : array(), 'total' => $total );
	}

	/**
	 * Get a single direct answer by ID.
	 *
	 * @param int $id Entry ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_by_id( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM " . self::table() . " WHERE id = %d", $id ),
			ARRAY_A
		);
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Insert or update a direct answer.
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return int|false Saved ID or false on error.
	 */
	public static function save( array $data ): int|false {
		global $wpdb;
		$table = self::table();
		$now   = current_time( 'mysql' );

		$row = array(
			'question'        => sanitize_textarea_field( wp_unslash( $data['question'] ?? '' ) ),
			'answer'          => wp_kses_post( wp_unslash( $data['answer'] ?? '' ) ),
			'keywords'        => sanitize_text_field( wp_unslash( $data['keywords'] ?? '' ) ),
			'match_threshold' => min( 1.0, max( 0.0, (float) ( $data['match_threshold'] ?? 0.40 ) ) ),
			'status'          => in_array( $data['status'] ?? 'active', array( 'active', 'inactive' ), true ) ? $data['status'] : 'active',
			'sort_order'      => (int) ( $data['sort_order'] ?? 0 ),
			'updated_at'      => $now,
		);

		$formats = array( '%s', '%s', '%s', '%f', '%s', '%d', '%s' );

		$id = (int) ( $data['id'] ?? 0 );
		if ( $id > 0 ) {
			$result = $wpdb->update( $table, $row, array( 'id' => $id ), $formats, array( '%d' ) );
		} else {
			$row['created_at'] = $now;
			$row['hit_count']  = 0;
			$formats[]         = '%s';
			$formats[]         = '%d';
			$result = $wpdb->insert( $table, $row, $formats );
			$id     = (int) $wpdb->insert_id;
		}

		// Bust cache.
		delete_transient( 'saa_direct_answers_active' );

		return false !== $result ? $id : false;
	}

	/**
	 * Delete a direct answer.
	 *
	 * @param int $id Entry ID.
	 * @return bool
	 */
	public static function delete( int $id ): bool {
		global $wpdb;
		$result = $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) );
		delete_transient( 'saa_direct_answers_active' );
		return (bool) $result;
	}

	// =========================================================
	// Matching Engine
	// =========================================================

	/**
	 * Calculate similarity score between user message and an entry.
	 *
	 * @param string               $user_msg    The user message.
	 * @param array<string>        $user_tokens Tokenized user message.
	 * @param array<string, mixed> $entry       DB row.
	 * @return float Score 0–1.
	 */
	private static function score( string $user_msg, array $user_tokens, array $entry ): float {
		$scores = array();

		// 1. Keyword match (highest weight).
		$keywords = array_filter( array_map( 'trim', explode( ',', strtolower( $entry['keywords'] ?? '' ) ) ) );
		if ( ! empty( $keywords ) ) {
			$user_lower = mb_strtolower( $user_msg );
			$hits       = 0;
			foreach ( $keywords as $kw ) {
				if ( '' !== $kw && str_contains( $user_lower, $kw ) ) {
					$hits++;
				}
			}
			if ( $hits > 0 ) {
				$scores[] = min( 1.0, $hits / count( $keywords ) ) * 0.95; // Keywords are near-definitive.
			}
		}

		// 2. Word-overlap Jaccard similarity.
		$q_tokens    = self::tokenize( (string) $entry['question'] );
		$intersection = count( array_intersect( $user_tokens, $q_tokens ) );
		$union        = count( array_unique( array_merge( $user_tokens, $q_tokens ) ) );
		if ( $union > 0 ) {
			$scores[] = $intersection / $union;
		}

		return empty( $scores ) ? 0.0 : max( $scores );
	}

	/**
	 * Tokenize text: lowercase, strip punctuation, split on whitespace.
	 *
	 * @param string $text Input text.
	 * @return array<string> Array of unique word tokens.
	 */
	private static function tokenize( string $text ): array {
		$text   = mb_strtolower( $text );
		$text   = preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $text ) ?? $text;
		$words  = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) ?: array();

		// Remove common Arabic/English stop words.
		$stop = array(
			// Arabic.
			'ما', 'هل', 'كيف', 'أين', 'متى', 'من', 'في', 'عن', 'على', 'هذا', 'هذه', 'هي', 'هو',
			'انا', 'نحن', 'انت', 'لي', 'لك', 'لهم', 'كان', 'يكون', 'اريد', 'ابي', 'اريد',
			// English.
			'a', 'an', 'the', 'is', 'are', 'was', 'were', 'i', 'you', 'we', 'what', 'how',
			'where', 'when', 'who', 'do', 'can', 'could', 'would', 'should', 'please', 'want',
		);

		return array_values( array_unique( array_diff( $words, $stop ) ) );
	}

	/**
	 * Increment hit counter for a direct answer.
	 *
	 * @param int $id Entry ID.
	 * @return void
	 */
	private static function increment_hits( int $id ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare(
			"UPDATE " . self::table() . " SET hit_count = hit_count + 1 WHERE id = %d",
			$id
		) );
		SAA_Analytics::increment( 'direct_answers_served' );
	}
}
