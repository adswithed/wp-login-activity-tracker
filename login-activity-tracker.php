<?php
/**
 * Plugin Name: Login Activity Tracker
 * Plugin URI: https://example.com/login-activity-tracker
 * Description: Track and monitor all user login-related activities including successful logins, failed attempts, and logouts. Provides a comprehensive admin dashboard to view, filter, search, and export login activity logs.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: login-activity-tracker
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 *
 * @package Login_Activity_Tracker
 * @since 1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Current plugin version.
 */
define( 'LAT_VERSION', '1.0.0' );

/**
 * Minimum WordPress version required.
 */
define( 'LAT_MIN_WP_VERSION', '5.8' );

/**
 * Minimum PHP version required.
 */
define( 'LAT_MIN_PHP_VERSION', '7.4' );

/**
 * Plugin directory path.
 */
define( 'LAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'LAT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'LAT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Check minimum WordPress and PHP versions before activation.
 *
 * @since 1.0.0
 * @return bool True if versions are compatible, false otherwise.
 */
function lat_check_requirements() {
	global $wp_version;

	// Check WordPress version.
	if ( version_compare( $wp_version, LAT_MIN_WP_VERSION, '<' ) ) {
		add_action( 'admin_notices', function() {
			printf(
				'<div class="error"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'Login Activity Tracker:', 'login-activity-tracker' ),
				esc_html( sprintf(
					__( 'requires WordPress version %s or higher. Please update WordPress.', 'login-activity-tracker' ),
					LAT_MIN_WP_VERSION
				) )
			);
		} );
		return false;
	}

	// Check PHP version.
	if ( version_compare( PHP_VERSION, LAT_MIN_PHP_VERSION, '<' ) ) {
		add_action( 'admin_notices', function() {
			printf(
				'<div class="error"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'Login Activity Tracker:', 'login-activity-tracker' ),
				esc_html( sprintf(
					__( 'requires PHP version %s or higher. Please update PHP.', 'login-activity-tracker' ),
					LAT_MIN_PHP_VERSION
				) )
			);
		} );
		return false;
	}

	return true;
}

/**
 * Load plugin files.
 *
 * @since 1.0.0
 * @return void
 */
function lat_load_plugin() {
	// Check requirements first.
	if ( ! lat_check_requirements() ) {
		return;
	}

	// Load activator class.
	require_once LAT_PLUGIN_DIR . 'includes/class-lat-activator.php';

	// Load deactivator class.
	require_once LAT_PLUGIN_DIR . 'includes/class-lat-deactivator.php';

	// Register activation hook.
	register_activation_hook( __FILE__, array( 'LAT_Activator', 'activate' ) );

	// Register deactivation hook.
	register_deactivation_hook( __FILE__, array( 'LAT_Deactivator', 'deactivate' ) );

	// Load plugin files after WordPress is fully loaded.
	add_action( 'plugins_loaded', 'lat_init_plugin', 10 );
}

/**
 * Initialize the plugin.
 *
 * Loads all necessary classes and hooks into WordPress events.
 *
 * @since 1.0.0
 * @return void
 */
function lat_init_plugin() {
	// Load textdomain for translations.
	load_plugin_textdomain(
		'login-activity-tracker',
		false,
		dirname( LAT_PLUGIN_BASENAME ) . '/languages'
	);

	// Load helper functions.
	require_once LAT_PLUGIN_DIR . 'includes/helpers.php';

	// Load database class.
	require_once LAT_PLUGIN_DIR . 'includes/class-lat-database.php';

	// Run migration to add missing columns if needed.
	if ( LAT_Database::table_exists() ) {
		LAT_Database::maybe_add_missing_columns();
	}

	// Load logger class.
	require_once LAT_PLUGIN_DIR . 'includes/class-lat-logger.php';

	// Load admin class if in admin area.
	if ( is_admin() ) {
		require_once LAT_PLUGIN_DIR . 'includes/class-lat-admin.php';
		LAT_Admin::init();
	}

	// Hook into WordPress login events.
	lat_setup_event_hooks();
}

/**
 * Setup WordPress login event hooks.
 *
 * Hooks into wp_login, wp_logout, and wp_login_failed
 * to log all login-related activities.
 *
 * @since 1.0.0
 * @return void
 */
function lat_setup_event_hooks() {
	// Hook into successful login.
	add_action( 'wp_login', 'lat_log_successful_login', 10, 2 );

	// Hook into failed login attempt.
	add_action( 'wp_login_failed', 'lat_log_failed_login', 10, 1 );

	// Hook into logout.
	add_action( 'wp_logout', 'lat_log_logout', 10, 0 );
}

/**
 * Log successful login event.
 *
 * Called from the wp_login action hook.
 *
 * @since 1.0.0
 * @param string  $user_login User login name.
 * @param WP_User $user       User object.
 * @return void
 */
function lat_log_successful_login( string $user_login, $user ) {
	// Use try/catch to ensure logging doesn't break the login process.
	try {
		LAT_Logger::log_login_success( $user_login, $user );
	} catch ( Exception $e ) {
		// Log error but don't break login.
		error_log( sprintf(
			'Login Activity Tracker: Failed to log successful login - %s',
			$e->getMessage()
		) );
	}
}

/**
 * Log failed login attempt.
 *
 * Called from the wp_login_failed action hook.
 *
 * @since 1.0.0
 * @param string $username Username used in the failed attempt.
 * @return void
 */
function lat_log_failed_login( string $username ) {
	// Use try/catch to ensure logging doesn't break the login process.
	try {
		LAT_Logger::log_login_failed( $username );
	} catch ( Exception $e ) {
		// Log error but don't break login.
		error_log( sprintf(
			'Login Activity Tracker: Failed to log failed login - %s',
			$e->getMessage()
		) );
	}
}

/**
 * Log logout event.
 *
 * Called from the wp_logout action hook.
 * Note: wp_logout doesn't pass user_id, so we get it from the current user.
 *
 * @since 1.0.0
 * @return void
 */
function lat_log_logout() {
	// Get current user ID before logout completes.
	$user_id = get_current_user_id();

	// Use try/catch to ensure logging doesn't break the logout process.
	try {
		if ( $user_id > 0 ) {
			LAT_Logger::log_logout( $user_id );
		}
	} catch ( Exception $e ) {
		// Log error but don't break logout.
		error_log( sprintf(
			'Login Activity Tracker: Failed to log logout - %s',
			$e->getMessage()
		) );
	}
}

// Load the plugin.
lat_load_plugin();


