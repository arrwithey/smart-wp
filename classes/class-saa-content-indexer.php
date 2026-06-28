<?php
/**
 * Site content indexer.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Indexes WordPress content for RAG.
 */
final class SAA_Content_Indexer {

	/**
	 * Registers indexing hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'save_post', array( $this, 'index_post' ), 20, 2 );
		add_action( 'before_delete_post', array( $this, 'delete_post' ) );
		add_action( 'saa_refresh_rag_index', array( $this, 'index_all' ) );

		if ( ! wp_next_scheduled( 'saa_refresh_rag_index' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'saa_refresh_rag_index' );
		}
	}

	/**
	 * Indexes all supported public content.
	 *
	 * @return int Number of indexed posts.
	 */
	public function index_all(): int {
		$count      = 0;
		$post_types = $this->post_types();

		foreach ( $post_types as $post_type ) {
			$query = new WP_Query(
				array(
					'post_type'      => $post_type,
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);

			foreach ( $query->posts as $post_id ) {
				$post = get_post( $post_id );
				if ( $post instanceof WP_Post ) {
					$this->index_post( $post_id, $post );
					$count++;
				}
			}
		}

		return $count;
	}

	/**
	 * Indexes a post when it changes.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post Post object.
	 * @return void
	 */
	public function index_post( int $post_id, WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || 'publish' !== $post->post_status ) {
			return;
		}

		if ( ! in_array( $post->post_type, $this->post_types(), true ) ) {
			return;
		}

		$store  = new SAA_Vector_Store();
		$client = new SAA_OpenAI_Client();
		$text   = $this->post_text( $post );

		if ( '' === $text ) {
			return;
		}

		$store->delete_source( $post_id, $post->post_type );

		foreach ( $this->split_text( $text ) as $chunk ) {
			$embedding = $client->embedding( $chunk );

			if ( is_wp_error( $embedding ) ) {
				SAA_Logger::log( 'warning', 'Content indexing skipped because embedding failed.', array( 'post_id' => $post_id ) );
				return;
			}

			$store->upsert(
				array(
					'source_id'    => $post_id,
					'source_type'  => $post->post_type,
					'source_title' => get_the_title( $post ),
					'source_url'   => get_permalink( $post ),
					'content'      => $chunk,
					'embedding'    => $embedding,
				)
			);
		}
	}

	/**
	 * Deletes indexed chunks for a removed post.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function delete_post( int $post_id ): void {
		$post = get_post( $post_id );

		if ( $post instanceof WP_Post ) {
			( new SAA_Vector_Store() )->delete_source( $post_id, $post->post_type );
		}
	}

	/**
	 * Returns indexable post types.
	 *
	 * @return array<int, string>
	 */
	private function post_types(): array {
		$post_types = SAA_Settings::get( 'indexed_post_types', array( 'page', 'post', 'product', 'saa_faq' ) );

		return array_values( array_filter( array_map( 'sanitize_key', (array) $post_types ) ) );
	}

	/**
	 * Extracts clean post text.
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	private function post_text( WP_Post $post ): string {
		$content = apply_filters( 'the_content', $post->post_content );
		$text    = wp_strip_all_tags( $post->post_title . "\n\n" . $post->post_excerpt . "\n\n" . $content );

		return trim( preg_replace( '/\s+/', ' ', $text ) ?? '' );
	}

	/**
	 * Splits text into embedding chunks.
	 *
	 * @param string $text Source text.
	 * @return array<int, string>
	 */
	private function split_text( string $text ): array {
		$chunks = array();
		$size   = 1800;
		$step   = 1500;
		$length = mb_strlen( $text );

		for ( $offset = 0; $offset < $length; $offset += $step ) {
			$chunk = trim( mb_substr( $text, $offset, $size ) );
			if ( '' !== $chunk ) {
				$chunks[] = $chunk;
			}
		}

		return $chunks;
	}
}
