<?php
/**
 * Show a bar at the bottom of your site that promotes the next upcoming event.
 * The bar appears the Tuesday of the event's week (or 48 hours ahead for events early in the week), changes when the event starts, and disappears when it ends.
 * Visitors can close the bar for an event. To leave an event out of the bar, check the box in the Event Bar panel when editing the event.
 * Requires the built-in events module in the Events for Members-Only Add On (v2.0+).
 *
 * title: Show an Upcoming Event Bar on Your Membership Site
 * layout: snippet
 * collection: add-ons
 * category: events, banner, promotion
 * link: TBD
 *
 * Page caching: the page holds the next few events and their times, and the visitor's browser decides what to show.
 * Don't serve pages cached for logged-in members to other visitors, since they can include members-only events.
 *
 * Give each event an end date, and an end time unless it lasts all day. Without one, the bar may disappear as soon as the event starts.
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Settings for the event bar. Edit these values to change when and where it shows.
 */
function my_pmpro_event_bar_get_settings() {
	return array(
		'show_day'      => 2, // Day of the event's week to start showing the bar. 1 is Monday, 7 is Sunday.
		'show_hour'     => 6, // Hour to start showing the bar, from 0 to 23, in the event's timezone.
		'min_hours'     => 48, // Always show the bar at least this many hours before the event.
		'limit'         => 5, // Number of upcoming events to include in each page.
		'post_types'    => array( 'post', 'page' ), // Post types to show the bar on.
		'exclude_pages' => array( 'levels', 'checkout', 'account', 'login' ), // PMPro pages to hide the bar on.
	);
}

/**
 * Get the next upcoming events this visitor can access, leaving out events hidden from the bar.
 */
function my_pmpro_event_bar_get_events( $limit ) {
	// This class only loads when the built-in events module is on.
	if ( $limit < 1 || ! class_exists( 'PMProEvents_Event' ) ) {
		return array();
	}

	// Look further ahead when skipped events leave too few to show.
	$query_limit = $limit;
	do {
		$found  = PMProEvents_Event::get_events( array(
			'timeframe' => 'upcoming',
			'limit'     => $query_limit,
		) );
		$events = array_filter( $found, function ( $event ) {
			return $event->get_date( 'start' ) && $event->user_can_access() && ! get_post_meta( $event->get_id(), '_my_pmpro_event_bar_hide', true );
		} );

		$has_more     = count( $found ) >= $query_limit;
		$query_limit *= 2;
	} while ( count( $events ) < $limit && $has_more );

	return array_slice( $events, 0, $limit );
}

/**
 * Get the timestamp when the bar starts showing for an event.
 */
function my_pmpro_event_bar_get_show_time( $start, $settings ) {
	$show_day = clone $start;
	$show_day->setISODate( (int) $start->format( 'o' ), (int) $start->format( 'W' ), $settings['show_day'] );
	$show_day->setTime( $settings['show_hour'], 0 );

	return min( $show_day->getTimestamp(), $start->getTimestamp() - $settings['min_hours'] * HOUR_IN_SECONDS );
}

/**
 * Get the timestamp when the bar stops showing for an event.
 */
function my_pmpro_event_bar_get_end_time( $event, $start ) {
	$end = $event->get_date( 'end' );
	if ( $end ) {
		return $end->getTimestamp();
	}

	if ( $event->all_day ) {
		$end = clone $start;
		return $end->setTime( 23, 59, 59 )->getTimestamp();
	}

	return $start->getTimestamp() + HOUR_IN_SECONDS;
}

/**
 * Format an event's start, such as "Friday, December 18th at 9am EST".
 */
function my_pmpro_event_bar_format_date( $event, $start ) {
	if ( $event->all_day ) {
		return $start->format( 'l, F jS' );
	}

	return $start->format( '00' === $start->format( 'i' ) ? 'l, F jS \a\t ga T' : 'l, F jS \a\t g:ia T' );
}

/**
 * Output the bar. It stays hidden until the script finds an event to show.
 */
function my_pmpro_event_bar_output() {
	global $pmpro_pages;

	$settings = my_pmpro_event_bar_get_settings();

	if ( ! is_singular( $settings['post_types'] ) ) {
		return;
	}

	foreach ( $settings['exclude_pages'] as $page ) {
		if ( ! empty( $pmpro_pages[ $page ] ) && is_page( $pmpro_pages[ $page ] ) ) {
			return;
		}
	}

	$items = array();
	foreach ( my_pmpro_event_bar_get_events( $settings['limit'] ) as $event ) {
		$start    = $event->get_date( 'start' );
		$url      = $event->get_permalink();

		$has_link = $event->is_virtual() && $event->virtual_url;

		// Events with registration link to the event page, which shows the meeting link to attendees.
		$live_url = $has_link && ! $event->has_registration() ? $event->virtual_url : $url;

		$items[] = array(
			'key'         => $event->get_id() . '-' . $start->getTimestamp(),
			'show'        => my_pmpro_event_bar_get_show_time( $start, $settings ),
			'start'       => $start->getTimestamp(),
			'end'         => my_pmpro_event_bar_get_end_time( $event, $start ),
			'title'       => $event->get_title_text(),
			'date'        => my_pmpro_event_bar_format_date( $event, $start ),
			'button'      => 'See Details',
			'url'         => esc_url_raw( $url ),
			'live_label'  => $has_link ? 'Live now:' : 'Happening now:',
			'live_button' => $has_link ? 'Join Now' : 'See Details',
			'live_url'    => esc_url_raw( $live_url ),
		);
	}

	if ( empty( $items ) ) {
		return;
	}
	?>
	<style>
		.my-event-bar {
			--my-event-bar-background: #222;
			--my-event-bar-text: #fff;
			align-items: center;
			background: var(--my-event-bar-background);
			bottom: 0;
			box-shadow: 0 0 10px rgba(0, 0, 0, 0.35);
			box-sizing: border-box;
			color: var(--my-event-bar-text);
			display: flex;
			font-size: 16px;
			gap: 12px;
			left: 0;
			line-height: 1.5;
			padding: 16px 20px;
			position: fixed;
			right: 0;
			z-index: 99999;
		}
		.my-event-bar[hidden] {
			display: none;
		}
		.my-event-bar a,
		.my-event-bar a:hover,
		.my-event-bar a:focus,
		.my-event-bar a:visited {
			color: inherit;
			flex: 1;
			text-align: center;
			text-decoration: none;
		}
		.my-event-bar [data-bar="button"] {
			text-decoration: underline;
			text-underline-offset: 3px;
			white-space: nowrap;
		}
		.my-event-bar a:hover [data-bar="button"] {
			text-decoration-thickness: 2px;
		}
		.my-event-bar button,
		.my-event-bar button:hover,
		.my-event-bar button:focus {
			background: transparent;
			border: 0;
			box-shadow: none;
			color: inherit;
			cursor: pointer;
			flex: none;
			font: 400 24px/1 sans-serif;
			height: 32px;
			min-width: 0;
			padding: 0;
			width: 32px;
		}
		.my-event-bar a:focus-visible,
		.my-event-bar button:focus-visible {
			outline: 2px solid currentColor;
			outline-offset: 2px;
		}
		@media print {
			.my-event-bar {
				display: none;
			}
		}
	</style>
	<div id="my-event-bar" class="my-event-bar" role="region" aria-label="Upcoming event" hidden>
		<a href="#"><strong data-bar="title"></strong> <span data-bar="date"></span> <strong data-bar="button"></strong></a>
		<button type="button" aria-label="Close">&times;</button>
	</div>
	<script>
	( function ( items ) {
		const bar = document.getElementById( 'my-event-bar' );
		const storageKey = 'my_event_bar_closed';
		let current = null;
		let closed = '';

		// localStorage throws when the browser blocks it.
		try { closed = localStorage.getItem( storageKey ) || ''; } catch ( e ) {}

		function setText( name, text ) {
			bar.querySelector( '[data-bar="' + name + '"]' ).textContent = text;
		}

		function update() {
			const now = Date.now() / 1000;
			current = items.find( function ( item ) { return now >= item.show && now < item.end; } );

			if ( ! current || current.key === closed ) {
				bar.hidden = true;
				return;
			}

			const live = now >= current.start;
			setText( 'title', live ? current.live_label + ' ' + current.title : current.title );
			setText( 'date', live ? '' : current.date );
			setText( 'button', live ? current.live_button : current.button );
			bar.querySelector( 'a' ).href = live ? current.live_url : current.url;
			bar.hidden = false;
		}

		bar.querySelector( 'button' ).addEventListener( 'click', function () {
			closed = current.key;
			try { localStorage.setItem( storageKey, closed ); } catch ( e ) {}
			update();
		} );

		update();
		setInterval( update, 30000 );
	} )( <?php echo wp_json_encode( $items, JSON_HEX_TAG | JSON_HEX_AMP ); ?> );
	</script>
	<?php
}
add_action( 'wp_footer', 'my_pmpro_event_bar_output' );

/**
 * Add a checkbox to the event editor to keep an event out of the bar.
 */
function my_pmpro_event_bar_add_meta_box() {
	add_meta_box( 'my-pmpro-event-bar', 'Event Bar', 'my_pmpro_event_bar_meta_box', 'pmpro_event', 'side' );
}
add_action( 'add_meta_boxes_pmpro_event', 'my_pmpro_event_bar_add_meta_box' );

/**
 * Output the event bar checkbox.
 */
function my_pmpro_event_bar_meta_box( $post ) {
	wp_nonce_field( 'my_pmpro_event_bar', 'my_pmpro_event_bar_nonce' );
	?>
	<label>
		<input type="checkbox" name="my_pmpro_event_bar_hide" value="1" <?php checked( get_post_meta( $post->ID, '_my_pmpro_event_bar_hide', true ), '1' ); ?> />
		Don't show this event in the bar
	</label>
	<?php
}

/**
 * Save the event bar checkbox.
 */
function my_pmpro_event_bar_save_meta_box( $post_id ) {
	$nonce = isset( $_POST['my_pmpro_event_bar_nonce'] ) ? sanitize_key( $_POST['my_pmpro_event_bar_nonce'] ) : '';
	if ( ! wp_verify_nonce( $nonce, 'my_pmpro_event_bar' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( ! empty( $_POST['my_pmpro_event_bar_hide'] ) ) {
		update_post_meta( $post_id, '_my_pmpro_event_bar_hide', '1' );
	} else {
		delete_post_meta( $post_id, '_my_pmpro_event_bar_hide' );
	}
}
add_action( 'save_post_pmpro_event', 'my_pmpro_event_bar_save_meta_box' );
