<?php
/**
 * Send an extra, earlier renewal reminder for subscriptions that renew once a year (or less often).
 *
 * PMPro's default reminder still goes out 7 days before every renewal payment.
 * This adds a second reminder 30 days before the renewal, for yearly subscriptions only.
 * Change 30 to match the reminder timing you state at checkout.
 *
 * title: Send an earlier renewal reminder for annual subscriptions
 * layout: snippet
 * collection: email
 * category: emails, renewals
 * link: https://www.paidmembershipspro.com/uk-subscription-rules/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */
function my_pmpro_add_early_annual_reminder( $emails ) {
	$emails[30] = 'membership_recurring';
	return $emails;
}
add_filter( 'pmpro_upcoming_recurring_payment_reminder', 'my_pmpro_add_early_annual_reminder' );

/**
 * Only send the early reminder when the subscription renews yearly or less often.
 */
function my_pmpro_early_reminder_annual_only( $send_email, $subscription, $days ) {
	// This is the regular 7-day reminder. Leave it alone.
	if ( $days < 7 ) {
		return $send_email;
	}

	$period = $subscription->get_cycle_period();
	$number = (int) $subscription->get_cycle_number();

	$renews_yearly = ( 'Year' === $period )
		|| ( 'Month' === $period && $number >= 12 )
		|| ( 'Week' === $period && $number >= 52 )
		|| ( 'Day' === $period && $number >= 365 );

	return $renews_yearly ? $send_email : false;
}
add_filter( 'pmpro_send_recurring_payment_reminder_email', 'my_pmpro_early_reminder_annual_only', 10, 3 );
