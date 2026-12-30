<?php
/**
 * Send a cooling-off notice email after a free or discounted trial converts
 * to a higher price, or after a subscription renews for 12 months or more.
 *
 * Under the UK subscription rules, these renewals start a 14-day renewal
 * cooling-off period, and the member must get a separate notice about it.
 *
 * This recipe adds a "Cooling-Off Notice" email template. Edit it under Memberships > Settings > Email Templates.
 *
 * title: Send a cooling-off notice email after a trial or annual renewal
 * layout: snippet
 * collection: email
 * category: emails, renewals
 * link: https://www.paidmembershipspro.com/cooling-off-notice-email/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Load the email template class once Paid Memberships Pro is loaded.
 *
 * @return void
 */
function my_pmpro_cooling_off_load_email_template() {
	if ( ! class_exists( 'PMPro_Email_Template' ) || class_exists( 'My_PMPro_Email_Template_Cooling_Off' ) ) {
		return;
	}

	/**
	 * The Cooling-Off Notice email template.
	 */
	class My_PMPro_Email_Template_Cooling_Off extends PMPro_Email_Template {

		/**
		 * The member receiving the email.
		 *
		 * @var WP_User
		 */
		protected $user;

		/**
		 * The renewal order that started the cooling-off period.
		 *
		 * @var MemberOrder
		 */
		protected $order;

		/**
		 * Constructor.
		 *
		 * @param WP_User     $user  The member receiving the email.
		 * @param MemberOrder $order The renewal order.
		 */
		public function __construct( WP_User $user, MemberOrder $order ) {
			$this->user  = $user;
			$this->order = $order;
		}

		/**
		 * Get the email template slug.
		 *
		 * @return string
		 */
		public static function get_template_slug() {
			return 'my_cooling_off_notice';
		}

		/**
		 * Get the name shown on the Email Templates screen.
		 *
		 * @return string
		 */
		public static function get_template_name() {
			return esc_html__( 'Cooling-Off Notice', 'pmpro-snippets-library' );
		}

		/**
		 * Get the help text shown on the Email Templates screen.
		 *
		 * @return string
		 */
		public static function get_template_description() {
			return esc_html__( 'Sent to the member when a trial converts to a higher price, or when a subscription renews for 12 months or more. Keep this email free of marketing: the notice must be sent separately from any other information.', 'pmpro-snippets-library' );
		}

		/**
		 * Get the default subject.
		 *
		 * @return string
		 */
		public static function get_default_subject() {
			return esc_html__( 'Important: you can cancel your {{ membership_level_name }} membership within 14 days', 'pmpro-snippets-library' );
		}

		/**
		 * Get the default body.
		 *
		 * @return string
		 */
		public static function get_default_body() {
			return wp_kses_post( __( '<p>Your {{ membership_level_name }} membership at {{ sitename }} renewed on {{ renewal_date }} and is continuing. We charged {{ renewal_amount }}.</p>

<p><strong>You have 14 days to cancel without penalty.</strong> Your cooling-off period started on {{ renewal_date }} and ends on {{ cooling_off_end_date }}.</p>

<p>To cancel, reply to this email or contact us at {{ siteemail }} by {{ cooling_off_end_date }} and tell us you want to cancel your membership.</p>

<p>If you cancel during this period, your membership ends right away and we will refund {{ renewal_amount }} to your original payment method within 14 days.</p>

<p>Account: {{ display_name }} ({{ user_email }})</p>', 'pmpro-snippets-library' ) );
		}

		/**
		 * Get the template variables and their descriptions.
		 *
		 * @return array
		 */
		public static function get_email_template_variables_with_description() {
			return array(
				'{{ display_name }}'          => esc_html__( 'The display name of the member.', 'pmpro-snippets-library' ),
				'{{ user_email }}'            => esc_html__( 'The email address of the member.', 'pmpro-snippets-library' ),
				'{{ membership_level_name }}' => esc_html__( 'The name of the membership level.', 'pmpro-snippets-library' ),
				'{{ renewal_amount }}'        => esc_html__( 'The amount charged for this renewal.', 'pmpro-snippets-library' ),
				'{{ renewal_date }}'          => esc_html__( 'The date of the renewal, when the cooling-off period starts.', 'pmpro-snippets-library' ),
				'{{ cooling_off_end_date }}'  => esc_html__( 'The last day of the 14-day cooling-off period.', 'pmpro-snippets-library' ),
				'{{ account_url }}'           => esc_html__( 'The URL of the Membership Account page.', 'pmpro-snippets-library' ),
			);
		}

		/**
		 * Get the recipient's email address.
		 *
		 * @return string
		 */
		public function get_recipient_email() {
			return $this->user->user_email;
		}

		/**
		 * Get the recipient's name.
		 *
		 * @return string
		 */
		public function get_recipient_name() {
			return $this->user->display_name;
		}

		/**
		 * Get the values for the template variables.
		 *
		 * @return array
		 */
		public function get_email_template_variables() {
			$level        = pmpro_getLevel( $this->order->membership_id );
			$renewal_time = $this->order->getTimestamp();
			$date_format  = get_option( 'date_format' );

			return array(
				'display_name'          => $this->user->display_name,
				'user_email'            => $this->user->user_email,
				'membership_level_name' => ! empty( $level ) ? $level->name : '',
				'renewal_amount'        => pmpro_formatPrice( $this->order->total ),
				'renewal_date'          => date_i18n( $date_format, $renewal_time ),
				// The period ends 14 days after the day of the renewal.
				'cooling_off_end_date'  => date_i18n( $date_format, strtotime( '+14 days', $renewal_time ) ),
				'account_url'           => pmpro_url( 'account' ),
			);
		}

		/**
		 * Build the test email sent from the Email Templates screen.
		 *
		 * @return array
		 */
		public static function get_test_email_constructor_args() {
			global $current_user;
			$test_order = new MemberOrder();
			return array( $current_user, $test_order->get_test_order() );
		}
	}
}
add_action( 'init', 'my_pmpro_cooling_off_load_email_template', 5 );

/**
 * Add the Cooling-Off Notice to the list of PMPro email templates.
 *
 * @param array $email_templates Template slugs and class names.
 * @return array
 */
function my_pmpro_cooling_off_register_email_template( $email_templates ) {
	if ( class_exists( 'My_PMPro_Email_Template_Cooling_Off' ) ) {
		$email_templates['my_cooling_off_notice'] = 'My_PMPro_Email_Template_Cooling_Off';
	}
	return $email_templates;
}
add_filter( 'pmpro_email_templates', 'my_pmpro_cooling_off_register_email_template' );

/**
 * Check whether a renewal payment starts a renewal cooling-off period.
 *
 * @param MemberOrder        $order        The renewal order.
 * @param PMPro_Subscription $subscription The subscription the order belongs to.
 * @return bool
 */
function my_pmpro_cooling_off_is_relevant_renewal( $order, $subscription ) {
	// Renewals onto a period of 12 months or more.
	$period = $subscription->get_cycle_period();
	$number = (int) $subscription->get_cycle_number();
	if ( ( 'Year' === $period )
		|| ( 'Month' === $period && $number >= 12 )
		|| ( 'Week' === $period && $number >= 52 )
		|| ( 'Day' === $period && $number >= 365 ) ) {
		return true;
	}

	// The first payment at a higher price than the payment before it,
	// which is when a free or discounted trial ends.
	$orders = $subscription->get_orders(
		array(
			'status' => 'success',
			'limit'  => 10,
		)
	);
	$previous_order = null;
	foreach ( $orders as $subscription_order ) {
		if ( (int) $subscription_order->id !== (int) $order->id ) {
			$previous_order = $subscription_order;
			break;
		}
	}

	// No earlier successful payment: the subscription started with a free period.
	if ( empty( $previous_order ) ) {
		return true;
	}

	return (float) $order->total > (float) $previous_order->total;
}

/**
 * Send the Cooling-Off Notice after a qualifying renewal payment.
 *
 * Runs after PMPro has saved the renewal order and updated the subscription.
 *
 * @param MemberOrder $order The renewal order.
 * @return void
 */
function my_pmpro_cooling_off_send_notice( $order ) {
	if ( ! class_exists( 'My_PMPro_Email_Template_Cooling_Off' ) || empty( $order->id ) || (float) $order->total <= 0 ) {
		return;
	}

	// Only send one notice per order, even if the gateway notifies us twice.
	if ( get_pmpro_membership_order_meta( $order->id, 'my_pmpro_cooling_off_notice_sent', true ) ) {
		return;
	}

	$subscription = $order->get_subscription();
	$user         = get_userdata( $order->user_id );
	if ( empty( $subscription ) || empty( $user ) ) {
		return;
	}

	if ( ! my_pmpro_cooling_off_is_relevant_renewal( $order, $subscription ) ) {
		return;
	}

	$email = new My_PMPro_Email_Template_Cooling_Off( $user, $order );
	$email->send();

	update_pmpro_membership_order_meta( $order->id, 'my_pmpro_cooling_off_notice_sent', time() );
}
add_action( 'pmpro_subscription_payment_completed', 'my_pmpro_cooling_off_send_notice', 20 );
