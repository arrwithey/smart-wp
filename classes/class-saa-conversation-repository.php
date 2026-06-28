<?php
/**
 * Conversation persistence.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores and retrieves chat conversations.
 */
final class SAA_Conversation_Repository {

	/**
	 * Returns or creates a conversation ID.
	 *
	 * @param string $session_id Session ID.
	 * @return int
	 */
	public function find_or_create( string $session_id ): int {
		global $wpdb;

		$table = SAA_Database::table( 'conversations' );
		$id    = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE session_id = %s LIMIT 1", $session_id )
		);

		if ( $id > 0 ) {
			$wpdb->update( $table, array( 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
			return $id;
		}

		$wpdb->insert(
			$table,
			array(
				'session_id' => sanitize_text_field( $session_id ),
				'user_id'    => get_current_user_id(),
				'created_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s' )
		);

		SAA_Analytics::increment( 'conversations' );

		return (int) $wpdb->insert_id;
	}

	/**
	 * Adds a message.
	 *
	 * @param int    $conversation_id Conversation ID.
	 * @param string $role Message role.
	 * @param string $message Message text.
	 * @param int    $tokens Token count.
	 * @param float  $cost Estimated cost.
	 * @param int    $latency_ms Latency in milliseconds.
	 * @return void
	 */
	public function add_message( int $conversation_id, string $role, string $message, int $tokens = 0, float $cost = 0, int $latency_ms = 0 ): void {
		global $wpdb;

		$wpdb->insert(
			SAA_Database::table( 'messages' ),
			array(
				'conversation_id' => $conversation_id,
				'role'            => sanitize_key( $role ),
				'message'         => wp_kses_post( $message ),
				'tokens'          => $tokens,
				'cost'            => $cost,
				'latency_ms'      => $latency_ms,
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%d', '%f', '%d', '%s' )
		);
	}

	/**
	 * Returns recent messages for context.
	 *
	 * @param int $conversation_id Conversation ID.
	 * @return array<int, array<string, string>>
	 */
	public function recent_messages( int $conversation_id ): array {
		global $wpdb;

		$table = SAA_Database::table( 'messages' );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT role, message FROM {$table} WHERE conversation_id = %d AND role IN ('user','assistant') ORDER BY id DESC LIMIT 8",
				$conversation_id
			),
			ARRAY_A
		);

		$messages = array_reverse( $rows );

		return array_map(
			static function ( array $row ): array {
				return array(
					'role'    => sanitize_key( $row['role'] ),
					'content' => wp_strip_all_tags( (string) $row['message'] ),
				);
			},
			$messages
		);
	}
}
