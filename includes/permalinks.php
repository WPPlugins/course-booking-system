<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Permalink filter
function cbs_course_permalink( $permalink, $post ) {
	if ( $post->post_type !== 'course' )
		return $permalink;

	$terms = '';
	if ( property_exists( $post, 'ID' ) )
		$terms = get_the_terms( $post->ID, 'course_category' );

	if ( $terms && !is_wp_error( $terms ) ) {
		$slug = array_shift( $terms )->slug; // first category only
		return str_replace( '%course_category%', $slug, $permalink );
	} else // If category not set remove placeholder
		return str_replace( '/%course_category%', '', $permalink );
}
add_filter( 'post_type_link', 'cbs_course_permalink', 10, 2 );

function cbs_course_rewrite_rules() {
	$custom_slug = get_option( 'course_booking_system_custom_slug', 'course' );

	$parts = explode( '/', $custom_slug );
	$base  = reset( $parts );

	// Archive
    add_rewrite_rule(
        $base.'/?$',
        'index.php?post_type=course',
        'top'
    );

	// Single view with category
	add_rewrite_rule(
		$base.'/([^/]+)/([^/]+)/?$',
		'index.php?course=$matches[2]',
		'top'
	);

	// Single view without category
	add_rewrite_rule(
		$base.'/([^/]+)/?$',
		'index.php?course=$matches[1]',
		'top'
	);
}
add_action( 'init', 'cbs_course_rewrite_rules' );

add_action( 'update_option_course_booking_system_custom_slug', function( $old, $new ) {
	if ( $old !== $new ) {
		$plugin = new course_booking_system();
		$plugin->register_course_taxonomy();
		$plugin->register_course_post_type();

		flush_rewrite_rules();
	}
}, 10, 2 );