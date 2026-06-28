<?php
/**
 * Security helpers.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides nonce, validation, and rate limiting helpers.
 */
final class SAA_Security {

	/**
	 * AJAX nonce action.
	 */
	public const NONCE_ACTION = 'saa_chat_nonce';

	/**
	 * Validates an AJAX nonce.
	 *
	 * @return void
	 */
	public static function verify_ajax_nonce(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );
	}

	/**
	 * Sanitizes a chat message.
	 *
	 * @param string $message Raw message.
	 * @return string
	 */
	public static function sanitize_message( string $message ): string {
		$message = wp_strip_all_tags( $message );
		$message = trim( preg_replace( '/\s+/', ' ', $message ) ?? '' );

		return mb_substr( $message, 0, 4000 );
	}

	/**
	 * Applies a simple per-IP rate limit.
	 *
	 * @return bool
	 */
	public static function passes_rate_limit(): bool {
		$limit = max( 1, (int) SAA_Settings::get( 'rate_limit_per_min', 20 ) );
		$ip    = self::client_ip();
		$key   = 'saa_rate_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return false;
		}

		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );

		return true;
	}

	/**
	 * Returns a best-effort client IP address.
	 *
	 * @return string
	 */
	private static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}
}
