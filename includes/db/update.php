<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function cbs_update() {
	global $wpdb;
	global $cbs_db_version;

	// Version 5.4
	$args = array(
		'limit' => -1,
		'type' => 'simple'
	);
	$products = wc_get_products( $args );
	foreach ( $products AS $product ) :
		$product_id = $product->get_id();
		$redeem_price_level = get_post_meta( $product_id, '_redeem_price_level', true );
		$redeem_quantity = get_post_meta( $product_id, '_redeem_quantity', true );
		$redeem_expiry = get_post_meta( $product_id, '_redeem_expiry', true );
		$redeem_expiry_end = get_post_meta( $product_id, '_redeem_expiry_end', true );
		if ( !empty( $redeem_price_level ) && !empty( $redeem_quantity ) && ( !empty( $redeem_expiry ) || !empty( $redeem_expiry_end ) ) )
			wp_set_object_terms( $product_id, 'redeem', 'product_type' );
	endforeach;

	// Version 5.0
	/* $table_name = $wpdb->prefix."mp_timetable_attendances";
	if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) :
		$rename_table_query = $wpdb->prepare( "RENAME TABLE %s TO {$wpdb->prefix}cbs_attendances", $table_name );
		$wpdb->query( $rename_table_query );
	endif;

	$table_name = $wpdb->prefix."mp_timetable_bookings";
	if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) :
		$rename_table_query = $wpdb->prepare( "RENAME TABLE %s TO {$wpdb->prefix}cbs_bookings", $table_name );
		$wpdb->query( $rename_table_query );
	endif;

	$table_name = $wpdb->prefix."mp_timetable_cancellations";
	if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) :
		$rename_table_query = $wpdb->prepare( "RENAME TABLE %s TO {$wpdb->prefix}cbs_cancellations", $table_name );
		$wpdb->query( $rename_table_query );
	endif;

	$table_name = $wpdb->prefix."mp_timetable_data";
	if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) :
		$rename_table_query = $wpdb->prepare( "RENAME TABLE %s TO {$wpdb->prefix}cbs_data", $table_name );
		$wpdb->query( $rename_table_query );

		$wpdb->query( "ALTER TABLE {$wpdb->prefix}cbs_data CHANGE `column_id` `day` INT(11) NOT NULL" );
		$wpdb->query( "ALTER TABLE {$wpdb->prefix}cbs_data CHANGE `event_id` `post_id` INT(11) NOT NULL" );
		$wpdb->query( "ALTER TABLE {$wpdb->prefix}cbs_data CHANGE `event_start` `start` TIME NOT NULL" );
		$wpdb->query( "ALTER TABLE {$wpdb->prefix}cbs_data CHANGE `event_end` `end` TIME NOT NULL" );
		$wpdb->query( "ALTER TABLE {$wpdb->prefix}cbs_data DROP `description`" );
		$wpdb->query( "ALTER TABLE {$wpdb->prefix}cbs_data ADD `date` DATE NULL AFTER `day`" );
	endif;

	$table_name = $wpdb->prefix."mp_timetable_logs";
	if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) :
		$rename_table_query = $wpdb->prepare( "RENAME TABLE %s TO {$wpdb->prefix}cbs_logs", $table_name );
		$wpdb->query( $rename_table_query );
	endif;

	$table_name = $wpdb->prefix."mp_timetable_notes";
	if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) :
		$rename_table_query = $wpdb->prepare( "RENAME TABLE %s TO {$wpdb->prefix}cbs_notes", $table_name );
		$wpdb->query( $rename_table_query );
	endif;

	$table_name = $wpdb->prefix."mp_timetable_substitutes";
	if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) :
		$rename_table_query = $wpdb->prepare( "RENAME TABLE %s TO {$wpdb->prefix}cbs_substitutes", $table_name );
		$wpdb->query( $rename_table_query );
	endif;

	$table_name = $wpdb->prefix."mp_timetable_waitlists";
	if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) :
		$rename_table_query = $wpdb->prepare( "RENAME TABLE %s TO {$wpdb->prefix}cbs_waitlists", $table_name );
		$wpdb->query( $rename_table_query );
	endif;

	// Weekdays
	$weekdays = array( 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7 );

	$columns = get_posts( array(
		'post_type'      => 'mp-column',
		'posts_per_page' => -1,
		'fields'         => 'ids'
	) );
	if ( $columns ) :
		foreach ( $columns AS $column ) :
			$weekday = get_post_meta( $column, 'weekday', true );
			$option_day = get_post_meta( $column, 'option_day', true );

			if ( $weekday )
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}cbs_data SET `day` = %d WHERE `day` = %d", $weekdays[$weekday], $column ) );

			if ( $option_day ) {
				$option_day = DateTime::createFromFormat( 'd/m/Y', $option_day );
				$date = $option_day->format( 'Y-m-d' );

				$wpdb->update(
					$wpdb->prefix.'cbs_data',
					array( 'date' => sanitize_text_field( $date ) ),
					array( 'day' => $column ),
					array( '%s' ),
					array( '%d' )
				);

				$wpdb->update(
					$wpdb->prefix.'cbs_data',
					array( 'day' => 99 ),
					array( 'day' => $column ),
					array( '%d' ),
					array( '%d' )
				);
			}

			wp_delete_post( $column );
		endforeach;
	endif;

	// General Updates
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET `post_type` = %s WHERE `post_type` = %s", array( 'course', 'mp-event' ) );
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->term_taxonomy SET `taxonomy` = %s WHERE `taxonomy` = %s", 'course_category', 'mp-event_category' );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE `meta_key` = %s", 'sub_title' ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE `meta_key` = %s", 'hover_color' ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE `meta_key` = %s", 'hover_text_color' ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE `meta_key` = %s", 'timetable_disable_url' ) );

	// Shortcodes
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->options SET `option_value` = %s WHERE `option_name` = %s AND `option_value` = %s", array( 'default', 'course_booking_system_design', 'modern' ) );
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET post_content = REPLACE(post_content, %s, %s) WHERE post_content LIKE (%s)", array( '[mp-timetable', '[timetable', '%[mp-timetable%' ) );
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET post_content = REPLACE(post_content, %s, %s) WHERE post_content LIKE (%s)", array( 'event_categ=', 'category=', '%event_categ=%' ) );

	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->postmeta SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_value LIKE (%s) AND meta_key = %s", array( '[mp-timetable', '[timetable', '%[mp-timetable%', '_elementor_data' ) ); // Elementor
	$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->postmeta SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_value LIKE (%s) AND meta_key = %s", array( 'event_categ=', 'category=', '%event_categ=%', '_elementor_data' ) ); // Elementor

	if ( is_plugin_active( 'mp-timetable/mp-timetable.php' ) )
		deactivate_plugins( 'mp-timetable/mp-timetable.php' );

	// Create missing tables
	require plugin_dir_path( __FILE__ ).'create.php'; */

	// Update DB version
	update_option( 'course_booking_system_db_version', $cbs_db_version );
}

function cbs_update_db_check() {
	global $cbs_db_version;

	if ( get_option( 'course_booking_system_db_version' ) != $cbs_db_version )
		cbs_update();
}
// add_action( 'plugins_loaded', 'cbs_update_db_check' );
add_action( 'admin_init', 'cbs_update_db_check' );
