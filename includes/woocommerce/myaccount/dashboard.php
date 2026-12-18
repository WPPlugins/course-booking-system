<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function cbs_woocommerce_account_dashboard() {
	$blog_title = get_bloginfo( 'name' );

	global $wpdb;
	$user_id = get_current_user_id();
	$user = get_userdata( $user_id );
	$current_time = current_time( 'timestamp' );
	$date_format = get_option( 'date_format' );
	$date_format_short = get_option( 'course_booking_system_date_format_short' );
	$timezone = get_option( 'timezone_string' );

	$blog_title     = get_bloginfo( 'name' );
	$store_address  = get_option( 'woocommerce_store_address' );
	$store_postcode = get_option( 'woocommerce_store_postcode' );
	$store_city     = get_option( 'woocommerce_store_city' );
	$account_url    = get_permalink( get_option( 'woocommerce_myaccount_page_id' ) );

	$booking_in_advance   = get_option( 'course_booking_system_booking_in_advance' );
	$deleting_in_advance  = get_option( 'course_booking_system_deleting_in_advance' );
	$abo_alternate_option = get_option( 'course_booking_system_abo_alternate' );

	$holiday_start       = get_option( 'course_booking_system_holiday_start' );
	$holiday_end         = get_option( 'course_booking_system_holiday_end' );
	$holiday_start_2     = get_option( 'course_booking_system_holiday_start_2' );
	$holiday_end_2       = get_option( 'course_booking_system_holiday_end_2' );
	$holiday_description = get_option( 'course_booking_system_holiday_description' );

	$abo_start     = get_the_author_meta( 'abo_start', $user_id );
	$abo_expire    = get_the_author_meta( 'abo_expire', $user_id );
	$abo_course    = get_the_author_meta( 'abo_course', $user_id );
	$abo_course_2  = get_the_author_meta( 'abo_course_2', $user_id );
	$abo_course_3  = get_the_author_meta( 'abo_course_3', $user_id );
	$abo_course_4  = get_the_author_meta( 'abo_course_4', $user_id );
	$abo_course_5  = get_the_author_meta( 'abo_course_5', $user_id );
	$abo_course_6  = get_the_author_meta( 'abo_course_6', $user_id );
	$abo_course_7  = get_the_author_meta( 'abo_course_7', $user_id );
	$abo_course_8  = get_the_author_meta( 'abo_course_8', $user_id );
	$abo_course_9  = get_the_author_meta( 'abo_course_9', $user_id );
	$abo_course_10 = get_the_author_meta( 'abo_course_10', $user_id );
	$abo_alternate = get_the_author_meta( 'abo_alternate', $user_id );
	$abo_alternate = explode( ',', $abo_alternate );

	$card     = get_the_author_meta( 'card', $user_id );
	$expire   = get_the_author_meta( 'expire', $user_id );
	$card_2   = get_the_author_meta( 'card_2', $user_id );
	$expire_2 = get_the_author_meta( 'expire_2', $user_id );
	$card_3   = get_the_author_meta( 'card_3', $user_id );
	$expire_3 = get_the_author_meta( 'expire_3', $user_id );
	$card_4   = get_the_author_meta( 'card_4', $user_id );
	$expire_4 = get_the_author_meta( 'expire_5', $user_id );
	$card_5   = get_the_author_meta( 'card_4', $user_id );
	$expire_5 = get_the_author_meta( 'expire_5', $user_id );

	// if ( isset( $_GET['message'] ) && $_GET['message'] == 'purchase' ) :
	if ( get_query_var( 'message' ) == 'purchase' ) :
		if ( isset( $_COOKIE['last-course-visited'] ) && filter_var( wp_unslash( $_COOKIE['last-course-visited'] ), FILTER_VALIDATE_URL ) && wp_validate_redirect( sanitize_url( wp_unslash( $_COOKIE['last-course-visited'] ) ), false ) ) :
			wc_print_notice( esc_html__( 'Thank you for your purchase. Your card was successfully redeemed. You can now book appointments.', 'course-booking-system' ).' '.esc_html__( 'Go now to your last visited course and continue booking.', 'course-booking-system' ).' <a href="'.esc_url( sanitize_url( wp_unslash( $_COOKIE['last-course-visited'] ) ) ).'" tabindex="1" class="button wc-forward"><span class="forward-icon">»</span> '.esc_html__( 'Go to course', 'course-booking-system' ).'</a>', 'success' );
		else :
			wc_print_notice( esc_html__( 'Thank you for your purchase. Your card was successfully redeemed. You can now book appointments.', 'course-booking-system' ), 'success' );
		endif;
	elseif ( get_query_var( 'message' ) == 'subscription' || ( $abo_expire > gmdate( 'Y-m-d' ) && empty( $abo_course ) ) ) : ?>
		<div class="woocommerce-message subscription">
			<?php
			if ( $abo_expire > gmdate( 'Y-m-d' ) && empty( $abo_course ) ) {
				?>

				<p><?php esc_html_e( 'Thank you. You have a valid subscription. Please select the course of your choice so that this place is reserved for you.', 'course-booking-system' ); ?></p>

				<?php
				$options = array();
				$price_levels = array();
				$courses = cbs_get_courses();
				foreach ( $courses as $course ) {
					if ( $course->day == 99 )
						continue;

					$options[$course->id] = $course->post_title.', '.cbs_get_weekday( $course->day ).', '.wp_strip_all_tags( cbs_get_time_formatted( $course->start, $course->end ) );

					$price_levels[$course->id] = get_post_meta( $course->post_id, 'price_level', true );
				}

				$subscription_price_level = cbs_get_subscription_price_level( $user_id );
				?>

				<form>
					<p class="form-field _subscription_course_field">
						<label for="_subscription_course"><?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label>
						<select id="_subscription_course" name="_subscription_course" class="select short">
							<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
							<?php
							foreach ( $options AS $key => $value ) {
								if ( $subscription_price_level == $price_levels[$key] || empty( $subscription_price_level ) ) {
									?>
									<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $value ); ?></option>
									<?php
								}
							}
							?>
						</select>
					</p>
				</form>
			<?php } else {
				esc_html_e( 'Thank you. You already have a valid subscription that has just been extended.', 'course-booking-system' );
			}
			?>
		</div>
	<?php
	elseif ( get_query_var( 'message' ) == 'limit' ) :
		wc_print_notice( esc_html__( 'Sorry, you have reached your download limit for this file', 'course-booking-system' ), 'notice' );
	endif;
	?>

	<?php // translators: %s is the value of hours in advance until the course can be cancelled ?>
	<p class="woocommerce-MyAccount-content-cbs-description"><?php echo sprintf( esc_html__( 'You can also view your bookings and cancel bookings in your account. If you cancel your course at least %s hours before the course starts, you will receive a credit.', 'course-booking-system' ), esc_html( $deleting_in_advance ) ); ?></p>

	<div id="ajax"></div>
	<div id="ajax-loader" class="loader"><div></div><div></div><div></div></div>

	<div id="account" class="course"><?php include 'dashboard-status.php'; ?></div>
	<div id="account-loader" class="loader"><div></div><div></div><div></div></div>

	<?php
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT booking_id, course_id, {$wpdb->prefix}cbs_bookings.date FROM {$wpdb->prefix}cbs_bookings JOIN {$wpdb->prefix}cbs_data ON({$wpdb->prefix}cbs_bookings.course_id = {$wpdb->prefix}cbs_data.id) WHERE {$wpdb->prefix}cbs_bookings.user_id = %d AND {$wpdb->prefix}cbs_bookings.date >= CURDATE() ORDER BY {$wpdb->prefix}cbs_bookings.date, start", array( $user_id ) ) );
	if ( count( $bookings ) > 0 ) {
		?>
		<h2 id="bookings" class="bookings-headline"><?php esc_html_e( 'Your course bookings', 'course-booking-system' ); ?></h2>
		<table class="bookings-table">
			<tbody>
				<tr>
					<th><?php esc_html_e( 'Course', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
					<th></th>
				</tr>
				<?php
				foreach ( $bookings as $booking ) {
					$booking_id = $booking->booking_id;
					$course_id  = $booking->course_id;
					$date       = $booking->date;

					$courses = cbs_get_courses( array(
						'id' => $course_id
					) );
					foreach ( $courses as $course ) {
						$location_description = get_post_meta( $course->post_id, 'location', true );
						$location_address = get_post_meta( $course->post_id, 'location_address', true );
						$location_postcode = get_post_meta( $course->post_id, 'location_postcode', true );
						$location_city = get_post_meta( $course->post_id, 'location_city', true );
						$location = !empty( $location_description ) ? $location_description.', '.$location_address.', '.$location_postcode.' '.$location_city : $blog_title.', '.$store_address.', '.$store_postcode.' '.$store_city;

						$invitation_link = get_post_meta( $course->post_id, 'invitation_link', true );
						$invitation_link_password = get_post_meta( $course->post_id, 'invitation_link_password', true );
						if ( !empty( $invitation_link ) )
							$location = $account_url;

						$actions = '';
						$ical = '<br><a href="'.esc_url( cbs_get_ics_download_url( $location, $course->post_title, $date, $course->start, $course->end, $account_url ) ).'">+ iCal</a>';
						if ( !empty( $invitation_link ) && ( $current_time + 25 * MINUTE_IN_SECONDS ) >= strtotime( $date.' '.$course->start ) && $current_time < strtotime( $date.' '.$course->end ) ) {
							$actions = '<a href="'.$invitation_link.'">'.__( 'Take part now', 'course-booking-system' ).'</a>';
							$actions .= !empty( $invitation_link_password ) ? '<br>'.__( 'Password:', 'course-booking-system' ).' '.esc_html( $invitation_link_password ) : '';

							$password = !empty( $invitation_link_password ) ? ' ('.__( 'Password:', 'course-booking-system' ).' '.$invitation_link_password.')' : '';
							wc_print_notice( __( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ).' <a href="'.esc_url( $invitation_link ).'" tabindex="1" class="button wc-forward" target="_blank">'.__( 'Take part now', 'course-booking-system' ).'</a>'.esc_html( $password ), 'notice' );

							wc_print_notice( __( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ).' <a href="'.esc_url( $invitation_link ).'" tabindex="1" class="button wc-forward" target="_blank">'.__( 'Take part now', 'course-booking-system' ).'</a>'.esc_html( $password ), 'notice', array( 'fixed' => 'true' ) );
						} else if ( ( strtotime( $date.' '.$course->start ) - $deleting_in_advance * HOUR_IN_SECONDS ) > $current_time ) {
							$actions = '<a href="#" class="action-booking-delete" data-id="'.$course_id.'" data-date="'.$date.'" data-user="'.$user_id.'" data-booking="'.$booking_id.'"><span class="action-icon">×</span> '.__( 'Reverse', 'course-booking-system' ).'</a>'.$ical;
						} else {
							$actions = '<a href="#" class="action-booking-delete decline" data-id="'.$course_id.'" data-date="'.$date.'" data-user="'.$user_id.'" data-booking="'.$booking_id.'" data-confirm="'.__( 'Do you really want to cancel your booked course? No credit will be given.', 'course-booking-system' ).'"><span class="action-icon">×</span> '.__( 'Cancel', 'course-booking-system' ).'</a>';

							// Lets sites add actions to a late cancellation, e.g. a cancellation with credit
							$actions = apply_filters( 'cbs_late_cancellation_actions', $actions, $user_id, $course_id, $date, $booking_id ).$ical;
						}

						$day = $course->day;
						if ( $day == 99 )
							$day = gmdate( 'N', strtotime( $date ) );

						echo '<tr id="booking-id-'.esc_attr( $booking_id ).'"><td><a href="'.esc_url( add_query_arg( 'course_id', $course_id, get_permalink( $course->post_id ) ) ).'">'.esc_html( $course->post_title ).'</a></td><td><a href="'.esc_url( cbs_get_weekday_permalink( $course->day, $date ) ).'"><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d">'.esc_html( cbs_get_weekday( $course->day, $date ).', '.date_i18n( $date_format, strtotime( $date ) ) ).'</time><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d date-format-short">'.wp_kses_post( date_i18n( $date_format_short, strtotime( $date ) ) ).'</time></a></td><td>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</td><td>'.wp_kses_post( $actions ).'</td></tr>';
					}
				}
				?>
			</tbody>
		</table>
	<?php } else if ( empty( $abo ) && $abo_expire < gmdate( 'Y-m-d' ) ) {
		wc_print_notice( esc_html__( 'You haven\'t booked any upcoming courses.', 'course-booking-system' ), 'error' );
	}

	$rows = array();
	if ( !empty( $abo ) || $abo_expire > gmdate( 'Y-m-d' ) ) :
		$difference_weeks = floor( ( strtotime( $abo_expire ) - strtotime( $abo_start ) ) / 604800 ) + 1;

		if ( !empty( $abo_course ) ) :
			$courses = cbs_get_courses( array(
				'id' => $abo_course
			) );
			foreach ( $courses as $course ) {
				$post_id = $course->post_id;
				$post_title = $course->post_title;
				$day = $course->day;
				$weekday = gmdate( 'l', strtotime( 'Sunday +'.$course->day.' days' ) );

				$location_description = get_post_meta( $course->post_id, 'location', true );
				$location_address = get_post_meta( $course->post_id, 'location_address', true );
				$location_postcode = get_post_meta( $course->post_id, 'location_postcode', true );
				$location_city = get_post_meta( $course->post_id, 'location_city', true );
			}

			for ( $i = 1; $i <= $difference_weeks; $i++ ) {
				$date = gmdate( 'Y-m-d', strtotime( 'last '.$weekday, strtotime( $abo_start.' +'.$i.' weeks' ) ) );

				if ( $date > $abo_expire || $date > gmdate( 'Y-m-d', strtotime( '+'.$booking_in_advance.' weeks' ) ) )
					break;

				$location = !empty( $location_description ) ? $location_description.', '.$location_address.', '.$location_postcode.' '.$location_city : $blog_title.', '.$store_address.', '.$store_postcode.' '.$store_city;

				$invitation_link = get_post_meta( $course->post_id, 'invitation_link', true );
				$invitation_link_password = get_post_meta( $course->post_id, 'invitation_link_password', true );
				if ( !empty( $invitation_link ) )
					$location = $account_url;

				$substitute_id = cbs_get_substitute_id( $abo_course, $date );

				$actions = '';
				$ical = '<br><a href="'.esc_url( cbs_get_ics_download_url( $location, $post_title, $date, $start, $end, $account_url ) ).'">+ iCal</a>';
				if ( cbs_is_holiday( gmdate( 'd', strtotime($date) ), gmdate( 'm', strtotime($date) ), gmdate( 'Y', strtotime($date) ) ) ) {
					$actions = __( 'Holiday', 'course-booking-system' );
				} else if ( ( $date >= $holiday_start && $date <= $holiday_end ) || ( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) ) {
					$actions = $holiday_description;
				} else if ( $substitute_id == 99999 ) {
					$actions = __( 'Cancelled', 'course-booking-system' );
				} else if ( !empty( $invitation_link ) && $course->day == gmdate( 'N' ) && ( $current_time + 25 * MINUTE_IN_SECONDS ) > strtotime( $date.' '.$start ) && $current_time < strtotime( $date.' '.$end ) ) {
					$actions = '<a href="'.$invitation_link.'">'.__( 'Take part now', 'course-booking-system' ).'</a>';

					$password = !empty( $invitation_link_password ) ? ' ('.__( 'Password:', 'course-booking-system' ).' '.$invitation_link_password.')' : '';
					wc_print_notice( esc_html__( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ).' <a href="'.esc_url( $invitation_link ).'" tabindex="1" class="button wc-forward" target="_blank">'.esc_html__( 'Take part now', 'course-booking-system' ).'</a>'.esc_html( $password ), 'notice' );

					wc_print_notice( esc_html__( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ).' <a href="'.esc_url( $invitation_link ).'" tabindex="1" class="button wc-forward" target="_blank">'.esc_html__( 'Take part now', 'course-booking-system' ).'</a>'.esc_html( $password ), 'notice', array( 'fixed' => 'true' ) );
				} else if ( ( strtotime( $date.' '.$start ) - $deleting_in_advance * HOUR_IN_SECONDS ) > $current_time && ( empty( $abo_alternate_option ) || count( $abo_alternate ) < $abo_alternate_option ) ) {
					$actions = '<a href="#" class="action-abo-delete" data-id="'.$abo_course.'" data-date="'.$date.'" data-user="'.$user_id.'"><span class="action-icon">×</span> '.__( 'Reverse', 'course-booking-system' ).'</a>'.$ical;
				} else if ( strtotime( $date.' '.$start ) > $current_time ) {
					$actions = '<a href="#" class="action-abo-delete decline" data-id="'.$abo_course.'" data-date="'.$date.'" data-user="'.$user_id.'" data-confirm="'.__( 'Do you really want to cancel your booked course? No credit will be given.', 'course-booking-system' ).'"><span class="action-icon">×</span> '.__( 'Cancel', 'course-booking-system' ).'</a>'.$ical;
				} if ( !in_array( $date, $abo_alternate ) && strtotime( $date.' '.$end ) >= $current_time ) {
					$rows[$date.' '.$start] = '<tr id="abo-date-'.esc_attr( $date ).'"><td><a href="'.esc_url( add_query_arg( 'course_id', $abo_course, get_permalink( $post_id ) ) ).'">'.esc_html( $post_title ).'</a></td><td><a href="'.cbs_get_weekday_permalink( $day, $date ).'"><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d">'.cbs_get_weekday( $day, $date ).', '.date_i18n( $date_format, strtotime( $date ) ).'</time><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d date-format-short">'.wp_kses_post( date_i18n( $date_format_short, strtotime( $date ) ) ).'</time></a></td><td>'.cbs_get_time_formatted( $start, $end ).'</td><td>'.wp_kses_post( $actions ).'</td></tr>';
				}
			}
		endif;

		if ( !empty( $abo_course_2 ) ) :
			$courses = cbs_get_courses( array(
				'id' => $abo_course_2
			) );
			foreach ( $courses as $course ) {
				$post_id_2 = $course->post_id;
				$post_title_2 = $course->post_title;
				$day_2 = $course->day;
				$weekday_2 = gmdate( 'l', strtotime( 'Sunday +'.$course->day.' days' ) );

				$location_description = get_post_meta( $course->post_id, 'location', true );
				$location_address = get_post_meta( $course->post_id, 'location_address', true );
				$location_postcode = get_post_meta( $course->post_id, 'location_postcode', true );
				$location_city = get_post_meta( $course->post_id, 'location_city', true );
			}

			for ( $i = 1; $i <= $difference_weeks; $i++ ) {
				$date = gmdate( 'Y-m-d', strtotime( 'last '.$weekday_2, strtotime( $abo_start.' +'.$i.' weeks' ) ) );

				if ( $date > $abo_expire || $date > gmdate( 'Y-m-d', strtotime( '+'.$booking_in_advance.' weeks' ) ) )
					break;

				$location = !empty( $location_description ) ? $location_description.', '.$location_address.', '.$location_postcode.' '.$location_city : $blog_title.', '.$store_address.', '.$store_postcode.' '.$store_city;

				$invitation_link = get_post_meta( $course->post_id, 'invitation_link', true );
				$invitation_link_password = get_post_meta( $course->post_id, 'invitation_link_password', true );
				if ( !empty( $invitation_link ) )
					$location = $account_url;

				$substitute_id = cbs_get_substitute_id( $abo_course_2, $date );

				$actions = '';
				$ical = '<br><a href="'.esc_url( cbs_get_ics_download_url( $location, $post_title_2, $date, $start_2, $end_2, $account_url ) ).'">+ iCal</a>';
				if ( cbs_is_holiday( gmdate( 'd', strtotime($date) ), gmdate( 'm', strtotime($date) ), gmdate( 'Y', strtotime($date) ) ) ) {
					$actions = __( 'Holiday', 'course-booking-system' );
				} else if ( ( $date >= $holiday_start && $date <= $holiday_end ) || ( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) ) {
					$actions = $holiday_description;
				} else if ( $substitute_id == 99999 ) {
					$actions = __( 'Cancelled', 'course-booking-system' );
				} else if ( !empty( $invitation_link ) && $weekdays[$day_2]['weekday'] == strtolower( gmdate('l') ) && ( $current_time + 25 * MINUTE_IN_SECONDS ) > strtotime( $date.' '.$start_2 ) && $current_time < strtotime( $date.' '.$end_2 ) ) {
					$actions = '<a href="'.$invitation_link.'">'.__( 'Take part now', 'course-booking-system' ).'</a>';

					$password = !empty( $invitation_link_password ) ? ' ('.__( 'Password:', 'course-booking-system' ).' '.$invitation_link_password.')' : '';
					wc_print_notice( esc_html__( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ).' <a href="'.esc_url( $invitation_link ).'" tabindex="1" class="button wc-forward" target="_blank">'.esc_html__( 'Take part now', 'course-booking-system' ).'</a>'.esc_html( $password ), 'notice' );

					wc_print_notice( esc_html__( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ).' <a href="'.esc_url( $invitation_link ).'" tabindex="1" class="button wc-forward" target="_blank">'.esc_html__( 'Take part now', 'course-booking-system' ).'</a>'.esc_html( $password ), 'notice', array( 'fixed' => 'true' ) );
				} else if ( ( strtotime( $date.' '.$start_2 ) - $deleting_in_advance * HOUR_IN_SECONDS ) > $current_time && ( empty( $abo_alternate_option ) || count( $abo_alternate ) < $abo_alternate_option ) ) {
					$actions = '<a href="#" class="action-abo-delete" data-id="'.$abo_course_2.'" data-date="'.$date.'" data-user="'.$user_id.'"><span class="action-icon">×</span> '.__( 'Reverse', 'course-booking-system' ).'</a>'.$ical;
				} else if ( strtotime( $date.' '.$start_2 ) > $current_time ) {
					$actions = '<a href="#" class="action-abo-delete decline" data-id="'.$abo_course_2.'" data-date="'.$date.'" data-user="'.$user_id.'" data-confirm="'.__( 'Do you really want to cancel your booked course? No credit will be given.', 'course-booking-system' ).'"><span class="action-icon">×</span> '.__( 'Cancel', 'course-booking-system' ).'</a>'.$ical;
				} if ( !in_array( $date, $abo_alternate ) && strtotime( $date.' '.$end_2 ) > $current_time ) {
					$rows[$date.' '.$start_2] = '<tr id="abo-date-'.esc_attr( $date ).'"><td><a href="'.esc_url( add_query_arg( 'course_id', $abo_course_2, get_permalink( $post_id_2 ) ) ).'">'.esc_html( $post_title_2 ).'</a></td><td><a href="'.cbs_get_weekday_permalink( $day_2, $date ).'"><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d">'.cbs_get_weekday( $day_2, $date ).', '.date_i18n( $date_format, strtotime( $date ) ).'</time><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d date-format-short">'.wp_kses_post( date_i18n( $date_format_short, strtotime( $date ) ) ).'</time></a></td><td>'.cbs_get_time_formatted( $start_2, $end_2 ).'</td><td>'.wp_kses_post( $actions ).'</td></tr>';
				}
			}
		endif;

		if ( !empty( $abo_course_3 ) ) :
			$courses = cbs_get_courses( array(
				'id' => $abo_course_3
			) );
			foreach ( $courses as $course ) {
				$post_id_3 = $course->post_id;
				$post_title_3 = $course->post_title;
				$day_3 = $course->day;
				$weekday_3 = gmdate( 'l', strtotime( 'Sunday +'.$course->day.' days' ) );

				$location_description = get_post_meta( $course->post_id, 'location', true );
				$location_address = get_post_meta( $course->post_id, 'location_address', true );
				$location_postcode = get_post_meta( $course->post_id, 'location_postcode', true );
				$location_city = get_post_meta( $course->post_id, 'location_city', true );
			}

			for ( $i = 1; $i <= $difference_weeks; $i++ ) {
				$date = gmdate( 'Y-m-d', strtotime( 'last '.$weekday_3, strtotime( $abo_start.' +'.$i.' weeks' ) ) );

				if ( $date > $abo_expire || $date > gmdate( 'Y-m-d', strtotime( '+'.$booking_in_advance.' weeks' ) ) )
					break;

				$location = !empty( $location_description ) ? $location_description.', '.$location_address.', '.$location_postcode.' '.$location_city : $blog_title.', '.$store_address.', '.$store_postcode.' '.$store_city;

				$invitation_link = get_post_meta( $course->post_id, 'invitation_link', true );
				$invitation_link_password = get_post_meta( $course->post_id, 'invitation_link_password', true );
				if ( !empty( $invitation_link ) )
					$location = $account_url;

				$substitute_id = cbs_get_substitute_id( $abo_course_3, $date );

				$actions = '';
				$ical = '<br><a href="'.esc_url( cbs_get_ics_download_url( $location, $post_title_3, $date, $start_3, $end_3, $account_url ) ).'">+ iCal</a>';
				if ( cbs_is_holiday( gmdate( 'd', strtotime($date) ), gmdate( 'm', strtotime($date) ), gmdate( 'Y', strtotime($date) ) ) ) {
					$actions = __( 'Holiday', 'course-booking-system' );
				} else if ( ( $date >= $holiday_start && $date <= $holiday_end ) || ( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) ) {
					$actions = $holiday_description;
				} else if ( $substitute_id == 99999 ) {
					$actions = __( 'Cancelled', 'course-booking-system' );
				} else if ( !empty( $invitation_link ) && $weekdays[$day_3]['weekday'] == strtolower( gmdate('l') ) && ( $current_time + 25 * MINUTE_IN_SECONDS ) > strtotime( $date.' '.$start_3 ) && $current_time < strtotime( $date.' '.$end_3 ) ) {
					$actions = '<a href="'.$invitation_link.'">'.__( 'Take part now', 'course-booking-system' ).'</a>';

					$password = !empty( $invitation_link_password ) ? ' ('.__( 'Password:', 'course-booking-system' ).' '.$invitation_link_password.')' : '';
					wc_print_notice( esc_html__( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ).' <a href="'.esc_url( $invitation_link ).'" tabindex="1" class="button wc-forward" target="_blank">'.esc_html__( 'Take part now', 'course-booking-system' ).'</a>'.esc_html( $password ), 'notice' );

					wc_print_notice( esc_html__( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ).' <a href="'.esc_url( $invitation_link ).'" tabindex="1" class="button wc-forward" target="_blank">'.esc_html__( 'Take part now', 'course-booking-system' ).'</a>'.esc_html( $password ), 'notice', array( 'fixed' => 'true' ) );
				} else if ( ( strtotime( $date.' '.$start_3 ) - $deleting_in_advance * HOUR_IN_SECONDS ) > $current_time && ( empty( $abo_alternate_option ) || count( $abo_alternate ) < $abo_alternate_option ) ) {
					$actions = '<a href="#" class="action-abo-delete" data-id="'.$abo_course_3.'" data-date="'.$date.'" data-user="'.$user_id.'"><span class="action-icon">×</span> '.__( 'Reverse', 'course-booking-system' ).'</a>'.$ical;
				} else if ( strtotime( $date.' '.$start_3 ) > $current_time ) {
					$actions = '<a href="#" class="action-abo-delete decline" data-id="'.$abo_course_3.'" data-date="'.$date.'" data-user="'.$user_id.'" data-confirm="'.__( 'Do you really want to cancel your booked course? No credit will be given.', 'course-booking-system' ).'"><span class="action-icon">×</span> '.__( 'Cancel', 'course-booking-system' ).'</a>'.$ical;
				} if ( !in_array( $date, $abo_alternate ) && strtotime( $date.' '.$end_3 ) > $current_time ) {
					$rows[$date.' '.$start_3] = '<tr id="abo-date-'.esc_attr( $date ).'"><td><a href="'.esc_url( add_query_arg( 'course_id', $abo_course_3, get_permalink( $post_id_3 ) ) ).'">'.esc_html( $post_title_3 ).'</a></td><td><a href="'.cbs_get_weekday_permalink( $day_3, $date ).'"><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d">'.cbs_get_weekday( $day_3, $date ).', '.date_i18n( $date_format, strtotime( $date ) ).'<time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d date-format-short">'.wp_kses_post( date_i18n( $date_format_short, strtotime( $date ) ) ).'</time></time></a></td><td>'.cbs_get_time_formatted( $start_3, $end_3 ).'</td><td>'.wp_kses_post( $actions ).'</td></tr>';
				}
			}
		endif;
	endif;

	if ( count( $rows ) > 0 ) :
		ksort( $rows );
		?>

		<h2 class="subscription-headline"><?php esc_html_e( 'Your subscription', 'course-booking-system' ); ?></h2>
		<table class="subscription-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Course', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $rows as $row )
					echo wp_kses_post( $row );
				?>
			</tbody>
		</table>
		<?php // translators: %s is the value of weeks which can be booked in advance ?>
		<p><em><?php echo sprintf( esc_html__( 'A maximum of %s weeks in advance will be displayed.', 'course-booking-system' ), esc_html( $booking_in_advance ) ); ?></em></p>

		<?php
	endif;

	$bookings_past = get_option( 'course_booking_system_bookings_past' );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	// translators: %d is the user_id and the amount of past bookings
	$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT booking_id, course_id, {$wpdb->prefix}cbs_bookings.date FROM {$wpdb->prefix}cbs_bookings WHERE user_id = %d AND date < CURDATE() ORDER BY date DESC LIMIT %d", array( $user_id, $bookings_past ) ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( count( $bookings ) > 0 ) {
		?>

		<?php // translators: %s is the amount of past bookings ?>
		<h2 class="bookings-past-headline"><?php // translators: %s is the amount of past bookings ?>
			<?php echo sprintf( esc_html__( 'Your most recently attended courses (max. %s courses)', 'course-booking-system' ), esc_html( $bookings_past ) ); ?></h2>
		<table class="bookings-past-table">
			<tbody>
				<tr>
					<th><?php esc_html_e( 'Course', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
				</tr>
				<?php
				foreach ( $bookings as $booking ) {
					$course_id = $booking->course_id;
					$date = $booking->date;

					$courses = cbs_get_courses( array(
						'id' => $course_id
					) );
					foreach ( $courses as $course ) {
						$day = $course->day;
						if ( $day == 99 )
							$day = gmdate( 'N', strtotime( $date ) );

						echo '<tr><td><a href="'.esc_url( add_query_arg( 'course_id', $course_id, get_permalink( $course->post_id ) ) ).'">'.esc_html( $course->post_title ).'</a></td><td><a href="'.esc_url( cbs_get_weekday_permalink( $day, $date ) ).'"><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d">'.esc_html( cbs_get_weekday( $course->day, $date ).', '.date_i18n( $date_format, strtotime( $date ) ) ).'</time><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d date-format-short">'.wp_kses_post( date_i18n( $date_format_short, strtotime( $date ) ) ).'</time></a></td><td>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</td></tr>';
					}
				}
				?>
			</tbody>
		</table>

		<h3 class="activity-headline"><?php esc_html_e( 'You\'ve been so active so far', 'course-booking-system' ); ?></h3>
		<?php // translators: %s is the user registration date ?>
		<p class="activity-content"><?php echo sprintf( esc_html__( 'Your account has existed here since %s.', 'course-booking-system' ), esc_html( date_i18n( $date_format, strtotime( $user->user_registered ) ) ) ); ?></p>
		<p class="activity-content">
			<?php
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			// translators: %d is the user_id and %s is the date from today -1 year
			$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT booking_id FROM {$wpdb->prefix}cbs_bookings WHERE user_id = %d AND date > %s", array( $user_id, gmdate( 'Y-m-d', strtotime( '-1 year' ) ) ) ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			// translators: %1$d is the bookings count and %2$d the amount of months
			echo sprintf( esc_html__( 'You have booked %1$d courses in the last %2$d months.', 'course-booking-system' ), count( $bookings ), 12 );

			if ( strtotime( $user->user_registered ) < strtotime( '-1 year' ) ):
				echo '<br>';
				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				// translators: %d is the user_id
				$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT booking_id FROM {$wpdb->prefix}cbs_bookings WHERE user_id = %d", $user_id ) );
				// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				// translators: %1$d is the bookings count and %2$d the amount of months
				echo sprintf( esc_html__( 'You have booked %1$d courses in the last %2$d months.', 'course-booking-system' ), count( $bookings ), 36 );
			endif;
			?>
		</p>
		<p class="activity-content"><?php esc_html_e( 'Stay tuned! It\'s worth it!', 'course-booking-system' ); ?></p>

		<?php
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	// translators: %d is the user_id
	$waitlists = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_waitlists WHERE user_id = %d AND date >= CURDATE() ORDER BY date", array( $user_id ) ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( count( $waitlists ) > 0 ) {
		?>
		<h2 class="waitlist-headline"><?php esc_html_e( 'Your waiting list', 'course-booking-system' ); ?></h2>
		<table class="waitlist-table">
			<tbody>
				<tr>
					<th><?php esc_html_e( 'Course', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
					<th></th>
				</tr>
				<?php
				foreach ( $waitlists as $waitlist ) {
					$waitlist_id = $waitlist->waitlist_id;
					$course_id = $waitlist->course_id;
					$date = $waitlist->date;

					$courses = cbs_get_courses( array(
						'id' => $course_id
					) );
					foreach ( $courses as $course ) {
						$day = $course->day;
						if ( $day == 99 )
							$day = gmdate( 'N', strtotime( $date ) );

						echo '<tr id="waitlist-id-'.esc_attr( $waitlist_id ).'"><td><a href="'.esc_url( add_query_arg( 'course_id', $course_id, get_permalink( $course->post_id ) ) ).'">'.esc_html( $course->post_title ).'</a></td><td><a href="'.esc_url( cbs_get_weekday_permalink( $day, $date ) ).'"><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d">'.esc_html( cbs_get_weekday( $course->day, $date ).', '.date_i18n( $date_format, strtotime( $date ) ) ).'</time><time datetime="'.esc_attr( gmdate( 'Y-m-d', strtotime( $date ) ) ).'" class="Y-m-d date-format-short">'.wp_kses_post( date_i18n( $date_format_short, strtotime( $date ) ) ).'</time></a></td><td>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</td><td><a href="#" class="action-waitlist-delete" title="'.esc_html__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $waitlist->user_id ).'" data-waitlist="'.esc_attr( $waitlist_id ).'"><span class="action-icon">×</span> '.esc_html__( 'Reverse', 'course-booking-system' ).'</a></td></tr>';
					}
				}
				?>
			</tbody>
		</table>
		<?php
	}
}
add_action( 'woocommerce_account_dashboard', 'cbs_woocommerce_account_dashboard', 10, 0 );

// Dashboard endpoint
function cbs_dashboard_add_endpoint() {
	add_rewrite_endpoint( 'video', EP_PAGES );
	add_rewrite_endpoint( 'notifications', EP_PAGES );
}
add_action( 'init', 'cbs_dashboard_add_endpoint' );

// Video library
function cbs_woocommerce_account_add_menu_items( $menu_links ) {
	$args = array ( 
		'post_type' => 'product',
		'post_status' => 'publish',
		'posts_per_page' => 1,
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		'meta_query' => array( 
			array( 
				'key' => '_video_url', 
				'value' => '',
				'compare' => '!='
			), 
		), 
	);
	$videos = new WP_Query( $args );

	if ( get_option( 'course_booking_system_sms' ) ) :
		$new = array( 'notifications' => __( 'Notifications', 'course-booking-system' ) );

		$menu_links = array_slice( $menu_links, 0, 1, true ) 
		+ $new 
		+ array_slice( $menu_links, 1, NULL, true );
	endif;

	if ( $videos->have_posts() ) :
		$new = array( 'video' => __( 'Video library', 'course-booking-system' ) );

		$menu_links = array_slice( $menu_links, 0, 1, true ) 
		+ $new 
		+ array_slice( $menu_links, 1, NULL, true );
	endif;

	return $menu_links;
}
add_filter( 'woocommerce_account_menu_items', 'cbs_woocommerce_account_add_menu_items' );

function cbs_woocommerce_account_video_endpoint() {
 	if ( get_query_var( 'message' ) == 'purchase' )
 		wc_print_notice( esc_html__( 'Thank you for your purchase. Your video was successfully added to your library. You can now watch the purchased video.', 'course-booking-system' ), 'success' );

	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );

	$user_id = get_current_user_id();
	$downloads = wc_get_customer_download_permissions( $user_id );

	// Ordered videos
	if ( count( $downloads ) > 0 ) :
		foreach ( $downloads as $download ) :
			$product_id = $download->product_id;
			$product = wc_get_product( $product_id );

			$video_url = get_post_meta( $product_id, '_video_url', true );
			$video_url_password = get_post_meta( $product_id, '_video_url_password', true );
			$video_expiry = $download->access_expires;

			$path_parts = pathinfo( $video_url );
			$extensions = array( 'mp4', 'webm', 'ogg' );

			if ( !empty( $video_url ) && ( strtotime( $video_expiry ) > current_time( 'timestamp' ) || empty( $video_expiry ) ) ) {
				?>
				<h2><?php echo esc_html( $product->get_name() ); ?></h2>

				<?php if ( !empty( $path_parts['extension'] ) && in_array( strtolower( $path_parts['extension'] ), $extensions ) ) : ?>
					<video controls controlslist="nodownload" onContextMenu="return false;">
						<source src="<?php echo esc_url( $video_url ); ?>" type="video/<?php echo esc_attr( $path_parts['extension'] ); ?>">
						<?php esc_html_e( 'Your browser does not support the video tag.', 'course-booking-system' ); ?>
					</video>
				<?php elseif ( str_contains( $video_url, 'youtube' ) || str_contains( $video_url, 'youtu.be' ) ) : ?>
					<?php
					$youtube_url = wp_parse_url( $video_url );
					if ( str_contains( $video_url, 'youtu.be' ) ) {
						$youtube_id = str_replace( '/', '', $youtube_url['path'] ).'?rel=0';
					} else {
						if ( str_contains( $video_url, 'playlist' ) ) {
							parse_str( $youtube_url['query'], $params );
							$youtube_id = 'videoseries?list='.$params['list'];
						} else {
							parse_str( $youtube_url['query'], $params );
							$youtube_id = $params['v'].'?rel=0';
						}
					}
					?>
					<iframe width="560" height="315" src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr( $youtube_id ); ?>&controls=2&color=white&rel=0&modestbranding=1" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; modestbranding; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
				<?php elseif ( str_contains( $video_url, 'vimeo' ) ) : ?>
					<?php
					$vimeo_url = wp_parse_url( $video_url );
					$vimeo_url = explode( '/', $vimeo_url['path'] );
					$vimeo_id = end( $vimeo_url );

					if ( str_contains( $video_url, 'showcase' ) ) {
						?>
						<div style='padding:56.25% 0 0 0;position:relative;'><iframe src='https://vimeo.com/showcase/<?php echo esc_attr( $vimeo_id ); ?>/embed' allowfullscreen frameborder='0' style='position:absolute;top:0;left:0;width:100%;height:100%;'></iframe></div>
					<?php } else if ( count( $vimeo_url ) > 2 ) { ?>
						<?php
						$vimeo_id = $vimeo_url[1];
						$h = end( $vimeo_url );
						?>
						<iframe src="https://player.vimeo.com/video/<?php echo esc_attr( $vimeo_id ); ?>?h=<?php echo esc_attr( $h ); ?>&badge=0&autopause=0" width="640" height="360" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="Vimeo video player"></iframe>
						<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
						<script src="https://player.vimeo.com/api/player.js"></script>
					<?php } else { ?>
						<iframe src="https://player.vimeo.com/video/<?php echo esc_attr( $vimeo_id ); ?>?badge=0&autopause=0" width="640" height="360" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
					<?php
					}
				else :
					wc_print_notice( esc_html__( 'The video is only available externally and cannot be played here. To play the video, please follow this link:', 'course-booking-system' ).' <a href="'.esc_url( $video_url ).'" target="_blank" class="button wc-forward">'.esc_html__( 'Go to video', 'course-booking-system' ).'</a>', 'notice' );
				endif;
				?>

				<?php // translators: %s is the video expiry time ?>
				<p><?php echo !empty( $video_expiry ) ? '<strong class="video-expiry">'.sprintf( esc_html__( 'The video is available until %s o\'clock.', 'course-booking-system' ), esc_html( date_i18n( $date_format.' '.$time_format, strtotime( $video_expiry ) ) ) ).'</strong>' : esc_html__( 'The video is available indefinitely.', 'course-booking-system' ); ?><?php echo !empty( $video_url_password ) ? '<br><em class="video-password">'.esc_html__( 'Password:', 'course-booking-system' ).' '.esc_html( $video_url_password ).'</em>' : ''; ?></p>
				<?php
			}
		endforeach;
	endif;

	// Additional videos
	$video_ids = array();
	$args = array ( 
		'post_type' => 'product',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		'meta_query' => array( 
			array( 
				'key' => '_video_ids',
				'compare' => 'EXISTS'
			), array( 
				'key' => '_video_ids',
				'value' => 'a:0:{}',
				'compare' => '!='
			)
		)
	);
	$videos = get_posts( $args );

	if ( !empty( $videos ) ) :
		foreach ( $videos AS $video ) :
			if ( wc_customer_bought_product( '', get_current_user_id(), $video->ID ) )
				$video_ids[$video->ID] = $video->post_title;
		endforeach;
	endif;

	if ( count( $video_ids ) > 0 ) :
		foreach ( $video_ids as $video_id => $title ) :
			foreach ( get_post_meta( $video_id, '_video_ids', true ) AS $product_id ) :
				$product = wc_get_product( $product_id );

				$video_url = get_post_meta( $product_id, '_video_url', true );
				$video_url_password = get_post_meta( $product_id, '_video_url_password', true );

				$path_parts = pathinfo( $video_url );
				$extensions = array( 'mp4', 'webm', 'ogg' );

				if ( !empty( $video_url ) ) {
					?>
					<h2><?php echo esc_html( $product->get_name() ); ?></h2>

					<?php if ( !empty( $path_parts['extension'] ) && in_array( strtolower( $path_parts['extension'] ), $extensions ) ) : ?>
						<video controls controlslist="nodownload" onContextMenu="return false;">
							<source src="<?php echo esc_url( $video_url ); ?>" type="video/<?php echo esc_attr( $path_parts['extension'] ); ?>">
							<?php esc_html_e( 'Your browser does not support the video tag.', 'course-booking-system' ); ?>
						</video>
					<?php elseif ( str_contains( $video_url, 'youtube' ) || str_contains( $video_url, 'youtu.be' ) ) : ?>
						<?php
						$youtube_url = wp_parse_url( $video_url );
						if ( str_contains( $video_url, 'youtu.be' ) ) {
							$youtube_id = str_replace( '/', '', $youtube_url['path'] ).'?rel=0';
						} else {
							if ( str_contains( $video_url, 'playlist' ) ) {
								parse_str( $youtube_url['query'], $params );
								$youtube_id = 'videoseries?list='.$params['list'];
							} else {
								parse_str( $youtube_url['query'], $params );
								$youtube_id = $params['v'].'?rel=0';
							}
						}
						?>
						<iframe width="560" height="315" src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr( $youtube_id ); ?>&controls=2&color=white&rel=0&modestbranding=1" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; modestbranding; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
					<?php elseif ( str_contains( $video_url, 'vimeo' ) ) : ?>
						<?php
						$vimeo_url = wp_parse_url( $video_url );
						$vimeo_url = explode( '/', $vimeo_url['path'] );
						$vimeo_id = end( $vimeo_url );

						if ( str_contains( $video_url, 'showcase' ) ) {
							?>
							<div style='padding:56.25% 0 0 0;position:relative;'><iframe src='https://vimeo.com/showcase/<?php echo esc_attr( $vimeo_id ); ?>/embed' allowfullscreen frameborder='0' style='position:absolute;top:0;left:0;width:100%;height:100%;'></iframe></div>
						<?php } else if ( count( $vimeo_url ) > 2 ) { ?>
							<?php
							$vimeo_id = $vimeo_url[1];
							$h = end( $vimeo_url );
							?>
							<iframe src="https://player.vimeo.com/video/<?php echo esc_attr( $vimeo_id ); ?>?h=<?php echo esc_attr( $h ); ?>&badge=0&autopause=0" width="640" height="360" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="Vimeo video player"></iframe>
							<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
							<script src="https://player.vimeo.com/api/player.js"></script>
						<?php } else { ?>
							<iframe src="https://player.vimeo.com/video/<?php echo esc_attr( $vimeo_id ); ?>?badge=0&autopause=0" width="640" height="360" frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
						<?php
						}
					else :
						wc_print_notice( esc_html__( 'The video is only available externally and cannot be played here. To play the video, please follow this link:', 'course-booking-system' ).' <a href="'.esc_url( $video_url ).'" target="_blank" class="button wc-forward">'.esc_html__( 'Go to video', 'course-booking-system' ).'</a>', 'notice' );
					endif;
					?>

					<?php // translators: %s is the title of the product ?>
					<p><?php echo sprintf( esc_html__( 'The video is part of your purchased product "%s".', 'course-booking-system' ), esc_html( $title ) ); ?><?php echo !empty( $video_url_password ) ? '<br>'.esc_html__( 'Password:', 'course-booking-system' ).' '.esc_html( $video_url_password ) : ''; ?></p>
					<?php
				}
			endforeach;
		endforeach;
	endif;

	if ( count( $downloads ) == 0 && count( $video_ids ) == 0 )
		wc_print_notice( esc_html__( 'You don\'t have any videos available. Please buy a video in our shop.', 'course-booking-system' ).' <a href="'.esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ).'" tabindex="1" class="button wc-forward">'.esc_html__( 'Go to shop', 'course-booking-system' ).'</a>', 'notice' );
}
add_action( 'woocommerce_account_video_endpoint', 'cbs_woocommerce_account_video_endpoint' );

function cbs_woocommerce_account_notifications_endpoint() {
	$user_id = get_current_user_id();
	$notifications = maybe_unserialize( get_user_meta( $user_id, 'notifications', true ) );
	?>
	<h2><?php esc_html_e( 'Notifications', 'course-booking-system' ) ?></h2>
	<p><?php esc_html_e( 'If you have provided a cell phone number, you can receive SMS as well as emails. Set your individual notification settings:', 'course-booking-system' ) ?></p>

	<div id="ajax"></div>
	<div id="ajax-loader" class="loader"><div></div><div></div><div></div></div>

	<form method="POST" action="cbs_notifications" class="notifications" accept-charset="utf-8">
		<input type="hidden" name="user_id" id="user_id" value="<?php echo esc_attr( $user_id ); ?>">
		<p>
			<input type="checkbox" name="notifications[]" id="notifications-email" value="email" <?php echo empty( $notifications ) || in_array( 'email', $notifications ) ? 'checked="checked"' : ''; ?>>
			<label for="notifications-email"><?php esc_html_e( 'Email', 'course-booking-system' ); ?></label>
		</p>
		<p>
			<input type="checkbox" name="notifications[]" id="notifications-sms" value="sms" <?php echo empty( $notifications ) || in_array( 'sms', $notifications ) ? 'checked="checked"' : ''; ?>>
			<label for="notifications-sms"><?php esc_html_e( 'SMS', 'course-booking-system' ); ?></label>
		</p>
	</form>

	<p><?php esc_html_e( 'Some notifications are sent exclusively by email, regardless of the setting.', 'course-booking-system' ) ?></p>

	<?php // translators: %s is the edit account url ?>
	<p><?php echo wp_kses_post( sprintf( __( 'You can change your email address in the <a href="%s">"Account details"</a> section.', 'course-booking-system' ), wc_get_account_endpoint_url( 'edit-account' ) ) ); ?></p>
	<?php // translators: %s is the edit billing address url ?>
	<p><?php echo wp_kses_post( sprintf( __( 'You can change your cell phone number in the <a href="%s">"Addresses"</a> section.', 'course-booking-system' ), wc_get_account_endpoint_url( 'edit-address/billing' ) ) ); ?></p>
	<?php
}
add_action( 'woocommerce_account_notifications_endpoint', 'cbs_woocommerce_account_notifications_endpoint' );