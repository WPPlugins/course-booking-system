<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Filter for message GET parameter without nonce
add_filter( 'query_vars', function( $vars ) {
	$vars[] = 'message';
	return $vars;
});

// Rights for order status paid
function cbs_custom_woocommerce_order_is_paid_statuses( $statuses ) {
	$statuses[] = 'paid';
	return $statuses;
}
add_filter( 'woocommerce_order_is_paid_statuses', 'cbs_custom_woocommerce_order_is_paid_statuses' );

// Add text to login and register form
function cbs_woocommerce_login_text() {
	if ( is_user_logged_in() )
		return;

	if ( get_query_var( 'message' ) == 'login' )
		wc_add_notice( esc_html__( 'Please login first and then try again.', 'course-booking-system' ), 'error' );

	if ( get_query_var( 'message' ) == 'delete' )
		wc_add_notice( esc_html__( 'The user account has been successfully deleted.', 'course-booking-system' ), 'error' );
}
add_action( 'woocommerce_before_customer_login_form', 'cbs_woocommerce_login_text' );

// Add fields to register form
function cbs_woocommerce_extra_register_fields() {
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['woocommerce-register-nonce'] ) && !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-register-nonce'] ) ), 'woocommerce-register' ) )
		return;
	?>
	<p class="form-row form-row-first">
		<label for="billing_first_name"><?php esc_html_e( 'First name', 'course-booking-system' ); ?> <span class="required">*</span></label>
		<input type="text" class="input-text" name="billing_first_name" id="billing_first_name" value="<?php echo !empty( $_POST['billing_first_name'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) ) : ''; ?>" />
	</p>
	<p class="form-row form-row-last">
		<label for="billing_last_name"><?php esc_html_e( 'Last name', 'course-booking-system' ); ?> <span class="required">*</span></label>
		<input type="text" class="input-text" name="billing_last_name" id="billing_last_name" value="<?php echo !empty( $_POST['billing_last_name'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) ) : ''; ?>" />
	</p>
	<div class="clear"></div>
	<?php /* ?>
	<p class="form-row form-row-wide">
		<label for="billing_address_1"><?php esc_html_e( 'Address', 'course-booking-system' ); ?> <span class="required">*</span></label>
		<input type="text" class="input-text" name="billing_address_1" id="billing_address_1" value="<?php echo !empty( $_POST['billing_address_1'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['billing_address_1'] ) ) ) : ''; ?>" />
	</p>
	<p class="form-row form-row-first">
		<label for="billing_postcode"><?php esc_html_e( 'Postcode', 'course-booking-system' ); ?> <span class="required">*</span></label>
		<input type="tel" class="input-text" name="billing_postcode" id="billing_postcode" value="<?php echo !empty( $_POST['billing_postcode'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['billing_postcode'] ) ) ): ''; ?>" />
	</p>
	<p class="form-row form-row-last">
		<label for="billing_city"><?php esc_html_e( 'City', 'course-booking-system' ); ?> <span class="required">*</span></label>
		<input type="text" class="input-text" name="billing_city" id="billing_city" value="<?php echo !empty( $_POST['billing_city'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['billing_city'] ) ) ) : ''; ?>" />
	</p>
	<div class="clear"></div>
	<?php if ( get_option( 'course_booking_system_phone' ) || 'hidden' !== get_option( 'woocommerce_checkout_phone_field', 'required' ) ) { ?>
		<p class="form-row form-row-wide">
			<label for="billing_phone"><?php esc_html_e( 'Phone', 'course-booking-system' ); ?> <?php echo ( 'required' === get_option( 'woocommerce_checkout_phone_field', 'required' ) ) ? '<span class="required">*</span>' : '<span class="optional">('.esc_html__( 'optional', 'course-booking-system' ).')</span>'; ?></label>
			<input type="tel" class="input-text" name="billing_phone" id="billing_phone" value="<?php echo !empty( $_POST['billing_phone'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) ) : ''; ?>" />
		</p>
	<?php } */ if ( get_option( 'course_booking_system_woocommerce_birthday' ) ) { ?>
		<p class="form-row form-row-wide">
			<label for="birthday"><?php esc_html_e( 'Birthday', 'course-booking-system' ); ?> <span class="optional">(<?php esc_html_e( 'optional', 'course-booking-system' ); ?>)</span></label>
			<input type="date" class="input-text" name="birthday" id="birthday" value="<?php echo !empty( $_POST['birthday'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['birthday'] ) ) ) : ''; ?>" placeholder="YYYY-MM-DD" />
			<small><?php esc_html_e( 'We use the date of birth to offer age-appropriate services, send birthday greetings, and, if necessary, check for legal age restrictions. The data you have entered can be changed or deleted in your account at any time.', 'course-booking-system' ); ?></small>
		</p>
	<?php } if ( get_option( 'course_booking_system_woocommerce_referral' ) ) {
		$limit = get_option( 'course_booking_system_woocommerce_referral_limit' );
		?>
		<p class="form-row form-row-wide">
			<?php // translators: %s is the limit of recommendations ?>
			<label for="referral"><?php echo sprintf( esc_html__( 'Who referred you? (Enter email and the referrer and you get a free credit, max. %s recommendations)', 'course-booking-system' ), esc_html( $limit ) ); ?> <span class="optional">(<?php esc_html_e( 'optional', 'course-booking-system' ); ?>)</span></label>
			<input type="email" class="input-text" name="referral" id="referral" value="<?php echo !empty( $_POST['referral'] ) ? esc_attr( sanitize_email( wp_unslash( $_POST['referral'] ) ) ) : ''; ?>" />
		</p>
	<?php }
}
add_action( 'woocommerce_register_form_start', 'cbs_woocommerce_extra_register_fields' );

function cbs_woocommerce_validate_extra_register_fields( $username, $email, $validation_errors ) {
	if ( !isset( $_POST['woocommerce-register-nonce'] ) )
		return $validation_errors;

	if ( !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-register-nonce'] ) ), 'woocommerce-register' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	if ( isset( $_POST['billing_first_name'] ) && empty( $_POST['billing_first_name'] ) ) :
		// translators: %s is the validated input value
		$validation_errors->add( 'billing_first_name_error', sprintf( esc_html__( '%s is a required field.', 'course-booking-system' ), '<strong>'.esc_html__( 'First name', 'course-booking-system' ).'</strong>' ) );
	endif;
	
	if ( isset( $_POST['billing_last_name'] ) && empty( $_POST['billing_last_name'] ) ) :
		// translators: %s is the validated input value
		$validation_errors->add( 'billing_last_name_error', sprintf( esc_html__( '%s is a required field.', 'course-booking-system' ), '<strong>'.esc_html__( 'Last name', 'course-booking-system' ).'</strong>' ) );
	endif;
	
	/* if ( isset( $_POST['billing_address_1'] ) && empty( $_POST['billing_address_1'] ) ) :
		// translators: %s is the validated input value
		$validation_errors->add( 'billing_address_1_error', sprintf( esc_html__( '%s is a required field.', 'course-booking-system' ), '<strong>'.esc_html__( 'Address', 'course-booking-system' ).'</strong>' ) );
	endif;
	
	if ( isset( $_POST['billing_postcode'] ) && empty( $_POST['billing_postcode'] ) ) :
		// translators: %s is the validated input value
		$validation_errors->add( 'billing_postcode_error', sprintf( esc_html__( '%s is a required field.', 'course-booking-system' ), '<strong>'.esc_html__( 'Postcode', 'course-booking-system' ).'</strong>' ) );
	endif;
	
	if ( isset( $_POST['billing_city'] ) && empty( $_POST['billing_city'] ) ) :
		// translators: %s is the validated input value
		$validation_errors->add( 'billing_city_error', sprintf( esc_html__( '%s is a required field.', 'course-booking-system' ), '<strong>'.esc_html__( 'City', 'course-booking-system' ).'</strong>' ) );
	endif;
	
	if ( 'required' === get_option( 'woocommerce_checkout_phone_field', 'required' ) && isset( $_POST['billing_phone'] ) && empty( $_POST['billing_phone'] ) ) :
		// translators: %s is the validated input value
		$validation_errors->add( 'billing_phone_error', sprintf( esc_html__( '%s is a required field.', 'course-booking-system' ), '<strong>'.esc_html__( 'Phone', 'course-booking-system' ).'</strong>' ) );
	endif; */

	if ( isset( $_POST['birthday'] ) && !empty( $_POST['birthday'] ) ) :
		$birthday = sanitize_text_field( wp_unslash( $_POST['birthday'] ) );
		if ( !preg_match( '/^\d{4}-\d{2}-\d{2}$/', $birthday ) )
			$validation_errors->add( 'birthday_error', esc_html__( 'Please enter a valid date.', 'course-booking-system' ) );
	endif;

	if ( isset( $_POST['referral'] ) && isset( $_POST['email'] ) && strtolower( sanitize_email( wp_unslash( $_POST['referral'] ) ) ) == strtolower( sanitize_email( wp_unslash( $_POST['email'] ) ) ) )
		$validation_errors->add( 'referral_error', esc_html__( 'The referral address cannot be the same as your email.', 'course-booking-system' ) );

	return $validation_errors;
}
add_action( 'woocommerce_register_post', 'cbs_woocommerce_validate_extra_register_fields', 10, 3 );

function cbs_woocommerce_save_extra_register_fields( $customer_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified woocommerce-register in WC_Form_Handler::process_registration() before creating the account. Creating it starts the WooCommerce session and session bound nonces change identity at that moment, so verifying again would fail for every visitor who had no session yet.
	if ( !isset( $_POST['woocommerce-register-nonce'] ) )
		return;


	if ( isset( $_POST['billing_first_name'] ) ) {
		update_user_meta( $customer_id, 'first_name', sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) );
		update_user_meta( $customer_id, 'billing_first_name', sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) );
	} if ( isset( $_POST['billing_last_name'] ) ) {
		update_user_meta( $customer_id, 'last_name', sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) );
		update_user_meta( $customer_id, 'billing_last_name', sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) );
	} if ( isset( $_POST['billing_first_name'] ) && isset( $_POST['billing_last_name'] ) ) {
        wp_update_user( array(
			'ID' => $customer_id,
			'display_name' => trim( sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) ) ).' '.trim( sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) ) )
        ) );
	}

	/* if ( isset( $_POST['billing_address_1'] ) )
		update_user_meta( $customer_id, 'billing_address_1', sanitize_text_field( wp_unslash( $_POST['billing_address_1'] ) ) );
	if ( isset( $_POST['billing_postcode'] ) )
		update_user_meta( $customer_id, 'billing_postcode', sanitize_text_field( wp_unslash( $_POST['billing_postcode'] ) ) );
	if ( isset( $_POST['billing_city'] ) )
		update_user_meta( $customer_id, 'billing_city', sanitize_text_field( wp_unslash( $_POST['billing_city'] ) ) );
	if ( isset( $_POST['billing_phone'] ) )
		update_user_meta( $customer_id, 'billing_phone', sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) ); */
	if ( isset( $_POST['birthday'] ) )
		update_user_meta( $customer_id, 'birthday', sanitize_text_field( wp_unslash( $_POST['birthday'] ) ) );
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}
add_action( 'woocommerce_created_customer', 'cbs_woocommerce_save_extra_register_fields' );

// User names with prename.lastname
function cbs_woocommerce_usernames( $new_customer_data ) {
	/* if ( empty( $_POST['woocommerce-register-nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce-register-nonce'] ) ), 'woocommerce-register' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) ); */

	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_POST['billing_first_name'] ) ) $first_name = sanitize_text_field( wp_unslash( $_POST['billing_first_name'] ) );
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( isset( $_POST['billing_last_name'] ) ) $last_name = sanitize_text_field( wp_unslash( $_POST['billing_last_name'] ) );

	if ( !empty( $first_name ) || !empty( $last_name ) ) {
		$complete_name = trim( $first_name ) . ' ' . trim( $last_name );
		$username = sanitize_user( str_replace( ' ', '.', strtolower( $complete_name ) ) );
		if ( !username_exists( $username ) )
			$new_customer_data['user_login'] = $username;
	}

	return $new_customer_data;
}
add_filter( 'woocommerce_new_customer_data', 'cbs_woocommerce_usernames', 10, 1 );

// Referral
function cbs_woocommerce_created_customer( $customer_id, $new_customer_data, $password_generated ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified woocommerce-register in WC_Form_Handler::process_registration() before creating the account
	if ( !get_option( 'course_booking_system_woocommerce_referral' ) || !isset( $_POST['woocommerce-register-nonce'] ) )
		return;

	$referral = isset( $_POST['referral'] ) ? sanitize_email( wp_unslash( $_POST['referral'] ) ) : '';
	if ( !empty( $referral ) ) {
		$price_level = get_option( 'course_booking_system_woocommerce_referral_price_level' );
		$limit = get_option( 'course_booking_system_woocommerce_referral_limit' );

		$referrer = get_user_by( 'email', $referral );
		if ( !empty( $referrer ) ) {
			$user_id = $referrer->ID;

			// Referring persons must have one paid purchase at least in order to be able to make a recommendation
			if ( !wc_get_orders( array( 'customer_id' => $user_id, 'status' => wc_get_is_paid_statuses(), 'limit' => 1, 'return' => 'ids' ) ) )
				return;

			$card_names   = array( 1 => 'card', 2 => 'card_2', 3 => 'card_3', 4 => 'card_4', 5 => 'card_5' );
			$card_name    = $card_names[$price_level];
			$card         = get_the_author_meta( $card_name, $user_id );

			$expire_names = array( 1 => 'expire', 2 => 'expire_2', 3 => 'expire_3', 4 => 'expire_4', 5 => 'expire_5' );
			$expire_name  = $expire_names[$price_level];
			$expire       = get_the_author_meta( $expire_name, $user_id );

			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$referrals = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cbs_logs WHERE user_id = %d AND action = %s", array( $user_id, 'referral ('.$referral.')' ) ) );

			// Counted per referrer too, so a new email address does not start a new count
			$referrals = max( $referrals, intval( get_user_meta( $user_id, 'cbs_referrals', true ) ) );

			// Every recommendation is logged for the referrer and for the new customer, so only the entries of the referrer are counted. Once the limit is reached nobody gets a credit.
			if ( $referrals >= intval( $limit ) )
				return;

			// Referrer customer: one more course on a valid card, otherwise a new card with one course
			if ( !empty( $card ) && $expire > gmdate( 'Y-m-d' ) ) {
				$card_balance = $card + 1;
			} else {
				$card_balance = 1;
				update_user_meta( $user_id, $expire_name, gmdate( 'Y-m-d', strtotime( '+1 month' ) ) );
			}
			update_user_meta( $user_id, $card_name, $card_balance );
			cbs_log( $user_id, $card_name, $card_balance, '', 'referral ('.$referral.')' );

			// Created customer
			update_user_meta( $customer_id, $card_name, 1 );
			update_user_meta( $customer_id, $expire_name, gmdate( 'Y-m-d', strtotime( '+1 month' ) ) );
			cbs_log( $customer_id, $card_name, 1, '', 'referral ('.$referral.')' );

			// Referral counter
			update_user_meta( $user_id, 'cbs_referrals', $referrals + 1 );
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}
add_action( 'woocommerce_created_customer', 'cbs_woocommerce_created_customer', 10, 3 );

// Add birthday field to "Edit account" form
function add_birthday_field_to_edit_account_form() {
	if ( !get_option( 'course_booking_system_woocommerce_birthday' ) )
		return;

	$user_id  = get_current_user_id();
	$birthday = get_user_meta( $user_id, 'birthday', true );
	?>
	<p class="form-row form-row-wide">
		<label for="birthday"><?php esc_html_e( 'Birthday', 'course-booking-system' ); ?> <span class="optional">(<?php esc_html_e( 'optional', 'course-booking-system' ); ?>)</span></label>
		<input type="date" class="woocommerce-Input woocommerce-Input--text input-text" name="birthday" id="birthday" value="<?php echo esc_attr( $birthday ); ?>" placeholder="YYYY-MM-DD" />
	</p>
	<?php
}
add_action( 'woocommerce_edit_account_form', 'add_birthday_field_to_edit_account_form' );

function validate_birthday_field_on_save( $args ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified save_account_details in WC_Form_Handler::save_account_details() before this hook runs
	if ( isset( $_POST['birthday'] ) && ! empty( $_POST['birthday'] ) ) {
		$birthday = sanitize_text_field( wp_unslash( $_POST['birthday'] ) );
		if ( !preg_match( '/^\d{4}-\d{2}-\d{2}$/', $birthday ) )
			$args->add( 'birthday_error', esc_html__( 'Please enter a valid date.', 'course-booking-system' ) );
	}
	return $args;
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}
add_filter( 'woocommerce_save_account_details_errors', 'validate_birthday_field_on_save' );

function save_birthday_field_on_account_save( $user_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified save_account_details in WC_Form_Handler::save_account_details() before this hook runs
	if ( isset( $_POST['birthday'] ) )
		update_user_meta( $user_id, 'birthday', sanitize_text_field( wp_unslash( $_POST['birthday'] ) ) );
	// phpcs:enable WordPress.Security.NonceVerification.Missing
}
add_action( 'woocommerce_save_account_details', 'save_birthday_field_on_account_save' );

// Redirect after login and registration to previous page
function cbs_woocommerce_login_registration_redirect( $redirect ) {
	if ( !empty( $redirect ) && wp_validate_redirect( $redirect, false ) )
		return $redirect;

	return wc_get_page_permalink( 'myaccount' );
}
add_filter( 'woocommerce_login_redirect', 'cbs_woocommerce_login_registration_redirect' );
add_filter( 'woocommerce_registration_redirect', 'cbs_woocommerce_login_registration_redirect' );

// Whether the checkout asks for shipping for a product of the order, like WC_Cart::needs_shipping() decides it for the cart
function cbs_order_needs_shipping( $order ) {
	if ( !wc_shipping_enabled() || 0 === wc_get_shipping_method_count( true ) )
		return false;

	foreach ( $order->get_items() as $item ) {
		$product = $item->get_product();
		if ( $product && $product->needs_shipping() )
			return true;
	}

	return false;
}

// Redirect to redeem page if already payed
function cbs_woocommerce_auto_complete_order( $order_id ) {
	if ( !$order_id )
		return;

	// Auto complete order, unless a product has to be shipped: the shop completes those orders itself
	if ( get_option( 'course_booking_system_woocommerce_auto_complete_order' ) ) {
		$order = wc_get_order( $order_id );
		if ( $order && !cbs_order_needs_shipping( $order ) && ( $order->get_status() == 'pending' || $order->get_status() == 'on-hold' || $order->get_status() == 'processing' ) )
			$order->update_status( 'completed' );
	}

	// Redirect to redemption
	$user_id = get_current_user_id();
	$downloads = wc_get_customer_available_downloads( $user_id );
	if ( count( $downloads ) > 0 ) {
		wp_safe_redirect( $downloads[0]['download_url'] );
		exit;
	}
}
add_action( 'woocommerce_thankyou', 'cbs_woocommerce_auto_complete_order', 20, 1 );

// The download permissions the requested download link stands for
function cbs_get_requested_downloads() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- A download link carries the order key instead of a nonce
	if ( empty( $_GET['download_file'] ) || empty( $_GET['order'] ) || empty( $_GET['key'] ) )
		return array();

	$downloads = WC_Data_Store::load( 'customer-download' )->get_downloads( array(
		'order_key'   => sanitize_text_field( wp_unslash( $_GET['order'] ) ),
		'product_id'  => absint( $_GET['download_file'] ),
		'download_id' => sanitize_text_field( wp_unslash( $_GET['key'] ) ),
	) );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	return $downloads;
}

// A card or subscription is redeemed once per purchase. Only the product form sets the download limit to 1, so a download without limit is closed with its redemption: otherwise every click on the link would add the credit again.
function cbs_close_unlimited_download() {
	foreach ( cbs_get_requested_downloads() as $download ) {
		if ( '' === $download->get_downloads_remaining() ) {
			$download->set_downloads_remaining( 0 );
			$download->save();
		}
	}
}

// Redeem
function cbs_woocommerce_download_file_redirect( $file_path, $filename ) {
	$user_id = get_current_user_id();

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$product_id    = isset( $_GET['download_file'] ) ? intval( $_GET['download_file'] ) : 0;
	$price_level   = get_post_meta( $product_id, '_redeem_price_level', true );
	$quantity      = get_post_meta( $product_id, '_redeem_quantity', true );
	$price_level_2 = get_post_meta( $product_id, '_redeem_price_level_2', true );
	$expiry        = get_post_meta( $product_id, '_redeem_expiry', true );
	$expiry_end    = get_post_meta( $product_id, '_redeem_expiry_end', true );
	$subscription_price_level = get_post_meta( $product_id, '_subscription_price_level', true );
	$subscription_expiry      = get_post_meta( $product_id, '_subscription_expiry', true );
	$subscription_start       = get_post_meta( $product_id, '_subscription_start', true );
	$video_url     = get_post_meta( $product_id, '_video_url', true );

	// Videos and other downloads of the shop keep their limit
	if ( ( !empty( $price_level ) && !empty( $quantity ) && ( !empty( $expiry ) || !empty( $expiry_end ) ) ) || ( !empty( $subscription_price_level ) && !empty( $subscription_expiry ) ) )
		cbs_close_unlimited_download();

	$downloads = wc_get_customer_available_downloads( $user_id );
	$count = count( $downloads );

	if ( !empty( $price_level_2 ) && $count > 0 && $product_id == $downloads[0]['product_id'] ) { // Mixed cards
		$price_level = $price_level_2;

		if ( $count == 1 && $quantity == 1 ) // Upgrade cards
			$quantity = $quantity * -1; // Negative quantity
	}

	if ( !empty( $price_level ) && !empty( $quantity ) && ( !empty( $expiry ) || !empty( $expiry_end ) ) ) {
		require 'redeem.php';

		if ( $count > 0 && empty( get_post_meta( $downloads[0]['product_id'], '_video_url', true ) ) ) {
			wp_safe_redirect( $downloads[0]['download_url'] );
			exit;
		} else if ( isset( $_COOKIE['last-course-visited'] ) && filter_var( wp_unslash( $_COOKIE['last-course-visited'] ), FILTER_VALIDATE_URL ) ) {
			wp_safe_redirect( sanitize_url( wp_unslash( $_COOKIE['last-course-visited'] ) ).'&message=purchase' );
			exit;
		} else {
			$account_url = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );
			wp_safe_redirect( $account_url.'?message=purchase' );
			exit;
		}
	} else if ( !empty( $subscription_price_level ) && !empty( $subscription_expiry ) ) {
		require 'subscription.php';

		if ( $count > 0 && empty( get_post_meta( $downloads[0]['product_id'], '_video_url', true ) ) ) {
			wp_safe_redirect( $downloads[0]['download_url'] );
			exit;
		} else {
			$account_url = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );
			wp_safe_redirect( $account_url.'?message=subscription' );
			exit;
		}
	} else if ( !empty( $video_url ) ) {
		$count--;
		if ( $count > 1 && $product_id != $downloads[$count]['product_id'] && !empty( get_post_meta( $downloads[$count]['product_id'], '_video_url', true ) ) ) {
			wp_safe_redirect( $downloads[$count]['download_url'] );
			exit;
		} else {
			$account_url = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );
			wp_safe_redirect( $account_url.'video/?message=purchase' );
			exit;
		}
	}
}
add_action( 'woocommerce_download_file_xsendfile', 'cbs_woocommerce_download_file_redirect', 5, 2 );
add_action( 'woocommerce_download_file_redirect', 'cbs_woocommerce_download_file_redirect', 5, 2 );

function cbs_woocommerce_download_file_redeem( $order ) {
	global $wpdb;
	$user_id = $order->get_user_id();
	$downloads = wc_get_customer_available_downloads( $user_id );

	foreach ( $downloads as $download ) {
		$download_path = wp_parse_url( $download['download_url'] );
		parse_str( $download_path['query'], $get_download );
		$product_id = sanitize_text_field( $get_download['download_file'] );
		$order_key = sanitize_text_field( $get_download['order'] );

		$price_level   = get_post_meta( $product_id, '_redeem_price_level', true );
		$quantity      = get_post_meta( $product_id, '_redeem_quantity', true );
		$price_level_2 = get_post_meta( $product_id, '_redeem_price_level_2', true );
		$expiry        = get_post_meta( $product_id, '_redeem_expiry', true );
		$expiry_end    = get_post_meta( $product_id, '_redeem_expiry_end', true );
		$video_url     = get_post_meta( $product_id, '_video_url', true );

		if ( !empty( $price_level ) && !empty( $quantity ) && ( !empty( $expiry ) || !empty( $expiry_end ) ) ) {
			// A download without limit is one redemption
			$remaining = '' === $download['downloads_remaining'] ? 1 : intval( $download['downloads_remaining'] );

			for ( $i = 0; $i < $remaining; $i++ ) {
				require 'redeem.php';
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$wpdb->prefix.'woocommerce_downloadable_product_permissions',
				array( 'downloads_remaining' => 0, 'download_count' => $remaining ),
				array( 'order_key' => $order_key, 'product_id' => $product_id ),
				array( '%d', '%d' ),
				array( '%s', '%d' )
			);

			if ( !empty( $price_level_2 ) ) { // Mixed cards
				for ( $i = 0; $i < $remaining; $i++ ) {
					$price_level = $price_level_2;
					require 'redeem.php';
				}
				break;
			}
		}
	}
}
add_action( 'woocommerce_admin_order_data_after_order_details', 'cbs_woocommerce_download_file_redeem' );

/* function cbs_woocommerce_download_file_redeem( $order, $data_store ) {
	global $wpdb;

	if ( !is_admin() ) {
		return;
	}

	if ( get_option( 'course_booking_system_woocommerce_auto_complete_order' ) ) {
		if ( $order->get_status() == 'pending' || $order->get_status() == 'processing' || $order->get_status() == 'on-hold' ) {
			$order->update_status( 'completed' );
		}
	}

	$user_id = get_post_meta( $order->id, '_customer_user', true );
	$downloads = wc_get_customer_available_downloads( $user_id );

	foreach ( $downloads as $download ) {
		$download_path = wp_parse_url( $download['download_url'] );
		parse_str( $download_path['query'], $get_download );
		$product_id = sanitize_text_field( $get_download['download_file'] );
		$order_key = sanitize_text_field( $get_download['order'] );

		// if ( $temp != $product_id) { // pretends that mixed cards (same product_id) are not getting redeemed multiple times
			$temp = $product_id;

			$product = wc_get_product( $product_id );
			$files = $product->get_files();

			// foreach ( $files as $file ) {
				$product_id    = $downloads[0]['product_id'];
				$price_level   = get_post_meta( $product_id, '_redeem_price_level', true );
				$quantity      = get_post_meta( $product_id, '_redeem_quantity', true );
				$price_level_2 = get_post_meta( $product_id, '_redeem_price_level_2', true );
				$expiry        = get_post_meta( $product_id, '_redeem_expiry', true );

				// if ( count($downloads) > 0 ) { echo '<pre>'; print_r($downloads); echo '</pre>'; exit; }

				if ( !empty( $price_level ) && !empty( $quantity ) && !empty( $expiry ) ) {
					require 'redeem.php';

					$wpdb->update(
						$wpdb->prefix.'woocommerce_downloadable_product_permissions', 
						array( 'downloads_remaining' => 0, 'download_count' => 1 ), 
						array( 'order_key' => $order_key ),
						array( '%d', '%d' ),
						array( '%s' )
					);

					if ( !empty( $price_level_2 ) && count( $downloads ) > 0 ) { // Mixed cards
						$price_level = $price_level_2;
						require 'redeem.php';
						break; // pretends that mixed cards (same product_id) are not getting redeemed multiple times
					}
				}
			// }
		// }
	}
}
// add_action( 'woocommerce_process_shop_order_meta', 'cbs_woocommerce_download_file_redeem', 10, 2 );
// add_action( 'save_post_shop_order', 'cbs_woocommerce_download_file_redeem', 1000, 3 );
add_action( 'woocommerce_after_order_object_save', 'cbs_woocommerce_download_file_redeem', 100, 2 ); */

// Withdrawal
function cbs_withdraw_redeemed_card_on_withdrawal( $order, $request ) {
	$order_id = $order->get_id();
	cbs_withdraw_redeemed_card( $order_id, $order );
}
add_action( 'eu_owb_woocommerce_withdrawal_request_confirmed', 'cbs_withdraw_redeemed_card_on_withdrawal', 20, 2 );

function cbs_withdraw_redeemed_card( $order_id, $order ) {
	global $wpdb;
	$user_id = $order->get_user_id();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$downloads = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}woocommerce_downloadable_product_permissions WHERE order_id = %d", array( $order_id ) ) );
	foreach ( $downloads as $download ) {
		$product_id = $download->product_id;
		$order_key = $download->order_key;

		$price_level   = get_post_meta( $product_id, '_redeem_price_level', true );
		$quantity      = !empty( get_post_meta( $product_id, '_redeem_quantity', true ) ) ? get_post_meta( $product_id, '_redeem_quantity', true ) * -1 : 0; // Multiplicate by -1 to get negative quantity
		$price_level_2 = get_post_meta( $product_id, '_redeem_price_level_2', true );
		$expiry        = get_post_meta( $product_id, '_redeem_expiry', true );
		$expiry_end    = get_post_meta( $product_id, '_redeem_expiry_end', true );
		$video_url     = get_post_meta( $product_id, '_video_url', true );

		if ( !empty( $price_level ) && !empty( $quantity ) && ( !empty( $expiry ) || !empty( $expiry_end ) ) ) {
			require 'redeem.php';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$wpdb->prefix.'woocommerce_downloadable_product_permissions', 
				array( 'downloads_remaining' => 1 ), 
				array( 'order_key' => $order_key ),
				array( '%d' ),
				array( '%s' )
			);

			if ( !empty( $price_level_2 ) ) { // Mixed cards
				$price_level = $price_level_2;
				require 'redeem.php';
				break;
			}
		}
	}
}
add_action( 'woocommerce_order_status_cancelled', 'cbs_withdraw_redeemed_card', 20, 2 );
add_action( 'woocommerce_order_status_refunded', 'cbs_withdraw_redeemed_card', 20, 2 );
// add_action( 'woocommerce_order_status_failed', 'cbs_withdraw_redeemed_card', 20, 2 );

// Redirect to account page if download already redeemed. WooCommerce reports every problem of a download link with wp_die(), so all other problems keep their message.
function cbs_wp_die_handler( $message, $title = '', $args = array() ) {
	foreach ( cbs_get_requested_downloads() as $download ) {
		if ( '' !== $download->get_downloads_remaining() && $download->get_downloads_remaining() <= 0 ) {
			$account_url = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );
			wp_safe_redirect( add_query_arg( 'message', 'limit', $account_url ) );
			exit;
		}
	}

	_default_wp_die_handler( $message, $title, $args );
}
add_filter( 'wp_die_handler', function( $handler ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return ( !is_admin() && isset($_REQUEST['download_file']) && isset($_REQUEST['order']) ) ? 'cbs_wp_die_handler' : $handler;
}, 10 );

// Check if settings are correct
function cbs_woocommerce_file_download_method() {
	// Check if supported download method is used
	$woocommerce_file_download_method = get_option( 'woocommerce_file_download_method' );
	/* $woocommerce_downloads_require_login = get_option( 'woocommerce_downloads_require_login' );
	if ( ( $woocommerce_file_download_method != 'xsendfile' && $woocommerce_file_download_method != 'redirect' ) || $woocommerce_downloads_require_login != 'yes' ) { */
	if ( ( $woocommerce_file_download_method != 'xsendfile' && $woocommerce_file_download_method != 'redirect' ) ) {
		?>
		<div class="error">
			<?php // translators: %s is the admin url to the WooCommerce file download method setting ?>
			<p><?php printf( wp_kses_post( 'The plugin "Course Booking System" uses the <a href="%s">WooCommerce file download method setting</a> to redeem products. Please make sure that the setting is set to "X-Accel-Redirect / X-Sendfile" or "Redirect only (Insecure)". Please also make sure that the setting "Downloads Require Login" is checked.', 'course-booking-system' ), esc_url( admin_url().'/admin.php?page=wc-settings&tab=products&section=downloadable' ) ); ?></p>
		</div>
		<?php
	}

	// Check if user can login via account page
	$woocommerce_enable_guest_checkout = get_option( 'woocommerce_enable_guest_checkout' );
	$woocommerce_enable_checkout_login_reminder = get_option( 'woocommerce_enable_checkout_login_reminder' );
	if ( $woocommerce_enable_guest_checkout != 'no' || $woocommerce_enable_checkout_login_reminder != 'yes' ) {
		?>
		<div class="error">
			<?php // translators: %s is the admin url to the WooCommerce user account setting ?>
			<p><?php printf( wp_kses_post( 'The plugin "Course Booking System" uses the <a href="%s">WooCommerce user account</a> to redeem products. Please make sure that the setting for "Allow customers to place orders without an account" is not checked and the setting for "Allow customers to log into an existing account during checkout" is checked.', 'course-booking-system' ), esc_url( admin_url().'/admin.php?page=wc-settings&tab=account' ) ); ?></p>
		</div>
		<?php
	}
}
add_action( 'admin_notices', 'cbs_woocommerce_file_download_method' );

// Filter products by price level
function cbs_show_only_products_with_specific_metakey( $meta_query, $query ) {
	if ( !is_shop() || get_option( 'woocommerce_shop_page_display' ) ) return $meta_query;

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$price_level = isset( $_GET['price-level'] ) ? intval( $_GET['price-level'] ) : 0;

	if ( empty( $price_level ) )
		return $meta_query;

	$meta_query[] = array(
		'relation' => 'OR',
		array(
			'key' => '_redeem_price_level',
			'value' => $price_level,
			'compare' => 'EXISTS'
		), array(
			'key' => '_redeem_price_level_2',
			'value' => $price_level,
			'compare' => 'EXISTS'
		), array(
			'key' => '_subscription_price_level',
			'value' => $price_level,
			'compare' => 'EXISTS'
		)
	);

	return $meta_query;
}
add_filter( 'woocommerce_product_query_meta_query', 'cbs_show_only_products_with_specific_metakey', 10, 2 );

function cbs_woocommerce_product_archive_description() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$price_level = isset( $_GET['price-level'] ) ? intval( $_GET['price-level'] ) : 0;

	if ( empty( $price_level ) || get_option( 'woocommerce_shop_page_display' ) )
		return;

	wc_print_notice( esc_html__( 'Thank you for your interest in a card for your desired course. The appropriate cards are shown below.', 'course-booking-system' ).' <a href="'.esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ).'" tabindex="1" class="button wc-forward">'.esc_html__( 'Show all products', 'course-booking-system' ).'</a>', 'notice' );
	?>

	<ul class="cbs-booking-progress">
		<li class="cbs-booking-progress-step active">
			<div class="cbs-booking-progress-step-number">1</div>
			<div class="cbs-booking-progress-step-description"><?php esc_html_e( 'Choose course', 'course-booking-system' ); ?></div>
		</li>
		<li class="cbs-booking-progress-step active">
			<div class="cbs-booking-progress-step-number">2</div>
			<div class="cbs-booking-progress-step-description"><?php esc_html_e( 'Choose product', 'course-booking-system' ); ?></div>
		</li>
		<li class="cbs-booking-progress-step">
			<div class="cbs-booking-progress-step-number">3</div>
			<div class="cbs-booking-progress-step-description"><?php esc_html_e( 'Payment', 'course-booking-system' ); ?></div>
		</li>
		<li class="cbs-booking-progress-step">
			<div class="cbs-booking-progress-step-number">4</div>
			<div class="cbs-booking-progress-step-description"><?php esc_html_e( 'Confirm booking', 'course-booking-system' ); ?></div>
		</li>
	</ul>

	<?php
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$last_course_visited = isset( $_REQUEST['last-course-visited'] ) ? wp_parse_url( sanitize_url( wp_unslash( $_REQUEST['last-course-visited'] ) ) )['query'] : 'course_id=0';
	parse_str( $last_course_visited, $temp );
	$course_id = intval( $temp['course_id'] );
	$courses = cbs_get_courses( array(
		'id' => $course_id
	) );
	$post_id = !empty( $courses ) ? reset( $courses )->post_id : 0;

	if ( !empty( $post_id ) ) :
		?>
		<div class="cbs-booking-overview" style="background-color: <?php echo esc_attr( get_post_meta( $post_id, 'color', true ) ); ?>; color: <?php echo esc_attr( get_post_meta( $post_id, 'text_color', true ) ); ?>; <?php echo has_post_thumbnail( $post_id ) ? 'background-image: url('.esc_url( get_the_post_thumbnail_url( $post_id ) ).');' : ''; ?>"><div class="overlay" style="background-color: <?php echo esc_attr( get_post_meta( $post_id, 'color', true ) ); ?>"></div>
			<h2><?php esc_html_e( 'Course details', 'course-booking-system' ); ?></h2>
			<h3><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
			<p><?php esc_html_e( 'Price Level', 'course-booking-system' ) ?> <?php echo esc_html( cbs_get_price_level_name( $price_level ) ); ?></p>
		</div>
	<?php endif; ?>

	<div class="cbs-booking-products">
		<h2><?php esc_html_e( 'How would you like to participate?', 'course-booking-system' ); ?></h2>
		<p><?php esc_html_e( 'Unfortunately you do not have a valid card. Please buy a new card in our online shop.', 'course-booking-system' ); ?></p>
		<?php
		$products = new WP_Query( array(
			'post_type' => 'product',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query' => array(
				'relation' => 'OR',
				array(
					'key' => '_redeem_price_level',
					'value' => $price_level,
					'compare' => '='
				), array(
					'key' => '_redeem_price_level_2',
					'value' => $price_level,
					'compare' => '='
				), array(
					'key' => '_subscription_price_level',
					'value' => $price_level,
					'compare' => '='
				)
			)
		) );
		if ( $products->have_posts() ) :
			while ( $products->have_posts() ) : $products->the_post();
				$product_id = $products->post->ID;
				$product = wc_get_product( $product_id );
				?>
				<div class="cbs-booking-product">
					<h3><a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>"><?php echo esc_html( $product->get_title() ); ?></a></h3>
					<p class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></p>
					<p><a href="<?php echo esc_url( wc_get_checkout_url() ); ?>?add-to-cart=<?php echo intval( $product_id ); ?>" name="add-to-cart" class="single_add_to_cart_button alt product_type_simple add_to_cart_button <?php echo esc_attr( cbs_get_button_classes() ); ?>"><?php esc_html_e( 'Buy product', 'course-booking-system' ); ?></a></p>
				</div>
				<?php
			endwhile;
		endif;
		wp_reset_postdata();
		?>
	</div>

	<h2><?php esc_html_e( 'More options', 'course-booking-system' ); ?></h2>
	<?php
}
// add_action( 'woocommerce_archive_description', 'cbs_woocommerce_product_archive_description', 10 );
add_action( 'woocommerce_before_shop_loop', 'cbs_woocommerce_product_archive_description', 10 );

// Cookies
function cbs_cookie_last_course_visited() {
	if ( isset( $_GET['last-course-visited'] ) && isset( $_GET['nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'cbs-single-course-nonce' ) ) {
		$url = urldecode( sanitize_url( wp_unslash( $_GET['last-course-visited'] ) ) );

		// Only pages of this site: the account shows this URL as a link after the purchase, and logged-out visitors all share the same nonce
		// Read on the server only, so HttpOnly and on HTTPS sites Secure. time() instead of the local time stamp, which shifted the expiry by the time zone offset.
		if ( wp_validate_redirect( $url, false ) )
			setcookie( 'last-course-visited', $url, time() + HOUR_IN_SECONDS, '/', '', is_ssl(), true );
	}
}
add_action( 'init', 'cbs_cookie_last_course_visited' );