<?php
/**
 * Prevents late-year signups from getting a shrinking membership term when a
 * level is set to expire on the same date each year.
 *
 * title: Automatically adjust a yearly expiration date to next year after a chosen month.
 * layout: snippet
 * collection: add-ons, pmpro-set-expiration-dates
 * category: expiration date
 * link: https://www.paidmembershipspro.com/adjust-the-set-expiration-year-after-a-specific-month/
 *
 * Requires Paid Memberships Pro v3.9 or later. A level that expires on the same
 * date each year stores a date pattern like "Y-12-31", where "Y" (or "Y1") means
 * the next time that date comes around and "Y2" means that date in the next
 * calendar year. Once the site's current month reaches $cutoff_month, this
 * recipe changes "Y" or "Y1" to "Y2" so new signups expire next year instead.
 * Patterns with a month token (like "Y-M-01") and fixed dates are not changed.
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Roll a yearly expiration date pattern forward to next year after the cutoff month.
 *
 * @param string $raw_date The expiration date pattern, uppercased, before it is resolved.
 * @return string The date pattern to resolve.
 */
function my_pmpro_adjust_expiration_year_after_month( $raw_date ) {

	// No set expiration date configured, nothing to adjust.
	if ( empty( $raw_date ) ) {
		return $raw_date;
	}

	// First month (1-12) that rolls new signups forward to next year. Inclusive:
	// this month and every month after it roll forward.
	$cutoff_month = 10; // October.

	$current_month = (int) current_time( 'n' );

	if ( $current_month >= $cutoff_month ) {
		// Only "Y-MM-DD" or "Y1-MM-DD" patterns with a numeric month.
		$raw_date = preg_replace( '/^Y1?-(\d{1,2}-\d{1,2})$/', 'Y2-$1', $raw_date );
	}

	return $raw_date;
}
add_filter( 'pmprosed_expiration_date_raw', 'my_pmpro_adjust_expiration_year_after_month' );
