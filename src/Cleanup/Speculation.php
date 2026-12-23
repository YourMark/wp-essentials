<?php
/**
 * Speculative loading.
 *
 * @package YourMark\Essentials
 */

namespace YourMark\Essentials\Cleanup;

/**
 * Prerenders the next page instead of only prefetching it, and keeps WooCommerce's
 * cart, checkout and account pages out of the rules.
 *
 * Core prefetches a link once it is pressed. Prerendering on a short hover or
 * press renders the whole page in advance, so it opens close to instantly.
 * Core still decides who gets rules: logged-out visitors on sites with pretty
 * permalinks, from WordPress 6.8. A valid mode or eagerness set through core's
 * constants or environment variables (WordPress 7.1) wins.
 */
final class Speculation {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function register(): void {
		// Early, so a plugin with its own settings on the same filter wins.
		add_filter( 'wp_speculation_rules_configuration', [ self::class, 'configure' ], 5 );
		add_filter( 'wp_speculation_rules_href_exclude_paths', [ self::class, 'exclude_shop_pages' ] );
	}

	/**
	 * Replace core's automatic mode and eagerness.
	 *
	 * @param mixed $config Core's configuration, or null when speculative loading is off.
	 * @return mixed
	 */
	public static function configure( $config ) {
		if ( ! is_array( $config ) ) {
			return $config;
		}

		/**
		 * Filters the mode and eagerness speculative loading uses.
		 *
		 * Return an empty array to keep core's defaults. To turn speculative loading
		 * off, return null from core's own wp_speculation_rules_configuration filter.
		 *
		 * @param array<string, string> $settings Default mode 'prerender', eagerness 'moderate'.
		 */
		$settings = (array) apply_filters(
			'yourmark/cleanup/speculation_rules',
			[
				'mode'      => 'prerender',
				'eagerness' => 'moderate',
			]
		);

		$overrides = [
			'mode'      => 'WP_SPECULATIVE_LOADING_DEFAULT_MODE',
			'eagerness' => 'WP_SPECULATIVE_LOADING_DEFAULT_EAGERNESS',
		];

		foreach ( $overrides as $key => $constant ) {
			if ( isset( $settings[ $key ] ) && ( $config[ $key ] ?? 'auto' ) === 'auto' && ! self::overridden( $constant ) ) {
				$config[ $key ] = $settings[ $key ];
			}
		}

		return $config;
	}

	/**
	 * Exclude WooCommerce's cart, checkout and account pages.
	 *
	 * WooCommerce adds no exclusions of its own, and prerendering those pages
	 * renders a cart or starts a checkout the visitor may never open.
	 *
	 * @param mixed $paths Path patterns, relative to the home URL.
	 * @return mixed
	 */
	public static function exclude_shop_pages( $paths ) {
		if ( ! is_array( $paths ) || ! function_exists( 'wc_get_page_permalink' ) ) {
			return $paths;
		}

		$home = trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );

		foreach ( [ 'cart', 'checkout', 'myaccount' ] as $page ) {
			$path = trailingslashit( (string) wp_parse_url( wc_get_page_permalink( $page ), PHP_URL_PATH ) );

			// An unset page falls back to the home URL, which must stay included.
			if ( $path === $home ) {
				continue;
			}

			// The page with and without a trailing slash, as permalinks differ, and everything below it.
			array_push( $paths, untrailingslashit( $path ), $path . '*' );
		}

		return $paths;
	}

	/**
	 * Whether core's constant or environment variable sets this part to a value core accepts.
	 *
	 * @param string $name Constant and environment variable name.
	 * @return bool
	 */
	private static function overridden( string $name ): bool {
		if ( ! function_exists( 'wp_get_speculative_loading_override' ) ) {
			return false;
		}

		$value = wp_get_speculative_loading_override( $name );

		return str_ends_with( $name, '_MODE' )
			? \WP_Speculation_Rules::is_valid_mode( $value )
			: \WP_Speculation_Rules::is_valid_eagerness( $value ) && $value !== 'immediate';
	}
}
