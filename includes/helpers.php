<?php
/**
 * Helper functions for Login Activity Tracker.
 *
 * Contains utility functions for IP detection, user agent parsing,
 * and other common operations.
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
 * Get the user's IP address.
 *
 * Attempts to get the real IP address of the user, taking into account
 * proxies, load balancers, and CDNs.
 *
 * @since 1.0.0
 * @return string IP address or '0.0.0.0' if not detectable.
 */
function lat_get_user_ip() {
	$ip_address = '0.0.0.0';

	// Check for IP address in various server headers.
	$ip_headers = array(
		'HTTP_CF_CONNECTING_IP',     // Cloudflare
		'HTTP_X_REAL_IP',            // Nginx proxy
		'HTTP_X_FORWARDED_FOR',      // Proxy/Load balancer
		'HTTP_CLIENT_IP',            // Proxy
		'REMOTE_ADDR',               // Direct connection (fallback)
	);

	foreach ( $ip_headers as $header ) {
		if ( isset( $_SERVER[ $header ] ) && ! empty( $_SERVER[ $header ] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );

			// Handle comma-separated IPs (X-Forwarded-For can contain multiple).
			if ( strpos( $ip, ',' ) !== false ) {
				$ip = trim( explode( ',', $ip )[0] );
			}

			// Validate IP address.
			if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				$ip_address = $ip;
				break;
			} elseif ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				// Accept private/reserved ranges as fallback.
				$ip_address = $ip;
				break;
			}
		}
	}

	// Final fallback to REMOTE_ADDR.
	if ( '0.0.0.0' === $ip_address && isset( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip_address = $ip;
		}
	}

	return apply_filters( 'lat_user_ip_address', $ip_address );
}

/**
 * Parse user agent string to extract browser, OS, and device type.
 *
 * Parses the user agent string to determine browser, operating system,
 * and device type (mobile, tablet, desktop).
 *
 * @since 1.0.0
 * @param string $user_agent User agent string. Defaults to $_SERVER['HTTP_USER_AGENT'].
 * @return array Associative array with keys: 'browser', 'operating_system', 'device_type'.
 */
function lat_parse_user_agent( $user_agent = '' ) {
	// Default to empty values.
	$parsed = array(
		'browser'          => '',
		'operating_system' => '',
		'device_type'      => '',
	);

	// Get user agent if not provided.
	if ( empty( $user_agent ) ) {
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
	}

	// Return empty if no user agent.
	if ( empty( $user_agent ) ) {
		return $parsed;
	}

	// Detect device type first.
	$device_type = 'desktop';
	if ( preg_match( '/mobile|android|iphone|ipod|blackberry|iemobile|opera mini/i', $user_agent ) ) {
		$device_type = 'mobile';
	} elseif ( preg_match( '/tablet|ipad|playbook|silk|kindle/i', $user_agent ) ) {
		$device_type = 'tablet';
	}
	$parsed['device_type'] = $device_type;

	// Detect browser.
	$browser = 'Unknown';
	if ( preg_match( '/MSIE|Trident/i', $user_agent ) ) {
		$browser = 'Internet Explorer';
	} elseif ( preg_match( '/Edge/i', $user_agent ) ) {
		$browser = 'Microsoft Edge';
	} elseif ( preg_match( '/Chrome/i', $user_agent ) ) {
		$browser = 'Chrome';
	} elseif ( preg_match( '/Safari/i', $user_agent ) && ! preg_match( '/Chrome/i', $user_agent ) ) {
		$browser = 'Safari';
	} elseif ( preg_match( '/Firefox/i', $user_agent ) ) {
		$browser = 'Firefox';
	} elseif ( preg_match( '/Opera|OPR/i', $user_agent ) ) {
		$browser = 'Opera';
	} elseif ( preg_match( '/Brave/i', $user_agent ) ) {
		$browser = 'Brave';
	}
	$parsed['browser'] = $browser;

	// Detect operating system.
	$os = 'Unknown';
	if ( preg_match( '/Windows NT 10.0/i', $user_agent ) ) {
		$os = 'Windows 10/11';
	} elseif ( preg_match( '/Windows NT 6.3/i', $user_agent ) ) {
		$os = 'Windows 8.1';
	} elseif ( preg_match( '/Windows NT 6.2/i', $user_agent ) ) {
		$os = 'Windows 8';
	} elseif ( preg_match( '/Windows NT 6.1/i', $user_agent ) ) {
		$os = 'Windows 7';
	} elseif ( preg_match( '/Windows NT 6.0/i', $user_agent ) ) {
		$os = 'Windows Vista';
	} elseif ( preg_match( '/Windows NT 5.1/i', $user_agent ) ) {
		$os = 'Windows XP';
	} elseif ( preg_match( '/Windows/i', $user_agent ) ) {
		$os = 'Windows';
	} elseif ( preg_match( '/Mac OS X/i', $user_agent ) ) {
		$os = 'macOS';
	} elseif ( preg_match( '/Linux/i', $user_agent ) ) {
		$os = 'Linux';
	} elseif ( preg_match( '/Android/i', $user_agent ) ) {
		$os = 'Android';
	} elseif ( preg_match( '/iPhone|iPad|iPod/i', $user_agent ) ) {
		$os = 'iOS';
	} elseif ( preg_match( '/Unix/i', $user_agent ) ) {
		$os = 'Unix';
	}
	$parsed['operating_system'] = $os;

	/**
	 * Filter parsed user agent data.
	 *
	 * @since 1.0.0
	 * @param array  $parsed     Parsed user agent data.
	 * @param string $user_agent Original user agent string.
	 */
	return apply_filters( 'lat_parsed_user_agent', $parsed, $user_agent );
}

/**
 * Format date for display.
 *
 * Formats a date string using WordPress date format settings.
 *
 * @since 1.0.0
 * @param string $date     Date string in MySQL format (YYYY-MM-DD HH:MM:SS).
 * @param string $format   Date format. Defaults to WordPress date and time format.
 * @param bool   $relative Whether to show relative time (e.g., "2 hours ago").
 * @return string Formatted date string.
 */
function lat_format_date( $date, $format = '', $relative = false ) {
	// Validate date string.
	if ( empty( $date ) ) {
		return '';
	}

	// Use WordPress date format if not specified.
	if ( empty( $format ) ) {
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
	}

	// Convert to timestamp.
	$timestamp = strtotime( $date );

	// Return empty if invalid date.
	if ( false === $timestamp ) {
		return '';
	}

	// Show relative time if requested and date is recent.
	if ( $relative ) {
		$time_diff = current_time( 'timestamp' ) - $timestamp;

		// Show relative time for dates within 24 hours.
		if ( $time_diff < DAY_IN_SECONDS && $time_diff >= 0 ) {
			return human_time_diff( $timestamp, current_time( 'timestamp' ) ) . ' ' . __( 'ago', 'login-activity-tracker' );
		}
	}

	// Format date using WordPress timezone.
	return date_i18n( $format, $timestamp );
}

/**
 * Validate event type.
 *
 * Ensures the event type is one of the allowed values.
 *
 * @since 1.0.0
 * @param string $event_type Event type to validate.
 * @return string Valid event type or 'login_failed' as default.
 */
function lat_validate_event_type( $event_type ) {
	$allowed_types = array( 'login_success', 'login_failed', 'logout' );

	// Sanitize input.
	$event_type = sanitize_text_field( $event_type );

	// Return validated type or default.
	if ( in_array( $event_type, $allowed_types, true ) ) {
		return $event_type;
	}

	// Default to login_failed if invalid.
	return 'login_failed';
}

/**
 * Sanitize log data before insertion.
 *
 * Sanitizes all fields in the log data array according to their expected types.
 *
 * @since 1.0.0
 * @param array $data Associative array of log data to sanitize.
 * @return array Sanitized data array.
 */
function lat_sanitize_log_data( $data ) {
	// Ensure data is an array.
	if ( ! is_array( $data ) ) {
		return array();
	}

	$sanitized = array();

	// Sanitize user_id (must be integer or null).
	if ( isset( $data['user_id'] ) ) {
		$sanitized['user_id'] = ( null === $data['user_id'] || '' === $data['user_id'] ) ? null : absint( $data['user_id'] );
	}

	// Sanitize username (text field, max 100 chars).
	if ( isset( $data['username'] ) ) {
		$sanitized['username'] = sanitize_text_field( substr( $data['username'], 0, 100 ) );
	}

	// Sanitize event_type (must be valid enum value).
	if ( isset( $data['event_type'] ) ) {
		$sanitized['event_type'] = lat_validate_event_type( $data['event_type'] );
	}

	// Sanitize ip_address (text field, max 100 chars).
	if ( isset( $data['ip_address'] ) ) {
		$sanitized['ip_address'] = sanitize_text_field( substr( $data['ip_address'], 0, 100 ) );
	}

	// Sanitize user_agent (text field, no length limit but use wp_kses).
	if ( isset( $data['user_agent'] ) ) {
		$sanitized['user_agent'] = sanitize_textarea_field( $data['user_agent'] );
	}

	// Sanitize device_type (text field, max 50 chars).
	if ( isset( $data['device_type'] ) ) {
		$sanitized['device_type'] = sanitize_text_field( substr( $data['device_type'], 0, 50 ) );
	}

	// Sanitize browser (text field, max 100 chars).
	if ( isset( $data['browser'] ) ) {
		$sanitized['browser'] = sanitize_text_field( substr( $data['browser'], 0, 100 ) );
	}

	// Sanitize operating_system (text field, max 100 chars).
	if ( isset( $data['operating_system'] ) ) {
		$sanitized['operating_system'] = sanitize_text_field( substr( $data['operating_system'], 0, 100 ) );
	}

	// Sanitize location (text field, max 255 chars).
	if ( isset( $data['location'] ) ) {
		$sanitized['location'] = sanitize_text_field( substr( $data['location'], 0, 255 ) );
	}

	// Sanitize country (2-character code, uppercase).
	if ( isset( $data['country'] ) ) {
		$sanitized['country'] = strtoupper( sanitize_text_field( substr( $data['country'], 0, 2 ) ) );
	}

	// Sanitize boolean flags.
	if ( isset( $data['is_new_device'] ) ) {
		$sanitized['is_new_device'] = (bool) $data['is_new_device'];
	}

	if ( isset( $data['is_new_ip'] ) ) {
		$sanitized['is_new_ip'] = (bool) $data['is_new_ip'];
	}

	// Sanitize created_at (datetime field).
	if ( isset( $data['created_at'] ) ) {
		$sanitized['created_at'] = sanitize_text_field( $data['created_at'] );
	}

	/**
	 * Filter sanitized log data.
	 *
	 * @since 1.0.0
	 * @param array $sanitized Sanitized log data.
	 * @param array $data      Original log data.
	 */
	return apply_filters( 'lat_sanitized_log_data', $sanitized, $data );
}

/**
 * Get human-readable event type label.
 *
 * Converts event type enum values to user-friendly labels.
 *
 * @since 1.0.0
 * @param string $event_type Event type (login_success, login_failed, logout).
 * @return string Human-readable label.
 */
function lat_get_event_type_label( $event_type ) {
	$labels = array(
		'login_success' => __( 'Login Success', 'login-activity-tracker' ),
		'login_failed'  => __( 'Login Failed', 'login-activity-tracker' ),
		'logout'        => __( 'Logout', 'login-activity-tracker' ),
	);

	// Validate event type.
	$event_type = lat_validate_event_type( $event_type );

	// Return label or default.
	if ( isset( $labels[ $event_type ] ) ) {
		/**
		 * Filter event type label.
		 *
		 * @since 1.0.0
		 * @param string $label      Human-readable label.
		 * @param string $event_type Event type.
		 */
		return apply_filters( 'lat_event_type_label', $labels[ $event_type ], $event_type );
	}

	// Default fallback.
	return __( 'Unknown', 'login-activity-tracker' );
}

