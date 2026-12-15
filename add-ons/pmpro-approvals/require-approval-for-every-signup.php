<?php
/**
 * Require Approval for Every Signup
 * 
 * Set members back to pending approval every time they check out for a level
 * that requires approval, even if they were approved for that level before.
 * Levels that don't require approval are not affected.
 *
 * Requires the Approval Process for Membership Add On to be active.
 *
 * title: Require Approval for Every Signup
 * layout: snippet
 * collection: add-ons, pmpro-approvals
 * category: approvals
 * link: https://www.paidmembershipspro.com/require-approval-every-time-member-checks-out/
 * 
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Set the member's approval status back to pending after every checkout
 * for a level that requires approval.
 *
 * @param int    $user_id The ID of the user who checked out.
 * @param object $morder  The MemberOrder object for the checkout.
 * @return void
 */
function my_pmpro_require_approval_for_every_signup( $user_id, $morder ) {

	if ( ! class_exists( 'PMPro_Approvals' ) ) {
		return;
	}

	$user_id  = (int) $user_id;
	$level_id = $morder->membership_level->id;

	if ( ! PMPro_Approvals::requiresApproval( $level_id ) ) {
		return;
	}

	// Members who were already approved skip the Add On's admin notification, so check before resetting.
	$was_approved = PMPro_Approvals::isApproved( $user_id, $level_id );

	update_user_meta(
		$user_id,
		'pmpro_approval_' . $level_id,
		array(
			'status'    => 'pending',
			'timestamp' => current_time( 'timestamp' ),
			'who'       => '',
			'approver'  => '',
		)
	);

	// Delete the approval count cache.
	delete_transient( 'pmpro_approvals_approval_count' );

	// Send the admin the "waiting approval" email the Add On skipped for this returning member.
	if ( $was_approved && class_exists( 'PMPro_Approvals_Email' ) ) {
		$email = new PMPro_Approvals_Email();
		$email->sendAdminPending( $user_id, null, $level_id );
	}
}
add_action( 'pmpro_after_checkout', 'my_pmpro_require_approval_for_every_signup', 99, 2 );
