<?php
/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @package Login_Activity_Tracker
 * @subpackage Includes
 * @since 1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Fired during plugin deactivation.
 *
 * Handles deactivation tasks such as clearing scheduled cron jobs,
 * cleaning up temporary data, and flushing rewrite rules.
 *
 * Note: This does NOT delete database tables or options.
 * Those are handled in uninstall.php (Module 9).
 *
 * @since 1.0.0
 */
class LAT_Deactivator {

	/**
	 * Deactivate the plugin.
	 *
	 * This method is called when the plugin is deactivated.
	 * It handles all deactivation tasks:
	 * - Clears scheduled cron jobs (if any)
	 * - Clears transients and caches
	 * - Flushes rewrite rules
	 * - Allows other plugins to hook into deactivation
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function deactivate() {
		// Clear any scheduled cron jobs.
		// Example: wp_clear_scheduled_hook( 'lat_daily_cleanup' );
		// This will be implemented in later modules if needed.

		// Clear plugin-specific transients.
		lat_clear_transients();

		// Flush rewrite rules to remove REST API routes.
		flush_rewrite_rules();

		// Allow other plugins to hook into deactivation.
		do_action( 'lat_plugin_deactivated' );
	}
}

/**
 * Clear all plugin-related transients.
 *
 * Helper function to clear transients created by the plugin.
 * This function will be expanded in later modules as transients are added.
 *
 * @since 1.0.0
 * @return void
 */
function lat_clear_transients() {
	global $wpdb;

	// Delete all transients that start with 'lat_'.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} 
			WHERE option_name LIKE %s 
			OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_lat_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_lat_' ) . '%'
		)
	);
}



