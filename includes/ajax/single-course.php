<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

global $wpdb, $post;

// Variables
// phpcs:ignore WordPress.Security.NonceVerification
$course_id = !empty( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
$courses = cbs_get_courses( array(
	'id' => $course_id
) );
$post_id = !empty( $courses ) ? reset( $courses )->post_id : 0; // The post of the course, never from the request: that may reveal the invitation link of another course and the titles of private posts

$user_id = get_current_user_id();
$current_time = current_time( 'timestamp' );

$free            = get_post_meta( $post_id, 'free', true );
$price_level     = get_post_meta( $post_id, 'price_level', true );
$invitation_link = get_post_meta( $post_id, 'invitation_link', true );

$location = get_post_meta( $post_id, 'location', true );
$location_address = get_post_meta( $post_id, 'location_address', true );
$location_postcode = get_post_meta( $post_id, 'location_postcode', true );
$location_city = get_post_meta( $post_id, 'location_city', true );

$roles = cbs_get_roles();
$current_user = wp_get_current_user();

// Options
$date_format = get_option( 'date_format' );
$time_format = get_option( 'time_format' );

$intro               = get_option( 'course_booking_system_intro' );
$booking_in_advance  = apply_filters( 'cbs_booking_in_advance', get_option( 'course_booking_system_booking_in_advance' ) ); // Allow sites to override the number of weeks shown, e.g. to let admins look further ahead
$show_availability   = get_option( 'course_booking_system_show_availability' );
$price_level_for_lower_course = get_option( 'course_booking_system_price_level_for_lower_course' );

$deleting_in_advance = get_option( 'course_booking_system_deleting_in_advance' );

$holiday_start       = get_option( 'course_booking_system_holiday_start' );
$holiday_end         = get_option( 'course_booking_system_holiday_end' );
$holiday_start_2     = get_option( 'course_booking_system_holiday_start_2' );
$holiday_end_2       = get_option( 'course_booking_system_holiday_end_2' );
$holiday_description = get_option( 'course_booking_system_holiday_description' );
$opening             = get_option( 'course_booking_system_opening' );

// phpcs:ignore WordPress.Security.NonceVerification
if ( isset( $_GET['message'] ) && sanitize_text_field( wp_unslash( $_GET['message'] ) ) == 'purchase' )
	wc_print_notice( esc_html__( 'Thank you for your purchase. Your card was successfully redeemed. You can now book appointments.', 'course-booking-system' ), 'success' );

if ( empty( $course_id ) ) :
	// phpcs:ignore WordPress.Security.NonceVerification
	$post_id = !empty( $_REQUEST['post_id'] ) ? intval( $_REQUEST['post_id'] ) : 0;
	?>
	<h2><?php esc_html_e( 'No course selected', 'course-booking-system' ); ?></h2>
	<p><?php esc_html_e( 'Thank you for your interest in this course. This course has several course times. Please select your preferred time to book the course:', 'course-booking-system' ); ?></p>
	<ul>
		<?php
		$courses = cbs_get_courses( array(
			'post_id' => $post_id
		) );
		foreach ( $courses as $course ) :
			if ( $course->day == 99 && $course->date < gmdate( 'Y-m-d' ) )
				continue;
			?>
			<li><a href="<?php echo esc_url( add_query_arg( 'course_id', $course->id, get_permalink( $post_id ) ) ); ?>">
				<?php
				if ( $course->day == 99 )
					echo esc_html( date_i18n( $date_format, strtotime( $course->date ) ) );
				else
					echo esc_html( cbs_get_weekday( $course->day ) );
				echo ', ';

				echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) );
				?>
			</a></li>
		<?php endforeach; ?>
	</ul>

	<?php if ( count( $courses ) == 0 ) : ?>
		<p><?php esc_html_e( 'Unfortunately, no course times are currently available.', 'course-booking-system' ); ?></p>
	<?php
	endif;

	return;
endif;

do_action( 'cbs_before_single_course', $course_id );

foreach ( $courses as $course ) :
	if ( $course->day == 99 ) :
		$weekday = strtotime( $course->date );
		echo '<h2>'.esc_html( get_the_title( $post_id ) ).', <span class="weekday">'.esc_html( date_i18n( $date_format, strtotime( $course->date ) ) ).', </span>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</h2>';
	else :
		$weekday = strtotime( 'Sunday +'.$course->day.' days' );
		echo '<h2>'.esc_html( get_the_title( $post_id ) ).', <span class="weekday">'.esc_html( date_i18n( 'l', $weekday ) ).', </span>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</h2>';
	endif;

	echo '<h3>'; echo ( $free ) ? esc_html__( 'Free', 'course-booking-system' ) : esc_html( cbs_get_price_level_name( $price_level ) ); echo ( $location ) ? ' | '.esc_html( $location ) : ''; echo ( $location_address ) ? ', '.esc_html( $location_address ) : ''; echo ( $location_postcode ) ? ', '.esc_html( $location_postcode ) : ''; echo ( $location_city ) ? ' '.esc_html( $location_city ) : ''; echo '</h3>';
	do_action( 'cbs_before_single_course_intro', $course_id );
	echo '<p class="intro">'.wp_kses_post( $intro ).'</p>';
	do_action( 'cbs_after_single_course_intro', $course_id );

	// phpcs:ignore WordPress.Security.NonceVerification
	$initial_slide = empty( $_REQUEST['slide'] ) ? 0 : intval( $_REQUEST['slide'] );

	if ( $course->day == 99 ) :
		$start_date = $course->date;
		$booking_in_advance_date = $course->date;
	elseif ( !empty( $opening ) && $opening > gmdate( 'Y-m-d' ) ) :
		$start_date = $opening;
		$booking_in_advance_date = gmdate( 'Y-m-d', strtotime( $start_date.' +'.$booking_in_advance.' weeks' ) );
	elseif ( !empty( $course->date ) && $course->date > gmdate( 'Y-m-d' ) ) :
		$start_date = $course->date;

		$initial_slide = $initial_slide - floor( ( strtotime( $start_date ) - strtotime( gmdate( 'Y-m-d' ) ) ) / DAY_IN_SECONDS / 7 );
		if ( $initial_slide < 0 )
			$initial_slide = 0;

		$booking_in_advance_date = gmdate( 'Y-m-d', strtotime( $course->date.' +'.$booking_in_advance.' weeks' ) );
	else :
		if ( in_array( reset( $current_user->roles ), $roles ) && $booking_in_advance > 1 ) {
			if ( empty( $start_date ) )
				$start_date = gmdate( 'Y-m-d', strtotime( '-'.$booking_in_advance.' weeks' ) );
			else
				$start_date = gmdate( 'Y-m-d', strtotime( $start_date.' -'.$booking_in_advance.' weeks' ) );

			$initial_slide = $initial_slide + $booking_in_advance;
		} else {
			$start_date = gmdate( 'Y-m-d' );
		}

		$booking_in_advance_date = gmdate( 'Y-m-d', strtotime( gmdate( 'Y-m-d' ).' +'.$booking_in_advance.' weeks' ) );
	endif;

	echo '<div id="initial-slide" data-id="'.esc_attr( $initial_slide ).'"></div>'; 

	if ( $course->day != 99 && $booking_in_advance > 1 ) // No slider if only one possible day to book
		echo '<div class="slider">';

	for ( $i = strtotime( strtolower( gmdate( 'l', $weekday ) ), strtotime( $start_date ) ); $i <= strtotime( $booking_in_advance_date ); $i = strtotime( '+1 week', $i ) ) {
		$date = gmdate( 'Y-m-d', $i );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_bookings WHERE course_id = %d AND date = %s", array( $course_id, $date ) ) );

		// if ( ( $date != gmdate( 'Y-m-d' ) || $current_time < strtotime( $date.' '.$course->end ) ) || in_array( reset( $current_user->roles ), $roles ) ) {
		if ( $date >= gmdate( 'Y-m-d' ) || in_array( reset( $current_user->roles ), $roles ) ) {
			$substitute_id = cbs_get_substitute_id( $course_id, $date );
			echo '<div class="slide" data-date="'.esc_attr( $date ).'" data-substitute="'.esc_attr( $substitute_id ).'">';
				echo '<h3><span class="weekday">'.esc_html( date_i18n( 'l', $weekday ) ).', </span>'.esc_html( date_i18n( $date_format, strtotime( $date ) ) ).'</h3>';

				if ( is_user_logged_in() && ( current_user_can( 'administrator' ) || current_user_can( 'author' ) ) ) {
					?>
					<form action="#" method="POST">
						<input type="hidden" name="course_id" value="<?php echo esc_attr( $course_id ); ?>">
						<input type="hidden" name="date" value="<?php echo esc_attr( $date ); ?>">

						<?php $user_info = get_userdata( $course->user_id ); ?>
						<p class="trainer"><?php esc_html_e( 'Trainer', 'course-booking-system' ); ?>: <strong><?php echo esc_html( $user_info->display_name ); ?></strong><br>
							<label for="user_id"><?php esc_html_e( 'Substitute', 'course-booking-system' ); ?></label>
							<select name="user_id" onchange="cbs_action_substitute( <?php echo esc_attr( $course_id ); ?>, '<?php echo esc_js( $date ); ?>', this.options[this.selectedIndex].value );">
								<option value="99999"<?php echo ( $substitute_id == 99999 ) ? ' selected="selected"' : ''; ?>><?php esc_html_e( 'Course is cancelled', 'course-booking-system' ); ?></option>

								<?php
								$admins = get_users( array( 'role__in' => $roles ) );
								foreach ( $admins AS $admin ) {
									$user_info = get_userdata( $admin->ID );
									if ( !empty( $user_info->display_name ) )
										$display_name = $user_info->display_name;
									else
										$display_name = __( 'Without name', 'course-booking-system' );
									?>

									<option value="<?php echo esc_attr( $admin->ID ); ?>"<?php echo ( $admin->ID == $substitute_id || ( empty( $substitute_id ) && $admin->ID == $course->user_id ) ) ? ' selected="selected"' : ''; ?>><?php echo esc_html( $display_name ); ?></option>
								<?php } ?>
							</select>
						</p>
					</form>
					<?php
				} else {
					if ( $substitute_id == 99999 ) {
						?>
						<p><?php esc_html_e( 'Course is cancelled', 'course-booking-system' ); ?></p>
						<?php
					} else {
						$user_info = get_userdata( $course->user_id );
						?>
						<p><span class="trainer <?php echo !empty( $substitute_id ) ? 'trainer-has-substitute' : ''; ?>"><?php esc_html_e( 'Trainer', 'course-booking-system' ); ?>: <strong><?php echo esc_html( $user_info->display_name ); ?></strong></span>
							<?php
							if ( !empty( $substitute_id ) ) {
								$user_info = get_userdata( $substitute_id );
								?>
								<br><span class="substitute"><?php esc_html_e( 'Substitute', 'course-booking-system' ); ?>: <strong><?php echo esc_html( $user_info->display_name ); ?></strong></span>
								<?php
							}
							?>
						</p>
						<?php
					}
				}

				do_action( 'cbs_single_course_before_availability', $course_id, $date );

				$table = '';
				$booked = array();
				$attendance_count = 0;
				$admin_email = get_option( 'admin_email' );
				$mailto = 'mailto:'.$admin_email.'?bcc=';
				$smsto = '';
				$smstolabel = '';

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$abos = $wpdb->get_results( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d)", array( 'abo_course', $course_id, 'abo_course_2', $course_id, 'abo_course_3', $course_id, 'abo_course_4', $course_id, 'abo_course_5', $course_id, 'abo_course_6', $course_id, 'abo_course_7', $course_id, 'abo_course_8', $course_id, 'abo_course_9', $course_id, 'abo_course_10', $course_id ) ) );
				foreach ( $abos as $abo ) {
					$abo_start = get_the_author_meta( 'abo_start', $abo->user_id );
					$abo_expire = get_the_author_meta( 'abo_expire', $abo->user_id );
					$abo_alternate = get_the_author_meta( 'abo_alternate', $abo->user_id );
					$abo_alternate = explode( ',', $abo_alternate );
					if ( $abo_start <= $date && $abo_expire >= $date && !in_array( $date, $abo_alternate ) ) {
						$attendance_count++;

						$user_info = get_userdata( $abo->user_id );
						$notifications = maybe_unserialize( get_user_meta( $abo->user_id, 'notifications', true ) );
						if ( empty( $notifications ) || in_array( 'email', $notifications ) )
							$mailto .= $user_info->user_email.',';

						if ( empty( $notifications ) || in_array( 'sms', $notifications ) ) :
							$smsto .= !empty( get_user_meta( $abo->user_id, 'billing_phone', true ) ) ? get_user_meta( $abo->user_id, 'billing_phone', true ).',' : '';
							$smstolabel .= !empty( get_user_meta( $abo->user_id, 'billing_phone', true ) ) ? $user_info->first_name.' '.$user_info->last_name.', ' : '';
						endif;

						$description = '<span class="subscription-indication">('.__( 'Subscription', 'course-booking-system' ).')</span>';
						if ( !empty( get_the_author_meta( 'description', $abo->user_id ) ) )
							$description .= ' <span class="description booking-description">('.esc_html( get_the_author_meta( 'description', $abo->user_id ) ).')</span>';

						if ( strtotime( $user_info->user_registered ) > strtotime( $date.' -4 weeks' ) )
							$description .= ' ('.__( 'New customer', 'course-booking-system' ).')';

						$table .= '<tr><td>'.$attendance_count.'</td><td class="subscription"><a href="'.esc_url( get_edit_user_link( $abo->user_id ) ).'">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).'</a> '.wp_kses_post( $description ).'</td>';
							if ( ( strtotime( $date.' '.$course->start ) - $deleting_in_advance * HOUR_IN_SECONDS ) > $current_time ) {
								$table .= '<td><a href="#" class="'.cbs_get_button_classes().' action-abo-delete" title="'.esc_html__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $abo->user_id ).'">×</a></td>';
							} else if ( !$free ) {
								$table .= '<td><a href="#" class="'.cbs_get_button_classes().' action-abo-delete" title="'.esc_html__( 'Cancel', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $abo->user_id ).'">×</a><br><a href="#" class="'.cbs_get_button_classes().' action-abo-delete goodwill" title="'.esc_html__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $abo->user_id ).'" data-goodwill="true">×</a></td>';
							}
						$table .= '</tr>';
					}
				}
				$attendance_abo = $attendance_count;

				foreach ( $bookings as $booking ) {
					$booked[] = $booking->user_id;
					$attendance_count++;

					$user_info = get_userdata( $booking->user_id );
					$notifications = maybe_unserialize( get_user_meta( $booking->user_id, 'notifications', true ) );
					if ( !empty( $user_info->user_email ) && ( empty( $notifications ) || in_array( 'email', $notifications ) ) )
						$mailto .= $user_info->user_email.',';

					if ( empty( $notifications ) || in_array( 'sms', $notifications ) ) :
						$smsto .= !empty( get_user_meta( $booking->user_id, 'billing_phone', true ) ) ? get_user_meta( $booking->user_id, 'billing_phone', true ).',' : '';
						$smstolabel .= !empty( get_user_meta( $booking->user_id, 'billing_phone', true ) ) ? $user_info->first_name.' '.$user_info->last_name.', ' : '';
					endif;

					$table .= '<tr>';
						$table .= '<td>'.$attendance_count.'</td>';

						if ( $price_level_for_lower_course ) {
							if ( $price_level == 5 ) {
								$price_level_card = 5;
							} else if ( $price_level == 4 ) {
								if ( get_the_author_meta( 'card_4', $booking->user_id ) > 0 && get_the_author_meta( 'expire_4', $booking->user_id ) >= $date ) {
									$price_level_card = 4;
								} else if ( get_the_author_meta( 'card_5', $booking->user_id ) > 0 && get_the_author_meta( 'expire_5', $booking->user_id ) >= $date ) {
									$price_level_card = 5;
								} else {
									$price_level_card = 4;
								}
							} else if ( $price_level == 3 ) {
								if ( get_the_author_meta( 'card_3', $booking->user_id ) > 0 && get_the_author_meta( 'expire_3', $booking->user_id ) >= $date ) {
									$price_level_card = 3;
								} else if ( get_the_author_meta( 'card_4', $booking->user_id ) > 0 && get_the_author_meta( 'expire_4', $booking->user_id ) >= $date ) {
									$price_level_card = 4;
								} else if ( get_the_author_meta( 'card_5', $booking->user_id ) > 0 && get_the_author_meta( 'expire_5', $booking->user_id ) >= $date ) {
									$price_level_card = 5;
								} else {
									$price_level_card = 3;
								}
							} else if ( $price_level == 2 ) {
								if ( get_the_author_meta( 'card_2', $booking->user_id ) > 0 && get_the_author_meta( 'expire_2', $booking->user_id ) >= $date ) {
									$price_level_card = 2;
								} else if ( get_the_author_meta( 'card_3', $booking->user_id ) > 0 && get_the_author_meta( 'expire_3', $booking->user_id ) >= $date ) {
									$price_level_card = 3;
								} else if ( get_the_author_meta( 'card_4', $booking->user_id ) > 0 && get_the_author_meta( 'expire_4', $booking->user_id ) >= $date ) {
									$price_level_card = 4;
								} else if ( get_the_author_meta( 'card_5', $booking->user_id ) > 0 && get_the_author_meta( 'expire_5', $booking->user_id ) >= $date ) {
									$price_level_card = 5;
								} else {
									$price_level_card = 2;
								}
							} else if ( $price_level == 1 ) {
								if ( get_the_author_meta( 'card', $booking->user_id ) > 0 && get_the_author_meta( 'expire', $booking->user_id ) >= $date ) {
									$price_level_card = 1;
								} else if ( get_the_author_meta( 'card_2', $booking->user_id ) > 0 && get_the_author_meta( 'expire_2', $booking->user_id ) >= $date ) {
									$price_level_card = 2;
								} else if ( get_the_author_meta( 'card_3', $booking->user_id ) > 0 && get_the_author_meta( 'expire_3', $booking->user_id ) >= $date ) {
									$price_level_card = 3;
								} else if ( get_the_author_meta( 'card_4', $booking->user_id ) > 0 && get_the_author_meta( 'expire_4', $booking->user_id ) >= $date ) {
									$price_level_card = 4;
								} else if ( get_the_author_meta( 'card_5', $booking->user_id ) > 0 && get_the_author_meta( 'expire_5', $booking->user_id ) >= $date ) {
									$price_level_card = 5;
								} else {
									$price_level_card = 1;
								}
							}
						}

						$description = '';
						if ( !empty( get_the_author_meta( 'description', $booking->user_id ) ) )
							$description = ' <span class="description booking-description">('.esc_html( get_the_author_meta( 'description', $booking->user_id ) ).')</span>';

						if ( !empty( $user_info->user_registered ) && strtotime( $user_info->user_registered ) > strtotime( $date.' -7 days' ) )
							$description .= ' ('.__( 'New customer', 'course-booking-system' ).')';

						if ( $price_level_for_lower_course && $price_level != $price_level_card && !$free )
							$description .= ' ('.cbs_get_price_level_name( $price_level_card ).')';

						$abo_start = get_the_author_meta( 'abo_start', $booking->user_id );
						$abo_expire = get_the_author_meta( 'abo_expire', $booking->user_id );
						if ( $abo_start <= $date && $abo_expire >= $date && !$free )
							$description .= ' <span class="booking-subscription-indication subscription-indication">('.__( 'Subscription', 'course-booking-system' ).')</span>';

						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$logs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_logs WHERE user_id = %d ORDER BY log_id DESC LIMIT %d", array( $booking->user_id, 2 ) ) );
						if ( count( $logs ) > 0 ) {
							foreach ( $logs as $log ) {
								if ( substr( $log->action, 0, 8 ) == 'referral' )
									$description .= ' <span class="referral">('.__( 'Referral', 'course-booking-system' ).')</span>';
							}
						}

						if ( $user_info )
							$table .= '<td><a href="'.esc_url( get_edit_user_link( $booking->user_id ) ).'"><span class="first-name">'.esc_html( $user_info->first_name ).'</span> <span class="last-name">'.esc_html( $user_info->last_name ).'</span></a>'.wp_kses_post( $description ).'</td>';
						else
							$table .= '<td>'.esc_html__( 'Deleted user', 'course-booking-system' ).'</td>';

						if ( ( strtotime( $date.' '.$course->start ) - $deleting_in_advance * HOUR_IN_SECONDS ) > $current_time ) {
							$table .= '<td><a href="#" class="'.cbs_get_button_classes().' action-booking-delete" title="'.esc_html__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $booking->user_id ).'" data-booking="'.esc_attr( $booking->booking_id ).'">×</a></td>';
						} else if ( !$free ) {
							$table .= '<td><a href="#" class="'.cbs_get_button_classes().' action-booking-delete" title="'.esc_html__( 'Cancel', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $booking->user_id ).'" data-booking="'.esc_attr( $booking->booking_id ).'">×</a><br><a href="#" class="'.cbs_get_button_classes().' action-booking-delete goodwill" title="'.esc_html__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $booking->user_id ).'" data-booking="'.esc_attr( $booking->booking_id ).'" data-goodwill="true">×</a></td>';
						}
					$table .= '</tr>';
				}

				$attendance = !empty( cbs_get_attendance( $course_id, $date ) ) ? cbs_get_attendance( $course_id, $date ) : get_post_meta( $post_id, 'attendance', true );
				for ( $k = 1; $k <= ( intval( $attendance ) - intval( $attendance_count ) ); $k++ )
					$table .= '<tr><td>'.( $k + $attendance_count ).'</td><td><input type="text" class="livesearch-input" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"></td><td></td></tr>';

				$queue = array();
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$waitlists = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_waitlists WHERE course_id = %d AND date = %s", array( $course_id, $date ) ) );
				foreach ( $waitlists as $waitlist )
					$queue[] = $waitlist->user_id;

				if ( ( $show_availability || in_array( reset( $current_user->roles ), $roles ) ) && !( $date >= $holiday_start && $date <= $holiday_end ) && !( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) && !cbs_is_holiday( gmdate( 'd', $i ), gmdate( 'm', $i ), gmdate( 'Y', $i ) ) ) :

					if ( $attendance_count >= $attendance )
						$color = 'red';
					elseif ( $attendance_count > $attendance / 2 )
						$color = 'yellow';
					else
						$color = 'green';
					?>
					<p class="availability">
						<?php if ( in_array( reset( $current_user->roles ), $roles ) ) : ?>
							<label for="action-attendance-<?php echo esc_attr( $date ); ?>"><?php esc_html_e( 'Participants:', 'course-booking-system' ); ?></label>
							<a href="#" title="<?php esc_html_e( 'Decrease the number of participants by 1 for this day only.', 'course-booking-system' ); ?>" class="<?php echo esc_attr( cbs_get_button_classes() ); ?> action-attendance-quantity">-</a>
							<input type="number" value="<?php echo esc_attr( $attendance ); ?>" size="2" maxlength="2" id="action-attendance-<?php echo esc_attr( $date ); ?>" class="action-attendance" data-id="<?php echo esc_attr( $course_id ); ?>" data-date="<?php echo esc_attr( $date ); ?>" data-user="<?php echo esc_attr( $user_id ); ?>">
							<a href="#" title="<?php esc_html_e( 'Increase the number of participants by 1 for this day only.', 'course-booking-system' ); ?>" class="<?php echo esc_attr( cbs_get_button_classes() ); ?> action-attendance-quantity" tabindex="0">+</a>
						<?php endif; ?>

						<br>

						<?php esc_html_e( 'Availability:', 'course-booking-system' ); ?>
						<?php if ( ( intval( $attendance ) - intval( $attendance_count ) ) > 5 ) : ?>
							<strong class="<?php echo esc_attr( $color ); ?>"><?php echo sprintf( esc_html__( 'more than 5', 'course-booking-system' ), ( intval( $attendance ) - intval( $attendance_count ) ) ); ?></strong>
						<?php else : ?>
							<strong class="<?php echo esc_attr( $color ); ?>"><?php echo ( intval( $attendance ) - intval( $attendance_count ) ); ?></strong>
						<?php endif; ?>
					</p>

					<div class="progress-wrapper <?php echo esc_attr( $color ); ?>">
						<progress value="<?php echo esc_attr( $attendance_count ); ?>" max="<?php echo esc_attr( $attendance ); ?>"></progress>
					</div>
					<?php
				endif;

				do_action( 'cbs_single_course_after_availability', $course_id, $date );

				if ( is_user_logged_in() && $price_level == 5 ) {
					$card = get_the_author_meta( 'card_5', $user_id );
					$expire = get_the_author_meta( 'expire_5', $user_id );
					$card_level_name = cbs_get_price_level_name( 5 );

					$flat = get_the_author_meta( 'flat_5', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire_5', $user_id );
				} else if ( is_user_logged_in() && $price_level == 4 ) {
					$card = get_the_author_meta( 'card_4', $user_id );
					$expire = get_the_author_meta( 'expire_4', $user_id );
					$card_level_name = cbs_get_price_level_name( 4 );

					if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_5', $user_id );
						$expire = get_the_author_meta( 'expire_5', $user_id );
						$card_level_name = cbs_get_price_level_name( 5 );
					}

					$flat = get_the_author_meta( 'flat_4', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire_4', $user_id );
				} else if ( is_user_logged_in() && $price_level == 3 ) {
					$card = get_the_author_meta( 'card_3', $user_id );
					$expire = get_the_author_meta( 'expire_3', $user_id );
					$card_level_name = cbs_get_price_level_name( 3 );

					if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_4', $user_id );
						$expire = get_the_author_meta( 'expire_4', $user_id );
						$card_level_name = cbs_get_price_level_name( 4 );
					} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_5', $user_id );
						$expire = get_the_author_meta( 'expire_5', $user_id );
						$card_level_name = cbs_get_price_level_name( 5 );
					}

					$flat = get_the_author_meta( 'flat_3', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire_3', $user_id );
				} else if ( is_user_logged_in() && $price_level == 2 ) {
					$card = get_the_author_meta( 'card_2', $user_id );
					$expire = get_the_author_meta( 'expire_2', $user_id );
					$card_level_name = cbs_get_price_level_name( 2 );

					if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_3', $user_id );
						$expire = get_the_author_meta( 'expire_3', $user_id );
						$card_level_name = cbs_get_price_level_name( 3 );
					} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_4', $user_id );
						$expire = get_the_author_meta( 'expire_4', $user_id );
						$card_level_name = cbs_get_price_level_name( 4 );
					} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_5', $user_id );
						$expire = get_the_author_meta( 'expire_5', $user_id );
						$card_level_name = cbs_get_price_level_name( 5 );
					}

					$flat = get_the_author_meta( 'flat_2', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire_2', $user_id );
				} else if ( is_user_logged_in() ) {
					$card = get_the_author_meta( 'card', $user_id );
					$expire = get_the_author_meta( 'expire', $user_id );
					$card_level_name = cbs_get_price_level_name( 1 );

					if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_2', $user_id );
						$expire = get_the_author_meta( 'expire_2', $user_id );
						$card_level_name = cbs_get_price_level_name( 2 );
					} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_3', $user_id );
						$expire = get_the_author_meta( 'expire_3', $user_id );
						$card_level_name = cbs_get_price_level_name( 3 );
					} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_4', $user_id );
						$expire = get_the_author_meta( 'expire_4', $user_id );
						$card_level_name = cbs_get_price_level_name( 4 );
					} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
						$card = get_the_author_meta( 'card_5', $user_id );
						$expire = get_the_author_meta( 'expire_5', $user_id );
						$card_level_name = cbs_get_price_level_name( 5 );
					}

					$flat = get_the_author_meta( 'flat', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire', $user_id );
				}

				do_action( 'cbs_single_course_before_booking_options', $course_id, $date, $booked );

				$timetable_custom_url = get_post_meta( $course->post_id, 'timetable_custom_url', true );
				if ( $current_time > strtotime( $date.' '.$course->start.' +15 minutes' ) ) { ?>
					<p class="course-past"><em><?php esc_html_e( 'The course is in the past and can no longer be booked.', 'course-booking-system' ); ?></em></p>
				<?php } else if ( !empty( $timetable_custom_url ) ) { ?>
					<a href="<?php echo esc_url( $timetable_custom_url ); ?>" target="_blank" class="<?php echo esc_attr( cbs_get_button_classes() ); ?> external"><?php esc_html_e( 'Book course', 'course-booking-system' ); ?></a>
				<?php } else if ( ( $date >= $holiday_start && $date <= $holiday_end ) || ( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) ) { ?>
					<p><em><?php echo esc_html( $holiday_description ); ?></em></p>
				<?php } else if ( $substitute_id == 99999 || ( $course->user_id == 99999 && empty( $substitute_id ) ) || ( $course->user_id == -1 && empty( $substitute_id ) ) || ( empty( $course->user_id ) && empty( $substitute_id ) ) ) { ?>
					<p class="course-cancelled"><em><?php esc_html_e( 'Course is cancelled', 'course-booking-system' ); ?>.</em></p>
				<?php } else if ( cbs_is_holiday( gmdate('d', $i), gmdate('m', $i), gmdate('Y', $i) ) ) { ?>
					<p><em><?php esc_html_e( 'Holiday. Course does not take place.', 'course-booking-system' ); ?></em></p>
				<?php } else if ( $attendance == 0 ) { ?>
					<p><em><?php esc_html_e( 'This course has no maximum number of participants.', 'course-booking-system' ); ?></em></p>
				<?php } else if ( is_user_logged_in() && $attendance_count < $attendance && ( ( $card > 0 && $expire >= $date ) || ( $flat && $flat_expire >= $date ) || $free || !empty( $abos ) ) ) { ?>
					<a href="#" class="<?php echo esc_attr( cbs_get_button_classes() ); ?> action-booking" data-id="<?php echo esc_attr( $course_id ); ?>" data-date="<?php echo esc_attr( $date ); ?>" data-user="<?php echo esc_attr( $user_id ); ?>" <?php echo in_array( $user_id, $booked ) ? 'data-confirm="'.esc_attr__( 'You have already booked this course.', 'course-booking-system' ).' '.esc_attr__( 'Book again?', 'course-booking-system' ).'"' : ''; ?>><?php esc_html_e( 'Book course', 'course-booking-system' ); ?></a>
					<p><small>
						<?php
						if ( $free ) {
							esc_html_e( 'This course is free of charge', 'course-booking-system' );
						} else if ( $flat && $flat_expire >= $date ) {
							esc_html_e( 'You have a flatrate for this course', 'course-booking-system' );
						} else {
							// translators: %s is the left amount on card
							echo sprintf( esc_html__( '%s left on card', 'course-booking-system' ), esc_html( $card ) );
							?>
							(<?php echo esc_html( $card_level_name ); ?>)
							<?php
						}
						?>
					</small></p>
				<?php } else if ( is_user_logged_in() && in_array( $user_id, $queue ) && $attendance_count >= $attendance ) { ?>
					<p><?php esc_html_e( 'You are entered in the waiting list for this course.', 'course-booking-system' ); ?><br><a href="<?php echo esc_url( get_permalink( get_option( 'woocommerce_myaccount_page_id' ) ) ); ?>"><?php esc_html_e( 'Go to your waiting lists', 'course-booking-system' ); ?></a></p>
				<?php } else if ( is_user_logged_in() && $attendance_count >= $attendance && ( ( $card > 0 && $expire >= $date ) || ( $flat && $flat_expire >= $date ) || $free ) && !in_array( $user_id, $booked ) ) { ?>
					<p class="waitlist"><?php esc_html_e( 'Unfortunately, this course has already reached the maximum number of participants. If you are still interested in this course, you can sign up for the waiting list. You will then be informed by email as soon as a place is available.', 'course-booking-system' ); ?></p>
					<a href="#" class="<?php echo esc_attr( cbs_get_button_classes() ); ?> action-waitlist" data-id="<?php echo esc_attr( $course_id ); ?>" data-date="<?php echo esc_attr( $date ); ?>" data-user="<?php echo esc_attr( $user_id ); ?>"><?php esc_html_e( 'Waiting list', 'course-booking-system' ); ?></a>
				<?php } else if ( is_user_logged_in() && !in_array( $user_id, $booked ) && !$free ) { ?>
					<p><?php esc_html_e( 'Unfortunately you do not have a valid card. Please buy a new card in our online shop.', 'course-booking-system' ); ?></p>
					<?php
					$url = add_query_arg(
						array(
							'price-level' => $price_level,
							'last-course-visited' => urlencode( add_query_arg( 'course_id', $course_id, get_permalink( $post_id ) ) ),
							'nonce' => wp_create_nonce( 'cbs-single-course-nonce' ),
						),
						get_permalink( wc_get_page_id( 'shop' ) )
					);
					?>
					<a href="<?php echo esc_url( $url ); ?>" class="<?php echo esc_attr( cbs_get_button_classes() ); ?> shop-button"><?php esc_html_e( 'Shop', 'course-booking-system' ); ?></a>
				<?php } else if ( !in_array( $user_id, $booked ) || !is_user_logged_in() ) { ?>
					<p><?php esc_html_e( 'You have to log into your account to book the course or to be able to register on the waiting list.', 'course-booking-system' ); ?></p>
					<a href="<?php echo esc_url( get_permalink( get_option( 'woocommerce_myaccount_page_id' ) ).'?message=login&redirect_to='.urlencode( add_query_arg( 'course_id', $course_id, get_permalink( $post_id ) ) ) ); ?>" class="<?php echo esc_attr( cbs_get_button_classes() ); ?>"><?php esc_html_e( 'Login', 'course-booking-system' ); ?></a>
				<?php }

				do_action( 'cbs_single_course_after_booking_options', $course_id, $date, $booked );

				$abo_start = '';
				$abo_expire = '';
				$abo_alternate = array();
				foreach ( $abos AS $abo ) {
					if ( $abo->user_id != $user_id )
						continue;

					$abo_start = get_the_author_meta( 'abo_start', $abo->user_id );
					$abo_expire = get_the_author_meta( 'abo_expire', $abo->user_id );
					$abo_alternate = get_the_author_meta( 'abo_alternate', $abo->user_id );
					$abo_alternate = explode( ',', $abo_alternate );
				}

				if ( ( in_array( $user_id, $booked ) || ( $abo_start <= $date && $abo_expire >= $date && !in_array( $date, $abo_alternate ) ) ) && is_user_logged_in() ) {
					if ( !empty( $invitation_link ) && $course->day == gmdate( 'N' ) && ( $current_time + 25 * MINUTE_IN_SECONDS ) >= strtotime( $date.' '.$course->start ) && $current_time < strtotime( $date.' '.$course->end ) ) {
						?>
						<p><?php esc_html_e( 'Your course starts right away. Click on the following link and take part now:', 'course-booking-system' ); ?> <a href="<?php echo esc_url( $invitation_link ); ?>" target="_blank"><?php esc_html_e( 'Take part now', 'course-booking-system' ) ?></a>
						<?php
					} else {
						?>
						<p><?php esc_html_e( 'You have already booked this course.', 'course-booking-system' ); ?><br><a href="<?php echo esc_url( get_permalink( get_option( 'woocommerce_myaccount_page_id' ) ) ); ?>"><?php esc_html_e( 'Go to your bookings', 'course-booking-system' ); ?></a></p>
						<?php
					}
				}

				if ( is_user_logged_in() && ( current_user_can( 'administrator' ) || current_user_can( 'shop_manager' ) || current_user_can( 'editor' ) || current_user_can( 'author' ) || get_current_user_id() == $course->user_id || ( !empty( $substitute_id ) && get_current_user_id() == $substitute_id ) ) && !( $date >= $holiday_start && $date <= $holiday_end ) && !( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) && !cbs_is_holiday( gmdate( 'd', $i ), gmdate( 'm', $i ), gmdate( 'Y', $i ) ) ) {
					?>
					<h4 class="bookings-headline"><?php esc_html_e( 'Bookings', 'course-booking-system' ); ?></h4>
					<table class="bookings-table">
						<tbody>
							<tr>
								<th></th>
								<th><?php esc_html_e( 'Name', 'course-booking-system' ); ?></th>
								<th></th>
							</tr>
							<?php
							$allowed_html = cbs_bookings_table_filter();
							echo wp_kses( $table, $allowed_html );
							?>
						</tbody>
					</table>
					<?php do_action( 'cbs_after_bookings_table', $course->id, gmdate( 'Y-m-d', $i ) ); ?>

					<p class="email"><a href="<?php echo esc_url( add_query_arg( 'subject', __( 'Information about the course', 'course-booking-system' ).' '.get_the_title( $post_id ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( 'l', $weekday ).', '.date_i18n( $date_format, $i ).', '.wp_strip_all_tags( cbs_get_time_formatted( $course->start, $course->end ) ), substr( $mailto, 0, -1 ) ) ); ?>"><?php esc_html_e( 'Email to all participants', 'course-booking-system' ); ?></a></p>

					<?php
					if ( get_option( 'course_booking_system_sms' ) ) :
						?>
						<form method="POST" action="cbs_sms" class="sms" accept-charset="utf-8">
							<input type="hidden" name="to" value="<?php echo esc_attr( substr( $smsto, 0, -1 ) ); ?>">
							<p>
								<label for="message"><?php esc_html_e( 'SMS (max. 999 characters) to these participants:', 'course-booking-system' ); ?><br><small><?php echo esc_html( substr( $smstolabel, 0, -2 ) ); ?></small></label>
								<textarea maxlength="999" name="message" id="message"><?php echo esc_textarea( __( 'Information about the course', 'course-booking-system' ).' '.get_the_title( $post_id ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( 'l', $weekday ).', '.date_i18n( $date_format, $i ).', '.wp_strip_all_tags( cbs_get_time_formatted( $course->start, $course->end ) ) ); ?></textarea>
							</p>
							<input type="submit" value="<?php esc_html_e( 'Send SMS', 'course-booking-system' ); ?>" class="<?php echo esc_attr( cbs_get_button_classes() ); ?>">
						</form>
					<?php endif; ?>

					<?php $note = cbs_get_note( $course_id, $date ); ?>
					<form method="POST" action="cbs_note" class="note" accept-charset="utf-8">
						<p>
							<label for="note_<?php echo intval( $i ); ?>"><?php esc_html_e( 'Note', 'course-booking-system' ); ?></label>
							<textarea id="note_<?php echo intval( $i ); ?>" name="note_<?php echo intval( $i ); ?>" onchange="cbs_note( <?php echo esc_js( $course_id ); ?>, '<?php echo esc_js( $date ); ?>', this.value );"><?php echo !empty( $note ) ? esc_html( $note ) : ''; ?></textarea>
						</p>
					</form>

					<?php if ( count( $waitlists ) > 0 || $attendance_count >= $attendance ) { ?>
						<h4 class="waitlist-headline"><?php esc_html_e( 'Waiting list', 'course-booking-system' ); ?></h4>
						<table class="waitlist-table">
							<tbody>
								<tr>
									<th></th>
									<th><?php esc_html_e( 'Name', 'course-booking-system' ); ?></th>
									<th></th>
								</tr>
								<?php
								$waitlist_count = 1;
								$mailto = 'mailto:'.$admin_email.'?bcc=';

								foreach ( $waitlists as $waitlist ) {
									$user_info = get_userdata( $waitlist->user_id );
									if ( !empty( $user_info->user_email ) )
										$mailto .= $user_info->user_email.',';

									echo '<tr><td>'.intval( $waitlist_count ).'</td><td><a href="'.esc_url( get_edit_user_link( $waitlist->user_id ) ).'">'.( $user_info ? esc_html( $user_info->first_name.' '.$user_info->last_name ) : esc_html__( 'Deleted user', 'course-booking-system' ) ).'</a></td><td><a href="#" class="'.esc_attr( cbs_get_button_classes() ).' action-waitlist-delete" title="'.esc_attr__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $waitlist->user_id ).'">×</a></td></tr>';
									$waitlist_count++;
								}
								?>
								<tr><td><?php echo intval( $waitlist_count ); ?></td><td><input type="text" class="livesearch-input-waitlist" data-id="<?php echo esc_attr( $course_id ); ?>" data-date="<?php echo esc_attr( $date ); ?>" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"></td><td></td></tr>
							</tbody>
						</table>
						<p class="email"><a href="<?php echo esc_url( add_query_arg( 'subject', __( 'Information about the course', 'course-booking-system' ).' '.get_the_title( $post_id ).' '.__( 'on', 'course-booking-system' ).' '.date_i18n( 'l', $weekday ).', '.date_i18n( $date_format, $i ).', '.wp_strip_all_tags( cbs_get_time_formatted( $course->start, $course->end ) ), substr( $mailto, 0, -1 ) ) ); ?>"><?php esc_html_e( 'Email to all on the waiting list', 'course-booking-system' ); ?></a></p>
						<?php
					}

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$cancellations = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_cancellations WHERE course_id = %d AND date = %s", array( $course_id, $date ) ) );
					if ( count( $cancellations ) > 0 ) { ?>
						<h4 class="cancellations-headline"><?php esc_html_e( 'Cancellations', 'course-booking-system' ); ?></h4>
						<table class="cancellations-table">
							<tbody>
								<tr>
									<th></th>
									<th><?php esc_html_e( 'Name', 'course-booking-system' ); ?></th>
									<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
								</tr>
								<?php
								$cancellation_count = 1;
								foreach ( $cancellations as $cancellation ) {
									$user_info = get_userdata( $cancellation->user_id );
									echo '<tr><td>'.intval( $cancellation_count ).'</td><td>';
									if ( $user_info )
										echo '<a href="'.esc_url( get_edit_user_link( $cancellation->user_id ) ).'">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).'</a>';
									else
										esc_html_e( 'Deleted user', 'course-booking-system' );
									echo '</td><td><small>'.esc_html( wp_date( $date_format.' '.$time_format, strtotime( $cancellation->timestamp ) ) ).'</small></td></tr>';
									$cancellation_count++;
								}
								?>
							</tbody>
						</table>
						<?php
					}
				}
			echo '</div>';
		}

		if ( $booking_in_advance == 1 )
			break;
	}

	if ( $course->day != 99 && $booking_in_advance > 1 )
		echo '</div>';
endforeach;

do_action( 'cbs_after_single_course', $course_id );
