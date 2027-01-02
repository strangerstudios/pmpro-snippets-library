<?php
/**
 * Redirect logged-in users without an active membership from the Membership Account page to the Membership Levels page.
 *
 * Logged-out visitors still go to the login page first, so members can log in and see their account.
 *
 * title: Redirect Non-Members Away From the Membership Account Page
 * layout: snippet
 * collection: frontend-pages
 * category: membership-account, redirection
 * link: https://www.paidmembershipspro.com/redirect-non-members-from-membership-account/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */
function my_pmpro_redirect_non_members_from_account_page( $url ) {
	// Keep the default redirect to the login page for logged-out visitors.
	if ( ! is_user_logged_in() ) {
		return $url;
	}

	// Send logged-in users without an active membership to the Membership Levels page.
	return pmpro_url( 'levels' );
}
add_filter( 'pmpro_account_preheader_redirect', 'my_pmpro_redirect_non_members_from_account_page' );
