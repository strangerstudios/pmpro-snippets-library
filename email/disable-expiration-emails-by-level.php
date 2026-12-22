<?php
/**
 * Don't send the Membership Expiring or Membership Expired emails for specific levels.
 *
 * Members of the levels listed in $skip_levels won't get the "expiring soon"
 * warning or the "expired" notice. Their memberships still expire on schedule.
 * Change the level IDs in $skip_levels to match your site.
 *
 * Requires Paid Memberships Pro 3.9.1 or higher.
 *
 * title: Disable Membership Expiring and Expired Emails by Level
 * layout: snippet
 * collection: email
 * category: disable, levels, expiration
 * link: https://www.paidmembershipspro.com/disable-emails-member-user-admin/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */
function my_pmpro_disable_expiration_emails_by_level( $send, $email ) {
	// Level IDs that should not get the expiring or expired emails.
	$skip_levels = array( 2, 5 );

	// The email carries the ID of the level that is expiring or has expired.
	if ( ! empty( $email->data['membership_id'] ) && in_array( (int) $email->data['membership_id'], $skip_levels, true ) ) {
		return false;
	}

	return $send;
}
add_filter( 'pmpro_send_email_membership_expiring', 'my_pmpro_disable_expiration_emails_by_level', 10, 2 );
add_filter( 'pmpro_send_email_membership_expired', 'my_pmpro_disable_expiration_emails_by_level', 10, 2 );
