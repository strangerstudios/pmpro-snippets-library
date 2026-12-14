<?php
/**
 * Add a "Membership Level" column to the event registrations CSV export.
 * Applies to the built-in events module in the Events for Members-Only Add On (v2.0+), exported from Events > Registrations.
 * Members with more than one level get every level name, separated by commas.
 *
 * title: Add Membership Level to the Event Registrations CSV Export
 * layout: snippet
 * collection: add-ons
 * category: events, export, csv
 * link: https://www.paidmembershipspro.com/add-membership-level-events-registrations-csv/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Add the column header.
 *
 * @param array $columns The export columns, keyed by column name.
 * @return array
 */
function my_pmpro_events_export_level_column( $columns ) {
	$columns['membership_level'] = 'Membership Level';

	return $columns;
}
add_filter( 'pmpro_events_export_registrations_columns', 'my_pmpro_events_export_level_column' );

/**
 * Fill in the member's current level names for each row.
 *
 * @param array                          $row          The row, keyed to match the columns.
 * @param PMProEvents_Event_Registration $registration The registration.
 * @return array
 */
function my_pmpro_events_export_level_row( $row, $registration ) {
	$row['membership_level'] = '';

	if ( ! function_exists( 'pmpro_getMembershipLevelsForUser' ) ) {
		return $row;
	}

	$levels = pmpro_getMembershipLevelsForUser( $registration->user_id );
	if ( ! empty( $levels ) ) {
		$row['membership_level'] = implode( ', ', wp_list_pluck( $levels, 'name' ) );
	}

	return $row;
}
add_filter( 'pmpro_events_export_registrations_row', 'my_pmpro_events_export_level_row', 10, 2 );
