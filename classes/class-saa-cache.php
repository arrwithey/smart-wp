<?php
/**
 * Cache helpers.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages plugin cache invalidation.
 */
final class SAA_Cache {

	/**
	 * Registers cache hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'saa_clear_cache', array( $this, 'clear' ) );
	}

	/**
	 * Clears plugin transients.
	 *
	 * @return void
	 */
	public function clear(): void {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_saa_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_saa_' ) . '%'
			)
		);
	}
}
