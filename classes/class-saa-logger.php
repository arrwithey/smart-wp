<?php
/**
 * Plugin logger.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores operational logs.
 */
final class SAA_Logger {

	/**
	 * Writes a log entry.
	 *
	 * @param string               $level Log level.
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Context.
	 * @return void
	 */
	public static function log( string $level, string $message, array $context = array() ): void {
		global $wpdb;

		$wpdb->insert(
			SAA_Database::table( 'logs' ),
			array(
				'level'      => sanitize_key( $level ),
				'message'    => sanitize_text_field( $message ),
				'context'    => wp_json_encode( $context ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s' )
		);
	}
}
