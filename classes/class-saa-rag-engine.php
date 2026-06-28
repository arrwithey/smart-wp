<?php
/**
 * Retrieval Augmented Generation engine.
 *
 * Pipeline:
 *  1. Check admin-defined direct answers → serve instantly if matched.
 *  2. Embed user question → hybrid search chunks.
 *  3. Build prompt with context → call OpenAI.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SAA_RAG_Engine
 */
final class SAA_RAG_Engine {

	/** @var SAA_OpenAI_Client */
	private SAA_OpenAI_Client $client;

	/** @var SAA_Vector_Store */
	private SAA_Vector_Store $store;

	public function __construct() {
		$this->client = new SAA_OpenAI_Client();
		$this->store  = new SAA_Vector_Store();
	}

	/**
	 * Answer a user question.
	 *
	 * @param string                            $question User question.
	 * @param array<int, array<string, string>> $history  Recent conversation history.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function answer( string $question, array $history = array() ): array|\WP_Error {

		// ── Step 1: Check direct answers (zero API cost) ──────────────
		$direct = SAA_Direct_Answers::find( $question );
		if ( null !== $direct ) {
			return array(
				'answer'        => $direct,
				'sources'       => array(),
				'usage'         => array( 'total_tokens' => 0 ),
				'latency_ms'    => 0,
				'is_direct'     => true,
			);
		}

		// ── Step 2: Vector search ─────────────────────────────────────
		$started_at = microtime( true );
		$embedding  = $this->client->embedding( $question );

		if ( is_wp_error( $embedding ) ) {
			return $embedding;
		}

		$chunks  = $this->store->hybrid_search(
			$question,
			$embedding,
			(int) SAA_Settings::get( 'context_chunks', 6 )
		);

		$context = $this->format_context( $chunks );

		// ── Step 3: Build messages array ──────────────────────────────
		$locale   = get_locale();
		$lang_hint = str_starts_with( $locale, 'ar' ) ? ' أجب دائماً باللغة العربية.' : '';

		$messages = array_merge(
			array(
				array(
					'role'    => 'system',
					'content' => (string) SAA_Settings::get( 'system_prompt', '' )
						. $lang_hint
						. "\n\nWebsite context:\n" . $context,
				),
			),
			array_slice( $history, -8 ),
			array(
				array(
					'role'    => 'user',
					'content' => $question,
				),
			)
		);

		// ── Step 4: Call OpenAI ───────────────────────────────────────
		$response = $this->client->chat( $messages );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$answer     = $response['choices'][0]['message']['content'] ?? '';
		$usage      = $response['usage'] ?? array();
		$latency_ms = (int) round( ( microtime( true ) - $started_at ) * 1000 );

		SAA_Analytics::increment( 'messages' );
		SAA_Analytics::increment( 'openai_tokens', (float) ( $usage['total_tokens'] ?? 0 ) );
		SAA_Analytics::increment( 'latency_ms_total', $latency_ms );

		return array(
			'answer'     => wp_kses_post( (string) $answer ),
			'sources'    => $this->sources_from_chunks( $chunks ),
			'usage'      => $usage,
			'latency_ms' => $latency_ms,
			'is_direct'  => false,
		);
	}

	/**
	 * Format retrieved chunks as model context.
	 *
	 * @param array<int, array<string, mixed>> $chunks
	 * @return string
	 */
	private function format_context( array $chunks ): string {
		$parts = array();

		foreach ( $chunks as $chunk ) {
			$parts[] = sprintf(
				"Title: %s\nURL: %s\nContent: %s",
				(string) $chunk['source_title'],
				(string) $chunk['source_url'],
				mb_substr( (string) $chunk['content'], 0, 1600 )
			);
		}

		return implode( "\n\n---\n\n", $parts );
	}

	/**
	 * Extract unique source metadata from chunks.
	 *
	 * @param array<int, array<string, mixed>> $chunks
	 * @return array<int, array<string, string>>
	 */
	private function sources_from_chunks( array $chunks ): array {
		$sources = array();

		foreach ( $chunks as $chunk ) {
			$url = (string) $chunk['source_url'];
			if ( '' === $url ) {
				continue;
			}
			$sources[ md5( $url ) ] = array(
				'title' => sanitize_text_field( (string) $chunk['source_title'] ),
				'url'   => esc_url_raw( $url ),
			);
		}

		return array_values( $sources );
	}
}
