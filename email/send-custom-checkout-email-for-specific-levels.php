<?php
/**
 * Send a different checkout confirmation email for specific membership levels.
 *
 * Adds a "Checkout - Custom Level" template to Memberships > Settings > Email Templates.
 * Members who check out for a level set in my_pmpro_custom_checkout_email_level_ids()
 * get that email in place of the default checkout email. All other levels are unchanged.
 * Admins still get the standard admin checkout notice for these levels.
 * Requires Paid Memberships Pro 3.9.1 or higher.
 *
 * Keep the default Checkout - Paid, Free, and Check emails enabled. Disabling
 * one also stops the custom email for that checkout type. If you disable the
 * Checkout - Custom Level email, these levels get the default checkout email.
 *
 * title: Send a Custom Checkout Email for Specific Membership Levels
 * layout: snippet
 * collection: email
 * category: checkout, levels, email templates
 * link: https://www.paidmembershipspro.com/send-a-custom-checkout-email-for-specific-membership-levels/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * The membership level IDs that should receive the custom checkout email.
 *
 * @return array Level IDs.
 */
function my_pmpro_custom_checkout_email_level_ids() {
	// Change these to your level IDs. Separate more than one with commas, e.g. array( 5, 8 ).
	return array( 5 );
}

/**
 * Define the custom email template and add it to the Email Templates settings page.
 *
 * Runs on init before PMPro builds its email template list (init, priority 10).
 *
 * @return void
 */
function my_pmpro_load_custom_checkout_email_template() {
	// Requires PMPro 3.9.1 or higher.
	if ( ! class_exists( 'PMPro_Email_Template_Checkout_Paid' ) || class_exists( 'My_PMPro_Email_Template_Checkout_Custom_Level' ) ) {
		return;
	}

	/**
	 * A copy of the core "Checkout - Paid" email with its own name, slug, and default content.
	 * It keeps the same recipient, order data, and email variables.
	 */
	class My_PMPro_Email_Template_Checkout_Custom_Level extends PMPro_Email_Template_Checkout_Paid {

		/**
		 * Get the email template slug.
		 *
		 * @return string The email template slug.
		 */
		public static function get_template_slug() {
			return 'checkout_custom_level';
		}

		/**
		 * Get the name shown in Memberships > Settings > Email Templates.
		 *
		 * @return string The email template name.
		 */
		public static function get_template_name() {
			return esc_html__( 'Checkout - Custom Level', 'pmpro-snippets-library' );
		}

		/**
		 * Get the help text shown when editing the email template.
		 *
		 * @return string The email template description.
		 */
		public static function get_template_description() {
			return esc_html__( 'Sent in place of the default checkout email when a member checks out for one of the levels set in the custom checkout email code recipe.', 'pmpro-snippets-library' );
		}

		/**
		 * Get the default subject. Edit it in Memberships > Settings > Email Templates.
		 *
		 * @return string The default subject.
		 */
		public static function get_default_subject() {
			return esc_html__( 'Welcome to {{ membership_level_name }} at {{ sitename }}', 'pmpro-snippets-library' );
		}

		/**
		 * Get the default body. Edit it in Memberships > Settings > Email Templates.
		 *
		 * @return string The default body.
		 */
		public static function get_default_body() {
			return wp_kses_post( __( '<p>Thank you for joining {{ membership_level_name }} at {{ sitename }}.</p>

<p>Account: {{ display_name }} ({{ user_email }})</p>

<p>Log in to your account here: {{ login_url }}</p>', 'pmpro-snippets-library' ) );
		}
	}

	add_filter( 'pmpro_email_templates', 'my_pmpro_register_custom_checkout_email_template' );
}
add_action( 'init', 'my_pmpro_load_custom_checkout_email_template', 5 );

/**
 * Register the custom email template with PMPro.
 *
 * @param array $email_templates Email templates (template slug => class name).
 * @return array The modified email templates.
 */
function my_pmpro_register_custom_checkout_email_template( $email_templates ) {
	$email_templates['checkout_custom_level'] = 'My_PMPro_Email_Template_Checkout_Custom_Level';
	return $email_templates;
}

/**
 * Send the custom email in place of the default checkout email for the selected levels.
 *
 * @param bool       $send  Whether to send the default email.
 * @param PMProEmail $email The default checkout email.
 * @return bool False to stop the default email after the custom one sends.
 */
function my_pmpro_send_custom_checkout_email( $send, $email ) {
	if ( ! $send || ! class_exists( 'My_PMPro_Email_Template_Checkout_Custom_Level' ) ) {
		return $send;
	}

	// Only change the email for the selected levels.
	if ( empty( $email->data['membership_id'] ) || ! in_array( (int) $email->data['membership_id'], my_pmpro_custom_checkout_email_level_ids(), true ) ) {
		return $send;
	}

	// Get the member and their checkout order. If either is missing, send the default email.
	$user = empty( $email->data['user_login'] ) ? false : get_user_by( 'login', $email->data['user_login'] );
	if ( empty( $user ) || empty( $email->data['order_id'] ) ) {
		return $send;
	}

	$order = new MemberOrder();
	$order->getMemberOrderByCode( $email->data['order_id'] );
	if ( empty( $order->id ) ) {
		return $send;
	}

	// Send the custom email. If it doesn't send, fall back to the default one.
	$custom_email = new My_PMPro_Email_Template_Checkout_Custom_Level( $user, $order );
	if ( ! $custom_email->send() ) {
		return $send;
	}

	return false;
}
add_filter( 'pmpro_send_email_checkout_paid', 'my_pmpro_send_custom_checkout_email', 10, 2 );
add_filter( 'pmpro_send_email_checkout_free', 'my_pmpro_send_custom_checkout_email', 10, 2 );
add_filter( 'pmpro_send_email_checkout_check', 'my_pmpro_send_custom_checkout_email', 10, 2 );
