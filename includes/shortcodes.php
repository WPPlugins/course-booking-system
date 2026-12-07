<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function cbs_shortcode_timetable( $atts = array(), $date = '' ) {
	global $wpdb;

	if ( wp_doing_ajax() && isset( $_REQUEST['nonce'] ) && !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// Variables
	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );

	$current_time = current_time( 'timestamp' );

	$booking_in_advance = get_option( 'course_booking_system_booking_in_advance' );
	$show_availability = get_option( 'course_booking_system_show_availability' );
	$show_cancelled = get_option( 'course_booking_system_show_cancelled' );

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	// Options
	$holiday_start       = get_option( 'course_booking_system_holiday_start' );
	$holiday_end         = get_option( 'course_booking_system_holiday_end' );
	$holiday_start_2     = get_option( 'course_booking_system_holiday_start_2' );
	$holiday_end_2       = get_option( 'course_booking_system_holiday_end_2' );
	$holiday_description = get_option( 'course_booking_system_holiday_description' );
	$opening             = get_option( 'course_booking_system_opening' );

	$ajax = true;
	$content = '';

	// Attributes
	$category = ( !empty( $atts ) && array_key_exists( 'category', $atts ) ) ? $atts['category'] : '';
	$category = is_array( $category ) ? implode( ',', $category ) : $category; // Blocks
	$design = ( !empty( $atts ) && array_key_exists( 'design', $atts ) ) ? $atts['design'] : get_option( 'course_booking_system_design' ); // Shortcode or default option
	$design = !empty( $_REQUEST['design'] ) ? sanitize_html_class( wp_unslash( $_REQUEST['design'] ) ) : $design; // AJAX

	if ( !empty( $opening ) && $opening > gmdate( 'Y-m-d' ) ) :
		$ajax = true;
		$date = $opening;
	elseif ( empty( $date ) && !empty( $atts ) && array_key_exists( 'date', $atts ) ) :
		$ajax = false;
		$date = $atts['date'];
	elseif ( empty( $date ) && $booking_in_advance > 1 ) :
		$ajax = false;
		$date = gmdate( 'Y-m-d' );

		// On Sundays: Go to next week if no courses are taking place
		$args = array(
			'category' => $category,
			'day'      => 7,
			'date'     => gmdate( 'Y-m-d' )
		);
		if ( gmdate( 'N' ) == 7 && !cbs_has_courses( $args ) )
			$date = gmdate( 'Y-m-d', strtotime( '+1 day' ) );

		$display = '';
		if ( !in_array( reset( $current_user->roles ), $roles ) )
			$display = 'style="display: none;"';

		$content .= '<div class="cbs-timetable-container">';

		$content .= '<div class="cbs-timetable-filter">';
			if ( get_option( 'course_booking_system_filter' ) ) :
				$content .= '<ul>';
					$content .= '<li><a href="#" class="active" data-post-id="0">'.esc_html__( 'All classes', 'course-booking-system' ).'</a></li>';

					$filters = array();
					$args = array(
						'category' => $category
					);
					$courses = cbs_get_courses( $args );
					foreach ( $courses AS $course )
						$filters[$course->post_id] = $course->post_title;

					foreach ( $filters AS $key => $value )
						$content .= '<li><a href="#" data-post-id="'.intval( $key ).'">'.esc_html( $value ).'</a></li>';
				$content .= '</ul>';
			endif;

			if ( get_option( 'course_booking_system_search' ) ) :
				$content .= '<input type="search" name="cbs-search" id="cbs-search" class="cbs-search" placeholder="'.esc_attr__( 'Nach Kursen und Namen suchen', 'course-booking-system' ).'">';
			endif;
		$content .= '</div>';

		$content .= '<div class="cbs-pagination">
			<a href="#" class="action-week cbs-week cbs-week-prev" data-category="'.esc_attr( $category ).'" data-design="'.esc_attr( $design ).'" data-direction="prev" '.$display.'>'.esc_html__( 'Previous week', 'course-booking-system' ).'</a>
			<a href="#" class="action-week cbs-week cbs-week-next" data-category="'.esc_attr( $category ).'" data-design="'.esc_attr( $design ).'" data-direction="next">'.esc_html__( 'Next week', 'course-booking-system' ).'</a>
		</div>
		<div id="ajax">';
	endif;

	if ( $design == 'divided' ) :
		$daytimes = array (
			array( 'id' => 'day', 'title' => 'Day', 'start' => '00:00:00', 'end' => '23:59:59' ),
			array( 'id' => 'morning', 'title' => esc_html__( 'Morning', 'course-booking-system' ), 'start' => '00:00:00', 'end' => '11:59:59' ),
			array( 'id' => 'noon', 'title' => esc_html__( 'Noon', 'course-booking-system' ), 'start' => '12:00:00', 'end' => '14:29:59' ),
			array( 'id' => 'evening', 'title' => esc_html__( 'Evening', 'course-booking-system' ), 'start' => '14:30:00', 'end' => '23:59:59' )
		);
	else :
		$daytimes = array (
			array( 'id' => 'day', 'title' => 'Day', 'start' => '00:00:00', 'end' => '23:59:59' )
		);
	endif;
	for ( $k = 0; $k < count( $daytimes ); $k++ ) {
		$content .= '<div class="cbs-timetable '.esc_attr( $design ).' '.$daytimes[$k]['id'].'" data-design="'.esc_attr( $design ).'">';
			for ( $i = 1; $i <= 7; $i++ ) {
				$weekday = strtotime( 'Sunday +'.$i.' days' );

				if ( $booking_in_advance == 1 && gmdate( 'N' ) > gmdate( 'N', $weekday ) && ( empty( $opening ) || $opening <= gmdate( 'Y-m-d' ) ) )
					$day = $date.' next Sunday +'.$i.' days';
				else
					$day = $i == 7 ? $date.' Sunday -1 week +'.$i.' days' : $date.' last Sunday +'.$i.' days';

				$args = array(
					'category' => $category,
					'day'      => $i,
					'date'     => gmdate( 'Y-m-d', strtotime( $day ) ),
					'start'    => $daytimes[$k]['start'],
					'end'      => $daytimes[$k]['end']
				);

				if ( !empty( $atts ) && array_key_exists( 'date', $atts ) )
					unset( $args['day'] );

				$courses = cbs_get_courses( $args );
				array_splice( $args, 3 ); // Remove last two elements (start, end)
				if ( !empty( $courses ) || ( $design == 'divided' && cbs_has_courses( $args ) ) ) :
					if ( strtotime( $day ) < strtotime( 'today' ) ) :
						$content .= '<div class="cbs-timetable-column disabled">';
					else :
						$content .= '<div class="cbs-timetable-column">';
					endif;
						$content .= '<h2><a href="'.esc_url( cbs_get_weekday_permalink( $i, gmdate( 'Y-m-d', strtotime( $day ) ) ) ).'">'.date_i18n( 'l', $weekday ).'</a> <time datetime="'.gmdate( 'Y-m-d', strtotime( $day ) ).'">'.date_i18n( $date_format, strtotime( $day ) ).'</time></h2>';

						$content .= '<ul class="cbs-timetable-list">';

							if ( $design == 'divided' && empty( $courses ) || ( !cbs_has_courses( $args ) && !$show_cancelled ) )
								$content .= '<small class="cbs-no-courses">'.esc_html__( 'No courses at this time.', 'course-booking-system' ).'</small>';

							foreach ( $courses as $course ) :
								$disabled = '';
								$substitute_id = cbs_get_substitute_id( $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) );
								if ( $substitute_id == 99999 || ( gmdate( 'Y-m-d', strtotime( $day ) ) >= $holiday_start && gmdate( 'Y-m-d', strtotime( $day ) ) <= $holiday_end ) || ( gmdate( 'Y-m-d', strtotime( $day ) ) >= $holiday_start_2 && gmdate( 'Y-m-d', strtotime( $day ) ) <= $holiday_end_2 ) || cbs_is_holiday( gmdate( 'd', strtotime( $day ) ), gmdate( 'm', strtotime( $day ) ), gmdate( 'Y', strtotime( $day ) ) ) || ( $course->day != 99 && !empty( $course->date ) && $course->date > gmdate( 'Y-m-d', strtotime( $day ) ) ) ) :
									if ( $show_cancelled )
										$disabled = 'disabled';
									else
										continue;
								endif;

								$slide = ( empty( $opening ) || $opening <= gmdate( 'Y-m-d' ) ) ? $slide = floor( ( strtotime( $day ) - strtotime( 'last '.gmdate( 'l' ) ) ) / 604800 ) - 1 : 0;
								$permalink = add_query_arg( array( 'course_id' => $course->id, 'slide' => $slide ), get_permalink( $course->post_id ) );
								$timetable_custom_url = get_post_meta( $course->post_id, 'timetable_custom_url', true );
								if ( !empty( $timetable_custom_url ) )
									$permalink = $timetable_custom_url;

								$tags = $course->post_title.',';
								if ( get_option( 'course_booking_system_search' ) && in_array( reset( $current_user->roles ), $roles ) ) :
									// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
									$abos = $wpdb->get_results( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d)", array( 'abo_course', $course->id, 'abo_course_2', $course->id, 'abo_course_3', $course->id ) ) );
									foreach ( $abos as $abo ) :
										$user_info = get_userdata( $abo->user_id );
										$abo_start = get_the_author_meta( 'abo_start', $abo->user_id );
										$abo_expire = get_the_author_meta( 'abo_expire', $abo->user_id );
										$abo_alternate = get_the_author_meta( 'abo_alternate', $abo->user_id );
										$abo_alternate = explode( ',', $abo_alternate );
										if ( $abo_start <= gmdate( 'Y-m-d', strtotime( $day ) ) && $abo_expire >= gmdate( 'Y-m-d', strtotime( $day ) ) && !in_array( gmdate( 'Y-m-d', strtotime( $day ) ), $abo_alternate ) )
											$tags .= $user_info->first_name.' '.$user_info->last_name.',';
									endforeach;

									// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
									$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_bookings WHERE course_id = %d AND date = %s", array( $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) ) ) );
									foreach ( $bookings as $booking ) :
										$user_info = get_userdata( $booking->user_id );
										$tags .= $user_info->first_name.' '.$user_info->last_name.',';
									endforeach;
								endif;
								$tags = substr( $tags, 0, -1 );

								$course_category = '';
								$course_terms = get_the_terms( $course->post_id, 'course_category' );
								if ( !empty( $course_terms ) && !is_wp_error( $course_terms ) )
									$course_category = $course_terms[0]->slug;

								if ( has_post_thumbnail( $course->post_id ) )
									$content .= '<li class="cbs-timetable-list-item '.$disabled.'" data-id="'.intval( $course->id ).'" data-post-id="'.intval( $course->post_id ).'" data-category="'.esc_attr( $course_category ).'" data-tags="'.esc_attr( $tags ).'"><a title="'.esc_html( $course->post_title ).'" href="'.esc_url( $permalink ).'" style="background-color: '.esc_attr( get_post_meta( $course->post_id, 'color', true ) ).'; color: '.esc_attr( get_post_meta( $course->post_id, 'text_color', true ) ).'; background-image: url('.esc_url( get_the_post_thumbnail_url( $course->post_id ) ).');"><div class="overlay" style="background-color: '.esc_attr( get_post_meta( $course->post_id, 'color', true ) ).'"></div>';
								else
									$content .= '<li class="cbs-timetable-list-item '.$disabled.'" data-id="'.intval( $course->id ).'" data-post-id="'.intval( $course->post_id ).'" data-category="'.esc_attr( $course_category ).'" data-tags="'.esc_attr( $tags ).'"><a title="'.esc_html( $course->post_title ).'" href="'.esc_url( $permalink ).'" style="background-color: '.esc_attr( get_post_meta( $course->post_id, 'color', true ) ).'; color: '.esc_attr( get_post_meta( $course->post_id, 'text_color', true ) ).';">';

									// Hook
									$additional_content = '';
									ob_start();
									do_action( 'cbs_timetable_before_list_item', $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) );
									$additional_content = ob_get_contents();
									ob_end_clean();
									$content .= $additional_content;

									// Traffic light
									$attendance = !empty( cbs_get_attendance( $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) ) ) ? cbs_get_attendance( $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) ) : get_post_meta( $course->post_id, 'attendance', true );
									$attendance_count = cbs_get_attendance_abo( $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) ) + cbs_get_attendance_booking( $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) );
									if ( $attendance_count >= $attendance ) 
										$content .= '<span title="'.esc_html__( 'Fully booked', 'course-booking-system' ).'" class="availability red">'.esc_html__( 'Fully booked', 'course-booking-system' ).'</span>';
									elseif ( $attendance_count > $attendance / 2 )
										$content .= '<span title="'.esc_html__( 'Low availability', 'course-booking-system' ).'" class="availability yellow">'.esc_html__( 'Low availability', 'course-booking-system' ).'</span>';
									/* else
										$content .= '<span title="'.esc_html__( 'Sufficient availability', 'course-booking-system' ).'" class="availability green">'.esc_html__( 'Sufficient availability', 'course-booking-system' ).'</span>'; */

									// New
									$post_date = get_the_date( 'Y-m-d', $course->post_id );
									$post_modified = get_the_modified_date( 'Y-m-d', $course->post_id );

									// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
									$max_ids = $wpdb->get_results( "SELECT MAX(id) AS id FROM {$wpdb->prefix}cbs_data" );
									foreach ( $max_ids AS $max_id )
										$last_id = $max_id->id;

									if ( $post_date > gmdate( 'Y-m-d', strtotime( '-14 days' ) ) || ( $course->id == $last_id && $post_modified > gmdate( 'Y-m-d', strtotime( '-1 month' ) ) ) )
										$content .= '<span title="'.esc_html__( 'New', 'course-booking-system' ).'" class="new">'.esc_html__( 'New', 'course-booking-system' ).'</span>';

									// Timeslot
									$content .= '<p class="timeslot">
										<time datetime="'.gmdate( 'H:i', strtotime( $course->start ) ).'" class="timeslot-start">'.gmdate( $time_format, strtotime( $course->start ) ).'</time>
										<span class="timeslot-delimiter"> - </span>
										<time datetime="'.gmdate( 'H:i', strtotime( $course->end ) ).'" class="timeslot-end">'.gmdate( $time_format, strtotime( $course->end ) ).'</time>
									</p>';

									// Title
									$content .= '<h3>';
									$invitation_link = get_post_meta( $course->post_id, 'invitation_link', true );
									if ( !empty( $invitation_link ) )
										$content .= '<span class="dashicons dashicons-controls-play"></span>';
									$content .= wp_kses_post( $course->post_title ).'</h3>';

									// Hook
									$additional_content = '';
									ob_start();
									do_action( 'cbs_timetable_after_list_item_title', $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) );
									$additional_content = ob_get_contents();
									ob_end_clean();
									$content .= $additional_content;

									// Attendance
									if ( $attendance > 0 && strtotime( $day ) >= strtotime( 'today' ) && ( empty( $course->date ) || strtotime( $course->date ) <= strtotime( $day ) ) && $substitute_id != 99999 && ( empty( $holiday_start ) || gmdate( 'Y-m-d', strtotime( $day ) ) < $holiday_start || gmdate( 'Y-m-d', strtotime( $day ) ) > $holiday_end ) && ( empty( $holiday_start_2 ) || gmdate( 'Y-m-d', strtotime( $day ) ) < $holiday_start_2 || gmdate( 'Y-m-d', strtotime( $day ) ) > $holiday_end_2 ) && !cbs_is_holiday( gmdate( 'd', strtotime( $day ) ), gmdate( 'm', strtotime( $day ) ), gmdate( 'Y', strtotime( $day ) ) ) && ( $show_availability || in_array( reset( $current_user->roles ), $roles ) ) )
										$content .= '<p class="attendance" data-id="'.esc_attr( $course->id ).'">'.cbs_attendance( $course->id, gmdate( 'Y-m-d', strtotime( $day ) ), false ).'</p>';

									// Location
									$location = get_post_meta( $course->post_id, 'location', true );
									if ( !empty( $location ) )
										$content .= '<p class="location">'.esc_html( $location ).'</p>';

									// Trainer
									if ( $substitute_id == 99999 || ( gmdate( 'Y-m-d', strtotime( $day ) ) >= $holiday_start && gmdate( 'Y-m-d', strtotime( $day ) ) <= $holiday_end ) || ( gmdate( 'Y-m-d', strtotime( $day ) ) >= $holiday_start_2 && gmdate( 'Y-m-d', strtotime( $day ) ) <= $holiday_end_2 ) || cbs_is_holiday( gmdate( 'd', strtotime( $day ) ), gmdate( 'm', strtotime( $day ) ), gmdate( 'Y', strtotime( $day ) ) ) || ( !empty( $course->date ) && strtotime( $course->date ) > strtotime( $day ) ) ) :
										$content .= '<p class="trainer">'.esc_html__( 'Course is cancelled', 'course-booking-system' ).'</p>';
									elseif ( !empty( $substitute_id ) ) :
										$user_info = get_userdata( $substitute_id );
										$content .= '<p class="trainer trainer-has-substitute">'.esc_html( $user_info->display_name ).'</p>';
									else :
										$user_info = get_userdata( $course->user_id );
										$content .= '<p class="trainer">'.esc_html( $user_info->display_name ).'</p>';
									endif;

									$additional_content = '';
									ob_start();
									do_action( 'cbs_timetable_after_list_item', $course->id, gmdate( 'Y-m-d', strtotime( $day ) ) );
									$additional_content = ob_get_contents();
									ob_end_clean();
									$content .= $additional_content;

								$content .= '</a></li>';
							endforeach;

						$content .= '</ul>';
					$content .= '</div>';
				endif;
			}
		$content .= '</div>';
	}

	if ( !$ajax && !array_key_exists( 'date', $atts ) ) :
		$content .= '</div>
		<div id="ajax-loader" class="loader"><div></div><div></div><div></div></div>
		<div id="booking-in-advance" data-id="'.esc_attr( $booking_in_advance ).'"></div>
		</div>';
	endif;

	return $content;
}

function cbs_shortcode_preview( $atts = array() ) {
	global $wpdb;

	// Variables
	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );

	$show_availability = get_option( 'course_booking_system_show_availability' );

	$roles = cbs_get_roles();
	$current_user = wp_get_current_user();

	$content = '';

	// Attributes
	$category = ( !empty( $atts ) && array_key_exists( 'category', $atts ) ) ? $atts['category'] : '';
	$category = is_array( $category ) ? implode( ',', $category ) : $category; // Blocks
	$months = ( !empty( $atts ) && array_key_exists( 'months', $atts ) ) ? $atts['months'] : 6; // Shortcode or default option
	$months = min( 36, absint( $months ) ); // The loop below runs once per month, so an attribute must not make it endless

	$args = array(
		'category' => $category
	);
	$courses = cbs_get_courses( $args );

	if ( empty( $courses ) )
		return '<p>'.esc_html__( 'No courses scheduled during this period.', 'course-booking-system' ).'</p>';

	$dates = array();
	foreach ( $courses AS $course ) :
		if ( !empty( $course->date ) && $course->date >= gmdate( 'Y-m-d' ) )
			$dates[] = gmdate( 'Y-n', strtotime( $course->date ) );
	endforeach;

	$content .= '<div class="cbs-timetable preview">';
		for ( $i = 0; $i < $months; $i++ ) :
			if ( !in_array( wp_date( 'Y-n', strtotime( 'first day of +'.$i.' months' ) ), $dates ) )
				continue;

			$content .= '<div class="cbs-timetable-column">';
				$content .= '<h2>'.wp_date( 'F', strtotime( 'first day of +'.$i.' months' ) ).'</h2>';
				$content .= '<ul class="cbs-timetable-list">';
					foreach ( $courses as $course ) :
						if ( empty( $course->date ) || gmdate( 'Y-n', strtotime( $course->date ) ) != wp_date( 'Y-n', strtotime( 'first day of +'.$i.' months' ) ) || $course->date < gmdate( 'Y-m-d' ) )
							continue;

						$permalink = add_query_arg( 'course_id', $course->id, get_permalink( $course->post_id ) );
						$timetable_custom_url = get_post_meta( $course->post_id, 'timetable_custom_url', true );
						if ( !empty( $timetable_custom_url ) )
							$permalink = $timetable_custom_url;

						$course_category = '';
						$course_terms = get_the_terms( $course->post_id, 'course_category' );
						if ( !empty( $course_terms ) && !is_wp_error( $course_terms ) )
							$course_category = $course_terms[0]->slug;

						if ( has_post_thumbnail( $course->post_id ) ) :
							$content .= '<li class="cbs-timetable-list-item" data-id="'.esc_attr( $course->id ).'" data-category="'.esc_attr( $course_category ).'"><a title="'.esc_html( $course->post_title ).'" href="'.esc_url( $permalink ).'" style="background-color: '.esc_attr( get_post_meta( $course->post_id, 'color', true ) ).'; color: '.esc_attr( get_post_meta( $course->post_id, 'text_color', true ) ).'; background-image: url('.esc_url( get_the_post_thumbnail_url( $course->post_id ) ).');">
								<div class="overlay" style="background-color: '.esc_attr( get_post_meta( $course->post_id, 'color', true ) ).'"></div>';
						else :
							$content .= '<li class="cbs-timetable-list-item" data-id="'.esc_attr( $course->id ).'" data-category="'.esc_attr( $course_category ).'"><a title="'.esc_html( $course->post_title ).'" href="'.esc_url( $permalink ).'" style="background-color: '.esc_attr( get_post_meta( $course->post_id, 'color', true ) ).'; color: '.esc_attr( get_post_meta( $course->post_id, 'text_color', true ) ).';">';
						endif;

							$post_date = get_the_date( 'Y-m-d', $course->post_id );
							$post_modified = get_the_modified_date( 'Y-m-d', $course->post_id );

							// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
							$max_ids = $wpdb->get_results( "SELECT MAX(id) AS id FROM {$wpdb->prefix}cbs_data" );
							foreach ( $max_ids AS $max_id )
								$last_id = $max_id->id;

							if ( $post_date > gmdate( 'Y-m-d', strtotime( '-14 days' ) ) || ( $course->id == $last_id && $post_modified > gmdate( 'Y-m-d', strtotime( '-1 month' ) ) ) )
								$content .= '<span title="'.esc_html__( 'New', 'course-booking-system' ).'" class="new">'.esc_html__( 'New', 'course-booking-system' ).'</span>';

							$content .= '<p class="date">
								<time datetime="'.gmdate( 'Y-m-d', strtotime( $course->date ) ).'" class="timeslot-start">'.date_i18n( $date_format, strtotime( $course->date ) ).'</time>
							</p>';
							$content .= '<p class="timeslot">
								<time datetime="'.gmdate( 'H:i', strtotime( $course->start ) ).'" class="timeslot-start">'.gmdate( $time_format, strtotime( $course->start ) ).'</time>
								<span class="timeslot-delimiter"> - </span>
								<time datetime="'.gmdate( 'H:i', strtotime( $course->end ) ).'" class="timeslot-end">'.gmdate( $time_format, strtotime( $course->end ) ).'</time>
							</p>';

							$content .= '<h3>';
							$invitation_link = get_post_meta( $course->post_id, 'invitation_link', true );
							if ( !empty( $invitation_link ) )
								$content .= '<span class="dashicons dashicons-controls-play"></span>';
							$content .= wp_kses_post( $course->post_title ).'</h3>';

							$attendance = get_post_meta( $course->post_id, 'attendance', true );
							if ( $attendance > 0 && ( $show_availability || in_array( reset( $current_user->roles ), $roles ) ) )
								$content .= '<p class="attendance" data-id="'.esc_attr( $course->id ).'">'.cbs_attendance( $course->id, $course->date, false ).'</p>';

							$location = get_post_meta( $course->post_id, 'location', true );
							if ( !empty( $location ) )
								$content .= '<p class="location">'.esc_html( $location ).'</p>';

							$substitute_id = cbs_get_substitute_id( $course->id, $course->date );
							if ( $substitute_id == 99999 ) :
								$content .= '<p class="trainer">'.esc_html__( 'Course is cancelled', 'course-booking-system' ).'</p>';
							elseif ( !empty( $substitute_id ) ) :
								$user_info = get_userdata( $substitute_id );
								$content .= '<p class="trainer trainer-has-substitute">'.esc_html( $user_info->display_name ).'</p>';
							else :
								$user_info = get_userdata( $course->user_id );
								$content .= '<p class="trainer">'.esc_html( $user_info->display_name ).'</p>';
							endif;
						$content .= '</a></li>';
					endforeach;

				$content .= '</ul>';
			$content .= '</div>';
		endfor;
	$content .= '</div>';

	return $content;
}

function cbs_shortcode_team( $atts = array() ) {
	$content = '';

	// Attributes
	$category = ( !empty( $atts ) && array_key_exists( 'category', $atts ) ) ? $atts['category'] : '';
	$category = is_array( $category ) ? implode( ',', $category ) : $category; // Blocks

	$args = array(
		'category' => $category
	);
	$courses = cbs_get_courses( $args );

	if ( empty( $courses ) )
		return '<p>'.esc_html__( 'No team members available yet.', 'course-booking-system' ).'</p>';

	$users = array();
	foreach ( $courses AS $course )
		$users[$course->user_id][$course->post_id] = $course->post_title;

	$content .= '<div class="cbs-team">';
		foreach ( $users AS $user_id => $user_courses ) :
			$user_info = get_userdata( $user_id );

			$content .= '<div class="cbs-team-user">';
				$content .= get_avatar( $user_id );
				$content .= '<h3>'.esc_html( $user_info->display_name ).'</h3>';
				$content .= '<p>'.esc_html( get_user_meta( $user_id, 'description', true ) ).'</p>';

				$content .= '<ul class="cbs-team-contact">';
					$content .= '<li><a href="'.esc_url( 'mailto:'.$user_info->user_email ).'"><span class="dashicons dashicons-email"></span></a></li>';

					$phone = get_user_meta( $user_id, 'billing_phone', true );
					if ( !empty( $phone ) )
						$content .= '<li><a href="'.esc_url( 'tel:'.$phone ).'"><span class="dashicons dashicons-phone"></span></a></li>';
				$content .= '</ul>';

				$content .= '<ul class="cbs-team-courses">';
					foreach ( $user_courses AS $post_id => $post_title )
						$content .= '<li><a href="'.esc_url( get_permalink( $post_id ) ).'">'.esc_html( $post_title ).'</a></li>';
				$content .= '</ul>';
			$content .= '</div>';
		endforeach;

	return $content;
}

function cbs_shortcode_statistics( $atts ) {
	global $wpdb;

	if ( wp_doing_ajax() && isset( $_REQUEST['nonce'] ) && !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'ajax-nonce' ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );

	$start = !empty( $_GET['start'] ) ? sanitize_text_field( wp_unslash( $_GET['start'] ) ) : gmdate( 'Y-m-d', strtotime( '-1 week' ) );
	$end = !empty( $_GET['end'] ) ? sanitize_text_field( wp_unslash( $_GET['end'] ) ) : gmdate( 'Y-m-d', strtotime( $start.' +6 days' ) );
	$action_url = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	
	$content = '<form method="GET" action="'.esc_url( $action_url ).'" accept-charset="utf-8">
		<p>'.esc_html__( 'Please choose a start date for a week long period. The system then automatically determines the end date of the period.', 'course-booking-system' ).'</p>

		<label>'.esc_html__( 'Start of period', 'course-booking-system' ).'</label>
		<input type="date" name="start" value="'.esc_attr( $start ).'">

		<!-- <label>'.esc_html__( 'End of period', 'course-booking-system' ).'</label>
		<input type="date" name="end" value="'.esc_attr( $end ).'"> -->

		<input type="submit" value="'.esc_html__( 'Search period', 'course-booking-system' ).'">
		<small><a href="'.esc_url( sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ).'">× '.esc_html__( 'Delete period', 'course-booking-system' ).'</a></small>
	</form>';

	if ( is_user_logged_in() && current_user_can( 'administrator' ) ) :
		$content .= '<h2>'.esc_html__( 'Number of courses booked (excluding subscriptions)', 'course-booking-system' ).'</h2>';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_bookings WHERE date >= %s AND date <= %s", array( $start, $end ) ) );
		$content .= '<p><strong>'.count( $bookings ).'</strong> '.esc_html__( 'Bookings', 'course-booking-system' ).' '.esc_html__( 'in the period', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $start ) ).' '.esc_html__( 'until', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $end ) ).'.</p>';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_bookings WHERE date >= %s AND date <= %s", array( gmdate( 'Y-m-01', strtotime( $start ) ), gmdate( 'Y-m-t', strtotime( $start ) ) ) ) );
		$content .= '<p><strong>'.count( $bookings ).'</strong> '.esc_html__( 'Bookings', 'course-booking-system' ).' '.esc_html__( 'in the month', 'course-booking-system' ).' '.date_i18n( 'F', strtotime( $start ) ).'.</p>';

		$abos = $abo_alternates = 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$users = $wpdb->get_results( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d)", array( 'abo', 1, 'abo_2', 1, 'abo_3', 1 ) ) );
		foreach ( $users as $user ) {
			$user_id       = $user->user_id;
			$abo_start     = get_the_author_meta( 'abo_start', $user_id );
			$abo_expire    = get_the_author_meta( 'abo_expire', $user_id );
			$abo_alternate = get_the_author_meta( 'abo_alternate', $user_id );
			$abo_alternate = explode( ',', $abo_alternate );

			if ( $abo_start <= $start && $abo_expire >= $end )
				$abos++;

			foreach ( $abo_alternate as $abo_alternate_date ) {
				if ( $abo_alternate_date >= $start && $abo_alternate_date <= $end )
					$abo_alternates++;
			}
		}

		if ( $abos > 0 ) :
			$content .= '<h2>'.esc_html__( 'Number of subscriptions', 'course-booking-system' ).'</h2>';
			$content .= '<p><strong>'.( $abos - $abo_alternates ).'</strong> '.esc_html__( 'Subscriptions', 'course-booking-system' ).' '.esc_html__( 'in the period', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $start ) ).' '.esc_html__( 'until', 'course-booking-system' ).' '.date_i18n( $date_format, strtotime( $end ) ).' ('.$abos.' '.esc_html__( 'Subscriptions', 'course-booking-system' ).', '.$abo_alternates.' '.esc_html__( 'Unsubscriptions', 'course-booking-system' ).').</p>';
		endif;

		$content .= '<h2>'.esc_html__( 'Number of courses per trainer', 'course-booking-system' ).'</h2>';
		$content .= '<p class="statistics-note">'.esc_html__( 'Events on specific dates are not included.', 'course-booking-system' ).'</p>';

		$user_info = '';
		$users = get_users( [ 'role__in' => cbs_get_roles() ] );
		foreach ( $users AS $user ) {
			$hours = 0;
			$list  = '<ul>';
			$user_id = $user->ID;

			$courses = cbs_get_courses( array(
				'user_id' => $user_id
			) );
			foreach ( $courses as $course ) {
				$course_id = $course->id;
				$post_id   = $course->post_id;
				$day       = $course->day;
				$date      = $course->date;
				$start     = $course->start;
				$end       = $course->end;
				
				$hours++;

				// Substitutes to remove
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$substitutes = $wpdb->get_results( $wpdb->prepare( "SELECT user_id FROM {$wpdb->prefix}cbs_substitutes WHERE course_id = %d AND user_id <> %d AND date >= %s AND date <= %s", array( $course_id, $user_id, $date, $date ) ) );
				$hours = $hours - count( $substitutes );

				if ( empty( $substitutes ) ) {
					$list .= '<li>'.cbs_get_weekday( $day ).', '.esc_html( get_the_title( $post_id ) ).', '.gmdate( $time_format, strtotime( $start ) ).' - '.gmdate( $time_format, strtotime( $end ) ).'</li>';
				} else {
					$list .= '<li><del>';
					$list .= cbs_get_weekday( $day ).', '.esc_html( get_the_title( $post_id ) ).', '.gmdate( $time_format, strtotime( $start ) ).' - '.gmdate( $time_format, strtotime( $end ) );
					foreach ( $substitutes as $substitute ) {
						$substitute_info = get_userdata( $substitute->user_id );
						if ( $substitute->user_id == 99999 )
							$list .= ' ('.esc_html__( 'Course is cancelled', 'course-booking-system' ).')';
						else
							$list .= ' ('.esc_html__( 'Substitute', 'course-booking-system' ).': '.esc_html( $substitute_info ? $substitute_info->display_name : '' ).')';
					}
					$list .= '</del></li>';
				}
			}

			// Substitutes from other classes to add
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$substitutes = $wpdb->get_results( $wpdb->prepare( "SELECT course_id FROM {$wpdb->prefix}cbs_substitutes WHERE user_id = %d AND date >= %s AND date <= %s", array( $user_id, $start, $end ) ) );
			$hours = $hours + count( $substitutes );

			foreach ( $substitutes as $substitute ) {
				$courses = cbs_get_courses( array(
					'id' => $substitute->course_id
				) );
				foreach ( $courses as $course ) {
					$course_id   = $course->id;
					$post_id     = $course->post_id;
					$day         = $course->day;
					$date        = $course->date;
					$start       = $course->start;
					$end         = $course->end;

					$list .= '<li>'.esc_html__( 'Substitute', 'course-booking-system' ).': '.cbs_get_weekday( $day ).', '.esc_html( get_the_title( $post_id ) ).', '.gmdate( $time_format, strtotime( $start ) ).' - '.gmdate( $time_format, strtotime( $end ) ).'</li>';
				}
			}

			$list .= '</ul>';

			if ( $hours > 0 ) {
				$user_info = get_userdata( $user_id );
				if ( $user_id == 99999 )
					$display_name = esc_html__( 'Course is cancelled', 'course-booking-system' );
				else
					$display_name = esc_html( $user_info->display_name );

				$content .= '<h3>'.esc_html( $display_name ).': '.$hours.' '.esc_html__( 'hours', 'course-booking-system' ).' ('.( $hours - count( $substitutes ) ).' '.esc_html__( 'regular hours', 'course-booking-system' ).', '.count( $substitutes ).' '.esc_html__( 'Substitutes', 'course-booking-system' ).')</h3>';
				$content .= $list;
			}
		}

		$content .= '<h2 class="statistics-orders-headline">'.esc_html__( 'Orders placed by employees', 'course-booking-system' ).'</h2>';
		$count = 0;
		$users = get_users( [ 'role__in' => cbs_get_roles() ] );
		foreach ( $users AS $user ) {
			$orders = get_posts( array(
				'numberposts' => -1,
				'post_type'   => 'shop_order',
				'post_status' => 'any',
				'author'      => $user->ID,
				'date_query'  => array(
					array(
						'after'     => $start,
						'before'    => $end,
						'inclusive' => true,
					),
				)
			) );

			$user_info = get_userdata( $user->ID );
			if ( !empty( $user_info->display_name ) )
				$display_name = $user_info->display_name;
			else
				$display_name = esc_html__( 'Without name', 'course-booking-system' );

			if ( count( $orders ) > 0 ) {
				// translators: %d is the total amount of orders
				$content .= '<p class="statistics-orders-content">'.esc_html( $display_name ).': <strong>'.sprintf( _n( '%d Order', '%d Orders', count( $orders ), 'course-booking-system' ), number_format_i18n( count( $orders ) ) ).'</strong></p>';
				$content .= '<ul class="statistics-orders-content">';
					foreach ( $orders AS $order ) {
						$order_details = new WC_Order( $order->ID );
						$content .= '<li><a href="'.admin_url( 'post.php?post='.absint( $order->ID ) ).'&action=edit">#'.$order->ID.'</a>: '.esc_html( $order_details->get_billing_first_name().' '.$order_details->get_billing_last_name() ).'</li>';
					}
				$content .= '</ul>';
			}
		}

		if ( $count == 0 )
			$content .= '<p>'.esc_html__( 'During this period no orders have been placed by employees.', 'course-booking-system' ).'</p>';
	endif;

	return $content;
}

function cbs_add_shortcodes() {
	add_shortcode( 'timetable', 'cbs_shortcode_timetable' );
	add_shortcode( 'preview', 'cbs_shortcode_preview' );
	add_shortcode( 'team', 'cbs_shortcode_team' );
	add_shortcode( 'statistics', 'cbs_shortcode_statistics' );
}
add_action( 'init', 'cbs_add_shortcodes' );
