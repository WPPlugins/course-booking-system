<?php
/**
 * Course Booking System Uninstall
 *
 * Uninstalling Course Booking System deletes tables, options and user meta.
 *
 * @package Course Booking System\Uninstaller
 * @version 1.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

include_once plugin_dir_path( __FILE__ ) . 'includes/db/drop.php';

global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
$wpdb->query( $wpdb->prepare( "DELETE FROM `$wpdb->options` WHERE `option_name` LIKE (%s)", 'course_booking_system_%' ) );

$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_2' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_3' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_start' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_expire' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_2' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_3' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_4' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_5' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_6' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_7' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_8' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_9' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_course_10' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_alternate' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'card' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'expire' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'card_2' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'expire_2' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'card_3' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'expire_3' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'card_4' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'expire_4' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'card_5' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'expire_5' ), array( '%s' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'abo_price_level' ), array( '%s' ) );
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key

flush_rewrite_rules();
wp_cache_flush();
