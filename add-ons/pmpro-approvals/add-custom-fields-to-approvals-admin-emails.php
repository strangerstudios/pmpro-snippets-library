<?php
/**
 * Add specific User Fields to the admin emails sent by the Approval Process for Membership Add On.
 * Each field becomes its own email template variable, so you can place it anywhere in the email.
 *
 * title: Add User Fields to Approvals Admin Emails
 * layout: snippet
 * collection: add-ons
 * category: pmpro-approvals
 * link: https://www.paidmembershipspro.com/approval-email-user-fields/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Add User Field values as variables in the admin pending, approved and denied emails.
 *
 * @param array         $data   Email template variables.
 * @param WP_User       $member The member whose application status changed.
 * @param WP_User|false $admin  The admin the email is sent to, or false if that address has no user account.
 * @return array The email template variables with the User Field values added.
 */
function my_pmpro_add_user_fields_to_approvals_admin_emails( $data, $member, $admin ) {
	// The names of the User Fields to add. Each one becomes a variable with the same name.
	// In the email, use {{ company }} (or !!company!! on PMPro versions before 3.7).
	$field_names = array( 'company', 'job_title' );

	foreach ( $field_names as $field_name ) {
		$value = get_user_meta( $member->ID, $field_name, true );

		// Checkbox groups and multi-select fields are saved as a list of values.
		// Option values are saved, not their labels.
		if ( is_array( $value ) ) {
			$value = implode( ', ', $value );
		}

		$data[ $field_name ] = esc_html( $value );
	}

	return $data;
}
add_filter( 'pmpro_approvals_admin_pending_email_data', 'my_pmpro_add_user_fields_to_approvals_admin_emails', 10, 3 );
add_filter( 'pmpro_approvals_admin_approved_email_data', 'my_pmpro_add_user_fields_to_approvals_admin_emails', 10, 3 );
add_filter( 'pmpro_approvals_admin_denied_email_data', 'my_pmpro_add_user_fields_to_approvals_admin_emails', 10, 3 );
