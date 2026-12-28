<?php
/**
 * Set the member's display name from their first and last name at membership checkout,
 * and fill in the matching BuddyPress or BuddyBoss profile fields.
 *
 * title: Set Display Name for BuddyPress or BuddyBoss Profile at Membership Checkout
 * layout: snippet
 * collection: pmpro-buddypress
 * category: buddypress, buddyboss
 * link: https://www.paidmembershipspro.com/set-display-name-for-buddypress-profile-at-membership-checkout/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * After checkout, set the WordPress display name to "First Last" and update the profile name fields.
 *
 * BuddyPress: saves the full name to the "Display Name" profile field, then saves the first and last
 * name again because BuddyPress splits the full name at the first space.
 * BuddyBoss: saves the first and last name to the "First Name" and "Last Name" profile fields.
 * The BuddyBoss "Nickname" field is left alone because it only allows letters, numbers, dashes,
 * underscores, and periods.
 *
 * @param int         $user_id The ID of the user who checked out.
 * @param MemberOrder $morder  The checkout order.
 * @return void
 */
function my_pmpro_first_last_display_name( $user_id, $morder ) {
	// Get the user's first and last name.
	$first_name = trim( (string) get_user_meta( $user_id, 'first_name', true ) );
	$last_name  = trim( (string) get_user_meta( $user_id, 'last_name', true ) );

	// Stop if there is no first name to work with.
	if ( empty( $first_name ) ) {
		return;
	}

	$display_name = trim( $first_name . ' ' . $last_name );

	// Update the WordPress display name.
	wp_update_user(
		array(
			'ID'           => $user_id,
			'display_name' => $display_name,
		)
	);

	// Stop here if the Extended Profiles (xProfile) component is not active.
	if ( ! function_exists( 'xprofile_set_field_data' ) ) {
		return;
	}

	if ( function_exists( 'bp_xprofile_firstname_field_id' ) ) {
		// BuddyBoss: update the First Name and Last Name profile fields.
		if ( bp_xprofile_firstname_field_id() ) {
			xprofile_set_field_data( bp_xprofile_firstname_field_id(), $user_id, $first_name );
		}

		if ( ! empty( $last_name ) && function_exists( 'bp_xprofile_lastname_field_id' ) && bp_xprofile_lastname_field_id() ) {
			xprofile_set_field_data( bp_xprofile_lastname_field_id(), $user_id, $last_name );
		}
	} elseif ( function_exists( 'bp_xprofile_fullname_field_id' ) ) {
		// BuddyPress: update the Display Name profile field.
		xprofile_set_field_data( bp_xprofile_fullname_field_id(), $user_id, $display_name );

		// BuddyPress then splits that name at the first space and overwrites the first and last name.
		// Save them again so a name like "Mary Ann" stays the way the member entered it.
		update_user_meta( $user_id, 'first_name', $first_name );
		update_user_meta( $user_id, 'last_name', $last_name );
	}
}
add_action( 'pmpro_after_checkout', 'my_pmpro_first_last_display_name', 20, 2 );
