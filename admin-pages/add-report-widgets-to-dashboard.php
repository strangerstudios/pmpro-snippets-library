<?php
/**
 * Show Paid Memberships Pro reports as widgets on the WordPress admin Dashboard.
 *
 * title: Show membership reports on the WordPress Dashboard
 * layout: snippet
 * collection: admin-pages
 * category: admin, reports
 * link: https://www.paidmembershipspro.com/show-members-reports-wordpress-admin-dashboard/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Add one WordPress Dashboard widget for each PMPro report.
 *
 * Each report gets its own widget, so you can drag, collapse, or hide it
 * the same way as any other Dashboard widget.
 *
 * @return void
 */
function my_pmpro_add_report_widgets_to_dashboard() {
	// Stop if PMPro is not active or the current user cannot view PMPro reports.
	if ( ! defined( 'PMPRO_VERSION' ) || ! current_user_can( 'pmpro_reports' ) ) {
		return;
	}

	// The reports to show, in order. Delete a line to hide that report.
	$reports = array(
		'sales'       => __( 'Sales and Revenue', 'pmpro-snippets-library' ),
		'memberships' => __( 'Membership Stats', 'pmpro-snippets-library' ),
		'login'       => __( 'Visits, Views, and Logins', 'pmpro-snippets-library' ),
	);

	foreach ( $reports as $report_slug => $widget_title ) {
		// PMPro names each report widget function pmpro_report_{slug}_widget().
		$callback = 'pmpro_report_' . $report_slug . '_widget';

		// Skip any report that is not available on this site.
		if ( ! function_exists( $callback ) ) {
			continue;
		}

		wp_add_dashboard_widget(
			'my_pmpro_dashboard_report_' . $report_slug,
			$widget_title,
			$callback
		);
	}
}
add_action( 'wp_dashboard_setup', 'my_pmpro_add_report_widgets_to_dashboard' );
