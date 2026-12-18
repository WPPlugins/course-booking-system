<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function cbs_action_booking( $custom_user_id ) {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$course_id = isset( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
	$date      = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$user_id   = empty( $custom_user_id ) && isset( $_REQUEST['user_id'] ) ? intval( $_REQUEST['user_id'] ) : $custom_user_id;

	if ( empty( $course_id ) || empty( $date ) || empty( $user_id ) || !is_user_logged_in() || !current_user_can( 'read' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	$courses = cbs_get_courses( array(
		'id' => $course_id
	) );
	foreach ( $courses as $course ) {
		$course_post_title = $course->post_title;
		$day = $course->day;
		$start = $course->start;
		$end = $course->end;
		$substitute_id = cbs_get_substitute_id( $course_id, $date );
		$course_user_id = !empty( $substitute_id ) ? $substitute_id : $course->user_id;

		$attendance  = get_post_meta( $course->post_id, 'attendance', true );
		$free        = get_post_meta( $course->post_id, 'free', true );
		$price_level = get_post_meta( $course->post_id, 'price_level', true );
	}

	if ( empty( $courses ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// Course managers may book any date for their customers, and the automatic booking from the waiting list has checked the free place itself. Everybody else gets the rules of the single course view, because a request can be sent without its buttons.
	if ( empty( $custom_user_id ) && !in_array( reset( $current_user->roles ), $roles ) ) {
		$booking_error = cbs_get_booking_error( reset( $courses ), $date );
		if ( !empty( $booking_error ) ) {
			wc_print_notice( esc_html( $booking_error ), 'error' );
			wp_die();
		}
	}

	if ( $price_level == 5 ) {
		$flat = get_the_author_meta( 'flat_5', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire_5', $user_id );
	} else if ( $price_level == 4 ) {
		$flat = get_the_author_meta( 'flat_4', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire_4', $user_id );
	} else if ( $price_level == 3 ) {
		$flat = get_the_author_meta( 'flat_3', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire_3', $user_id );
	} else if ( $price_level == 2 ) {
		$flat = get_the_author_meta( 'flat_2', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire_2', $user_id );
	} else {
		$flat = get_the_author_meta( 'flat', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire', $user_id );
	}

	$date_format = get_option( 'date_format' );

	$blog_title  = get_bloginfo( 'name' );
	$admin_email = get_option( 'admin_email' );
	$account_url = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );

	$woocommerce_email_base_color = get_option( 'woocommerce_email_base_color' );

	$email_booking = get_option( 'course_booking_system_email_booking' );
	if ( $attendance <= 2 ) // Send booking emails always if the attendance is 2 or lower
		$email_booking = 1;

	if ( $free || ( $flat && gmdate( 'Y-m-d', strtotime( $flat_expire ) ) >= $date ) ) {
		if ( is_user_logged_in() && !empty( $user_id ) && ( get_current_user_id() == $user_id || !empty( $custom_user_id ) || in_array( reset( $current_user->roles ), $roles ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$wpdb->prefix.'cbs_bookings',
				array( 'course_id' => $course_id, 'date' => $date, 'user_id' => $user_id ),
				array( '%d', '%s', '%d' )
			);

			if ( empty( $custom_user_id ) ) {
				$woocommerce_myaccount_page_id = get_option( 'woocommerce_myaccount_page_id' );
				wc_print_notice( esc_html__( 'Thank you for booking the course.', 'course-booking-system' ).' <a href="'.esc_url( get_permalink( $woocommerce_myaccount_page_id ) ).'" tabindex="1" class="button wc-forward"><span class="forward-icon">»</span> '.esc_html( get_the_title( $woocommerce_myaccount_page_id ) ).'</a>', 'success' );
			} else {
				return TRUE;
			}

			// Email for course booking: Send an email if a customer books a course
			if ( $email_booking ) {
				$user_info = get_userdata( $user_id );
				$trainer_info = get_userdata( $course_user_id );

				$subject = __( 'Course booking on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) );

				// Email to trainer
				$to = cbs_get_email_recipient( $trainer_info );
				$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$trainer_info->first_name.' '.$trainer_info->last_name.',</p><p style="margin: 0 0 16px;">'.$user_info->first_name.' '.$user_info->last_name.' '.__( 'booked the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p>';
				$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

				wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );

				// Email to user
				$to = cbs_get_email_recipient( $user_info );
				$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$user_info->first_name.' '.$user_info->last_name.',</p><p style="margin: 0 0 16px;">'.__( 'You booked the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'You can see the courses you have booked in your account:', 'course-booking-system' ).' <a class="link" href="'.$account_url.'" style="font-weight: normal; text-decoration: underline; color: '.$woocommerce_email_base_color.';">'.$account_url.'</a></p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'Your team from', 'course-booking-system' ).' '.$blog_title.'</p>';
				$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

				wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
			}
		}
	} else {
		$price_level_for_lower_course = get_option( 'course_booking_system_price_level_for_lower_course' );

		if ( $price_level == 5 ) {
			$card_name = 'card_5';
			$expire_name = 'expire_5';

			$card = get_the_author_meta( $card_name, $user_id );
			$expire = get_the_author_meta( $expire_name, $user_id );
		} else if ( $price_level == 4 ) {
			$card_name = 'card_4';
			$expire_name = 'expire_4';

			$card = get_the_author_meta( $card_name, $user_id );
			$expire = get_the_author_meta( $expire_name, $user_id );

			if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_5';
				$expire_name = 'expire_5';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			}
		} else if ( $price_level == 3 ) {
			$card_name = 'card_3';
			$expire_name = 'expire_3';

			$card = get_the_author_meta( $card_name, $user_id );
			$expire = get_the_author_meta( $expire_name, $user_id );

			if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_4';
				$expire_name = 'expire_4';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_5';
				$expire_name = 'expire_5';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			}
		} else if ( $price_level == 2 ) {
			$card_name = 'card_2';
			$expire_name = 'expire_2';

			$card = get_the_author_meta( $card_name, $user_id );
			$expire = get_the_author_meta( $expire_name, $user_id );

			if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_3';
				$expire_name = 'expire_3';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_4';
				$expire_name = 'expire_4';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_5';
				$expire_name = 'expire_5';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			}
		} else {
			$card_name = 'card';
			$expire_name = 'expire';

			$card = get_the_author_meta( $card_name, $user_id );
			$expire = get_the_author_meta( $expire_name, $user_id );

			if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_2';
				$expire_name = 'expire_2';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_3';
				$expire_name = 'expire_3';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_4';
				$expire_name = 'expire_4';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
				$card_name = 'card_5';
				$expire_name = 'expire_5';

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );
			}
		}

		if ( is_user_logged_in() && !empty( $user_id ) && ( get_current_user_id() == $user_id || !empty( $custom_user_id ) || in_array( reset( $current_user->roles ), $roles ) ) ) {
			if ( $card > 0 && $expire >= $date ) {
				$card--;
				update_user_meta( $user_id, $card_name, $card );
				cbs_log( $user_id, $card_name, $card, $course_id, __FUNCTION__ );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert(
					$wpdb->prefix.'cbs_bookings',
					array( 'course_id' => $course_id, 'date' => $date, 'user_id' => $user_id ),
					array( '%d', '%s', '%d' )
				);

				if ( empty( $custom_user_id ) ) {
					$woocommerce_myaccount_page_id = get_option( 'woocommerce_myaccount_page_id' );
					wc_print_notice( esc_html__( 'Thank you for booking the course.', 'course-booking-system' ).' <a href="'.esc_url( get_permalink( $woocommerce_myaccount_page_id ) ).'" tabindex="1" class="button wc-forward"><span class="forward-icon">»</span> '.esc_html( get_the_title( $woocommerce_myaccount_page_id ) ).'</a>', 'success' );
				} else {
					return TRUE;
				}

				// Email for course booking: Send an email if a customer books a course
				if ( $email_booking ) {
					$user_info = get_userdata( $user_id );
					$trainer_info = get_userdata( $course_user_id );

					$subject = __( 'Course booking on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) );

					// Email to trainer
					$to = cbs_get_email_recipient( $trainer_info );
					$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$trainer_info->first_name.' '.$trainer_info->last_name.',</p><p style="margin: 0 0 16px;">'.$user_info->first_name.' '.$user_info->last_name.' '.__( 'booked the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p>';
					$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );

					// Email to user
					$to = cbs_get_email_recipient( $user_info );
					$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$user_info->first_name.' '.$user_info->last_name.',</p><p style="margin: 0 0 16px;">'.__( 'You booked the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'You can see the courses you have booked in your account:', 'course-booking-system' ).' <a class="link" href="'.$account_url.'" style="font-weight: normal; text-decoration: underline; color: '.$woocommerce_email_base_color.';">'.$account_url.'</a></p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'Your team from', 'course-booking-system' ).' '.$blog_title.'</p>';
					$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
				}
			} else {
				wc_print_notice( esc_html__( 'No valid card available.', 'course-booking-system' ), 'error' );
			}
		}
	}

	cbs_action_waitlist_delete();

	wp_die();
}
add_action( 'wp_ajax_cbs_action_booking', 'cbs_action_booking' );

function cbs_action_booking_delete() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$booking_id = isset( $_REQUEST['booking_id'] ) ? intval( $_REQUEST['booking_id'] ) : 0;
	$course_id  = isset( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
	$date       = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$user_id    = isset( $_REQUEST['user_id'] ) ? intval( $_REQUEST['user_id'] ) : 0;

	if ( empty( $booking_id ) || empty( $course_id ) || empty( $date ) || empty( $user_id ) || !is_user_logged_in() || !current_user_can( 'read' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// Goodwill credits the card even after the cancellation deadline, so only course managers may use it
	$goodwill = !empty( $_REQUEST['goodwill'] ) && in_array( reset( $current_user->roles ), $roles );

	$courses = cbs_get_courses( array(
		'id' => $course_id
	) );
	foreach ( $courses as $course ) :
		$attendance  = get_post_meta( $course->post_id, 'attendance', true );
		$free        = get_post_meta( $course->post_id, 'free', true );
		$price_level = get_post_meta( $course->post_id, 'price_level', true );
	endforeach;

	if ( $price_level == 5 ) {
		$flat = get_the_author_meta( 'flat_5', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire_5', $user_id );
	} else if ( $price_level == 4 ) {
		$flat = get_the_author_meta( 'flat_4', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire_4', $user_id );
	} else if ( $price_level == 3 ) {
		$flat = get_the_author_meta( 'flat_3', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire_3', $user_id );
	} else if ( $price_level == 2 ) {
		$flat = get_the_author_meta( 'flat_2', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire_2', $user_id );
	} else {
		$flat = get_the_author_meta( 'flat', $user_id );
		$flat_expire = get_the_author_meta( 'flat_expire', $user_id );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$courses = $wpdb->get_results( $wpdb->prepare( "SELECT post_title, day, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id WHERE {$wpdb->prefix}cbs_data.id = %d LIMIT 1", array( $course_id ) ) );
	foreach ( $courses as $course ) {
		$course_post_title = $course->post_title;
		$start = $course->start;
		$end = $course->end;
		$day = $course->day;
		$course_user_id = $course->user_id;
	}

	$date_format = get_option( 'date_format' );

	$blog_title  = get_bloginfo( 'name' );
	$admin_email = get_option( 'admin_email' );
	$account_url = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );

	$woocommerce_email_base_color = get_option( 'woocommerce_email_base_color' );

	$deleting_in_advance    = get_option( 'course_booking_system_deleting_in_advance' );
	$expire_extend          = get_option( 'course_booking_system_expire_extend' );
	$waitlist_auto_booking  = get_option( 'course_booking_system_waitlist_auto_booking' );
	$email_deleting         = get_option( 'course_booking_system_email_deleting' );
	$email_booking          = get_option( 'course_booking_system_email_booking' );
	$email_cancel           = get_option( 'course_booking_system_email_cancel' );
	$email_cancel_address   = get_option( 'course_booking_system_email_cancel_address' );
	$email_waitlist         = get_option( 'course_booking_system_email_waitlist' );
	$email_waitlist_address = get_option( 'course_booking_system_email_waitlist_address' );

	$sms             = get_option( 'course_booking_system_sms' );
	$sms_sender_name = get_option( 'course_booking_system_sms_sender_name' );
	$sms_token       = get_option( 'course_booking_system_sms_token' );
	$sms_waitlist    = get_option( 'course_booking_system_sms_waitlist' );

	if ( $attendance <= 2 ) // Send booking emails always if the attendance is 2 or lower
		$email_booking = 1;

	$deleted = false;
	if ( is_user_logged_in() && !empty( $user_id ) && ( get_current_user_id() == $user_id || in_array( reset( $current_user->roles ), $roles ) ) ) {

		// Delete the booking first and act only if a row was really removed, so a double request cannot credit a card twice
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete(
			$wpdb->prefix.'cbs_bookings',
			array( 'booking_id' => $booking_id, 'course_id' => $course_id, 'date' => $date, 'user_id' => $user_id ),
			array( '%d', '%d', '%s', '%d' )
		);

		// A deleted customer has no card to credit and gets no mails, the booking is only removed
		if ( $deleted && get_userdata( $user_id ) ) {
			$credit = $goodwill || ( !$free && !( $flat && gmdate( 'Y-m-d', strtotime( $flat_expire ) ) >= $date ) && ( strtotime( $date.' '.$start ) - $deleting_in_advance * HOUR_IN_SECONDS ) > current_time( 'timestamp' ) );

			// Lets sites credit a late cancellation
			$credit = apply_filters( 'cbs_cancellation_credit', $credit, $user_id, $course_id, $date, !empty( $_REQUEST['credit_request'] ) );

			if ( $credit ) {
				if ( $price_level == 5 ) {
					$card_name = 'card_5';
					$expire_name = 'expire_5';
				} else if ( $price_level == 4 ) {
					$card_name = 'card_4';
					$expire_name = 'expire_4';
				} else if ( $price_level == 3 ) {
					$card_name = 'card_3';
					$expire_name = 'expire_3';
				} else if ( $price_level == 2 ) {
					$card_name = 'card_2';
					$expire_name = 'expire_2';
				} else {
					$card_name = 'card';
					$expire_name = 'expire';
				}

				$card = get_the_author_meta( $card_name, $user_id );
				$expire = get_the_author_meta( $expire_name, $user_id );

				$card = intval( $card ) + 1;
				update_user_meta( $user_id, $card_name, $card );
				cbs_log( $user_id, $card_name, $card, $course_id, __FUNCTION__ );

				$abo_expire = get_the_author_meta( 'abo_expire', $user_id );
				if ( !empty( $abo_expire ) && $abo_expire > $expire && $abo_expire >= $date ) { // Set subscription expire date if available
					update_user_meta( $user_id, $expire_name, $abo_expire );
				} else if ( empty( $expire ) || $expire < $date ) { // Fallback if course was booked with a higher card and the new price level card has no expiry date yet
					update_user_meta( $user_id, $expire_name, gmdate( 'Y-m-d', strtotime( '+1 month' ) ) );
				} else if ( $expire_extend && get_current_user_id() != $user_id ) {
					$expire = gmdate( 'Y-m-d', strtotime( $expire.' +1 week' ) );
					update_user_meta( $user_id, $expire_name, $expire );
				}

				wc_print_notice( esc_html__( 'The booking was reversed successfully. A credit has been added to the card.', 'course-booking-system' ), 'notice' );

				// Email for course booking: Send an email if a customer books a course
				if ( $email_booking ) {
					$user_info = get_userdata( $user_id );
					$trainer_info = get_userdata( $course_user_id );

					$subject = __( 'Course reversion on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) );

					// Email to trainer
					$to = cbs_get_email_recipient( $trainer_info );
					$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$trainer_info->first_name.' '.$trainer_info->last_name.',</p><p style="margin: 0 0 16px;">'.$user_info->first_name.' '.$user_info->last_name.' '.__( 'reversed the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'The booking was reversed successfully. A credit has been added to the card.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p>';
					$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );

					// Email to user
					$to = cbs_get_email_recipient( $user_info );
					$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$user_info->first_name.' '.$user_info->last_name.',</p><p style="margin: 0 0 16px;">'.__( 'You reversed the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'The booking was reversed successfully. A credit has been added to the card.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'Please book another course through your account:', 'course-booking-system' ).' <a class="link" href="'.$account_url.'" style="font-weight: normal; text-decoration: underline; color: '.$woocommerce_email_base_color.';">'.$account_url.'</a></p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'Your team from', 'course-booking-system' ).' '.$blog_title.'</p>';
					$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
				}
			} else {
				wc_print_notice( esc_html__( 'Thank you for canceling the course.', 'course-booking-system' ), 'error' );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert(
					$wpdb->prefix.'cbs_cancellations',
					array( 'course_id' => $course_id, 'date' => $date, 'user_id' => $user_id ),
					array( '%d', '%s', '%d' )
				);

				// Email for course booking: Send an email if a customer books a course
				if ( $email_booking ) {
					$user_info = get_userdata( $user_id );
					$trainer_info = get_userdata( $course_user_id );

					$subject = __( 'Course cancellation on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) );

					// Email to trainer
					$to = cbs_get_email_recipient( $trainer_info );
					$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$trainer_info->first_name.' '.$trainer_info->last_name.',</p><p style="margin: 0 0 16px;">'.$user_info->first_name.' '.$user_info->last_name.' '.__( 'cancelled the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p>';
					$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );

					// Email to user
					$to = cbs_get_email_recipient( $user_info );
					$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$user_info->first_name.' '.$user_info->last_name.',</p><p style="margin: 0 0 16px;">'.__( 'You cancelled the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'Thank you for canceling the course.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'Your team from', 'course-booking-system' ).' '.$blog_title.'</p>';
					$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
				}

				// Email in case of course cancellation: Send an email if a customer cancels a course
				if ( $email_cancel ) {
					$user_info = get_userdata( $user_id );
					$trainer_info = get_userdata( $course_user_id );

					$subject = __( 'Course cancellation on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) );

					$to = $blog_title.' <'.$email_cancel_address.'>';
					$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$blog_title.',</p><p style="margin: 0 0 16px;">'.$user_info->first_name.' '.$user_info->last_name.' '.__( 'cancelled the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p>';
					$headers = array( 'Cc: '.cbs_get_email_recipient( $trainer_info ), 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
				}
			}

		}
	}

	// Nothing was deleted, e.g. a request with an invented booking ID or for the booking of another customer: no mails to the customer and the waiting list
	if ( !$deleted )
		wp_die();

	// Email for course reversion: Send an email to the customer if an admin reverses or cancels a course
	if ( $email_deleting && get_current_user_id() != $user_id && in_array( reset( $current_user->roles ), $roles ) && get_userdata( $user_id ) ) {
		$user_info = get_userdata( $user_id );

		$subject = __( 'Course cancellation on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) );

		$to = cbs_get_email_recipient( $user_info );
		$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$user_info->first_name.' '.$user_info->last_name.',</p><p style="margin: 0 0 16px;">'.__( 'Your booked course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).' '.__( 'has been cancelled', 'course-booking-system' ).'.</p><p style="margin: 0 0 16px;">'.__( 'Please book another course through your account:', 'course-booking-system' ).' <a class="link" href="'.$account_url.'" style="font-weight: normal; text-decoration: underline; color: '.$woocommerce_email_base_color.';">'.$account_url.'</a></p><p style="margin: 0 0 16px;">'.__( 'Your team from', 'course-booking-system' ).' '.$blog_title.'</p>';
		$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

		wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
	}

	// Email waitlist
	$attendance = !empty( cbs_get_attendance( $course_id, gmdate( 'Y-m-d', strtotime( $date ) ) ) ) ? cbs_get_attendance( $course_id, gmdate( 'Y-m-d', strtotime( $date ) ) ) : $attendance;
	$attendance_count = cbs_get_attendance_abo( $course_id, gmdate( 'Y-m-d', strtotime( $date ) ) ) + cbs_get_attendance_booking( $course_id, gmdate( 'Y-m-d', strtotime( $date ) ) );
	if ( current_time( 'timestamp' ) < strtotime( $date.' '.$start ) && $attendance > $attendance_count ) : // Send email only if free availability
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$waitlists = $wpdb->get_results( $wpdb->prepare( "SELECT waitlist_id, user_id FROM {$wpdb->prefix}cbs_waitlists WHERE course_id = %d AND date = %s", array( $course_id, $date ) ) );
		foreach ( $waitlists as $waitlist ) {
			// Entries of deleted users are skipped, they can be removed in the course view
			$user_info = get_userdata( $waitlist->user_id );
			if ( !$user_info )
				continue;

			$subject = get_option( 'course_booking_system_email_waitlist_subject' );
			$content = get_option( 'course_booking_system_email_waitlist_content' );

			$booked = FALSE;
			if ( $waitlist_auto_booking && ( strtotime( $date.' '.$start ) - $deleting_in_advance * HOUR_IN_SECONDS ) ) {
				$content = __( 'The course was automatically booked for you. You can see the booked course in your account:', 'course-booking-system' );

				$booked = cbs_action_booking( $waitlist->user_id );
				if ( !$booked )
					continue;
			}

			$to = cbs_get_email_recipient( $user_info );
			$subject = $subject.' '.date_i18n( $date_format, strtotime( $date ) );
			$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$user_info->display_name.',</p><p style="margin: 0 0 16px;">'.__( 'We are happy to inform you that a place has become available in the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.$content.' <a class="link" href="'.$account_url.'" style="font-weight: normal; text-decoration: underline; color: '.$woocommerce_email_base_color.';">'.$account_url.'</a></p><p style="margin: 0 0 16px;">'.__( 'We look forward to you.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'Your team from', 'course-booking-system' ).' '.$blog_title.'</p>';
			$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

			if ( $email_waitlist && !empty( $email_waitlist_address ) )
				$headers[] = 'Bcc: '.$email_waitlist_address;

			wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );

			$phone = get_user_meta( $waitlist->user_id, 'billing_phone', true );
			$notifications = maybe_unserialize( get_user_meta( $waitlist->user_id, 'notifications', true ) );
			if ( $sms && $sms_waitlist && !empty( $phone ) && ( empty( $notifications ) || in_array( 'sms', $notifications ) ) )
				wp_mail( 'email2sms@smspoint.de', $sms_token, 'from='.$sms_sender_name.'|to='.cbs_format_phone_to_sms( $phone ).'|message='.cbs_format_email_body_to_sms( $body ) );

			if ( $booked ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->delete(
					$wpdb->prefix.'cbs_waitlists',
					array( 'waitlist_id' => $waitlist->waitlist_id, 'course_id' => $course_id, 'date' => $date, 'user_id' => $waitlist->user_id ),
					array( '%d', '%d', '%s', '%d' )
				);

				break;
			}
		}
	endif;

	wp_die();
}
add_action( 'wp_ajax_cbs_action_booking_delete', 'cbs_action_booking_delete' );

function cbs_action_abo_delete() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$course_id = isset( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
	$date      = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$user_id   = isset( $_REQUEST['user_id'] ) ? intval( $_REQUEST['user_id'] ) : 0;

	if ( empty( $course_id ) || empty( $date ) || empty( $user_id ) || !is_user_logged_in() || !current_user_can( 'read' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// Goodwill credits the card even after the cancellation deadline, so only course managers may use it
	$goodwill = !empty( $_REQUEST['goodwill'] ) && in_array( reset( $current_user->roles ), $roles );

	$courses = cbs_get_courses( array(
		'id' => $course_id
	) );

	// A request can carry any course and date, so the date must really belong to a subscription of this user. Otherwise every call would credit a card.
	if ( empty( $courses ) || !cbs_is_abo_date( $user_id, reset( $courses ), $date ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	foreach ( $courses as $course ) :
		$course_post_title = $course->post_title;
		$day = $course->day;
		$start = $course->start;
		$end = $course->end;

		$attendance  = get_post_meta( $course->post_id, 'attendance', true );
		$free        = get_post_meta( $course->post_id, 'free', true );
		$price_level = get_post_meta( $course->post_id, 'price_level', true );
	endforeach;

	$date_format = get_option( 'date_format' );

	$blog_title  = get_bloginfo( 'name' );
	$admin_email = get_option( 'admin_email' );
	$account_url = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );

	$woocommerce_email_base_color = get_option( 'woocommerce_email_base_color' );

	$email_deleting = get_option( 'course_booking_system_email_deleting' );
	$email_cancel = get_option( 'course_booking_system_email_cancel' );
	$email_cancel_address = get_option( 'course_booking_system_email_cancel_address' );
	$email_waitlist = get_option( 'course_booking_system_email_waitlist' );
	$email_waitlist_address = get_option( 'course_booking_system_email_waitlist_address' );

	$cancelled = false;
	if ( is_user_logged_in() && !empty( $user_id ) && ( get_current_user_id() == $user_id || in_array( reset( $current_user->roles ), $roles ) ) ) {
		if ( $price_level == 5 ) {
			$card_name = 'card_5';
			$expire_name = 'expire_5';
		} else if ( $price_level == 4 ) {
			$card_name = 'card_4';
			$expire_name = 'expire_4';
		} else if ( $price_level == 3 ) {
			$card_name = 'card_3';
			$expire_name = 'expire_3';
		} else if ( $price_level == 2 ) {
			$card_name = 'card_2';
			$expire_name = 'expire_2';
		} else {
			$card_name = 'card';
			$expire_name = 'expire';
		}

		$abo_expire = get_the_author_meta( 'abo_expire', $user_id );
		$abo_alternate = get_the_author_meta( 'abo_alternate', $user_id );
		$card = get_the_author_meta( $card_name, $user_id );
		$expire = get_the_author_meta( $expire_name, $user_id );

		// Act only if this date has not been cancelled for the subscription yet, so a double request cannot credit a card twice
		if ( ! in_array( $date, array_filter( explode( ',', $abo_alternate ) ), true ) ) {
			if ( empty( $abo_alternate ) )
				$abo_alternate = $date;
			else
				$abo_alternate .= ','.$date;

			update_user_meta( $user_id, 'abo_alternate', $abo_alternate );
			$abo_alternate = explode( ',', $abo_alternate );
			$cancelled = true;

			$deleting_in_advance  = get_option( 'course_booking_system_deleting_in_advance' );
			$abo_alternate_option = get_option( 'course_booking_system_abo_alternate' );
			if ( $goodwill || ( !$free && ( strtotime( $date.' '.$start ) - $deleting_in_advance * HOUR_IN_SECONDS ) > current_time( 'timestamp' ) && ( empty( $abo_alternate_option ) || count( $abo_alternate ) <= $abo_alternate_option ) ) ) {
				wc_print_notice( esc_html__( 'The booking was reversed successfully. A credit has been added to the card.', 'course-booking-system' ), 'notice' );

				// Whether reversing a booking credits a card back. Disable per site, e.g. add_filter( 'cbs_card_credit_on_reversal', '__return_false' );
				if ( apply_filters( 'cbs_card_credit_on_reversal', true, $user_id, $course_id ) ) {
					$card = intval( $card ) + 1;
					update_user_meta( $user_id, $card_name, $card );
					cbs_log( $user_id, $card_name, $card, $course_id, __FUNCTION__ );

					if ( empty( $expire ) || $expire < gmdate( 'Y-m-d' ) || $expire < $abo_expire )
						update_user_meta( $user_id, $expire_name, $abo_expire );
				}
			} else {
				wc_print_notice( esc_html__( 'Thank you for canceling the course.', 'course-booking-system' ), 'error' );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert(
					$wpdb->prefix.'cbs_cancellations',
					array( 'course_id' => $course_id, 'date' => $date, 'user_id' => $user_id ),
					array( '%d', '%s', '%d' )
				);

				// Email in case of course cancellation: Send an email if a customer cancels a course
				if ( $email_cancel ) {
					$user_info = get_userdata( $user_id );

					$subject = __( 'Course cancellation on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) );

					$to = $blog_title.' <'.$email_cancel_address.'>';
					$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$blog_title.',</p><p style="margin: 0 0 16px;">'.$user_info->first_name.' '.$user_info->last_name.' '.__( 'cancelled the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.__( 'This is an automatically generated email from the website.', 'course-booking-system' ).'</p>';
					$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

					wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
				}
			}
		}
	}

	// Nothing was cancelled, e.g. a request for the subscription of another customer or a date cancelled before: no mails to the customer and the waiting list
	if ( !$cancelled )
		wp_die();

	// Email for course reversion: Send an email to the customer if an admin reverses or cancels a course
	if ( $email_deleting && get_current_user_id() != $user_id && in_array( reset( $current_user->roles ), $roles ) ) {
		$user_info = get_userdata( $user_id );

		$subject = __( 'Course cancellation on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) );

		$to = cbs_get_email_recipient( $user_info );
		$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$user_info->first_name.' '.$user_info->last_name.',</p><p style="margin: 0 0 16px;">'.__( 'Your booked course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).' '.__( 'has been cancelled', 'course-booking-system' ).'.</p><p style="margin: 0 0 16px;">'.__( 'Please book another course through your account:', 'course-booking-system' ).' <a class="link" href="'.$account_url.'" style="font-weight: normal; text-decoration: underline; color: '.$woocommerce_email_base_color.';">'.$account_url.'</a></p><p style="margin: 0 0 16px;">'.__( 'Your team from', 'course-booking-system' ).' '.$blog_title.'</p>';
		$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

		wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
	}

	// Email waitlist
	$attendance = !empty( cbs_get_attendance( $course_id, gmdate( 'Y-m-d', strtotime( $date ) ) ) ) ? cbs_get_attendance( $course_id, gmdate( 'Y-m-d', strtotime( $date ) ) ) : $attendance;
	$attendance_count = cbs_get_attendance_abo( $course_id, gmdate( 'Y-m-d', strtotime( $date ) ) ) + cbs_get_attendance_booking( $course_id, gmdate( 'Y-m-d', strtotime( $date ) ) );
	if ( current_time( 'timestamp' ) < strtotime( $date.' '.$start ) && $attendance > $attendance_count ) : // Send email only if free availability
		$subject = get_option( 'course_booking_system_email_waitlist_subject' ).' '.date_i18n( $date_format, strtotime( $date ) );
		$content = get_option( 'course_booking_system_email_waitlist_content' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$waitlists = $wpdb->get_results( $wpdb->prepare( "SELECT user_id FROM {$wpdb->prefix}cbs_waitlists WHERE course_id = %d AND date = %s", array( $course_id, $date ) ) );
		foreach ( $waitlists as $waitlist ) {
			// Entries of deleted users are skipped, they can be removed in the course view
			$user_info = get_userdata( $waitlist->user_id );
			if ( !$user_info )
				continue;

			$to = cbs_get_email_recipient( $user_info );
			$body = '<p style="margin: 0 0 16px;">'.__( 'Dear', 'course-booking-system' ).' '.$user_info->display_name.',</p><p style="margin: 0 0 16px;">'.__( 'We are happy to inform you that a place has become available in the course', 'course-booking-system' ).' "'.$course_post_title.'" '.__( 'from', 'course-booking-system' ).' '.cbs_get_time_formatted( $start, $end ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $date ) ).'.</p><p style="margin: 0 0 16px;">'.$content.' <a class="link" href="'.$account_url.'" style="font-weight: normal; text-decoration: underline; color: '.$woocommerce_email_base_color.';">'.$account_url.'</a></p><p style="margin: 0 0 16px;">'.__( 'We look forward to you.', 'course-booking-system' ).'</p><p style="margin: 0 0 16px;">'.__( 'Your team from', 'course-booking-system' ).' '.$blog_title.'</p>';
			$headers = array( 'From: '.$blog_title.' <'.$admin_email.'>', 'Content-Type: text/html; charset=UTF-8' );

			if ( $email_waitlist && !empty( $email_waitlist_address ) )
				$headers[] = 'Bcc: '.$email_waitlist_address;

			wp_mail( $to, esc_html( $subject ), cbs_email_template( $subject, $body ), $headers );
		}
	endif;

	wp_die();
}
add_action( 'wp_ajax_cbs_action_abo_delete', 'cbs_action_abo_delete' );

function cbs_action_waitlist() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$course_id = isset( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
	$date      = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$user_id   = isset( $_REQUEST['user_id'] ) ? intval( $_REQUEST['user_id'] ) : 0;

	if ( empty( $course_id ) || empty( $date ) || empty( $user_id ) || !is_user_logged_in() || !current_user_can( 'read' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// Course managers may put customers on the list for any date. Everybody else gets the rules of the single course view, because a request can carry any course and date.
	if ( !in_array( reset( $current_user->roles ), $roles ) ) {
		$courses = cbs_get_courses( array(
			'id' => $course_id
		) );
		if ( empty( $courses ) || !empty( cbs_get_booking_error( reset( $courses ), $date, false ) ) )
			wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );
	}

	if ( is_user_logged_in() && !empty( $user_id ) && ( get_current_user_id() == $user_id || in_array( reset( $current_user->roles ), $roles ) ) ) {
		// Once per course date: the course view hides the button for customers on the list, but a request can be sent without it
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cbs_waitlists WHERE course_id = %d AND date = %s AND user_id = %d", array( $course_id, $date, $user_id ) ) ) ) {
			wc_print_notice( esc_html__( 'You are entered in the waiting list for this course.', 'course-booking-system' ), 'notice' );
			wp_die();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix.'cbs_waitlists',
			array( 'course_id' => $course_id, 'date' => $date, 'user_id' => $user_id ),
			array( '%d', '%s', '%d' )
		);

		$woocommerce_myaccount_page_id = get_option( 'woocommerce_myaccount_page_id' );
		wc_print_notice( esc_html__( 'Thank you for your interest in this course. You have successfully registered on the waiting list. As soon as a place is available you will be notified by email.', 'course-booking-system' ).' <a href="'.esc_url( get_permalink( $woocommerce_myaccount_page_id ) ).'" tabindex="1" class="button wc-forward"><span class="forward-icon">»</span> '.esc_html( get_the_title( $woocommerce_myaccount_page_id ) ).'</a>', 'notice' );
	}

	wp_die();
}
add_action( 'wp_ajax_cbs_action_waitlist', 'cbs_action_waitlist' );

function cbs_action_waitlist_delete() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$course_id = isset( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
	$date      = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$user_id   = isset( $_REQUEST['user_id'] ) ? intval( $_REQUEST['user_id'] ) : 0;

	if ( empty( $course_id ) || empty( $date ) || empty( $user_id ) || !is_user_logged_in() || !current_user_can( 'read' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	if ( is_user_logged_in() && !empty( $user_id ) && ( get_current_user_id() == $user_id || in_array( reset( $current_user->roles ), $roles ) ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$waitlists = $wpdb->delete(
			$wpdb->prefix.'cbs_waitlists',
			array( 'course_id' => $course_id, 'date' => $date, 'user_id' => $user_id ),
			array( '%d', '%s', '%d' )
		);

		if ( $waitlists > 0 ) {
			wc_print_notice( esc_html__( 'Thank you for unsubscribing from the waiting list.', 'course-booking-system' ), 'error' );
		}
	}

	wp_die();
}
add_action( 'wp_ajax_cbs_action_waitlist_delete', 'cbs_action_waitlist_delete' );

function cbs_action_course() {
	require plugin_dir_path( __FILE__ ) . 'ajax/single-course.php';

	wp_die();
}
add_action( 'wp_ajax_cbs_action_course', 'cbs_action_course' );
add_action( 'wp_ajax_nopriv_cbs_action_course', 'cbs_action_course' );

function cbs_action_course_archive() {
	require plugin_dir_path( __FILE__ ) . 'ajax/archive-course.php';

	wp_die();
}
add_action( 'wp_ajax_cbs_action_course_archive', 'cbs_action_course_archive' );
add_action( 'wp_ajax_nopriv_cbs_action_course_archive', 'cbs_action_course_archive' );

function cbs_action_account() {
	include plugin_dir_path( __FILE__ ) . 'woocommerce/myaccount/dashboard-status.php';

	wp_die();
}
add_action( 'wp_ajax_cbs_action_account', 'cbs_action_account' );

function cbs_action_substitute() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$course_id = isset( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
	$date      = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$user_id   = isset( $_REQUEST['user_id'] ) ? intval( $_REQUEST['user_id'] ) : 0;

	if ( empty( $course_id ) || empty( $date ) || empty( $user_id ) || !is_user_logged_in() || !in_array( reset( $current_user->roles ), $roles ) || !current_user_can( 'edit_courses' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->delete(
		$wpdb->prefix.'cbs_substitutes',
		array( 'course_id' => $course_id, 'date' => $date ),
		array( '%d', '%s')
	);

	// Check if substitute is not actual user of course
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$courses = $wpdb->get_results( $wpdb->prepare( "SELECT user_id FROM {$wpdb->prefix}cbs_data WHERE id = %d LIMIT 1", array( $course_id ) ) );
	foreach ( $courses as $course ) {
		if ( $course->user_id != $user_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$wpdb->prefix.'cbs_substitutes',
				array( 'course_id' => $course_id, 'date' => $date, 'user_id' => $user_id ),
				array( '%d', '%s', '%d' )
			);
		}
	}

	wc_print_notice( esc_html__( 'Substitute saved successfully. Existing bookings remain unchanged. Participants will not be notified automatically.', 'course-booking-system' ), 'success' );

	wp_die();
}
add_action( 'wp_ajax_cbs_action_substitute', 'cbs_action_substitute' );

function cbs_action_attendance() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$course_id  = isset( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
	$date       = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$attendance = isset( $_REQUEST['attendance'] ) ? intval( $_REQUEST['attendance'] ) : 0;

	if ( empty( $course_id ) || empty( $date ) || !is_user_logged_in() || !current_user_can( 'edit_courses' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	if ( $attendance == 0 )
		$attendance = -1;

	if ( is_user_logged_in() && in_array( reset( $current_user->roles ), $roles ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete(
			$wpdb->prefix.'cbs_attendances',
			array( 'course_id' => $course_id, 'date' => $date ),
			array( '%d', '%s')
		);

		// Check if attendance is not actual attendance of course
		$courses = cbs_get_courses( array(
			'id' => $course_id
		) );

		foreach ( $courses as $course )
			$custom_attendance = get_post_meta( $course->post_id, 'attendance', true );

		if ( $custom_attendance != $attendance ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$wpdb->prefix.'cbs_attendances',
				array( 'course_id' => $course_id, 'date' => $date, 'attendance' => $attendance ),
				array( '%d', '%s', '%d' )
			);
		}

		wc_print_notice( esc_html__( 'The attendance was updated successfully.', 'course-booking-system' ), 'success' );
	}

	wp_die();
}
add_action( 'wp_ajax_cbs_action_attendance', 'cbs_action_attendance' );

function cbs_note() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$course_id = isset( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
	$date      = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$note      = isset( $_REQUEST['note'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['note'] ) ) : '';

	if ( empty( $course_id ) || empty( $date ) || !is_user_logged_in() || !in_array( reset( $current_user->roles ), $roles ) || !current_user_can( 'edit_courses' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->delete(
		$wpdb->prefix.'cbs_notes',
		array( 'course_id' => $course_id, 'date' => $date ),
		array( '%d', '%s')
	);

	if ( !empty( $note ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix.'cbs_notes',
			array( 'course_id' => $course_id, 'date' => $date, 'note' => $note ),
			array( '%d', '%s', '%s' )
		);
	}

	wc_print_notice( esc_html__( 'Note saved successfully.', 'course-booking-system' ), 'success' );

	wp_die();
}
add_action( 'wp_ajax_cbs_note', 'cbs_note' );

function cbs_action_week() {
	global $wpdb;
	$category  = isset( $_REQUEST['category'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['category'] ) ) : '';
	$date      = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
	$direction = isset( $_REQUEST['direction'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['direction'] ) ) : 'next';

	if ( empty( $direction ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	$atts = array();
	if ( !empty( $category ) )
		$atts['category'] = $category;

	$date = $direction == 'prev' ? gmdate( 'Y-m-d', strtotime( $date.' -1 week' ) ) : gmdate( 'Y-m-d', strtotime( $date.' +1 week' ) );

	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Return value is already escaped from function
	echo cbs_shortcode_timetable( $atts, $date );

	wp_die();
}
add_action( 'wp_ajax_cbs_action_week', 'cbs_action_week' );
add_action( 'wp_ajax_nopriv_cbs_action_week', 'cbs_action_week' );

function cbs_action_subscription() {
	global $wpdb;

	$abo_course = isset( $_REQUEST['abo_course'] ) ? intval( $_REQUEST['abo_course'] ) : 0;

	if ( empty( $abo_course ) || !is_user_logged_in() || !current_user_can( 'read' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	$user_id = get_current_user_id();

	// The customer chooses the course once per subscription like the account offers it, changes are made by the staff in the backend
	if ( !empty( get_user_meta( $user_id, 'abo_course', true ) ) || get_user_meta( $user_id, 'abo_expire', true ) <= gmdate( 'Y-m-d' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// The account offers weekly courses of the price level of the subscription only, but a request can carry any course
	$courses = cbs_get_courses( array( 'id' => $abo_course ) );
	$course = reset( $courses );
	$subscription_price_level = cbs_get_subscription_price_level( $user_id );
	if ( empty( $course ) || $course->day == 99 || ( !empty( $subscription_price_level ) && get_post_meta( $course->post_id, 'price_level', true ) != $subscription_price_level ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	update_user_meta( $user_id, 'abo_course', $abo_course );

	wc_print_notice( esc_html__( 'Subscription course saved successfully.', 'course-booking-system' ), 'success' );

	wp_die();
}
add_action( 'wp_ajax_cbs_action_subscription', 'cbs_action_subscription' );

function cbs_sms() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$sms             = get_option( 'course_booking_system_sms' );
	$sms_sender_name = get_option( 'course_booking_system_sms_sender_name' );
	$sms_token       = get_option( 'course_booking_system_sms_token' );

	$to = isset( $_REQUEST['to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['to'] ) ) : '';
	$message = isset( $_REQUEST['message'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['message'] ) ) : '';

	// Sending costs money and uses the sender name of the site, so only course managers may do it
	if ( !$sms || empty( $to ) || empty( $message ) || !is_user_logged_in() || !in_array( reset( $current_user->roles ), $roles ) || !current_user_can( 'edit_courses' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	wp_mail( 'email2sms@smspoint.de', $sms_token, 'from='.$sms_sender_name.'|to='.cbs_format_phone_to_sms( $to ).'|message='.cbs_format_email_body_to_sms( $message ) );

	wc_print_notice( esc_html__( 'The SMS was sent successfully.', 'course-booking-system' ), 'success' );

	wp_die();
}
add_action( 'wp_ajax_cbs_sms', 'cbs_sms' );

function cbs_notifications() {
	global $wpdb;

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$user_id = isset( $_REQUEST['user_id'] ) ? intval( $_REQUEST['user_id'] ) : 0;
	$notifications = isset( $_REQUEST['notifications'] ) && is_array( $_REQUEST['notifications'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['notifications'] ) ) : array();

	if ( !is_user_logged_in() || !current_user_can( 'read' ) || empty( $_REQUEST['nonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// Only the own settings, unless the user manages courses
	if ( $user_id != get_current_user_id() && !in_array( reset( $current_user->roles ), $roles ) )
		wp_die( esc_html__( 'Not allowed to access to this ressource.', 'course-booking-system' ) );

	if ( empty( $user_id ) || empty( $notifications ) ) :
		wc_print_notice( esc_html__( 'Select at least one option.', 'course-booking-system' ), 'error' );
	else :
		update_user_meta( $user_id, 'notifications', maybe_serialize( $notifications ) );
		wc_print_notice( esc_html__( 'The notification settings were saved successfully.', 'course-booking-system' ), 'success' );
	endif;

	wp_die();
}
add_action( 'wp_ajax_cbs_notifications', 'cbs_notifications' );