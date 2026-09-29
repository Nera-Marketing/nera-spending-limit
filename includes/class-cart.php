<?php
/**
 * Add-to-cart: tell the customer, before it lands in the basket, that the basket
 * will take them over their spending limit, and let them choose to continue.
 *
 * The theme's AJAX add to cart asks this class through the
 * `nera_add_to_cart_confirmation` filter once the new items (and any add-ons) are
 * in the basket, so the amount compared is the whole basket after adding, the same
 * figure the checkout card shows as "This order". It only informs: checkout still
 * enforces the limit.
 *
 * @package Nera_Spending_Limit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Nera_SL_Cart
 */
class Nera_SL_Cart {

	/**
	 * Init.
	 */
	public static function init() {
		add_filter( 'nera_add_to_cart_confirmation', array( __CLASS__, 'confirmation' ), 10, 3 );
	}

	/**
	 * Confirmation payload when the basket would exceed the customer's limit.
	 *
	 * @param array|null $current         Payload from an earlier callback, if any.
	 * @param int        $product_id      Product being added.
	 * @param float|null $projected_total What the basket would total after the add, when the
	 *                                    caller has not added anything yet (the Lucky Dip
	 *                                    dialogs ask first). Null: read the basket as it is.
	 * @return array|null Null when nothing needs confirming.
	 */
	public static function confirmation( $current, $product_id = 0, $projected_total = null ) {
		unset( $product_id );

		if ( null !== $current || ! Nera_SL_Settings::is_enabled() || ! is_user_logged_in() || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $current;
		}

		if ( null !== $projected_total ) {
			$total = (float) $projected_total;
		} else {
			// The basket may have just changed in this request.
			WC()->cart->calculate_totals();
			$total = (float) WC()->cart->get_total( 'edit' );
		}
		$eval  = Nera_SL_User_Limit::evaluate_for_user( get_current_user_id(), $total );

		if ( empty( $eval['has_limit'] ) || 'ok' === $eval['state'] ) {
			return $current;
		}

		$message = strtr(
			Nera_SL_Settings::over_limit_message(),
			array(
				'{limit}' => wp_strip_all_tags( wc_price( (float) $eval['window']['limit'] ) ),
				'{spent}' => wp_strip_all_tags( wc_price( (float) $eval['spent_before'] ) ),
				'{total}' => wp_strip_all_tags( wc_price( (float) $eval['cart_total'] ) ),
				'{over}'  => wp_strip_all_tags( wc_price( max( 0.0, (float) $eval['over_amount'] ) ) ),
			)
		);

		return array(
			'title'   => __( 'You are over your spending limit', 'nera-spending-limit' ),
			'message' => $message,
			'ok'      => __( 'Continue anyway', 'nera-spending-limit' ),
			'cancel'  => __( 'Cancel', 'nera-spending-limit' ),
		);
	}
}
