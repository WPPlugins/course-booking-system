<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( $subscription_expiry < 0.1 ) // Hack for a subscription for one day
	$expire = '+1 day';
else if ( $subscription_expiry == 1.5 ) // Hack for a subscription for six weeks
	$expire = '+6 weeks';
else if ( $subscription_expiry == 2.5 ) // Hack for a subscription for ten weeks
	$expire = '+10 weeks';
else if ( $subscription_expiry == 2.75 ) // Hack for a subscription for eleven weeks
	$expire = '+11 weeks';
else if ( $subscription_expiry == 3.25 ) // Hack for a subscription for fourteen weeks
	$expire = '+14 weeks';
else if ( $subscription_expiry == 3.75 ) // Hack for a subscription for sixteen weeks
	$expire = '+16 weeks';
else
	$expire = '+'.$subscription_expiry.' months'.' -1 day';

$abo_expire = get_the_author_meta( 'abo_expire', $user_id );
$abo_alternate = get_the_author_meta( 'abo_alternate', $user_id );
$abo_alternate = explode( ',', $abo_alternate );

if ( !empty( $subscription_start ) ) {
	if ( empty( $abo_expire ) || $abo_expire < gmdate( 'Y-m-d' ) ) {
		update_user_meta( $user_id, 'abo_start', $subscription_start );
	} else {
		for ( $i = strtotime( $abo_expire ); $i < strtotime( $subscription_start ); $i = strtotime( '+1 day', $i ) ) {
			if ( !in_array( $i, $abo_alternate ) )
				$abo_alternate[] = gmdate( 'Y-m-d', $i );
		}
		update_user_meta( $user_id, 'abo_alternate', implode( ',', $abo_alternate ) );

		if ( $abo_expire > gmdate( 'Y-m-d', strtotime( '+1 month' ) ) ) {
			$abo_course = get_the_author_meta( 'abo_course', $user_id );
			if ( !empty( $abo_course ) ) :
				update_user_meta( $user_id, 'abo_course', '' );
				update_user_meta( $user_id, 'abo_course_2', $abo_course );
			endif;
		}
	}

	$abo_expire = gmdate( 'Y-m-d', strtotime( $subscription_start.' '.$expire ) );
} else {
	if ( $abo_expire > gmdate( 'Y-m-d' ) ) :
		$abo_expire = gmdate( 'Y-m-d', strtotime( $abo_expire.' '.$expire ) );

		$abo_course = get_the_author_meta( 'abo_course', $user_id );
		if ( !empty( $abo_course ) ) :
			update_user_meta( $user_id, 'abo_course', '' );
			update_user_meta( $user_id, 'abo_course_2', $abo_course );
		endif;
	else :
		$abo_expire = gmdate( 'Y-m-d', strtotime( $expire ) );
	endif;
}
update_user_meta( $user_id, 'abo_expire', $abo_expire );
update_user_meta( $user_id, 'abo_price_level', $subscription_price_level ); // The account and the course choice limit the subscription to courses of this price level

// Extend card expiry date
$card_names   = array( 1 => 'card', 2 => 'card_2', 3 => 'card_3', 4 => 'card_4', 5 => 'card_5' );
$card_name    = $card_names[$subscription_price_level];
$card         = get_the_author_meta( $card_name, $user_id );

$expire_names = array( 1 => 'expire', 2 => 'expire_2', 3 => 'expire_3', 4 => 'expire_4', 5 => 'expire_5' );
$expire_name  = $expire_names[$subscription_price_level];
$expire       = get_the_author_meta( $expire_name, $user_id );

/* if ( !empty( $subscription_start ) || ( $card > 0 && $expire < gmdate( 'Y-m-d' ) ) ) { // Empty card quantity before extending expiry date if new subscription has a start date or card is expired
	update_user_meta( $user_id, $card_name, 0 );
	cbs_log( $user_id, $card_name, 0, '', 'subscription' );
} */

if ( strtotime( $abo_expire ) > strtotime( $expire ) )
	update_user_meta( $user_id, $expire_name, $abo_expire );