<?php
/**
 * Database table management.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates and names plugin database tables.
 */
final class SAA_Database {

	/** Current DB schema version. */
	public const SCHEMA_VERSION = '2.0.0';

	/**
	 * Returns a plugin table name.
	 *
	 * @param string $name Logical table name.
	 * @return string
	 */
	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'saa_' . sanitize_key( $name );
	}

	/**
	 * Creates or upgrades plugin tables.
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		/* ── chunks (RAG index) ── */
		dbDelta( "CREATE TABLE " . self::table( 'chunks' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			source_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			source_type VARCHAR(40) NOT NULL DEFAULT '',
			source_title TEXT NULL,
			source_url TEXT NULL,
			content LONGTEXT NOT NULL,
			embedding LONGTEXT NULL,
			content_hash CHAR(64) NOT NULL DEFAULT '',
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY source_lookup (source_id, source_type),
			KEY content_hash (content_hash)
		) {$charset_collate};" );

		/* ── conversations ── */
		dbDelta( "CREATE TABLE " . self::table( 'conversations' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			session_id VARCHAR(100) NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			rating TINYINT UNSIGNED NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY session_id (session_id),
			KEY user_id (user_id)
		) {$charset_collate};" );

		/* ── messages ── */
		dbDelta( "CREATE TABLE " . self::table( 'messages' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			conversation_id BIGINT UNSIGNED NOT NULL,
			role VARCHAR(20) NOT NULL,
			message LONGTEXT NOT NULL,
			tokens INT UNSIGNED NOT NULL DEFAULT 0,
			cost DECIMAL(12,6) NOT NULL DEFAULT 0,
			latency_ms INT UNSIGNED NOT NULL DEFAULT 0,
			is_direct_answer TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY conversation_id (conversation_id),
			KEY role (role)
		) {$charset_collate};" );

		/* ── direct_answers (admin-defined Q&A – bypass OpenAI) ── */
		dbDelta( "CREATE TABLE " . self::table( 'direct_answers' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			question TEXT NOT NULL,
			answer LONGTEXT NOT NULL,
			keywords TEXT NULL COMMENT 'Comma-separated trigger keywords',
			match_threshold DECIMAL(4,2) NOT NULL DEFAULT 0.40,
			hit_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'active',
			sort_order INT NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY sort_order (sort_order),
			FULLTEXT KEY fts_question (question)
		) {$charset_collate};" );

		/* ── logs ── */
		dbDelta( "CREATE TABLE " . self::table( 'logs' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			level VARCHAR(20) NOT NULL,
			message TEXT NOT NULL,
			context LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY level (level),
			KEY created_at (created_at)
		) {$charset_collate};" );

		/* ── analytics ── */
		dbDelta( "CREATE TABLE " . self::table( 'analytics' ) . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			metric_key VARCHAR(80) NOT NULL,
			metric_value DECIMAL(14,4) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY metric_key (metric_key),
			KEY created_at (created_at)
		) {$charset_collate};" );

		update_option( 'saa_schema_version', self::SCHEMA_VERSION );
	}
}
