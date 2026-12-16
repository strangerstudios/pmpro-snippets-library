<?php
/**
 * Add a locked post message image overlay on protected content.
 * Use this with the custom CSS in add-locked-post-message-image-overlay-on-protected-content.css.
 *
 * title: Add Locked Post Message Image Overlay On Protected Content
 * layout: snippet
 * collection: restricting-content
 * category: content, restriction, non-member
 * link: https://www.paidmembershipspro.com/locked-post-message-image-overlay/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Wrap the featured image of a protected post in a locked message overlay.
 *
 * @param string       $html              The post thumbnail HTML.
 * @param int          $post_id           The post ID.
 * @param int          $post_thumbnail_id The post thumbnail (attachment) ID.
 * @param string|int[] $size              The requested image size.
 * @param string|array $attr              Query string or array of attributes.
 * @return string The original or wrapped thumbnail HTML.
 */
function my_pmpro_protected_post_custom_post_thumbnail_html( $html, $post_id, $post_thumbnail_id, $size, $attr ) {
	// Leave admin screens, feeds, and posts without a featured image alone.
	// Front-end AJAX requests (load more, infinite scroll) still get the overlay.
	if ( ( is_admin() && ! wp_doing_ajax() ) || is_feed() || empty( $html ) ) {
		return $html;
	}

	// Bail if PMPro is not active.
	if ( ! function_exists( 'pmpro_has_membership_access' ) ) {
		return $html;
	}

	// The user can view this post, so show the image as usual.
	if ( pmpro_has_membership_access( $post_id ) ) {
		return $html;
	}

	// The message shown on the image.
	$message = __( 'Unlock this post by becoming a member.', 'pmpro-snippets-library' );

	// The button label and link, shown on the single post view only.
	$button_text = __( 'Join Now', 'pmpro-snippets-library' );
	$button_link = pmpro_url( 'levels' );

	// A lock icon that takes the text color set in the CSS.
	$lock_icon = '<svg class="pmpro_protected_post_lock_icon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>';

	// Build the overlay.
	$new_html  = '<div class="pmpro_protected_post_featured_image">';
	$new_html .= $html;
	$new_html .= '<div class="pmpro_protected_post_blur_mask">';
	$new_html .= '<p>' . $lock_icon . '<br />' . esc_html( $message ) . '</p>';
	if ( is_single( $post_id ) && ! empty( $button_link ) ) {
		$new_html .= '<p><a class="pmpro_protected_post_button" href="' . esc_url( $button_link ) . '">' . esc_html( $button_text ) . '</a></p>';
	}
	$new_html .= '</div>';
	$new_html .= '</div>';

	return $new_html;
}
add_filter( 'post_thumbnail_html', 'my_pmpro_protected_post_custom_post_thumbnail_html', 10, 5 );
