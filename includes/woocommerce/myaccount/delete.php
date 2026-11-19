<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function cbs_account_add_link( $menu_items ) {
	if ( current_user_can( 'manage_options' ) )
		return $menu_items;

	$menu_items['delete'] = __( 'Delete account', 'course-booking-system' );

	return $menu_items;
}
add_filter( 'woocommerce_account_menu_items', 'cbs_account_add_link' );

function cbs_account_get_endpoint_url( $url, $endpoint, $value, $permalink ) {
	if ( $endpoint === 'delete' )
		$url = add_query_arg( 'message', 'delete-confirm', get_permalink( get_option( 'woocommerce_myaccount_page_id' ) ) );

	return $url;
}
add_filter( 'woocommerce_get_endpoint_url', 'cbs_account_get_endpoint_url', 10, 4 );

function cbs_woocommerce_account_dashboard_delete_confirmation() {
	if ( !is_account_page() )
		return;

	if ( get_query_var( 'message' ) != 'delete-confirm' )
		return;

	$delete_url = add_query_arg( 'wc-api', 'wc-delete-account', home_url() );
	$delete_url = wp_nonce_url( $delete_url, 'wc_delete_user' );

	wc_add_notice( esc_html__( 'Please confirm: Are you sure you want to delete the account? This action is irrevocable. All bookings will be lost.', 'course-booking-system' ).'<a href="'.esc_url( $delete_url ).'" class="button wc-forward">'.esc_html__( 'Delete account', 'course-booking-system' ).'</a>', 'error' );
}
add_action( 'template_redirect', 'cbs_woocommerce_account_dashboard_delete_confirmation' );

function cbs_account_delete() {
	$account_url = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );

	// Check the request before anything happens, otherwise every visitor could trigger the email below. Administrators cannot delete their account this way.
	if ( !is_user_logged_in() || current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( $account_url );
		die();
	}

	check_admin_referer( 'wc_delete_user' );

	$user_id = get_current_user_id();
	$user_info = get_userdata( $user_id );

	$email_account_deleting = get_option( 'course_booking_system_email_account_deleting' );
	if ( $email_account_deleting ) :
		$blog_title  = get_bloginfo( 'name' );
		$admin_email = get_option( 'admin_email' );

		$subject = __( 'Account deleted', 'course-booking-system' );
		$to = $blog_title.' <'.$admin_email.'>';
		$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$blog_title.',</p><p style="margin: 0 0 16px;">'.$user_info->first_name.' '.$user_info->last_name.' '.__( 'just deleted the account', 'course-booking-system' ).'.</p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p>';
		$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

		wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
	endif;

	require_once( ABSPATH.'wp-admin/includes/user.php' );
	wp_delete_user( $user_id );

	wp_safe_redirect( $account_url.'?message=delete' );
	die();
}
add_action( 'woocommerce_api_'.strtolower( 'wc-delete-account' ), 'cbs_account_delete' ); 