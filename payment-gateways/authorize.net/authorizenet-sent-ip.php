<?php
/**
 * Send user's IP to authorize.net for fraud detection.
 *
 * title: Send user's IP to authorize.net for fraud detection.
 * layout: snippet
 * collection: payment-gateways, authorize.net
 * category: IP, anti-fraud
 * link: https://www.paidmembershipspro.com/gateway/authorize-net/
 * Status: Retired — recipe post retired; PMPro's Authorize.net integration is deprecated. Switch to a supported gateway. Kept for reference.
 */

function my_pmpro_authorizenet_post_values_send_ip( $post_values ) {
	$post_values['x_customer_ip'] = $_SERVER['REMOTE_ADDR'];
	return $post_values;
}
add_filter( 'pmpro_authorizenet_post_values', 'my_pmpro_authorizenet_post_values_send_ip' );
