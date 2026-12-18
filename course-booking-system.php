<?php
/**
 * Course Booking System
 *
 * @package           CBS
 * @author            ComMotion
 * @copyright         2025 ComMotion
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name: Course Booking System
 * Plugin URI: https://commotion.online/en/individual-course-and-online-booking-system/
 * Description: Individual course booking system for specific needs. Works perfectly with WooCommerce.
 * Network: true
 * Version: 7.1.5
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires Plugins: woocommerce
 * Requires at least: 5.9
 * Requires PHP: 7.0
 * WC requires at least: 5.7.0
 * WC tested up to: 11.4
 * Author: ComMotion
 * Author URI: https://commotion.online/
 * Text Domain: course-booking-system
 */

defined( 'ABSPATH' ) || exit;

global $cbs_db_version;
$cbs_db_version = '5.4';

$cbs = new course_booking_system();
class course_booking_system {
	public function __construct() {
		$this->include_all();

		add_action( 'init', array( $this, 'register_course_taxonomy' ) );
		add_action( 'init', array( $this, 'register_course_post_type' ) );
		add_filter( 'the_content', array( $this, 'append_course_post_meta' ) );

		add_action( 'pre_get_posts', array( $this, 'cbs_pre_get_posts' ) );
		add_filter( 'get_the_archive_title', array( $this, 'course_archive_title' ) );
		add_filter( 'get_the_archive_description', array( $this, 'remove_course_archive_description' ) );
		add_filter( 'the_content', array( $this, 'course_archive_content' ) );
		add_action( 'loop_start', array( $this, 'prepend_course_archive' ) );
		add_action( 'loop_end', array( $this, 'append_course_archive' ) );

		add_action( 'wp_footer', array( $this, 'livesearch' ) );

		// register_activation_hook( __FILE__, array( $this, 'on_activation' ) );
		// register_deactivation_hook( __FILE__, array( $this, 'on_deactivation' ) );
		// register_uninstall_hook( __FILE__, array( $this, 'on_uninstall' ) );
		// add_action( 'wpmu_new_blog', array( $this, 'on_create_blog' ), 10, 6 );
		// add_filter( 'wpmu_drop_tables', array( $this, 'on_delete_blog' ) );
	}

	public static function include_all() {
		require_once plugin_dir_path( __FILE__ ) . 'includes/functions.php';
		require_once plugin_dir_path( __FILE__ ) . 'includes/assets.php';
		require_once plugin_dir_path( __FILE__ ) . 'includes/ajax.php';
		require_once plugin_dir_path( __FILE__ ) . 'includes/shortcodes.php';
		require_once plugin_dir_path( __FILE__ ) . 'includes/cron.php';
		require_once plugin_dir_path( __FILE__ ) . 'includes/permalinks.php';
		require_once plugin_dir_path( __FILE__ ) . 'includes/api.php';
		// require_once plugin_dir_path( __FILE__ ) . 'includes/privacy.php';

		require_once plugin_dir_path( __FILE__ ) . 'includes/admin/user.php';
		require_once plugin_dir_path( __FILE__ ) . 'includes/admin/single.php';
		require_once plugin_dir_path( __FILE__ ) . 'includes/admin/settings.php';

		// require_once plugin_dir_path( __FILE__ ) . 'includes/db/update.php';

		require_once plugin_dir_path( __FILE__ ) . 'block/timetable/index.php';
		require_once plugin_dir_path( __FILE__ ) . 'block/preview/index.php';
		require_once plugin_dir_path( __FILE__ ) . 'block/team/index.php';

		if ( in_array( 'elementor/elementor.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) )
			require_once plugin_dir_path( __FILE__ ) . 'block/elementor/index.php';

		if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/woocommerce/woocommerce.php';
			require_once plugin_dir_path( __FILE__ ) . 'includes/woocommerce/product-type.php';
			require_once plugin_dir_path( __FILE__ ) . 'includes/woocommerce/payment-gateway.php';
			require_once plugin_dir_path( __FILE__ ) . 'includes/woocommerce/myaccount/dashboard.php';
			require_once plugin_dir_path( __FILE__ ) . 'includes/woocommerce/myaccount/delete.php';
		}
	}

	public function register_course_taxonomy() {
		$labels = array(
			'name'              => _x( 'Course Categories', 'taxonomy general name', 'course-booking-system' ),
			'singular_name'     => _x( 'Course Category', 'taxonomy singular name', 'course-booking-system' ),
			'search_items'      => __( 'Search Course Categories', 'course-booking-system' ),
			'all_items'         => __( 'All Course Categories', 'course-booking-system' ),
			'parent_item'       => __( 'Parent Course Category', 'course-booking-system' ),
			'parent_item_colon' => __( 'Parent Course Category:', 'course-booking-system' ),
			'edit_item'         => __( 'Edit', 'course-booking-system' ), 
			'update_item'       => __( 'Update', 'course-booking-system' ),
			'add_new_item'      => __( 'Add New', 'course-booking-system' ),
			'new_item_name'     => __( 'New Course Category Name', 'course-booking-system' ),
			'menu_name'         => __( 'Course Categories', 'course-booking-system' ),
		);

		register_taxonomy( 'course_category', array( 'course' ), array(
			'hierarchical'      => true,
			'labels'            => $labels,
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => 'course_category' ),
			'capabilities' => [
				'manage_terms' => 'manage_course_category',
				'edit_terms'   => 'edit_course_category',
				'delete_terms' => 'delete_course_category',
				'assign_terms' => 'assign_course_category',
			],
		));
	}

	public function register_course_post_type() {
		$labels = array(
			'name'               => _x( 'Courses', 'post type general name', 'course-booking-system' ),
			'singular_name'      => _x( 'Course', 'post type singular name', 'course-booking-system' ),
			'add_new'            => __( 'Add New', 'course-booking-system' ),
			'add_new_item'       => __( 'Add New', 'course-booking-system' ),
			'edit_item'          => __( 'Edit', 'course-booking-system' ),
			'new_item'           => __( 'Add New', 'course-booking-system' ),
			'all_items'          => __( 'All courses', 'course-booking-system' ),
			'view_item'          => __( 'View', 'course-booking-system' ),
			'search_items'       => __( 'Search Courses', 'course-booking-system' ),
			'not_found'          => __( 'No courses found.', 'course-booking-system' ),
			'not_found_in_trash' => __( 'No courses found in Trash.', 'course-booking-system' ),
			'parent_item_colon'  => '',
			'menu_name'          => __( 'Courses', 'course-booking-system' ),
		);

		$args = array(
			/* 'labels'              => $labels,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 5,
			'menu_icon'           => 'dashicons-editor-table',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => true,
			'capability_type'     => 'post',
			'publicly_queryable'  => true,
			'exclude_from_search' => false,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'custom-fields', 'revisions' ),
			'has_archive'         => true,
			'can_export'          => true,
			'rewrite'             => array( 'slug' => 'course' ),
			'show_in_rest'        => true, */

			'label'               => __( 'Course', 'course-booking-system' ),
			'description'         => __( 'Courses', 'course-booking-system' ),
			'labels'              => $labels,
			'supports'            => array( 'title', 'editor', 'excerpt', 'author', 'thumbnail', 'comments', 'revisions', 'custom-fields', ),
			'taxonomies'          => array( 'course_category' ),
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 5,
			'menu_icon'           => 'dashicons-editor-table',
			'can_export'          => true,
			'exclude_from_search' => false,
			'publicly_queryable'  => true,
			'show_in_rest'        => true,
			'map_meta_cap'        => true,
			'capabilities'        => cbs_compile_post_type_capabilities( 'course', 'courses' ),
			'has_archive'         => true,
			'rewrite'             => array(
				'slug' => get_option( 'course_booking_system_custom_slug', 'course' ),
				'with_front' => false
			)
		);

		register_post_type( 'course', $args );
	}

	public function append_course_post_meta( $content ) {
		if ( is_admin() || !is_singular() || !in_the_loop() || !is_main_query() )
			return $content;

		remove_filter( 'the_content', array( $this, 'append_course_post_meta' ) ); // run only once

		global $post;
		switch ( $post->post_type ) {
			case 'course':
				if ( file_exists( plugin_dir_path(  __FILE__  ).'templates/single-course.php' ) ) :
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$course_id = !empty( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
					$date = gmdate( 'Y-m-d' );
					$user_id = get_current_user_id();
					$post_id = !empty( $post->ID ) ? $post->ID : 0;
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$initial_slide = empty( $_REQUEST['slide'] ) ? 0 : intval( $_REQUEST['slide'] );
					$content .= '<input type="hidden" id="default-ajax-value-course_id" name="default-ajax-value-course_id" value="'.esc_attr( $course_id ).'">
						<input type="hidden" id="default-ajax-value-date" name="default-ajax-value-date" value="'.esc_attr( $date ).'">
						<input type="hidden" id="default-ajax-value-user_id" name="default-ajax-value-user_id" value="'.esc_attr( $user_id ).'">
						<input type="hidden" id="default-ajax-value-post_id" name="default-ajax-value-post_id" value="'.esc_attr( $post_id ).'">
						<input type="hidden" id="default-ajax-value-initial_slide" name="default-ajax-value-initial_slide" value="'.esc_attr( $initial_slide ).'">';

					$content .= file_get_contents( plugin_dir_path( __FILE__ ).'templates/single-course.php' );
				endif;
			break;
		}

		return $content;
	}

	public function cbs_pre_get_posts( $query ) {
		if ( is_admin() || !$query->is_main_query() || !$query->is_post_type_archive( 'course' ) || !cbs_is_gutenberg_theme() )
			return;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$day = isset( $_GET['weekday'] ) ? intval( $_GET['weekday'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : gmdate( 'Y-m-d', strtotime( 'Sunday +'.$day.' days' ) );

		$post__in = array();
		$courses = cbs_get_courses( array(
			'day' => $day,
			'date' => $date
		) );
		foreach ( $courses AS $course )
			$post__in[] = $course->post_id;

		$query->set( 'posts_per_page', -1 );
		$query->set( 'post__in', $post__in );
	}

	public function course_archive_title( $title ) {
		if ( !is_post_type_archive( 'course' ) )
			return $title;

		// Variables
		$date_format = get_option( 'date_format' );
		$booking_in_advance = get_option( 'course_booking_system_booking_in_advance' );
		$roles = cbs_get_roles();
		$current_user = wp_get_current_user();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$day = isset( $_GET['weekday'] ) ? intval( $_GET['weekday'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : gmdate( 'Y-m-d', strtotime( 'Sunday +'.$day.' days' ) );
		$title = cbs_get_weekday( $day, $date ).', '.date_i18n( $date_format, strtotime( $date ) );

		if ( !cbs_is_gutenberg_theme() )
			return $title;

		$title .= '</h1>';

		do_action( 'cbs_before_archive_course', $day, $date );

		$select_dates = array( $date );
		if ( $day != 99 && is_user_logged_in() && in_array( reset( $current_user->roles ), $roles ) ) :

			$select_dates = array( gmdate( $date, strtotime( 'Sunday +'.$day.' days' ) ) );

			for ( $i = 1; $i <= $booking_in_advance; $i++ )
				$select_dates[] = gmdate( 'Y-m-d', strtotime( $date.'-'.$i.' weeks' ) );

			$title .= '<form method="GET" action="/course/">
				<input type="hidden" name="weekday" id="weekday" value="'.esc_attr( $day ).'">
				<p>
					<label for="date">'.__( 'Date', 'course-booking-system' ).'</label>
					<select name="date" id="date">';
						foreach ( $select_dates as $select_date )
							$title .= '<option value="'.esc_attr( $select_date ).'" '.( $select_date == $date ? 'selected="selected"' : '' ).'>'.date_i18n( $date_format, strtotime( $select_date ) ).'</option>';
					$title .= '</select>
				</p>
				<input type="submit" value="'.esc_html__( 'Choose date', 'course-booking-system' ).'" class="'.cbs_get_button_classes().'">
			</form>';

			// translators: %s is the set date
			$title .= '<p>'.sprintf( esc_html__( 'Here you see an overview with the current load for all courses on %s. For more information and options please click the button below the course.', 'course-booking-system' ), '<strong>'.cbs_get_weekday( $day, $date ).', '.date_i18n( $date_format, strtotime( $date ) ).'</strong>' ).'</p>';

			$title .= '<div id="ajax"></div>
				<div id="ajax-loader" class="loader"><div></div><div></div><div></div></div>';
		endif;

		return $title;
	}

	public function remove_course_archive_description( $description ) {
		global $post;
		switch ( $post->post_type ) {
			case 'course':
				$description = '';
			break;
		}

		return $description;
	}

	public function course_archive_content( $content ) {
		if ( is_admin() || !is_archive() || !in_the_loop() || !is_main_query() )
			return $content;

		global $post;
		switch ( $post->post_type ) {
			case 'course':
				if ( file_exists( plugin_dir_path(  __FILE__  ).'templates/single-weekday-course.php' ) ) :
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$day = isset( $_GET['weekday'] ) ? intval( $_GET['weekday'] ) : 0;
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : gmdate( 'Y-m-d', strtotime( 'Sunday +'.$day.' days' ) );
					$user_id = get_current_user_id();
					$post_id = !empty( $post->ID ) ? $post->ID : 0;
					$courses = cbs_get_courses( array(
						'day' => $day,
						'date' => $date,
						'post_id' => $post_id
					) );
					$course_id = !empty( $courses ) ? reset( $courses )->id : 0;

					if ( empty( $course_id ) )
						return $content;

					$content .= '<div class="cbs-weekday-course-container" data-course="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'">'.file_get_contents( plugin_dir_path( __FILE__ ).'templates/single-weekday-course.php' ).'</div>';
				endif;
			break;
		}

		return $content;
	}

	public function prepend_course_archive( $query ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( !cbs_is_gutenberg_theme() && array_key_exists( 'post_type', $query->query ) && $query->query['post_type'] == 'course' && isset( $_GET['weekday'] ) && file_exists( plugin_dir_path( __FILE__ ).'templates/single-weekday.php' ) ) :
			require plugin_dir_path( __FILE__ ).'templates/single-weekday.php';

			echo '<div style="display: none;">'; // Container to hide normal archive posts
		endif;
	}

	public function append_course_archive( $query ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( !cbs_is_gutenberg_theme() && array_key_exists( 'post_type', $query->query ) && $query->query['post_type'] == 'course' && isset( $_GET['weekday'] ) && file_exists( plugin_dir_path( __FILE__ ).'templates/single-weekday.php' ) )
			echo '</div>';
	}

	public function livesearch() {
		global $wpdb;
		$roles = cbs_get_roles();
		$current_user = wp_get_current_user();

		if ( ( is_singular( 'course' ) || is_post_type_archive( 'course' ) ) && in_array( reset( $current_user->roles ), $roles ) ) :
			// Variables
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$course_id = !empty( $_REQUEST['course_id'] ) ? intval( $_REQUEST['course_id'] ) : 0;
			if ( is_singular( 'course' ) && empty( $course_id ) )
				return;

			if ( is_singular( 'course' ) ) {
				$courses = cbs_get_courses( array(
					'id' => $course_id
				) );
				if ( empty( $courses ) )
					return;
				$post_id = reset( $courses )->post_id;

				$free        = get_post_meta( $post_id, 'free', true );
				$price_level = get_post_meta( $post_id, 'price_level', true );
			}

			// Options
			$date_format = get_option( 'date_format' );
			$time_format = get_option( 'time_format' );

			$price_level_for_lower_course = get_option( 'course_booking_system_price_level_for_lower_course' );

			// The list is part of every course page for course managers, so it holds no email addresses. Staff is listed on purpose, to book them like customers.
			// Only staff and customers with a valid card or flatrate can book, everybody else is found with the backend search. On free courses everybody can book.
			$args = array(
				'fields' => array(
					'ID',
					'display_name'
				)
			);
			if ( !is_singular( 'course' ) || !$free ) {
				$suffixes = array( '', '_2', '_3', '_4', '_5' );
				$credit_keys = array();
				foreach ( $suffixes as $suffix )
					array_push( $credit_keys, 'card'.$suffix, 'expire'.$suffix, 'flat'.$suffix, 'flat_expire'.$suffix );

				// One simple query for the credits of all users, a join over the meta table can be slow
				$credits = array();
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
				foreach ( $wpdb->get_results( "SELECT user_id, meta_key, meta_value FROM {$wpdb->usermeta} WHERE meta_key IN ( '".implode( "', '", $credit_keys )."' )" ) as $meta )
					$credits[ $meta->user_id ][ $meta->meta_key ] = $meta->meta_value;

				$today = current_time( 'Y-m-d' );
				$args['include'] = get_users( array( 'role__in' => $roles, 'fields' => 'ID' ) );
				foreach ( $credits as $credit_user_id => $credit ) {
					foreach ( $suffixes as $suffix ) {
						if ( ( intval( $credit['card'.$suffix] ?? 0 ) > 0 && ( $credit['expire'.$suffix] ?? '' ) >= $today ) || ( !empty( $credit['flat'.$suffix] ) && ( $credit['flat_expire'.$suffix] ?? '' ) >= $today ) ) {
							$args['include'][] = $credit_user_id;
							break;
						}
					}
				}
			}
			$users = get_users( $args );

			// Load the users and their meta in chunks: few queries without a memory peak
			foreach ( array_chunk( wp_list_pluck( $users, 'ID' ), 500 ) as $user_ids )
				cache_users( $user_ids );
			?>
			<div id="livesearch"><div class="livesearch-closer"></div><ul class="livesearch">
				<?php
				foreach ( $users AS $user ) :
					if ( is_singular( 'course' ) ) {
						if ( $price_level == 5 ) {
							$card_name = 'card_5';
							$expire_name = 'expire_5';

							$flat_name = 'flat_5';
							$flat_expire_name = 'flat_expire_5';

							$card = get_the_author_meta( $card_name, $user->ID );
							$expire = get_the_author_meta( $expire_name, $user->ID );
						} else if ( $price_level == 4 ) {
							$card_name = 'card_4';
							$expire_name = 'expire_4';

							$flat_name = 'flat_4';
							$flat_expire_name = 'flat_expire_4';

							$card = get_the_author_meta( $card_name, $user->ID );
							$expire = get_the_author_meta( $expire_name, $user->ID );

							if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_5';
								$expire_name = 'expire_5';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							}
						} else if ( $price_level == 3 ) {
							$card_name = 'card_3';
							$expire_name = 'expire_3';

							$flat_name = 'flat_3';
							$flat_expire_name = 'flat_expire_3';

							$card = get_the_author_meta( $card_name, $user->ID );
							$expire = get_the_author_meta( $expire_name, $user->ID );

							if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_4';
								$expire_name = 'expire_4';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							} if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_5';
								$expire_name = 'expire_5';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							}
						} else if ( $price_level == 2 ) {
							$card_name = 'card_2';
							$expire_name = 'expire_2';

							$flat_name = 'flat_2';
							$flat_expire_name = 'flat_expire_2';

							$card = get_the_author_meta( $card_name, $user->ID );
							$expire = get_the_author_meta( $expire_name, $user->ID );

							if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_3';
								$expire_name = 'expire_3';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							} if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_4';
								$expire_name = 'expire_4';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							} if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_5';
								$expire_name = 'expire_5';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							}
						} else {
							$card_name = 'card';
							$expire_name = 'expire';

							$flat_name = 'flat';
							$flat_expire_name = 'flat_expire';

							$card = get_the_author_meta( $card_name, $user->ID );
							$expire = get_the_author_meta( $expire_name, $user->ID );

							if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_2';
								$expire_name = 'expire_2';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							} if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_3';
								$expire_name = 'expire_3';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							} if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_4';
								$expire_name = 'expire_4';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							} if ( $price_level_for_lower_course && ( $card <= 0 /* || gmdate( 'Y-m-d', strtotime( $expire ) ) < $date */ ) ) {
								$card_name = 'card_5';
								$expire_name = 'expire_5';

								$card = get_the_author_meta( $card_name, $user->ID );
								$expire = get_the_author_meta( $expire_name, $user->ID );
							}
						}

						$flat = get_the_author_meta( $flat_name, $user->ID );
						$flat_expire = get_the_author_meta( $flat_expire_name, $user->ID );
					}

					echo '<li class="user-'.esc_attr( $user->ID ).'" data-user="'.esc_attr( $user->ID ).'">';
						$user_info = get_userdata( $user->ID );
						if ( is_post_type_archive( 'course' ) ) {
							echo '<a href="#" class="action-booking" data-id="'.esc_attr( $course_id ).'" data-date="" data-user="'.esc_attr( $user->ID ).'">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).'</a>';
						} else if ( $free ) {
							echo '<a href="#" class="action-booking" data-id="'.esc_attr( $course_id ).'" data-date="" data-user="'.esc_attr( $user->ID ).'">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).'</a>';
						} else if ( $flat /* && $flat_expire >= $date */ ) {
							echo '<a href="#" class="action-booking" data-id="'.esc_attr( $course_id ).'" data-date="" data-user="'.esc_attr( $user->ID ).'">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).'<br>(<strong>'.esc_html__( 'Flatrate', 'course-booking-system' ).'</strong><span class="expiry"> '.esc_html__( 'valid until', 'course-booking-system' ).' '.esc_html( date_i18n( $date_format, strtotime( $flat_expire ) ) ).'</span>)</a>';
						} else if ( $card > 0 /* && $expire >= $date */ ) {
							echo '<a href="#" class="action-booking" data-id="'.esc_attr( $course_id ).'" data-date="" data-user="'.esc_attr( $user->ID ).'">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).'<br>(<strong>'.intval( $card ).'</strong><span class="expiry"> '.esc_html__( 'valid until', 'course-booking-system' ).' '.esc_html( date_i18n( $date_format, strtotime( $expire ) ) ).'</span>)</a>';
						} else {
							echo '<a href="#">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).' - '.esc_html__( 'No valid card available.', 'course-booking-system' ).'</a>';
						}
					echo '</li>';
					?>
				<?php endforeach; ?>

				<?php if ( current_user_can( 'list_users' ) ) : ?>
					<li class="user-search" data-user="search"><a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" data-url="<?php echo esc_url( admin_url( 'users.php?s=' ) ); ?>" target="_blank">&rarr; <?php esc_html_e( 'Advanced search in the backend', 'course-booking-system' ); ?></a></li>
				<?php endif; ?>

				<li class="user-new" data-user="new"><a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>" target="_blank">+ <?php esc_html_e( 'Add new customer', 'course-booking-system' ); ?></a></li>
			</ul></div>

			<div id="livesearch-waitlist"><div class="livesearch-closer"></div><ul class="livesearch">
				<?php
				foreach ( $users AS $user ) :
					$user_info = get_userdata( $user->ID );
					echo '<li class="user-'.esc_attr( $user->ID ).'" data-user="'.esc_attr( $user->ID ).'"><a href="#" class="action-waitlist" data-id="'.esc_attr( $course_id ).'" data-date="" data-user="'.esc_attr( $user->ID ).'">'.esc_html( $user_info->first_name.' '.$user_info->last_name ).'</a></li>';
				endforeach; ?>

				<?php if ( current_user_can( 'list_users' ) ) : ?>
					<li class="user-search" data-user="search"><a href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>" data-url="<?php echo esc_url( admin_url( 'users.php?s=' ) ); ?>" target="_blank">&rarr; <?php esc_html_e( 'Advanced search in the backend', 'course-booking-system' ); ?></a></li>
				<?php endif; ?>

				<li class="user-new" data-user="new"><a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>" target="_blank">+ <?php esc_html_e( 'Add new customer', 'course-booking-system' ); ?></a></li>
			</ul></div>
		<?php
		endif;
	}

	/* public static function on_activation() {
		require_once plugin_dir_path( __FILE__ ) . 'includes/db/create.php';
		flush_rewrite_rules();
	}

	public static function on_deactivation() {
		flush_rewrite_rules();
		wp_cache_flush();
	}

	public static function on_uninstall() {
		require_once plugin_dir_path( __FILE__ ) . 'includes/db/drop.php';
	}

	public static function on_create_blog( $blog_id, $user_id, $domain, $path, $site_id, $meta ) {
		if ( is_plugin_active_for_network( dirname( plugin_basename( __FILE__ ) ) . '/' . dirname( plugin_basename( __FILE__ ) ) . '.php' ) ) {
			switch_to_blog($blog_id);

			require_once plugin_dir_path( __FILE__ ) . 'includes/db/create.php';

			restore_current_blog();
		}
	}

	public static function on_delete_blog($tables) {
		require_once plugin_dir_path( __FILE__ ) . 'includes/db/drop.php';
	} */
}

function cbs_on_activation() {
	$plugin = new course_booking_system();
	$plugin->register_course_taxonomy();
	$plugin->register_course_post_type();

	if ( is_multisite() ) {
		$sites = get_sites();
		if ( is_plugin_active_for_network( __FILE__ ) ) {
			foreach ( $sites as $site ) {
				switch_to_blog( $site->blog_id );

				require plugin_dir_path( __FILE__ ) . 'includes/db/create.php';

				restore_current_blog();
			}
		} else {
			require plugin_dir_path( __FILE__ ) . 'includes/db/create.php';
		}
	} else {
		require plugin_dir_path( __FILE__ ) . 'includes/db/create.php';
	}

	// Set important WooCommerce settings automatically
	update_option( 'woocommerce_file_download_method', 'xsendfile' );
	update_option( 'woocommerce_downloads_require_login', 'yes' );
	update_option( 'woocommerce_tax_based_on', 'base' );
	update_option( 'woocommerce_enable_guest_checkout', 'no' );
	update_option( 'woocommerce_enable_checkout_login_reminder', 'yes' );

	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'cbs_on_activation' );

function cbs_on_deactivation() {
	flush_rewrite_rules();
	wp_cache_flush();
}
register_deactivation_hook( __FILE__, 'cbs_on_deactivation' );

function cbs_on_uninstall() {
	// Delete tables
	include_once plugin_dir_path( __FILE__ ) . 'includes/db/drop.php';

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key

	// Delete options
	global $wpdb;
	$wpdb->query( $wpdb->prepare( "DELETE FROM `$wpdb->options` WHERE `option_name` LIKE (%s)", 'course_booking_system_%' ) );

	// Delete usermeta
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

	// Delete posts
	$args = array(
		'post_type' => 'course',
		'posts_per_page' => -1
	);
	$posts = get_posts( $args );

	if ( $posts ) :
		foreach ( $posts as $post )
			wp_delete_post( $post->ID );
	endif;

	// Delete terms
	$args = array(
		'taxonomy' => 'course_category',
		'hide_empty' => false
	);
	$terms = get_terms( $args );
	foreach ( $terms as $term )
		wp_delete_term( $term->term_id, 'course_category' );
}
register_uninstall_hook( __FILE__, 'cbs_on_uninstall' );

function cbs_on_create_blog( $blog_id, $user_id, $domain, $path, $site_id, $meta ) {
	if ( is_plugin_active_for_network( dirname( plugin_basename( __FILE__ ) ) . '/' . dirname( plugin_basename( __FILE__ ) ) . '.php' ) ) {
		switch_to_blog( $blog_id );

		require_once plugin_dir_path( __FILE__ ) . 'includes/db/create.php';

		restore_current_blog();
	}
}
add_action( 'wpmu_new_blog', 'cbs_on_create_blog', 10, 6 );

function cbs_on_delete_blog( $tables ) {
	include_once plugin_dir_path( __FILE__ ) . 'includes/db/drop.php';
}
add_filter( 'wpmu_drop_tables', 'cbs_on_delete_blog' );

// Admin notices
function cbs_plugin_check() {
	if ( is_admin() )
		add_action( 'admin_notices', 'cbs_shortcode_notice' );

	if ( is_admin() && current_user_can( 'activate_plugins' ) && !is_plugin_active( 'woocommerce/woocommerce.php' ) )
		add_action( 'admin_notices', 'cbs_recommended_plugin_notice' );
}
add_action( 'admin_init', 'cbs_plugin_check' );

function cbs_shortcode_notice() {
	$screen = get_current_screen();
	if ( sanitize_key( $screen->id ) == 'edit-course' && count( cbs_get_courses() ) > 0 ) :
		?>
		<div class="notice notice-success is-dismissible">
			<?php // translators: %s is the shortcode for the timetable ?>
			<p><?php echo sprintf( esc_html__( 'To display the courses on any page in a timetable, you can embed them using a block in the Gutenberg editor or the shortcode %s.', 'course-booking-system' ), '<code>[timetable]</code>' ); ?></p>
			<p><a href="<?php esc_html_e( 'https://commotion.online/en/booking-system-documentation/shortcodes-course-booking-system/', 'course-booking-system' ) ?>" target="_blank" class="button button-primary"><?php esc_html_e( 'More information about Shortcodes', 'course-booking-system' ); ?></a></p>
		</div>
		<?php
	endif;
}

function cbs_recommended_plugin_notice() {
	$action = 'install-plugin';
	$slug = 'woocommerce';
	$url = wp_nonce_url(
		add_query_arg(
			array(
				'action' => $action,
				'plugin' => $slug
			),
			admin_url( 'update.php' )
		),
		$action.'_'.$slug
	);
	?>
	<div class="notice">
		<p><?php esc_html_e( 'We recommend the "WooCommerce" plugin for the full scope of the "Course Booking System" plugin. Please install and activate the plugin.', 'course-booking-system' ); ?></p>
		<p><a href="<?php echo esc_url( $url ); ?>" class="button button-primary"><?php esc_html_e( 'Install "WooCommerce"', 'course-booking-system' ); ?></a></p>
	</div>
	<?php
}

function cbs_get_version_number() {
	$plugin_data = get_plugin_data( __FILE__ );
	return $plugin_data['Version'];
}

// Compatibilities
add_action( 'before_woocommerce_init', function() {

	// Cart & Checkout Blocks compatibility
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) )
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );

	// HPOS compatibility
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) )
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );

	// Product instance caching
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) )
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'product_instance_caching', __FILE__, true ); 
} );
