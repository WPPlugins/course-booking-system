<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Personal data of the plugin for Tools › Export Personal Data and Erase Personal Data. Bookings, cancellations and the card log are kept for the statistics, they hold the user ID only. Default excluded. Include it if necessary by commenting it in via the main plugin file.

// User meta of the plugin. The billing fields belong to WooCommerce, which exports and erases them itself.
function cbs_privacy_user_meta_keys() {
	$keys = array( 'birthday', 'notifications', 'abo', 'abo_2', 'abo_3', 'abo_10', 'abo_start', 'abo_expire', 'abo_alternate', 'abo_price_level', 'abo_course' );
	foreach ( range( 2, 10 ) as $i )
		$keys[] = 'abo_course_'.$i;
	foreach ( array( '', '_2', '_3', '_4', '_5' ) as $suffix )
		array_push( $keys, 'card'.$suffix, 'expire'.$suffix, 'flat'.$suffix, 'flat_expire'.$suffix );

	return $keys;
}

// Title and time of a time slot, also for courses that are no longer published
function cbs_privacy_course_name( $course_id ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$course = $wpdb->get_row( $wpdb->prepare( "SELECT post_id, start, end FROM {$wpdb->prefix}cbs_data WHERE id = %d", $course_id ) );
	if ( empty( $course ) || '' === get_the_title( $course->post_id ) )
		return '#'.$course_id;

	return get_the_title( $course->post_id ).', '.wp_strip_all_tags( cbs_get_time_formatted( $course->start, $course->end ) );
}

function cbs_privacy_exporter( $email ) {
	global $wpdb;
	$data = array();
	$user = get_user_by( 'email', $email );

	if ( $user ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$groups = array(
			'cbs_bookings'      => array( __( 'Bookings', 'course-booking-system' ), $wpdb->get_results( $wpdb->prepare( "SELECT course_id, date FROM {$wpdb->prefix}cbs_bookings WHERE user_id = %d ORDER BY date", $user->ID ) ) ),
			'cbs_waitlists'     => array( __( 'Waiting list', 'course-booking-system' ), $wpdb->get_results( $wpdb->prepare( "SELECT course_id, date FROM {$wpdb->prefix}cbs_waitlists WHERE user_id = %d ORDER BY date", $user->ID ) ) ),
			'cbs_cancellations' => array( __( 'Cancellations', 'course-booking-system' ), $wpdb->get_results( $wpdb->prepare( "SELECT course_id, date FROM {$wpdb->prefix}cbs_cancellations WHERE user_id = %d ORDER BY date", $user->ID ) ) ),
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( $groups as $table => $group ) {
			foreach ( $group[1] as $i => $row )
				$data[] = array(
					'group_id'    => $table,
					'group_label' => $group[0],
					'item_id'     => $table.'-'.$i,
					'data'        => array(
						array( 'name' => __( 'Course', 'course-booking-system' ), 'value' => cbs_privacy_course_name( $row->course_id ) ),
						array( 'name' => __( 'Date', 'course-booking-system' ), 'value' => $row->date ),
					),
				);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$logs = $wpdb->get_results( $wpdb->prepare( "SELECT card_name, card, course_id, action, timestamp FROM {$wpdb->prefix}cbs_logs WHERE user_id = %d ORDER BY timestamp", $user->ID ) );
		foreach ( $logs as $i => $log )
			$data[] = array(
				'group_id'    => 'cbs_logs',
				'group_label' => __( 'Logs', 'course-booking-system' ),
				'item_id'     => 'cbs_logs-'.$i,
				'data'        => array(
					array( 'name' => __( 'Date', 'course-booking-system' ), 'value' => $log->timestamp ),
					array( 'name' => __( 'Action', 'course-booking-system' ), 'value' => $log->action ),
					array( 'name' => __( 'Card', 'course-booking-system' ), 'value' => $log->card_name.': '.$log->card ),
					array( 'name' => __( 'Course', 'course-booking-system' ), 'value' => $log->course_id ? cbs_privacy_course_name( $log->course_id ) : '' ),
				),
			);

		$meta = array();
		foreach ( cbs_privacy_user_meta_keys() as $key ) {
			$value = get_user_meta( $user->ID, $key, true );
			if ( '' !== $value && array() !== $value )
				$meta[] = array( 'name' => $key, 'value' => is_array( $value ) ? implode( ', ', $value ) : $value );
		}
		if ( $meta )
			$data[] = array( 'group_id' => 'cbs_profile', 'group_label' => __( 'Course Booking System', 'course-booking-system' ), 'item_id' => 'cbs_profile', 'data' => $meta );
	}

	return array( 'data' => $data, 'done' => true );
}

function cbs_privacy_eraser( $email ) {
	global $wpdb;
	$removed = false;
	$user = get_user_by( 'email', $email );

	if ( $user ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$removed = $wpdb->delete( $wpdb->prefix.'cbs_waitlists', array( 'user_id' => $user->ID ), array( '%d' ) ) || $removed;
		foreach ( cbs_privacy_user_meta_keys() as $key )
			$removed = delete_user_meta( $user->ID, $key ) || $removed;
	}

	// The log of a referred customer names the email address of the referrer
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$removed = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}cbs_logs SET action = REPLACE( action, %s, %s ) WHERE action LIKE %s", array( $email, wp_privacy_anonymize_data( 'email' ), '%'.$wpdb->esc_like( $email ).'%' ) ) ) || $removed;

	return array( 'items_removed' => $removed, 'items_retained' => (bool) $user, 'messages' => $user ? array( __( 'Bookings, cancellations and the card log are kept for the statistics. They contain the user ID only.', 'course-booking-system' ) ) : array(), 'done' => true );
}

function cbs_privacy_register_exporter( $exporters ) {
	$exporters['course-booking-system'] = array( 'exporter_friendly_name' => __( 'Course Booking System', 'course-booking-system' ), 'callback' => 'cbs_privacy_exporter' );
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'cbs_privacy_register_exporter' );

function cbs_privacy_register_eraser( $erasers ) {
	$erasers['course-booking-system'] = array( 'eraser_friendly_name' => __( 'Course Booking System', 'course-booking-system' ), 'callback' => 'cbs_privacy_eraser' );
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'cbs_privacy_register_eraser' );
