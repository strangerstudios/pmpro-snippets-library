<?php
/**
 * Show the regular price with strikethrough style next to a level's sale price.
 *
 * Set the level's price to the sale price, then update the level ID and prices below.
 * This changes $47.00 to ~$97.00~ $47.00 in the level cost text.
 *
 * title: Run a Sale on Your Membership Site and Show the Regular Price with Strikethrough Style
 * layout: snippet
 * collection: misc
 * category: level-cost-text, frontend-pages
 * link: https://www.paidmembershipspro.com/run-sale-membership-site-show-regular-price-strikethrough-style/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Add the crossed-out regular price before the sale price in the level cost text.
 *
 * @param string $text  The level cost text.
 * @param object $level The membership level object.
 * @param bool   $tags  Not checked, so the crossed-out price also shows in level shortcodes.
 * @param bool   $short Whether the short version of the cost text is shown.
 * @return string The level cost text with the regular price crossed out.
 */
function my_pmpro_level_cost_text_sale_strikethrough( $text, $level, $tags, $short ) {
	// Leave the cost text alone in the WordPress admin.
	if ( is_admin() ) {
		return $text;
	}

	// Adjust for your level ID and prices.
	if ( 2 === (int) $level->id ) {
		$regular_price       = pmpro_formatPrice( 97 );
		$sale_price          = pmpro_formatPrice( 47 );
		$strikethrough_price = '<span style="text-decoration: line-through">' . $regular_price . '</span> ' . $sale_price;
		$text                = str_replace( $sale_price, $strikethrough_price, $text );
	}

	return $text;
}
add_filter( 'pmpro_level_cost_text', 'my_pmpro_level_cost_text_sale_strikethrough', 10, 4 );
