<?php
/**
 * Event logging class for Login Activity Tracker.
 *
 * Handles logging of all login-related events including successful logins,
 * failed login attempts, and logout events.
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
 * Event logger class.
 *
 * Records login, logout, and failed login events to the database.
 * Parses user agent and IP address information.
 *
 * @since 1.0.0
 */
class LAT_Logger {

	/**
	 * Record a login activity event.
	 *
	 * Logs an event to the database with all available information.
	 * This method should be called from WordPress action hooks.
	 *
	 * @since 1.0.0
	 * @param int|null    $user_id       User ID (null for failed logins).
	 * @param string      $username      Username (required).
	 * @param string      $event_type    Event type: 'login_success', 'login_failed', or 'logout'.
	 * @param string|null $ip_address    IP address (if null, will be detected).
	 * @param string|null $user_agent    User agent string (if null, will be detected).
	 * @param array       $additional_data Additional data to include in log entry.
	 * @return int|false Log entry ID on success, false on failure.
	 */
	public static function record_event( $user_id, string $username, string $event_type, $ip_address = null, $user_agent = null, $additional_data = array() ) {
		// Validate required parameters.
		if ( empty( $username ) || empty( $event_type ) ) {
			return false;
		}

		// Validate event type.
		$valid_event_types = array( 'login_success', 'login_failed', 'logout' );
		if ( ! in_array( $event_type, $valid_event_types, true ) ) {
			return false;
		}

		// Get IP address if not provided.
		if ( null === $ip_address ) {
			$ip_address = lat_get_user_ip();
		}

		// Get user agent if not provided.
		if ( null === $user_agent ) {
			$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
		}

		// Sanitize username.
		$username = sanitize_user( $username, true );

		// Parse user agent to extract browser, OS, and device type.
		$parsed_ua = lat_parse_user_agent( $user_agent );

		// Prepare log data array with base fields.
		$log_data = array(
			'user_id'    => is_numeric( $user_id ) ? (int) $user_id : null,
			'username'   => $username,
			'event_type' => $event_type,
			'ip_address' => sanitize_text_field( $ip_address ),
			'user_agent' => sanitize_textarea_field( $user_agent ),
		);

		// Add parsed user agent data.
		if ( ! empty( $parsed_ua['browser'] ) ) {
			$log_data['browser'] = sanitize_text_field( $parsed_ua['browser'] );
		}
		if ( ! empty( $parsed_ua['operating_system'] ) ) {
			$log_data['operating_system'] = sanitize_text_field( $parsed_ua['operating_system'] );
		}
		if ( ! empty( $parsed_ua['device_type'] ) ) {
			$log_data['device_type'] = sanitize_text_field( $parsed_ua['device_type'] );
		}

		// Merge additional data if provided.
		if ( ! empty( $additional_data ) && is_array( $additional_data ) ) {
			$log_data = array_merge( $log_data, $additional_data );
		}

		// Detect new device and IP flags for successful logins.
		if ( 'login_success' === $event_type && ! empty( $user_id ) ) {
			$log_data['is_new_device'] = self::is_new_device( $user_id, $user_agent );
			$log_data['is_new_ip'] = self::is_new_ip( $user_id, $ip_address );
		} else {
			// Default to false for failed logins and logouts.
			$log_data['is_new_device'] = false;
			$log_data['is_new_ip'] = false;
		}

		// Sanitize all log data using helper function.
		$log_data = lat_sanitize_log_data( $log_data );

		// Allow filtering of log data before insertion.
		$log_data = apply_filters( 'lat_before_log_event', $log_data, $user_id, $username, $event_type );

		// Insert log entry into database.
		// Use try/catch to ensure logging doesn't break the login process.
		try {
			$log_id = LAT_Database::insert_log( $log_data );

			// Fire action after successful log insertion.
			if ( false !== $log_id ) {
				do_action( 'lat_after_log_event', $log_id, $log_data );
			}

			return $log_id;
		} catch ( Exception $e ) {
			// Log error but don't break the login process.
			error_log( sprintf(
				'Login Activity Tracker: Failed to log event - %s',
				$e->getMessage()
			) );

			return false;
		}
	}

	/**
	 * Log a successful login event.
	 *
	 * Convenience method for logging successful logins.
	 * Should be called from the wp_login hook.
	 *
	 * @since 1.0.0
	 * @param string   $user_login User login name.
	 * @param WP_User  $user       User object.
	 * @return int|false Log entry ID on success, false on failure.
	 */
	public static function log_login_success( string $user_login, $user ) {
		$user_id = isset( $user->ID ) ? (int) $user->ID : null;

		return self::record_event(
			$user_id,
			$user_login,
			'login_success',
			null,
			null,
			array()
		);
	}

	/**
	 * Log a failed login attempt.
	 *
	 * Convenience method for logging failed login attempts.
	 * Should be called from the wp_login_failed hook.
	 *
	 * @since 1.0.0
	 * @param string $username Username used in the failed attempt.
	 * @return int|false Log entry ID on success, false on failure.
	 */
	public static function log_login_failed( string $username ) {
		return self::record_event(
			null,
			$username,
			'login_failed',
			null,
			null,
			array()
		);
	}

	/**
	 * Log a logout event.
	 *
	 * Convenience method for logging logout events.
	 * Should be called from the wp_logout hook.
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return int|false Log entry ID on success, false on failure.
	 */
	public static function log_logout( int $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}

		return self::record_event(
			$user_id,
			$user->user_login,
			'logout',
			null,
			null,
			array()
		);
	}

	/**
	 * Check if this is a new device for the user.
	 *
	 * Compares the current user agent with previous successful login logs
	 * for this user to determine if this is a new device.
	 *
	 * @since 1.0.0
	 * @param int    $user_id    User ID.
	 * @param string $user_agent Current user agent string.
	 * @return bool True if this is a new device, false otherwise.
	 */
	private static function is_new_device( $user_id, $user_agent ) {
		if ( empty( $user_id ) || empty( $user_agent ) ) {
			return false;
		}

		// Get previous successful logins for this user.
		$previous_logs = LAT_Database::get_logs(
			array(
				'user_id'    => $user_id,
				'event_type' => 'login_success',
				'per_page'   => 100, // Check last 100 logins.
				'orderby'    => 'created_at',
				'order'      => 'DESC',
			)
		);

		// If no previous logs, this is a new device.
		if ( empty( $previous_logs ) ) {
			return true;
		}

		// Check if this user agent has been seen before.
		foreach ( $previous_logs as $log ) {
			if ( isset( $log['user_agent'] ) && $log['user_agent'] === $user_agent ) {
				return false; // Device has been seen before.
			}
		}

		// User agent not found in previous logs, this is a new device.
		return true;
	}

	/**
	 * Check if this is a new IP address for the user.
	 *
	 * Compares the current IP address with previous successful login logs
	 * for this user to determine if this is a new IP.
	 *
	 * @since 1.0.0
	 * @param int    $user_id    User ID.
	 * @param string $ip_address Current IP address.
	 * @return bool True if this is a new IP, false otherwise.
	 */
	private static function is_new_ip( $user_id, $ip_address ) {
		if ( empty( $user_id ) || empty( $ip_address ) ) {
			return false;
		}

		// Get previous successful logins for this user.
		$previous_logs = LAT_Database::get_logs(
			array(
				'user_id'    => $user_id,
				'event_type' => 'login_success',
				'per_page'   => 100, // Check last 100 logins.
				'orderby'    => 'created_at',
				'order'      => 'DESC',
			)
		);

		// If no previous logs, this is a new IP.
		if ( empty( $previous_logs ) ) {
			return true;
		}

		// Check if this IP has been seen before.
		foreach ( $previous_logs as $log ) {
			if ( isset( $log['ip_address'] ) && $log['ip_address'] === $ip_address ) {
				return false; // IP has been seen before.
			}
		}

		// IP not found in previous logs, this is a new IP.
		return true;
	}
}


