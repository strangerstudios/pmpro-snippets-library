<?php
/**
 * Email the site admin when an event fills up.
 * Applies to the built-in events module in the Events for Members-Only Add On (v2.0+), for events with a capacity set.
 * The email goes out each time the last open seat is taken.
 *
 * title: Email the Admin When an Event Is Full
 * layout: snippet
 * collection: add-ons
 * category: events, email, admin
 * link: https://www.paidmembershipspro.com/email-admin-when-event-is-full/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */
function my_pmpro_events_email_admin_when_full( $registration, $event ) {
	$capacity = $event->get_capacity();

	// A capacity of 0 means unlimited.
	if ( empty( $capacity ) ) {
		return;
	}

	// The count is cached from before this registration was saved.
	$event->flush_registration_count();

	if ( $event->get_registration_count() !== $capacity ) {
		return;
	}

	$subject = sprintf( 'Event full: %s', $event->get_title_text() );

	$message  = sprintf( '"%s" has reached its capacity of %d.', $event->get_title_text(), $capacity ) . "\n\n";
	$message .= sprintf( 'Event: %s', $event->get_permalink() ) . "\n";
	$message .= sprintf( 'Registrations: %s', pmpro_events_get_registrations_url( $event->get_id() ) ) . "\n";

	wp_mail( get_option( 'admin_email' ), $subject, $message );
}
add_action( 'pmpro_events_registration_complete', 'my_pmpro_events_email_admin_when_full', 10, 2 );
