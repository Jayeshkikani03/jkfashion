<?php
/**
 * Shopping cart — add from cards, review, then COD checkout.
 *
 * @package VL_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cookie name for cart payload.
 *
 * @return string
 */
function vl_cart_cookie_name() {
	return 'vl_cart';
}

/**
 * Cookie name for checkout delivery draft.
 *
 * @return string
 */
function vl_checkout_draft_cookie_name() {
	return 'vl_checkout_draft';
}

/**
 * Ordered checkout steps (each step loads as its own full page).
 *
 * @return array<string,array{label:string,button:string}>
 */
function vl_get_checkout_steps() {
	return array(
		'review'  => array(
			'label'  => __( 'Order summary', 'vl-core' ),
			'button' => __( 'Continue', 'vl-core' ),
		),
		'name'    => array(
			'label'  => __( 'Contact details', 'vl-core' ),
			'button' => __( 'Save & Continue', 'vl-core' ),
		),
		'phone'   => array(
			'label'  => __( 'Mobile number', 'vl-core' ),
			'button' => __( 'Next Step', 'vl-core' ),
		),
		'pin'     => array(
			'label'  => __( 'Delivery pincode', 'vl-core' ),
			'button' => __( 'Save & Continue', 'vl-core' ),
		),
		'city'    => array(
			'label'  => __( 'City details', 'vl-core' ),
			'button' => __( 'Next Step', 'vl-core' ),
		),
		'state'   => array(
			'label'  => __( 'Select state', 'vl-core' ),
			'button' => __( 'Next Step', 'vl-core' ),
		),
		'address' => array(
			'label'  => __( 'Delivery address', 'vl-core' ),
			'button' => __( 'Save Address & Continue', 'vl-core' ),
		),
		'pay'     => array(
			'label'  => __( 'Payment method', 'vl-core' ),
			'button' => __( 'Place COD order', 'vl-core' ),
		),
	);
}

/**
 * Read saved checkout delivery draft fields from cookie.
 *
 * @return array<string,string>
 */
function vl_get_checkout_draft() {
	$defaults = array(
		'customer_name'    => '',
		'customer_phone'   => '',
		'customer_pincode' => '',
		'customer_city'    => '',
		'customer_state'   => '',
		'customer_house'   => '',
		'customer_road'    => '',
		'customer_address' => '',
		'customer_note'    => '',
	);
	$name = vl_checkout_draft_cookie_name();
	if ( empty( $_COOKIE[ $name ] ) ) {
		return $defaults;
	}
	$raw  = wp_unslash( $_COOKIE[ $name ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return $defaults;
	}
	foreach ( $defaults as $key => $fallback ) {
		if ( isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ) {
			$defaults[ $key ] = sanitize_text_field( (string) $data[ $key ] );
		}
	}
	return $defaults;
}

/**
 * Persist checkout delivery draft fields in cookie.
 *
 * @param array<string,string> $draft Draft map.
 */
function vl_set_checkout_draft( $draft ) {
	$clean = array();
	$keys  = array(
		'customer_name',
		'customer_phone',
		'customer_pincode',
		'customer_city',
		'customer_state',
		'customer_house',
		'customer_road',
		'customer_address',
		'customer_note',
	);
	foreach ( $keys as $key ) {
		$clean[ $key ] = isset( $draft[ $key ] ) ? sanitize_text_field( (string) $draft[ $key ] ) : '';
	}
	$json = wp_json_encode( $clean );
	$path = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';
	$dom  = defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';
	setcookie( vl_checkout_draft_cookie_name(), $json, time() + DAY_IN_SECONDS, $path, $dom, is_ssl(), true );
	$_COOKIE[ vl_checkout_draft_cookie_name() ] = $json;
}

/**
 * Clear checkout delivery draft cookie.
 */
function vl_clear_checkout_draft() {
	$path = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';
	$dom  = defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';
	setcookie( vl_checkout_draft_cookie_name(), '', time() - HOUR_IN_SECONDS, $path, $dom, is_ssl(), true );
	unset( $_COOKIE[ vl_checkout_draft_cookie_name() ] );
}

/**
 * Prevent edge/page caching on Cart, Checkout step pages, and Thanks pages.
 */
function vl_nocache_shop_flow_pages() {
	if ( function_exists( 'vl_is_shop_flow_page' ) && vl_is_shop_flow_page() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! headers_sent() ) {
			nocache_headers();
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
			header( 'Pragma: no-cache' );
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
		}
	}
}
add_action( 'template_redirect', 'vl_nocache_shop_flow_pages', 5 );

/**
 * Intercept per-step checkout form POSTs directly on the Checkout URL before rendering.
 */
function vl_maybe_handle_frontend_checkout_step() {
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) ) {
		return;
	}
	if ( empty( $_POST['action'] ) || 'vl_checkout_step' !== sanitize_key( wp_unslash( $_POST['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	vl_handle_checkout_step();
}
add_action( 'template_redirect', 'vl_maybe_handle_frontend_checkout_step', 6 );

/**
 * Cart page URL.
 *
 * @return string
 */
function vl_get_cart_url() {
	$page = get_page_by_path( 'cart' );
	return $page ? get_permalink( $page ) : home_url( '/cart/' );
}

/**
 * Checkout page URL.
 *
 * @return string
 */
function vl_get_checkout_url() {
	$page = get_page_by_path( 'checkout' );
	return $page ? get_permalink( $page ) : home_url( '/checkout/' );
}

/**
 * Thanks page URL.
 *
 * @param int $order_id Optional order ID.
 * @return string
 */
function vl_get_thanks_url( $order_id = 0 ) {
	$page = get_page_by_path( 'thanks' );
	$url  = $page ? get_permalink( $page ) : home_url( '/thanks/' );
	if ( $order_id ) {
		$url = add_query_arg( 'order', absint( $order_id ), $url );
	}
	return $url;
}

/**
 * Unit price for a product (sale if lower).
 *
 * @param int $product_id Product ID.
 * @return float
 */
function vl_get_product_unit_price( $product_id ) {
	$price      = floatval( vl_get_product_meta( $product_id, '_vl_price', 0 ) );
	$sale_price = floatval( vl_get_product_meta( $product_id, '_vl_sale_price', 0 ) );
	if ( $sale_price > 0 && $sale_price < $price ) {
		return $sale_price;
	}
	return max( 0, $price );
}

/**
 * Raw cart map: product_id => qty.
 *
 * @return array<int,int>
 */
function vl_get_cart() {
	$name = vl_cart_cookie_name();
	if ( empty( $_COOKIE[ $name ] ) ) {
		return array();
	}

	$raw = wp_unslash( $_COOKIE[ $name ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return array();
	}

	$cart = array();
	foreach ( $data as $id => $qty ) {
		$id  = absint( $id );
		$qty = absint( $qty );
		if ( $id && $qty > 0 && 'fashion_product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			$cart[ $id ] = min( 99, $qty );
		}
	}
	return $cart;
}

/**
 * Persist cart cookie.
 *
 * @param array<int,int> $cart Cart map.
 */
function vl_set_cart( $cart ) {
	$clean = array();
	foreach ( (array) $cart as $id => $qty ) {
		$id  = absint( $id );
		$qty = absint( $qty );
		if ( $id && $qty > 0 ) {
			$clean[ (string) $id ] = min( 99, $qty );
		}
	}

	$json = wp_json_encode( $clean );
	$path = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';
	$dom  = defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';
	setcookie( vl_cart_cookie_name(), $json, time() + WEEK_IN_SECONDS, $path, $dom, is_ssl(), true );
	$_COOKIE[ vl_cart_cookie_name() ] = $json;
}

/**
 * Empty the cart.
 */
function vl_clear_cart() {
	vl_set_cart( array() );
}

/**
 * Item count (sum of qty).
 *
 * @return int
 */
function vl_cart_count() {
	return (int) array_sum( vl_get_cart() );
}

/**
 * Cart lines with product display data.
 *
 * @return array<int,array>
 */
function vl_get_cart_lines() {
	$lines = array();
	foreach ( vl_get_cart() as $product_id => $qty ) {
		$title = vl_clean_product_title( get_the_title( $product_id ) );
		$unit  = vl_get_product_unit_price( $product_id );
		$thumb = get_the_post_thumbnail_url( $product_id, 'thumbnail' );
		$lines[] = array(
			'product_id' => $product_id,
			'title'      => $title,
			'qty'        => $qty,
			'unit'       => $unit,
			'line_total' => $unit * $qty,
			'url'        => get_permalink( $product_id ),
			'thumb'      => $thumb ? $thumb : '',
			'price_html' => vl_get_product_price_html( $product_id ),
		);
	}
	return $lines;
}

/**
 * Cart grand total.
 *
 * @return float
 */
function vl_cart_total() {
	$total = 0;
	foreach ( vl_get_cart_lines() as $line ) {
		$total += $line['line_total'];
	}
	return $total;
}

/**
 * Add / bump qty for a product.
 *
 * @param int $product_id Product ID.
 * @param int $qty        Qty to add.
 * @return bool
 */
function vl_cart_add_item( $product_id, $qty = 1 ) {
	$product_id = absint( $product_id );
	$qty        = max( 1, absint( $qty ) );
	if ( ! $product_id || 'fashion_product' !== get_post_type( $product_id ) ) {
		return false;
	}
	$cart = vl_get_cart();
	$cart[ $product_id ] = min( 99, ( isset( $cart[ $product_id ] ) ? $cart[ $product_id ] : 0 ) + $qty );
	vl_set_cart( $cart );
	return true;
}

/**
 * Set absolute qty (0 removes).
 *
 * @param int $product_id Product ID.
 * @param int $qty        Qty.
 * @return bool
 */
function vl_cart_set_qty( $product_id, $qty ) {
	$product_id = absint( $product_id );
	$qty        = absint( $qty );
	if ( ! $product_id ) {
		return false;
	}
	$cart = vl_get_cart();
	if ( $qty < 1 ) {
		unset( $cart[ $product_id ] );
	} else {
		if ( 'fashion_product' !== get_post_type( $product_id ) ) {
			return false;
		}
		$cart[ $product_id ] = min( 99, $qty );
	}
	vl_set_cart( $cart );
	return true;
}

/**
 * AJAX: add to cart.
 */
function vl_ajax_cart_add() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'vl_cart' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Refresh and try again.', 'vl-core' ) ) );
	}

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$qty        = isset( $_POST['qty'] ) ? max( 1, absint( $_POST['qty'] ) ) : 1;

	if ( ! vl_cart_add_item( $product_id, $qty ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not add this product.', 'vl-core' ) ) );
	}

	wp_send_json_success(
		array(
			'message'  => __( 'Added to cart.', 'vl-core' ),
			'count'    => vl_cart_count(),
			'cart_url' => vl_get_cart_url(),
			'checkout' => vl_get_checkout_url(),
		)
	);
}
add_action( 'wp_ajax_vl_cart_add', 'vl_ajax_cart_add' );
add_action( 'wp_ajax_nopriv_vl_cart_add', 'vl_ajax_cart_add' );

/**
 * AJAX: update qty / remove.
 */
function vl_ajax_cart_update() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'vl_cart' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed. Refresh and try again.', 'vl-core' ) ) );
	}

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$qty        = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 0;

	if ( ! vl_cart_set_qty( $product_id, $qty ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not update cart.', 'vl-core' ) ) );
	}

	wp_send_json_success(
		array(
			'message'      => $qty < 1 ? __( 'Removed from cart.', 'vl-core' ) : __( 'Cart updated.', 'vl-core' ),
			'count'        => vl_cart_count(),
			'total'        => vl_cart_total(),
			'total_html'   => vl_format_price( vl_cart_total() ),
			'empty'        => 0 === vl_cart_count(),
			'cart_url'     => vl_get_cart_url(),
			'checkout_url' => vl_get_checkout_url(),
		)
	);
}
add_action( 'wp_ajax_vl_cart_update', 'vl_ajax_cart_update' );
add_action( 'wp_ajax_nopriv_vl_cart_update', 'vl_ajax_cart_update' );

/**
 * Shortcode: cart page.
 *
 * @return string
 */
function vl_shortcode_cart() {
	ob_start();
	vl_render_cart_page();
	return ob_get_clean();
}
add_shortcode( 'vl_cart', 'vl_shortcode_cart' );

/**
 * Shortcode: checkout page.
 *
 * @return string
 */
function vl_shortcode_checkout() {
	ob_start();
	vl_render_checkout_page();
	return ob_get_clean();
}
add_shortcode( 'vl_checkout', 'vl_shortcode_checkout' );

/**
 * Shortcode: thanks page.
 *
 * @return string
 */
function vl_shortcode_thanks() {
	ob_start();
	vl_render_thanks_page();
	return ob_get_clean();
}
add_shortcode( 'vl_thanks', 'vl_shortcode_thanks' );

/**
 * Engagement coupon for thank-you (display only).
 *
 * @param float $total Order total.
 * @return array{show:bool,code:string,line:string,url:string}|null
 */
function vl_thanks_coupon_for_total( $total ) {
	$total = floatval( $total );
	if ( $total < 99 ) {
		return null;
	}

	$sale = home_url( '/collection/sale-and-offers/' );
	$new  = home_url( '/collection/new-arrivals/' );

	if ( $total >= 140 && $total < 160 ) {
		return array(
			'show' => true,
			'code' => 'VL99',
			'line' => __( 'Next look: ₹149 styles at ₹99 — use code VL99 while browsing.', 'vl-core' ),
			'url'  => $sale,
		);
	}

	if ( $total >= 99 && $total < 120 ) {
		return array(
			'show' => true,
			'code' => 'VL49',
			'line' => __( 'Next look: ₹99 styles at ₹49 — use code VL49 while browsing.', 'vl-core' ),
			'url'  => $new,
		);
	}

	return array(
		'show' => true,
		'code' => 'VL50',
		'line' => __( 'Extra ₹50 off your next browse — use code VL50 on Sale picks.', 'vl-core' ),
		'url'  => $sale,
	);
}

/**
 * Thanks page markup.
 */
function vl_render_thanks_page() {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$total    = 0;
	$name     = '';
	$phone    = '';
	$address  = '';
	$city     = '';
	$state    = '';
	$pincode  = '';
	$items    = array();
	$payment  = 'COD';
	$valid    = false;

	if ( $order_id && 'vl_order' === get_post_type( $order_id ) ) {
		$valid   = true;
		$total   = floatval( get_post_meta( $order_id, '_vl_order_total', true ) );
		$name    = (string) get_post_meta( $order_id, '_vl_order_name', true );
		$phone   = (string) get_post_meta( $order_id, '_vl_order_phone', true );
		$address = (string) get_post_meta( $order_id, '_vl_order_address', true );
		$city    = (string) get_post_meta( $order_id, '_vl_order_city', true );
		$state   = (string) get_post_meta( $order_id, '_vl_order_state', true );
		$pincode = (string) get_post_meta( $order_id, '_vl_order_pincode', true );
		$payment = (string) get_post_meta( $order_id, '_vl_order_payment', true );
		$raw     = get_post_meta( $order_id, '_vl_order_items', true );
		$items   = is_array( $raw ) ? $raw : array();
		if ( ! $payment ) {
			$payment = 'COD';
		}
	}

	$coupon   = vl_thanks_coupon_for_total( $total );
	$shop_url = get_post_type_archive_link( 'fashion_product' );
	if ( ! $shop_url ) {
		$shop_url = home_url( '/' );
	}
	$home_url = home_url( '/' );
	?>
	<div class="vl-thanks" data-vl-thanks>
		<section class="vl-thanks__hero" aria-labelledby="vl-thanks-title">
			<span class="vl-thanks__mark" aria-hidden="true">
				<svg width="28" height="28" viewBox="0 0 24 24" fill="none" focusable="false">
					<path d="M5 12.5l4.2 4.2L19 7" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
			</span>
			<p class="vl-thanks__eyebrow"><?php esc_html_e( 'Order confirmed', 'vl-core' ); ?></p>
			<h1 id="vl-thanks-title"><?php esc_html_e( 'Thank you', 'vl-core' ); ?><?php echo $name ? esc_html( ', ' . $name ) : ''; ?></h1>
			<p class="vl-thanks__lead">
				<?php
				if ( $valid ) {
					printf(
						/* translators: %s: order id */
						esc_html__( 'Order #%s is placed with Cash on Delivery. We’ll confirm delivery details soon.', 'vl-core' ),
						esc_html( (string) $order_id )
					);
				} else {
					esc_html_e( 'Your order was received. Continue browsing for more looks.', 'vl-core' );
				}
				?>
			</p>
		</section>

		<?php if ( $valid ) : ?>
			<div class="vl-thanks__layout">
				<div class="vl-thanks__main">
					<div class="vl-thanks__panel">
						<div class="vl-thanks__panel-head">
							<h2><?php esc_html_e( 'Order summary', 'vl-core' ); ?></h2>
							<span class="vl-thanks__chip"><?php echo esc_html( $payment ); ?></span>
						</div>

						<?php if ( $items ) : ?>
							<ul class="vl-thanks__items">
								<?php foreach ( $items as $line ) : ?>
									<?php
									$line_title = isset( $line['title'] ) ? $line['title'] : ( isset( $line['name'] ) ? $line['name'] : __( 'Item', 'vl-core' ) );
									$line_qty   = isset( $line['qty'] ) ? absint( $line['qty'] ) : 1;
									$line_total = isset( $line['line_total'] ) ? $line['line_total'] : ( isset( $line['total'] ) ? $line['total'] : 0 );
									$pid        = isset( $line['product_id'] ) ? absint( $line['product_id'] ) : 0;
									$thumb      = $pid ? get_the_post_thumbnail_url( $pid, 'thumbnail' ) : '';
									?>
									<li class="vl-thanks__item">
										<span class="vl-thanks__thumb">
											<?php if ( $thumb ) : ?>
												<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
											<?php else : ?>
												<span class="vl-placeholder-art"><?php echo esc_html( wp_trim_words( $line_title, 2, '' ) ); ?></span>
											<?php endif; ?>
										</span>
										<span class="vl-thanks__item-info">
											<strong><?php echo esc_html( $line_title ); ?></strong>
											<span><?php echo esc_html( sprintf( /* translators: %d qty */ __( 'Qty %d', 'vl-core' ), $line_qty ) ); ?></span>
										</span>
										<span class="vl-thanks__item-price"><?php echo esc_html( function_exists( 'vl_format_price' ) ? vl_format_price( $line_total ) : $line_total ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="vl-thanks__muted"><?php echo esc_html( (string) get_post_meta( $order_id, '_vl_order_product_name', true ) ); ?></p>
						<?php endif; ?>

						<div class="vl-thanks__total">
							<span><?php esc_html_e( 'Total to pay on delivery', 'vl-core' ); ?></span>
							<strong><?php echo esc_html( function_exists( 'vl_format_price' ) ? vl_format_price( $total ) : $total ); ?></strong>
						</div>
					</div>

					<?php if ( $address || $city || $phone ) : ?>
						<div class="vl-thanks__panel vl-thanks__panel--soft">
							<h2><?php esc_html_e( 'Delivery details', 'vl-core' ); ?></h2>
							<dl class="vl-thanks__meta">
								<?php if ( $name ) : ?>
									<div><dt><?php esc_html_e( 'Name', 'vl-core' ); ?></dt><dd><?php echo esc_html( $name ); ?></dd></div>
								<?php endif; ?>
								<?php if ( $phone ) : ?>
									<div><dt><?php esc_html_e( 'Phone', 'vl-core' ); ?></dt><dd><?php echo esc_html( $phone ); ?></dd></div>
								<?php endif; ?>
								<?php if ( $address || $city || $pincode ) : ?>
									<div>
										<dt><?php esc_html_e( 'Address', 'vl-core' ); ?></dt>
										<dd>
											<?php
											echo esc_html(
												trim(
													implode(
														', ',
														array_filter(
															array( $address, $city, $state, $pincode )
														)
													)
												)
											);
											?>
										</dd>
									</div>
								<?php endif; ?>
							</dl>
						</div>
					<?php endif; ?>
				</div>

				<aside class="vl-thanks__side">
					<?php if ( $coupon && ! empty( $coupon['show'] ) ) : ?>
						<div class="vl-thanks__coupon">
							<span class="vl-thanks__coupon-label"><?php esc_html_e( 'Your next look offer', 'vl-core' ); ?></span>
							<strong class="vl-thanks__coupon-code"><?php echo esc_html( $coupon['code'] ); ?></strong>
							<p><?php echo esc_html( $coupon['line'] ); ?></p>
							<a class="vl-btn vl-btn--primary" href="<?php echo esc_url( $coupon['url'] ); ?>"><?php esc_html_e( 'Browse more looks', 'vl-core' ); ?></a>
						</div>
					<?php endif; ?>

					<div class="vl-thanks__actions">
						<a class="vl-btn vl-btn--primary" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Continue shopping', 'vl-core' ); ?></a>
						<a class="vl-btn vl-btn--dark" href="<?php echo esc_url( $home_url ); ?>"><?php esc_html_e( 'Back to home', 'vl-core' ); ?></a>
					</div>
					<p class="vl-thanks__note"><?php esc_html_e( 'Keep your phone reachable — our team may call to confirm the COD delivery.', 'vl-core' ); ?></p>
				</aside>
			</div>
		<?php else : ?>
			<div class="vl-thanks__actions vl-thanks__actions--solo">
				<a class="vl-btn vl-btn--primary" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Continue shopping', 'vl-core' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Cart page markup.
 */
function vl_render_cart_page() {
	$lines = vl_get_cart_lines();
	?>
	<div class="vl-cart" data-vl-cart>
		<div class="vl-section__head" style="margin-bottom:1.25rem;">
			<div>
				<h1><?php esc_html_e( 'Your cart', 'vl-core' ); ?></h1>
				<p><?php esc_html_e( 'Review items, then checkout with Cash on Delivery.', 'vl-core' ); ?></p>
			</div>
		</div>

		<?php if ( empty( $lines ) ) : ?>
			<div class="vl-empty vl-cart__empty">
				<p><?php esc_html_e( 'Your cart is empty.', 'vl-core' ); ?></p>
				<a class="vl-btn vl-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'vl-core' ); ?></a>
			</div>
		<?php else : ?>
			<div class="vl-cart__list">
				<?php foreach ( $lines as $line ) : ?>
					<article class="vl-cart__row" data-product-id="<?php echo esc_attr( $line['product_id'] ); ?>">
						<a class="vl-cart__thumb" href="<?php echo esc_url( $line['url'] ); ?>">
							<?php if ( $line['thumb'] ) : ?>
								<img src="<?php echo esc_url( $line['thumb'] ); ?>" alt="" loading="lazy">
							<?php else : ?>
								<span class="vl-placeholder-art"><?php echo esc_html( wp_trim_words( $line['title'], 3, '' ) ); ?></span>
							<?php endif; ?>
						</a>
						<div class="vl-cart__info">
							<h2 class="vl-cart__title"><a href="<?php echo esc_url( $line['url'] ); ?>"><?php echo esc_html( $line['title'] ); ?></a></h2>
							<div class="vl-cart__unit"><?php echo $line['price_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							<div class="vl-cart__controls">
								<label class="screen-reader-text" for="vl-qty-<?php echo esc_attr( $line['product_id'] ); ?>"><?php esc_html_e( 'Quantity', 'vl-core' ); ?></label>
								<input
									class="vl-cart__qty"
									id="vl-qty-<?php echo esc_attr( $line['product_id'] ); ?>"
									type="number"
									min="1"
									max="99"
									value="<?php echo esc_attr( $line['qty'] ); ?>"
									data-vl-cart-qty
									data-product-id="<?php echo esc_attr( $line['product_id'] ); ?>"
								>
								<button type="button" class="vl-cart__remove" data-vl-cart-remove data-product-id="<?php echo esc_attr( $line['product_id'] ); ?>">
									<?php esc_html_e( 'Remove', 'vl-core' ); ?>
								</button>
							</div>
						</div>
						<div class="vl-cart__line-total" data-vl-line-total>
							<?php echo esc_html( vl_format_price( $line['line_total'] ) ); ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="vl-cart__footer">
				<div class="vl-cart__totals">
					<span><?php esc_html_e( 'Subtotal', 'vl-core' ); ?></span>
					<strong data-vl-cart-total><?php echo esc_html( vl_format_price( vl_cart_total() ) ); ?></strong>
				</div>
				<?php
				$cart_coupon = vl_thanks_coupon_for_total( vl_cart_total() );
				if ( $cart_coupon && ! empty( $cart_coupon['show'] ) ) :
					?>
					<div class="vl-offer-banner vl-offer-banner--cart">
						<div class="vl-offer-banner__copy">
							<span class="vl-offer-banner__eyebrow"><?php esc_html_e( 'Unlocked — cart ₹99+', 'vl-core' ); ?></span>
							<strong class="vl-offer-banner__title"><?php echo esc_html( $cart_coupon['code'] ); ?></strong>
							<p><?php echo esc_html( $cart_coupon['line'] ); ?></p>
						</div>
					</div>
				<?php endif; ?>
				<p class="vl-cart__note"><?php esc_html_e( 'Payment: Cash on Delivery only. No online payment.', 'vl-core' ); ?></p>
				<div class="vl-cart__actions">
					<a class="vl-btn vl-btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Continue shopping', 'vl-core' ); ?></a>
					<a class="vl-btn vl-btn--primary" href="<?php echo esc_url( vl_get_checkout_url() ); ?>"><?php esc_html_e( 'Proceed to checkout', 'vl-core' ); ?></a>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Checkout page markup (COD for cart).
 */
function vl_render_checkout_page() {
	$lines = vl_get_cart_lines();

	if ( isset( $_GET['vl_order'] ) && 'err' === sanitize_key( wp_unslash( $_GET['vl_order'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg = isset( $_GET['msg'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['msg'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $msg ) {
			printf( '<div class="vl-notice vl-notice--err">%s</div>', esc_html( $msg ) );
		}
	}

	if ( isset( $_GET['vl_step_err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$step_msg = sanitize_text_field( rawurldecode( wp_unslash( $_GET['vl_step_err'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $step_msg ) {
			printf( '<div class="vl-notice vl-notice--err">%s</div>', esc_html( $step_msg ) );
		}
	}

	if ( empty( $lines ) ) {
		?>
		<div class="vl-empty">
			<p><?php esc_html_e( 'Your cart is empty. Add products before checkout.', 'vl-core' ); ?></p>
			<a class="vl-btn vl-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Browse products', 'vl-core' ); ?></a>
		</div>
		<?php
		return;
	}

	$steps        = vl_get_checkout_steps();
	$step_keys    = array_keys( $steps );
	$current_step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : 'review'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $steps[ $current_step ] ) ) {
		$current_step = 'review';
	}
	$step_index = array_search( $current_step, $step_keys, true );
	$step_num   = false !== $step_index ? ( $step_index + 1 ) : 1;
	$step_count = count( $step_keys );
	$draft      = vl_get_checkout_draft();

	$cod_note = __( 'No online payment — pay when products arrive.', 'vl-core' );
	if ( function_exists( 'vl_get_homepage_settings' ) ) {
		$s = vl_get_homepage_settings();
		if ( ! empty( $s['cod_note'] ) ) {
			$cod_note = $s['cod_note'];
		}
	}

	$cart_total = vl_cart_total();
	$coupon     = vl_thanks_coupon_for_total( $cart_total );
	?>
	<div class="vl-checkout" data-vl-checkout data-vl-current-step="<?php echo esc_attr( $current_step ); ?>">
		<div class="vl-section__head" style="margin-bottom:1rem;">
			<div>
				<h1><?php esc_html_e( 'Checkout', 'vl-core' ); ?></h1>
				<p><?php echo esc_html( $cod_note ); ?></p>
			</div>
			<div class="vl-buy__progress" aria-label="<?php esc_attr_e( 'Checkout progress', 'vl-core' ); ?>">
				<span>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: current step number, 2: total steps, 3: step title */
							__( 'Step %1$d of %2$d — %3$s', 'vl-core' ),
							$step_num,
							$step_count,
							$steps[ $current_step ]['label']
						)
					);
					?>
				</span>
				<span class="vl-buy__progress-bar"><i style="width:<?php echo esc_attr( (string) round( ( $step_num / $step_count ) * 100 ) ); ?>%;"></i></span>
			</div>
		</div>

		<?php if ( 'review' === $current_step ) : ?>
			<?php if ( $coupon && ! empty( $coupon['show'] ) ) : ?>
				<div class="vl-offer-banner" role="status">
					<div class="vl-offer-banner__copy">
						<span class="vl-offer-banner__eyebrow"><?php esc_html_e( 'Unlocked — order ₹99+', 'vl-core' ); ?></span>
						<strong class="vl-offer-banner__title"><?php esc_html_e( 'Your exclusive next-look coupon', 'vl-core' ); ?></strong>
						<p><?php echo esc_html( $coupon['line'] ); ?></p>
					</div>
					<div class="vl-offer-banner__code">
						<span><?php esc_html_e( 'Code', 'vl-core' ); ?></span>
						<em><?php echo esc_html( $coupon['code'] ); ?></em>
					</div>
				</div>
			<?php else : ?>
				<div class="vl-offer-banner vl-offer-banner--locked" role="status">
					<div class="vl-offer-banner__copy">
						<span class="vl-offer-banner__eyebrow"><?php esc_html_e( 'Almost there', 'vl-core' ); ?></span>
						<strong class="vl-offer-banner__title"><?php esc_html_e( 'Add more to unlock a coupon', 'vl-core' ); ?></strong>
						<p>
							<?php
							printf(
								/* translators: %s: remaining amount */
								esc_html__( 'Reach ₹99 total to unlock your next-look coupon. Need about %s more.', 'vl-core' ),
								esc_html( function_exists( 'vl_format_price' ) ? vl_format_price( max( 0, 99 - $cart_total ) ) : ( 99 - $cart_total ) )
							);
							?>
						</p>
					</div>
					<a class="vl-btn vl-btn--dark" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Add more looks', 'vl-core' ); ?></a>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<div class="vl-buy" data-vl-buy>
			<?php
			if ( function_exists( 'vl_render_ad' ) ) {
				vl_render_ad( 'checkout_top', array( 'wrap_container' => false ) );
			}
			?>
			<?php if ( 'review' === $current_step ) : ?>
				<div class="vl-buy__card vl-buy__product">
					<?php foreach ( $lines as $line ) : ?>
						<div class="vl-buy__line">
							<span class="vl-buy__thumb">
								<?php if ( ! empty( $line['thumb'] ) ) : ?>
									<img src="<?php echo esc_url( $line['thumb'] ); ?>" alt="" loading="lazy">
								<?php endif; ?>
							</span>
							<div class="vl-buy__line-copy">
								<strong><?php echo esc_html( $line['title'] ); ?></strong>
								<span><?php echo esc_html( sprintf( /* translators: %d: quantity */ __( 'Qty: %d', 'vl-core' ), (int) $line['qty'] ) ); ?></span>
								<b><?php echo esc_html( vl_format_price( $line['line_total'] ) ); ?></b>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="vl-buy__card vl-buy__prices">
					<h2><?php esc_html_e( 'Price details', 'vl-core' ); ?></h2>
					<div><span><?php esc_html_e( 'Total product price', 'vl-core' ); ?></span><span><?php echo esc_html( vl_format_price( $cart_total ) ); ?></span></div>
					<div><span><?php esc_html_e( 'Delivery charges', 'vl-core' ); ?></span><span class="is-free"><?php esc_html_e( 'FREE', 'vl-core' ); ?></span></div>
					<div class="is-total"><span><?php esc_html_e( 'Order total', 'vl-core' ); ?></span><strong><?php echo esc_html( vl_format_price( $cart_total ) ); ?></strong></div>
					<a class="vl-checkout__edit" href="<?php echo esc_url( vl_get_cart_url() ); ?>"><?php esc_html_e( 'Edit cart', 'vl-core' ); ?></a>
				</div>
			<?php else : ?>
				<div class="vl-buy__card vl-buy__mini-summary">
					<span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: item count, 2: formatted total */
								__( 'Order summary: %1$d item(s) — %2$s (Cash on Delivery)', 'vl-core' ),
								vl_cart_count(),
								vl_format_price( $cart_total )
							)
						);
						?>
					</span>
					<a class="vl-checkout__edit" href="<?php echo esc_url( add_query_arg( 'step', 'review', vl_get_checkout_url() ) ); ?>"><?php esc_html_e( 'View items', 'vl-core' ); ?></a>
				</div>
			<?php endif; ?>

			<?php vl_render_cod_checkout_form( $current_step, $steps, $step_keys, $step_index, $draft, $cart_total ); ?>
			<?php
			if ( function_exists( 'vl_render_ad' ) ) {
				vl_render_ad( 'checkout_below_button', array( 'wrap_container' => false ) );
			}
			?>
		</div>
	</div>
	<?php
}

/**
 * COD checkout form rendered one step per full page load so ads reload cleanly on every step.
 *
 * @param string $current_step Current step key.
 * @param array  $steps        Step config map.
 * @param array  $step_keys    Ordered step keys.
 * @param int    $step_index   Current step index.
 * @param array  $draft        Saved delivery draft.
 * @param float  $cart_total   Cart total.
 */
function vl_render_cod_checkout_form( $current_step = 'review', $steps = array(), $step_keys = array(), $step_index = 0, $draft = array(), $cart_total = 0 ) {
	if ( empty( $steps ) ) {
		$steps     = vl_get_checkout_steps();
		$step_keys = array_keys( $steps );
	}
	if ( empty( $draft ) ) {
		$draft = vl_get_checkout_draft();
	}
	if ( ! $cart_total ) {
		$cart_total = vl_cart_total();
	}
	$checkout_url = vl_get_checkout_url();
	$prev_step    = $step_index > 0 ? $step_keys[ $step_index - 1 ] : '';
	$prev_url     = $prev_step ? add_query_arg( 'step', $prev_step, $checkout_url ) : '';
	$next_url     = add_query_arg( 'step', 'name', $checkout_url );
	$btn_label    = isset( $steps[ $current_step ]['button'] ) ? $steps[ $current_step ]['button'] : __( 'Continue', 'vl-core' );
	?>
	<div class="vl-cod vl-cod--checkout" id="vl-cod-box">
		<?php if ( 'review' === $current_step ) : ?>
			<section class="vl-buy__card vl-buy__section">
				<p class="vl-buy__lead"><?php esc_html_e( 'Review your items and total above, then continue to enter each delivery detail step by step.', 'vl-core' ); ?></p>
			</section>
			<div class="vl-buy__bar">
				<div class="vl-buy__bar-total">
					<span><?php esc_html_e( 'Total', 'vl-core' ); ?></span>
					<strong><?php echo esc_html( function_exists( 'vl_format_price' ) ? vl_format_price( $cart_total ) : '' ); ?></strong>
				</div>
				<div class="vl-buy__bar-actions">
					<a href="<?php echo esc_url( $next_url ); ?>" class="vl-btn vl-btn--primary"><?php echo esc_html( $btn_label ); ?></a>
				</div>
			</div>
		<?php elseif ( 'pay' === $current_step ) : ?>
			<?php
			$missing_step = vl_find_first_incomplete_checkout_step( $draft );
			?>
			<form class="vl-cod__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-vl-checkout-form novalidate>
				<input type="hidden" name="action" value="vl_cod_order">
				<input type="hidden" name="from_cart" value="1">
				<?php wp_nonce_field( 'vl_cod_order', 'vl_cod_nonce' ); ?>
				<input type="hidden" name="customer_name" value="<?php echo esc_attr( $draft['customer_name'] ); ?>">
				<input type="hidden" name="customer_phone" value="<?php echo esc_attr( $draft['customer_phone'] ); ?>">
				<input type="hidden" name="customer_pincode" value="<?php echo esc_attr( $draft['customer_pincode'] ); ?>">
				<input type="hidden" name="customer_city" value="<?php echo esc_attr( $draft['customer_city'] ); ?>">
				<input type="hidden" name="customer_state" value="<?php echo esc_attr( $draft['customer_state'] ); ?>">
				<input type="hidden" name="customer_house" value="<?php echo esc_attr( $draft['customer_house'] ); ?>">
				<input type="hidden" name="customer_road" value="<?php echo esc_attr( $draft['customer_road'] ); ?>">
				<input type="hidden" name="customer_address" value="<?php echo esc_attr( $draft['customer_address'] ); ?>">
				<input type="hidden" name="customer_note" value="<?php echo esc_attr( $draft['customer_note'] ); ?>">

				<?php if ( $missing_step ) : ?>
					<div class="vl-notice vl-notice--err">
						<?php esc_html_e( 'Please complete your delivery details before placing the order.', 'vl-core' ); ?>
						<a class="vl-checkout__edit" style="margin-left:0.5rem;" href="<?php echo esc_url( add_query_arg( 'step', $missing_step, $checkout_url ) ); ?>"><?php esc_html_e( 'Complete details →', 'vl-core' ); ?></a>
					</div>
				<?php endif; ?>

				<section class="vl-buy__card vl-buy__section">
					<div class="vl-buy__review-head">
						<h2><?php esc_html_e( 'Deliver to', 'vl-core' ); ?></h2>
					</div>
					<div class="vl-buy__review-list">
						<div><span><?php esc_html_e( 'Name', 'vl-core' ); ?></span><strong><?php echo esc_html( $draft['customer_name'] ?: '—' ); ?></strong><a href="<?php echo esc_url( add_query_arg( 'step', 'name', $checkout_url ) ); ?>"><?php esc_html_e( 'Change', 'vl-core' ); ?></a></div>
						<div><span><?php esc_html_e( 'Mobile', 'vl-core' ); ?></span><strong><?php echo esc_html( $draft['customer_phone'] ?: '—' ); ?></strong><a href="<?php echo esc_url( add_query_arg( 'step', 'phone', $checkout_url ) ); ?>"><?php esc_html_e( 'Change', 'vl-core' ); ?></a></div>
						<div><span><?php esc_html_e( 'Pincode', 'vl-core' ); ?></span><strong><?php echo esc_html( $draft['customer_pincode'] ?: '—' ); ?></strong><a href="<?php echo esc_url( add_query_arg( 'step', 'pin', $checkout_url ) ); ?>"><?php esc_html_e( 'Change', 'vl-core' ); ?></a></div>
						<div><span><?php esc_html_e( 'City', 'vl-core' ); ?></span><strong><?php echo esc_html( $draft['customer_city'] ?: '—' ); ?></strong><a href="<?php echo esc_url( add_query_arg( 'step', 'city', $checkout_url ) ); ?>"><?php esc_html_e( 'Change', 'vl-core' ); ?></a></div>
						<div><span><?php esc_html_e( 'State', 'vl-core' ); ?></span><strong><?php echo esc_html( $draft['customer_state'] ?: '—' ); ?></strong><a href="<?php echo esc_url( add_query_arg( 'step', 'state', $checkout_url ) ); ?>"><?php esc_html_e( 'Change', 'vl-core' ); ?></a></div>
						<div><span><?php esc_html_e( 'Address', 'vl-core' ); ?></span><strong><?php echo esc_html( $draft['customer_address'] ?: '—' ); ?></strong><a href="<?php echo esc_url( add_query_arg( 'step', 'address', $checkout_url ) ); ?>"><?php esc_html_e( 'Change', 'vl-core' ); ?></a></div>
					</div>
				</section>

				<section class="vl-buy__card vl-buy__section">
					<h2><?php esc_html_e( 'Payment method', 'vl-core' ); ?></h2>
					<label class="vl-buy__pay">
						<input type="radio" name="vl_pay" value="COD" checked>
						<span>
							<strong><?php esc_html_e( 'Cash on Delivery', 'vl-core' ); ?></strong>
							<em><?php esc_html_e( 'Pay when the order arrives.', 'vl-core' ); ?></em>
						</span>
					</label>
				</section>

				<p class="vl-cod__msg" role="alert" hidden></p>

				<div class="vl-buy__bar">
					<div class="vl-buy__bar-total">
						<span><?php esc_html_e( 'Amount to pay', 'vl-core' ); ?></span>
						<strong><?php echo esc_html( function_exists( 'vl_format_price' ) ? vl_format_price( $cart_total ) : '' ); ?></strong>
					</div>
					<div class="vl-buy__bar-actions">
						<a href="<?php echo esc_url( $prev_url ); ?>" class="vl-btn vl-btn--ghost"><?php esc_html_e( 'Back', 'vl-core' ); ?></a>
						<button type="submit" class="vl-btn vl-btn--primary vl-cod__submit"><?php echo esc_html( $btn_label ); ?></button>
					</div>
				</div>
			</form>
		<?php else : ?>
			<form class="vl-cod__form" method="post" action="<?php echo esc_url( add_query_arg( 'step', $current_step, $checkout_url ) ); ?>" data-vl-step-form novalidate>
				<input type="hidden" name="action" value="vl_checkout_step">
				<input type="hidden" name="vl_step" value="<?php echo esc_attr( $current_step ); ?>">
				<?php wp_nonce_field( 'vl_checkout_step', 'vl_step_nonce' ); ?>

				<section class="vl-buy__card vl-buy__section">
					<?php if ( 'name' === $current_step ) : ?>
						<h2><?php esc_html_e( 'Contact details', 'vl-core' ); ?></h2>
						<p class="vl-field" data-vl-field="customer_name">
							<label for="vl_cod_name"><?php esc_html_e( 'Full name *', 'vl-core' ); ?></label>
							<input type="text" id="vl_cod_name" name="customer_name" value="<?php echo esc_attr( $draft['customer_name'] ); ?>" required autocomplete="name" maxlength="60" placeholder="<?php esc_attr_e( 'Enter full name', 'vl-core' ); ?>" data-vl-mask="name" autofocus>
							<span class="vl-field__error" hidden></span>
						</p>
						<p class="vl-buy__note"><?php esc_html_e( 'Enter the name exactly as it should appear for delivery.', 'vl-core' ); ?></p>
					<?php elseif ( 'phone' === $current_step ) : ?>
						<h2><?php esc_html_e( 'Mobile number', 'vl-core' ); ?></h2>
						<p class="vl-field" data-vl-field="customer_phone">
							<label for="vl_cod_phone"><?php esc_html_e( 'Phone number *', 'vl-core' ); ?></label>
							<input type="tel" id="vl_cod_phone" name="customer_phone" value="<?php echo esc_attr( $draft['customer_phone'] ); ?>" required autocomplete="tel" inputmode="tel" maxlength="20" placeholder="<?php esc_attr_e( '+91 9876543210', 'vl-core' ); ?>" data-vl-mask="phone" autofocus>
							<span class="vl-field__error" hidden></span>
						</p>
					<?php elseif ( 'pin' === $current_step ) : ?>
						<h2><?php esc_html_e( 'Delivery pincode', 'vl-core' ); ?></h2>
						<p class="vl-field" data-vl-field="customer_pincode">
							<label for="vl_cod_pin"><?php esc_html_e( 'Pincode / postal code *', 'vl-core' ); ?></label>
							<input type="text" id="vl_cod_pin" name="customer_pincode" value="<?php echo esc_attr( $draft['customer_pincode'] ); ?>" required autocomplete="postal-code" maxlength="10" placeholder="<?php esc_attr_e( 'Postal code', 'vl-core' ); ?>" data-vl-mask="pincode" autofocus>
							<span class="vl-field__error" hidden></span>
						</p>
					<?php elseif ( 'city' === $current_step ) : ?>
						<h2><?php esc_html_e( 'Enter city details', 'vl-core' ); ?></h2>
						<p class="vl-field" data-vl-field="customer_city">
							<label for="vl_cod_city"><?php esc_html_e( 'City / district / town *', 'vl-core' ); ?></label>
							<input type="text" id="vl_cod_city" name="customer_city" value="<?php echo esc_attr( $draft['customer_city'] ); ?>" required autocomplete="address-level2" maxlength="40" placeholder="<?php esc_attr_e( 'e.g. Mumbai, Bangalore', 'vl-core' ); ?>" data-vl-mask="city" autofocus>
							<span class="vl-field__error" hidden></span>
						</p>
						<p class="vl-buy__note"><?php esc_html_e( 'Accurate city details help us assign the nearest delivery hub.', 'vl-core' ); ?></p>
					<?php elseif ( 'state' === $current_step ) : ?>
						<h2><?php esc_html_e( 'Select state', 'vl-core' ); ?></h2>
						<p class="vl-field" data-vl-field="customer_state">
							<label for="vl_cod_state"><?php esc_html_e( 'State / region *', 'vl-core' ); ?></label>
							<input type="text" id="vl_cod_state" name="customer_state" value="<?php echo esc_attr( $draft['customer_state'] ); ?>" required autocomplete="address-level1" maxlength="40" placeholder="<?php esc_attr_e( 'State or region', 'vl-core' ); ?>" data-vl-mask="state" autofocus>
							<span class="vl-field__error" hidden></span>
						</p>
					<?php elseif ( 'address' === $current_step ) : ?>
						<h2><?php esc_html_e( 'Add delivery address', 'vl-core' ); ?></h2>
						<p class="vl-field" data-vl-field="customer_house">
							<label for="vl_cod_house"><?php esc_html_e( 'House no. / building name *', 'vl-core' ); ?></label>
							<input type="text" id="vl_cod_house" name="customer_house" value="<?php echo esc_attr( $draft['customer_house'] ); ?>" required maxlength="120" placeholder="<?php esc_attr_e( 'e.g. Flat 101, Shanti Heights', 'vl-core' ); ?>" autocomplete="address-line1" autofocus>
							<span class="vl-field__error" hidden></span>
						</p>
						<p class="vl-field" data-vl-field="customer_road">
							<label for="vl_cod_road"><?php esc_html_e( 'Road name / area / colony *', 'vl-core' ); ?></label>
							<input type="text" id="vl_cod_road" name="customer_road" value="<?php echo esc_attr( $draft['customer_road'] ); ?>" required maxlength="160" placeholder="<?php esc_attr_e( 'e.g. MG Road, Near City Center', 'vl-core' ); ?>" autocomplete="address-line2">
							<span class="vl-field__error" hidden></span>
						</p>
						<textarea id="vl_cod_address" name="customer_address" hidden data-vl-address-store><?php echo esc_textarea( $draft['customer_address'] ); ?></textarea>
						<p class="vl-field" data-vl-field="customer_note">
							<label for="vl_cod_note"><?php esc_html_e( 'Note (optional)', 'vl-core' ); ?></label>
							<input type="text" id="vl_cod_note" name="customer_note" value="<?php echo esc_attr( $draft['customer_note'] ); ?>" maxlength="200" placeholder="<?php esc_attr_e( 'Size / colour preference', 'vl-core' ); ?>">
							<span class="vl-field__error" hidden></span>
						</p>
						<p class="vl-buy__note"><?php esc_html_e( 'Check the address so delivery is not delayed.', 'vl-core' ); ?></p>
					<?php endif; ?>
				</section>

				<p class="vl-cod__msg" role="alert" hidden></p>

				<div class="vl-buy__bar">
					<div class="vl-buy__bar-total">
						<span><?php esc_html_e( 'Total', 'vl-core' ); ?></span>
						<strong><?php echo esc_html( function_exists( 'vl_format_price' ) ? vl_format_price( $cart_total ) : '' ); ?></strong>
					</div>
					<div class="vl-buy__bar-actions">
						<?php if ( $prev_url ) : ?>
							<a href="<?php echo esc_url( $prev_url ); ?>" class="vl-btn vl-btn--ghost"><?php esc_html_e( 'Back', 'vl-core' ); ?></a>
						<?php endif; ?>
						<button type="submit" class="vl-btn vl-btn--primary"><?php echo esc_html( $btn_label ); ?></button>
					</div>
				</div>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Check saved draft fields and return the first incomplete step key (or empty string if ready).
 *
 * @param array<string,string> $draft Draft map.
 * @return string
 */
function vl_find_first_incomplete_checkout_step( $draft ) {
	if ( ! function_exists( 'vl_validate_cod_customer' ) ) {
		return '';
	}
	$res = vl_validate_cod_customer(
		array(
			'name'    => isset( $draft['customer_name'] ) ? $draft['customer_name'] : '',
			'phone'   => isset( $draft['customer_phone'] ) ? $draft['customer_phone'] : '',
			'pincode' => isset( $draft['customer_pincode'] ) ? $draft['customer_pincode'] : '',
			'city'    => isset( $draft['customer_city'] ) ? $draft['customer_city'] : '',
			'state'   => isset( $draft['customer_state'] ) ? $draft['customer_state'] : '',
			'address' => isset( $draft['customer_address'] ) ? $draft['customer_address'] : '',
			'note'    => isset( $draft['customer_note'] ) ? $draft['customer_note'] : '',
		)
	);
	if ( ! is_wp_error( $res ) ) {
		return '';
	}
	$errors = $res->get_error_data();
	if ( ! is_array( $errors ) ) {
		return 'name';
	}
	$field_to_step = array(
		'customer_name'    => 'name',
		'customer_phone'   => 'phone',
		'customer_pincode' => 'pin',
		'customer_city'    => 'city',
		'customer_state'   => 'state',
		'customer_address' => 'address',
		'customer_note'    => 'address',
	);
	foreach ( $field_to_step as $field => $step ) {
		if ( ! empty( $errors[ $field ] ) ) {
			return $step;
		}
	}
	return 'name';
}

/**
 * Handle per-step checkout submission with real 302 redirect (full page reload for next step & ads).
 */
function vl_handle_checkout_step() {
	$nonce = isset( $_POST['vl_step_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vl_step_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'vl_checkout_step' ) ) {
		wp_safe_redirect( add_query_arg( array( 'step' => 'review', 'vl_step_err' => rawurlencode( __( 'Session expired. Please continue again.', 'vl-core' ) ) ), vl_get_checkout_url() ) );
		exit;
	}

	$steps     = vl_get_checkout_steps();
	$step_keys = array_keys( $steps );
	$step      = isset( $_POST['vl_step'] ) ? sanitize_key( wp_unslash( $_POST['vl_step'] ) ) : 'name';
	if ( ! isset( $steps[ $step ] ) ) {
		$step = 'name';
	}

	$draft   = vl_get_checkout_draft();
	$errors  = array();
	$step_fields_map = array(
		'name'    => array( 'customer_name' ),
		'phone'   => array( 'customer_phone' ),
		'pin'     => array( 'customer_pincode' ),
		'city'    => array( 'customer_city' ),
		'state'   => array( 'customer_state' ),
		'address' => array( 'customer_house', 'customer_road', 'customer_address', 'customer_note' ),
	);

	foreach ( $step_fields_map[ $step ] as $field ) {
		if ( isset( $_POST[ $field ] ) ) {
			$draft[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
		}
	}

	if ( 'address' === $step ) {
		$house = trim( $draft['customer_house'] );
		$road  = trim( $draft['customer_road'] );
		if ( strlen( $house ) < 2 ) {
			$errors[] = __( 'Enter the house or building name.', 'vl-core' );
		} elseif ( strlen( $road ) < 2 ) {
			$errors[] = __( 'Enter the road, area, or colony.', 'vl-core' );
		} else {
			$draft['customer_address'] = implode( ', ', array_filter( array( $house, $road ) ) );
		}
	}

	if ( empty( $errors ) && function_exists( 'vl_validate_cod_customer' ) ) {
		$res = vl_validate_cod_customer(
			array(
				'name'    => $draft['customer_name'],
				'phone'   => $draft['customer_phone'],
				'pincode' => $draft['customer_pincode'],
				'city'    => $draft['customer_city'],
				'state'   => $draft['customer_state'],
				'address' => $draft['customer_address'],
				'note'    => $draft['customer_note'],
			)
		);
		if ( is_wp_error( $res ) ) {
			$all_errs = $res->get_error_data();
			if ( is_array( $all_errs ) ) {
				foreach ( $step_fields_map[ $step ] as $field ) {
					if ( ! empty( $all_errs[ $field ] ) ) {
						$errors[] = $all_errs[ $field ];
					}
				}
			}
		} else {
			// Persist normalized values (e.g. phone, uppercase pincode).
			$draft['customer_name']    = $res['name'];
			$draft['customer_phone']   = $res['phone'];
			$draft['customer_pincode'] = $res['pincode'];
			$draft['customer_city']    = $res['city'];
			$draft['customer_state']   = $res['state'];
			$draft['customer_address'] = $res['address'];
			$draft['customer_note']    = $res['note'];
		}
	}

	vl_set_checkout_draft( $draft );

	$checkout_url = vl_get_checkout_url();
	if ( ! empty( $errors ) ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'step'        => $step,
					'vl_step_err' => rawurlencode( $errors[0] ),
				),
				$checkout_url
			)
		);
		exit;
	}

	$idx       = array_search( $step, $step_keys, true );
	$next_step = ( false !== $idx && isset( $step_keys[ $idx + 1 ] ) ) ? $step_keys[ $idx + 1 ] : 'pay';

	wp_safe_redirect( add_query_arg( 'step', $next_step, $checkout_url ) );
	exit;
}
add_action( 'admin_post_nopriv_vl_checkout_step', 'vl_handle_checkout_step' );
add_action( 'admin_post_vl_checkout_step', 'vl_handle_checkout_step' );

/**
 * Compact add-to-cart controls for product page.
 *
 * @param int $product_id Product ID.
 */
function vl_render_add_to_cart_box( $product_id ) {
	$product_id = absint( $product_id );
	$price_html = vl_get_product_price_html( $product_id );
	?>
	<div class="vl-atc" data-vl-atc data-product-id="<?php echo esc_attr( $product_id ); ?>">
		<?php if ( $price_html ) : ?>
			<div class="vl-atc__price"><?php echo $price_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
		<div class="vl-atc__row">
			<label class="vl-atc__qty-label" for="vl-atc-qty-<?php echo esc_attr( $product_id ); ?>"><?php esc_html_e( 'Qty', 'vl-core' ); ?></label>
			<input type="number" class="vl-atc__qty" id="vl-atc-qty-<?php echo esc_attr( $product_id ); ?>" min="1" max="99" value="1" data-vl-atc-qty>
		</div>
		<div class="vl-atc__actions">
			<button type="button" class="vl-btn vl-btn--primary" data-vl-add-cart data-product-id="<?php echo esc_attr( $product_id ); ?>" data-vl-goto-cart="1">
				<?php esc_html_e( 'Add to cart', 'vl-core' ); ?>
			</button>
		</div>
		<p class="vl-atc__msg" hidden></p>
		<p class="vl-atc__hint"><?php esc_html_e( 'Add to cart, then complete checkout when you are ready.', 'vl-core' ); ?></p>
	</div>
	<?php
}

/**
 * Ensure Cart + Checkout pages exist.
 *
 * @return array
 */
function vl_ensure_cart_pages() {
	$defs = array(
		'cart'     => array(
			'title'   => 'Cart',
			'content' => '[vl_cart]',
		),
		'checkout' => array(
			'title'   => 'Checkout',
			'content' => '[vl_checkout]',
		),
		'thanks'   => array(
			'title'   => 'Thanks',
			'content' => '[vl_thanks]',
		),
	);
	$ids = array();

	foreach ( $defs as $slug => $def ) {
		$page = get_page_by_path( $slug );
		if ( ! $page ) {
			$id = wp_insert_post(
				array(
					'post_title'   => $def['title'],
					'post_name'    => $slug,
					'post_content' => $def['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				),
				true
			);
			if ( ! is_wp_error( $id ) ) {
				$ids[ $slug ] = (int) $id;
				update_post_meta( $id, '_vl_show_in_footer', '0' );
				update_post_meta( $id, '_vl_show_in_header', '0' );
			}
			continue;
		}
		$ids[ $slug ] = (int) $page->ID;
		if ( false === strpos( $page->post_content, '[vl_' ) ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => $def['content'],
					'post_title'   => $def['title'],
				)
			);
		}
	}

	update_option( 'vl_cart_pages_seeded', 1 );
	return $ids;
}

/**
 * Create Cart / Checkout / Thanks pages once on first boot.
 */
function vl_maybe_ensure_cart_pages() {
	if ( get_option( 'vl_cart_pages_seeded' ) ) {
		return;
	}
	vl_ensure_cart_pages();
}
add_action( 'init', 'vl_maybe_ensure_cart_pages', 30 );
