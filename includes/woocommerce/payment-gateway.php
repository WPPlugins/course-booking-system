<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

// Compatibility with Stripe Payment Methods
function cbs_payment_add_supported_types() {
    return array(
        'simple',
		'variable',
		'variation',
		'subscription',
		'variable-subscription',
		'subscription_variation',
		'booking',
		'bundle',
		'composite',
		'redeem',
		'video'
    );
}
add_filter( 'wc_stripe_payment_request_supported_types', 'cbs_payment_add_supported_types' );

// Card redemption
function cbs_register_redemption_payment_method_type() {
	if ( !class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) )
		return;

	final class WC_Gateway_Redemption_Blocks extends AbstractPaymentMethodType {

		private $gateway;
		protected $name = 'redemption';

		public function initialize() {
			$this->settings = get_option( 'woocommerce_redemption_settings', [] );
			$this->gateway = new WC_Gateway_Redemption();
		}

		public function is_active() {
			return $this->gateway->is_available();
		}

		public function get_payment_method_script_handles() {

			wp_register_script(
				'cbs_redemption_gateway-blocks-integration',
				plugin_dir_url( __FILE__ ).'payment-gateway.js',
				[
					'wc-blocks-registry',
					'wc-settings',
					'wp-element',
					'wp-html-entities',
					'wp-i18n',
				],
				cbs_get_version_number(),
				true
			);

			if ( function_exists( 'wp_set_script_translations' ) )
				wp_set_script_translations( 'cbs_redemption_gateway-blocks-integration');

			return [ 'cbs_redemption_gateway-blocks-integration' ];
		}

		public function get_payment_method_data() {
			return [
				'title' => $this->gateway->title,
				'description' => $this->gateway->description,
			];
		}

	}

	add_action( 'woocommerce_blocks_payment_method_type_registration', function( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
		$payment_method_registry->register( new WC_Gateway_Redemption_Blocks );
	} );
}
add_action( 'woocommerce_blocks_loaded', 'cbs_register_redemption_payment_method_type' );

function cbs_init_redemption_gateway_class() {
	if ( !class_exists( 'WC_Payment_Gateway' ) )
		return;

	class WC_Gateway_Redemption extends WC_Payment_Gateway {
		/**
		 * Constructor for the gateway.
		 */
		public function __construct() {
			$this->id                 = 'redemption';
			$this->icon               = apply_filters( 'woocommerce_redemption_gateway_icon', '' );
			$this->has_fields         = false;
			$this->method_title       = __( 'Card redemption', 'course-booking-system' );
			$this->method_description = __( 'Allows payment via an existing and valid card of the Course Booking System. This payment method is only possible for videos. If a customer does not have a valid card, this payment method will not be offered.', 'course-booking-system' );

			// Load the settings.
			$this->init_form_fields();
			$this->init_settings();

			// Define user set variables
			$this->title       = $this->get_option( 'title' );
			$this->description = $this->get_option( 'description' );
			// $this->instructions = $this->get_option( 'instructions', $this->description );
			// $this->order_status = $this->get_option( 'order_status', 'completed' );

			// Actions
			/* add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thankyou_page' ) );

			// Customer emails
			add_action( 'woocommerce_email_before_order_table', array( $this, 'email_instructions' ), 10, 3 ); */
		}

		/**
		 * Initialise Gateway Settings Form Fields.
		 */
		public function init_form_fields() {

			$this->form_fields = array(
				'enabled' => array(
					'title'   => __( 'Enable/Disable', 'course-booking-system' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable card redemption', 'course-booking-system' ),
					'default' => 'yes'
				),
				'title' => array(
					'title'       => __( 'Title', 'course-booking-system' ),
					'type'        => 'text',
					'description' => __( 'This controls the title which the user sees during checkout.', 'course-booking-system' ),
					'default'     => __( 'Card redemption', 'course-booking-system' ),
					'desc_tip'    => true,
				),
				'description' => array(
					'title'       => __( 'Description', 'course-booking-system' ),
					'type'        => 'textarea',
					'description' => __( 'Payment method description that the customer will see on your checkout.', 'course-booking-system' ),
					'default'     => __( 'Use your existing card to redeem. Credit will be deducted from your card according to the number of videos.', 'course-booking-system' ),
					'desc_tip'    => true,
				),
				/* 'order_status' => array(
					'title'       => __( 'Order Status', 'course-booking-system' ),
					'type'        => 'select',
					'class'       => 'wc-enhanced-select',
					'description' => __( 'Choose which order status should be applied after a customer has chosen to pay by this payment method.', 'course-booking-system' ),
					'default'     => 'wc-completed',
					'desc_tip'    => true,
					'options'     => wc_get_order_statuses()
				),
				'instructions' => array(
					'title'       => __( 'Instructions', 'course-booking-system' ),
					'type'        => 'textarea',
					'description' => __( 'Instructions that will be added to the thank you page and emails.', 'course-booking-system' ),
					'default'     => __( 'Paid by card redemption.', 'course-booking-system' ),
					'desc_tip'    => true,
				), */
			);
		}

		/**
		 * Output for the order received page.
		 */
		public function thankyou_page() {
			/* if ( $this->instructions )
				echo wpautop( wptexturize( $this->instructions ) ); */
		}

		/**
		 * Add content to the WC emails.
		 *
		 * @access public
		 * @param WC_Order $order
		 * @param bool $sent_to_admin
		 * @param bool $plain_text
		 */
		public function email_instructions( $order, $sent_to_admin, $plain_text = false ) {
			/* if ( $this->instructions && !$sent_to_admin && 'redemption' === $order->payment_method )
				echo wpautop( wptexturize( $this->instructions ) ) . PHP_EOL; */
		}

		/**
		 * Process the payment and return the result.
		 *
		 * @param int $order_id
		 * @return array
		 */
		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );

			// The payment method is only offered for a cart of videos and a valid card, but a request can name it anyway. So everything is checked again before the order is completed: the customer, the card and that this order is the one of the cart.
			if ( !$order || !is_user_logged_in() || $order->get_customer_id() != get_current_user_id() || is_null( WC()->cart ) || !cbs_is_redemption_possible() || !cbs_is_redemption_order( $order ) ) {
				wc_add_notice( esc_html__( 'No valid card available.', 'course-booking-system' ), 'error' );

				return array( 'result' => 'failure' );
			}

			// $status = 'wc-' === substr( $this->order_status, 0, 3 ) ? substr( $this->order_status, 3 ) : $this->order_status;
			$status = 'wc-completed';

			// Set order status
			$order->update_status( $status, __( 'Payed by card redemption payment method.', 'course-booking-system' ) );

			// Redeem card
			foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
				$product = $cart_item['data'];
				$price_level = get_post_meta( $product->get_id(), '_video_price_level', true );

				$date = gmdate( 'Y-m-d' );
				$user_id = get_current_user_id();
				$price_level_for_lower_course = get_option( 'course_booking_system_price_level_for_lower_course' );
				if ( is_user_logged_in() && $price_level == 5 ) {
					$card_name = 'card_5';
					$expire_name = 'expire_5';

					$card = get_the_author_meta( $card_name, $user_id );
					$expire = get_the_author_meta( $expire_name, $user_id );

					$flat = get_the_author_meta( 'flat_5', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire_5', $user_id );
				} else if ( is_user_logged_in() && $price_level == 4 ) {
					$card_name = 'card_4';
					$expire_name = 'expire_4';

					$card = get_the_author_meta( $card_name, $user_id );
					$expire = get_the_author_meta( $expire_name, $user_id );

					if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_5';
						$expire_name = 'expire_5';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					}

					$flat = get_the_author_meta( 'flat_4', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire_4', $user_id );
				} else if ( is_user_logged_in() && $price_level == 3 ) {
					$card_name = 'card_3';
					$expire_name = 'expire_3';

					$card = get_the_author_meta( $card_name, $user_id );
					$expire = get_the_author_meta( $expire_name, $user_id );

					if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_4';
						$expire_name = 'expire_4';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_5';
						$expire_name = 'expire_5';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					}

					$flat = get_the_author_meta( 'flat_3', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire_3', $user_id );
				} else if ( is_user_logged_in() && $price_level == 2 ) {
					$card_name = 'card_2';
					$expire_name = 'expire_2';

					$card = get_the_author_meta( $card_name, $user_id );
					$expire = get_the_author_meta( $expire_name, $user_id );

					if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_3';
						$expire_name = 'expire_3';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_4';
						$expire_name = 'expire_4';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_5';
						$expire_name = 'expire_5';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					}

					$flat = get_the_author_meta( 'flat_2', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire_2', $user_id );
				} else if ( is_user_logged_in() ) {
					$card_name = 'card';
					$expire_name = 'expire';

					$card = get_the_author_meta( $card_name, $user_id );
					$expire = get_the_author_meta( $expire_name, $user_id );

					if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_2';
						$expire_name = 'expire_2';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_3';
						$expire_name = 'expire_3';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_4';
						$expire_name = 'expire_4';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					} if ( $price_level_for_lower_course && ( $card <= 0 || gmdate( 'Y-m-d', strtotime($expire) ) < $date ) ) {
						$card_name = 'card_5';
						$expire_name = 'expire_5';

						$card = get_the_author_meta( $card_name, $user_id );
						$expire = get_the_author_meta( $expire_name, $user_id );
					}

					$flat = get_the_author_meta( 'flat', $user_id );
					$flat_expire = get_the_author_meta( 'flat_expire', $user_id );
				}

				if ( $flat && gmdate( 'Y-m-d', strtotime($flat_expire) ) >= $date ) {
					// Pay by flat
				} else {
					$card--;
					update_user_meta( $user_id, $card_name, $card );
					cbs_log( $user_id, $card_name, $card, $cart_item['product_id'], __FUNCTION__ );
				}
			}

			// Reduce stock levels
			wc_reduce_stock_levels( $order->get_id() );

			// Remove cart
			WC()->cart->empty_cart();

			// Mark the payment as processed
			$order->payment_complete();

			// Return thankyou redirect
			return array(
				'result'	=> 'success',
				'redirect'  => $this->get_return_url( $order )
			);
		}
	}
}
add_action( 'plugins_loaded', 'cbs_init_redemption_gateway_class' );

function cbs_add_redemption_gateway_class( $methods ) {
	$methods[] = 'WC_Gateway_Redemption'; 
	return $methods;
}
add_filter( 'woocommerce_payment_gateways', 'cbs_add_redemption_gateway_class' );

function cbs_conditional_payment_gateways( $available_gateways ) {
	// The backend lists all payment methods. Requests to admin-ajax.php count as backend as well, but they can be a checkout.
	if ( is_admin() && !wp_doing_ajax() )
		return $available_gateways;

	// The cart says nothing about an existing order that is paid later, so that one cannot be paid with a card
	if ( is_checkout_pay_page() || !cbs_is_redemption_possible() )
		unset( $available_gateways['redemption'] );

	return $available_gateways;
}
add_filter( 'woocommerce_available_payment_gateways', 'cbs_conditional_payment_gateways', 10, 1 );

// Whether the cart can be paid with a card: it only contains videos and the customer has a valid card or flatrate for them
function cbs_is_redemption_possible() {
	global $woocommerce;
	$video_in_cart = false;

	if ( !is_null( WC()->cart ) ) {
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product = $cart_item['data'];
			$price_level = get_post_meta( $product->get_id(), '_video_price_level', true );

			$date = gmdate( 'Y-m-d' );
			$user_id = get_current_user_id();
			$price_level_for_lower_course = get_option( 'course_booking_system_price_level_for_lower_course' );
			if ( is_user_logged_in() && $price_level == 5 ) {
				$card = get_the_author_meta( 'card_5', $user_id );
				$expire = get_the_author_meta( 'expire_5', $user_id );

				$flat = get_the_author_meta( 'flat_5', $user_id );
				$flat_expire = get_the_author_meta( 'flat_expire_5', $user_id );
			} else if ( is_user_logged_in() && $price_level == 4 ) {
				$card = get_the_author_meta( 'card_4', $user_id );
				$expire = get_the_author_meta( 'expire_4', $user_id );

				if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_5', $user_id );
					$expire = get_the_author_meta( 'expire_5', $user_id );
				}

				$flat = get_the_author_meta( 'flat_4', $user_id );
				$flat_expire = get_the_author_meta( 'flat_expire_4', $user_id );
			} else if ( is_user_logged_in() && $price_level == 3 ) {
				$card = get_the_author_meta( 'card_3', $user_id );
				$expire = get_the_author_meta( 'expire_3', $user_id );

				if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_4', $user_id );
					$expire = get_the_author_meta( 'expire_4', $user_id );
				} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_5', $user_id );
					$expire = get_the_author_meta( 'expire_5', $user_id );
				}

				$flat = get_the_author_meta( 'flat_3', $user_id );
				$flat_expire = get_the_author_meta( 'flat_expire_3', $user_id );
			} else if ( is_user_logged_in() && $price_level == 2 ) {
				$card = get_the_author_meta( 'card_2', $user_id );
				$expire = get_the_author_meta( 'expire_2', $user_id );

				if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_3', $user_id );
					$expire = get_the_author_meta( 'expire_3', $user_id );
				} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_4', $user_id );
					$expire = get_the_author_meta( 'expire_4', $user_id );
				} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_5', $user_id );
					$expire = get_the_author_meta( 'expire_5', $user_id );
				}

				$flat = get_the_author_meta( 'flat_2', $user_id );
				$flat_expire = get_the_author_meta( 'flat_expire_2', $user_id );
			} else if ( is_user_logged_in() ) {
				$card = get_the_author_meta( 'card', $user_id );
				$expire = get_the_author_meta( 'expire', $user_id );

				if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_2', $user_id );
					$expire = get_the_author_meta( 'expire_2', $user_id );
				} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_3', $user_id );
					$expire = get_the_author_meta( 'expire_3', $user_id );
				} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_4', $user_id );
					$expire = get_the_author_meta( 'expire_4', $user_id );
				} if ( $price_level_for_lower_course && ( $card <= 0 || $expire < $date ) ) {
					$card = get_the_author_meta( 'card_5', $user_id );
					$expire = get_the_author_meta( 'expire_5', $user_id );
				}

				$flat = get_the_author_meta( 'flat', $user_id );
				$flat_expire = get_the_author_meta( 'flat_expire', $user_id );
			}

			// Guests have no card, the variables above are only set for logged-in users
			if ( is_user_logged_in() && !empty( $price_level ) && ( ( $card >= $woocommerce->cart->cart_contents_count && $expire >= $date ) || ( $flat && $flat_expire >= $date ) ) ) {
				$video_in_cart = true;
			} else {
				$video_in_cart = false;
				break;
			}
		}
	}

	return $video_in_cart;
}

// Whether the order consists of exactly the products in the cart, so paying the cart pays this order
function cbs_is_redemption_order( $order ) {
	$cart_products = array();
	foreach ( WC()->cart->get_cart() as $cart_item ) {
		$product_id = $cart_item['data']->get_id();
		$cart_products[$product_id] = ( isset( $cart_products[$product_id] ) ? $cart_products[$product_id] : 0 ) + $cart_item['quantity'];
	}

	$order_products = array();
	foreach ( $order->get_items() as $item ) {
		$product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
		$order_products[$product_id] = ( isset( $order_products[$product_id] ) ? $order_products[$product_id] : 0 ) + $item->get_quantity();
	}

	ksort( $cart_products );
	ksort( $order_products );

	return !empty( $order_products ) && $cart_products == $order_products;
}

/* // Process the payment
function cbs_process_redemption_payment(){
	if ( $_POST['payment_method'] != 'redemption' )
		return;

	if ( !isset($_POST['transaction']) || empty($_POST['transaction']) )
		wc_add_notice( esc_html__( 'Please add your transaction ID', 'course-booking-system' ), 'error' );
}
add_action( 'woocommerce_checkout_process', 'cbs_process_redemption_payment' );

// Update the order meta with field value
function cbs_redemption_payment_update_order_meta( $order_id ) {

	if ( $_POST['payment_method'] != 'redemption' )
		return;

	$order = wc_get_order( $post_id );
	$order->update_meta_data( 'transaction', $_POST['transaction'] );
	$order->save();
}
add_action( 'woocommerce_checkout_update_order_meta', 'cbs_redemption_payment_update_order_meta' );

// Display field value on the order edit page
function cbs_redemption_checkout_field_display_admin_order_meta( $order ) {
	$method = $order->get_meta( '_payment_method', true );
	if ( $method != 'redemption' )
		return;

	echo '<p><strong>'.esc_html__( 'Transaction ID' ).':</strong> ' . $order->get_meta( 'transaction', true ) . '</p>';
}
add_action( 'woocommerce_admin_order_data_after_billing_address', 'cbs_redemption_checkout_field_display_admin_order_meta', 10, 1 ); */
