<?php
/**
 * Set a member price for each variation of a WooCommerce variable product, per membership level.
 * Update the $membership_prices array with your level IDs, variation IDs and prices.
 * Requires the PMPro WooCommerce Integration Add On: https://www.paidmembershipspro.com/add-ons/pmpro-woocommerce/
 *
 * title: Set custom pricing for variable products per level
 * layout: snippet
 * collection: add-ons
 * category: pmpro-woocommerce
 * link: https://www.paidmembershipspro.com/set-woocommerce-variable-product-prices-per-membership-level/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Use a custom member price for product variations.
 *
 * @param float      $discount_price The price after the Add On's member pricing and discounts.
 * @param int|null   $level_id       The level ID behind the Add On's level price, if any.
 * @param float      $original_price The price before any membership pricing.
 * @param WC_Product $product        The product or variation being priced.
 * @return float The price to charge.
 */
function my_pmpro_member_pricing_for_variations( $discount_price, $level_id, $original_price, $product ) {
	// Only change the price of product variations.
	if ( ! is_object( $product ) || ! $product->is_type( 'variation' ) ) {
		return $discount_price;
	}

	// Member prices: level ID => array( variation ID => price ).
	$membership_prices = array(
		1 => array( // Level 1 prices.
			1121 => 10.00, // Variation 1121.
			1122 => 15.00, // Variation 1122.
			1123 => 20.00, // Variation 1123.
			1124 => 65.00, // Variation 1124.
		),
		3 => array( // Level 3 prices.
			1121 => 15.00,
			1122 => 20.00,
			1123 => 25.00,
			1124 => 40.00,
		),
	);

	// Levels the shopper already has.
	$level_ids   = array();
	$user_levels = pmpro_getMembershipLevelsForUser( get_current_user_id() );
	if ( ! empty( $user_levels ) ) {
		$level_ids = wp_list_pluck( $user_levels, 'id' );
	}

	// Levels the shopper is buying with a membership product in this cart.
	if ( apply_filters( 'pmprowoo_apply_cart_level_discounts', true, $product ) && function_exists( 'WC' ) && is_object( WC()->cart ) ) {
		$product_levels = get_option( '_pmprowoo_product_levels', array() );
		foreach ( WC()->cart->get_cart_contents() as $cart_item ) {
			if ( ! empty( $product_levels[ $cart_item['product_id'] ] ) ) {
				$level_ids[] = $product_levels[ $cart_item['product_id'] ];
			}
		}
	}

	// Find the lowest price set for this variation across those levels.
	$variation_id = $product->get_id();
	$member_price = null;
	foreach ( array_unique( array_map( 'intval', $level_ids ) ) as $id ) {
		if ( isset( $membership_prices[ $id ][ $variation_id ] ) ) {
			$price = (float) $membership_prices[ $id ][ $variation_id ];
			if ( null === $member_price || $price < $member_price ) {
				$member_price = $price;
			}
		}
	}

	// No price set for this variation and these levels: keep the Add On's price.
	if ( null === $member_price ) {
		return $discount_price;
	}

	// Charge whichever is lower: this price or the Add On's discounted price.
	return min( $member_price, (float) $discount_price );
}
add_filter( 'pmprowoo_get_membership_price', 'my_pmpro_member_pricing_for_variations', 10, 4 );
