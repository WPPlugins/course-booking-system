<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

global $wpdb;
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( "DROP TABLE `{$wpdb->prefix}cbs_attendances`;" );
$wpdb->query( "DROP TABLE `{$wpdb->prefix}cbs_bookings`;" );
$wpdb->query( "DROP TABLE `{$wpdb->prefix}cbs_cancellations`;" );
$wpdb->query( "DROP TABLE `{$wpdb->prefix}cbs_data`;" );
$wpdb->query( "DROP TABLE `{$wpdb->prefix}cbs_logs`;" );
$wpdb->query( "DROP TABLE `{$wpdb->prefix}cbs_notes`;" );
$wpdb->query( "DROP TABLE `{$wpdb->prefix}cbs_substitutes`;" );
$wpdb->query( "DROP TABLE `{$wpdb->prefix}cbs_waitlists`;" );
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange