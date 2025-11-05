/**
 * Admin JavaScript for Login Activity Tracker.
 *
 * @package Login_Activity_Tracker
 * @subpackage Public
 * @since 1.0.0
 */

(function($) {
	'use strict';

	$(document).ready(function() {
		// Handle bulk delete confirmation.
		$('#doaction, #doaction2').on('click', function(e) {
			var action = $(this).prev('select').val();
			
			if (action === 'delete') {
				var checked = $('tbody input[type="checkbox"]:checked');
				
				if (checked.length === 0) {
					e.preventDefault();
					alert(latAdmin.strings.confirmBulkDelete);
					return false;
				}
				
				if (!confirm(latAdmin.strings.confirmBulkDelete)) {
					e.preventDefault();
					return false;
				}
			}
		});

		// Handle single delete link clicks.
		$('.lat-delete-log').on('click', function(e) {
			if (!confirm(latAdmin.strings.confirmDelete)) {
				e.preventDefault();
				return false;
			}
		});

		// Handle filter form submission.
		$('#lat-login-activity-form').on('submit', function() {
			// Clear empty filter values.
			$('#lat_user_id, #lat_event_type, #lat_date_from, #lat_date_to').each(function() {
				if ($(this).val() === '') {
					$(this).prop('disabled', true);
				}
			});
		});
	});

})(jQuery);

