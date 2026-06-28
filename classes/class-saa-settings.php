<?php
/**
 * Settings storage and sanitization.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Centralizes plugin options with full Arabic / RTL support.
 */
final class SAA_Settings {

	/** Option key. */
	public const OPTION_KEY = 'saa_settings';

	/**
	 * Returns default settings (language-aware).
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		$is_arabic = self::is_arabic_locale();

		return array(
			/* ── Identity ── */
			'assistant_name'       => $is_arabic ? 'المساعد الذكي' : 'Smart Assistant',
			'assistant_logo'       => '',
			'assistant_avatar'     => '',

			/* ── Branding ── */
			'brand_primary'        => '#2563eb',
			'brand_secondary'      => '#10b981',

			/* ── Widget ── */
			'widget_position'      => $is_arabic ? 'left' : 'right',
			'default_theme'        => 'light',
			'enable_dark_mode'     => true,
			'widget_enabled'       => true,

			/* ── OpenAI ── */
			'openai_api_key'       => '',
			'chat_model'           => 'gpt-4o-mini',
			'embedding_model'      => 'text-embedding-3-small',
			'temperature'          => 0.3,
			'max_tokens'           => 700,
			'top_p'                => 1,

			/* ── Prompt ── */
			'system_prompt'        => $is_arabic
				? 'أنت مساعد ذكي مفيد. أجب على الأسئلة باستخدام محتوى الموقع المرفق. إذا لم تجد الإجابة في السياق، أخبر المستخدم بذلك بأدب واقترح التواصل مع فريق الدعم.'
				: 'You are a helpful assistant. Answer using the provided website context. If the answer is not in the context, say so politely and suggest contacting support.',

			/* ── RAG ── */
			'context_chunks'       => 6,
			'indexed_post_types'   => array( 'page', 'post', 'product', 'saa_faq', 'saa_knowledge' ),

			/* ── Direct Answers ── */
			'enable_direct_answers'     => true,
			'direct_answer_threshold'   => 0.40, // Minimum similarity score.

			/* ── Suggested Questions ── */
			'suggested_questions'  => $is_arabic
				? "ما هي الخدمات التي تقدمونها؟\nكيف يمكنني التواصل معكم؟\nما هي أوقات العمل لديكم؟"
				: "What services do you provide?\nHow can I contact you?\nWhat are your working hours?",

			/* ── Contact / Social ── */
			'whatsapp_number'      => '',
			'google_maps_url'      => '',
			'social_links'         => '',

			/* ── Security ── */
			'rate_limit_per_min'   => 20,

			/* ── Cache ── */
			'cache_ttl'            => 300,

			/* ── Misc ── */
			'enable_file_upload'   => false,
		);
	}

	/** @return bool True if WordPress locale is Arabic. */
	public static function is_arabic_locale(): bool {
		$locale = get_locale();
		return str_starts_with( $locale, 'ar' );
	}

	/**
	 * Adds default options if missing.
	 *
	 * @return void
	 */
	public static function add_defaults(): void {
		if ( false === get_option( self::OPTION_KEY, false ) ) {
			add_option( self::OPTION_KEY, self::defaults() );
		}
	}

	/**
	 * Returns all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Returns a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( string $key, mixed $default = null ): mixed {
		return self::all()[ $key ] ?? $default;
	}

	/**
	 * Saves sanitized settings.
	 *
	 * @param array<string, mixed> $input Raw settings.
	 * @return void
	 */
	public static function save( array $input ): void {
		update_option( self::OPTION_KEY, self::sanitize( $input ) );
	}

	/**
	 * Sanitizes settings array.
	 *
	 * @param array<string, mixed> $input Raw settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input ): array {
		$output = self::all();

		// Text fields.
		foreach ( array( 'assistant_name', 'chat_model', 'embedding_model', 'widget_position', 'default_theme', 'whatsapp_number' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$output[ $f ] = sanitize_text_field( wp_unslash( $input[ $f ] ) );
			}
		}

		// URL fields.
		foreach ( array( 'assistant_logo', 'assistant_avatar', 'google_maps_url' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$output[ $f ] = esc_url_raw( wp_unslash( $input[ $f ] ) );
			}
		}

		// Color fields.
		foreach ( array( 'brand_primary', 'brand_secondary' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$color = sanitize_hex_color( wp_unslash( $input[ $f ] ) );
				if ( $color ) {
					$output[ $f ] = $color;
				}
			}
		}

		// Float fields.
		foreach ( array( 'temperature', 'top_p', 'direct_answer_threshold' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$output[ $f ] = max( 0, min( 2, (float) wp_unslash( $input[ $f ] ) ) );
			}
		}

		// Int fields.
		foreach ( array( 'max_tokens', 'context_chunks', 'rate_limit_per_min', 'cache_ttl' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$output[ $f ] = absint( wp_unslash( $input[ $f ] ) );
			}
		}

		// Textarea fields.
		foreach ( array( 'system_prompt', 'suggested_questions', 'social_links' ) as $f ) {
			if ( isset( $input[ $f ] ) ) {
				$output[ $f ] = sanitize_textarea_field( wp_unslash( $input[ $f ] ) );
			}
		}

		// API key (only update if non-empty).
		if ( ! empty( $input['openai_api_key'] ) ) {
			$output['openai_api_key'] = sanitize_text_field( wp_unslash( $input['openai_api_key'] ) );
		}

		// Boolean fields.
		foreach ( array( 'enable_dark_mode', 'enable_file_upload', 'widget_enabled', 'enable_direct_answers' ) as $f ) {
			$output[ $f ] = ! empty( $input[ $f ] );
		}

		// Array fields.
		if ( isset( $input['indexed_post_types'] ) && is_array( $input['indexed_post_types'] ) ) {
			$output['indexed_post_types'] = array_values( array_map( 'sanitize_key', wp_unslash( $input['indexed_post_types'] ) ) );
		}

		return $output;
	}
}
