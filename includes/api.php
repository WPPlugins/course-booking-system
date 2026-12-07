<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// ICS Download (iCal)
function cbs_get_ics_download_url( $location, $post_title, $date, $start, $end, $account_url ) {
	return add_query_arg(
		array(
			'location' => urlencode( $location ),
			'description' => urlencode( $post_title ),
			'date' => urlencode( $date ),
			'start' => urlencode( $start ),
			'end' => urlencode( $end ),
			'account_url' => urlencode( $account_url )
		),
		site_url().'/wp-json/cbs/v1/ics-download'
	);
}

add_action( 'rest_api_init', function() {
	register_rest_route( 'cbs/v1', '/ics-download', array(
		'methods'             => 'GET',
		'callback'            => 'cbs_ics_download',
		'permission_callback' => '__return_true',
		'args'                => array(
			'location'    => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
			'description' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
			'date'        => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
			'start'       => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
			'end'         => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
			'account_url' => array( 'required' => true, 'sanitize_callback' => 'esc_url_raw' )
		),
	) );
} );

function cbs_ics_download( WP_REST_Request $request ) {
	$location    = urldecode( $request->get_param( 'location' ) );
	$description = urldecode( $request->get_param( 'description' ) );
	$date        = urldecode( $request->get_param( 'date' ) );
	$start       = urldecode( $request->get_param( 'start' ) );
	$end         = urldecode( $request->get_param( 'end' ) );
	// The download is public, so the URL in the calendar entry must not lead to another site
	$account_url = wp_validate_redirect( urldecode( $request->get_param( 'account_url' ) ), get_permalink( get_option( 'woocommerce_myaccount_page_id' ) ) );

	// Course times are local times of the site. The calendar entry contains them in UTC, so every calendar shows the correct time in its own time zone.
	$dtstart = get_gmt_from_date( $date . ' ' . gmdate( 'H:i:s', strtotime( $start ) ), 'Ymd\THis\Z' );
	$dtend   = get_gmt_from_date( $date . ' ' . gmdate( 'H:i:s', strtotime( $end ) ), 'Ymd\THis\Z' );

	// The same course date always gets the same UID, so saving it again updates the calendar entry instead of adding it twice
	$uid = md5( $date . $start . $end . $description ) . '@' . wp_parse_url( home_url(), PHP_URL_HOST );

	// Texts in a calendar file need a backslash before backslashes, commas and semicolons
	$location    = addcslashes( $location, '\\,;' );
	$description = addcslashes( $description, '\\,;' );

	$eol = "\r\n";
	$ics =
		'BEGIN:VCALENDAR'.$eol.
		'VERSION:2.0'.$eol.
		'PRODID:-//ComMotion/Course Booking System//EN'.$eol.
		'CALSCALE:GREGORIAN'.$eol.
		'BEGIN:VEVENT'.$eol.
		'UID:'.$uid.$eol.
		'DTSTAMP:'.gmdate( 'Ymd\THis\Z' ).$eol.
		'DTSTART:'.$dtstart.$eol.
		'DTEND:'.$dtend.$eol.
		'SUMMARY:'.$description.$eol.
		'DESCRIPTION:'.$description.$eol.
		'LOCATION:'.$location.$eol.
		'URL;VALUE=URI:'.$account_url.$eol.
		'END:VEVENT'.$eol.
		'END:VCALENDAR'.$eol;

	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=invite.ics' );

	// A calendar file, not HTML: HTML escaping would show &amp; and &#039; in the calendar. The texts are escaped for the calendar format above.
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo $ics;
	exit;
}
