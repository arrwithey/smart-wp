<?php
/**
 * OpenAI API client.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles OpenAI API requests.
 */
final class SAA_OpenAI_Client {

	/**
	 * API base URL.
	 */
	private const API_BASE = 'https://api.openai.com/v1/';

	/**
	 * Sends a chat completion request.
	 *
	 * @param array<int, array<string, string>> $messages Chat messages.
	 * @return array<string, mixed>|WP_Error
	 */
	public function chat( array $messages ): array|WP_Error {
		return $this->request(
			'chat/completions',
			array(
				'model'       => (string) SAA_Settings::get( 'chat_model', 'gpt-4.1-mini' ),
				'messages'    => $messages,
				'temperature' => (float) SAA_Settings::get( 'temperature', 0.3 ),
				'max_tokens'  => (int) SAA_Settings::get( 'max_tokens', 700 ),
				'top_p'       => (float) SAA_Settings::get( 'top_p', 1 ),
			)
		);
	}

	/**
	 * Creates an embedding for text.
	 *
	 * @param string $text Text to embed.
	 * @return array<int, float>|WP_Error
	 */
	public function embedding( string $text ): array|WP_Error {
		$response = $this->request(
			'embeddings',
			array(
				'model' => (string) SAA_Settings::get( 'embedding_model', 'text-embedding-3-small' ),
				'input' => mb_substr( $text, 0, 8000 ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		return $response['data'][0]['embedding'] ?? new WP_Error( 'saa_embedding_missing', __( 'OpenAI embedding response was empty.', 'smart-ai-assistant' ) );
	}

	/**
	 * Sends a request to OpenAI.
	 *
	 * @param string               $endpoint API endpoint.
	 * @param array<string, mixed> $body Request body.
	 * @return array<string, mixed>|WP_Error
	 */
	private function request( string $endpoint, array $body ): array|WP_Error {
		$api_key = (string) SAA_Settings::get( 'openai_api_key', '' );

		if ( '' === $api_key ) {
			return new WP_Error( 'saa_missing_api_key', __( 'OpenAI API key is missing.', 'smart-ai-assistant' ) );
		}

		$response = wp_remote_post(
			self::API_BASE . ltrim( $endpoint, '/' ),
			array(
				'timeout' => 45,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			SAA_Logger::log( 'error', 'OpenAI request failed.', array( 'error' => $response->get_error_message() ) );
			return $response;
		}

		$status = wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 > $status || 299 < $status || ! is_array( $data ) ) {
			SAA_Logger::log( 'error', 'OpenAI returned an invalid response.', array( 'status' => $status, 'body' => $data ) );
			return new WP_Error( 'saa_openai_error', __( 'OpenAI request failed.', 'smart-ai-assistant' ) );
		}

		return $data;
	}
}
