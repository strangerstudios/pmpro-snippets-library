<?php
/**
 * Turn off password logins for members when using the Magic Login Add On.
 * Members log in with the "Email Me a Login Link" button instead.
 * Administrators can still log in with a password at wp-login.php.
 *
 * title: Disable Password Login for Members When Using Magic Login
 * layout: snippet
 * collection: add-ons
 * category: pmpro-magic-login
 * link: [add post URL after publish]
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Decide which users can still log in with a password.
 *
 * @param WP_User|int $user The user object or ID.
 * @return bool True if this user can log in with a password.
 */
function my_pmpro_ml_can_use_password( $user ) {
	return user_can( $user, 'manage_options' );
}

/**
 * Block username and password logins for members.
 *
 * The check runs on the account, not the password, so the error does
 * not reveal whether a guessed password was correct.
 *
 * @param WP_User|WP_Error|null $user     The result of earlier login checks.
 * @param string                $username The username or email entered.
 * @param string                $password The password entered.
 * @return WP_User|WP_Error|null The login result.
 */
function my_pmpro_ml_block_password_login( $user, $username, $password ) {
	// Only check username and password attempts.
	if ( empty( $username ) || empty( $password ) ) {
		return $user;
	}

	// Let application passwords for REST API and XML-RPC integrations through.
	if ( did_action( 'application_password_did_authenticate' ) ) {
		return $user;
	}

	$account = is_email( $username ) ? get_user_by( 'email', $username ) : get_user_by( 'login', $username );
	if ( empty( $account ) || my_pmpro_ml_can_use_password( $account ) ) {
		return $user;
	}

	return new WP_Error(
		'pmpro_ml_password_disabled',
		esc_html__( 'Password login is turned off. Enter your username or email address and click "Email Me a Login Link" instead.', 'pmpro-snippets-library' )
	);
}
add_filter( 'authenticate', 'my_pmpro_ml_block_password_login', 99, 3 );

/**
 * Get the message to show on the PMPro login page, if any.
 *
 * PMPro sends failed logins and password reset requests back to its
 * login page with the error code in the URL. PMPro has no message for
 * these two codes, so we supply them.
 *
 * @return string The message, or an empty string.
 */
function my_pmpro_ml_get_login_page_message() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only: only chooses which message to show.
	if ( isset( $_GET['action'] ) && 'pmpro_ml_password_disabled' === $_GET['action'] ) {
		return esc_html__( 'Password login is turned off. Enter your username or email address and click "Email Me a Login Link" instead.', 'pmpro-snippets-library' );
	}

	$errors = '';
	if ( isset( $_GET['errors'] ) ) {
		$errors = sanitize_text_field( wp_unslash( $_GET['errors'] ) );
	} elseif ( isset( $_GET['error'] ) ) {
		$errors = sanitize_text_field( wp_unslash( $_GET['error'] ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( in_array( 'no_password_reset', explode( ',', $errors ), true ) ) {
		return esc_html__( 'Password reset is turned off. Use "Email Me a Login Link" on the login page instead.', 'pmpro-snippets-library' );
	}

	return '';
}

/**
 * Show our messages on the PMPro login page.
 *
 * @param string $message The message to show above the login form.
 * @return string The message.
 */
function my_pmpro_ml_login_page_message( $message ) {
	$ml_message = my_pmpro_ml_get_login_page_message();
	return $ml_message ? $ml_message : $message;
}
add_filter( 'pmpro_login_forms_handler_message', 'my_pmpro_ml_login_page_message' );

/**
 * Show our messages as errors.
 *
 * @param string $msgt The message type.
 * @return string The message type.
 */
function my_pmpro_ml_login_page_message_type( $msgt ) {
	return my_pmpro_ml_get_login_page_message() ? 'pmpro_error' : $msgt;
}
add_filter( 'pmpro_login_forms_handler_msgt', 'my_pmpro_ml_login_page_message_type' );

/**
 * Don't count blocked member password logins toward PMPro's Spam Protection lockout.
 *
 * A member password login can never succeed with this recipe, so counting it
 * would only risk locking out everyone on that IP address, administrators included.
 * Failed administrator logins are still counted.
 *
 * @param string        $username The username or email entered.
 * @param WP_Error|null $error    The login error.
 * @return void
 */
function my_pmpro_ml_skip_spam_tracking( $username, $error = null ) {
	if ( is_wp_error( $error ) && 'pmpro_ml_password_disabled' === $error->get_error_code() ) {
		remove_action( 'wp_login_failed', 'pmpro_track_login_spam', 9 );
	}
}
add_action( 'wp_login_failed', 'my_pmpro_ml_skip_spam_tracking', 8, 2 );

/**
 * Members can't use a password, so don't let them reset one.
 *
 * @param bool $allow   Whether the user can reset their password.
 * @param int  $user_id The user ID.
 * @return bool Whether the user can reset their password.
 */
function my_pmpro_ml_block_password_reset( $allow, $user_id ) {
	if ( my_pmpro_ml_can_use_password( $user_id ) ) {
		return $allow;
	}
	return false;
}
add_filter( 'allow_password_reset', 'my_pmpro_ml_block_password_reset', 10, 2 );

/**
 * Remove the "Lost Password?" link below the PMPro login form.
 *
 * @param array  $links      The links shown below the form.
 * @param string $pmpro_form The form being shown.
 * @return array The links.
 */
function my_pmpro_ml_remove_lost_password_link( $links, $pmpro_form ) {
	if ( 'login' === $pmpro_form ) {
		unset( $links['lost_password'] );
	}
	return $links;
}
add_filter( 'pmpro_login_forms_handler_nav', 'my_pmpro_ml_remove_lost_password_link', 10, 2 );

/**
 * Hide the password field, Remember Me and Log In button on frontend login forms.
 * Pressing Enter in the username field sends a login link instead.
 * The wp-login.php form is not changed, so administrators can use it.
 *
 * @return void
 */
function my_pmpro_ml_hide_password_fields() {
	?>
	<style>
		form:has(#pmpro-magic-login) .login-password,
		form:has(#pmpro-magic-login) .login-remember,
		form:has(#pmpro-magic-login) .login-submit,
		#pmpro-magic-login .pmpro-login-or-separator,
		.pmpro_card:has(#pmpro-magic-login) .pmpro_card_actions:not(:has(a)) {
			display: none !important;
		}
	</style>
	<script>
		document.addEventListener( 'keydown', function( e ) {
			if ( 'Enter' !== e.key || ! e.target.matches( 'input[name="log"]' ) ) {
				return;
			}
			var form = e.target.closest( 'form' );
			var button = form ? form.querySelector( '#pmpro-magic-login-button' ) : null;
			if ( button ) {
				e.preventDefault();
				button.click();
			}
		} );
	</script>
	<?php
}
add_action( 'wp_footer', 'my_pmpro_ml_hide_password_fields' );
