<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

global $wpdb;

// Options
$date_format = get_option( 'date_format' );
$time_format = get_option( 'time_format' );

$booking_in_advance           = get_option( 'course_booking_system_booking_in_advance' );
$show_availability            = get_option( 'course_booking_system_show_availability' );
$price_level_for_lower_course = get_option( 'course_booking_system_price_level_for_lower_course' );

$holiday_start       = get_option( 'course_booking_system_holiday_start' );
$holiday_end         = get_option( 'course_booking_system_holiday_end' );
$holiday_start_2     = get_option( 'course_booking_system_holiday_start_2' );
$holiday_end_2       = get_option( 'course_booking_system_holiday_end_2' );
$holiday_description = get_option( 'course_booking_system_holiday_description' );

// Variables
$attendance_all = 0;

$roles = cbs_get_roles();
$current_user = wp_get_current_user();

// phpcs:ignore WordPress.Security.NonceVerification
$day = isset( $_GET['weekday'] ) ? intval( $_GET['weekday'] ) : 0;

// phpcs:ignore WordPress.Security.NonceVerification
$date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : gmdate( 'Y-m-d', strtotime( 'Sunday +'.$day.' days' ) );
?>

<div class="container section-inner">
	<?php
	do_action( 'cbs_before_archive_course', $day, $date );

	$date_visual = cbs_get_weekday( $day, $date ).', '.date_i18n( $date_format, strtotime( $date ) );

	if ( $day == 99 ) :
		$select_dates = array( $date );
		$date_visual = date_i18n( $date_format, strtotime( $date ) );
	elseif ( is_user_logged_in() && ( in_array( reset( $current_user->roles ), $roles ) ) ) :

		$select_dates = array( gmdate( $date, strtotime( 'Sunday +'.$day.' days' ) ) );

		for ( $i = 1; $i <= $booking_in_advance; $i++ )
			$select_dates[] = gmdate( 'Y-m-d', strtotime( $date.'-'.$i.' weeks' ) );
		?>
		<form method="GET" action="/course/">
			<input type="hidden" name="weekday" id="weekday" value="<?php echo esc_attr( $day ); ?>">
			<p>
				<label for="date"><?php esc_html_e( 'Date', 'course-booking-system' ); ?></label>
				<select name="date" id="date">
					<?php foreach ( $select_dates as $select_date ) : ?>
						<option value="<?php echo esc_attr( $select_date ); ?>" <?php echo $select_date == $date ? 'selected="selected"' : ''; ?>><?php echo esc_html( date_i18n( $date_format, strtotime( $select_date ) ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<input type="submit" value="<?php esc_html_e( 'Choose date', 'course-booking-system' ); ?>">
		</form>
	<?php endif; ?>

	<?php // translators: %s is the date in a visual format ?>
	<p><?php echo sprintf( esc_html__( 'Here you see an overview with the current load for all courses on %s. For more information and options please click the button below the course.', 'course-booking-system' ), '<strong>'.esc_html( $date_visual ).'</strong>' ); ?></p>

	<div id="ajax"></div>
	<div id="ajax-loader" class="loader"><div></div><div></div><div></div></div>

	<div class="cbs-weekday-grid">
		<?php
		$courses = cbs_get_courses( array(
			'day' => $day,
			'date' => $date
		) );

		foreach ( $courses as $course ) :
			$attendance      = get_post_meta( $course->post_id, 'attendance', true );
			$free            = get_post_meta( $course->post_id, 'free', true );
			$price_level     = get_post_meta( $course->post_id, 'price_level', true );
			$invitation_link = get_post_meta( $course->post_id, 'invitation_link', true );
			?>
			<div class="cbs-weekday-course course post-<?php echo esc_attr( $course->post_id ); ?> course-<?php echo esc_attr( $course->id ); ?>">
				<h2><a href="<?php echo esc_url( add_query_arg( 'course_id', $course->id, get_permalink( $course->post_id ) ) ); ?>"><?php echo esc_html( get_the_title( $course->post_id ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?></a></h2>

				<h3><?php echo $free ? esc_html__( 'Free', 'course-booking-system' ) : esc_html( cbs_get_price_level_name( $price_level ) ); ?></h3>

				<p class="event-user vcard">
					<?php echo get_avatar( $course->user_id, 'thumbnail', '', esc_html__( 'Trainer', 'course-booking-system' ) ); ?>
					<?php
					$substitute_id = cbs_get_substitute_id( $course->id, $date );
					if ( ( $date >= $holiday_start && $date <= $holiday_end ) || ( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) ) {
						echo esc_html( $holiday_description );
					} else if ( $substitute_id == 99999 ) {
						esc_html_e( 'Course is cancelled', 'course-booking-system' );
					} else {
						$user_info = get_userdata( $course->user_id );
						?>

						<span class="trainer <?php echo !empty( $substitute_id ) ? 'trainer-has-substitute' : ''; ?>">
							<?php esc_html_e( 'Trainer', 'course-booking-system' ); ?>: <strong><?php echo esc_html( $user_info->display_name ); ?></strong>
						</span>

						<?php
						if ( !empty( $substitute_id ) ) {
							$user_info = get_userdata( $substitute_id );
							?>
							<br><span class="substitute"><?php esc_html_e( 'Substitute', 'course-booking-system' ); ?>: <strong><?php echo esc_html( $user_info->display_name ); ?></strong></span>
							<?php
						}
					}
					?>
				</p>

				<?php
				$table = '';
				$attendance_count = 0;
				$admin_email = get_option( 'admin_email' );
				$mailto = 'mailto:'.$admin_email.'?bcc=';

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$abos = $wpdb->get_results( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d)", array( 'abo_course', $course->id, 'abo_course_2', $course->id, 'abo_course_3', $course->id ) ) );
				foreach ( $abos as $abo ) :
					$abo_start = get_the_author_meta( 'abo_start', $abo->user_id );
					$abo_expire = get_the_author_meta( 'abo_expire', $abo->user_id );
					$abo_alternate = get_the_author_meta( 'abo_alternate', $abo->user_id );
					$abo_alternate = explode( ',', $abo_alternate );
					if ( $abo_start <= $date && $abo_expire >= $date && !in_array( $date, $abo_alternate ) ) {
						$attendance_count++;

						$user_info = get_userdata( $abo->user_id );
						$mailto   .= $user_info->user_email.',';

						$description = '<span class="subscription-indication">('.__( 'Subscription', 'course-booking-system' ).')</span>';
						if ( !empty( get_the_author_meta( 'description', $abo->user_id ) ) )
							$description .= ' <span class="description booking-description">('.esc_html( get_the_author_meta( 'description', $abo->user_id ) ).')</span>';

						if ( strtotime( $user_info->user_registered ) > strtotime( $date.' -4 weeks' ) )
							$description .= ' ('.__( 'New customer', 'course-booking-system' ).')';

						$customer_orders = array();
						if ( array_key_exists( 'wc-paid', wc_get_order_statuses() ) ) {
							$customer_orders = wc_get_orders( array(
								'customer_id' => $abo->user_id,
								'status' => array( 'wc-on-hold', 'wc-processing', 'wc-completed' ),
								'numberposts' => 1
							) );
						}
						if ( count( $customer_orders ) > 0 )
							$description .= ' <span class="unpaid subscription-unpaid">(<a href="'.site_url().'/wp-admin/edit.php?post_status=all&post_type=shop_order&_customer_user='.$abo->user_id.'">'.__( 'Not paid', 'course-booking-system' ).'</a>)</span>';

						$table .= '<tr><td>'.$attendance_count.'</td><td class="subscription"><a href="'.esc_url( get_edit_user_link( $abo->user_id ) ).'">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).'</a> '.wp_kses_post( $description ).'</td><td><a href="#" class="'.cbs_get_button_classes().' action-abo-delete" title="'.esc_attr__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course->id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $abo->user_id ).'">×</a></td></tr>';
					}
				endforeach;
				$attendance_abo = $attendance_count;

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_bookings WHERE course_id = %d AND date = %s", array( $course->id, $date ) ) );
				foreach ( $bookings as $booking ) :
					$attendance_count++;

					$user_info = get_userdata( $booking->user_id );
					if ( !empty( $user_info->user_email ) )
						$mailto .= $user_info->user_email.',';

					$table .= '<tr>';
						$table .= '<td>'.intval( $attendance_count ).'</td>';

						if ( $price_level_for_lower_course ) {
							if ( $price_level == 4 ) {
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

						if ( $price_level_for_lower_course && $price_level != $price_level_card )
							$description .= ' ('.cbs_get_price_level_name( $price_level_card ).')';

						$abo_start = get_the_author_meta( 'abo_start', $booking->user_id );
						$abo_expire = get_the_author_meta( 'abo_expire', $booking->user_id );
						if ( $abo_start <= $date && $abo_expire >= $date )
							$description .= ' <span class="booking-subscription-indication subscription-indication">('.__( 'Subscription', 'course-booking-system' ).')</span>';

						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$logs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_logs WHERE user_id = %d ORDER BY log_id DESC LIMIT %d", array( $booking->user_id, 2 ) ) );
						if ( count( $logs ) > 0 ) {
							foreach ( $logs as $log ) {
								if ( $log->action == 'referral' )
									$description .= ' <span class="referral">('.__( 'Referral', 'course-booking-system' ).')</span>';
							}
						}

						$customer_orders = array();
						if ( array_key_exists( 'wc-paid', wc_get_order_statuses() ) ) {
							$customer_orders = wc_get_orders( array(
								'customer_id' => $booking->user_id,
								'status' => array( 'wc-on-hold', 'wc-processing', 'wc-completed' ),
								'numberposts' => 1
							) );
						}

						if ( count( $customer_orders ) > 0 )
							$description .= ' <span class="unpaid booking-unpaid">(<a href="'.esc_url( site_url() ).'/wp-admin/edit.php?post_status=all&post_type=shop_order&_customer_user='.esc_attr( $booking->user_id ).'">'.__( 'Not paid', 'course-booking-system' ).'</a>)</span>';

						if ( $user_info )
							$table .= '<td class="booking"><a href="'.esc_url( get_edit_user_link( $booking->user_id ) ).'"><span class="first-name">'.esc_html( $user_info->first_name ).'</span> <span class="last-name">'.esc_html( $user_info->last_name ).'</span></a>'.wp_kses_post( $description ).'</td>';
						else
							$table .= '<td class="booking">'.esc_html__( 'Deleted user', 'course-booking-system' ).'</td>';

						$table .= '<td><a href="#" class="'.cbs_get_button_classes().' action-booking-delete" title="'.esc_attr__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course->id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $booking->user_id ).'" data-booking="'.esc_attr( $booking->booking_id ).'">×</a></td>';
					$table .= '</tr>';
				endforeach;
				$attendance_this = $attendance_count;
				$attendance_all = $attendance_all + $attendance_count;

				for ( $k = 1; $k <= ( intval( $attendance ) - intval( $attendance_count ) ); $k++ )
					$table .= '<tr><td>'.( $k + $attendance_count ).'</td><td><input type="text" class="livesearch-input" data-id="'.esc_attr( $course->id ).'" data-date="'.esc_attr( $date ).'" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"></td><td></td></tr>';

				if ( ( $show_availability || in_array( reset( $current_user->roles ), $roles ) ) && !( $date >= $holiday_start && $date <= $holiday_end ) && !( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) && !cbs_is_holiday( gmdate( 'd', strtotime($date) ), gmdate( 'm', strtotime($date) ), gmdate( 'Y', strtotime($date) ) ) ) :
					if ( $attendance_count == $attendance ) {
						echo '<p class="availability">'.esc_html__( 'Availability:', 'course-booking-system' ).' <strong class="red">'.( intval( $attendance ) - intval( $attendance_count ) ).'</strong></p>';
						echo '<div class="progress-wrapper red"><progress value="'.esc_attr( $attendance_count ).'" max="'.esc_attr( $attendance ).'"></progress></div>';
					} else if ( $attendance_count > $attendance / 2 ) {
						echo '<p class="availability">'.esc_html__( 'Availability:', 'course-booking-system' ).' <strong class="yellow">'.( intval( $attendance ) - intval( $attendance_count ) ).'</strong></p>';
						echo '<div class="progress-wrapper yellow"><progress value="'.esc_attr( $attendance_count ).'" max="'.esc_attr( $attendance ).'"></progress></div>';
					} else {
						if ( ( intval( $attendance ) - intval( $attendance_count ) ) > 5 ) {
							echo '<p class="availability">'.esc_html__( 'Availability:', 'course-booking-system' ).' <strong class="amount">'.sprintf( esc_html__( 'more than 5', 'course-booking-system' ), ( intval( $attendance ) - intval( $attendance_count ) ) ).'</strong></p>';
						} else {
							echo '<p class="availability">'.esc_html__( 'Availability:', 'course-booking-system' ).' <strong class="amount">'.( intval( $attendance ) - intval( $attendance_count ) ).'</strong></p>';
						}
						echo '<div class="progress-wrapper"><progress value="'.esc_attr( $attendance_count ).'" max="'.esc_attr( $attendance ).'"></progress></div>';
					}
				endif;

				$permalink = add_query_arg( 'course_id', $course->id, get_permalink( $course->post_id ) );
				$timetable_custom_url = get_post_meta( $course->post_id, 'timetable_custom_url', true );
				if ( !empty( $timetable_custom_url ) )
					$permalink = $timetable_custom_url;
				?>

				<a href="<?php echo esc_url( $permalink ); ?>" class="<?php echo esc_attr( cbs_get_button_classes() ); ?>"><?php esc_html_e( 'Go to course', 'course-booking-system' ); ?></a>

				<?php if ( is_user_logged_in() && ( in_array( reset( $current_user->roles ), $roles ) || get_current_user_id() == $course->user_id || ( !empty( $substitute_id ) && get_current_user_id() == $substitute_id ) ) && !( $date >= $holiday_start && $date <= $holiday_end ) && !( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) && !cbs_is_holiday( gmdate( 'd', strtotime($date) ), gmdate( 'm', strtotime($date) ), gmdate( 'Y', strtotime($date) ) ) ) : ?>
					<h3 class="bookings-headline"><?php esc_html_e( 'Bookings', 'course-booking-system' ); ?></h3>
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

					<?php do_action( 'cbs_after_bookings_table', $course->id, $date ); ?>

					<p class="email"><a href="<?php echo esc_url( substr( $mailto, 0, -1 ).'&subject='.__( 'Information about the course', 'course-booking-system' ).' '.get_the_title( $course->post_id ).' '.__( 'on', 'course-booking-system' ).' '.cbs_get_weekday( $course->day, $date ).', '.date_i18n( $date_format, strtotime( $date ) ).', '.gmdate( $time_format, strtotime( $course->start ) ).' - '.gmdate( $time_format, strtotime( $course->end ) ) ); ?>"><?php esc_html_e( 'Email to all participants', 'course-booking-system' ); ?></a></p>

					<p><span class="participants"><strong><?php esc_html_e( 'Number of participants', 'course-booking-system' ); ?></strong>: <?php echo intval( $attendance_this ); ?></span>
					<?php $note = cbs_get_note( $course->id, $date ); ?>
					<?php echo !empty( $note ) ? '<br><strong>'.esc_html__( 'Note', 'course-booking-system' ).'</strong>: '.esc_html( $note ) : ''; ?>
					</p>

					<?php
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$waitlists = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_waitlists WHERE course_id = %d AND date = %s", array( $course->id, $date ) ) );
					if ( count( $waitlists ) > 0 || $attendance_count >= $attendance ) {
						?>
						<h3 class="waitlist-headline"><?php esc_html_e( 'Waiting list', 'course-booking-system' ); ?></h3>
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

									echo '<tr><td>'.esc_html( $waitlist_count ).'</td><td><a href="'.esc_url( get_edit_user_link( $waitlist->user_id ) ).'">'.( $user_info ? esc_html( $user_info->first_name.' '.$user_info->last_name ) : esc_html__( 'Deleted user', 'course-booking-system' ) ).'</a></td><td><a href="#" class="'.esc_attr( cbs_get_button_classes() ).' action-waitlist-delete" title="'.esc_attr__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course->id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $waitlist->user_id ).'">×</a></td></tr>';

									$waitlist_count++;
								}
								?>
								<tr><td><?php echo intval( $waitlist_count ); ?></td><td><input type="text" class="livesearch-input-waitlist" data-id="<?php echo esc_attr( $course->id ); ?>" data-date="<?php echo esc_attr( $date ); ?>" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"></td><td></td></tr>
							</tbody>
						</table>
						<p class="email"><a href="<?php echo esc_url( substr( $mailto, 0, -1 ).'&subject='.__( 'Information about the course', 'course-booking-system' ).' '.esc_html( get_the_title( $course->post_id ) ).' '.__( 'on', 'course-booking-system' ).' '.cbs_get_weekday( $course->day, $date ).', '.date_i18n( $date_format, strtotime( $date ) ).', '.gmdate( $time_format, strtotime( $course->start ) ).' - '.gmdate( $time_format, strtotime( $course->end ) ) ); ?>"><?php esc_html_e( 'Email to all on the waiting list', 'course-booking-system' ); ?></a></p>
						<?php
					}

					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$cancellations = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_cancellations WHERE course_id = %d AND date = %s", array( $course->id, $date ) ) );
					if ( count( $cancellations ) > 0 ) {
						?>
						<h3 class="cancellations-headline"><?php esc_html_e( 'Cancellations', 'course-booking-system' ); ?></h3>
						<table class="cancellations-table">
							<tbody>
								<tr>
									<th></th>
									<th><?php esc_html_e( 'Name', 'course-booking-system' ); ?></th>
									<th><?php esc_html_e( 'Timestamp', 'course-booking-system' ); ?></th>
								</tr>
								<?php
								$cancellation_count = 1;
								foreach ( $cancellations as $cancellation ) {
									$user_info = get_userdata( $cancellation->user_id );
									echo '<tr><td>'.intval( $cancellation_count ).'</td><td><a href="'.esc_url( get_edit_user_link( $cancellation->user_id ) ).'">'.( $user_info ? esc_html( $user_info->first_name.' '.$user_info->last_name ) : esc_html__( 'Deleted user', 'course-booking-system' ) ).'</a></td><td>'.esc_html( date_i18n( $date_format.' '.$time_format, strtotime( $cancellation->timestamp ) ) ).'</td></tr>';
									$cancellation_count++;
								}
								?>
							</tbody>
						</table>
						<?php
					}
				endif;
				?>
			</div>
		<?php endforeach; ?>
	</div>

	<?php
	if ( in_array( reset( $current_user->roles ), $roles ) && $attendance_all > 0 ) :
		?>
		<h2><?php esc_html_e( 'Daily statistics', 'course-booking-system' ); ?></h2>
		<p class="participants-total"><strong><?php esc_html_e( 'Total participants', 'course-booking-system' ); ?></strong>: <?php echo intval( $attendance_all ); ?></p>
	<?php endif; ?>

	<div id="event-loader" class="loader"><div></div><div></div><div></div></div>

	<?php do_action( 'cbs_after_archive_course', $day, $date ); ?>
</div>
