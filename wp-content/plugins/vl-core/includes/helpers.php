<?php
/**
 * Shared helpers.
 *
 * @package VL_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clean product title: remove emojis and excess symbols.
 *
 * @param string $title Title.
 * @return string
 */
function vl_clean_product_title( $title ) {
	$title = wp_strip_all_tags( (string) $title );
	$title = preg_replace( '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $title );
	$title = preg_replace( '/[✨🔥🧸🤎🌿💖👗🛍️⭐️✅❌•·]+/u', '', $title );
	$title = preg_replace( '/\s{2,}/', ' ', $title );
	$title = trim( $title, " \t\n\r\0\x0B-–—|" );
	return $title;
}

/**
 * Format a product price in INR.
 *
 * @param mixed $price Price value.
 * @return string
 */
function vl_format_price( $price ) {
	if ( '' === $price || null === $price ) {
		return '';
	}

	$number = floatval( $price );
	if ( $number <= 0 ) {
		return '';
	}

	$symbol = '₹';
	if ( function_exists( 'vl_get_homepage_settings' ) ) {
		$settings = vl_get_homepage_settings();
		if ( ! empty( $settings['currency_symbol'] ) ) {
			$symbol = $settings['currency_symbol'];
		}
	}
	return $symbol . number_format_i18n( $number, 2 );
}

/**
 * Get product meta with defaults.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key without underscore prefix expectation.
 * @param mixed  $default Default value.
 * @return mixed
 */
function vl_get_product_meta( $post_id, $key, $default = '' ) {
	$value = get_post_meta( $post_id, $key, true );
	return ( '' === $value || null === $value ) ? $default : $value;
}

/**
 * Whether a product is marked with a flag.
 *
 * @param int    $post_id Post ID.
 * @param string $flag    Flag meta key.
 * @return bool
 */
function vl_product_has_flag( $post_id, $flag ) {
	return '1' === (string) vl_get_product_meta( $post_id, $flag, '0' );
}

/**
 * Meta query clause that excludes products hidden from catalog/listings.
 *
 * @return array
 */
function vl_visible_products_meta_query() {
	return array(
		'relation' => 'OR',
		array(
			'key'     => '_vl_hide_from_catalog',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => '_vl_hide_from_catalog',
			'value'   => '1',
			'compare' => '!=',
		),
	);
}

/**
 * Get all product categories ordered by name.
 *
 * @return WP_Term[]
 */
function vl_get_product_categories() {
	if ( function_exists( 'vl_ensure_import_categories' ) ) {
		vl_ensure_import_categories();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_category',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	return ( ! is_wp_error( $terms ) && is_array( $terms ) ) ? $terms : array();
}

/**
 * Standard product ordering args: existing items keep their current order,
 * newly added/published/moved items (higher menu_order) append at the end.
 *
 * @return array<string,string>
 */
function vl_get_product_orderby_args() {
	return array(
		'menu_order' => 'ASC',
		'date'       => 'DESC',
		'ID'         => 'DESC',
	);
}

/**
 * Get or initialize the epoch timestamp when product last-append ordering started.
 * Used to distinguish pre-existing published products from newly published ones.
 *
 * @return int Unix timestamp (UTC).
 */
function vl_get_product_order_epoch() {
	$epoch = (int) get_option( 'vl_product_order_epoch', 0 );
	if ( $epoch <= 0 ) {
		$epoch = time();
		update_option( 'vl_product_order_epoch', $epoch, false );
	}
	return $epoch;
}
add_action( 'init', 'vl_get_product_order_epoch', 5 );

/**
 * Compute the next menu_order value so new/moved products appear at the end.
 *
 * @return int
 */
function vl_get_next_product_menu_order() {
	global $wpdb;
	$max = (int) $wpdb->get_var(
		"SELECT COALESCE(MAX(menu_order), 0) FROM {$wpdb->posts} WHERE post_type = 'fashion_product' AND post_status != 'auto-draft'"
	);
	return max( 0, $max ) + 1;
}

/**
 * Assign a product to the last display position by incrementing menu_order.
 *
 * @param int $post_id Product ID.
 * @return int Assigned menu_order, or 0 if invalid.
 */
function vl_assign_product_last_order( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'fashion_product' !== get_post_type( $post_id ) ) {
		return 0;
	}

	global $wpdb;
	$next_order = vl_get_next_product_menu_order();
	$wpdb->update(
		$wpdb->posts,
		array( 'menu_order' => $next_order ),
		array( 'ID' => $post_id ),
		array( '%d' ),
		array( '%d' )
	);
	clean_post_cache( $post_id );
	update_post_meta( $post_id, '_vl_was_published', '1' );

	return $next_order;
}

/**
 * Query products by category slug or flags.
 *
 * @param array $args Query args.
 * @return WP_Query
 */
function vl_query_products( $args = array() ) {
	$defaults = array(
		'post_type'      => 'fashion_product',
		'post_status'    => 'publish',
		'posts_per_page' => 8,
		'orderby'        => vl_get_product_orderby_args(),
		'no_found_rows'  => true,
	);

	$args = wp_parse_args( $args, $defaults );

	if ( ! empty( $args['category_slug'] ) ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'product_category',
				'field'    => 'slug',
				'terms'    => $args['category_slug'],
			),
		);
		unset( $args['category_slug'] );
	}

	$meta_clauses = array( vl_visible_products_meta_query() );
	if ( ! empty( $args['meta_flag'] ) ) {
		$meta_clauses[] = array(
			'key'   => $args['meta_flag'],
			'value' => '1',
		);
		unset( $args['meta_flag'] );
	}

	if ( ! empty( $args['meta_query'] ) && is_array( $args['meta_query'] ) ) {
		$meta_clauses[] = $args['meta_query'];
	}

	$args['meta_query'] = count( $meta_clauses ) > 1
		? array_merge( array( 'relation' => 'AND' ), $meta_clauses )
		: $meta_clauses;

	return new WP_Query( $args );
}

/**
 * Allowed HTML for advertisement code.
 *
 * @return array
 */
function vl_allowed_ad_html() {
	$allowed = wp_kses_allowed_html( 'post' );

	$allowed['script'] = array(
		'async'          => true,
		'charset'        => true,
		'crossorigin'    => true,
		'defer'          => true,
		'src'            => true,
		'type'           => true,
		'data-*'         => true,
		'id'             => true,
		'class'          => true,
	);

	$allowed['ins'] = array(
		'class'          => true,
		'style'          => true,
		'data-*'         => true,
		'id'             => true,
	);

	$allowed['iframe'] = array(
		'src'             => true,
		'width'           => true,
		'height'          => true,
		'style'           => true,
		'frameborder'     => true,
		'allow'           => true,
		'allowfullscreen' => true,
		'loading'         => true,
		'referrerpolicy'  => true,
		'title'           => true,
		'class'           => true,
		'id'              => true,
	);

	return $allowed;
}

/**
 * Sanitize advertisement HTML for users who can manage options.
 *
 * @param string $html Raw HTML.
 * @return string
 */
function vl_sanitize_ad_html( $html ) {
	$html = (string) $html;

	if ( current_user_can( 'manage_options' ) ) {
		return $html;
	}

	return wp_kses( $html, vl_allowed_ad_html() );
}

/**
 * Render saved advertisement code on the frontend without breaking admin-saved scripts/styles for visitors.
 *
 * @param string       $html Raw saved ad HTML/script.
 * @param WP_Post|null $ad   Optional ad post object.
 * @return string
 */
function vl_render_ad_code( $html, $ad = null ) {
	$html = (string) $html;

	if ( $ad instanceof WP_Post ) {
		$author_id = (int) $ad->post_author;
		if ( 0 === $author_id || user_can( $author_id, 'manage_options' ) || user_can( $author_id, 'unfiltered_html' ) ) {
			return $html;
		}
	}

	return vl_sanitize_ad_html( $html );
}
