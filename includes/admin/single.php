<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Additional course options
function cbs_admin_init() {
	add_meta_box( 'course-meta', __( 'Course Options', 'course-booking-system' ), 'cbs_meta_options', 'course', 'normal', 'high' );
	add_meta_box( 'course-location', __( 'Location', 'course-booking-system' ), 'cbs_location_options', 'course', 'normal', 'high' );
	add_meta_box( 'course-data', __( 'Timeslots', 'course-booking-system' ), 'cbs_data_options', 'course', 'normal', 'high' );
}
add_action( 'admin_init', 'cbs_admin_init' );

function cbs_meta_options() {
	global $post;
	$custom = get_post_custom( $post->ID );

	$attendance = 0;
	if ( !empty( $custom['attendance'] ) )
		$attendance = $custom['attendance'][0];

	$free = '';
	if ( !empty( $custom['free'] ) )
		$free = $custom['free'][0];

	$price_level = 1;
	if ( !empty( $custom['price_level'] ) )
		$price_level = $custom['price_level'][0];

	$invitation_link = '';
	if ( !empty( $custom['invitation_link'] ) )
		$invitation_link = $custom['invitation_link'][0];

	$invitation_link_password = '';
	if ( !empty( $custom['invitation_link_password'] ) )
		$invitation_link_password = $custom['invitation_link_password'][0];

	$pattern = array( 'rgba', 'rgb', 'RGBA', 'RGB', '(', ')' );
	if ( !empty( $custom['color'] ) ) :
		$color = $custom['color'][0];

		// RGB to HEX
		if ( !str_contains( $color, '#' ) && !count( array_intersect( explode( ' ', $color ), $pattern ) ) ) :
			$color = str_replace( $pattern, '', $color );
			$rgb = explode( ',', $color, 3 );
			$color = sprintf( "#%02x%02x%02x", esc_html( $rgb[0] ), esc_html( $rgb[1] ), esc_html( $rgb[2] ) );
		endif;
	else :
		$color = '#eeeeee';
	endif;

	if ( !empty( $custom['text_color'] ) ) :
		$text_color = $custom['text_color'][0];

		// RGB to HEX
		if ( !str_contains( $text_color, '#' ) && !count( array_intersect( explode( ' ', $text_color ), $pattern ) ) ) :
			$text_color = str_replace( $pattern, '', $text_color );
			$rgb = explode( ',', $text_color, 3 );
			$text_color = sprintf( "#%02x%02x%02x", esc_html( $rgb[0] ), esc_html( $rgb[1] ), esc_html( $rgb[2] ) );
		endif;
	else :
		$text_color = '#000000';
	endif;

	$timetable_custom_url = '';
	if ( !empty( $custom['timetable_custom_url'] ) )
		$timetable_custom_url = $custom['timetable_custom_url'][0];
	?>
	<table id="course-meta-table" class="widefat">
		<tbody>
			<tr>
				<td><label for="attendance"><?php esc_html_e( 'Number of participants', 'course-booking-system' ); ?>:</label></td>
				<td><input type="number" name="attendance" id="attendance" value="<?php echo esc_attr( $attendance ); ?>" min="0"></td>
			</tr>
			<tr>
				<td><label for="free"><?php esc_html_e( 'Free', 'course-booking-system' ); ?>:</label></td>
				<td>
					<input type="checkbox" name="free" id="free" value="1" <?php echo ( $free ) ? 'checked="checked"' : ''; ?>><?php esc_html_e( 'This course is free of charge', 'course-booking-system' ); ?>
					<p class="description"><?php esc_html_e( 'If a course is offered free of charge, the customer does not need to have a valid customer card or buy it in order to register for this course. A customer account is still required.', 'course-booking-system' ); ?></p>
				</td>
			</tr>
			<tr id="price_level_container" <?php echo ( $free ) ? 'style="display: none;"' : ''; ?>>
				<td><label for="price_level"><?php esc_html_e( 'Price Level', 'course-booking-system' ); ?>:</label></td>
				<td>
					<input type="range" name="price_level" id="price_level" value="<?php echo esc_attr( $price_level ); ?>" min="1" max="5">
					<output id="output"><?php echo esc_html( $price_level ); ?></output>
					<p class="description"><?php esc_html_e( 'The price level determines which card customers can use to register for which course. With the card from price level 2, for example, a customer can only register for courses with price level 2.', 'course-booking-system' ); ?></p>
				</td>
			</tr>
			<tr>
				<td><label for="invitation_link"><?php esc_html_e( 'Online course link', 'course-booking-system' ); ?>:</label></td>
				<td>
					<input type="url" name="invitation_link" id="invitation_link" value="<?php echo esc_attr( $invitation_link ); ?>" placeholder="https://">
					<p class="description"><?php esc_html_e( 'If the course takes place online, you can enter an invitation link for the online course here. This link will then be automatically sent to the registered users by email 15 minutes before the course starts. Leave this field empty if the course takes place on site.', 'course-booking-system' ); ?></p>

					<input type="text" name="invitation_link_password" id="invitation_link_password" value="<?php echo esc_attr( $invitation_link_password ); ?>">
					<p class="description"><?php esc_html_e( 'If a password is required to access the online course, enter it here.', 'course-booking-system' ); ?></p>
				</td>
			</tr>
			<tr>
				<td><label for="color"><?php esc_html_e( 'Background Color', 'course-booking-system' ); ?>:</label></td>
				<td><input type="color" name="color" id="color" value="<?php echo esc_attr( $color ); ?>"></td>
			</tr>
			<tr>
				<td><label for="text_color"><?php esc_html_e( 'Text Color', 'course-booking-system' ); ?>:</label></td>
				<td><input type="color" name="text_color" id="text_color" value="<?php echo esc_attr( $text_color ); ?>"></td>
			</tr>
			<tr>
				<td><label for="timetable_custom_url"><?php esc_html_e( 'Timetable custom URL', 'course-booking-system' ); ?>:</label></td>
				<td><input type="url" name="timetable_custom_url" id="timetable_custom_url" value="<?php echo esc_attr( $timetable_custom_url ); ?>"></td>
			</tr>
		</tbody>
	</table>
	<?php
}

function cbs_location_options() {
	global $post;
	$custom = get_post_custom( $post->ID );

	$blog_title     = get_bloginfo( 'name' );
	$store_address  = get_option( 'woocommerce_store_address' );
	$store_postcode = get_option( 'woocommerce_store_postcode' );
	$store_city     = get_option( 'woocommerce_store_city' );

	$location = '';
	if ( !empty( $custom['location'] ) )
		$location = $custom['location'][0];

	$location_address = '';
	if ( !empty( $custom['location_address'] ) )
		$location_address = $custom['location_address'][0];

	$location_postcode = '';
	if ( !empty( $custom['location_postcode'] ) )
		$location_postcode = $custom['location_postcode'][0];

	$location_city = '';
	if ( !empty( $custom['location_city'] ) )
		$location_city = $custom['location_city'][0];
	?>
	<table id="course-location-table" class="widefat">
		<tbody>
			<tr>
				<td><label for="location"><?php esc_html_e( 'Different location', 'course-booking-system' ); ?>:</label></td>
				<td>
					<input type="text" name="location" id="location" value="<?php echo esc_attr( $location ); ?>" placeholder="<?php echo esc_attr( $blog_title ); ?>">
					<p class="description"><?php esc_html_e( 'By default, the shop address is used as the location for courses. If the course takes place at a different location, please fill in these fields. This value will then appear in the timetable, account and iCal file.', 'course-booking-system' ); ?></p>
				</td>
			</tr>
			<tr>
				<td><label for="location_address"><?php esc_html_e( 'Address', 'course-booking-system' ); ?>:</label></td>
				<td><input type="text" name="location_address" id="location_address" value="<?php echo esc_attr( $location_address ); ?>" placeholder="<?php echo esc_attr( $store_address ); ?>"></td>
			</tr>
			<tr>
				<td><label for="location_postcode"><?php esc_html_e( 'Postcode', 'course-booking-system' ); ?>:</label></td>
				<td><input type="tel" name="location_postcode" id="location_postcode" value="<?php echo esc_attr( $location_postcode ); ?>" placeholder="<?php echo esc_attr( $store_postcode ); ?>"></td>
			</tr>
			<tr>
				<td><label for="location_city"><?php esc_html_e( 'City', 'course-booking-system' ); ?>:</label></td>
				<td><input type="text" name="location_city" id="location_city" value="<?php echo esc_attr( $location_city ); ?>" placeholder="<?php echo esc_attr( $store_city ); ?>"></td>
			</tr>
		</tbody>
	</table>
	<?php
}

function cbs_data_options() {
	global $post;
	$allowed_html = cbs_data_options_table_filter();
	?>

	<input type="hidden" name="cbs_timeslots" id="cbs-timeslots">
	<div id="ajax-admin"><?php echo wp_kses( cbs_data_options_table( $post->ID ), $allowed_html ); ?></div>
	<div id="ajax-loader" class="loader"><div></div><div></div><div></div></div>

	<a href="#" class="add-timeslot">+ <?php esc_html_e( 'Add Timeslot', 'course-booking-system' ); ?></a>

	<?php
}

// New columns for custom post types table in backend
function cbs_manage_course_posts_columns( $column_array ) {
	unset( $column_array['author'] );
	unset( $column_array['comments'] );
	unset( $column_array['date'] );

	$column_array['price_level'] = __( 'Price Level', 'course-booking-system' );
	$column_array['attendance'] = __( 'Number of participants', 'course-booking-system' );

	return $column_array;
}
add_filter( 'manage_course_posts_columns', 'cbs_manage_course_posts_columns' );

function cbs_manage_course_posts_custom_column( $column_name, $post_id ) {
	switch ( $column_name ) {
		case 'price_level': {
			$free = get_post_meta( $post_id, 'free', true );
			$price_level = get_post_meta( $post_id, 'price_level', true );
			echo '<span data-free="'.esc_attr( $free ).'" data-price-level="'.esc_attr( $price_level ).'">';
			echo $free ? esc_html__( 'Free', 'course-booking-system' ) : esc_html( cbs_get_price_level_name( $price_level ) );
			echo '</span>';
			break;
		} case 'attendance': {
			echo esc_html( get_post_meta( $post_id, 'attendance', true ) );
			break;
		}
	}

}
add_action( 'manage_course_posts_custom_column', 'cbs_manage_course_posts_custom_column', 10, 2 );

// Quick Edit
function cbs_quick_edit_fields( $column_name, $post_type ) {
	if ( $post_type != 'course' )
		return;

	switch( $column_name ) {
		case 'price_level': {
			?>
			<fieldset class="inline-edit-col-left inline-edit-course-options">
				<div class="inline-edit-col">
					<h4 class="title inline-edit-course-options-label"><?php esc_html_e( 'Course Options', 'course-booking-system' ); ?></h4>
					<div class="inline-edit-group wp-clearfix">
						<label class="inline-edit-free">
							<input type="checkbox" name="free" value="1"> <span class="checkbox-title"><?php esc_html_e( 'This course is free of charge', 'course-booking-system' ); ?></span>
						</label>
						<label class="inline-edit-price_level">
							<span class="title"><?php esc_html_e( 'Price Level', 'course-booking-system' ); ?></span>
							<input type="range" name="price_level" value="1" min="1" max="5">
							<output></output>
						</label>
					</div>
			<?php
			break;
		} case 'attendance': {
				?>
					<div class="inline-edit-group wp-clearfix">
						<label class="inline-edit-attendance">
							<span class="title"><?php esc_html_e( 'Number of participants', 'course-booking-system' ); ?></span>
							<input type="number" name="attendance" min="0">
						</label>
					</div>
				</div>
			</fieldset>
			<?php
			break;
		}
	}
}
add_action( 'quick_edit_custom_box', 'cbs_quick_edit_fields', 10, 2 );
// add_action( 'bulk_edit_custom_box', 'cbs_quick_edit_fields', 10, 2 ); // Multiedit

// Save postmeta
function cbs_save_postmeta( $post_id, $post, $update ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
		return;

	// The quick edit sends the nonce of the list table instead of the nonce of the edit screen
	$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( !wp_verify_nonce( $nonce, 'update-post_'.$post_id ) && ( empty( $_POST['_inline_edit'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_inline_edit'] ) ), 'inlineeditnonce' ) ) )
		return;

	if ( isset( $_REQUEST['attendance'] ) )
		update_post_meta( $post_id, 'attendance', max( 0, intval( $_REQUEST['attendance'] ) ) );

	if ( isset( $_REQUEST['free'] ) && intval( $_REQUEST['free'] ) > 0 )
		update_post_meta( $post_id, 'free', intval( $_REQUEST['free'] ) );
	else
		delete_post_meta( $post_id, 'free' );

	if ( isset( $_REQUEST['price_level'] ) && intval( $_REQUEST['price_level'] ) > 0 )
		update_post_meta( $post_id, 'price_level', intval( $_REQUEST['price_level'] ) );

	if ( isset( $_REQUEST['invitation_link'] ) )
		update_post_meta( $post_id, 'invitation_link', sanitize_text_field( wp_unslash( $_REQUEST['invitation_link'] ) ) );

	if ( isset( $_REQUEST['invitation_link_password'] ) )
		update_post_meta( $post_id, 'invitation_link_password', sanitize_text_field( wp_unslash( $_REQUEST['invitation_link_password'] ) ) );

	if ( isset( $_REQUEST['color'] ) )
		update_post_meta( $post_id, 'color', sanitize_text_field( wp_unslash( $_REQUEST['color'] ) ) );

	if ( isset( $_REQUEST['text_color'] ) )
		update_post_meta( $post_id, 'text_color', sanitize_text_field( wp_unslash( $_REQUEST['text_color'] ) ) );

	if ( isset( $_REQUEST['timetable_custom_url'] ) )
		update_post_meta( $post_id, 'timetable_custom_url', sanitize_text_field( wp_unslash( $_REQUEST['timetable_custom_url'] ) ) );


	if ( isset( $_REQUEST['location'] ) )
		update_post_meta( $post_id, 'location', sanitize_text_field( wp_unslash( $_REQUEST['location'] ) ) );

	if ( isset( $_REQUEST['location_address'] ) )
		update_post_meta( $post_id, 'location_address', sanitize_text_field( wp_unslash( $_REQUEST['location_address'] ) ) );

	if ( isset( $_REQUEST['location_postcode'] ) )
		update_post_meta( $post_id, 'location_postcode', sanitize_text_field( wp_unslash( $_REQUEST['location_postcode'] ) ) );

	if ( isset( $_REQUEST['location_city'] ) )
		update_post_meta( $post_id, 'location_city', sanitize_text_field( wp_unslash( $_REQUEST['location_city'] ) ) );


	cbs_save_timeslots( $post_id, $nonce );
}
add_action( 'save_post_course', 'cbs_save_postmeta', 20, 3 );

function cbs_save_timeslots( $post_id, $nonce ) {
	global $wpdb;

	if ( empty( $_POST['cbs_timeslots'] ) || empty( $post_id ) || !current_user_can( 'edit_course', $post_id ) || empty( $nonce ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'update-post_'.$post_id ) )
		return;

	// All time slots arrive as one field (see admin.js). Six fields per time slot exceeded the field limits of firewalls ("Bad Request") and PHP (fields dropped) with many time slots.
	$timeslots = json_decode( sanitize_text_field( wp_unslash( $_POST['cbs_timeslots'] ) ), true );
	if ( !is_array( $timeslots ) )
		return;

	foreach ( $timeslots AS $timeslot ) :
		// An incomplete time slot is skipped instead of being saved with empty values
		if ( !is_array( $timeslot ) || count( $timeslot ) != 6 )
			continue;

		list( $id, $day, $date, $start, $end, $user_id ) = $timeslot;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix.'cbs_data',
			array(
				'day' => intval( $day ),
				'date' => sanitize_text_field( $date ),
				'start' => sanitize_text_field( $start ),
				'end' => sanitize_text_field( $end ),
				'user_id' => intval( $user_id )
			),
			array( 'id' => intval( $id ), 'post_id' => $post_id ), // Never touch time slots of another course
			array( '%d', '%s', '%s', '%s', '%d' ),
			array( '%d', '%d' )
		);
	endforeach;
}

// AJAX
function cbs_data_options_table( $post_id ) {
	global $wpdb;

	// Create tables if missing
	$table_name = $wpdb->prefix.'cbs_data';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( !$wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ) == $table_name ) :
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
		require __DIR__ . '/../db/create.php';
	endif;

	ob_start();
	?>

	<table id="course-data-table" class="widefat">
		<thead>
			<th></th>
			<th><?php esc_html_e( 'Day', 'course-booking-system' ); ?></th>
			<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
			<th><?php esc_html_e( 'Start', 'course-booking-system' ); ?></th>
			<th><?php esc_html_e( 'End', 'course-booking-system' ); ?></th>
			<th><?php esc_html_e( 'Trainer', 'course-booking-system' ); ?></th>
			<th><?php esc_html_e( 'Actions', 'course-booking-system' ); ?></th>
		</thead>
		<tbody>
			<?php
			// A course without time slots gets a first one, with the custom date preselected like the ones added by the button. Counted directly: cbs_get_courses() caches its result, so asking it before and after the insert returned the empty list twice and the new time slot only showed up with the next request.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( !$wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cbs_data WHERE post_id = %d", array( $post_id ) ) ) ) :
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert(
					$wpdb->prefix.'cbs_data',
					array( 'post_id' => $post_id, 'day' => 99 ),
					array( '%d', '%d' )
				);
			endif;

			$courses = cbs_get_courses( array(
				'post_id' => $post_id,
				'post_status' => 'any'
			) );

			foreach ( $courses as $course ) :
				?>
				<tr>
					<td>
						#<?php echo intval( $course->id ); ?>
						<input type="hidden" value="<?php echo intval( $course->id ); ?>" class="id">
					</td>
					<td><select class="day">
						<option value="1" <?php echo $course->day == 1 ? 'selected="selected"' : ''; ?>><?php esc_html_e( 'Monday', 'course-booking-system' ); ?></option>
						<option value="2" <?php echo $course->day == 2 ? 'selected="selected"' : ''; ?>><?php esc_html_e( 'Tuesday', 'course-booking-system' ); ?></option>
						<option value="3" <?php echo $course->day == 3 ? 'selected="selected"' : ''; ?>><?php esc_html_e( 'Wednesday', 'course-booking-system' ); ?></option>
						<option value="4" <?php echo $course->day == 4 ? 'selected="selected"' : ''; ?>><?php esc_html_e( 'Thursday', 'course-booking-system' ); ?></option>
						<option value="5" <?php echo $course->day == 5 ? 'selected="selected"' : ''; ?>><?php esc_html_e( 'Friday', 'course-booking-system' ); ?></option>
						<option value="6" <?php echo $course->day == 6 ? 'selected="selected"' : ''; ?>><?php esc_html_e( 'Saturday', 'course-booking-system' ); ?></option>
						<option value="7" <?php echo $course->day == 7 ? 'selected="selected"' : ''; ?>><?php esc_html_e( 'Sunday', 'course-booking-system' ); ?></option>
						<option value="99" <?php echo $course->day == 99 ? 'selected="selected"' : ''; ?>><?php esc_html_e( 'Custom date (once)', 'course-booking-system' ); ?></option>
					</select></td>
					<td><input type="date" class="date" value="<?php echo esc_attr( $course->date ); ?>"></td>
					<td><input type="time" class="start" value="<?php echo esc_attr( $course->start ); ?>" required></td>
					<td><input type="time" class="end" value="<?php echo esc_attr( $course->end ); ?>" required></td>
					<td>
						<?php
						wp_dropdown_users( array(
							'orderby'      => 'display_name',
							'order'        => 'ASC',
							'name'         => '', // No field names in the table, the time slots are sent as one field
							'class'        => 'user_id',
							'multi'        => true,
							'selected'     => $course->user_id,
							'role__not_in' => array( 'customer', 'subscriber' )
						) );
						?>
					</td>
					<td>
						<a href="#" class="delete-timeslot dashicons-before dashicons-trash"><?php esc_html_e( 'Delete', 'course-booking-system' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php
	return ob_get_clean();
}

function cbs_add_timetable() {
	global $wpdb;

	$post_id = isset( $_REQUEST['post_id'] ) ? intval( $_REQUEST['post_id'] ) : 0;
	$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';

	cbs_save_timeslots( $post_id, $nonce );

	if ( empty( $post_id ) || !current_user_can( 'edit_course', $post_id ) || empty( $nonce ) || !wp_verify_nonce( $nonce, 'update-post_'.$post_id ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	$wpdb->insert(
		$wpdb->prefix.'cbs_data',
		array( 'post_id' => $post_id, 'day' => 99 ),
		array( '%d', '%d' )
	);

	$allowed_html = cbs_data_options_table_filter();
	echo wp_kses( cbs_data_options_table( $post_id ), $allowed_html );

	wp_die();
}
add_action( 'wp_ajax_cbs_add_timetable', 'cbs_add_timetable' );

function cbs_delete_timetable() {
	global $wpdb;

	$post_id = isset( $_REQUEST['post_id'] ) ? intval( $_REQUEST['post_id'] ) : 0;
	$delete_id = isset( $_REQUEST['delete_id'] ) ? intval( $_REQUEST['delete_id'] ) : 0;
	$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';

	cbs_save_timeslots( $post_id, $nonce );

	if ( empty( $post_id ) || empty( $delete_id ) || !current_user_can( 'edit_course', $post_id ) || empty( $nonce ) || !wp_verify_nonce( $nonce, 'update-post_'.$post_id ) )
		wp_die( esc_html__( 'Nonce is not valid.', 'course-booking-system' ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->delete(
		$wpdb->prefix.'cbs_data',
		array( 'id' => $delete_id, 'post_id' => $post_id ),
		array( '%d', '%d' )
	);

	$allowed_html = cbs_data_options_table_filter();
	echo wp_kses( cbs_data_options_table( $post_id ), $allowed_html );

	wp_die();
}
add_action( 'wp_ajax_cbs_delete_timetable', 'cbs_delete_timetable' );
