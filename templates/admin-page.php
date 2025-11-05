<?php
/**
 * Admin page template for Login Activity Tracker.
 *
 * This template displays the login activity logs in a paginated table
 * with search, filters, and bulk actions.
 *
 * @package Login_Activity_Tracker
 * @subpackage Templates
 * @since 1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Check capability.
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'login-activity-tracker' ) );
}

// Load list table class.
require_once LAT_PLUGIN_DIR . 'includes/class-lat-list-table.php';

// Create list table instance.
$list_table = new LAT_List_Table();
$list_table->prepare_items();

// Get columns.
$columns = $list_table->get_columns();

?>
<div class="wrap">
	<h1 class="wp-heading-inline">
		<?php esc_html_e( 'Login Activity', 'login-activity-tracker' ); ?>
	</h1>
	<a href="<?php echo esc_url( admin_url( 'users.php?page=lat-login-activity' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Refresh', 'login-activity-tracker' ); ?>
	</a>
	<hr class="wp-header-end">

	<?php
	// Display admin notices.
	LAT_Admin::display_admin_notices();
	?>

	<form method="get" id="lat-login-activity-form">
		<input type="hidden" name="page" value="lat-login-activity" />
		<?php wp_nonce_field( 'lat_bulk_delete', 'lat_bulk_delete_nonce' ); ?>
		
		<?php
		// Display search box.
		$list_table->search_box( __( 'Search Logs', 'login-activity-tracker' ), 'lat_search' );
		?>
		
		<?php
		// Top tablenav - bulk actions and filters.
		?>
		<div class="tablenav top">
			<?php if ( ! empty( $list_table->items ) ) : ?>
				<div class="alignleft actions bulkactions">
					<label for="bulk-action-selector-top" class="screen-reader-text"><?php esc_html_e( 'Select bulk action', 'login-activity-tracker' ); ?></label>
					<select name="action" id="bulk-action-selector-top">
						<option value="-1"><?php esc_html_e( 'Bulk Actions', 'login-activity-tracker' ); ?></option>
						<?php
						$bulk_actions = $list_table->get_bulk_actions();
						foreach ( $bulk_actions as $action => $label ) {
							printf(
								'<option value="%s">%s</option>',
								esc_attr( $action ),
								esc_html( $label )
							);
						}
						?>
					</select>
					<input type="submit" id="doaction" class="button action" value="<?php esc_attr_e( 'Apply', 'login-activity-tracker' ); ?>" />
				</div>
			<?php endif; ?>
			
			<?php
			// Display filters.
			$users = get_users( array( 'fields' => array( 'ID', 'user_login' ) ) );
			$current_user_id = isset( $_GET['lat_user_id'] ) ? absint( $_GET['lat_user_id'] ) : '';
			$current_event_type = isset( $_GET['lat_event_type'] ) ? sanitize_text_field( $_GET['lat_event_type'] ) : '';
			$current_date_from = isset( $_GET['lat_date_from'] ) ? sanitize_text_field( $_GET['lat_date_from'] ) : '';
			$current_date_to = isset( $_GET['lat_date_to'] ) ? sanitize_text_field( $_GET['lat_date_to'] ) : '';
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
				<input type="date" name="lat_date_from" id="lat_date_from" value="<?php echo esc_attr( $current_date_from ); ?>" />

				<label for="lat_date_to" class="screen-reader-text"><?php esc_html_e( 'Date to', 'login-activity-tracker' ); ?></label>
				<input type="date" name="lat_date_to" id="lat_date_to" value="<?php echo esc_attr( $current_date_to ); ?>" />

				<?php submit_button( __( 'Filter', 'login-activity-tracker' ), 'secondary', 'lat_filter', false ); ?>
			</div>
			
			<br class="clear" />
		</div>
		
		<?php if ( ! empty( $list_table->items ) ) : ?>
			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<td class="manage-column check-column"><input type="checkbox" id="cb-select-all" /></td>
						<th scope="col" class="manage-column column-username"><?php esc_html_e( 'Username', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-event_type"><?php esc_html_e( 'Event Type', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-ip_address"><?php esc_html_e( 'IP Address', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-browser"><?php esc_html_e( 'Browser/Device', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-date_time"><?php esc_html_e( 'Date/Time', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'login-activity-tracker' ); ?></th>
					</tr>
				</thead>
				<tbody id="the-list">
					<?php foreach ( $list_table->items as $item ) : ?>
						<tr>
							<th scope="row" class="check-column">
								<input type="checkbox" name="log_ids[]" value="<?php echo esc_attr( $item['id'] ); ?>" />
							</th>
							<td class="column-username">
								<?php
								$username = isset( $item['username'] ) ? esc_html( $item['username'] ) : '';
								if ( isset( $item['user_id'] ) && ! empty( $item['user_id'] ) ) {
									$user = get_user_by( 'id', $item['user_id'] );
									if ( $user ) {
										$edit_url = get_edit_user_link( $item['user_id'] );
										printf( '<a href="%s">%s</a>', esc_url( $edit_url ), $username );
									} else {
										echo $username;
									}
								} else {
									echo $username;
								}
								?>
							</td>
							<td class="column-event_type">
								<?php
								$event_type = isset( $item['event_type'] ) ? $item['event_type'] : '';
								$label = lat_get_event_type_label( $event_type );
								$class = 'lat-event-' . esc_attr( $event_type );
								printf(
									'<span class="lat-event-badge %s">%s</span>',
									$class,
									esc_html( $label )
								);
								?>
							</td>
							<td class="column-ip_address">
								<?php
								$ip_address = isset( $item['ip_address'] ) ? $item['ip_address'] : '';
								// Convert IPv6 localhost to IPv4 for display.
								if ( '::1' === $ip_address ) {
									$ip_address = '127.0.0.1 (localhost)';
								}
								echo esc_html( $ip_address );
								?>
							</td>
							<td class="column-browser">
								<?php
								$browser = isset( $item['browser'] ) ? esc_html( $item['browser'] ) : '';
								$os = isset( $item['operating_system'] ) ? esc_html( $item['operating_system'] ) : '';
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
								echo ! empty( $output ) ? esc_html( implode( ' / ', $output ) ) : esc_html__( 'Unknown', 'login-activity-tracker' );
								?>
							</td>
							<td class="column-date_time">
								<?php
								$date = isset( $item['created_at'] ) ? $item['created_at'] : '';
								if ( ! empty( $date ) ) {
									echo esc_html( lat_format_date( $date, '', true ) );
								}
								?>
							</td>
							<td class="column-actions">
								<?php
								$log_id = absint( $item['id'] );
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
								printf(
									'<a href="%s" class="lat-delete-log" data-log-id="%d">%s</a>',
									esc_url( $delete_url ),
									$log_id,
									esc_html__( 'Delete', 'login-activity-tracker' )
								);
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr>
						<td class="manage-column check-column"><input type="checkbox" id="cb-select-all-2" /></td>
						<th scope="col" class="manage-column column-username"><?php esc_html_e( 'Username', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-event_type"><?php esc_html_e( 'Event Type', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-ip_address"><?php esc_html_e( 'IP Address', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-browser"><?php esc_html_e( 'Browser/Device', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-date_time"><?php esc_html_e( 'Date/Time', 'login-activity-tracker' ); ?></th>
						<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'login-activity-tracker' ); ?></th>
					</tr>
				</tfoot>
			</table>
		<?php else : ?>
			<p><?php esc_html_e( 'No login activity logs found.', 'login-activity-tracker' ); ?></p>
		<?php endif; ?>
		
		<div class="tablenav bottom">
			<div class="tablenav-pages">
				<span class="displaying-num">
					<?php
					printf(
						esc_html( _n( '%s item', '%s items', count( $list_table->items ), 'login-activity-tracker' ) ),
						number_format_i18n( count( $list_table->items ) )
					);
					?>
				</span>
			</div>
			<br class="clear" />
		</div>
	</form>
</div>
