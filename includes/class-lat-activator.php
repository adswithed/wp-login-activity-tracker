<?php
/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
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
 * Fired during plugin activation.
 *
 * Handles activation tasks such as creating database tables,
 * setting default options, and scheduling cron jobs.
 *
 * @since 1.0.0
 */
class LAT_Activator {

	/**
	 * Activate the plugin.
	 *
	 * This method is called when the plugin is activated.
	 * It handles all activation tasks:
	 * - Checks minimum requirements
	 * - Creates database tables (via LAT_Database class in Module 2)
	 * - Sets default options
	 * - Flushes rewrite rules if needed
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function activate() {
		// Check minimum WordPress version.
		global $wp_version;
		if ( version_compare( $wp_version, LAT_MIN_WP_VERSION, '<' ) ) {
			deactivate_plugins( LAT_PLUGIN_BASENAME );
			wp_die(
				esc_html( sprintf(
					__( 'Login Activity Tracker requires WordPress version %s or higher. Please update WordPress.', 'login-activity-tracker' ),
					LAT_MIN_WP_VERSION
				) ),
				esc_html__( 'Plugin Activation Error', 'login-activity-tracker' ),
				array( 'back_link' => true )
			);
		}

		// Check minimum PHP version.
		if ( version_compare( PHP_VERSION, LAT_MIN_PHP_VERSION, '<' ) ) {
			deactivate_plugins( LAT_PLUGIN_BASENAME );
			wp_die(
				esc_html( sprintf(
					__( 'Login Activity Tracker requires PHP version %s or higher. Please update PHP.', 'login-activity-tracker' ),
					LAT_MIN_PHP_VERSION
				) ),
				esc_html__( 'Plugin Activation Error', 'login-activity-tracker' ),
				array( 'back_link' => true )
			);
		}

		// Store plugin version for future reference.
		update_option( 'lat_version', LAT_VERSION );

		// Load database class to create table.
		require_once LAT_PLUGIN_DIR . 'includes/class-lat-database.php';

		// Create database table.
		$table_created = LAT_Database::create_table();

		if ( ! $table_created ) {
			// Log error but don't block activation.
			error_log( 'Login Activity Tracker: Failed to create database table during activation.' );
		}

		// Flush rewrite rules if needed (for future REST API routes).
		flush_rewrite_rules();

		// Allow other plugins to hook into activation.
		do_action( 'lat_plugin_activated' );
	}
}


