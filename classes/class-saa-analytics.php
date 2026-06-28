<?php
/**
 * Analytics tracking.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tracks assistant usage metrics.
 */
final class SAA_Analytics {

	/**
	 * Increments a metric.
	 *
	 * @param string $key Metric key.
	 * @param float  $value Metric amount.
	 * @return void
	 */
	public static function increment( string $key, float $value = 1 ): void {
		global $wpdb;

		$wpdb->insert(
			SAA_Database::table( 'analytics' ),
			array(
				'metric_key'   => sanitize_key( $key ),
				'metric_value' => $value,
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%s', '%f', '%s' )
		);
	}

	/**
	 * Returns dashboard summary metrics.
	 *
	 * @return array<string, float>
	 */
	public static function summary(): array {
		global $wpdb;

		$table = SAA_Database::table( 'analytics' );
		$rows  = $wpdb->get_results( "SELECT metric_key, SUM(metric_value) AS total FROM {$table} GROUP BY metric_key", ARRAY_A );
		$data  = array();

		foreach ( $rows as $row ) {
			$data[ $row['metric_key'] ] = (float) $row['total'];
		}

		return $data;
	}
}
