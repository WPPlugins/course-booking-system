<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Allow contributors to add and edit users
function cbs_add_contributor_cap() {
	$role = get_role( 'contributor' );

	if ( $role ) {
		$role->add_cap( 'view_admin_dashboard' );
		$role->add_cap( 'edit_users' );
		$role->add_cap( 'list_users' );
		$role->add_cap( 'promote_users' );
		$role->add_cap( 'create_users' );
		$role->add_cap( 'add_users' );

		$role->add_cap( 'create_shop_orders' );
		$role->add_cap( 'edit_shop_order' );
		$role->add_cap( 'edit_shop_order_terms' );
		$role->add_cap( 'edit_shop_orders' );
		$role->add_cap( 'edit_others_shop_orders' );
		$role->add_cap( 'manage_shop_order_terms' );
		$role->add_cap( 'publish_shop_orders' );
		$role->add_cap( 'read_shop_order' );
	}

	$roles = cbs_get_roles();
	$capabilities = cbs_compile_post_type_capabilities( 'course', 'courses' );
	foreach ( $roles as $role ) {
		$role = get_role( $role );

		if ( $role ) {
			foreach ( $capabilities as $capability )
				$role->add_cap( $capability );
		}
	}
}
add_action( 'admin_init', 'cbs_add_contributor_cap' );

// Contributors manage the customers of the courses. Without these limits the capabilities above would let them create or take over accounts with more rights than their own, e.g. a shop manager.
function cbs_get_contributor_editable_roles() {
	return apply_filters( 'cbs_contributor_editable_roles', array( 'customer', 'subscriber' ) );
}

// The limits do not apply to contributors who are administrators as well
function cbs_is_limited_contributor( $user ) {
	return $user && in_array( 'contributor', $user->roles, true ) && !in_array( 'administrator', $user->roles, true ) && !( is_multisite() && is_super_admin( $user->ID ) );
}

// Roles a contributor may give to a user
function cbs_contributor_editable_roles( $roles ) {
	if ( cbs_is_limited_contributor( wp_get_current_user() ) )
		return array_intersect_key( $roles, array_flip( cbs_get_contributor_editable_roles() ) );

	return $roles;
}
add_filter( 'editable_roles', 'cbs_contributor_editable_roles' );

// Users a contributor may edit: only those who have no other role than the ones above
function cbs_contributor_map_meta_cap( $caps, $cap, $user_id, $args ) {
	if ( !in_array( $cap, array( 'edit_user', 'remove_user', 'promote_user', 'delete_user' ), true ) || !isset( $args[0] ) || $args[0] == $user_id )
		return $caps;

	$edited_user = get_userdata( $args[0] );
	if ( $edited_user && cbs_is_limited_contributor( get_userdata( $user_id ) ) && array_diff( $edited_user->roles, cbs_get_contributor_editable_roles() ) )
		$caps[] = 'do_not_allow';

	return $caps;
}
add_filter( 'map_meta_cap', 'cbs_contributor_map_meta_cap', 10, 4 );

// Add custom fields to user admin panel
function cbs_add_profile_fields( $user ) {
	global $wpdb;
	$date_format = get_option( 'date_format' );
	$time_format = get_option( 'time_format' );

	$price_level_title   = get_option( 'course_booking_system_price_level_title' );
	$price_level_title_2 = get_option( 'course_booking_system_price_level_title_2' );
	$price_level_title_3 = get_option( 'course_booking_system_price_level_title_3' );
	$price_level_title_4 = get_option( 'course_booking_system_price_level_title_4' );
	$price_level_title_5 = get_option( 'course_booking_system_price_level_title_5' );

	wp_nonce_field( 'cbs_save_profile_fields', 'cbs_profile_nonce' );
	?>

	<?php // Subscriptions, flatrates and cards are credit: everybody may open the own profile, but only user managers may change them (see cbs_save_profile_fields) ?>
	<fieldset <?php disabled( !current_user_can( 'edit_users' ) ); ?>>

	<h2 class="subscriptions-headline"><?php esc_html_e( 'Subscriptions', 'course-booking-system' ); ?></h2>
	<table class="form-table subscriptions-table">
		<tr>
			<th><?php esc_html_e( 'Subscription (automatic renewal)', 'course-booking-system' ); ?></th>
			<td>
				<label for="abo"><input type="checkbox" name="abo" id="abo" value="1" <?php echo get_user_meta( $user->ID, 'abo', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?></label>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( '2. Subscription (automatic renewal)', 'course-booking-system' ); ?></th>
			<td>
				<label for="abo_2">
				<input type="checkbox" name="abo_2" id="abo_2" value="1" <?php echo get_user_meta( $user->ID, 'abo_2', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( '3. Subscription (automatic renewal)', 'course-booking-system' ); ?></th>
			<td>
				<label for="abo_3">
				<input type="checkbox" name="abo_3" id="abo_3" value="1" <?php echo get_user_meta( $user->ID, 'abo_3', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'More Subscriptions (up to 10)', 'course-booking-system' ); ?></th>
			<td>
				<label for="abo_10">
				<input type="checkbox" name="abo_10" id="abo_10" value="1" <?php echo get_user_meta( $user->ID, 'abo_10', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?>
				</label>
			</td>
		</tr>
		<tr>
			<th><label for="abo_start"><?php esc_html_e( 'Subscription(s) valid from', 'course-booking-system' ); ?></label></th>
			<td>
				<input type="date" name="abo_start" id="abo_start" value="<?php echo esc_attr( get_the_author_meta( 'abo_start', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th><label for="abo_expire"><?php esc_html_e( 'Subscription(s) valid until', 'course-booking-system' ); ?></label></th>
			<td>
				<input type="date" name="abo_expire" id="abo_expire" value="<?php echo esc_attr( get_the_author_meta( 'abo_expire', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<?php $courses = cbs_get_courses(); ?>
		<tr id="tr-abo_course" <?php echo ( get_user_meta( $user->ID, 'abo', true ) || get_the_author_meta( 'abo_expire', $user->ID ) > gmdate( 'Y-m-d' ) ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course"><?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course" id="abo_course">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo get_user_meta( $user->ID, 'abo_course', true ) == $course->id ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr id="tr-abo_course_2" <?php echo get_user_meta( $user->ID, 'abo_2', true ) || ( !empty( get_user_meta( $user->ID, 'abo_course_2', true ) ) && get_the_author_meta( 'abo_expire', $user->ID ) ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_2">2. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_2" id="abo_course_2">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_2', true ) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr id="tr-abo_course_3" <?php echo get_user_meta( $user->ID, 'abo_3', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_3">3. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_3" id="abo_course_3">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_3', true ) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr class="tr-abo_course_10" <?php echo get_user_meta( $user->ID, 'abo_10', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_4">4. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_4" id="abo_course_4">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_4', true) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr class="tr-abo_course_10" <?php echo get_user_meta( $user->ID, 'abo_10', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_5">5. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_5" id="abo_course_5">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_5', true ) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr class="tr-abo_course_10" <?php echo get_user_meta( $user->ID, 'abo_10', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_6">6. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_6" id="abo_course_6">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_6', true ) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr class="tr-abo_course_10" <?php echo get_user_meta( $user->ID, 'abo_10', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_7">7. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_7" id="abo_course_7">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_7', true ) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr class="tr-abo_course_10" <?php echo get_user_meta( $user->ID, 'abo_10', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_8">8. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_8" id="abo_course_8">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_8', true ) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr class="tr-abo_course_10" <?php echo get_user_meta( $user->ID, 'abo_10', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_9">9. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_9" id="abo_course_9">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_9', true ) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr class="tr-abo_course_10" <?php echo get_user_meta( $user->ID, 'abo_10', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="abo_course_10">10. <?php esc_html_e( 'Subscription course', 'course-booking-system' ); ?></label></th>
			<td>
				<select name="abo_course_10" id="abo_course_10">
					<option value=""><?php esc_html_e( 'Choose a course', 'course-booking-system' ); ?></option>
					<?php
					foreach ( $courses as $course ) {
						if ( $course->day == 99 )
							continue;

						$user_info = get_userdata( $course->user_id );
						if ( empty( $user_info->display_name ) )
							continue;
						?>
						<option value="<?php echo esc_attr( $course->id ); ?>" <?php echo ( get_user_meta( $user->ID, 'abo_course_10', true ) == $course->id ) ? 'selected="selected"' : ''; ?>><?php echo esc_html( $course->post_title ); ?>, <?php echo esc_html( cbs_get_weekday( $course->day, $course->date ) ); ?>, <?php echo wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ); ?>, <?php echo esc_html( $user_info->display_name ); ?></option>
					<?php } ?>
				</select>
			</td>
		</tr>
		<tr>
			<th><label for="abo_alternate"><?php esc_html_e( 'Reversed / cancelled subscription dates', 'course-booking-system' ); ?></label></th>
			<td>
				<?php $abo_alternate = get_the_author_meta( 'abo_alternate', $user->ID ); ?>
				<input type="hidden" name="abo_alternate" id="abo_alternate" value="<?php echo esc_attr( $abo_alternate ); ?>" class="regular-text" />
				<?php
				if ( !empty( $abo_alternate ) ) :
					$abo_alternate_dates = explode( ',', $abo_alternate );
					?>
					<div id="date-multiselect-container">
						<?php foreach ( $abo_alternate_dates AS $abo_alternate_date ) : ?>
							<div class="date-multiselect" data-date="<?php echo esc_attr( $abo_alternate_date ); ?>">
								<?php echo esc_html( date_i18n( $date_format, strtotime( $abo_alternate_date ) ) ); ?>
								<button type="button" class="notice-dismiss"><span class="screen-reader-text"><?php esc_html_e( 'Remove date', 'course-booking-system' ); ?></span></button>
							</div>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'No reversed / cancelled subscription dates so far.', 'course-booking-system' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
	</table>

	<h2 class="flatrates-headline"><?php esc_html_e( 'Flatrates', 'course-booking-system' ); ?></h2>
	<table class="form-table flatrates-table">
		<tr>
			<th><?php esc_html_e( 'Flatrate', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title ); ?>)</th>
			<td>
				<label for="flat"><input type="checkbox" name="flat" id="flat" value="1" <?php echo get_user_meta( $user->ID, 'flat', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?></label>
			</td>
		</tr>
		<tr id="tr-flat_expire" <?php echo get_user_meta( $user->ID, 'flat', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="flat_expire"><?php esc_html_e( 'Flatrate valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title ); ?>)</label></th>
			<td>
				<input type="date" name="flat_expire" id="flat_expire" value="<?php echo esc_attr( get_the_author_meta( 'flat_expire', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th>2. <?php esc_html_e( 'Flatrate', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_2 ); ?>)</th>
			<td>
				<label for="flat_2">
				<input type="checkbox" name="flat_2" id="flat_2" value="1" <?php echo get_user_meta( $user->ID, 'flat_2', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?>
				</label>
			</td>
		</tr>
		<tr id="tr-flat_expire_2" <?php echo get_user_meta( $user->ID, 'flat_2', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="flat_expire_2">2. <?php esc_html_e( 'Flatrate valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_2 ); ?>)</label></th>
			<td>
				<input type="date" name="flat_expire_2" id="flat_expire_2" value="<?php echo esc_attr( get_the_author_meta( 'flat_expire_2', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th>3. <?php esc_html_e( 'Flatrate', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_3 ); ?>)</th>
			<td>
				<label for="flat_3">
				<input type="checkbox" name="flat_3" id="flat_3" value="1" <?php echo get_user_meta( $user->ID, 'flat_3', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?>
				</label>
			</td>
		</tr>
		<tr id="tr-flat_expire_3" <?php echo get_user_meta( $user->ID, 'flat_3', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="flat_expire_3">3. <?php esc_html_e( 'Flatrate valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_3 ); ?>)</label></th>
			<td>
				<input type="date" name="flat_expire_3" id="flat_expire_3" value="<?php echo esc_attr( get_the_author_meta( 'flat_expire_3', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th>4. <?php esc_html_e( 'Flatrate', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_4 ); ?>)</th>
			<td>
				<label for="flat_4">
				<input type="checkbox" name="flat_4" id="flat_4" value="1" <?php echo get_user_meta( $user->ID, 'flat_4', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?>
				</label>
			</td>
		</tr>
		<tr id="tr-flat_expire_4" <?php echo get_user_meta( $user->ID, 'flat_4', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="flat_expire_4">4. <?php esc_html_e( 'Flatrate valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_4 ); ?>)</label></th>
			<td>
				<input type="date" name="flat_expire_4" id="flat_expire_4" value="<?php echo esc_attr( get_the_author_meta( 'flat_expire_4', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th>5. <?php esc_html_e( 'Flatrate', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_5 ); ?>)</th>
			<td>
				<label for="flat_5">
				<input type="checkbox" name="flat_5" id="flat_5" value="1" <?php echo get_user_meta( $user->ID, 'flat_5', true ) ? 'checked="checked"' : ''; ?> /><?php esc_html_e( 'Yes', 'course-booking-system' ); ?>
				</label>
			</td>
		</tr>
		<tr id="tr-flat_expire_5" <?php echo get_user_meta( $user->ID, 'flat_5', true ) ? 'style="display: table-row;"' : 'style="display: none;"'; ?>>
			<th><label for="flat_expire_5">3. <?php esc_html_e( 'Flatrate valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_5 ); ?>)</label></th>
			<td>
				<input type="date" name="flat_expire_5" id="flat_expire_5" value="<?php echo esc_attr( get_the_author_meta( 'flat_expire_5', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
	</table>

	<h2 class="cards-headline"><?php esc_html_e( 'Cards', 'course-booking-system' ); ?></h2>
	<table class="form-table cards-table">
		<tr>
			<th><label for="card"><?php esc_html_e( 'Card', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title ); ?>)</label></th>
			<td>
				<input type="number" name="card" id="card" value="<?php echo esc_attr( get_the_author_meta( 'card', $user->ID ) ); ?>" class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="expire"><?php esc_html_e( 'Card valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title ); ?>)</label></th>
			<td>
				<input type="date" name="expire" id="expire" value="<?php echo esc_attr( get_the_author_meta( 'expire', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th><label for="card_2">2. <?php esc_html_e( 'Card', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_2 ); ?>)</label></th>
			<td>
				<input type="number" name="card_2" id="card_2" value="<?php echo esc_attr( get_the_author_meta( 'card_2', $user->ID ) ); ?>" class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="expire_2">2. <?php esc_html_e( 'Card valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_2 ); ?>)</label></th>
			<td>
				<input type="date" name="expire_2" id="expire_2" value="<?php echo esc_attr( get_the_author_meta( 'expire_2', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th><label for="card_3">3. <?php esc_html_e( 'Card', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_3 ); ?>)</label></th>
			<td>
				<input type="number" name="card_3" id="card_3" value="<?php echo esc_attr( get_the_author_meta( 'card_3', $user->ID ) ); ?>" class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="expire_3">3. <?php esc_html_e( 'Card valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_3 ); ?>)</label></th>
			<td>
				<input type="date" name="expire_3" id="expire_3" value="<?php echo esc_attr( get_the_author_meta( 'expire_3', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th><label for="card_4">4. <?php esc_html_e( 'Card', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_4 ); ?>)</label></th>
			<td>
				<input type="number" name="card_4" id="card_4" value="<?php echo esc_attr( get_the_author_meta( 'card_4', $user->ID ) ); ?>" class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="expire_4">4. <?php esc_html_e( 'Card valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_4 ); ?>)</label></th>
			<td>
				<input type="date" name="expire_4" id="expire_4" value="<?php echo esc_attr( get_the_author_meta( 'expire_4', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
		<tr>
			<th><label for="card_5">5. <?php esc_html_e( 'Card', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_5 ); ?>)</label></th>
			<td>
				<input type="number" name="card_5" id="card_5" value="<?php echo esc_attr( get_the_author_meta( 'card_5', $user->ID ) ); ?>" class="regular-text" />
			</td>
		</tr>
		<tr>
			<th><label for="expire_5">5. <?php esc_html_e( 'Card valid until', 'course-booking-system' ); ?> (<?php echo esc_html( $price_level_title_5 ); ?>)</label></th>
			<td>
				<input type="date" name="expire_5" id="expire_5" value="<?php echo esc_attr( get_the_author_meta( 'expire_5', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
	</table>

	</fieldset>

	<h2 class="others-headline"><?php esc_html_e( 'Others', 'course-booking-system' ); ?></h2>
	<table class="form-table others-table">
		<tr>
			<th><label for="birthday"><?php esc_html_e( 'Birthday', 'course-booking-system' ); ?></label></th>
			<td>
				<input type="date" name="birthday" id="birthday" value="<?php echo esc_attr( get_the_author_meta( 'birthday', $user->ID ) ); ?>" class="regular-text" placeholder="YYYY-MM-DD" />
			</td>
		</tr>
	</table>

	<div id="ajax"></div>
	<div id="ajax-loader" class="loader"><div></div><div></div><div></div></div>

	<?php
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_bookings WHERE user_id = %d AND date >= CURDATE() ORDER BY date", array( $user->ID ) ) );
	if ( count( $bookings ) > 0 ) {
		?>
		<h2 class="bookings-headline"><?php esc_html_e( 'Bookings', 'course-booking-system' ); ?></h2>
		<table class="bookings-table">
			<tbody>
				<tr>
					<th><?php esc_html_e( 'Course', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
					<th></th>
				</tr>
				<?php
				foreach ( $bookings as $booking ) {
					$booking_id = $booking->booking_id;
					$course_id = $booking->course_id;
					$date = $booking->date;
					$user_id = $booking->user_id;

					$courses = cbs_get_courses( array(
						'id' => $course_id
					) );
					foreach ( $courses as $course )
						echo '<tr id="booking-id-'.esc_attr( $booking_id ).'"><td><a href="'.esc_url( get_edit_post_link( $course->post_id ) ).'">'.esc_html( $course->post_title ).'</a></td><td>'.esc_html( cbs_get_weekday( $course->day, $course->date ) ).', '.esc_html( date_i18n( $date_format, strtotime( $date ) ) ).'</td><td>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</td><td><a href="#" class="'.esc_attr( cbs_get_button_classes() ).' action-booking-delete" title="'.esc_html__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $user_id ).'" data-booking="'.esc_attr( $booking_id ).'">×</a></td></tr>';
				}
				?>
			</tbody>
		</table>
	<?php
	}

	$bookings_past = get_option( 'course_booking_system_bookings_past' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT booking_id, course_id, date FROM {$wpdb->prefix}cbs_bookings WHERE user_id = %d AND date < CURDATE() ORDER by date DESC LIMIT %d", array( $user->ID, $bookings_past ) ) );
	if ( count( $bookings ) > 0 ) {
		// translators: %s is the amount of bookings in the past ?>
		<h2 class="bookings-past-headline"><?php echo sprintf( esc_html__( 'Your most recently attended courses (max. %s courses)', 'course-booking-system' ), intval( $bookings_past ) ); ?></h2>
		<table class="bookings-past-table">
			<tbody>
				<tr>
					<th><?php esc_html_e( 'Course', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
				</tr>
				<?php
				foreach ( $bookings as $booking ) {
					$course_id = $booking->course_id;
					$date = $booking->date;

					$courses = cbs_get_courses( array(
						'id' => $course_id
					) );
					foreach ( $courses as $course )
						echo '<tr><td><a href="'.esc_url( get_edit_post_link( $course->post_id ) ).'">'.esc_html( $course->post_title ).'</a></td><td>'.esc_html( cbs_get_weekday( $course->day, $course->date ) ).', '.esc_html( date_i18n( $date_format, strtotime( $date ) ) ).'</td><td>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</td></tr>';
				}
				?>
			</tbody>
		</table>
		<?php
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$waitlists = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_waitlists WHERE user_id = %d AND date >= CURDATE()", array( $user->ID ) ) );
	if ( count( $waitlists ) > 0 ) {
		?>
		<h2 class="waitlist-headline"><?php esc_html_e( 'Waiting list', 'course-booking-system' ); ?></h2>
		<table class="waitlist-table">
			<tbody>
				<tr>
					<th><?php esc_html_e( 'Course', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
					<th></th>
				</tr>
				<?php
				foreach ( $waitlists as $waitlist ) {
					$waitlist_id = $waitlist->waitlist_id;
					$course_id = $waitlist->course_id;
					$date = $waitlist->date;
					$user_id = $waitlist->user_id;

					$courses = cbs_get_courses( array(
						'id' => $course_id,
						'post_status' => 'any'
					) );
					foreach ( $courses as $course )
						echo '<tr id="waitlist-id-'.esc_attr( $waitlist_id ).'"><td><a href="'.esc_url( get_edit_post_link( $course->post_id ) ).'">'.esc_html( $course->post_title ).'</a></td><td>'.esc_html( cbs_get_weekday( $course->day, $course->date ) ).', '.esc_html( date_i18n( $date_format, strtotime( $date ) ) ).'</td><td>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</td><td><a href="#" class="'.esc_attr( cbs_get_button_classes() ).' action-waitlist-delete" title="'.esc_html__( 'Reverse', 'course-booking-system' ).'" data-id="'.esc_attr( $course_id ).'" data-date="'.esc_attr( $date ).'" data-user="'.esc_attr( $user_id ).'" data-waitlist="'.esc_attr( $waitlist_id ).'">×</a></td></tr>';
				}
				?>
			</tbody>
		</table>
		<?php
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$cancellations = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_cancellations WHERE user_id = %d ORDER BY timestamp DESC LIMIT %d", array( $user->ID, 10 ) ) );
	if ( count( $cancellations ) > 0 ) { ?>
		<h2 class="cancellations-headline"><?php esc_html_e( 'Cancellations', 'course-booking-system' ); ?></h4>
		<table class="cancellations-table">
			<tbody>
				<tr>
					<th><?php esc_html_e( 'Course', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Date', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Time', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Timestamp', 'course-booking-system' ); ?></th>
				</tr>
				<?php
				foreach ( $cancellations as $cancellation ) {
					$course_id = $cancellation->course_id;
					$date = $cancellation->date;
					$user_id = $cancellation->user_id;
					$timestamp = $cancellation->timestamp;

					$courses = cbs_get_courses( array(
						'id' => $course_id,
						'post_status' => 'any'
					) );
					foreach ( $courses as $course )
						echo '<tr><td><a href="'.esc_url( get_edit_post_link( $course->post_id ) ).'">'.esc_html( $course->post_title ).'</a></td><td>'.esc_html( cbs_get_weekday( $course->day, $course->date ) ).', '.esc_html( date_i18n( $date_format, strtotime( $date ) ) ).'</td><td>'.wp_kses_post( cbs_get_time_formatted( $course->start, $course->end ) ).'</td><td>'.esc_html( wp_date( $date_format.' '.$time_format, strtotime( $timestamp ) ) ).'</td></tr>';
				}
				?>
			</tbody>
		</table>
		<?php
	}
	?>

	<p><a href="#" id="cbs-logs"><?php esc_html_e( 'Show logs', 'course-booking-system' ); ?></a></p>

	<?php
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$logs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cbs_logs WHERE user_id = %d ORDER BY log_id DESC LIMIT %d", array( $user->ID, 999 ) ) );
	if ( count( $logs ) > 0 ) {
		?>
		<h2 class="logs-headline"><?php esc_html_e( 'Logs', 'course-booking-system' ); ?></h2>
		<table class="logs-table">
			<tbody>
				<tr>
					<th><?php esc_html_e( 'Log ID', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'User ID', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Card name', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Card', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Course ID', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Action', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Timestamp', 'course-booking-system' ); ?></th>
					<th><?php esc_html_e( 'Log fully formulated in textual form', 'course-booking-system' ); ?></th>
				</tr>
				<?php
				$user_info = get_userdata( $user->ID );
				foreach ( $logs as $log ) {
					$log_id = $log->log_id;
					// $user_id = $log->user_id;
					$card_name = $log->card_name;
					$card = $log->card;
					$course_id = $log->course_id;
					$action = $log->action;
					$timestamp = $log->timestamp;

					$text = '';
					$courses = cbs_get_courses( array(
						'id' => $course_id
					) );
					foreach ( $courses AS $course ) :
						if ( $action == 'cbs_action_booking_delete' || $action == 'cbs_action_abo_delete' ) :
							// translators: %1$s is the name of the user, %2$s is the name, weekday and time of the course and %3$s is the date and time of the reversion/cancellation
							$text = sprintf( __( '%1$s reversed/cancelled the course %2$s at %3$s o\'clock.', 'course-booking-system' ),
								$user_info->first_name.' '.$user_info->last_name,
								$course->post_title.' ('.cbs_get_weekday( $course->day, $course->date ).', '.cbs_get_time_formatted( $course->start, $course->end ).')',
								wp_date( $date_format.' '.$time_format, strtotime( $timestamp ) )
							);
						endif;
					endforeach;

					echo '<tr id="log-id-'.intval( $log_id ).'"><td>'.intval( $log_id ).'</td><td>'.intval( $user->ID ).'</td><td>'.esc_html( $card_name ).'</td><td>'.intval( $card ).'</td><td>'.intval( $course_id ).'</td><td>'.esc_html( $action ).'</td><td>'.esc_html( wp_date( $date_format.' '.$time_format, strtotime( $timestamp ) ) ).'</td><td>'.wp_kses_post( $text ).'</td></tr>';
				}
				?>
			</tbody>
		</table>
		<?php
	}
}
add_action( 'show_user_profile', 'cbs_add_profile_fields' );
add_action( 'edit_user_profile', 'cbs_add_profile_fields' );

// Save the custom fields
function cbs_save_profile_fields( $user_id ) {
	if ( empty( $_POST['cbs_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cbs_profile_nonce'] ) ), 'cbs_save_profile_fields' ) )
        return;

	if ( !current_user_can( 'edit_user', $user_id ) )
		return;

	if ( isset( $_POST['birthday'] ) )
		update_user_meta( $user_id, 'birthday', sanitize_text_field( wp_unslash( $_POST['birthday'] ) ) );

	// Subscriptions, flatrates and cards are credit. Everybody may edit the own profile, so changing them needs the right to manage users.
	if ( !current_user_can( 'edit_users' ) )
		return;

	if ( isset( $_POST['abo'] ) )
		update_user_meta( $user_id, 'abo', intval( $_POST['abo'] ) );
	else
		update_user_meta( $user_id, 'abo', 0 );

	if ( isset( $_POST['abo_2'] ) )
		update_user_meta( $user_id, 'abo_2', intval( $_POST['abo_2'] ) );
	else
		update_user_meta( $user_id, 'abo_2', 0 );

	if ( isset( $_POST['abo_3'] ) )
		update_user_meta( $user_id, 'abo_3', intval( $_POST['abo_3'] ) );
	else
		update_user_meta( $user_id, 'abo_3', 0 );

	if ( isset( $_POST['abo_10'] ) )
		update_user_meta( $user_id, 'abo_10', intval( $_POST['abo_10'] ) );
	else
		update_user_meta( $user_id, 'abo_10', 0 );

	if ( isset( $_POST['abo_start'] ) )
		update_user_meta( $user_id, 'abo_start', sanitize_text_field( wp_unslash( $_POST['abo_start'] ) ) );

	if ( isset( $_POST['abo_expire'] ) )
		update_user_meta( $user_id, 'abo_expire', sanitize_text_field( wp_unslash( $_POST['abo_expire'] ) ) );

	if ( isset( $_POST['abo_course'] ) )
		update_user_meta( $user_id, 'abo_course', sanitize_text_field( wp_unslash( $_POST['abo_course'] ) ) );

	if ( isset( $_POST['abo_course_2'] ) )
		update_user_meta( $user_id, 'abo_course_2', sanitize_text_field( wp_unslash( $_POST['abo_course_2'] ) ) );

	if ( isset( $_POST['abo_course_3'] ) )
		update_user_meta( $user_id, 'abo_course_3', sanitize_text_field( wp_unslash( $_POST['abo_course_3'] ) ) );

	if ( isset( $_POST['abo_course_4'] ) )
		update_user_meta( $user_id, 'abo_course_4', sanitize_text_field( wp_unslash( $_POST['abo_course_4'] ) ) );

	if ( isset( $_POST['abo_course_5'] ) )
		update_user_meta( $user_id, 'abo_course_5', sanitize_text_field( wp_unslash( $_POST['abo_course_5'] ) ) );

	if ( isset( $_POST['abo_course_6'] ) )
		update_user_meta( $user_id, 'abo_course_6', sanitize_text_field( wp_unslash( $_POST['abo_course_6'] ) ) );

	if ( isset( $_POST['abo_course_7'] ) )
		update_user_meta( $user_id, 'abo_course_7', sanitize_text_field( wp_unslash( $_POST['abo_course_7'] ) ) );

	if ( isset( $_POST['abo_course_8'] ) )
		update_user_meta( $user_id, 'abo_course_8', sanitize_text_field( wp_unslash( $_POST['abo_course_8'] ) ) );

	if ( isset( $_POST['abo_course_9'] ) )
		update_user_meta( $user_id, 'abo_course_9', sanitize_text_field( wp_unslash( $_POST['abo_course_9'] ) ) );

	if ( isset( $_POST['abo_course_10'] ) )
		update_user_meta( $user_id, 'abo_course_10', sanitize_text_field( wp_unslash( $_POST['abo_course_10'] ) ) );

	if ( isset( $_POST['abo_alternate'] ) )
		update_user_meta( $user_id, 'abo_alternate', sanitize_text_field( wp_unslash( $_POST['abo_alternate'] ) ) );


	if ( isset( $_POST['flat'] ) )
		update_user_meta( $user_id, 'flat', intval( $_POST['flat'] ) );
	else
		update_user_meta( $user_id, 'flat', 0 );

	if ( isset( $_POST['flat_expire'] ) )
		update_user_meta( $user_id, 'flat_expire', sanitize_text_field( wp_unslash( $_POST['flat_expire'] ) ) );

	if ( isset( $_POST['flat_2'] ) )
		update_user_meta( $user_id, 'flat_2', intval( $_POST['flat_2'] ) );
	else
		update_user_meta( $user_id, 'flat_2', 0 );

	if ( isset( $_POST['flat_expire_2'] ) )
		update_user_meta( $user_id, 'flat_expire_2', sanitize_text_field( wp_unslash( $_POST['flat_expire_2'] ) ) );

	if ( isset( $_POST['flat_3'] ) )
		update_user_meta( $user_id, 'flat_3', intval( $_POST['flat_3'] ) );
	else
		update_user_meta( $user_id, 'flat_3', 0 );

	if ( isset( $_POST['flat_expire_3'] ) ) { update_user_meta( $user_id, 'flat_expire_3', sanitize_text_field( wp_unslash( $_POST['flat_expire_3'] ) ) ); }

	if ( isset( $_POST['flat_4'] ) )
		update_user_meta( $user_id, 'flat_4', intval( $_POST['flat_4'] ) );
	else
		update_user_meta( $user_id, 'flat_4', 0 );

	if ( isset( $_POST['flat_expire_4'] ) )
		update_user_meta( $user_id, 'flat_expire_4', sanitize_text_field( wp_unslash( $_POST['flat_expire_4'] ) ) );

	if ( isset( $_POST['flat_5'] ) )
		update_user_meta( $user_id, 'flat_5', intval( $_POST['flat_5'] ) );
	else
		update_user_meta( $user_id, 'flat_5', 0 );

	if ( isset( $_POST['flat_expire_5'] ) )
		update_user_meta( $user_id, 'flat_expire_5', sanitize_text_field( wp_unslash( $_POST['flat_expire_5'] ) ) );


	if ( isset( $_POST['card'] ) ) {
		if ( get_the_author_meta( 'card', $user_id ) != $_POST['card'] )
			cbs_log( $user_id, 'card', intval( $_POST['card'] ), 0, __FUNCTION__ );

		update_user_meta( $user_id, 'card', intval( $_POST['card'] ) );
	}

	if ( isset( $_POST['expire'] ) )
		update_user_meta( $user_id, 'expire', sanitize_text_field( wp_unslash( $_POST['expire'] ) ) );

	if ( isset( $_POST['card_2'] ) ) {
		if ( get_the_author_meta( 'card_2', $user_id ) != $_POST['card_2'] )
			cbs_log( $user_id, 'card_2', intval( $_POST['card_2'] ), 0, __FUNCTION__ );

		update_user_meta( $user_id, 'card_2', intval( $_POST['card_2'] ) );
	}

	if ( isset( $_POST['expire_2'] ) )
		update_user_meta( $user_id, 'expire_2', sanitize_text_field( wp_unslash( $_POST['expire_2'] ) ) );

	if ( isset( $_POST['card_3'] ) ) {
		if ( get_the_author_meta( 'card_3', $user_id ) != $_POST['card_3'] )
			cbs_log( $user_id, 'card_3', intval( $_POST['card_3'] ), 0, __FUNCTION__ );

		update_user_meta( $user_id, 'card_3', intval( $_POST['card_3'] ) );
	}

	if ( isset( $_POST['expire_3'] ) )
		update_user_meta( $user_id, 'expire_3', sanitize_text_field( wp_unslash( $_POST['expire_3'] ) ) );

	if ( isset( $_POST['card_4'] ) ) {
		if ( get_the_author_meta( 'card_4', $user_id ) != $_POST['card_4'] )
			cbs_log( $user_id, 'card_4', intval( $_POST['card_4'] ), 0, __FUNCTION__ );

		update_user_meta( $user_id, 'card_4', intval( $_POST['card_4'] ) );
	}

	if ( isset( $_POST['expire_4'] ) )
		update_user_meta( $user_id, 'expire_4', sanitize_text_field( wp_unslash( $_POST['expire_4'] ) ) );

	if ( isset( $_POST['card_5'] ) ) {
		if ( get_the_author_meta( 'card_5', $user_id ) != $_POST['card_5'] )
			cbs_log( $user_id, 'card_5', intval( $_POST['card_5'] ), 0, __FUNCTION__ );

		update_user_meta( $user_id, 'card_5', intval( $_POST['card_5'] ) );
	}

	if ( isset( $_POST['expire_5'] ) )
		update_user_meta( $user_id, 'expire_5', sanitize_text_field( wp_unslash( $_POST['expire_5'] ) ) );
}
add_action( 'personal_options_update', 'cbs_save_profile_fields' );
add_action( 'edit_user_profile_update', 'cbs_save_profile_fields' );

// Modify user table
function cbs_modify_user_table( $column ) {
	$price_level_title   = get_option( 'course_booking_system_price_level_title' );
	$price_level_title_2 = get_option( 'course_booking_system_price_level_title_2' );
	$price_level_title_3 = get_option( 'course_booking_system_price_level_title_3' );
	$price_level_title_4 = get_option( 'course_booking_system_price_level_title_4' );
	$price_level_title_5 = get_option( 'course_booking_system_price_level_title_5' );

	$column['abo_expire'] = __( 'Subscription(s) valid until', 'course-booking-system' );
	$column['card']       = __( 'Card', 'course-booking-system' ).' ('.$price_level_title.')';
	$column['expire']     = __( 'Card valid until', 'course-booking-system' );
	$column['card_2']     = __( 'Card', 'course-booking-system' ).' 2 ('.$price_level_title_2.')';
	$column['expire_2']   = __( 'Card valid until', 'course-booking-system' );
	$column['card_3']     = __( 'Card', 'course-booking-system' ).' 3 ('.$price_level_title_3.')';
	$column['expire_3']   = __( 'Card valid until', 'course-booking-system' );
	$column['card_4']     = __( 'Card', 'course-booking-system' ).' 4 ('.$price_level_title_4.')';
	$column['expire_4']   = __( 'Card valid until', 'course-booking-system' );
	$column['card_5']     = __( 'Card', 'course-booking-system' ).' 5 ('.$price_level_title_5.')';
	$column['expire_5']   = __( 'Card valid until', 'course-booking-system' );
	$column['registered'] = __( 'Registered', 'course-booking-system' );
	return $column;
}
add_filter( 'manage_users_columns', 'cbs_modify_user_table' );

function cbs_modify_user_table_row( $val, $column_name, $user_id ) {
	$date_format = get_option( 'date_format' );
	switch ( $column_name ) {
		case 'abo_expire' :
			if ( !empty( get_the_author_meta( 'abo_expire', $user_id ) ) )
				return date_i18n( $date_format, strtotime( get_the_author_meta( 'abo_expire', $user_id ) ) );
			else
				return;
		case 'card' :
			return get_the_author_meta( 'card', $user_id );
		case 'expire' :
			if ( !empty( get_the_author_meta( 'expire', $user_id ) ) )
				return date_i18n( $date_format, strtotime( get_the_author_meta( 'expire', $user_id ) ) );
			else
				return;
		case 'card_2' :
			return get_the_author_meta( 'card_2', $user_id );
		case 'expire_2' :
			if ( !empty( get_the_author_meta( 'expire_2', $user_id ) ) )
				return date_i18n( $date_format, strtotime( get_the_author_meta( 'expire_2', $user_id ) ) );
			else
				return;
		case 'card_3' :
			return get_the_author_meta( 'card_3', $user_id );
		case 'expire_3' :
			if ( !empty( get_the_author_meta( 'expire_3', $user_id ) ) )
				return date_i18n( $date_format, strtotime( get_the_author_meta( 'expire_3', $user_id ) ) );
			else
				return;
		case 'card_4' :
			return get_the_author_meta( 'card_4', $user_id );
		case 'expire_4' :
			if ( !empty( get_the_author_meta( 'expire_4', $user_id ) ) )
				return date_i18n( $date_format, strtotime( get_the_author_meta( 'expire_4', $user_id ) ) );
			else
				return;
		case 'card_5' :
			return get_the_author_meta( 'card_5', $user_id );
		case 'expire_5' :
			if ( !empty( get_the_author_meta( 'expire_5', $user_id ) ) )
				return date_i18n( $date_format, strtotime( get_the_author_meta( 'expire_5', $user_id ) ) );
			else
				return;
		case 'registered' :
			$user = get_userdata( $user_id );
			return '<abbr title="'.$user->user_registered.'">'.date_i18n( $date_format, strtotime( $user->user_registered ) ).'</abbr>';
		default:
	}
	return $val;
}
add_filter( 'manage_users_custom_column', 'cbs_modify_user_table_row', 10, 3 );

function cbs_remove_users_columns( $column_headers ) {
	unset( $column_headers['role'] );
	unset( $column_headers['posts'] );

	return $column_headers;
}
add_filter( 'manage_users_columns', 'cbs_remove_users_columns' );

function cbs_get_sortable_columns( $columns ) {
	return wp_parse_args( array( 'abo_expire' => 'abo_expire', 'expire' => 'expire', 'expire_2' => 'expire_2', 'expire_3' => 'expire_3', 'expire_4' => 'expire_4', 'expire_5' => 'expire_5', 'registered' => 'registered' ), $columns );
}
add_filter( 'manage_users_sortable_columns', 'cbs_get_sortable_columns' );

function cbs_order_users_by_date( $query ) {
	if ( !is_admin() )
		return;

	$orderby = $query->get( 'orderby' );
	if ( $orderby == 'abo_expire' ) {
		$query->set( 'meta_key', 'abo_expire' );
		$query->set( 'orderby', 'meta_value' );
	} else if ( $orderby == 'expire' ) {
		$query->set( 'meta_key', 'expire' );
		$query->set( 'orderby', 'meta_value' );
	} else if ( $orderby == 'expire_2' ) {
		$query->set( 'meta_key', 'expire_2' );
		$query->set( 'orderby', 'meta_value' );
	} else if ( $orderby == 'expire_3' ) {
		$query->set( 'meta_key', 'expire_3' );
		$query->set( 'orderby', 'meta_value' );
	} else if ( $orderby == 'expire_4' ) {
		$query->set( 'meta_key', 'expire_4' );
		$query->set( 'orderby', 'meta_value' );
	} else if ( $orderby == 'expire_5' ) {
		$query->set( 'meta_key', 'expire_5' );
		$query->set( 'orderby', 'meta_value' );
	}
}
add_action( 'pre_get_users', 'cbs_order_users_by_date' );
