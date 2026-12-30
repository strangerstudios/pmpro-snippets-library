<?php
/**
 * Show a "key information" box above the checkout button, with text you write for each level.
 *
 * Adds a "Key Information at Checkout" field to the Edit Membership Level screen
 * (under Other Settings). Whatever you enter there appears in a box directly
 * above the checkout button for that level. Leave it empty to show nothing.
 * It also changes the checkout button label to make it clear the member is agreeing to pay.
 *
 * title: Show key subscription information above the checkout button
 * layout: snippet
 * collection: checkout
 * category: checkout, renewals
 * link: https://www.paidmembershipspro.com/key-information-checkout/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Add the Key Information field to the Edit Membership Level screen.
 *
 * @param object $level The membership level being edited.
 * @return void
 */
function my_pmpro_key_info_level_setting( $level ) {
	$key_info = '';
	if ( ! empty( $level->id ) ) {
		$key_info = get_pmpro_membership_level_meta( $level->id, 'my_pmpro_key_info', true );
	}
	?>
	<table class="form-table">
		<tbody>
			<tr>
				<th scope="row" valign="top">
					<label for="my_pmpro_key_info"><?php esc_html_e( 'Key Information at Checkout', 'pmpro-snippets-library' ); ?></label>
				</th>
				<td>
					<textarea id="my_pmpro_key_info" name="my_pmpro_key_info" rows="8" class="large-text"><?php echo esc_textarea( $key_info ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Shown in a box directly above the checkout button for this level. Basic HTML is allowed. Leave empty to show nothing.', 'pmpro-snippets-library' ); ?></p>
				</td>
			</tr>
		</tbody>
	</table>
	<?php
}
add_action( 'pmpro_membership_level_after_other_settings', 'my_pmpro_key_info_level_setting' );

/**
 * Save the Key Information field when the level is saved.
 *
 * PMPro checks the nonce and capability before this action runs.
 *
 * @param int $level_id The ID of the saved level.
 * @return void
 */
function my_pmpro_key_info_save_level_setting( $level_id ) {
	if ( ! isset( $_REQUEST['my_pmpro_key_info'] ) ) {
		return;
	}

	$key_info = wp_kses_post( wp_unslash( $_REQUEST['my_pmpro_key_info'] ) );
	update_pmpro_membership_level_meta( $level_id, 'my_pmpro_key_info', $key_info );
}
add_action( 'pmpro_save_membership_level', 'my_pmpro_key_info_save_level_setting' );

/**
 * Show the Key Information box above the checkout button.
 *
 * @param object $level The level being purchased.
 * @return void
 */
function my_pmpro_key_info_show_at_checkout( $level ) {
	if ( empty( $level ) || empty( $level->id ) ) {
		$level = pmpro_getLevelAtCheckout();
	}
	if ( empty( $level ) || empty( $level->id ) ) {
		return;
	}

	$key_info = get_pmpro_membership_level_meta( $level->id, 'my_pmpro_key_info', true );
	if ( empty( $key_info ) ) {
		return;
	}
	?>
	<div id="my_pmpro_key_info" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card', 'my_pmpro_key_info' ) ); ?>">
		<h2 class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card_title pmpro_font-large' ) ); ?>"><?php esc_html_e( 'Before You Subscribe', 'pmpro-snippets-library' ); ?></h2>
		<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card_content' ) ); ?>">
			<?php echo wp_kses_post( wpautop( $key_info ) ); ?>
		</div>
	</div>
	<?php
}
add_action( 'pmpro_checkout_before_submit_button', 'my_pmpro_key_info_show_at_checkout', 20 );

/**
 * Change the checkout button label so it says the member is agreeing to pay.
 *
 * Changes PMPro's default "Submit and Check Out" label. Gateways that replace
 * the checkout button with their own (like a hosted payment page button) keep theirs.
 *
 * @param string $translation The translated text.
 * @param string $text        The original text.
 * @param string $domain      The text domain.
 * @return string
 */
function my_pmpro_key_info_checkout_button_label( $translation, $text, $domain ) {
	if ( 'paid-memberships-pro' === $domain && 'Submit and Check Out' === $text ) {
		return __( 'Subscribe and Pay', 'pmpro-snippets-library' );
	}
	return $translation;
}
add_filter( 'gettext', 'my_pmpro_key_info_checkout_button_label', 10, 3 );
