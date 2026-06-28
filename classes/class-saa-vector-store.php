<?php
/**
 * Local vector store.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores and searches indexed content chunks.
 */
final class SAA_Vector_Store {

	/**
	 * Upserts a content chunk.
	 *
	 * @param array<string, mixed> $chunk Chunk data.
	 * @return void
	 */
	public function upsert( array $chunk ): void {
		global $wpdb;

		$table = SAA_Database::table( 'chunks' );
		$hash  = hash( 'sha256', (string) $chunk['content'] );

		$wpdb->delete(
			$table,
			array(
				'source_id'    => (int) $chunk['source_id'],
				'source_type'  => (string) $chunk['source_type'],
				'content_hash' => $hash,
			),
			array( '%d', '%s', '%s' )
		);

		$wpdb->insert(
			$table,
			array(
				'source_id'    => (int) $chunk['source_id'],
				'source_type'  => sanitize_key( (string) $chunk['source_type'] ),
				'source_title' => sanitize_text_field( (string) $chunk['source_title'] ),
				'source_url'   => esc_url_raw( (string) $chunk['source_url'] ),
				'content'      => wp_kses_post( (string) $chunk['content'] ),
				'embedding'    => wp_json_encode( $chunk['embedding'] ?? array() ),
				'content_hash' => $hash,
				'updated_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Removes chunks for a source.
	 *
	 * @param int    $source_id Source ID.
	 * @param string $source_type Source type.
	 * @return void
	 */
	public function delete_source( int $source_id, string $source_type ): void {
		global $wpdb;

		$wpdb->delete(
			SAA_Database::table( 'chunks' ),
			array(
				'source_id'   => $source_id,
				'source_type' => sanitize_key( $source_type ),
			),
			array( '%d', '%s' )
		);
	}

	/**
	 * Performs hybrid keyword and vector search.
	 *
	 * @param string            $query User query.
	 * @param array<int, float> $query_embedding Query embedding.
	 * @param int               $limit Max results.
	 * @return array<int, array<string, mixed>>
	 */
	public function hybrid_search( string $query, array $query_embedding, int $limit = 6 ): array {
		global $wpdb;

		$table = SAA_Database::table( 'chunks' );
		$like  = '%' . $wpdb->esc_like( $query ) . '%';
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE content LIKE %s OR source_title LIKE %s ORDER BY updated_at DESC LIMIT 80",
				$like,
				$like
			),
			ARRAY_A
		);

		if ( empty( $rows ) ) {
			$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY updated_at DESC LIMIT 80", ARRAY_A );
		}

		foreach ( $rows as &$row ) {
			$embedding       = json_decode( (string) $row['embedding'], true );
			$vector_score    = is_array( $embedding ) ? $this->cosine_similarity( $query_embedding, $embedding ) : 0;
			$keyword_score   = false !== stripos( (string) $row['content'], $query ) ? 0.25 : 0;
			$row['score']    = $vector_score + $keyword_score;
			$row['content']  = wp_strip_all_tags( (string) $row['content'] );
			$row['source_url'] = esc_url_raw( (string) $row['source_url'] );
		}
		unset( $row );

		usort(
			$rows,
			static function ( array $a, array $b ): int {
				return (float) $b['score'] <=> (float) $a['score'];
			}
		);

		return array_slice( $rows, 0, $limit );
	}

	/**
	 * Calculates cosine similarity.
	 *
	 * @param array<int, float> $a First vector.
	 * @param array<int, float> $b Second vector.
	 * @return float
	 */
	private function cosine_similarity( array $a, array $b ): float {
		$dot = 0.0;
		$na  = 0.0;
		$nb  = 0.0;
		$len = min( count( $a ), count( $b ) );

		for ( $i = 0; $i < $len; $i++ ) {
			$dot += (float) $a[ $i ] * (float) $b[ $i ];
			$na  += (float) $a[ $i ] ** 2;
			$nb  += (float) $b[ $i ] ** 2;
		}

		if ( 0.0 === $na || 0.0 === $nb ) {
			return 0.0;
		}

		return $dot / ( sqrt( $na ) * sqrt( $nb ) );
	}
}
