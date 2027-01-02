<?php
/**
 * Remove the free or discounted trial when an existing member checks out for a new level.
 *
 * New members still get the trial. A logged-in user with an active membership level
 * pays the recurring amount at checkout, and their next payment is one billing cycle later.
 *
 * Requires Paid Memberships Pro 3.9 or later. Works with levels that have First Recurring
 * Payment set to "After a number of days" and an Initial Payment lower than the recurring amount.
 *
 * The trial is not removed for checkouts that use a discount code, or when the
 * level has a Billing Cycle Limit or a Custom Trial.
 *
 * title: Remove Trial Periods for Existing Members
 * layout: snippet
 * collection: checkout
 * category: subscriptions, trials
 * link: https://www.paidmembershipspro.com/remove-trial-period-for-existing-members/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

// Check whether the current user should skip this level's trial.
function my_pmpro_should_remove_trial( $level ) {
	// New members keep the trial.
	if ( ! is_user_logged_in() || ! pmpro_hasMembershipLevel() ) {
		return false;
	}

	// Let discount codes set their own pricing.
	if ( ! empty( $level->code_id ) ) {
		return false;
	}

	// A full initial payment would add a paid cycle to a billing limit or a custom trial.
	if ( ! empty( $level->billing_limit ) || ! empty( $level->trial_limit ) ) {
		return false;
	}

	// Only levels that cost less at checkout than the recurring amount have a trial to remove.
	if ( empty( $level->id ) || (float) $level->initial_payment >= (float) $level->billing_amount ) {
		return false;
	}

	// Only remove delays set as a number of days, not a specific date.
	return function_exists( 'pmpro_get_subscription_delay' ) && is_numeric( pmpro_get_subscription_delay( $level->id ) );
}

// Charge the recurring amount at checkout and remove the First Recurring Payment delay.
function my_pmpro_remove_trial_checkout_level( $level ) {
	if ( empty( $level ) || ! my_pmpro_should_remove_trial( $level ) ) {
		return $level;
	}

	$level->initial_payment = $level->billing_amount;

	// Without this date, PMPro starts the subscription one billing cycle after checkout.
	unset( $level->profile_start_date );

	// Read by the price text and order functions below.
	$level->trial_removed = 1;

	return $level;
}
add_filter( 'pmpro_checkout_level', 'my_pmpro_remove_trial_checkout_level', 5 );

// Show existing members the regular price on the levels page and at checkout.
function my_pmpro_remove_trial_level_cost_text( $cost, $level, $tags = true, $short = false ) {
	// Show admins the level's own settings in the WordPress dashboard.
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $cost;
	}

	// Leave existing memberships on the Membership Account page alone.
	if ( property_exists( $level, 'startdate' ) ) {
		return $cost;
	}

	$regular_level = clone $level;

	if ( empty( $level->trial_removed ) ) {
		if ( ! my_pmpro_should_remove_trial( $level ) ) {
			return $cost;
		}
		$regular_level->initial_payment = $level->billing_amount;
		unset( $regular_level->profile_start_date );
	} elseif ( ! empty( $level->profile_start_date ) ) {
		// Another plugin, like Proration, set its own first payment date.
		return $cost;
	}

	// PMPro leaves the First Recurring Payment sentence out for levels with a start date.
	$regular_level->startdate = current_time( 'timestamp' );

	return pmpro_getLevelCost( $regular_level, $tags, $short );
}
// Runs last because pmpro_getLevelCost() above already applies the other price text filters.
add_filter( 'pmpro_level_cost_text', 'my_pmpro_remove_trial_level_cost_text', 999, 4 );

// Flag the order when the trial was removed.
function my_pmpro_remove_trial_flag_order( $user_id, $order ) {
	$level = $order->getMembershipLevelAtCheckout();

	// Another plugin, like Proration, may have set its own first payment date.
	if ( ! empty( $level->trial_removed ) && empty( $level->profile_start_date ) && ! empty( $order->id ) ) {
		update_pmpro_membership_order_meta( $order->id, 'trial_removed', 1 );
	}
}
add_action( 'pmpro_checkout_before_change_membership_level', 'my_pmpro_remove_trial_flag_order', 10, 2 );

// Remove the trial's first payment date from the checkout emails for flagged orders.
function my_pmpro_remove_trial_email_data( $data, $email ) {
	$templates = array( 'checkout_paid', 'checkout_paid_admin', 'checkout_check', 'checkout_check_admin' );
	if ( empty( $email->template ) || ! in_array( $email->template, $templates, true ) || empty( $data['order_id'] ) ) {
		return $data;
	}

	$order = new MemberOrder( $data['order_id'] );
	if ( empty( $order->id ) || ! get_pmpro_membership_order_meta( $order->id, 'trial_removed', true ) ) {
		return $data;
	}

	// PMPro leaves the first payment date out of an existing membership's price.
	$level = pmpro_getSpecificMembershipLevelForUser( $order->user_id, $order->membership_id );
	if ( ! empty( $level ) ) {
		$data['membership_cost'] = pmpro_getLevelCost( $level );
	}

	return $data;
}
add_filter( 'pmpro_email_data', 'my_pmpro_remove_trial_email_data', 10, 2 );
