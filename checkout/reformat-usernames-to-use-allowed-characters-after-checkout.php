<?php
/**
 * Convert capital letters to lowercase and replace all spaces with an underscore when
 * new users register via Paid Memberships Pro. If the new username is already taken,
 * add a number to the end so it is unique.
 *
 * title: Reformat usernames to use allowed characters after checkout.
 * layout: snippet
 * collection: username
 * category: checkout
 * link: https://www.paidmembershipspro.com/customizing-usernames-for-your-membership-site/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */
function my_pmpro_custom_user_registration_changes( $userdata ) {
	$base = str_replace( ' ', '_', strtolower( $userdata['user_login'] ) );

	// Add a number if the reformatted username is already taken.
	$username = $base;
	while ( username_exists( $username ) ) {
		$username = $base . random_int( 0, 9999 );
	}

	$userdata['user_login'] = $username;
	return $userdata;
}
add_filter( 'pmpro_checkout_new_user_array', 'my_pmpro_custom_user_registration_changes', 10, 1 );
