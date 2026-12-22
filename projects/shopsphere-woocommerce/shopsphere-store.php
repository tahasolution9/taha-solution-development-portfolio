<?php
/**
 * Plugin Name:       ShopSphere Store (Sample)
 * Plugin URI:        https://example.invalid/shopsphere-store
 * Description:       Fictional sample WooCommerce add-on by Taha Solutions: stock badges, custom coupon rules, a wishlist shortcode/AJAX toggle, low-stock admin alerts and REST endpoints for orders and store stats. Demonstration code only — not a live store.
 * Version:           1.0.0
 * Author:            Taha Solutions
 * License:           GPL-2.0-or-later
 * Text Domain:       shopsphere-store
 * Requires Plugins:  woocommerce
 *
 * @package ShopSphere_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'SHOPSPHERE_VERSION', '1.0.0' );
define( 'SHOPSPHERE_WISHLIST_META', '_shopsphere_wishlist' );
define( 'SHOPSPHERE_BADGE_META', '_shopsphere_badge_text' );
define( 'SHOPSPHERE_LOW_STOCK_THRESHOLD', 5 );

/**
 * Register the optional per-product badge text meta field.
 *
 * The value is sanitized on save and escaped on output, mirroring how a
 * real WooCommerce extension would store a small piece of product data.
 */
function shopsphere_register_product_meta() {
	register_post_meta(
		'product',
		SHOPSPHERE_BADGE_META,
		array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => static function () {
				return current_user_can( 'edit_products' );
			},
		)
	);
}
add_action( 'init', 'shopsphere_register_product_meta' );

/**
 * Human-readable stock state for a product: in, low or out.
 *
 * @param WC_Product $product WooCommerce product object.
 * @return array{state:string,label:string} State slug and display label.
 */
function shopsphere_stock_state( $product ) {
	if ( ! $product->is_in_stock() ) {
		return array(
			'state' => 'out',
			'label' => __( 'Out of stock', 'shopsphere-store' ),
		);
	}

	$quantity = $product->get_stock_quantity();
	if ( null !== $quantity && $quantity <= SHOPSPHERE_LOW_STOCK_THRESHOLD ) {
		return array(
			'state' => 'low',
			/* translators: %d: remaining stock quantity. */
			'label' => sprintf( __( 'Low stock — only %d left', 'shopsphere-store' ), $quantity ),
		);
	}

	return array(
		'state' => 'in',
		'label' => __( 'In stock', 'shopsphere-store' ),
	);
}

/**
 * Print a stock badge (and optional custom badge text) on product pages.
 *
 * Hooked into the single-product summary, the same place WooCommerce
 * prints price and the add-to-cart form.
 */
function shopsphere_render_stock_badge() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$stock = shopsphere_stock_state( $product );
	$badge = get_post_meta( $product->get_id(), SHOPSPHERE_BADGE_META, true );

	printf(
		'<p class="shopsphere-stock shopsphere-stock--%1$s">%2$s%3$s</p>',
		esc_attr( $stock['state'] ),
		esc_html( $stock['label'] ),
		$badge ? ' · <span class="shopsphere-badge">' . esc_html( $badge ) . '</span>' : ''
	);
}
add_action( 'woocommerce_single_product_summary', 'shopsphere_render_stock_badge', 25 );

/**
 * Also show the badge in shop/archive loops, after each product title.
 */
function shopsphere_render_loop_stock_badge() {
	global $product;

	if ( $product instanceof WC_Product ) {
		$stock = shopsphere_stock_state( $product );
		printf(
			'<span class="shopsphere-stock shopsphere-stock--%1$s">%2$s</span>',
			esc_attr( $stock['state'] ),
			esc_html( $stock['label'] )
		);
	}
}
add_action( 'woocommerce_after_shop_loop_item_title', 'shopsphere_render_loop_stock_badge', 5 );

/**
 * Custom coupon rules for the sample store's two demo coupons.
 *
 * WELCOME10 requires a minimum spend; FREESHIP is only valid when the
 * cart actually needs shipping. WooCommerce still owns the discount
 * maths — this filter only validates, exactly like a production
 * promotion rule would.
 *
 * @param bool      $valid  Whether WooCommerce considers the coupon valid.
 * @param WC_Coupon $coupon Coupon being applied.
 * @return bool
 */
function shopsphere_validate_coupon( $valid, $coupon ) {
	if ( ! $valid || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $valid;
	}

	$code = strtolower( $coupon->get_code() );

	if ( 'welcome10' === $code && WC()->cart->get_subtotal() < 25 ) {
		wc_add_notice(
			__( 'WELCOME10 needs a subtotal of at least $25.', 'shopsphere-store' ),
			'error'
		);
		return false;
	}

	if ( 'freeship' === $code && ! WC()->cart->needs_shipping() ) {
		wc_add_notice(
			__( 'FREESHIP only applies to orders that need shipping.', 'shopsphere-store' ),
			'error'
		);
		return false;
	}

	return $valid;
}
add_filter( 'woocommerce_coupon_is_valid', 'shopsphere_validate_coupon', 10, 2 );

/**
 * Current user's wishlist product IDs (stored in user meta).
 *
 * @param int $user_id User ID; defaults to the current user.
 * @return int[] Product IDs.
 */
function shopsphere_get_wishlist( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return array();
	}

	$ids = get_user_meta( $user_id, SHOPSPHERE_WISHLIST_META, true );
	if ( ! is_array( $ids ) ) {
		return array();
	}

	return array_values( array_unique( array_map( 'absint', $ids ) ) );
}

/**
 * AJAX: toggle a product in the logged-in user's wishlist.
 *
 * Protected by a nonce and a login check; the product ID is sanitized
 * with absint() and verified to be a real product before saving.
 */
function shopsphere_ajax_toggle_wishlist() {
	check_ajax_referer( 'shopsphere_wishlist', 'nonce' );

	if ( ! is_user_logged_in() ) {
		wp_send_json_error(
			array( 'message' => __( 'Please log in to use the wishlist.', 'shopsphere-store' ) ),
			401
		);
	}

	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$product    = $product_id ? wc_get_product( $product_id ) : false;
	if ( ! $product ) {
		wp_send_json_error(
			array( 'message' => __( 'That product does not exist.', 'shopsphere-store' ) ),
			404
		);
	}

	$user_id  = get_current_user_id();
	$wishlist = shopsphere_get_wishlist( $user_id );
	$index    = array_search( $product_id, $wishlist, true );

	if ( false === $index ) {
		$wishlist[] = $product_id;
		$added      = true;
	} else {
		unset( $wishlist[ $index ] );
		$wishlist = array_values( $wishlist );
		$added    = false;
	}

	update_user_meta( $user_id, SHOPSPHERE_WISHLIST_META, $wishlist );

	wp_send_json_success(
		array(
			'added'    => $added,
			'wishlist' => $wishlist,
		)
	);
}
add_action( 'wp_ajax_shopsphere_toggle_wishlist', 'shopsphere_ajax_toggle_wishlist' );

/**
 * Shortcode: [shopsphere_wishlist] renders the current user's wishlist
 * with links back to each product. All output is escaped.
 *
 * @return string HTML for the wishlist, or a prompt to log in / add items.
 */
function shopsphere_wishlist_shortcode() {
	if ( ! is_user_logged_in() ) {
		return '<p class="shopsphere-wishlist-empty">'
			. esc_html__( 'Log in to see your wishlist.', 'shopsphere-store' )
			. '</p>';
	}

	$ids = shopsphere_get_wishlist();
	if ( empty( $ids ) ) {
		return '<p class="shopsphere-wishlist-empty">'
			. esc_html__( 'Your wishlist is empty.', 'shopsphere-store' )
			. '</p>';
	}

	$html = '<ul class="shopsphere-wishlist">';
	foreach ( $ids as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			continue;
		}
		$stock = shopsphere_stock_state( $product );
		$html .= sprintf(
			'<li><a href="%1$s">%2$s</a> — %3$s <span class="shopsphere-stock shopsphere-stock--%4$s">%5$s</span></li>',
			esc_url( get_permalink( $product_id ) ),
			esc_html( $product->get_name() ),
			wp_kses_post( $product->get_price_html() ),
			esc_attr( $stock['state'] ),
			esc_html( $stock['label'] )
		);
	}
	$html .= '</ul>';

	// Nonce the front-end script sends with wishlist toggle requests.
	$html .= sprintf(
		'<input type="hidden" class="shopsphere-wishlist-nonce" value="%s">',
		esc_attr( wp_create_nonce( 'shopsphere_wishlist' ) )
	);

	return $html;
}
add_shortcode( 'shopsphere_wishlist', 'shopsphere_wishlist_shortcode' );

/**
 * Warn shop managers in wp-admin about low / out-of-stock products.
 */
function shopsphere_low_stock_admin_notice() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_get_products' ) ) {
		return;
	}

	$products = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => -1,
			'return' => 'objects',
		)
	);

	$alerts = array();
	foreach ( $products as $product ) {
		$state = shopsphere_stock_state( $product );
		if ( 'in' !== $state['state'] ) {
			$alerts[] = sprintf( '%s (%s)', $product->get_name(), $state['label'] );
		}
	}

	if ( empty( $alerts ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
		esc_html__( 'ShopSphere low-stock alerts:', 'shopsphere-store' ),
		esc_html( implode( '; ', $alerts ) )
	);
}
add_action( 'admin_notices', 'shopsphere_low_stock_admin_notice' );

/**
 * REST routes: recent orders (own orders for customers, all for shop
 * managers) and aggregate store stats (shop managers only).
 */
function shopsphere_register_rest_routes() {
	register_rest_route(
		'shopsphere/v1',
		'/orders',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'shopsphere_rest_orders',
			'permission_callback' => static function () {
				return is_user_logged_in();
			},
			'args'                => array(
				'per_page' => array(
					'default'           => 10,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);

	register_rest_route(
		'shopsphere/v1',
		'/stats',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'shopsphere_rest_stats',
			'permission_callback' => static function () {
				return current_user_can( 'manage_woocommerce' );
			},
		)
	);
}
add_action( 'rest_api_init', 'shopsphere_register_rest_routes' );

/**
 * GET /wp-json/shopsphere/v1/orders — the current user's orders, or all
 * recent orders for users who can manage WooCommerce.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response
 */
function shopsphere_rest_orders( $request ) {
	$per_page = min( 50, max( 1, (int) $request->get_param( 'per_page' ) ) );

	$args = array(
		'limit'   => $per_page,
		'orderby' => 'date',
		'order'   => 'DESC',
		'return'  => 'objects',
	);
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		$args['customer_id'] = get_current_user_id();
	}

	$orders = wc_get_orders( $args );
	$data   = array();

	foreach ( $orders as $order ) {
		$items = array();
		foreach ( $order->get_items() as $item ) {
			$items[] = array(
				'name'     => $item->get_name(),
				'quantity' => $item->get_quantity(),
				'total'    => (float) $item->get_total(),
			);
		}

		$data[] = array(
			'number' => $order->get_order_number(),
			'status' => $order->get_status(),
			'date'   => $order->get_date_created() ? $order->get_date_created()->date( 'c' ) : null,
			'total'  => (float) $order->get_total(),
			'items'  => $items,
		);
	}

	return rest_ensure_response( $data );
}

/**
 * GET /wp-json/shopsphere/v1/stats — revenue, order count, top products
 * and low-stock alerts for an admin dashboard (shop managers only).
 *
 * @return WP_REST_Response
 */
function shopsphere_rest_stats() {
	$orders = wc_get_orders(
		array(
			'status' => array( 'processing', 'completed' ),
			'limit'  => -1,
			'return' => 'objects',
		)
	);

	$revenue     = 0.0;
	$units_sold  = array();
	foreach ( $orders as $order ) {
		$revenue += (float) $order->get_total();
		foreach ( $order->get_items() as $item ) {
			$product_id                 = $item->get_product_id();
			$units_sold[ $product_id ]  = ( $units_sold[ $product_id ] ?? 0 ) + $item->get_quantity();
		}
	}
	arsort( $units_sold );

	$top_products = array();
	foreach ( array_slice( $units_sold, 0, 5, true ) as $product_id => $units ) {
		$product = wc_get_product( $product_id );
		if ( $product ) {
			$top_products[] = array(
				'id'    => $product_id,
				'name'  => $product->get_name(),
				'units' => $units,
			);
		}
	}

	$low_stock = array();
	foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => -1 ) ) as $product ) {
		$state = shopsphere_stock_state( $product );
		if ( 'in' !== $state['state'] ) {
			$low_stock[] = array(
				'id'    => $product->get_id(),
				'name'  => $product->get_name(),
				'state' => $state['state'],
				'label' => $state['label'],
			);
		}
	}

	return rest_ensure_response(
		array(
			'revenue'      => round( $revenue, 2 ),
			'orders'       => count( $orders ),
			'top_products' => $top_products,
			'low_stock'    => $low_stock,
		)
	);
}
