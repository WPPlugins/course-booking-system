<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Sets default timezone for MySQL columns to UTC
add_action( 'init', function() {
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( "SET time_zone = '+00:00'" );
});

function cbs_is_gutenberg_theme() {
	$themes = array( 'twentytwentyfour', 'twentytwentyfive' );
	if ( in_array( get_option( 'template' ), $themes ) )
		return true;

	return false;
}

function cbs_get_roles() {
	$roles = array( 'administrator', 'shop_manager', 'editor', 'author', 'contributor' );
	return $roles;
}

function cbs_get_button_classes() {
	$classes = 'button btn btn-primary et_pb_button wp-block-button__link wp-element-button wc-block-components-product-button__button';
	return $classes;
}

function cbs_get_price_level_name( $price_level = 1 ) {
	$price_level_names = array(
		1 => get_option( 'course_booking_system_price_level_title' ),
		2 => get_option( 'course_booking_system_price_level_title_2' ),
		3 => get_option( 'course_booking_system_price_level_title_3' ),
		4 => get_option( 'course_booking_system_price_level_title_4' ),
		5 => get_option( 'course_booking_system_price_level_title_5' )
	);

	return $price_level_names[$price_level];
}

function cbs_get_time_formatted( $start, $end = '' ) {
	$time_format = get_option( 'time_format' );

	$time_formatted = '<time datetime="'.gmdate( 'H:i', strtotime( $start ) ).'" class="timeslot-start">'.gmdate( $time_format, strtotime( $start ) ).'</time>';

	if ( !empty( $end ) )
		$time_formatted .= '<span class="time-delimiter">–</span><time datetime="'.gmdate( 'H:i', strtotime( $end ) ).'" class="timeslot-end">'.gmdate( $time_format, strtotime( $end ) ).'</time>';

	if ( stripos( $time_format, 'a' ) === false )
		$time_formatted .= ' <span class="time-formatted-suffix">'.__( 'o\'clock', 'course-booking-system' ).'</span>';

	return $time_formatted;
}

function cbs_is_holiday( $day, $month, $year ) {
	if ( strlen( $day ) == 1 ) // Always use standard format with two numbers for days and months
		$day = "0$day";

	if ( strlen( $month ) == 1 )
		$month = "0$month";

	// Fixed holidays
	if ( get_option( 'course_booking_system_holiday_new_year' ) )
		$holidays[] = '01.01.'; // New Year
	if ( get_option( 'course_booking_system_holiday_epiphany' ) )
		$holidays[] = '06.01.'; // Epiphany
	if ( get_option( 'course_booking_system_holiday_womens_day' ) )
		$holidays[] = '08.03.'; // International Women's Day
	if ( get_option( 'course_booking_system_holiday_labor_day' ) )
		$holidays[] = '01.05.'; // Labor Day
	if ( get_option( 'course_booking_system_holiday_national_holiday' ) )
		$holidays[] = '03.10.'; // National Holiday (Germany)
	if ( get_option( 'course_booking_system_holiday_national_holiday_austria' ) )
		$holidays[] = '26.10.'; // National Holiday (Austria)
	if ( get_option( 'course_booking_system_holiday_reformation_day' ) )
		$holidays[] = '31.10.'; // Reformation Day
	if ( get_option( 'course_booking_system_holiday_all_saints_day' ) )
		$holidays[] = '01.11.'; // All Saints' Day
	if ( get_option( 'course_booking_system_holiday_christmas_eve' ) )
		$holidays[] = '24.12.'; // Christmas Eve
	if ( get_option( 'course_booking_system_holiday_christmas_day_1' ) )
		$holidays[] = '25.12.'; // 1. Christmas Day
	if ( get_option( 'course_booking_system_holiday_christmas_day_2' ) )
		$holidays[] = '26.12.'; // 2. Christmas Day
	if ( get_option( 'course_booking_system_holiday_new_years_eve' ) )
		$holidays[] = '31.12.'; // New Year's Eve

	// Calculate moving holidays
	if ( function_exists( 'easter_date' ) && !empty( $year ) && $year >= 1970 && $year <= 2037 ) {
		$timezone = wp_timezone();

		$easter = new DateTime( '@' . easter_date( $year ) );
		$easter->setTimezone( $timezone );

		$first_advent = new DateTime( $year . '-11-27', $timezone );
		$first_advent->modify( 'next sunday' );

		if ( get_option( 'course_booking_system_holiday_good_friday' ) )
			$holidays[] = ( clone $easter )->modify( '-2 days' )->format( 'd.m.' );			// Good Friday
		if ( get_option( 'course_booking_system_holiday_easter_sunday' ) )
			$holidays[] = $easter->format( 'd.m.' );										// Easter Sunday
		if ( get_option( 'course_booking_system_holiday_easter_monday' ) )
			$holidays[] = ( clone $easter )->modify( '+1 day' )->format( 'd.m.' );			// Easter Monday
		if ( get_option( 'course_booking_system_holiday_ascension' ) )
			$holidays[] = ( clone $easter )->modify( '+39 days' )->format( 'd.m.' );		// Ascension
		if ( get_option( 'course_booking_system_holiday_whit_sunday' ) )
			$holidays[] = ( clone $easter )->modify( '+49 days' )->format( 'd.m.' );		// Whit Sunday
		if ( get_option( 'course_booking_system_holiday_whit_monday' ) )
			$holidays[] = ( clone $easter )->modify( '+50 days' )->format( 'd.m.' );		// Whit Monday
		if ( get_option( 'course_booking_system_holiday_corpus_christi' ) )
			$holidays[] = ( clone $easter )->modify( '+60 days' )->format( 'd.m.' );		// Corpus Christi
		if ( get_option( 'course_booking_system_holiday_day_of_prayer_and_repentance' ) )
			$holidays[] = ( clone $first_advent )->modify( '-11 days' )->format( 'd.m.' );	// Day of Prayer and Repentance
	}

	// Check if set date is a holiday
	$code = $day.'.'.$month.'.';
	if ( !empty( $holidays ) && in_array( $code, $holidays ) )
		return true;

	return false;
}

function cbs_get_courses( $args = array() ) {
	global $wpdb;

	$post_status_value = 'publish';
	$post_status = 0;
	if ( ( is_admin() && !wp_doing_ajax() ) || ( array_key_exists( 'post_status', $args ) && $args['post_status'] == 'any' ) )
		$post_status = 1;

	if ( empty( $args ) ) :
		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $post_status ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id WHERE (post_status = %s OR 1 = %d) ORDER BY day,start", array( $post_status_value, $post_status ) ) );
			wp_cache_set( $cache_key, $courses );
		}
		return $courses;
	endif;

	// The category holds one or more term IDs and can come from a request, so cast every entry to an integer. An invalid value must not drop the filter, so it falls back to an ID that matches nothing
	$category_ids = array();
	if ( array_key_exists( 'category', $args ) && !empty( $args['category'] ) )
		$category_ids = array_filter( array_map( 'absint', is_array( $args['category'] ) ? $args['category'] : explode( ',', $args['category'] ) ) ) ?: array( 0 );

	$category = '';
	if ( !empty( $category_ids ) )
		$category = $wpdb->prepare( 'AND term_id IN ('.implode( ',', array_fill( 0, count( $category_ids ), '%d' ) ).')', $category_ids );

	$time = '';
	if ( array_key_exists( 'start', $args ) && array_key_exists( 'end', $args ) && !empty( $args['start'] ) && !empty( $args['end'] ) )
		$time = $wpdb->prepare( "AND start >= %s AND start <= %s", array( $args['start'], $args['end'] ) );

	if ( array_key_exists( 'day', $args ) && array_key_exists( 'date', $args ) && array_key_exists( 'post_id', $args ) ) :
		$day = $args['day'];
		$date = $args['date'];
		$post_id = $args['post_id'];

		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $day, $date, $post_id, $post_status, $category, $time ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id LEFT JOIN $wpdb->term_relationships ON $wpdb->posts.ID = $wpdb->term_relationships.object_id LEFT JOIN $wpdb->term_taxonomy USING(term_taxonomy_id) WHERE (post_status = %s OR 1 = %d) AND (day = %d OR date = %s) AND {$wpdb->prefix}cbs_data.post_id = %d {$category} {$time} GROUP BY id ORDER BY start,post_title", array( $post_status_value, $post_status, $day, $date, $post_id ) ) );
			wp_cache_set( $cache_key, $courses );
		}
		return $courses;
	endif;

	if ( array_key_exists( 'day', $args ) && array_key_exists( 'date', $args ) ) :
		$day = $args['day'];
		$date = $args['date'];

		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $day, $date, $post_status, $category, $time ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id LEFT JOIN $wpdb->term_relationships ON $wpdb->posts.ID = $wpdb->term_relationships.object_id LEFT JOIN $wpdb->term_taxonomy USING(term_taxonomy_id) WHERE (post_status = %s OR 1 = %d) AND (day = %d OR date = %s) {$category} {$time} GROUP BY id ORDER BY start,post_title", array( $post_status_value, $post_status, $day, $date ) ) );
			wp_cache_set( $cache_key, $courses );
		}
		return $courses;
	endif;

	if ( count( $args ) == 1 && array_key_exists( 'category', $args ) ) :
		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $post_status, $category, $time ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id LEFT JOIN $wpdb->term_relationships ON $wpdb->posts.ID = $wpdb->term_relationships.object_id LEFT JOIN $wpdb->term_taxonomy USING(term_taxonomy_id) WHERE (post_status = %s OR 1 = %d) {$category} {$time} GROUP BY id ORDER BY day,date,start", array( $post_status_value, $post_status ) ) );
			wp_cache_set( $cache_key, $courses );
		}
		return $courses;
	endif;

	if ( array_key_exists( 'id', $args ) ) :
		$id = $args['id'];
		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $id, $post_status, $category, $time ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id LEFT JOIN $wpdb->term_relationships ON $wpdb->posts.ID = $wpdb->term_relationships.object_id LEFT JOIN $wpdb->term_taxonomy USING(term_taxonomy_id) WHERE (post_status = %s OR 1 = %d) AND {$wpdb->prefix}cbs_data.id = %d {$category} {$time} GROUP BY id ORDER BY day,start", array( $post_status_value, $post_status, $id ) ) );
			wp_cache_set( $cache_key, $courses );
		}
	endif;

	if ( array_key_exists( 'post_id', $args ) ) :
		$post_id = $args['post_id'];
		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $post_id, $post_status, $category, $time ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id LEFT JOIN $wpdb->term_relationships ON $wpdb->posts.ID = $wpdb->term_relationships.object_id LEFT JOIN $wpdb->term_taxonomy USING(term_taxonomy_id) WHERE (post_status = %s OR 1 = %d) AND {$wpdb->prefix}cbs_data.post_id = %d {$category} {$time} GROUP BY id ORDER BY day,date,start", array( $post_status_value, $post_status, $post_id ) ) );
			wp_cache_set( $cache_key, $courses );
		}
	endif;

	if ( array_key_exists( 'day', $args ) ) :
		$day = $args['day'];
		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $day, $post_status, $category, $time ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id LEFT JOIN $wpdb->term_relationships ON $wpdb->posts.ID = $wpdb->term_relationships.object_id LEFT JOIN $wpdb->term_taxonomy USING(term_taxonomy_id) WHERE (post_status = %s OR 1 = %d) AND day = %d {$category} {$time} GROUP BY id ORDER BY start", array( $post_status_value, $post_status, $day ) ) );
			wp_cache_set( $cache_key, $courses );
		}
	endif;

	if ( array_key_exists( 'date', $args ) ) :
		$date = $args['date'];
		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $date, $post_status, $category, $time ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id LEFT JOIN $wpdb->term_relationships ON $wpdb->posts.ID = $wpdb->term_relationships.object_id LEFT JOIN $wpdb->term_taxonomy USING(term_taxonomy_id) WHERE (post_status = %s OR 1 = %d) AND date = %s {$category} {$time} GROUP BY id ORDER BY start", array( $post_status_value, $post_status, $date ) ) );
			wp_cache_set( $cache_key, $courses );
		}
	endif;

	if ( array_key_exists( 'user_id', $args ) ) :
		$user_id = $args['user_id'];
		$cache_key = 'cbs_get_courses_'.md5( serialize( array( $user_id, $post_status, $category, $time ) ) );
		$courses = wp_cache_get( $cache_key );

		if ( false === $courses ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$courses = $wpdb->get_results( $wpdb->prepare( "SELECT {$wpdb->prefix}cbs_data.id AS id, post_id, post_title, day, date, start, end, user_id FROM $wpdb->posts JOIN {$wpdb->prefix}cbs_data ON $wpdb->posts.ID = {$wpdb->prefix}cbs_data.post_id LEFT JOIN $wpdb->term_relationships ON $wpdb->posts.ID = $wpdb->term_relationships.object_id LEFT JOIN $wpdb->term_taxonomy USING(term_taxonomy_id) WHERE (post_status = %s OR 1 = %d) AND user_id = %d {$category} {$time} GROUP BY id ORDER BY day", array( $post_status_value, $post_status, $user_id ) ) );
			wp_cache_set( $cache_key, $courses );
		}
	endif;

	return $courses;
}

function cbs_has_courses( $args ) {
	$courses = cbs_get_courses( $args );
	if ( empty( $courses ) )
		return false;

	return true;
}

function cbs_get_weekday( $course_day, $date = '' ) {
	if ( $course_day != 99 )
		$date = 'Sunday +'.$course_day.' days';

	$weekday = strtotime( $date );
	return date_i18n( 'l', $weekday );
}

function cbs_get_weekday_permalink( $course_day, $date = '' ) {
	$post = (object) array( 'post_type' => 'course' );
	$custom_slug = cbs_course_permalink( get_option( 'course_booking_system_custom_slug', 'course' ), $post );
	$permalink = site_url( $custom_slug.'/?weekday='.$course_day );

	if ( !empty( $date ) )
		$permalink .= '&date='.$date;

	return $permalink;
}

function cbs_get_substitute_id( $course_id, $date ) {
	global $wpdb;

	$return = 0;
	$cache_key = 'cbs_get_substitute_id_'.md5( serialize( array( $course_id, $date ) ) );
	$substitutes = wp_cache_get( $cache_key );

	if ( false === $substitutes ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$substitutes = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_substitutes WHERE course_id = %d AND date = %s LIMIT 1", array( $course_id, $date ) ) );
		wp_cache_set( $cache_key, $substitutes );
	}

	foreach ( $substitutes AS $substitute )
		$return = $substitute->user_id;

	return $return;
}

function cbs_get_attendance_abo( $course_id, $date ) {
	global $wpdb;

	$return = 0;
	$cache_key = 'cbs_get_attendance_abo_'.md5( serialize( array( $course_id, $date ) ) );
	$abos = wp_cache_get( $cache_key );

	if ( false === $abos ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$abos = $wpdb->get_results( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d) OR (meta_key = %s AND meta_value = %d)", array( 'abo_course', $course_id, 'abo_course_2', $course_id, 'abo_course_3', $course_id, 'abo_course_4', $course_id, 'abo_course_5', $course_id, 'abo_course_6', $course_id, 'abo_course_7', $course_id, 'abo_course_8', $course_id, 'abo_course_9', $course_id, 'abo_course_10', $course_id ) ) );
		wp_cache_set( $cache_key, $abos );
	}

	foreach ( $abos as $abo ) {
		$abo_start = get_the_author_meta( 'abo_start', $abo->user_id );
		$abo_expire = get_the_author_meta( 'abo_expire', $abo->user_id );
		$abo_alternate = get_the_author_meta( 'abo_alternate', $abo->user_id );
		$abo_alternate = explode( ',', $abo_alternate );
		if ( $abo_start <= $date && $abo_expire >= $date && !in_array( $date, $abo_alternate ) )
			$return++;
	}

	return $return;
}

function cbs_get_attendance_booking( $course_id, $date ) {
	global $wpdb;

	$cache_key = 'cbs_get_attendance_booking_'.md5( serialize( array( $course_id, $date ) ) );
	$bookings = wp_cache_get( $cache_key );

	if ( false === $bookings ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_bookings WHERE course_id = %d AND date = %s", array( $course_id, $date ) ) );
		wp_cache_set( $cache_key, $bookings );
	}

	return count( $bookings );
}

function cbs_get_attendance( $course_id, $date ) {
	global $wpdb;

	$return = 0;
	$cache_key = 'cbs_get_attendance_'.md5( serialize( array( $course_id, $date ) ) );
	$attendances = wp_cache_get( $cache_key );

	if ( false === $attendances ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$attendances = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_attendances WHERE course_id = %d AND date = %s LIMIT 1", array( $course_id, $date ) ) );
		wp_cache_set( $cache_key, $attendances );
	}

	foreach ( $attendances AS $attendance )
		$return = $attendance->attendance;

	return $return;
}

function cbs_attendance( $course_id, $date, $echo = true ) {
	global $wpdb;

	$courses = cbs_get_courses( array(
		'id' => $course_id
	) );
	foreach ( $courses as $course )
		$id = $course->post_id;

	$attendance = !empty( cbs_get_attendance( $course_id, $date ) ) ? cbs_get_attendance( $course_id, $date ) : get_post_meta( $id, 'attendance', true );
	if ( $attendance < 0 )
		$attendance = 0;

	$attendance_count = 0;
	if ( cbs_get_attendance_abo( $course_id, $date ) )
		$attendance_count += cbs_get_attendance_abo( $course_id, $date );

	if ( cbs_get_attendance_booking( $course_id, $date ) )
		$attendance_count += cbs_get_attendance_booking( $course_id, $date );

	$total = intval( $attendance ) - intval( $attendance_count );
	/* if ( $total < 0 )
		$total = 0; */

	if ( $total > 5 )
		$content = __( 'Availability:', 'course-booking-system' ).' '.sprintf( __( 'more than 5', 'course-booking-system' ), ( intval( $attendance ) - intval( $attendance_count ) ) );
	else
		$content = __( 'Availability:', 'course-booking-system' ).' '.$total;

	$content .= '<time datetime="'.$date.'">'.$date.'</time>';

	if ( $echo )
		echo wp_kses_post( $content );

	return $content;
}

// Whether the course takes place on this date: one-off courses on their date, all others on their weekday. A request can carry any date, so the AJAX functions check it with this.
function cbs_is_course_date( $course, $date ) {
	if ( !preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || gmdate( 'Y-m-d', strtotime( $date ) ) !== $date )
		return false;

	if ( $course->day == 99 )
		return $course->date == $date;

	// The same weekday the single course view derives from the day of the course
	return gmdate( 'l', strtotime( $date ) ) === gmdate( 'l', strtotime( 'Sunday +'.intval( $course->day ).' days' ) );
}

// Whether the date belongs to a subscription of the user for this course
function cbs_is_abo_date( $user_id, $course, $date ) {
	$abo_courses = array();
	foreach ( array( '', '_2', '_3', '_4', '_5', '_6', '_7', '_8', '_9', '_10' ) as $suffix )
		$abo_courses[] = intval( get_the_author_meta( 'abo_course'.$suffix, $user_id ) );

	if ( !in_array( intval( $course->id ), $abo_courses, true ) )
		return false;

	return cbs_is_course_date( $course, $date ) && get_the_author_meta( 'abo_start', $user_id ) <= $date && get_the_author_meta( 'abo_expire', $user_id ) >= $date;
}

// Price level of the subscription of the user: stored when a subscription is redeemed, for older subscriptions taken from the last order like the account did before. Empty if unknown.
function cbs_get_subscription_price_level( $user_id ) {
	$price_level = get_user_meta( $user_id, 'abo_price_level', true );
	if ( !empty( $price_level ) || !class_exists( 'WC_Customer' ) )
		return $price_level;

	$order = ( new WC_Customer( $user_id ) )->get_last_order();
	if ( $order )
		foreach ( $order->get_items() as $item )
			$price_level = get_post_meta( $item->get_product_id(), '_subscription_price_level', true );

	return $price_level;
}

// Why a customer cannot book the course on this date, or an empty string. These are the rules of the single course view: its buttons are only shown for bookable dates, but a booking request can be sent without them. The waiting list is for full courses, so it skips the capacity.
function cbs_get_booking_error( $course, $date, $capacity = true ) {
	global $wpdb;

	if ( !cbs_is_course_date( $course, $date ) || !empty( get_post_meta( $course->post_id, 'timetable_custom_url', true ) ) )
		return __( 'Nonce is not valid.', 'course-booking-system' );

	// Weekly courses are offered from the opening or their first date for the number of weeks set as booking in advance
	$booking_in_advance = intval( apply_filters( 'cbs_booking_in_advance', get_option( 'course_booking_system_booking_in_advance' ) ) );
	if ( $course->day != 99 && $booking_in_advance > 0 ) {
		$opening    = get_option( 'course_booking_system_opening' );
		$start_date = gmdate( 'Y-m-d' );
		if ( !empty( $opening ) && $opening > $start_date )
			$start_date = $opening;
		elseif ( !empty( $course->date ) && $course->date > $start_date )
			$start_date = $course->date;

		if ( $date < $start_date || $date > gmdate( 'Y-m-d', strtotime( $start_date.' +'.$booking_in_advance.' weeks' ) ) )
			return __( 'Nonce is not valid.', 'course-booking-system' );
	}

	if ( current_time( 'timestamp' ) > strtotime( $date.' '.$course->start.' +15 minutes' ) )
		return __( 'The course is in the past and can no longer be booked.', 'course-booking-system' );

	$holiday_start   = get_option( 'course_booking_system_holiday_start' );
	$holiday_end     = get_option( 'course_booking_system_holiday_end' );
	$holiday_start_2 = get_option( 'course_booking_system_holiday_start_2' );
	$holiday_end_2   = get_option( 'course_booking_system_holiday_end_2' );
	if ( ( $date >= $holiday_start && $date <= $holiday_end ) || ( $date >= $holiday_start_2 && $date <= $holiday_end_2 ) || cbs_is_holiday( gmdate( 'd', strtotime( $date ) ), gmdate( 'm', strtotime( $date ) ), gmdate( 'Y', strtotime( $date ) ) ) )
		return __( 'Holiday. Course does not take place.', 'course-booking-system' );

	$substitute_id = cbs_get_substitute_id( $course->id, $date );
	if ( $substitute_id == 99999 || ( empty( $substitute_id ) && ( $course->user_id == 99999 || $course->user_id == -1 || empty( $course->user_id ) ) ) )
		return __( 'Course is cancelled', 'course-booking-system' );

	if ( !$capacity )
		return '';

	// Counted directly, the cached number could be outdated
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$bookings   = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cbs_bookings WHERE course_id = %d AND date = %s", array( $course->id, $date ) ) );
	$attendance = !empty( cbs_get_attendance( $course->id, $date ) ) ? cbs_get_attendance( $course->id, $date ) : get_post_meta( $course->post_id, 'attendance', true );
	if ( cbs_get_attendance_abo( $course->id, $date ) + $bookings >= $attendance )
		return __( 'Unfortunately, this course has already reached the maximum number of participants. If you are still interested in this course, you can sign up for the waiting list. You will then be informed by email as soon as a place is available.', 'course-booking-system' );

	return '';
}

function cbs_get_note( $course_id, $date ) {
	global $wpdb;

	$return = 0;
	$cache_key = 'cbs_get_note_'.md5( serialize( array( $course_id, $date ) ) );
	$notes = wp_cache_get( $cache_key );

	if ( false === $notes ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$notes = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_notes WHERE course_id = %d AND date = %s LIMIT 1", array( $course_id, $date ) ) );
		wp_cache_set( $cache_key, $notes );
	}

	foreach ( $notes AS $note )
		$return = $note->note;

	return $return;
}

function cbs_log( $user_id, $card_name, $card, $course_id, $action ) {
	global $wpdb;
	$table_name = $wpdb->prefix.'cbs_logs';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ) == $table_name ) {
		$wpdb->insert( $table_name,
			array( 'user_id' => $user_id, 'card_name' => $card_name, 'card' => $card, 'course_id' => $course_id, 'action' => $action ),
			array( '%d', '%s', '%d', '%d', '%s' )
		);
	}
}

function cbs_bookings_table_filter() {
	$allowed_html = array_merge( wp_kses_allowed_html( 'post' ), array(
		'a' => array( 'href' => true, 'class' => true, 'title' => true, 'tabindex' => true, 'data-id' => true, 'data-date' => true, 'data-user' => true , 'data-booking' => true, 'data-goodwill' => true ),
		'input' => array( 'type' => true, 'class' => true, 'autocomplete' => true, 'autocorrect' => true, 'autocapitalize' => true, 'spellcheck' => true, 'tabindex' => true, 'data-id' => true, 'data-date' => true ),
		'tr' => array(),
		'td' => array( 'class' => true ),
		'span' => array( 'class' => true ),
	) );

	return $allowed_html;
}

function cbs_data_options_table_filter() {
	$allowed_html = array(
		'div' => array(
			'id'    => true,
			'class' => true,
		),

		'table' => array(
			'id'    => true,
			'class' => true,
		),

		'thead' => array(),
		'tbody' => array(),
		'tr'    => array(),

		'th' => array(),
		'td' => array(),

		'a' => array(
			'href'  => true,
			'class' => true,
		),

		'select' => array(
			'id'    => true,
			'name'  => true,
			'class' => true,
		),

		'option' => array(
			'value'    => true,
			'selected' => true,
		),

		'input' => array(
			'type'     => true,
			'name'     => true,
			'value'    => true,
			'class'    => true,
			'id'       => true,
			'required' => true,
		),
	);

	return $allowed_html;
}

// Recipient of an email. wp_mail() splits the recipients at commas, so the name must not contain one: otherwise customers could add foreign addresses with their own name.
function cbs_get_email_recipient( $user ) {
	if ( !$user )
		return '';

	$name = trim( preg_replace( '/[,;<>"\s]+/', ' ', $user->first_name.' '.$user->last_name ) );
	return $name.' <'.$user->user_email.'>';
}

function cbs_format_email_body_to_sms( $body ) {
	$body = str_replace( '</p>', ' ', $body );
	$body = wp_strip_all_tags( $body );
	// An SMS is plain text, so entities coming from the email body have to become real characters again
	$body = wp_specialchars_decode( $body, ENT_QUOTES );
	// The pipe separates the parameters of the gateway, so it must not appear inside the message
	$body = str_replace( '|', '-', $body );
	// Dashes other than the hyphen are missing from the GSM-7 alphabet and would switch the whole message to UCS-2, which shortens a segment from 153 to 67 characters
	$body = str_replace( array( '–', '—' ), '-', $body );

	return $body;
}

function cbs_format_phone_to_sms( $phone ) {
	// The number comes from user input, so strip the separator of the gateway to keep it from adding parameters
	return str_replace( '|', '', $phone );
}

function cbs_get_timezones() {
	$time_zones = array(
		0 => 'Africa/Abidjan',
		1 => 'Africa/Accra',
		2 => 'Africa/Addis_Ababa',
		3 => 'Africa/Algiers',
		4 => 'Africa/Asmara',
		5 => 'Africa/Asmera',
		6 => 'Africa/Bamako',
		7 => 'Africa/Bangui',
		8 => 'Africa/Banjul',
		9 => 'Africa/Bissau',
		10 => 'Africa/Blantyre',
		11 => 'Africa/Brazzaville',
		12 => 'Africa/Bujumbura',
		13 => 'Africa/Cairo',
		14 => 'Africa/Casablanca',
		15 => 'Africa/Ceuta',
		16 => 'Africa/Conakry',
		17 => 'Africa/Dakar',
		18 => 'Africa/Dar_es_Salaam',
		19 => 'Africa/Djibouti',
		20 => 'Africa/Douala',
		21 => 'Africa/El_Aaiun',
		22 => 'Africa/Freetown',
		23 => 'Africa/Gaborone',
		24 => 'Africa/Harare',
		25 => 'Africa/Johannesburg',
		26 => 'Africa/Juba',
		27 => 'Africa/Kampala',
		28 => 'Africa/Khartoum',
		29 => 'Africa/Kigali',
		30 => 'Africa/Kinshasa',
		31 => 'Africa/Lagos',
		32 => 'Africa/Libreville',
		33 => 'Africa/Lome',
		34 => 'Africa/Luanda',
		35 => 'Africa/Lubumbashi',
		36 => 'Africa/Lusaka',
		37 => 'Africa/Malabo',
		38 => 'Africa/Maputo',
		39 => 'Africa/Maseru',
		40 => 'Africa/Mbabane',
		41 => 'Africa/Mogadishu',
		42 => 'Africa/Monrovia',
		43 => 'Africa/Nairobi',
		44 => 'Africa/Ndjamena',
		45 => 'Africa/Niamey',
		46 => 'Africa/Nouakchott',
		47 => 'Africa/Ouagadougou',
		48 => 'Africa/Porto-Novo',
		49 => 'Africa/Sao_Tome',
		50 => 'Africa/Timbuktu',
		51 => 'Africa/Tripoli',
		52 => 'Africa/Tunis',
		53 => 'Africa/Windhoek',
		54 => 'America/Adak',
		55 => 'America/Anchorage',
		56 => 'America/Anguilla',
		57 => 'America/Antigua',
		58 => 'America/Araguaina',
		59 => 'America/Argentina/Buenos_Aires',
		60 => 'America/Argentina/Catamarca',
		61 => 'America/Argentina/ComodRivadavia',
		62 => 'America/Argentina/Cordoba',
		63 => 'America/Argentina/Jujuy',
		64 => 'America/Argentina/La_Rioja',
		65 => 'America/Argentina/Mendoza',
		66 => 'America/Argentina/Rio_Gallegos',
		67 => 'America/Argentina/Salta',
		68 => 'America/Argentina/San_Juan',
		69 => 'America/Argentina/San_Luis',
		70 => 'America/Argentina/Tucuman',
		71 => 'America/Argentina/Ushuaia',
		72 => 'America/Aruba',
		73 => 'America/Asuncion',
		74 => 'America/Atikokan',
		75 => 'America/Atka',
		76 => 'America/Bahia',
		77 => 'America/Bahia_Banderas',
		78 => 'America/Barbados',
		79 => 'America/Belem',
		80 => 'America/Belize',
		81 => 'America/Blanc-Sablon',
		82 => 'America/Boa_Vista',
		83 => 'America/Bogota',
		84 => 'America/Boise',
		85 => 'America/Buenos_Aires',
		86 => 'America/Cambridge_Bay',
		87 => 'America/Campo_Grande',
		88 => 'America/Cancun',
		89 => 'America/Caracas',
		90 => 'America/Catamarca',
		91 => 'America/Cayenne',
		92 => 'America/Cayman',
		93 => 'America/Chicago',
		94 => 'America/Chihuahua',
		95 => 'America/Coral_Harbour',
		96 => 'America/Cordoba',
		97 => 'America/Costa_Rica',
		98 => 'America/Creston',
		99 => 'America/Cuiaba',
		100 => 'America/Curacao',
		101 => 'America/Danmarkshavn',
		102 => 'America/Dawson',
		103 => 'America/Dawson_Creek',
		104 => 'America/Denver',
		105 => 'America/Detroit',
		106 => 'America/Dominica',
		107 => 'America/Edmonton',
		108 => 'America/Eirunepe',
		109 => 'America/El_Salvador',
		110 => 'America/Ensenada',
		111 => 'America/Fort_Nelson',
		112 => 'America/Fort_Wayne',
		113 => 'America/Fortaleza',
		114 => 'America/Glace_Bay',
		115 => 'America/Godthab',
		116 => 'America/Goose_Bay',
		117 => 'America/Grand_Turk',
		118 => 'America/Grenada',
		119 => 'America/Guadeloupe',
		120 => 'America/Guatemala',
		121 => 'America/Guayaquil',
		122 => 'America/Guyana',
		123 => 'America/Halifax',
		124 => 'America/Havana',
		125 => 'America/Hermosillo',
		126 => 'America/Indiana/Indianapolis',
		127 => 'America/Indiana/Knox',
		128 => 'America/Indiana/Marengo',
		129 => 'America/Indiana/Petersburg',
		130 => 'America/Indiana/Tell_City',
		131 => 'America/Indiana/Vevay',
		132 => 'America/Indiana/Vincennes',
		133 => 'America/Indiana/Winamac',
		134 => 'America/Indianapolis',
		135 => 'America/Inuvik',
		136 => 'America/Iqaluit',
		137 => 'America/Jamaica',
		138 => 'America/Jujuy',
		139 => 'America/Juneau',
		140 => 'America/Kentucky/Louisville',
		141 => 'America/Kentucky/Monticello',
		142 => 'America/Knox_IN',
		143 => 'America/Kralendijk',
		144 => 'America/La_Paz',
		145 => 'America/Lima',
		146 => 'America/Los_Angeles',
		147 => 'America/Louisville',
		148 => 'America/Lower_Princes',
		149 => 'America/Maceio',
		150 => 'America/Managua',
		151 => 'America/Manaus',
		152 => 'America/Marigot',
		153 => 'America/Martinique',
		154 => 'America/Matamoros',
		155 => 'America/Mazatlan',
		156 => 'America/Mendoza',
		157 => 'America/Menominee',
		158 => 'America/Merida',
		159 => 'America/Metlakatla',
		160 => 'America/Mexico_City',
		161 => 'America/Miquelon',
		162 => 'America/Moncton',
		163 => 'America/Monterrey',
		164 => 'America/Montevideo',
		165 => 'America/Montreal',
		166 => 'America/Montserrat',
		167 => 'America/Nassau',
		168 => 'America/New_York',
		169 => 'America/Nipigon',
		170 => 'America/Nome',
		171 => 'America/Noronha',
		172 => 'America/North_Dakota/Beulah',
		173 => 'America/North_Dakota/Center',
		174 => 'America/North_Dakota/New_Salem',
		175 => 'America/Ojinaga',
		176 => 'America/Panama',
		177 => 'America/Pangnirtung',
		178 => 'America/Paramaribo',
		179 => 'America/Phoenix',
		180 => 'America/Port-au-Prince',
		181 => 'America/Port_of_Spain',
		182 => 'America/Porto_Acre',
		183 => 'America/Porto_Velho',
		184 => 'America/Puerto_Rico',
		185 => 'America/Rainy_River',
		186 => 'America/Rankin_Inlet',
		187 => 'America/Recife',
		188 => 'America/Regina',
		189 => 'America/Resolute',
		190 => 'America/Rio_Branco',
		191 => 'America/Rosario',
		192 => 'America/Santa_Isabel',
		193 => 'America/Santarem',
		194 => 'America/Santiago',
		195 => 'America/Santo_Domingo',
		196 => 'America/Sao_Paulo',
		197 => 'America/Scoresbysund',
		198 => 'America/Shiprock',
		199 => 'America/Sitka',
		200 => 'America/St_Barthelemy',
		201 => 'America/St_Johns',
		202 => 'America/St_Kitts',
		203 => 'America/St_Lucia',
		204 => 'America/St_Thomas',
		205 => 'America/St_Vincent',
		206 => 'America/Swift_Current',
		207 => 'America/Tegucigalpa',
		208 => 'America/Thule',
		209 => 'America/Thunder_Bay',
		210 => 'America/Tijuana',
		211 => 'America/Toronto',
		212 => 'America/Tortola',
		213 => 'America/Vancouver',
		214 => 'America/Virgin',
		215 => 'America/Whitehorse',
		216 => 'America/Winnipeg',
		217 => 'America/Yakutat',
		218 => 'America/Yellowknife',
		219 => 'Antarctica/Casey',
		220 => 'Antarctica/Davis',
		221 => 'Antarctica/DumontDUrville',
		222 => 'Antarctica/Macquarie',
		223 => 'Antarctica/Mawson',
		224 => 'Antarctica/McMurdo',
		225 => 'Antarctica/Palmer',
		226 => 'Antarctica/Rothera',
		227 => 'Antarctica/South_Pole',
		228 => 'Antarctica/Syowa',
		229 => 'Antarctica/Troll',
		230 => 'Antarctica/Vostok',
		231 => 'Arctic/Longyearbyen',
		232 => 'Asia/Aden',
		233 => 'Asia/Almaty',
		234 => 'Asia/Amman',
		235 => 'Asia/Anadyr',
		236 => 'Asia/Aqtau',
		237 => 'Asia/Aqtobe',
		238 => 'Asia/Ashgabat',
		239 => 'Asia/Ashkhabad',
		240 => 'Asia/Baghdad',
		241 => 'Asia/Bahrain',
		242 => 'Asia/Baku',
		243 => 'Asia/Bangkok',
		244 => 'Asia/Beirut',
		245 => 'Asia/Bishkek',
		246 => 'Asia/Brunei',
		247 => 'Asia/Calcutta',
		248 => 'Asia/Chita',
		249 => 'Asia/Choibalsan',
		250 => 'Asia/Chongqing',
		251 => 'Asia/Chungking',
		252 => 'Asia/Colombo',
		253 => 'Asia/Dacca',
		254 => 'Asia/Damascus',
		255 => 'Asia/Dhaka',
		256 => 'Asia/Dili',
		257 => 'Asia/Dubai',
		258 => 'Asia/Dushanbe',
		259 => 'Asia/Gaza',
		260 => 'Asia/Harbin',
		261 => 'Asia/Hebron',
		262 => 'Asia/Ho_Chi_Minh',
		263 => 'Asia/Hong_Kong',
		264 => 'Asia/Hovd',
		265 => 'Asia/Irkutsk',
		266 => 'Asia/Istanbul',
		267 => 'Asia/Jakarta',
		268 => 'Asia/Jayapura',
		269 => 'Asia/Jerusalem',
		270 => 'Asia/Kabul',
		271 => 'Asia/Kamchatka',
		272 => 'Asia/Karachi',
		273 => 'Asia/Kashgar',
		274 => 'Asia/Kathmandu',
		275 => 'Asia/Katmandu',
		276 => 'Asia/Khandyga',
		277 => 'Asia/Kolkata',
		278 => 'Asia/Krasnoyarsk',
		279 => 'Asia/Kuala_Lumpur',
		280 => 'Asia/Kuching',
		281 => 'Asia/Kuwait',
		282 => 'Asia/Macao',
		283 => 'Asia/Macau',
		284 => 'Asia/Magadan',
		285 => 'Asia/Makassar',
		286 => 'Asia/Manila',
		287 => 'Asia/Muscat',
		288 => 'Asia/Nicosia',
		289 => 'Asia/Novokuznetsk',
		290 => 'Asia/Novosibirsk',
		291 => 'Asia/Omsk',
		292 => 'Asia/Oral',
		293 => 'Asia/Phnom_Penh',
		294 => 'Asia/Pontianak',
		295 => 'Asia/Pyongyang',
		296 => 'Asia/Qatar',
		297 => 'Asia/Qyzylorda',
		298 => 'Asia/Rangoon',
		299 => 'Asia/Riyadh',
		300 => 'Asia/Saigon',
		301 => 'Asia/Sakhalin',
		302 => 'Asia/Samarkand',
		303 => 'Asia/Seoul',
		304 => 'Asia/Shanghai',
		305 => 'Asia/Singapore',
		306 => 'Asia/Srednekolymsk',
		307 => 'Asia/Taipei',
		308 => 'Asia/Tashkent',
		309 => 'Asia/Tbilisi',
		310 => 'Asia/Tehran',
		311 => 'Asia/Tel_Aviv',
		312 => 'Asia/Thimbu',
		313 => 'Asia/Thimphu',
		314 => 'Asia/Tokyo',
		315 => 'Asia/Ujung_Pandang',
		316 => 'Asia/Ulaanbaatar',
		317 => 'Asia/Ulan_Bator',
		318 => 'Asia/Urumqi',
		319 => 'Asia/Ust-Nera',
		320 => 'Asia/Vientiane',
		321 => 'Asia/Vladivostok',
		322 => 'Asia/Yakutsk',
		323 => 'Asia/Yekaterinburg',
		324 => 'Asia/Yerevan',
		325 => 'Atlantic/Azores',
		326 => 'Atlantic/Bermuda',
		327 => 'Atlantic/Canary',
		328 => 'Atlantic/Cape_Verde',
		329 => 'Atlantic/Faeroe',
		330 => 'Atlantic/Faroe',
		331 => 'Atlantic/Jan_Mayen',
		332 => 'Atlantic/Madeira',
		333 => 'Atlantic/Reykjavik',
		334 => 'Atlantic/South_Georgia',
		335 => 'Atlantic/St_Helena',
		336 => 'Atlantic/Stanley',
		337 => 'Australia/ACT',
		338 => 'Australia/Adelaide',
		339 => 'Australia/Brisbane',
		340 => 'Australia/Broken_Hill',
		341 => 'Australia/Canberra',
		342 => 'Australia/Currie',
		343 => 'Australia/Darwin',
		344 => 'Australia/Eucla',
		345 => 'Australia/Hobart',
		346 => 'Australia/LHI',
		347 => 'Australia/Lindeman',
		348 => 'Australia/Lord_Howe',
		349 => 'Australia/Melbourne',
		350 => 'Australia/North',
		351 => 'Australia/NSW',
		352 => 'Australia/Perth',
		353 => 'Australia/Queensland',
		354 => 'Australia/South',
		355 => 'Australia/Sydney',
		356 => 'Australia/Tasmania',
		357 => 'Australia/Victoria',
		358 => 'Australia/West',
		359 => 'Australia/Yancowinna',
		360 => 'Europe/Amsterdam',
		361 => 'Europe/Andorra',
		362 => 'Europe/Athens',
		363 => 'Europe/Belfast',
		364 => 'Europe/Belgrade',
		365 => 'Europe/Berlin',
		366 => 'Europe/Bratislava',
		367 => 'Europe/Brussels',
		368 => 'Europe/Bucharest',
		369 => 'Europe/Budapest',
		370 => 'Europe/Busingen',
		371 => 'Europe/Chisinau',
		372 => 'Europe/Copenhagen',
		373 => 'Europe/Dublin',
		374 => 'Europe/Gibraltar',
		375 => 'Europe/Guernsey',
		376 => 'Europe/Helsinki',
		377 => 'Europe/Isle_of_Man',
		378 => 'Europe/Istanbul',
		379 => 'Europe/Jersey',
		380 => 'Europe/Kaliningrad',
		381 => 'Europe/Kiev',
		382 => 'Europe/Lisbon',
		383 => 'Europe/Ljubljana',
		384 => 'Europe/London',
		385 => 'Europe/Luxembourg',
		386 => 'Europe/Madrid',
		387 => 'Europe/Malta',
		388 => 'Europe/Mariehamn',
		389 => 'Europe/Minsk',
		390 => 'Europe/Monaco',
		391 => 'Europe/Moscow',
		392 => 'Europe/Nicosia',
		393 => 'Europe/Oslo',
		394 => 'Europe/Paris',
		395 => 'Europe/Podgorica',
		396 => 'Europe/Prague',
		397 => 'Europe/Riga',
		398 => 'Europe/Rome',
		399 => 'Europe/Samara',
		400 => 'Europe/San_Marino',
		401 => 'Europe/Sarajevo',
		402 => 'Europe/Simferopol',
		403 => 'Europe/Skopje',
		404 => 'Europe/Sofia',
		405 => 'Europe/Stockholm',
		406 => 'Europe/Tallinn',
		407 => 'Europe/Tirane',
		408 => 'Europe/Tiraspol',
		409 => 'Europe/Uzhgorod',
		410 => 'Europe/Vaduz',
		411 => 'Europe/Vatican',
		412 => 'Europe/Vienna',
		413 => 'Europe/Vilnius',
		414 => 'Europe/Volgograd',
		415 => 'Europe/Warsaw',
		416 => 'Europe/Zagreb',
		417 => 'Europe/Zaporozhye',
		418 => 'Europe/Zurich',
		419 => 'Indian/Antananarivo',
		420 => 'Indian/Chagos',
		421 => 'Indian/Christmas',
		422 => 'Indian/Cocos',
		423 => 'Indian/Comoro',
		424 => 'Indian/Kerguelen',
		425 => 'Indian/Mahe',
		426 => 'Indian/Maldives',
		427 => 'Indian/Mauritius',
		428 => 'Indian/Mayotte',
		429 => 'Indian/Reunion',
		430 => 'Pacific/Apia',
		431 => 'Pacific/Auckland',
		432 => 'Pacific/Bougainville',
		433 => 'Pacific/Chatham',
		434 => 'Pacific/Chuuk',
		435 => 'Pacific/Easter',
		436 => 'Pacific/Efate',
		437 => 'Pacific/Enderbury',
		438 => 'Pacific/Fakaofo',
		439 => 'Pacific/Fiji',
		440 => 'Pacific/Funafuti',
		441 => 'Pacific/Galapagos',
		442 => 'Pacific/Gambier',
		443 => 'Pacific/Guadalcanal',
		444 => 'Pacific/Guam',
		445 => 'Pacific/Honolulu',
		446 => 'Pacific/Johnston',
		447 => 'Pacific/Kiritimati',
		448 => 'Pacific/Kosrae',
		449 => 'Pacific/Kwajalein',
		450 => 'Pacific/Majuro',
		451 => 'Pacific/Marquesas',
		452 => 'Pacific/Midway',
		453 => 'Pacific/Nauru',
		454 => 'Pacific/Niue',
		455 => 'Pacific/Norfolk',
		456 => 'Pacific/Noumea',
		457 => 'Pacific/Pago_Pago',
		458 => 'Pacific/Palau',
		459 => 'Pacific/Pitcairn',
		460 => 'Pacific/Pohnpei',
		461 => 'Pacific/Ponape',
		462 => 'Pacific/Port_Moresby',
		463 => 'Pacific/Rarotonga',
		464 => 'Pacific/Saipan',
		465 => 'Pacific/Samoa',
		466 => 'Pacific/Tahiti',
		467 => 'Pacific/Tarawa',
		468 => 'Pacific/Tongatapu',
		469 => 'Pacific/Truk',
		470 => 'Pacific/Wake',
		471 => 'Pacific/Wallis',
		472 => 'Pacific/Yap',
		473 => 'Brazil/Acre',
		474 => 'Brazil/DeNoronha',
		475 => 'Brazil/East',
		476 => 'Brazil/West',
		477 => 'Canada/Atlantic',
		478 => 'Canada/Central',
		479 => 'Canada/East-Saskatchewan',
		480 => 'Canada/Eastern',
		481 => 'Canada/Mountain',
		482 => 'Canada/Newfoundland',
		483 => 'Canada/Pacific',
		484 => 'Canada/Saskatchewan',
		485 => 'Canada/Yukon',
		486 => 'CET',
		487 => 'Chile/Continental',
		488 => 'Chile/EasterIsland',
		489 => 'CST6CDT',
		490 => 'Cuba',
		491 => 'EET',
		492 => 'Egypt',
		493 => 'Eire',
		494 => 'EST',
		495 => 'EST5EDT',
		496 => 'Etc/GMT',
		497 => 'Etc/GMT+0',
		498 => 'Etc/GMT+1',
		499 => 'Etc/GMT+10',
		500 => 'Etc/GMT+11',
		501 => 'Etc/GMT+12',
		502 => 'Etc/GMT+2',
		503 => 'Etc/GMT+3',
		504 => 'Etc/GMT+4',
		505 => 'Etc/GMT+5',
		506 => 'Etc/GMT+6',
		507 => 'Etc/GMT+7',
		508 => 'Etc/GMT+8',
		509 => 'Etc/GMT+9',
		510 => 'Etc/GMT-0',
		511 => 'Etc/GMT-1',
		512 => 'Etc/GMT-10',
		513 => 'Etc/GMT-11',
		514 => 'Etc/GMT-12',
		515 => 'Etc/GMT-13',
		516 => 'Etc/GMT-14',
		517 => 'Etc/GMT-2',
		518 => 'Etc/GMT-3',
		519 => 'Etc/GMT-4',
		520 => 'Etc/GMT-5',
		521 => 'Etc/GMT-6',
		522 => 'Etc/GMT-7',
		523 => 'Etc/GMT-8',
		524 => 'Etc/GMT-9',
		525 => 'Etc/GMT0',
		526 => 'Etc/Greenwich',
		527 => 'Etc/UCT',
		528 => 'Etc/Universal',
		529 => 'Etc/UTC',
		530 => 'Etc/Zulu',
		531 => 'Factory',
		532 => 'GB',
		533 => 'GB-Eire',
		534 => 'GMT',
		535 => 'GMT+0',
		536 => 'GMT-0',
		537 => 'GMT0',
		538 => 'Greenwich',
		539 => 'Hongkong',
		540 => 'HST',
		541 => 'Iceland',
		542 => 'Iran',
		543 => 'Israel',
		544 => 'Jamaica',
		545 => 'Japan',
		546 => 'Kwajalein',
		547 => 'Libya',
		548 => 'MET',
		549 => 'Mexico/BajaNorte',
		550 => 'Mexico/BajaSur',
		551 => 'Mexico/General',
		552 => 'MST',
		553 => 'MST7MDT',
		554 => 'Navajo',
		555 => 'NZ',
		556 => 'NZ-CHAT',
		557 => 'Poland',
		558 => 'Portugal',
		559 => 'PRC',
		560 => 'PST8PDT',
		561 => 'ROC',
		562 => 'ROK',
		563 => 'Singapore',
		564 => 'Turkey',
		565 => 'UCT',
		566 => 'Universal',
		567 => 'US/Alaska',
		568 => 'US/Aleutian',
		569 => 'US/Arizona',
		570 => 'US/Central',
		571 => 'US/East-Indiana',
		572 => 'US/Eastern',
		573 => 'US/Hawaii',
		574 => 'US/Indiana-Starke',
		575 => 'US/Michigan',
		576 => 'US/Mountain',
		577 => 'US/Pacific',
		578 => 'US/Pacific-New',
		579 => 'US/Samoa',
		580 => 'UTC',
		581 => 'W-SU',
		582 => 'WET',
		583 => 'Zulu',
	);

	return $time_zones;
}

function cbs_compile_post_type_capabilities( $singular = 'post', $plural = 'posts' ) {
	return [
		'edit_post'              => "edit_$singular",
		'read_post'              => "read_$singular",
		'delete_post'            => "delete_$singular",
		'edit_posts'             => "edit_$plural",
		'edit_others_posts'      => "edit_others_$plural",
		'publish_posts'          => "publish_$plural",
		'read_private_posts'     => "read_private_$plural",
		'read'                   => "read",
		'delete_posts'           => "delete_$plural",
		'delete_private_posts'   => "delete_private_$plural",
		'delete_published_posts' => "delete_published_$plural",
		'delete_others_posts'    => "delete_others_$plural",
		'edit_private_posts'     => "edit_private_$plural",
		'edit_published_posts'   => "edit_published_$plural",
		'create_posts'           => "edit_$plural",

		// Taxonomy
		'manage_terms' => 'manage_'.$singular.'_category',
		'edit_terms'   => 'edit_'.$singular.'_category',
		'delete_terms' => 'delete_'.$singular.'_category',
		'assign_terms' => 'assign_'.$singular.'_category',
	];
}

function cbs_email_template( $subject, $body ) {
	$language = str_replace( '_', '-', get_locale() );
	$blog_title = get_bloginfo( 'name' );
	$modern_design = get_option( 'woocommerce_feature_email_improvements_enabled', 'yes' );
	$header_alignment = get_option( 'woocommerce_email_header_alignment', 'left' );
	$font_family = get_option( 'woocommerce_email_font_family', 'Helvetica Neue, Helvetica, Roboto' );
	$woocommerce_email_header_image = get_option( 'woocommerce_email_header_image' );
	$woocommerce_email_header_image_width = get_option( 'woocommerce_email_header_image_width' );
	$woocommerce_email_base_color = get_option( 'woocommerce_email_base_color', '#96588a' );
	$woocommerce_email_background_color = get_option( 'woocommerce_email_background_color', '#f7f7f7' );
	$woocommerce_email_body_background_color = get_option( 'woocommerce_email_body_background_color', '#ffffff' );
	$woocommerce_email_text_color = get_option( 'woocommerce_email_text_color', '#3c3c3c' );

	$footer_text = get_option( 'woocommerce_email_footer_text', $blog_title );
	$footer_text = str_replace(
		array(
			'{site_title}',
			'{site_url}',
			'{store_email}',
			'{store_address}',
		),
		array(
			$blog_title,
			home_url(),
			get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ),
			implode( ', ', array_filter( array(
				get_option( 'woocommerce_store_address' ),
				get_option( 'woocommerce_store_address_2' ),
				get_option( 'woocommerce_store_postcode' ),
				get_option( 'woocommerce_store_city' )
			) ) )
		),
		$footer_text
	);

	if ( $modern_design == 'no' ) :
		if ( !empty( $woocommerce_email_header_image ) ) {
			$woocommerce_email_header_image = '
				<p style="margin-top: 0;">
					<img src="'.esc_url( $woocommerce_email_header_image ).'" alt="Logo" style="border: none; display: inline-block; font-size: 14px; font-weight: bold; height: auto; outline: none; text-decoration: none; text-transform: capitalize; vertical-align: middle; margin-left: 0; margin-right: 0;">
				</p>';
		}

		$email_template = '
			<!DOCTYPE html><html lang="'.esc_attr( $language ).'">
				<head>
					<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
					<meta content="width=device-width, initial-scale=1.0" name="viewport">
					<title>'.esc_html( $blog_title ).'</title>
					<style type="text/css">@media screen and (max-width: 600px){#header_wrapper{padding: 27px 36px !important; font-size: 24px;}#body_content table > tbody > tr > td{padding: 10px !important;}#body_content_inner{font-size: 10px !important;}}</style>
				</head>
				<body leftmargin="0" marginwidth="0" topmargin="0" marginheight="0" offset="0" style="background-color: '.esc_attr( $woocommerce_email_background_color ).'; padding: 0; text-align: center;" bgcolor="'.esc_attr( $woocommerce_email_background_color ).'">
					<table width="100%" id="outer_wrapper" style="background-color: '.esc_attr( $woocommerce_email_background_color ).';" bgcolor="'.esc_attr( $woocommerce_email_background_color ).'"><tr>
						<td><!-- Deliberately empty to support consistent sizing and layout across multiple email clients. --></td>
						<td width="600">
							<div id="wrapper" dir="ltr" style="margin: 0 auto; padding: 70px 0; width: 100%; max-width: 600px; -webkit-text-size-adjust: none;" width="100%">
								<table border="0" cellpadding="0" cellspacing="0" height="100%" width="100%">
									<tr>
										<td align="center" valign="top">
											<div id="template_header_image">'.$woocommerce_email_header_image.'</div>
											<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_container" style="background-color: '.esc_attr( $woocommerce_email_body_background_color ).'; border: 1px solid #dedede; box-shadow: 0 1px 4px rgba(0,0,0,.1); border-radius: 3px;" bgcolor="'.esc_attr( $woocommerce_email_body_background_color ).'">
												<tr>
													<td align="center" valign="top">
														<!-- Header -->
														<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_header" style="background-color: '.esc_attr( $woocommerce_email_base_color ).'; color: #fff; border-bottom: 0; font-weight: bold; line-height: 100%; vertical-align: middle; font-family: '.esc_attr( $font_family ).',Arial,sans-serif; border-radius: 3px 3px 0 0;" bgcolor="'.esc_attr( $woocommerce_email_base_color ).'"><tr>
															<td id="header_wrapper" style="padding: 36px 48px; display: block;">
																<h1 style="font-family: '.esc_attr( $font_family ).',Arial,sans-serif; font-size: 30px; font-weight: 300; line-height: 150%; margin: 0; text-align: left; text-shadow: 0 1px 0 #ab79a1; color: #fff; background-color: inherit;" bgcolor="inherit">'.esc_html( $subject ).'</h1>
															</td>
														</tr></table>
														<!-- End Header -->
													</td>
												</tr>
												<tr>
													<td align="center" valign="top">
														<!-- Body -->
														<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_body"><tr>
															<td valign="top" id="body_content" style="background-color: '.esc_attr( $woocommerce_email_body_background_color ).';" bgcolor="'.esc_attr( $woocommerce_email_body_background_color ).'">
																<!-- Content -->
																<table border="0" cellpadding="20" cellspacing="0" width="100%"><tr>
																	<td valign="top" style="padding: 48px 48px 32px;">
																		<div id="body_content_inner" style="color: '.esc_attr( $woocommerce_email_text_color ).'; font-family: '.esc_attr( $font_family ).',Arial,sans-serif; font-size: 14px; line-height: 150%; text-align: left;" align="left">'.wp_kses_post( $body ).'</div>
																	</td>
																</tr></table>
																<!-- End Content -->
															</td>
														</tr></table>
														<!-- End Body -->
													</td>
												</tr>
											</table>
										</td>
									</tr>
									<tr>
										<td align="center" valign="top">
											<!-- Footer -->
											<table border="0" cellpadding="10" cellspacing="0" width="100%" id="template_footer"><tr>
												<td valign="top" style="padding: 0; border-radius: 6px;">
													<table border="0" cellpadding="10" cellspacing="0" width="100%"><tr>
														<td colspan="2" valign="middle" id="credit" style="border-radius: 6px; border: 0; color: #8a8a8a; font-family: '.esc_attr( $font_family ).',Arial,sans-serif; font-size: 12px; line-height: 150%; text-align: center; padding: 24px 0;" align="center">
															<p style="margin: 0 0 16px;">'.wpautop( wptexturize( wp_kses_post( $footer_text ) ) ).'</p>
														</td>
													</tr></table>
												</td>
											</tr></table>
											<!-- End Footer -->
										</td>
									</tr>
								</table>
							</div>
						</td>
						<td><!-- Deliberately empty to support consistent sizing and layout across multiple email clients. --></td>
					</tr></table>
				</body>
			</html>';
	else :
		if ( !empty( $woocommerce_email_header_image ) )
			$woocommerce_email_header_image = '<p align="'.esc_attr( $header_alignment ).'" style="margin-bottom: 0; text-align: '.esc_attr( $header_alignment ).'; margin-top: 0;"><img src="'.esc_url( $woocommerce_email_header_image ).' " alt="'.esc_attr( $blog_title ).' border="0" width="'.esc_attr( $woocommerce_email_header_image_width ).'" style="border: none; display: inline-block; font-size: 14px; font-weight: bold; height: auto; outline: none; text-decoration: none; text-transform: capitalize; vertical-align: middle; margin-right: 24px; max-width: 100%; width: '.esc_attr( $woocommerce_email_header_image_width ).'px;"></p>';
		else
			$woocommerce_email_header_image = '<p class="email-logo-text" style="color: '.esc_attr( $woocommerce_email_base_color ).'; font-family: '.esc_attr( $font_family ).',Arial,sans-serif; font-size: 18px; margin-bottom: 0; text-align: '.esc_attr( $header_alignment ).';" align="left">'.esc_html( $blog_title ).'</p>';

		$email_template = '<html lang="'.esc_attr( $language ).'">
			<head>
				<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
				<meta content="width=device-width, initial-scale=1.0" name="viewport">
				<title>'.esc_html( $blog_title ).'</title>
				<style type="text/css">@media screen and (max-width: 600px){#header_wrapper{padding: 27px 36px !important; font-size: 24px;}#body_content table > tbody > tr > td{padding: 10px !important;}#body_content_inner{font-size: 10px !important;}}</style>
			</head>
			<body leftmargin="0" marginwidth="0" topmargin="0" marginheight="0" offset="0" style="background-color: '.esc_attr( $woocommerce_email_background_color ).'; padding: 0; text-align: center;" bgcolor="'.esc_attr( $woocommerce_email_background_color ).'">
				<table width="100%" id="outer_wrapper" style="background-color: '.esc_attr( $woocommerce_email_background_color ).';" bgcolor="'.esc_attr( $woocommerce_email_background_color ).'">
					<tr>
						<td><!-- Deliberately empty to support consistent sizing and layout across multiple email clients. --></td>
						<td width="600">
							<div id="wrapper" dir="ltr" style="margin: 0 auto; padding: 70px 0; width: 100%; max-width: 600px; -webkit-text-size-adjust: none;" width="100%">
								<table border="0" cellpadding="0" cellspacing="0" height="100%" width="100%" id="inner_wrapper" style="background-color: '.esc_attr( $woocommerce_email_body_background_color ).'; border-radius: 8px;" bgcolor="'.esc_attr( $woocommerce_email_body_background_color ).'">
									<tr>
										<td align="center" valign="top">
											<div id="template_header_image" style="padding: 32px 32px 0;">'.$woocommerce_email_header_image.'</div>
											<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_container" style="box-shadow: none; background-color: '.esc_attr( $woocommerce_email_body_background_color ).'; border: 0; border-radius: 3px;" bgcolor="'.esc_attr( $woocommerce_email_body_background_color ).'">
												<tr>
													<td align="center" valign="top">
														<!-- Header -->
														<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_header" style="background-color: '.esc_attr( $woocommerce_email_body_background_color ).'; color: '.esc_attr( $woocommerce_email_text_color ).'; border-bottom: 0; font-weight: bold; line-height: 100%; vertical-align: middle; font-family: '.esc_attr( $font_family ).',Arial,sans-serif; border-radius: 3px 3px 0 0;" bgcolor="'.esc_attr( $woocommerce_email_body_background_color ).'">
															<tr>
																<td id="header_wrapper" style="padding: 20px 32px 0; display: block;">
																	<h1 style="font-family: '.esc_attr( $font_family ).',Arial,sans-serif; font-size: 32px; font-weight: 700; letter-spacing: -1px; line-height: 120%; margin: 0; color: '.esc_attr( $woocommerce_email_text_color ).'; background-color: inherit; text-align: '.esc_attr( $header_alignment ).';" bgcolor="inherit">'.esc_html( $subject ).'</h1>
																</td>
															</tr>
														</table>
													</td>
												</tr>
												<tr>
													<td align="center" valign="top">
														<!-- Body -->
														<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_body">
															<tr>
																<td valign="top" id="body_content" style="background-color: '.esc_attr( $woocommerce_email_body_background_color ).';" bgcolor="'.esc_attr( $woocommerce_email_body_background_color ).'">
																	<!-- Content -->
																	<table border="0" cellpadding="20" cellspacing="0" width="100%">
																		<tr>
																			<td valign="top" style="padding: 20px 32px 32px;">
																				<div id="body_content_inner" style="color: '.esc_attr( $woocommerce_email_text_color ).'; font-family: '.esc_attr( $font_family ).',Arial,sans-serif; font-size: 16px; line-height: 150%; text-align: left;" align="left">'.wp_kses_post( $body ).'</div>
																			</td>
																		</tr>
																	</table>
																	<!-- End Content -->
																</td>
															</tr>
														</table>
														<!-- End Body -->
													</td>
												</tr>
											</table>
										</td>
									</tr>
									<tr>
										<td align="center" valign="top">
											<!-- Footer -->
											<table border="0" cellpadding="10" cellspacing="0" width="100%" id="template_footer">
												<tr>
													<td valign="top" style="padding: 0; border-radius: 0;">
														<table border="0" cellpadding="10" cellspacing="0" width="100%">
															<tr>
																<td colspan="2" valign="middle" id="credit" style="border-radius: 0; border: 0; border-top: 1px solid rgba(0,0,0,.2); font-family: '.esc_attr( $font_family ).',Arial,sans-serif; font-size: 12px; line-height: 140%; text-align: center; padding: 32px; color: '.esc_attr( $woocommerce_email_text_color ).';" align="center">
																	<p style="margin: 0;">'.wpautop( wptexturize( wp_kses_post( $footer_text ) ) ).'</p>
																</td>
															</tr>
														</table>
													</td>
												</tr>
											</table>
											<!-- End Footer -->
										</td>
									</tr>
								</table>
							</div>
						</td>
						<td><!-- Deliberately empty to support consistent sizing and layout across multiple email clients. --></td>
					</tr>
				</table>
			</body>
			</html>';
	endif;

	return $email_template;
}

if ( !function_exists( 'woocommerce_wp_multi_select' ) ) {
	function woocommerce_wp_multi_select( $field, $variation_id = 0 ) {
		global $thepostid, $post;

		if ( $variation_id == 0 )
			$the_id = empty( $thepostid ) ? $post->ID : $thepostid;
		else
			$the_id = $variation_id;

		$field['class']         = isset( $field['class'] ) ? $field['class'] : 'select short';
		$field['wrapper_class'] = isset( $field['wrapper_class'] ) ? $field['wrapper_class'] : '';
		$field['name']          = isset( $field['name'] ) ? $field['name'] : $field['id'];

		$meta_data = maybe_unserialize( get_post_meta( $the_id, $field['id'], true ) );
		$meta_data = $meta_data ? $meta_data : array();

		$field['value'] = isset( $field['value'] ) ? $field['value'] : $meta_data;

		echo '<p class="form-field '.esc_attr( $field['id'] ).'_field '.esc_attr( $field['wrapper_class'] ).'"><label for="'.esc_attr( $field['id'] ).'">'.wp_kses_post( $field['label'] ).'</label><select id="'.esc_attr( $field['id'] ).'" name="'.esc_attr( $field['name'] ).'" class="'.esc_attr( $field['class'] ).'" multiple="multiple">';

		foreach ( $field['options'] as $key => $value )
			echo '<option value="'.esc_attr( $key ).'" '.( in_array( $key, $field['value'] ) ? 'selected="selected"' : '' ).'>'.esc_html( $value ).'</option>';

		echo '</select>';
		echo '<span class="description"><a href="javascript:void(0);" onclick="jQuery( \'#'.esc_attr( $field['id'] ).'\' ).prop( \'selectedIndex\', -1 );">'.esc_html__( 'Reset selection', 'course-booking-system' ).'</a></span>';
		if ( !empty( $field['description'] ) ) {
			if ( isset( $field['desc_tip'] ) && false !== $field['desc_tip'] )
				echo '<span class="woocommerce-help-tip help_tip" data-tip="'.esc_attr( $field['description'] ).'"></span>';
			else
				echo '<span class="description">'.wp_kses_post( $field['description'] ).'</span>';
		}
	}
}