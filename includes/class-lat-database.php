<?php
/**
 * Database operations for Login Activity Tracker.
 *
 * Handles all database-related operations including table creation,
 * migrations, and data retrieval/insertion using WordPress best practices.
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
 * Database operations class.
 *
 * Manages the login activity database table, including creation,
 * updates, and data operations using prepared statements.
 *
 * @since 1.0.0
 */
class LAT_Database {

	/**
	 * Current database version.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Database table name (without prefix).
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const TABLE_NAME = 'lat_login_activity';

	/**
	 * Get the full table name with WordPress prefix.
	 *
	 * @since 1.0.0
	 * @return string Table name with prefix.
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_NAME;
	}

	/**
	 * Create the login activity table.
	 *
	 * Uses dbDelta() to create or update the table structure.
	 * This method is safe to run on every activation.
	 *
	 * @since 1.0.0
	 * @return bool True on success, false on failure.
	 */
	public static function create_table() {
		global $wpdb;

		$table_name = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NULL DEFAULT NULL,
			username VARCHAR(100) NOT NULL,
			event_type ENUM('login_success', 'login_failed', 'logout') NOT NULL,
			ip_address VARCHAR(100) NOT NULL,
			user_agent TEXT,
			device_type VARCHAR(50) NULL DEFAULT NULL,
			browser VARCHAR(100) NULL DEFAULT NULL,
			operating_system VARCHAR(100) NULL DEFAULT NULL,
			location VARCHAR(255) NULL DEFAULT NULL,
			country VARCHAR(2) NULL DEFAULT NULL,
			is_new_device TINYINT(1) DEFAULT 0,
			is_new_ip TINYINT(1) DEFAULT 0,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY event_type (event_type),
			KEY created_at (created_at),
			KEY ip_address (ip_address)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		// Check if table was created successfully.
		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table_name}'" ) === $table_name ) {
			// Run migration to add missing columns if table exists but columns don't.
			self::maybe_add_missing_columns();
			
			// Update database version.
			update_option( 'lat_db_version', self::DB_VERSION );
			
			return true;
		}

		return false;
	}

	/**
	 * Add missing columns to existing table.
	 *
	 * Migrates existing tables to add new columns if they don't exist.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function maybe_add_missing_columns() {
		global $wpdb;

		$table_name = self::get_table_name();

		// Check which columns exist.
		$columns = $wpdb->get_col( "DESCRIBE {$table_name}" );

		// Columns to add if missing.
		$columns_to_add = array(
			'device_type'      => "ALTER TABLE {$table_name} ADD COLUMN device_type VARCHAR(50) NULL DEFAULT NULL",
			'browser'          => "ALTER TABLE {$table_name} ADD COLUMN browser VARCHAR(100) NULL DEFAULT NULL",
			'operating_system' => "ALTER TABLE {$table_name} ADD COLUMN operating_system VARCHAR(100) NULL DEFAULT NULL",
			'location'         => "ALTER TABLE {$table_name} ADD COLUMN location VARCHAR(255) NULL DEFAULT NULL",
			'country'          => "ALTER TABLE {$table_name} ADD COLUMN country VARCHAR(2) NULL DEFAULT NULL",
			'is_new_device'    => "ALTER TABLE {$table_name} ADD COLUMN is_new_device TINYINT(1) DEFAULT 0",
			'is_new_ip'        => "ALTER TABLE {$table_name} ADD COLUMN is_new_ip TINYINT(1) DEFAULT 0",
		);

		// Add missing columns.
		foreach ( $columns_to_add as $column_name => $sql ) {
			if ( ! in_array( $column_name, $columns, true ) ) {
				$wpdb->query( $sql );
			}
		}

		// Add indexes if they don't exist.
		$indexes = $wpdb->get_results( "SHOW INDEXES FROM {$table_name}" );
		$index_names = array();
		foreach ( $indexes as $index ) {
			$index_names[] = $index->Key_name;
		}

		$indexes_to_add = array(
			'user_id'    => "ALTER TABLE {$table_name} ADD INDEX user_id (user_id)",
			'event_type' => "ALTER TABLE {$table_name} ADD INDEX event_type (event_type)",
			'created_at' => "ALTER TABLE {$table_name} ADD INDEX created_at (created_at)",
			'ip_address' => "ALTER TABLE {$table_name} ADD INDEX ip_address (ip_address)",
		);

		foreach ( $indexes_to_add as $index_name => $sql ) {
			if ( ! in_array( $index_name, $index_names, true ) ) {
				$wpdb->query( $sql );
			}
		}
	}

	/**
	 * Insert a login activity log entry.
	 *
	 * Uses prepared statements to safely insert data into the database.
	 * All data is sanitized before insertion.
	 *
	 * @since 1.0.0
	 * @param array $data Array of log data with keys:
	 *                    - user_id (int|null): User ID (null for failed logins)
	 *                    - username (string): Username
	 *                    - event_type (string): 'login_success', 'login_failed', or 'logout'
	 *                    - ip_address (string): IP address
	 *                    - user_agent (string): User agent string
	 *                    - device_type (string|null): Device type (optional)
	 *                    - browser (string|null): Browser name (optional)
	 *                    - operating_system (string|null): OS name (optional)
	 *                    - is_new_device (bool): Whether this is a new device (optional)
	 *                    - is_new_ip (bool): Whether this is a new IP (optional)
	 * @return int|false Log entry ID on success, false on failure.
	 */
	public static function insert_log( array $data ) {
		global $wpdb;

		$table_name = self::get_table_name();

		// Sanitize and validate input data.
		$user_id = isset( $data['user_id'] ) && is_numeric( $data['user_id'] ) ? (int) $data['user_id'] : null;
		$username = isset( $data['username'] ) ? sanitize_text_field( $data['username'] ) : '';
		$event_type = isset( $data['event_type'] ) ? sanitize_text_field( $data['event_type'] ) : '';
		$ip_address = isset( $data['ip_address'] ) ? sanitize_text_field( $data['ip_address'] ) : '';
		$user_agent = isset( $data['user_agent'] ) ? sanitize_textarea_field( $data['user_agent'] ) : '';

		// Validate required fields.
		if ( empty( $username ) || empty( $event_type ) || empty( $ip_address ) ) {
			return false;
		}

		// Validate event_type enum value.
		$valid_event_types = array( 'login_success', 'login_failed', 'logout' );
		if ( ! in_array( $event_type, $valid_event_types, true ) ) {
			return false;
		}

		// Prepare base insert data and format arrays.
		$insert_data = array(
			'user_id'    => $user_id,
			'username'   => $username,
			'event_type' => $event_type,
			'ip_address' => $ip_address,
			'user_agent' => $user_agent,
		);

		$insert_format = array(
			'%d',   // user_id
			'%s',   // username
			'%s',   // event_type
			'%s',   // ip_address
			'%s',   // user_agent
		);

		// Check if table has additional columns and add optional fields if present.
		$table_columns = self::get_table_columns();
		
		// Add optional fields if they exist in the table and are provided in data.
		$optional_fields = array(
			'device_type'      => 'string',
			'browser'          => 'string',
			'operating_system' => 'string',
			'is_new_device'    => 'bool',
			'is_new_ip'        => 'bool',
		);

		foreach ( $optional_fields as $field => $type ) {
			if ( in_array( $field, $table_columns, true ) && isset( $data[ $field ] ) ) {
				if ( 'bool' === $type ) {
					$insert_data[ $field ] = (bool) $data[ $field ] ? 1 : 0;
					$insert_format[] = '%d';
				} else {
					$insert_data[ $field ] = sanitize_text_field( $data[ $field ] );
					$insert_format[] = '%s';
				}
			}
		}

		// Prepare insert query with prepared statement.
		$result = $wpdb->insert(
			$table_name,
			$insert_data,
			$insert_format
		);

		if ( false === $result ) {
			return false;
		}

		return $wpdb->insert_id;
	}

	/**
	 * Get list of columns in the login activity table.
	 *
	 * @since 1.0.0
	 * @return array Array of column names.
	 */
	private static function get_table_columns() {
		global $wpdb;

		$table_name = self::get_table_name();
		
		// Check if table exists first.
		if ( ! self::table_exists() ) {
			return array();
		}

		// Get column names from the table.
		$columns = $wpdb->get_col( "DESCRIBE {$table_name}" );

		return $columns ? $columns : array();
	}

	/**
	 * Get log entries with pagination and filters.
	 *
	 * @since 1.0.0
	 * @param array $args Query arguments:
	 *                    - per_page (int): Items per page
	 *                    - page (int): Current page
	 *                    - user_id (int|null): Filter by user ID
	 *                    - event_type (string|null): Filter by event type
	 *                    - date_from (string|null): Filter from date (Y-m-d)
	 *                    - date_to (string|null): Filter to date (Y-m-d)
	 *                    - search (string|null): Search term
	 *                    - orderby (string): Order by column
	 *                    - order (string): ASC or DESC
	 * @return array Array of log entries.
	 */
	public static function get_logs( array $args = array() ) {
		global $wpdb;

		$table_name = self::get_table_name();

		// Set defaults.
		$defaults = array(
			'per_page'   => 20,
			'page'       => 1,
			'user_id'    => null,
			'event_type' => null,
			'date_from'  => null,
			'date_to'    => null,
			'search'     => null,
			'orderby'    => 'created_at',
			'order'      => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );

		// Build WHERE clause.
		$where = array( '1=1' );
		$where_values = array();

		if ( ! empty( $args['user_id'] ) && is_numeric( $args['user_id'] ) ) {
			$where[] = 'user_id = %d';
			$where_values[] = (int) $args['user_id'];
		}

		if ( ! empty( $args['event_type'] ) ) {
			$valid_event_types = array( 'login_success', 'login_failed', 'logout' );
			if ( in_array( $args['event_type'], $valid_event_types, true ) ) {
				$where[] = 'event_type = %s';
				$where_values[] = sanitize_text_field( $args['event_type'] );
			}
		}

		if ( ! empty( $args['date_from'] ) ) {
			$date_from = sanitize_text_field( $args['date_from'] );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
				$where[] = 'DATE(created_at) >= %s';
				$where_values[] = $date_from;
			}
		}

		if ( ! empty( $args['date_to'] ) ) {
			$date_to = sanitize_text_field( $args['date_to'] );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
				$where[] = 'DATE(created_at) <= %s';
				$where_values[] = $date_to;
			}
		}

		if ( ! empty( $args['search'] ) ) {
			$search = sanitize_text_field( $args['search'] );
			$where[] = '(username LIKE %s OR ip_address LIKE %s)';
			$where_values[] = '%' . $wpdb->esc_like( $search ) . '%';
			$where_values[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		$where_clause = implode( ' AND ', $where );

		// Validate orderby.
		$allowed_orderby = array( 'id', 'username', 'event_type', 'ip_address', 'created_at' );
		$orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';

		// Validate order.
		$order = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		// Calculate offset.
		$offset = ( (int) $args['page'] - 1 ) * (int) $args['per_page'];
		$limit = (int) $args['per_page'];

		// Build and execute query.
		$query = "SELECT * FROM {$table_name} WHERE {$where_clause} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$query_values = array_merge( $where_values, array( $limit, $offset ) );

		// Always prepare the query since we always have LIMIT and OFFSET.
		$prepared_query = $wpdb->prepare( $query, $query_values );

		$results = $wpdb->get_results( $prepared_query, ARRAY_A );

		// Return results or empty array.
		return is_array( $results ) ? $results : array();
	}

	/**
	 * Get total count of log entries matching filters.
	 *
	 * @since 1.0.0
	 * @param array $args Same filter arguments as get_logs().
	 * @return int Total count.
	 */
	public static function get_logs_count( array $args = array() ) {
		global $wpdb;

		$table_name = self::get_table_name();

		// Build WHERE clause (same logic as get_logs).
		$where = array( '1=1' );
		$where_values = array();

		if ( ! empty( $args['user_id'] ) && is_numeric( $args['user_id'] ) ) {
			$where[] = 'user_id = %d';
			$where_values[] = (int) $args['user_id'];
		}

		if ( ! empty( $args['event_type'] ) ) {
			$valid_event_types = array( 'login_success', 'login_failed', 'logout' );
			if ( in_array( $args['event_type'], $valid_event_types, true ) ) {
				$where[] = 'event_type = %s';
				$where_values[] = sanitize_text_field( $args['event_type'] );
			}
		}

		if ( ! empty( $args['date_from'] ) ) {
			$date_from = sanitize_text_field( $args['date_from'] );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
				$where[] = 'DATE(created_at) >= %s';
				$where_values[] = $date_from;
			}
		}

		if ( ! empty( $args['date_to'] ) ) {
			$date_to = sanitize_text_field( $args['date_to'] );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
				$where[] = 'DATE(created_at) <= %s';
				$where_values[] = $date_to;
			}
		}

		if ( ! empty( $args['search'] ) ) {
			$search = sanitize_text_field( $args['search'] );
			$where[] = '(username LIKE %s OR ip_address LIKE %s)';
			$where_values[] = '%' . $wpdb->esc_like( $search ) . '%';
			$where_values[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		$where_clause = implode( ' AND ', $where );

		// Build and execute count query.
		$query = "SELECT COUNT(*) FROM {$table_name} WHERE {$where_clause}";

		if ( ! empty( $where_values ) ) {
			$prepared_query = $wpdb->prepare( $query, $where_values );
		} else {
			$prepared_query = $query;
		}

		$count = $wpdb->get_var( $prepared_query );

		return (int) $count;
	}

	/**
	 * Delete a log entry by ID.
	 *
	 * @since 1.0.0
	 * @param int $log_id Log entry ID.
	 * @return bool True on success, false on failure.
	 */
	public static function delete_log( int $log_id ) {
		global $wpdb;

		$table_name = self::get_table_name();

		$result = $wpdb->delete(
			$table_name,
			array( 'id' => $log_id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete multiple log entries by IDs.
	 *
	 * @since 1.0.0
	 * @param array $log_ids Array of log entry IDs.
	 * @return int Number of deleted entries.
	 */
	public static function delete_logs( array $log_ids ) {
		if ( empty( $log_ids ) ) {
			return 0;
		}

		$deleted = 0;
		foreach ( $log_ids as $log_id ) {
			if ( is_numeric( $log_id ) && self::delete_log( (int) $log_id ) ) {
				$deleted++;
			}
		}

		return $deleted;
	}

	/**
	 * Check if the database table exists.
	 *
	 * @since 1.0.0
	 * @return bool True if table exists, false otherwise.
	 */
	public static function table_exists() {
		global $wpdb;

		$table_name = self::get_table_name();
		$table_exists = $wpdb->get_var( "SHOW TABLES LIKE '{$table_name}'" ) === $table_name;

		return $table_exists;
	}

	/**
	 * Drop the login activity table.
	 *
	 * WARNING: This will delete all login activity logs!
	 * Only use this during plugin uninstall.
	 *
	 * @since 1.0.0
	 * @return bool True on success, false on failure.
	 */
	public static function drop_table() {
		global $wpdb;

		$table_name = self::get_table_name();

		// Use dbDelta or direct query to drop table.
		$result = $wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );

		if ( false !== $result ) {
			delete_option( 'lat_db_version' );
			return true;
		}

		return false;
	}
}


