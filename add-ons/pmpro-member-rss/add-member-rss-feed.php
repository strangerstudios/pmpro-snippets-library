<?php
/** 
 * Create your own member RSS feed
 * 
 * Extra feeds format:
 * $feeds["Label"] = Feed URL
 * Use plain feed URLs. The Add On adds each member's authentication to them.
 *
 * title: Create your own member RSS feed
 * layout: snippet
 * collection: add-ons, pmpro-member-rss
 * category: rss, rss-feed
 * link: https://www.paidmembershipspro.com/add-ons/pmpro-member-rss/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

function my_pmpromrss_feeds( $feeds ) {
	// Recent posts by the current user.
	global $current_user;
	$feeds['My Recent Posts'] = home_url( '/author/' . $current_user->user_login . '/feed/' );

	// Recent posts from the "members" category.
	$feeds['Members Feed'] = home_url( '/category/members/feed/' );

	return $feeds;
}
add_filter( 'pmpromrss_feeds', 'my_pmpromrss_feeds' );
