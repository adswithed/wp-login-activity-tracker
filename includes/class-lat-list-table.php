<?php
/**
 * List table class for Login Activity Tracker.
 *
 * Extends WP_List_Table to display login activity logs in a paginated,
 * searchable, and filterable table format.
 *
 * @package Login_Activity_Tracker
 * @subpackage Includes
 * @since 1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Load WP_List_Table if not already loaded.
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Custom list table class for login activity logs.
 *
 * Extends WP_List_Table to provide a custom table view for login activity logs
 * with search, filters, pagination, and bulk actions.
 *
 * @since 1.0.0
 */
class LAT_List_Table extends WP_List_Table {

	/**
	 * Current filter values.
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private $filters;

	/**
	 * Constructor.
	 *
	 * Sets up the list table with appropriate arguments.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Get current screen or use default.
		$screen = get_current_screen();
		if ( ! $screen ) {
			// If screen not available, create a dummy one.
			$screen = convert_to_screen( 'users_page_lat-login-activity' );
		}

		parent::__construct(
			array(
				'singular' => __( 'Login Activity Log', 'login-activity-tracker' ),
				'plural'   => __( 'Login Activity Logs', 'login-activity-tracker' ),
				'ajax'     => false,
				'screen'   => $screen,
			)
		);

		// Get current filters from request.
		$this->filters = $this->get_filters();
	}

	/**
	 * Get current filter values from request.
	 *
	 * Sanitizes and validates filter parameters from GET or POST requests.
	 *
	 * @since 1.0.0
	 * @return array Array of filter values.
	 */
	private function get_filters() {
		$filters = array();

		// Get search term.
		if ( isset( $_REQUEST['s'] ) ) {
			$filters['search'] = sanitize_text_field( wp_unslash( $_REQUEST['s'] ) );
		}

		// Get user ID filter.
		if ( isset( $_REQUEST['lat_user_id'] ) ) {
			$user_id = absint( $_REQUEST['lat_user_id'] );
			if ( $user_id > 0 ) {
				$filters['user_id'] = $user_id;
			}
		}

		// Get event type filter.
		if ( isset( $_REQUEST['lat_event_type'] ) ) {
			$event_type = sanitize_text_field( $_REQUEST['lat_event_type'] );
			$valid_types = array( 'login_success', 'login_failed', 'logout' );
			if ( in_array( $event_type, $valid_types, true ) ) {
				$filters['event_type'] = $event_type;
			}
		}

		// Get date from filter.
		if ( isset( $_REQUEST['lat_date_from'] ) ) {
			$date_from = sanitize_text_field( $_REQUEST['lat_date_from'] );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
				$filters['date_from'] = $date_from;
			}
		}

		// Get date to filter.
		if ( isset( $_REQUEST['lat_date_to'] ) ) {
			$date_to = sanitize_text_field( $_REQUEST['lat_date_to'] );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
				$filters['date_to'] = $date_to;
			}
		}

		return $filters;
	}

	/**
	 * Get columns to display in the table.
	 *
	 * @since 1.0.0
	 * @return array Array of column names.
	 */
	public function get_columns() {
		$columns = array(
			'cb'          => '<input type="checkbox" />',
			'username'    => __( 'Username', 'login-activity-tracker' ),
			'event_type'  => __( 'Event Type', 'login-activity-tracker' ),
			'ip_address'  => __( 'IP Address', 'login-activity-tracker' ),
			'browser'     => __( 'Browser/Device', 'login-activity-tracker' ),
			'date_time'   => __( 'Date/Time', 'login-activity-tracker' ),
			'actions'     => __( 'Actions', 'login-activity-tracker' ),
		);

		/**
		 * Filter table columns.
		 *
		 * @since 1.0.0
		 * @param array $columns Array of column names.
		 */
		return apply_filters( 'lat_list_table_columns', $columns );
	}

	/**
	 * Get sortable columns.
	 *
	 * @since 1.0.0
	 * @return array Array of sortable columns.
	 */
	protected function get_sortable_columns() {
		$sortable_columns = array(
			'username'   => array( 'username', false ),
			'event_type' => array( 'event_type', false ),
			'ip_address' => array( 'ip_address', false ),
			'date_time'  => array( 'created_at', true ),
		);

		/**
		 * Filter sortable columns.
		 *
		 * @since 1.0.0
		 * @param array $sortable_columns Array of sortable columns.
		 */
		return apply_filters( 'lat_list_table_sortable_columns', $sortable_columns );
	}

	/**
	 * Get bulk actions.
	 *
	 * @since 1.0.0
	 * @return array Array of bulk actions.
	 */
	protected function get_bulk_actions() {
		$actions = array(
			'delete' => __( 'Delete', 'login-activity-tracker' ),
		);

		/**
		 * Filter bulk actions.
		 *
		 * @since 1.0.0
		 * @param array $actions Array of bulk actions.
		 */
		return apply_filters( 'lat_list_table_bulk_actions', $actions );
	}

	/**
	 * Prepare items for display.
	 *
	 * Queries the database, handles pagination, sorting, and filtering.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function prepare_items() {
		// Get per page setting.
		$per_page = $this->get_items_per_page( 'lat_logs_per_page', 20 );

		// Get current page.
		$current_page = $this->get_pagenum();

		// Get sort parameters.
		$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_text_field( $_REQUEST['orderby'] ) : 'created_at';
		$order   = isset( $_REQUEST['order'] ) ? sanitize_text_field( $_REQUEST['order'] ) : 'DESC';

		// Build query arguments.
		$query_args = array(
			'per_page'   => $per_page,
			'page'       => $current_page,
			'orderby'    => $orderby,
			'order'      => $order,
		);

		// Merge filters.
		$query_args = array_merge( $query_args, $this->filters );

		// Get logs from database.
		$this->items = LAT_Database::get_logs( $query_args );

		// Ensure items is an array.
		if ( ! is_array( $this->items ) ) {
			$this->items = array();
		}

		// Debug log (remove in production).
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'LAT List Table - Items count: ' . count( $this->items ) );
			error_log( 'LAT List Table - Has items: ' . ( $this->has_items() ? 'YES' : 'NO' ) );
			if ( ! empty( $this->items ) ) {
				error_log( 'LAT List Table - First item: ' . print_r( reset( $this->items ), true ) );
			}
		}

		// Get total count (use filters only, not pagination args).
		$count_args = $this->filters;
		$total_items = LAT_Database::get_logs_count( $count_args );

		// Set pagination.
		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);
	}

	/**
	 * Render checkbox column.
	 *
	 * @since 1.0.0
	 * @param array $item Current log item.
	 * @return string Checkbox HTML.
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="log_ids[]" value="%d" />',
			absint( $item['id'] )
		);
	}

	/**
	 * Render username column.
	 *
	 * @since 1.0.0
	 * @param array $item Current log item.
	 * @return string Username HTML.
	 */
	protected function column_username( $item ) {
		$username = isset( $item['username'] ) ? esc_html( $item['username'] ) : '';

		// Add user link if user ID exists.
		if ( isset( $item['user_id'] ) && ! empty( $item['user_id'] ) ) {
			$user = get_user_by( 'id', $item['user_id'] );
			if ( $user ) {
				$edit_url = get_edit_user_link( $item['user_id'] );
				$username = sprintf(
					'<a href="%s">%s</a>',
					esc_url( $edit_url ),
					$username
				);
			}
		}

		return $username;
	}

	/**
	 * Render event type column.
	 *
	 * @since 1.0.0
	 * @param array $item Current log item.
	 * @return string Event type HTML.
	 */
	protected function column_event_type( $item ) {
		$event_type = isset( $item['event_type'] ) ? $item['event_type'] : '';
		$label      = lat_get_event_type_label( $event_type );

		// Add CSS class based on event type.
		$class = 'lat-event-' . esc_attr( $event_type );
		$badge = sprintf(
			'<span class="lat-event-badge %s">%s</span>',
			$class,
			esc_html( $label )
		);

		return $badge;
	}

	/**
	 * Render IP address column.
	 *
	 * @since 1.0.0
	 * @param array $item Current log item.
	 * @return string IP address HTML.
	 */
	protected function column_ip_address( $item ) {
		$ip_address = isset( $item['ip_address'] ) ? esc_html( $item['ip_address'] ) : '';

		// Add new IP indicator if applicable.
		if ( isset( $item['is_new_ip'] ) && ! empty( $item['is_new_ip'] ) ) {
			$ip_address .= ' <span class="lat-new-indicator" title="' . esc_attr__( 'New IP Address', 'login-activity-tracker' ) . '">' . esc_html__( '(New)', 'login-activity-tracker' ) . '</span>';
		}

		return $ip_address;
	}

	/**
	 * Render browser/device column.
	 *
	 * @since 1.0.0
	 * @param array $item Current log item.
	 * @return string Browser/device HTML.
	 */
	protected function column_browser( $item ) {
		$browser = isset( $item['browser'] ) ? esc_html( $item['browser'] ) : '';
		$os     = isset( $item['operating_system'] ) ? esc_html( $item['operating_system'] ) : '';
		$device = isset( $item['device_type'] ) ? esc_html( $item['device_type'] ) : '';

		$output = array();

		if ( ! empty( $browser ) ) {
			$output[] = $browser;
		}

		if ( ! empty( $os ) ) {
			$output[] = $os;
		}

		if ( ! empty( $device ) ) {
			$output[] = ucfirst( $device );
		}

		$display = ! empty( $output ) ? implode( ' / ', $output ) : __( 'Unknown', 'login-activity-tracker' );

		// Add new device indicator if applicable.
		if ( isset( $item['is_new_device'] ) && ! empty( $item['is_new_device'] ) ) {
			$display .= ' <span class="lat-new-indicator" title="' . esc_attr__( 'New Device', 'login-activity-tracker' ) . '">' . esc_html__( '(New)', 'login-activity-tracker' ) . '</span>';
		}

		return $display;
	}

	/**
	 * Render date/time column.
	 *
	 * @since 1.0.0
	 * @param array $item Current log item.
	 * @return string Date/time HTML.
	 */
	protected function column_date_time( $item ) {
		$date = isset( $item['created_at'] ) ? $item['created_at'] : '';
		if ( empty( $date ) ) {
			return '';
		}

		return esc_html( lat_format_date( $date, '', true ) );
	}

	/**
	 * Render actions column.
	 *
	 * @since 1.0.0
	 * @param array $item Current log item.
	 * @return string Actions HTML.
	 */
	protected function column_actions( $item ) {
		$log_id = absint( $item['id'] );

		// Build delete URL with nonce.
		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'    => 'lat-login-activity',
					'action'  => 'lat_delete_log',
					'log_id'  => $log_id,
				),
				admin_url( 'users.php' )
			),
			'lat_delete_log_' . $log_id,
			'lat_nonce'
		);

		$actions = array(
			'delete' => sprintf(
				'<a href="%s" class="lat-delete-log" data-log-id="%d">%s</a>',
				esc_url( $delete_url ),
				$log_id,
				esc_html__( 'Delete', 'login-activity-tracker' )
			),
		);

		/**
		 * Filter row actions.
		 *
		 * @since 1.0.0
		 * @param array $actions Array of action links.
		 * @param array $item    Current log item.
		 */
		$actions = apply_filters( 'lat_list_table_row_actions', $actions, $item );

		return $this->row_actions( $actions );
	}

	/**
	 * Default column renderer.
	 *
	 * @since 1.0.0
	 * @param array  $item        Current log item.
	 * @param string $column_name Column name.
	 * @return string Column HTML.
	 */
	protected function column_default( $item, $column_name ) {
		/**
		 * Filter default column output.
		 *
		 * @since 1.0.0
		 * @param string $output      Column output.
		 * @param array  $item        Current log item.
		 * @param string $column_name Column name.
		 */
		return apply_filters( 'lat_list_table_column_default', '', $item, $column_name );
	}

	/**
	 * Display message when no items found.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No login activity logs found.', 'login-activity-tracker' );
	}

	/**
	 * Override display_rows to add error handling and ensure rows are displayed.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function display_rows() {
		foreach ( $this->items as $item ) {
			try {
				$this->single_row( $item );
			} catch ( Exception $e ) {
				// Log error but continue displaying other rows.
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'LAT List Table - Error rendering row: ' . $e->getMessage() );
				}
				// Render a basic row even if column methods fail.
				echo '<tr>';
				echo '<td colspan="' . esc_attr( $this->get_column_count() ) . '">';
				echo esc_html__( 'Error rendering row', 'login-activity-tracker' );
				echo '</td>';
				echo '</tr>';
			}
		}
	}

	/**
	 * Display extra controls between bulk actions and pagination.
	 *
	 * @since 1.0.0
	 * @param string $which Position: 'top' or 'bottom'.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		// Get all users for filter dropdown.
		$users = get_users( array( 'fields' => array( 'ID', 'user_login' ) ) );

		// Get current filter values.
		$current_user_id   = isset( $this->filters['user_id'] ) ? $this->filters['user_id'] : '';
		$current_event_type = isset( $this->filters['event_type'] ) ? $this->filters['event_type'] : '';
		$current_date_from  = isset( $this->filters['date_from'] ) ? $this->filters['date_from'] : '';
		$current_date_to    = isset( $this->filters['date_to'] ) ? $this->filters['date_to'] : '';

		?>
		<div class="alignleft actions">
			<label for="lat_user_id" class="screen-reader-text"><?php esc_html_e( 'Filter by user', 'login-activity-tracker' ); ?></label>
			<select name="lat_user_id" id="lat_user_id">
				<option value=""><?php esc_html_e( 'All Users', 'login-activity-tracker' ); ?></option>
				<?php foreach ( $users as $user ) : ?>
					<option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $current_user_id, $user->ID ); ?>>
						<?php echo esc_html( $user->user_login ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<label for="lat_event_type" class="screen-reader-text"><?php esc_html_e( 'Filter by event type', 'login-activity-tracker' ); ?></label>
			<select name="lat_event_type" id="lat_event_type">
				<option value=""><?php esc_html_e( 'All Event Types', 'login-activity-tracker' ); ?></option>
				<option value="login_success" <?php selected( $current_event_type, 'login_success' ); ?>>
					<?php echo esc_html( lat_get_event_type_label( 'login_success' ) ); ?>
				</option>
				<option value="login_failed" <?php selected( $current_event_type, 'login_failed' ); ?>>
					<?php echo esc_html( lat_get_event_type_label( 'login_failed' ) ); ?>
				</option>
				<option value="logout" <?php selected( $current_event_type, 'logout' ); ?>>
					<?php echo esc_html( lat_get_event_type_label( 'logout' ) ); ?>
				</option>
			</select>

			<label for="lat_date_from" class="screen-reader-text"><?php esc_html_e( 'Date from', 'login-activity-tracker' ); ?></label>
			<input type="date" name="lat_date_from" id="lat_date_from" value="<?php echo esc_attr( $current_date_from ); ?>" placeholder="<?php esc_attr_e( 'From', 'login-activity-tracker' ); ?>" />

			<label for="lat_date_to" class="screen-reader-text"><?php esc_html_e( 'Date to', 'login-activity-tracker' ); ?></label>
			<input type="date" name="lat_date_to" id="lat_date_to" value="<?php echo esc_attr( $current_date_to ); ?>" placeholder="<?php esc_attr_e( 'To', 'login-activity-tracker' ); ?>" />

			<?php
			// Preserve search query if present.
			if ( ! empty( $this->filters['search'] ) ) {
				printf(
					'<input type="hidden" name="s" value="%s" />',
					esc_attr( $this->filters['search'] )
				);
			}
			?>

			<?php submit_button( __( 'Filter', 'login-activity-tracker' ), 'secondary', 'lat_filter', false ); ?>
		</div>
		<?php
	}
}

