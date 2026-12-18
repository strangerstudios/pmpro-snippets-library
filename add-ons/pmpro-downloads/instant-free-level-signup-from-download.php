<?php
/**
 * Instantly sign logged-in users up for a free level when they click "Join Now"
 * on a restricted PMPro Download, skipping the membership checkout form.
 *
 * title: Instant Free Level Signup From a Locked Download
 * layout: snippet
 * collection: add-ons, pmpro-downloads
 * category: downloads, checkout
 * link: TBD
 *
 * Requires: Paid Memberships Pro, PMPro Downloads Add On.
 *
 * How it works: the locked download templates link "Join Now" to the checkout
 * page for the single level that grants access. For eligible users, this snippet
 * swaps that link for a button that POSTs a small form to the checkout page,
 * the same way the Signup Shortcode Add On does. The form carries the level,
 * PMPro's checkout nonce, and submit-checkout, so PMPro core processes it as a
 * normal checkout (creating a $0 order, assigning the level, running checkout
 * hooks, and sending the standard emails). The user is then sent back to the
 * page they were on, and the file starts downloading automatically if the site
 * serves it as an attachment (see MY_PMPRODL_AUTO_DOWNLOAD). Files served inline
 * (images by default, per the pmpro_restricted_file_content_disposition filter)
 * are left for the user to open with the Download button.
 *
 * It deliberately leaves the normal checkout link in place when:
 *  - the user is not logged in;
 *  - the level is not free, or does not allow signups;
 *  - the user already has the level;
 *  - joining would replace a level the user holds in a single-select level group;
 *  - checkout would need input the button can't send: a Terms of Service
 *    checkbox, a captcha (not yet passed this session), or a required user field
 *    for the level;
 *  - more than one level grants access (the templates show "View Membership
 *    Levels" instead of "Join Now" in that case).
 *
 * If some other checkout check fails (e.g. from another Add On), the user lands
 * on the checkout page with that message and can finish there.
 *
 * Note: the form carries PMPro's checkout nonce, so pages containing downloads
 * should not be served from a full page cache to logged-in users. A stale nonce
 * shows a "Nonce security check failed" message on the checkout page.
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

// Set to false to only send the user back to the page, without starting the download automatically.
if ( ! defined( 'MY_PMPRODL_AUTO_DOWNLOAD' ) ) {
	define( 'MY_PMPRODL_AUTO_DOWNLOAD', true );
}

/**
 * Should we offer instant signup for this level to this user?
 *
 * @param int $level_id The membership level ID.
 * @param int $user_id The user ID.
 * @return bool True if we can sign the user up without the checkout form.
 */
function my_pmprodl_can_instant_join( $level_id, $user_id ) {
	$level_id = (int) $level_id;

	// pmpro_get_membership_levels_for_user_in_group() was added in PMPro 3.4. On older versions, keep the normal checkout link.
	if ( empty( $user_id ) || empty( $level_id ) || ! function_exists( 'pmpro_get_membership_levels_for_user_in_group' ) ) {
		return false;
	}

	// The user already has this level.
	if ( pmpro_hasMembershipLevel( $level_id, $user_id ) ) {
		return false;
	}

	// Use pmpro_getLevel() rather than pmpro_getLevelAtCheckout(), which resets the global $pmpro_level.
	$level = pmpro_getLevel( $level_id );
	if ( empty( $level ) || empty( $level->allow_signups ) || ! pmpro_isLevelFree( $level ) ) {
		return false;
	}

	// Don't silently swap out an existing (possibly paid) level in a single-select group.
	$group_id = pmpro_get_group_id_for_level( $level_id );
	$group    = pmpro_get_level_group( $group_id );
	if ( ! empty( $group ) && empty( $group->allow_multiple_selections ) && ! empty( pmpro_get_membership_levels_for_user_in_group( $user_id, $group_id ) ) ) {
		return false;
	}

	// The checkout form needs input from the user, so use the normal checkout page.
	if ( my_pmprodl_checkout_needs_input( $level_id ) ) {
		return false;
	}

	return true;
}

/**
 * Would checkout for this level halt without input the button can't send?
 *
 * Mirrors the core checks for a Terms of Service checkbox, captcha, and required user fields.
 *
 * @param int $level_id The membership level ID.
 * @return bool True if the user needs to fill out the checkout form.
 */
function my_pmprodl_checkout_needs_input( $level_id ) {
	// Terms of Service checkbox. Core requires it on every checkout, even for users who agreed before.
	$tospage = get_option( 'pmpro_tospage' );
	if ( ! empty( $tospage ) && ! empty( get_post( $tospage ) ) ) {
		return true;
	}

	// Captcha, unless already passed this session.
	// pmpro_captcha() picks the one captcha service in PMPro 3.9+. Before that, reCAPTCHA and
	// Cloudflare Turnstile were separate settings, and checkout required each one that was on.
	if ( function_exists( 'pmpro_captcha' ) ) {
		$captchas = array_filter( array( pmpro_captcha() ) );
	} else {
		$captchas = array();
		if ( get_option( 'pmpro_recaptcha' ) ) {
			$captchas[] = 'recaptcha';
		}
		if ( get_option( 'pmpro_cloudflare_turnstile' ) ) {
			$captchas[] = 'turnstile';
		}
	}
	foreach ( $captchas as $captcha ) {
		if ( 'recaptcha' === $captcha ) {
			if ( ! function_exists( 'pmpro_recaptcha_is_validated' ) || true !== pmpro_recaptcha_is_validated() ) {
				return true;
			}
		} elseif ( 'turnstile' === $captcha ) {
			if ( ! pmpro_get_session_var( 'pmpro_cloudflare_turnstile_validated' ) ) {
				return true;
			}
		} else {
			// Some other captcha service. We can't tell whether it has been passed.
			return true;
		}
	}

	// Required user fields shown at checkout for this level.
	// Mirrors PMPro_Field_Group::get_fields_to_display(), which we can't call here because
	// it reads the level from the request via pmpro_getLevelAtCheckout() and resets the global $pmpro_level.
	if ( class_exists( 'PMPro_Field_Group' ) ) {
		foreach ( PMPro_Field_Group::get_all() as $field_group ) {
			foreach ( $field_group->get_fields() as $field ) {
				if ( empty( $field->required ) || in_array( $field->profile, array( 'only', 'only_admin' ), true ) ) {
					continue;
				}

				if ( ! empty( $field->levels ) && ! in_array( (int) $level_id, $field->levels, true ) ) {
					continue;
				}

				return true;
			}
		}
	}

	return false;
}

/**
 * Swap eligible "Join Now" checkout links in PMPro Downloads output for checkout form buttons.
 *
 * The button keeps the link's classes and contents so it looks the same, and points at its form
 * via the form attribute. The form itself goes after the markup, since the card template wraps
 * the link in a <p> and forms can't be nested in paragraphs.
 *
 * Only links inside a locked download's wrapper are swapped. Each locked download renders exactly
 * one locked wrapper, so the Nth locked wrapper belongs to the Nth locked download recorded by
 * my_pmprodl_record_locked_download().
 *
 * @param string $html The rendered download markup.
 * @return string The markup with any eligible checkout links swapped out.
 */
function my_pmprodl_rewrite_join_links( $html ) {
	global $my_pmprodl_locked_downloads;
	static $form_count = 0;

	// Take the locked download IDs recorded while this output rendered, and stop recording.
	$locked_downloads            = is_array( $my_pmprodl_locked_downloads ) ? $my_pmprodl_locked_downloads : array();
	$my_pmprodl_locked_downloads = null;

	if ( ! is_user_logged_in() || empty( $html ) || ! function_exists( 'pmpro_url' ) || false === strpos( $html, 'pmpro_download-locked' ) ) {
		return $html;
	}

	// Downloads in a level's confirmation message are printed through wp_kses_post(), which strips
	// the form inputs and the button's form attribute. Keep the normal links there.
	if ( doing_filter( 'pmpro_confirmation_message' ) ) {
		return $html;
	}

	// Find each download's wrapper (link, card, or button template), in order, and note which are locked.
	$wrappers     = array();
	$locked_count = 0;
	if ( preg_match_all( '#\sclass="([^"]*)"#', $html, $class_matches, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $class_matches[1] as $class_match ) {
			$classes = preg_split( '#\s+#', $class_match[0], -1, PREG_SPLIT_NO_EMPTY );
			if ( ! array_intersect( $classes, array( 'pmpro_download-link', 'pmpro_download-card', 'pmpro_download-button' ) ) ) {
				continue;
			}

			$locked     = in_array( 'pmpro_download-locked', $classes, true );
			$wrappers[] = array(
				'offset'       => $class_match[1],
				'locked_index' => $locked ? $locked_count++ : null,
			);
		}
	}

	// If the IDs don't line up with the markup, don't guess. The user just won't get the automatic download.
	if ( count( $locked_downloads ) !== $locked_count ) {
		$locked_downloads = array();
	}

	// Checkout links in the templates are built with pmpro_url( 'checkout', '?pmpro_level=N' ).
	$checkout_url = pmpro_url( 'checkout' );
	if ( empty( $checkout_url ) ) {
		return $html;
	}

	// Send the user back to the page holding the download once they have joined.
	// If there's no post (e.g. a 404 page), use the current URL. REQUEST_URI already includes any
	// subdirectory WordPress is installed in, so don't pass it through home_url().
	$redirect_to = get_permalink();
	if ( empty( $redirect_to ) && ! empty( $_SERVER['HTTP_HOST'] ) && ! empty( $_SERVER['REQUEST_URI'] ) ) {
		$redirect_to = esc_url_raw( set_url_scheme( 'http://' . wp_unslash( $_SERVER['HTTP_HOST'] ) . wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
	}

	$forms    = '';
	$new_html = preg_replace_callback(
		'#<a\s([^>]*)>(.*?)</a>#s',
		function ( $matches ) use ( $wrappers, $checkout_url, $redirect_to, $locked_downloads, &$forms, &$form_count ) {
			// Matches come with their offsets (PREG_OFFSET_CAPTURE), so keep the offset and use the strings.
			$offset  = $matches[0][1];
			$matches = array_column( $matches, 0 );

			// Which download wrapper is this link in? Only swap links in locked downloads.
			$wrapper = null;
			foreach ( $wrappers as $candidate ) {
				if ( $candidate['offset'] > $offset ) {
					break;
				}
				$wrapper = $candidate;
			}
			if ( null === $wrapper || null === $wrapper['locked_index'] ) {
				return $matches[0];
			}

			if ( ! preg_match( '#\shref="([^"]*)"#', ' ' . $matches[1], $href_match ) ) {
				return $matches[0];
			}

			// Is this a checkout link for a single level? Compare the full URL, so plain permalinks (?page_id=N) work too.
			$href = html_entity_decode( $href_match[1] );
			if ( remove_query_arg( 'pmpro_level', $href ) !== $checkout_url ) {
				return $matches[0];
			}

			parse_str( (string) wp_parse_url( $href, PHP_URL_QUERY ), $query );
			$level_id = empty( $query['pmpro_level'] ) ? 0 : (int) $query['pmpro_level'];
			if ( ! my_pmprodl_can_instant_join( $level_id, get_current_user_id() ) ) {
				return $matches[0];
			}

			$form_id     = 'my-pmprodl-join-' . ++$form_count;
			$download_id = isset( $locked_downloads[ $wrapper['locked_index'] ] ) ? $locked_downloads[ $wrapper['locked_index'] ] : 0;

			// Keep the link's classes. Plain links (the "link" template) get reset to look like a link.
			$class = preg_match( '#\sclass="([^"]*)"#', ' ' . $matches[1], $class_match ) ? $class_match[1] : '';
			$style = empty( $class ) ? ' style="background:none;border:0;padding:0;margin:0;font:inherit;color:inherit;text-decoration:underline;cursor:pointer;"' : '';

			$button = '<button type="submit" form="' . esc_attr( $form_id ) . '" class="' . esc_attr( $class ) . '"' . $style . '>' . $matches[2] . '</button>';

			$forms .= '<form id="' . esc_attr( $form_id ) . '" class="my-pmprodl-join-form" action="' . esc_url( $checkout_url ) . '" method="post" hidden style="display:none;">'
				. '<input type="hidden" name="pmpro_level" value="' . (int) $level_id . '" />'
				. '<input type="hidden" name="my_pmprodl_join" value="1" />'
				. '<input type="hidden" name="pmprodl_download" value="' . (int) $download_id . '" />'
				. ( empty( $redirect_to ) ? '' : '<input type="hidden" name="redirect_to" value="' . esc_url( $redirect_to ) . '" />' )
				. '<input type="hidden" name="pmpro_checkout_nonce" value="' . esc_attr( wp_create_nonce( 'pmpro_checkout_nonce' ) ) . '" />'
				. '<input type="hidden" name="submit-checkout" value="1" />'
				. '</form>';

			return $button;
		},
		$html,
		-1,
		$replaced, // Unused, but needed to reach the flags argument (it's passed by reference, so it can't be null).
		PREG_OFFSET_CAPTURE
	);

	// Once per page, stop double clicks from submitting a join form twice. Core's checkout page
	// does the same for its own submit button, but these buttons aren't on that page.
	static $script_added = false;
	if ( ! empty( $forms ) && ! $script_added ) {
		$script_added = true;
		$forms       .= '<script>document.addEventListener( "submit", function( e ) {'
			. 'var form = e.target;'
			. 'if ( ! form.classList || ! form.classList.contains( "my-pmprodl-join-form" ) ) { return; }'
			. 'if ( form.dataset.submitted ) { e.preventDefault(); return; }'
			. 'form.dataset.submitted = "1";'
			. 'document.querySelectorAll( "button[form=\"" + form.id + "\"]" ).forEach( function( button ) { button.disabled = true; } );'
			. '} );</script>';
	}

	return $new_html . $forms;
}

/**
 * Start recording locked downloads before a PMPro Downloads shortcode or block renders.
 *
 * @param mixed $pre Short-circuit value, passed through untouched.
 * @param string|array $tag_or_block The shortcode tag, or the parsed block.
 * @return mixed
 */
function my_pmprodl_start_recording( $pre, $tag_or_block ) {
	global $my_pmprodl_locked_downloads;

	$name = is_array( $tag_or_block ) ? $tag_or_block['blockName'] : $tag_or_block;
	if ( in_array( $name, array( 'pmpro_download', 'pmpro_download_library', 'pmpro-downloads/download', 'pmpro-downloads/download-library' ), true ) ) {
		$my_pmprodl_locked_downloads = array();
	}

	return $pre;
}
add_filter( 'pre_do_shortcode_tag', 'my_pmprodl_start_recording', 10, 2 );
add_filter( 'pre_render_block', 'my_pmprodl_start_recording', 10, 2 );

/**
 * While recording, note each download the user can't access, in render order.
 * The download templates don't include the download ID, so this is how we tell which link is which.
 * Runs last so it sees the final access value after any other filters.
 *
 * @param bool $hasaccess Whether the user has access.
 * @param WP_Post $mypost The download post.
 * @return bool The access value, unchanged.
 */
function my_pmprodl_record_locked_download( $hasaccess, $mypost ) {
	global $my_pmprodl_locked_downloads;

	if ( is_array( $my_pmprodl_locked_downloads ) && ! $hasaccess && ! empty( $mypost->ID ) ) {
		$my_pmprodl_locked_downloads[] = (int) $mypost->ID;
	}

	return $hasaccess;
}
add_filter( 'pmpro_has_membership_access_filter_pmpro_download', 'my_pmprodl_record_locked_download', PHP_INT_MAX, 2 );

/**
 * Filter the output of the [pmpro_download] and [pmpro_download_library] shortcodes.
 *
 * @param string $output The shortcode output.
 * @param string $tag The shortcode tag.
 * @return string
 */
function my_pmprodl_do_shortcode_tag( $output, $tag ) {
	if ( in_array( $tag, array( 'pmpro_download', 'pmpro_download_library' ), true ) ) {
		$output = my_pmprodl_rewrite_join_links( $output );
	}

	return $output;
}
add_filter( 'do_shortcode_tag', 'my_pmprodl_do_shortcode_tag', 10, 2 );

/**
 * Filter the output of the Download and Download Library blocks.
 * The blocks call the shortcode functions directly, so do_shortcode_tag does not fire for them.
 *
 * @param string $block_content The rendered block content.
 * @return string
 */
function my_pmprodl_render_block( $block_content ) {
	return my_pmprodl_rewrite_join_links( $block_content );
}
add_filter( 'render_block_pmpro-downloads/download', 'my_pmprodl_render_block' );
add_filter( 'render_block_pmpro-downloads/download-library', 'my_pmprodl_render_block' );

/**
 * After an instant join, queue the automatic download for the next page load.
 * Stored server side so outside links can't trigger it.
 *
 * @param int $user_id The user ID.
 * @param MemberOrder $order The checkout order.
 */
function my_pmprodl_queue_auto_download( $user_id, $order ) {
	if ( empty( $_POST['my_pmprodl_join'] ) || ! MY_PMPRODL_AUTO_DOWNLOAD || empty( $_POST['pmprodl_download'] ) ) {
		return;
	}

	set_transient( 'my_pmprodl_auto_download_' . (int) $user_id, (int) $_POST['pmprodl_download'], 5 * MINUTE_IN_SECONDS );
}
add_action( 'pmpro_after_checkout', 'my_pmprodl_queue_auto_download', 10, 2 );

/**
 * After an instant join, send the user back to the page holding the download.
 *
 * @param string $url The confirmation page URL.
 * @param int $user_id The user ID.
 * @param object $level The level checked out for.
 * @return string
 */
function my_pmprodl_confirmation_url( $url, $user_id, $level ) {
	if ( empty( $_POST['my_pmprodl_join'] ) ) {
		return $url;
	}

	if ( ! empty( $_POST['redirect_to'] ) ) {
		return wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), $url );
	}

	return $url;
}
add_filter( 'pmpro_confirmation_url', 'my_pmprodl_confirmation_url', 10, 3 );

/**
 * Get the content disposition PMPro will serve a download's file with.
 * Mirrors the default and filter in pmpro_restricted_files_check_request() in PMPro core.
 *
 * @param int $download_id The download post ID.
 * @return string 'inline' or 'attachment'.
 */
function my_pmprodl_get_content_disposition( $download_id ) {
	$file      = basename( (string) get_post_meta( $download_id, '_pmpro_download_stored_filename', true ) );
	$file_dir  = 'pmpro-downloads';
	$file_path = function_exists( 'pmpro_get_restricted_file_path' ) ? pmpro_get_restricted_file_path( $file_dir, $file ) : '';

	$content_disposition = ( ! empty( $file_path ) && file_exists( $file_path ) && wp_getimagesize( $file_path ) ) ? 'inline' : 'attachment';
	$content_disposition = apply_filters( 'pmpro_restricted_file_content_disposition', $content_disposition, $file, $file_dir, $file_path );

	return 'inline' === $content_disposition ? 'inline' : 'attachment';
}

/**
 * Start the queued download on the page the user lands on after joining.
 *
 * Only for files the site serves as attachments. Uses a temporary link click rather than
 * redirecting to the file, so the user stays on the page.
 */
function my_pmprodl_auto_download() {
	if ( ! is_user_logged_in() || ! function_exists( 'pmpro_downloads_get_download_url' ) ) {
		return;
	}

	$transient   = 'my_pmprodl_auto_download_' . get_current_user_id();
	$download_id = (int) get_transient( $transient );
	if ( empty( $download_id ) ) {
		return;
	}

	// Only once.
	delete_transient( $transient );

	$file_url = pmpro_downloads_get_download_url( $download_id );
	if ( empty( $file_url ) || ! pmpro_has_membership_access( $download_id ) ) {
		return;
	}

	// Respect the site's setting: files served inline (images by default) aren't downloaded automatically.
	// The user can open them with the Download button now shown on the page.
	if ( 'attachment' !== my_pmprodl_get_content_disposition( $download_id ) ) {
		return;
	}
	?>
	<script>
		( function() {
			var link = document.createElement( 'a' );
			link.href = <?php echo wp_json_encode( esc_url_raw( $file_url ) ); ?>;
			link.download = '';
			link.style.display = 'none';
			document.body.appendChild( link );
			link.click();
			link.remove();
		} )();
	</script>
	<?php
}
add_action( 'wp_footer', 'my_pmprodl_auto_download' );
