<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function cbs_elementor_widgets( $widgets_manager ) {
	require_once( __DIR__ . '/timetable.php' );
	require_once( __DIR__ . '/preview.php' );
	require_once( __DIR__ . '/team.php' );

	$widgets_manager->register( new \Course_Booking_System_Elementor_Timetable() );
	$widgets_manager->register( new \Course_Booking_System_Elementor_Preview() );
	$widgets_manager->register( new \Course_Booking_System_Elementor_Team() );
}
add_action( 'elementor/widgets/register', 'cbs_elementor_widgets' );