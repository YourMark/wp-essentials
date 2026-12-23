<?php
/**
 * WooCommerce features most sites do not need.
 *
 * @package YourMark\Essentials
 */

namespace YourMark\Essentials\Cleanup;

/**
 * Turns off WooCommerce's order attribution.
 *
 * It loads two scripts on every page and sets sourcebuster cookies to track
 * where a visitor came from, which needs consent first. Analytics answers the
 * same question. The whole feature goes: the Origin column and attribution box
 * in the orders admin too, and WooCommerce's own setting stays off.
 */
final class WooCommerce {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'pre_option_woocommerce_feature_order_attribution_enabled', [ self::class, 'order_attribution' ] );
	}

	/**
	 * Answer the feature's option with "no", unless the site keeps it.
	 *
	 * @param mixed $pre False to read the option from the database.
	 * @return mixed
	 */
	public static function order_attribution( $pre ) {
		/**
		 * Filters whether WooCommerce's order attribution stays available.
		 *
		 * @param bool $keep Default false.
		 */
		return apply_filters( 'yourmark/cleanup/order_attribution', false ) ? $pre : 'no';
	}
}
