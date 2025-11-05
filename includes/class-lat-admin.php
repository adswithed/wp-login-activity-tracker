<?php
/**
 * Admin interface class for Login Activity Tracker.
 *
 * Handles admin menu registration, page rendering, and admin functionality
 * including viewing, filtering, searching, and deleting login activity logs.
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
 * Admin interface class.
 *
 * Manages the admin menu, page rendering, and admin actions for the
 * Login Activity Tracker plugin.
 *
 * @since 1.0.0
 */
class LAT_Admin {

	/**
	 * Initialize admin functionality.
	 *
	 * Hooks into WordPress admin to register menus and handle actions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		// Only load in admin area.
		if ( ! is_admin() ) {
			return;
		}

		// Add admin menu.
		add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ) );

		// Handle admin actions.
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );

		// Enqueue admin scripts and styles.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );

		// Add admin notices.
		add_action( 'admin_notices', array( __CLASS__, 'display_admin_notices' ) );
	}

	/**
	 * Add admin menu page.
	 *
	 * Registers the "Login Activity" submenu under "Users" menu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function add_admin_menu() {
		// Add submenu under Users.
		$hook = add_users_page(
			__( 'Login Activity', 'login-activity-tracker' ),
			__( 'Login Activity', 'login-activity-tracker' ),
			'manage_options',
			'lat-login-activity',
			array( __CLASS__, 'render_admin_page' )
		);

		// Load admin page template when the page is loaded.
		add_action( "load-{$hook}", array( __CLASS__, 'load_admin_page' ) );
	}

	/**
	 * Load admin page.
	 *
	 * Performs any setup needed when the admin page is loaded.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function load_admin_page() {
		// Check capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'login-activity-tracker' ) );
		}

		// Set screen options.
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Logs per page', 'login-activity-tracker' ),
				'default' => 20,
				'option'  => 'lat_logs_per_page',
			)
		);
	}

	/**
	 * Handle admin actions.
	 *
	 * Processes delete actions (single and bulk) with proper nonce verification.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_actions() {
		// Check capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle single log deletion.
		if ( isset( $_GET['action'] ) && 'lat_delete_log' === $_GET['action'] && isset( $_GET['log_id'] ) ) {
			$log_id = absint( $_GET['log_id'] );

			// Verify nonce.
			if ( ! isset( $_GET['lat_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['lat_nonce'] ) ), 'lat_delete_log_' . $log_id ) ) {
				wp_die( esc_html__( 'Security check failed.', 'login-activity-tracker' ) );
			}

			// Delete log.
			if ( LAT_Database::delete_log( $log_id ) ) {
				// Redirect with success message.
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'            => 'lat-login-activity',
							'lat_notice'      => 'deleted',
							'lat_notice_type' => 'success',
						),
						admin_url( 'users.php' )
					)
				);
				exit;
			} else {
				// Redirect with error message.
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'            => 'lat-login-activity',
							'lat_notice'      => 'delete_failed',
							'lat_notice_type' => 'error',
						),
						admin_url( 'users.php' )
					)
				);
				exit;
			}
		}

		// Handle bulk delete action (from POST or GET).
		$action_source = isset( $_POST['action'] ) ? $_POST : $_GET;
		$log_ids_source = isset( $_POST['log_ids'] ) ? $_POST : ( isset( $_GET['log_ids'] ) ? $_GET : array() );
		
		if ( isset( $action_source['action'] ) && 'delete' === $action_source['action'] && ! empty( $log_ids_source['log_ids'] ) ) {
			// Verify nonce.
			$nonce_source = isset( $_POST['lat_bulk_delete_nonce'] ) ? $_POST : $_GET;
			if ( ! isset( $nonce_source['lat_bulk_delete_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce_source['lat_bulk_delete_nonce'] ) ), 'lat_bulk_delete' ) ) {
				wp_die( esc_html__( 'Security check failed.', 'login-activity-tracker' ) );
			}

			// Get log IDs.
			$log_ids = isset( $_POST['log_ids'] ) ? $_POST['log_ids'] : ( isset( $_GET['log_ids'] ) ? $_GET['log_ids'] : array() );
			$log_ids = is_array( $log_ids ) ? array_map( 'absint', $log_ids ) : array( absint( $log_ids ) );

			// Delete logs.
			$deleted = LAT_Database::delete_logs( $log_ids );

			// Redirect with success message.
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'            => 'lat-login-activity',
						'lat_notice'      => 'bulk_deleted',
						'lat_notice_type' => 'success',
						'deleted_count'    => $deleted,
					),
					admin_url( 'users.php' )
				)
			);
			exit;
		}
	}

	/**
	 * Render admin page.
	 *
	 * Displays the admin page with the list table and filters.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_admin_page() {
		// Check capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'login-activity-tracker' ) );
		}

		// Load admin page template.
		$template_path = LAT_PLUGIN_DIR . 'templates/admin-page.php';
		if ( file_exists( $template_path ) ) {
			include $template_path;
		} else {
			// Fallback template if file doesn't exist.
			self::render_admin_page_fallback();
		}
	}

	/**
	 * Render admin page fallback.
	 *
	 * Fallback template if admin-page.php template doesn't exist.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function render_admin_page_fallback() {
		// Load list table class.
		require_once LAT_PLUGIN_DIR . 'includes/class-lat-list-table.php';

		// Create list table instance.
		$list_table = new LAT_List_Table();
		$list_table->prepare_items();

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'Login Activity', 'login-activity-tracker' ); ?>
			</h1>
			<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'lat-login-activity' ), admin_url( 'users.php' ) ) ); ?>" class="page-title-action">
				<?php esc_html_e( 'Refresh', 'login-activity-tracker' ); ?>
			</a>
			<hr class="wp-header-end">

			<?php
			// Display admin notices.
			self::display_admin_notices();
			?>

			<form method="get" id="lat-login-activity-form">
				<input type="hidden" name="page" value="lat-login-activity" />
				<?php
				$list_table->search_box( __( 'Search Logs', 'login-activity-tracker' ), 'lat_search' );
				$list_table->display();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Display admin notices.
	 *
	 * Shows success/error messages for admin actions.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function display_admin_notices() {
		// Only show on our admin page.
		if ( ! isset( $_GET['page'] ) || 'lat-login-activity' !== $_GET['page'] ) {
			return;
		}

		// Check for notice parameter.
		if ( ! isset( $_GET['lat_notice'] ) ) {
			return;
		}

		$notice      = sanitize_text_field( $_GET['lat_notice'] );
		$notice_type = isset( $_GET['lat_notice_type'] ) ? sanitize_text_field( $_GET['lat_notice_type'] ) : 'info';

		$messages = array(
			'deleted'      => __( 'Log entry deleted successfully.', 'login-activity-tracker' ),
			'delete_failed' => __( 'Failed to delete log entry.', 'login-activity-tracker' ),
			'bulk_deleted' => isset( $_GET['deleted_count'] ) ? sprintf(
				/* translators: %d: Number of deleted logs */
				_n( '%d log entry deleted successfully.', '%d log entries deleted successfully.', absint( $_GET['deleted_count'] ), 'login-activity-tracker' ),
				absint( $_GET['deleted_count'] )
			) : __( 'Log entries deleted successfully.', 'login-activity-tracker' ),
		);

		if ( isset( $messages[ $notice ] ) ) {
			$message = $messages[ $notice ];
			$class   = 'notice-' . $notice_type;

			printf(
				'<div class="notice %s is-dismissible"><p>%s</p></div>',
				esc_attr( $class ),
				esc_html( $message )
			);
		}
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * Loads CSS and JavaScript for the admin page.
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue_scripts( $hook ) {
		// Only load on our admin page.
		if ( 'users_page_lat-login-activity' !== $hook ) {
			return;
		}

		// Enqueue admin styles.
		wp_enqueue_style(
			'lat-admin',
			LAT_PLUGIN_URL . 'public/css/admin.css',
			array(),
			LAT_VERSION
		);

		// Enqueue admin scripts.
		wp_enqueue_script(
			'lat-admin',
			LAT_PLUGIN_URL . 'public/js/admin.js',
			array( 'jquery' ),
			LAT_VERSION,
			true
		);

		// Localize script for AJAX.
		wp_localize_script(
			'lat-admin',
			'latAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'lat_admin_nonce' ),
				'strings' => array(
					'confirmDelete' => __( 'Are you sure you want to delete this log entry?', 'login-activity-tracker' ),
					'confirmBulkDelete' => __( 'Are you sure you want to delete the selected log entries?', 'login-activity-tracker' ),
				),
			)
		);
	}
}

