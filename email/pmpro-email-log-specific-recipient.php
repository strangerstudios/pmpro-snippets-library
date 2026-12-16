<?php
/**
 * Restrict PMPro email logging to specific recipient addresses.
 * Only PMPro emails sent to the specified addresses will be recorded in the log.
 * Useful for auditing or debugging specific members' communications.
 *
 * title: Log Emails for Specific Recipients in the PMPro Email Log
 * layout: snippet
 * collection: email
 * category: email-log
 * link: https://www.paidmembershipspro.com/filter-which-emails-are-logged/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */
function my_pmpro_log_specific_recipients( $should_log, $email_data ) {
	// Add all recipients you want to audit.
	$recipients = array(
		'member@example.com',
		'admin@example.com',
		'test@example.com',
	);

	// Don't log emails sent to anyone else.
	if ( ! in_array( $email_data['email_to'], $recipients, true ) ) {
		return false;
	}

	// Keep the default so that non-PMPro emails, such as password resets, are not logged.
	return $should_log;
}
add_filter( 'pmpro_should_log_email', 'my_pmpro_log_specific_recipients', 10, 2 );
