<?php
/**
 * Log all WordPress emails in the PMPro email log, not just PMPro emails.
 * By default, PMPro only logs emails it sends itself. This snippet uses
 * the pmpro_should_log_email filter to capture every outbound email
 * sent through WordPress, except emails that contain a one-time link.
 *
 * Password reset, new account, email change, privacy request, and recovery mode
 * emails each contain a link that works like a password until it is used or expires.
 * Anyone who can view the email log could open that link, so those emails are
 * still sent but are not logged.
 *
 * Note: Logging all emails increases database size. Monitor your
 * wp_pmpro_email_logs table over time on high-traffic sites.
 *
 * title: Log All WordPress Emails in the PMPro Email Log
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
function my_pmpro_log_all_wordpress_emails( $should_log, $email_data ) {
	// Always log PMPro emails.
	if ( ! empty( $email_data['template'] ) ) {
		return true;
	}

	// The filter isn't passed the message, so read it from the copy PMPro keeps for logging.
	$mail_data = pmpro_stashed_mail_data();
	$message   = ( isset( $mail_data['message'] ) && is_string( $mail_data['message'] ) ) ? $mail_data['message'] : '';

	// Don't log emails with a one-time key in a link.
	if ( preg_match( '/[?&](?:amp;)?(?:key|rm_key|rm_token|confirm_key|newuseremail|adminhash)=/i', $message ) ) {
		return false;
	}

	return true;
}
add_filter( 'pmpro_should_log_email', 'my_pmpro_log_all_wordpress_emails', 10, 2 );
