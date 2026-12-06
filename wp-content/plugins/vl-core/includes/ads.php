<?php
/**
 * Advertisement manager.
 *
 * @package VL_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Available ad slots.
 *
 * @return array
 */
function vl_get_ad_slots() {
	return array(
		'header_top'         => __( 'Header top banner', 'vl-core' ),
		'below_nav'          => __( 'Below navigation', 'vl-core' ),
		'below_hero'         => __( 'Below hero banner', 'vl-core' ),
		'before_category'    => __( 'Before category content', 'vl-core' ),
		'between_products'   => __( 'Between product cards', 'vl-core' ),
		'between_paragraphs' => __( 'Between article paragraphs', 'vl-core' ),
		'sidebar'            => __( 'Sidebar advertisement', 'vl-core' ),
		'before_related'     => __( 'Before related products', 'vl-core' ),
		'before_footer'      => __( 'Before footer', 'vl-core' ),
		'footer'             => __( 'Footer advertisement', 'vl-core' ),
		'vignette'           => __( 'Auto Vignette ad (item click overlay)', 'vl-core' ),
		'interstitial'       => __( 'H5 Interstitial ad (click / entry overlay)', 'vl-core' ),
		'rewarded'           => __( 'H5 Rewarded ad (rewarded click / timer)', 'vl-core' ),
	);
}

/**
 * Whether raw ad HTML/code contains actual renderable markup/scripts (not whitespace or HTML comments only).
 *
 * @param string $code Raw ad code.
 * @return bool
 */
function vl_ad_has_renderable_code( $code ) {
	$code = trim( (string) $code );
	if ( '' === $code ) {
		return false;
	}
	$stripped = preg_replace( '/<!--[\s\S]*?-->/', '', $code );
	return '' !== trim( (string) $stripped );
}

/**
 * Whether the current (or given) post is a shop-flow page (Cart, Checkout, Thanks).
 *
 * @param WP_Post|int|null $post Optional post object or ID.
 * @return bool
 */
function vl_is_shop_flow_page( $post = null ) {
	if ( null === $post ) {
		if ( ! function_exists( 'is_page' ) || ! is_page() ) {
			return false;
		}
		if ( is_page( array( 'cart', 'checkout', 'thanks' ) ) ) {
			return true;
		}
		$post = get_queried_object();
	} elseif ( is_numeric( $post ) ) {
		$post = get_post( (int) $post );
	}

	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return false;
	}

	if ( in_array( $post->post_name, array( 'cart', 'checkout', 'thanks' ), true ) ) {
		return true;
	}

	$content = (string) $post->post_content;
	return false !== strpos( $content, '[vl_cart' )
		|| false !== strpos( $content, '[vl_checkout' )
		|| false !== strpos( $content, '[vl_thanks' );
}

/**
 * Whether the current request must remain ad-free (Privacy Policy, policy/info pages, opted-out static pages).
 *
 * @param string $slot Optional slot key.
 * @return bool
 */
function vl_is_ad_free_page( $slot = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	if ( is_admin() || ( function_exists( 'is_404' ) && is_404() ) ) {
		return true;
	}

	if ( function_exists( 'is_privacy_policy' ) && is_privacy_policy() ) {
		return true;
	}

	$locked_slugs = function_exists( 'vl_core_policy_slugs' )
		? vl_core_policy_slugs()
		: array(
			'privacy-policy',
			'terms-and-conditions',
			'cookie-policy',
			'return-and-refund-policy',
			'disclosure-policy',
			'disclaimer',
			'faqs',
			'shipping-info',
			'about',
			'contact',
		);

	if ( function_exists( 'is_page' ) && is_page( $locked_slugs ) ) {
		return true;
	}

	$post_id = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
	if ( $post_id && '1' === (string) get_post_meta( $post_id, '_vl_page_disable_ads', true ) ) {
		return true;
	}

	if ( function_exists( 'is_page' ) && is_page() && ! vl_is_shop_flow_page( $post_id ) ) {
		$show_ads = $post_id ? (string) get_post_meta( $post_id, '_vl_page_show_ads', true ) : '0';
		if ( '1' !== $show_ads ) {
			return true;
		}
	}

	return false;
}

/**
 * Available ad size presets.
 *
 * @return array<string,string>
 */
function vl_get_ad_size_presets() {
	return array(
		'auto'    => __( 'Auto / Responsive (fit slot width)', 'vl-core' ),
		'728x90'  => __( '728 × 90 px — Leaderboard (Desktop)', 'vl-core' ),
		'970x90'  => __( '970 × 90 px — Large Leaderboard', 'vl-core' ),
		'970x250' => __( '970 × 250 px — Billboard', 'vl-core' ),
		'468x60'  => __( '468 × 60 px — Standard Banner', 'vl-core' ),
		'320x100' => __( '320 × 100 px — Large Mobile Banner', 'vl-core' ),
		'320x50'  => __( '320 × 50 px — Mobile Banner', 'vl-core' ),
		'300x250' => __( '300 × 250 px — Medium Rectangle', 'vl-core' ),
		'336x280' => __( '336 × 280 px — Large Rectangle', 'vl-core' ),
		'300x600' => __( '300 × 600 px — Half Page (Sidebar)', 'vl-core' ),
		'160x600' => __( '160 × 600 px — Wide Skyscraper (Sidebar)', 'vl-core' ),
		'custom'  => __( 'Custom size (Width × Height in px)', 'vl-core' ),
	);
}

/**
 * Resolve configured width & height (in px) for an ad.
 *
 * @param int $ad_id Ad post ID.
 * @return array{preset:string,width:int,height:int,is_sized:bool,label:string}
 */
function vl_get_ad_dimensions( $ad_id ) {
	$presets = vl_get_ad_size_presets();
	$preset  = (string) get_post_meta( $ad_id, '_vl_ad_size', true );
	if ( '' === $preset || ! isset( $presets[ $preset ] ) ) {
		$preset = 'auto';
	}

	$width  = 0;
	$height = 0;

	if ( 'custom' === $preset ) {
		$width  = absint( get_post_meta( $ad_id, '_vl_ad_width', true ) );
		$height = absint( get_post_meta( $ad_id, '_vl_ad_height', true ) );
		$width  = $width > 0 ? min( 1600, max( 50, $width ) ) : 0;
		$height = $height > 0 ? min( 1200, max( 30, $height ) ) : 0;
	} elseif ( preg_match( '/^(\d+)x(\d+)$/', $preset, $m ) ) {
		$width  = (int) $m[1];
		$height = (int) $m[2];
	}

	$is_sized = ( $width > 0 || $height > 0 );
	if ( ! $is_sized ) {
		$label = __( 'Auto / Responsive', 'vl-core' );
	} elseif ( $width > 0 && $height > 0 ) {
		$label = sprintf( '%d × %d px', $width, $height );
	} elseif ( $width > 0 ) {
		$label = sprintf( '%d px × Auto', $width );
	} else {
		$label = sprintf( 'Auto × %d px', $height );
	}

	return array(
		'preset'   => $preset,
		'width'    => $width,
		'height'   => $height,
		'is_sized' => $is_sized,
		'label'    => $label,
	);
}

/**
 * Build CSS class & inline style variables for an ad container.
 *
 * @param int    $ad_id      Ad post ID.
 * @param string $base_class Base CSS class.
 * @return array{classes:string[],style:string}
 */
function vl_get_ad_size_attrs( $ad_id, $base_class = 'vl-ad__unit' ) {
	$dims    = vl_get_ad_dimensions( $ad_id );
	$classes = array();
	$styles  = array();

	if ( $dims['is_sized'] ) {
		$classes[] = $base_class . '--sized';
		if ( $dims['width'] > 0 ) {
			$styles[] = '--vl-ad-w:' . (int) $dims['width'] . 'px';
		}
		if ( $dims['height'] > 0 ) {
			$styles[] = '--vl-ad-h:' . (int) $dims['height'] . 'px';
		}
	}

	return array(
		'classes' => $classes,
		'style'   => implode( ';', $styles ),
	);
}

/**
 * Register ad meta boxes.
 */
function vl_add_ad_meta_boxes() {
	add_meta_box(
		'vl_ad_settings',
		__( 'Advertisement Settings', 'vl-core' ),
		'vl_render_ad_metabox',
		'vl_ad',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'vl_add_ad_meta_boxes' );

/**
 * Render ad metabox.
 *
 * @param WP_Post $post Post.
 */
function vl_render_ad_metabox( $post ) {
	wp_nonce_field( 'vl_save_ad_meta', 'vl_ad_meta_nonce' );

	$code       = get_post_meta( $post->ID, '_vl_ad_code', true );
	$enabled    = get_post_meta( $post->ID, '_vl_ad_enabled', true );
	$slot       = get_post_meta( $post->ID, '_vl_ad_slot', true );
	$size       = get_post_meta( $post->ID, '_vl_ad_size', true );
	$width      = get_post_meta( $post->ID, '_vl_ad_width', true );
	$height     = get_post_meta( $post->ID, '_vl_ad_height', true );
	$priority   = get_post_meta( $post->ID, '_vl_ad_priority', true );
	$desktop    = get_post_meta( $post->ID, '_vl_ad_desktop', true );
	$mobile     = get_post_meta( $post->ID, '_vl_ad_mobile', true );
	$targets    = get_post_meta( $post->ID, '_vl_ad_targets', true );

	$enabled  = '' === $enabled ? '1' : $enabled;
	$desktop  = '' === $desktop ? '1' : $desktop;
	$mobile   = '' === $mobile ? '1' : $mobile;
	$priority = '' === $priority ? '10' : $priority;
	$targets  = is_array( $targets ) ? $targets : array( 'all' );
	$slots    = vl_get_ad_slots();
	$sizes    = vl_get_ad_size_presets();
	if ( '' === $size || ! isset( $sizes[ $size ] ) ) {
		$size = 'auto';
	}

	$page_targets = array(
		'all'       => __( 'All pages', 'vl-core' ),
		'home'      => __( 'Homepage', 'vl-core' ),
		'category'  => __( 'Category / collection pages', 'vl-core' ),
		'product'   => __( 'Product detail pages', 'vl-core' ),
		'article'   => __( 'Fashion guide pages', 'vl-core' ),
		'shop_flow' => __( 'Cart, Checkout & Thanks pages', 'vl-core' ),
		'page'      => __( 'Static pages (opted in)', 'vl-core' ),
	);
	?>
	<div class="vl-admin-box">
		<p class="description"><?php esc_html_e( 'How to add an ad: 1) Give a title  2) Choose Slot tag  3) Paste your AdSense/HTML code  4) Keep Enabled checked  5) Publish', 'vl-core' ); ?></p>

		<p>
			<label><input type="checkbox" name="vl_ad_enabled" value="1" <?php checked( $enabled, '1' ); ?>> <strong><?php esc_html_e( 'Enabled (show on website)', 'vl-core' ); ?></strong></label>
		</p>

		<p>
			<label for="vl_ad_slot"><strong><?php esc_html_e( 'Ad Slot Tag (where it appears)', 'vl-core' ); ?></strong></label><br>
			<select class="widefat" id="vl_ad_slot" name="vl_ad_slot">
				<?php foreach ( $slots as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $slot, $key ); ?>><?php echo esc_html( $label . ' — tag: ' . $key ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<div class="vl-slot-help" style="margin-bottom:12px;">
			<p style="margin-top:0;">
				<label for="vl_ad_size"><strong><?php esc_html_e( 'Ad Size (Width × Height)', 'vl-core' ); ?></strong></label><br>
				<select class="widefat" id="vl_ad_size" name="vl_ad_size">
					<?php foreach ( $sizes as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $size, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<div class="vl-admin-grid vl-ad-custom-size" id="vl-ad-custom-size"<?php echo 'custom' === $size ? '' : ' style="display:none;"'; ?>>
				<p style="margin:0;">
					<label for="vl_ad_width"><strong><?php esc_html_e( 'Custom Width (px)', 'vl-core' ); ?></strong></label><br>
					<input type="number" class="small-text" min="0" max="1600" id="vl_ad_width" name="vl_ad_width" value="<?php echo esc_attr( $width ); ?>" placeholder="0 = 100%">
					<span class="description"><?php esc_html_e( '0 = full slot width', 'vl-core' ); ?></span>
				</p>
				<p style="margin:0;">
					<label for="vl_ad_height"><strong><?php esc_html_e( 'Custom Height (px)', 'vl-core' ); ?></strong></label><br>
					<input type="number" class="small-text" min="0" max="1200" id="vl_ad_height" name="vl_ad_height" value="<?php echo esc_attr( $height ); ?>" placeholder="90">
					<span class="description"><?php esc_html_e( '0 = auto height', 'vl-core' ); ?></span>
				</p>
			</div>
			<p class="description" style="margin:6px 0 0;">
				<?php esc_html_e( 'Tip: Use Auto for responsive AdSense; 728×90 or 970×90 for desktop headers/footers; 320×50 or 320×100 for mobile banners; 300×250 or 300×600 for sidebar.', 'vl-core' ); ?>
			</p>
		</div>

		<div class="vl-slot-help">
			<strong><?php esc_html_e( 'Common slot tags:', 'vl-core' ); ?></strong>
			<ul style="margin:8px 0 0 1.1rem;">
				<li><code>header_top</code> — <?php esc_html_e( 'very top of every page', 'vl-core' ); ?></li>
				<li><code>below_hero</code> — <?php esc_html_e( 'homepage under banner', 'vl-core' ); ?></li>
				<li><code>before_category</code> — <?php esc_html_e( 'above product list', 'vl-core' ); ?></li>
				<li><code>between_products</code> — <?php esc_html_e( 'ad card inside product grid', 'vl-core' ); ?></li>
				<li><code>sidebar</code> — <?php esc_html_e( 'category sidebar', 'vl-core' ); ?></li>
				<li><code>before_related</code> — <?php esc_html_e( 'product page before related', 'vl-core' ); ?></li>
				<li><code>before_footer</code> / <code>footer</code> — <?php esc_html_e( 'bottom of page', 'vl-core' ); ?></li>
				<li><code>vignette</code> / <code>interstitial</code> / <code>rewarded</code> — <?php esc_html_e( 'Auto Vignette, H5 Interstitial & H5 Rewarded ads on item click', 'vl-core' ); ?> (<a href="<?php echo esc_url( admin_url( 'admin.php?page=vl-settings-shop#vl-overlay-ad-settings' ) ); ?>"><?php esc_html_e( 'Overlay settings', 'vl-core' ); ?></a>)</li>
				<li><?php esc_html_e( 'Optional later:', 'vl-core' ); ?> <code>below_nav</code>, <code>between_paragraphs</code></li>
			</ul>
		</div>

		<p>
			<label for="vl_ad_code"><strong><?php esc_html_e( 'Paste Ad HTML / AdSense code here', 'vl-core' ); ?></strong></label><br>
			<textarea class="widefat" rows="8" id="vl_ad_code" name="vl_ad_code" placeholder="&lt;script&gt;...&lt;/script&gt; or banner HTML"><?php echo esc_textarea( $code ); ?></textarea>
		</p>

		<div class="vl-admin-grid">
			<p>
				<label for="vl_ad_priority"><strong><?php esc_html_e( 'Order', 'vl-core' ); ?></strong></label><br>
				<input type="number" class="small-text" id="vl_ad_priority" name="vl_ad_priority" value="<?php echo esc_attr( $priority ); ?>">
				<span class="description"><?php esc_html_e( 'Lower = first', 'vl-core' ); ?></span>
			</p>
			<p>
				<label><input type="checkbox" name="vl_ad_desktop" value="1" <?php checked( $desktop, '1' ); ?>> <?php esc_html_e( 'Desktop', 'vl-core' ); ?></label><br>
				<label><input type="checkbox" name="vl_ad_mobile" value="1" <?php checked( $mobile, '1' ); ?>> <?php esc_html_e( 'Mobile', 'vl-core' ); ?></label>
			</p>
		</div>

		<p><strong><?php esc_html_e( 'Show on pages', 'vl-core' ); ?></strong></p>
		<?php foreach ( $page_targets as $key => $label ) : ?>
			<label class="vl-check">
				<input type="checkbox" name="vl_ad_targets[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $targets, true ) ); ?>>
				<?php echo esc_html( $label ); ?>
			</label>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Save ad meta.
 *
 * @param int $post_id Post ID.
 */
function vl_save_ad_meta( $post_id ) {
	if ( ! isset( $_POST['vl_ad_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vl_ad_meta_nonce'] ) ), 'vl_save_ad_meta' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( 'vl_ad' !== get_post_type( $post_id ) ) {
		return;
	}

	$slots = array_keys( vl_get_ad_slots() );
	$slot  = isset( $_POST['vl_ad_slot'] ) ? sanitize_key( wp_unslash( $_POST['vl_ad_slot'] ) ) : 'header_top';
	if ( ! in_array( $slot, $slots, true ) ) {
		$slot = 'header_top';
	}

	$sizes = array_keys( vl_get_ad_size_presets() );
	$size  = isset( $_POST['vl_ad_size'] ) ? sanitize_key( wp_unslash( $_POST['vl_ad_size'] ) ) : 'auto';
	if ( ! in_array( $size, $sizes, true ) ) {
		$size = 'auto';
	}
	$ad_width  = isset( $_POST['vl_ad_width'] ) ? absint( $_POST['vl_ad_width'] ) : 0;
	$ad_height = isset( $_POST['vl_ad_height'] ) ? absint( $_POST['vl_ad_height'] ) : 0;
	if ( $ad_width > 0 ) {
		$ad_width = min( 1600, max( 50, $ad_width ) );
	}
	if ( $ad_height > 0 ) {
		$ad_height = min( 1200, max( 30, $ad_height ) );
	}

	$code = isset( $_POST['vl_ad_code'] ) ? wp_unslash( $_POST['vl_ad_code'] ) : '';
	$code = vl_sanitize_ad_html( $code );

	$targets = array();
	if ( isset( $_POST['vl_ad_targets'] ) && is_array( $_POST['vl_ad_targets'] ) ) {
		foreach ( wp_unslash( $_POST['vl_ad_targets'] ) as $target ) {
			$targets[] = sanitize_key( $target );
		}
	}
	if ( empty( $targets ) ) {
		$targets = array( 'all' );
	}

	update_post_meta( $post_id, '_vl_ad_code', $code );
	update_post_meta( $post_id, '_vl_ad_enabled', isset( $_POST['vl_ad_enabled'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_vl_ad_slot', $slot );
	update_post_meta( $post_id, '_vl_ad_size', $size );
	update_post_meta( $post_id, '_vl_ad_width', $ad_width ? (string) $ad_width : '' );
	update_post_meta( $post_id, '_vl_ad_height', $ad_height ? (string) $ad_height : '' );
	update_post_meta( $post_id, '_vl_ad_priority', isset( $_POST['vl_ad_priority'] ) ? absint( $_POST['vl_ad_priority'] ) : 10 );
	update_post_meta( $post_id, '_vl_ad_desktop', isset( $_POST['vl_ad_desktop'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_vl_ad_mobile', isset( $_POST['vl_ad_mobile'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_vl_ad_targets', $targets );
}
add_action( 'save_post', 'vl_save_ad_meta' );

/**
 * Detect current page target key.
 *
 * @return string
 */
function vl_get_current_ad_target() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_tax( 'product_category' ) || is_post_type_archive( 'fashion_product' ) ) {
		return 'category';
	}
	if ( is_singular( 'fashion_product' ) ) {
		return 'product';
	}
	if ( is_singular( 'fashion_article' ) || is_post_type_archive( 'fashion_article' ) ) {
		return 'article';
	}
	if ( vl_is_shop_flow_page() ) {
		return 'shop_flow';
	}
	if ( is_page() ) {
		return 'page';
	}
	return 'all';
}

/**
 * Query enabled ads for a slot.
 *
 * @param string $slot Slot key.
 * @return WP_Post[]
 */
function vl_get_ads_for_slot( $slot ) {
	if ( vl_is_ad_free_page( $slot ) ) {
		return array();
	}

	static $slot_cache = array();
	$target            = vl_get_current_ad_target();
	$cache_key         = $target . '|' . $slot;
	if ( isset( $slot_cache[ $cache_key ] ) ) {
		return $slot_cache[ $cache_key ];
	}

	$query = new WP_Query(
		array(
			'post_type'      => 'vl_ad',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'no_found_rows'  => true,
			'meta_key'       => '_vl_ad_priority',
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'   => '_vl_ad_enabled',
					'value' => '1',
				),
				array(
					'key'   => '_vl_ad_slot',
					'value' => $slot,
				),
			),
		)
	);

	$ads = array();

	foreach ( $query->posts as $ad ) {
		$code = (string) get_post_meta( $ad->ID, '_vl_ad_code', true );
		if ( ! vl_ad_has_renderable_code( $code ) ) {
			continue;
		}

		$targets = get_post_meta( $ad->ID, '_vl_ad_targets', true );
		if ( ! is_array( $targets ) ) {
			$targets = array( 'all' );
		}

		if ( in_array( 'all', $targets, true ) || in_array( $target, $targets, true ) ) {
			$ads[] = $ad;
		}
	}

	$slot_cache[ $cache_key ] = $ads;
	return $ads;
}

/**
 * Whether sitewide advertisements are enabled.
 *
 * @return bool
 */
function vl_are_ads_enabled() {
	if ( ! function_exists( 'vl_get_homepage_settings' ) ) {
		return true;
	}
	$settings = vl_get_homepage_settings();
	return ! isset( $settings['enable_ads'] ) || '0' !== (string) $settings['enable_ads'];
}

/**
 * Render advertisements for a slot.
 *
 * @param string $slot Slot key.
 * @param array  $args Optional args.
 */
function vl_render_ad( $slot, $args = array() ) {
	if ( ! vl_are_ads_enabled() || vl_is_ad_free_page( $slot ) ) {
		return;
	}

	$container_slots = array( 'header_top', 'below_nav', 'below_hero', 'before_footer' );
	$defaults        = array(
		'class'          => '',
		'wrap_container' => in_array( $slot, $container_slots, true ),
	);
	$args            = wp_parse_args( $args, $defaults );
	$ads             = vl_get_ads_for_slot( $slot );

	if ( empty( $ads ) ) {
		return;
	}

	$units       = array();
	$has_desktop = false;
	$has_mobile  = false;
	foreach ( $ads as $ad ) {
		$code = trim( (string) get_post_meta( $ad->ID, '_vl_ad_code', true ) );
		if ( ! vl_ad_has_renderable_code( $code ) ) {
			continue;
		}
		$desktop = '1' === (string) get_post_meta( $ad->ID, '_vl_ad_desktop', true );
		$mobile  = '1' === (string) get_post_meta( $ad->ID, '_vl_ad_mobile', true );
		if ( ! $desktop && ! $mobile ) {
			continue;
		}
		if ( $desktop ) {
			$has_desktop = true;
		}
		if ( $mobile ) {
			$has_mobile = true;
		}
		$units[] = array(
			'ad'      => $ad,
			'code'    => $code,
			'desktop' => $desktop ? '1' : '0',
			'mobile'  => $mobile ? '1' : '0',
		);
	}

	// Fast path: no empty Advertisement chrome when slot has nothing to show.
	if ( empty( $units ) || ( ! $has_desktop && ! $has_mobile ) ) {
		return;
	}

	$classes = array( 'vl-ad', 'vl-ad--' . sanitize_html_class( $slot ) );
	if ( ! $has_desktop ) {
		$classes[] = 'vl-ad--hide-desktop';
	}
	if ( ! $has_mobile ) {
		$classes[] = 'vl-ad--hide-mobile';
	}
	if ( $args['class'] ) {
		$classes[] = $args['class'];
	}

	if ( ! empty( $args['wrap_container'] ) ) {
		echo '<div class="vl-container vl-ad-wrap vl-ad-wrap--' . esc_attr( sanitize_html_class( $slot ) ) . '">';
	}

	echo '<aside class="' . esc_attr( implode( ' ', $classes ) ) . '" aria-label="' . esc_attr__( 'Advertisement', 'vl-core' ) . '">';
	echo '<span class="vl-ad__label">' . esc_html__( 'Advertisement', 'vl-core' ) . '</span>';

	foreach ( $units as $unit ) {
		$device_classes = array( 'vl-ad__unit' );
		if ( '1' !== (string) $unit['desktop'] ) {
			$device_classes[] = 'vl-ad__unit--hide-desktop';
		}
		if ( '1' !== (string) $unit['mobile'] ) {
			$device_classes[] = 'vl-ad__unit--hide-mobile';
		}

		$size_attrs     = vl_get_ad_size_attrs( $unit['ad']->ID, 'vl-ad__unit' );
		$device_classes = array_merge( $device_classes, $size_attrs['classes'] );
		$style_attr     = $size_attrs['style'] ? ' style="' . esc_attr( $size_attrs['style'] ) . '"' : '';

		echo '<div class="' . esc_attr( implode( ' ', $device_classes ) ) . '"' . $style_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo vl_sanitize_ad_html( $unit['code'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via capability-aware helper.
		echo '</div>';
	}

	echo '</aside>';

	if ( ! empty( $args['wrap_container'] ) ) {
		echo '</div>';
	}
}

/**
 * Render product-grid ad cards (parallel to product cards).
 *
 * @param int $every Insert after every N products (default 4).
 * @param int $count Current product count in loop.
 * @return void
 */
function vl_maybe_render_product_ad_cards( $every = 4, $count = 0 ) {
	if ( ! vl_are_ads_enabled() || vl_is_ad_free_page( 'between_products' ) ) {
		return;
	}
	if ( $count < 1 || 0 !== ( $count % max( 1, (int) $every ) ) ) {
		return;
	}

	static $index = 0;
	$ads = vl_get_ads_for_slot( 'between_products' );
	if ( empty( $ads ) ) {
		return;
	}

	$ad = $ads[ $index % count( $ads ) ];
	$index++;

	set_query_var( 'vl_ad_card', $ad );
	$theme_card = locate_template( 'template-parts/products/ad-card.php' );
	if ( $theme_card ) {
		load_template( $theme_card, false );
	} else {
		vl_render_inline_ad_card( $ad );
	}
	set_query_var( 'vl_ad_card', null );
}

/**
 * Fallback inline ad card if theme file missing.
 *
 * @param WP_Post $ad Ad post.
 */
function vl_render_inline_ad_card( $ad ) {
	$code = trim( (string) get_post_meta( $ad->ID, '_vl_ad_code', true ) );
	if ( ! vl_ad_has_renderable_code( $code ) ) {
		return;
	}
	$size_attrs = vl_get_ad_size_attrs( $ad->ID, 'vl-ad-card' );
	$classes    = array_merge( array( 'vl-ad-card' ), $size_attrs['classes'] );
	$style_attr = $size_attrs['style'] ? ' style="' . esc_attr( $size_attrs['style'] ) . '"' : '';

	echo '<aside class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $style_attr . ' aria-label="' . esc_attr__( 'Advertisement', 'vl-core' ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<span class="vl-ad-card__label">' . esc_html__( 'Sponsored', 'vl-core' ) . '</span>';
	echo '<div class="vl-ad-card__media">' . vl_sanitize_ad_html( $code ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '</aside>';
}

/**
 * Banner-style HTML for seeded slot ads.
 *
 * @param string $label  Short label.
 * @param string $title  Title.
 * @param string $text   Supporting text.
 * @param string $url    Link URL.
 * @param string $cta    Button text.
 * @param string $bg     CSS background.
 * @param string $color  Text color.
 * @return string
 */
function vl_default_banner_html( $label, $title, $text, $url, $cta, $bg, $color = '#1a2230' ) {
	return '<a class="vl-ad-banner" href="' . esc_url( $url ) . '" style="background:' . esc_attr( $bg ) . ';color:' . esc_attr( $color ) . ';">'
		. '<span class="vl-ad-banner__copy">'
		. '<span class="vl-ad-banner__eyebrow">' . esc_html( $label ) . '</span>'
		. '<strong class="vl-ad-banner__title">' . esc_html( $title ) . '</strong>'
		. '<span class="vl-ad-banner__text">' . esc_html( $text ) . '</span>'
		. '</span>'
		. '<span class="vl-ad-banner__cta">' . esc_html( $cta ) . '</span>'
		. '</a>';
}

/**
 * Default ads for all main slots (auto-seeded).
 *
 * @return array
 */
function vl_default_slot_ads() {
	$sale = home_url( '/collection/sale-and-offers/' );
	$new  = home_url( '/collection/new-arrivals/' );
	$home = home_url( '/' );

	// Lean defaults only — below_nav / between_paragraphs stay available in admin but are not seeded.
	return array(
		array(
			'title'    => 'Default: Header top',
			'slot'     => 'header_top',
			'priority' => 10,
			'html'     => vl_default_banner_html( 'Sponsored', 'Festival looks, ready to ship', 'Browse curated edits this season', $sale, 'Shop now', 'linear-gradient(90deg,#f7f1e8,#efe0cb)' ),
		),
		array(
			'title'    => 'Default: Below hero',
			'slot'     => 'below_hero',
			'priority' => 10,
			'html'     => vl_default_banner_html( 'Sponsored', 'New season drops', 'Fresh arrivals updated regularly', $new, 'See new', 'linear-gradient(90deg,#1a2230,#2c3648)', '#fff' ),
		),
		array(
			'title'    => 'Default: Before category',
			'slot'     => 'before_category',
			'priority' => 10,
			'html'     => vl_default_banner_html( 'Sponsored', 'Explore this collection', 'Find your next look in curated categories', $home, 'Browse', 'linear-gradient(90deg,#f3efe6,#e7d7c0)' ),
		),
		array(
			'title'    => 'Grid ad: Sale edit',
			'slot'     => 'between_products',
			'priority' => 5,
			'html'     => '<a class="vl-ad-fill" href="' . esc_url( $sale ) . '" style="padding:1.25rem;background:linear-gradient(165deg,#1a2230 0%,#2c3648 55%,#b24a1b 140%);color:#fff;">'
				. '<span style="font-size:0.72rem;letter-spacing:0.12em;text-transform:uppercase;opacity:0.85;font-weight:700;">Sponsored</span>'
				. '<strong style="display:block;margin-top:0.85rem;font-size:1.35rem;line-height:1.2;font-family:Georgia,serif;">Sale &amp; Offers</strong>'
				. '<span style="display:block;margin-top:0.45rem;font-size:0.9rem;opacity:0.9;">Curated looks at better prices</span>'
				. '<span style="display:inline-block;margin-top:1.1rem;padding:0.55rem 0.9rem;border-radius:999px;background:#fff;color:#1a2230;font-size:0.82rem;font-weight:700;">Shop sale</span>'
				. '</a>',
		),
		array(
			'title'    => 'Grid ad: New arrivals',
			'slot'     => 'between_products',
			'priority' => 6,
			'html'     => '<a class="vl-ad-fill" href="' . esc_url( $new ) . '" style="padding:1.25rem;background:linear-gradient(165deg,#f7f1e8 0%,#e8d7c0 60%,#d36a2f 130%);color:#1a2230;">'
				. '<span style="font-size:0.72rem;letter-spacing:0.12em;text-transform:uppercase;opacity:0.7;font-weight:700;">Sponsored</span>'
				. '<strong style="display:block;margin-top:0.85rem;font-size:1.35rem;line-height:1.2;font-family:Georgia,serif;">New Arrivals</strong>'
				. '<span style="display:block;margin-top:0.45rem;font-size:0.9rem;opacity:0.85;">Fresh drops for the season</span>'
				. '<span style="display:inline-block;margin-top:1.1rem;padding:0.55rem 0.9rem;border-radius:999px;background:#1a2230;color:#fff;font-size:0.82rem;font-weight:700;">Explore new</span>'
				. '</a>',
		),
		array(
			'title'    => 'Default: Sidebar',
			'slot'     => 'sidebar',
			'priority' => 10,
			'html'     => '<a class="vl-ad-fill" href="' . esc_url( $sale ) . '" style="padding:1.25rem;text-align:center;background:linear-gradient(165deg,#1a2230,#b24a1b);color:#fff;justify-content:center;align-items:center;">'
				. '<span style="display:block;font-size:0.7rem;letter-spacing:0.12em;text-transform:uppercase;opacity:0.8;font-weight:700;">Sponsored</span>'
				. '<strong style="display:block;margin-top:0.6rem;font-size:1.2rem;font-family:Georgia,serif;">Sale picks</strong>'
				. '<span style="display:block;margin-top:0.35rem;font-size:0.88rem;opacity:0.9;">Better prices, same polish</span>'
				. '</a>',
		),
		array(
			'title'    => 'Default: Before related',
			'slot'     => 'before_related',
			'priority' => 10,
			'html'     => vl_default_banner_html( 'Sponsored', 'More looks nearby', 'Continue browsing related edits', $home, 'Browse', 'linear-gradient(90deg,#efe4d4,#f7f1e8)' ),
		),
		array(
			'title'    => 'Default: Before footer',
			'slot'     => 'before_footer',
			'priority' => 10,
			'html'     => vl_default_banner_html( 'Sponsored', 'Still browsing?', 'Jump back into Sale & Offers', $sale, 'Shop sale', 'linear-gradient(90deg,#efe4d4,#f7f1e8)' ),
		),
		array(
			'title'    => 'Default: Footer',
			'slot'     => 'footer',
			'priority' => 10,
			'html'     => vl_default_banner_html( 'Sponsored', 'JK Fashion', 'Premium fashion discovery', $home, 'Home', 'linear-gradient(90deg,#1a2230,#2c3648)', '#fff' ),
		),
	);
}

/**
 * Backward-compatible alias.
 *
 * @return array
 */
function vl_default_product_ad_cards() {
	$out = array();
	foreach ( vl_default_slot_ads() as $card ) {
		if ( 'between_products' === $card['slot'] ) {
			$out[] = $card;
		}
	}
	return $out;
}

/**
 * Ensure default ads exist for all main slots (auto seed).
 */
/**
 * Default slots that must have at least one enabled ad after seed.
 *
 * @return string[]
 */
function vl_default_seed_slots() {
	return array(
		'header_top',
		'below_hero',
		'before_category',
		'between_products',
		'sidebar',
		'before_related',
		'before_footer',
		'footer',
	);
}

/**
 * Ensure default ads exist for lean main slots (auto seed).
 * v5 also refreshes HTML for built-in Default:/Grid ad: posts (size/outline CSS classes).
 */
function vl_ensure_product_ad_card() {
	// Run strictly once; never re-create ads that the admin drafted, disabled, or deleted.
	if ( get_option( 'vl_default_ads_seeded_v5' ) ) {
		return;
	}

	foreach ( vl_default_slot_ads() as $card ) {
		// Check existing ads in this slot across ALL statuses (even draft/disabled/trash).
		$existing_q = new WP_Query(
			array(
				'post_type'      => 'vl_ad',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'trash' ),
				'posts_per_page' => 5,
				'meta_key'       => '_vl_ad_slot',
				'meta_value'     => $card['slot'],
			)
		);

		$matched = null;
		foreach ( $existing_q->posts as $ad ) {
			if ( $ad->post_title === $card['title'] ) {
				$matched = $ad;
				break;
			}
		}

		if ( $matched ) {
			continue;
		}

		if ( ! empty( $existing_q->posts ) ) {
			continue;
		}

		$ad_id = wp_insert_post(
			array(
				'post_title'  => $card['title'],
				'post_type'   => 'vl_ad',
				'post_status' => 'publish',
			),
			true
		);
		if ( is_wp_error( $ad_id ) ) {
			continue;
		}
		update_post_meta( $ad_id, '_vl_ad_code', $card['html'] );
		update_post_meta( $ad_id, '_vl_ad_enabled', '1' );
		update_post_meta( $ad_id, '_vl_ad_slot', $card['slot'] );
		update_post_meta( $ad_id, '_vl_ad_priority', (int) $card['priority'] );
		update_post_meta( $ad_id, '_vl_ad_desktop', '1' );
		update_post_meta( $ad_id, '_vl_ad_mobile', '1' );
		update_post_meta( $ad_id, '_vl_ad_targets', array( 'all' ) );
	}

	update_option( 'vl_default_ads_seeded_v5', 1 );
	update_option( 'vl_default_ads_seeded_v4', 1 );
	update_option( 'vl_default_ads_seeded_v3', 1 );
	update_option( 'vl_product_ad_card_seeded_v2', 1 );
	update_option( 'vl_product_ad_card_seeded', 1 );
}
add_action( 'init', 'vl_ensure_product_ad_card', 50 );

/**
 * Render Quick Edit fields for Advertisements (Enabled, Slot, Size).
 *
 * @param string $column_name Column name.
 * @param string $post_type   Post type.
 */
function vl_ad_quick_edit_box( $column_name, $post_type ) {
	if ( 'vl_slot' !== $column_name || 'vl_ad' !== $post_type ) {
		return;
	}
	$slots = vl_get_ad_slots();
	$sizes = vl_get_ad_size_presets();
	?>
	<fieldset class="inline-edit-col-right">
		<div class="inline-edit-col">
			<label class="alignleft" style="margin-bottom:6px;">
				<input type="checkbox" name="vl_ad_enabled" value="1">
				<span class="checkbox-title"><?php esc_html_e( 'Enabled (show on website)', 'vl-core' ); ?></span>
			</label>
			<label class="alignleft" style="clear:both;width:100%;margin-bottom:6px;">
				<span class="title"><?php esc_html_e( 'Slot tag', 'vl-core' ); ?></span>
				<select name="vl_ad_slot">
					<?php foreach ( $slots as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label . ' (' . $key . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="alignleft" style="clear:both;width:100%;">
				<span class="title"><?php esc_html_e( 'Ad Size', 'vl-core' ); ?></span>
				<select name="vl_ad_size">
					<?php foreach ( $sizes as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</div>
	</fieldset>
	<?php
}
add_action( 'quick_edit_custom_box', 'vl_ad_quick_edit_box', 10, 2 );

/**
 * Render Bulk Edit fields for Advertisements (Status, Slot, Size).
 *
 * @param string $column_name Column name.
 * @param string $post_type   Post type.
 */
function vl_ad_bulk_edit_box( $column_name, $post_type ) {
	if ( 'vl_slot' !== $column_name || 'vl_ad' !== $post_type ) {
		return;
	}
	$slots = vl_get_ad_slots();
	$sizes = vl_get_ad_size_presets();
	?>
	<fieldset class="inline-edit-col-right">
		<div class="inline-edit-col">
			<label style="margin-bottom:6px;display:block;">
				<span class="title"><?php esc_html_e( 'Ad Status', 'vl-core' ); ?></span>
				<select name="vl_bulk_ad_enabled">
					<option value=""><?php esc_html_e( '— No Change —', 'vl-core' ); ?></option>
					<option value="1"><?php esc_html_e( 'Enabled', 'vl-core' ); ?></option>
					<option value="0"><?php esc_html_e( 'Disabled', 'vl-core' ); ?></option>
				</select>
			</label>
			<label style="margin-bottom:6px;display:block;">
				<span class="title"><?php esc_html_e( 'Slot tag', 'vl-core' ); ?></span>
				<select name="vl_bulk_ad_slot">
					<option value=""><?php esc_html_e( '— No Change —', 'vl-core' ); ?></option>
					<?php foreach ( $slots as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label . ' (' . $key . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label style="display:block;">
				<span class="title"><?php esc_html_e( 'Ad Size', 'vl-core' ); ?></span>
				<select name="vl_bulk_ad_size">
					<option value=""><?php esc_html_e( '— No Change —', 'vl-core' ); ?></option>
					<?php foreach ( $sizes as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</div>
	</fieldset>
	<?php
}
add_action( 'bulk_edit_custom_box', 'vl_ad_bulk_edit_box', 10, 2 );

/**
 * Save Advertisement fields from Quick Edit and Bulk Edit.
 *
 * @param int $post_id Post ID.
 */
function vl_save_ad_inline_and_bulk( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$slots = array_keys( vl_get_ad_slots() );
	$sizes = array_keys( vl_get_ad_size_presets() );

	// Quick Edit (AJAX inline-save).
	if ( isset( $_POST['action'], $_POST['_inline_edit'] )
		&& 'inline-save' === $_POST['action']
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_inline_edit'] ) ), 'inlineeditnonce' ) ) {
		update_post_meta( $post_id, '_vl_ad_enabled', isset( $_POST['vl_ad_enabled'] ) ? '1' : '0' );
		if ( isset( $_POST['vl_ad_slot'] ) ) {
			$slot = sanitize_key( wp_unslash( $_POST['vl_ad_slot'] ) );
			if ( in_array( $slot, $slots, true ) ) {
				update_post_meta( $post_id, '_vl_ad_slot', $slot );
			}
		}
		if ( isset( $_POST['vl_ad_size'] ) ) {
			$size = sanitize_key( wp_unslash( $_POST['vl_ad_size'] ) );
			if ( in_array( $size, $sizes, true ) ) {
				update_post_meta( $post_id, '_vl_ad_size', $size );
			}
		}
		return;
	}

	// Bulk Edit (GET edit.php?bulk_edit=Update).
	if ( isset( $_REQUEST['bulk_edit'], $_REQUEST['_wpnonce'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'bulk-posts' ) ) {
		if ( isset( $_REQUEST['vl_bulk_ad_enabled'] ) ) {
			$en = sanitize_text_field( wp_unslash( $_REQUEST['vl_bulk_ad_enabled'] ) );
			if ( '0' === $en || '1' === $en ) {
				update_post_meta( $post_id, '_vl_ad_enabled', $en );
			}
		}
		if ( isset( $_REQUEST['vl_bulk_ad_slot'] ) ) {
			$slot = sanitize_key( wp_unslash( $_REQUEST['vl_bulk_ad_slot'] ) );
			if ( in_array( $slot, $slots, true ) ) {
				update_post_meta( $post_id, '_vl_ad_slot', $slot );
			}
		}
		if ( isset( $_REQUEST['vl_bulk_ad_size'] ) ) {
			$size = sanitize_key( wp_unslash( $_REQUEST['vl_bulk_ad_size'] ) );
			if ( in_array( $size, $sizes, true ) ) {
				update_post_meta( $post_id, '_vl_ad_size', $size );
			}
		}
	}
}
add_action( 'save_post_vl_ad', 'vl_save_ad_inline_and_bulk', 20 );

/**
 * Add 1-click Bulk Actions for Advertisements (Enable / Disable).
 *
 * @param array $actions Existing actions.
 * @return array
 */
function vl_ad_bulk_actions( $actions ) {
	$actions['vl_enable_ads']  = __( 'Enable ads', 'vl-core' );
	$actions['vl_disable_ads'] = __( 'Disable ads (hide)', 'vl-core' );
	return $actions;
}
add_filter( 'bulk_actions-edit-vl_ad', 'vl_ad_bulk_actions' );

/**
 * Handle 1-click Bulk Actions for Advertisements.
 *
 * @param string $redirect_to Redirect URL.
 * @param string $doaction    Action key.
 * @param int[]  $post_ids    Post IDs.
 * @return string
 */
function vl_handle_ad_bulk_actions( $redirect_to, $doaction, $post_ids ) {
	if ( ! in_array( $doaction, array( 'vl_enable_ads', 'vl_disable_ads' ), true ) ) {
		return $redirect_to;
	}
	$enable  = ( 'vl_enable_ads' === $doaction ) ? '1' : '0';
	$updated = 0;
	foreach ( (array) $post_ids as $pid ) {
		$pid = absint( $pid );
		if ( $pid && current_user_can( 'edit_post', $pid ) ) {
			update_post_meta( $pid, '_vl_ad_enabled', $enable );
			$updated++;
		}
	}
	return add_query_arg(
		array(
			'vl_ad_vis'   => $enable,
			'vl_ad_count' => $updated,
		),
		$redirect_to
	);
}
add_filter( 'handle_bulk_actions-edit-vl_ad', 'vl_handle_ad_bulk_actions', 10, 3 );

/**
 * Admin notice after Advertisement bulk update.
 */
function vl_ad_bulk_notice() {
	if ( ! isset( $_GET['vl_ad_vis'], $_GET['vl_ad_count'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$count  = absint( $_GET['vl_ad_count'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$enable = '1' === sanitize_text_field( wp_unslash( $_GET['vl_ad_vis'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$msg    = $enable
		/* translators: %d: ad count */
		? sprintf( _n( '%d advertisement enabled.', '%d advertisements enabled.', $count, 'vl-core' ), $count )
		/* translators: %d: ad count */
		: sprintf( _n( '%d advertisement disabled (hidden).', '%d advertisements disabled (hidden).', $count, 'vl-core' ), $count );
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
}
add_action( 'admin_notices', 'vl_ad_bulk_notice' );

/**
 * Output Auto Vignette, H5 Interstitial & H5 Rewarded overlay modal and config in wp_footer.
 */
function vl_render_overlay_ads_modal() {
	if ( ! vl_are_ads_enabled() || vl_is_ad_free_page( 'vignette' ) ) {
		return;
	}

	$overlay_slots = array( 'vignette', 'interstitial', 'rewarded' );
	$items         = array();

	foreach ( $overlay_slots as $slot ) {
		foreach ( vl_get_ads_for_slot( $slot ) as $ad ) {
			$code = trim( (string) get_post_meta( $ad->ID, '_vl_ad_code', true ) );
			if ( ! vl_ad_has_renderable_code( $code ) ) {
				continue;
			}
			$desktop = '1' === (string) get_post_meta( $ad->ID, '_vl_ad_desktop', true );
			$mobile  = '1' === (string) get_post_meta( $ad->ID, '_vl_ad_mobile', true );
			if ( ! $desktop && ! $mobile ) {
				continue;
			}
			$size_attrs = vl_get_ad_size_attrs( $ad->ID, 'vl-overlay-ad' );
			$items[]    = array(
				'id'      => (int) $ad->ID,
				'slot'    => $slot,
				'desktop' => $desktop,
				'mobile'  => $mobile,
				'sized'   => ! empty( $size_attrs['classes'] ),
				'style'   => $size_attrs['style'],
				'hasH5'   => ( false !== stripos( $code, 'adBreak' ) || false !== stripos( $code, 'adConfig' ) ),
				'html'    => vl_sanitize_ad_html( $code ),
			);
		}
	}

	if ( empty( $items ) ) {
		return;
	}

	$settings     = function_exists( 'vl_get_homepage_settings' ) ? vl_get_homepage_settings() : array();
	$display_mode = isset( $settings['overlay_display_mode'] ) && in_array( $settings['overlay_display_mode'], array( 'multi', 'rotate' ), true )
		? $settings['overlay_display_mode']
		: 'multi';
	$max_count    = isset( $settings['overlay_max_count'] ) ? min( 6, max( 1, absint( $settings['overlay_max_count'] ) ) ) : 4;
	$trigger_mode = isset( $settings['overlay_trigger_mode'] ) && in_array( $settings['overlay_trigger_mode'], array( 'click', 'load', 'both' ), true )
		? $settings['overlay_trigger_mode']
		: 'click';
	$close_delay  = isset( $settings['overlay_close_delay'] ) ? min( 15, max( 0, absint( $settings['overlay_close_delay'] ) ) ) : 0;
	$cooldown     = isset( $settings['overlay_cooldown'] ) ? min( 600, max( 0, absint( $settings['overlay_cooldown'] ) ) ) : 0;

	$config = array(
		'displayMode' => $display_mode,
		'maxCount'    => $max_count,
		'triggerMode' => $trigger_mode,
		'closeDelay'  => $close_delay,
		'cooldown'    => $cooldown,
		'items'       => $items,
		'i18n'        => array(
			'continue' => __( 'Continue', 'vl-core' ),
			'wait'     => __( 'Continue in %ds…', 'vl-core' ),
			'reward'   => __( 'Sponsored Reward', 'vl-core' ),
			'ad'       => __( 'Sponsored', 'vl-core' ),
		),
	);
	?>
	<div id="vl-vignette-modal" class="vl-vignette-modal" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Sponsored advertisement', 'vl-core' ); ?>">
		<div class="vl-vignette-modal__backdrop" data-vl-overlay-close></div>
		<div class="vl-vignette-modal__dialog">
			<div class="vl-vignette-modal__head">
				<span class="vl-vignette-modal__eyebrow" data-vl-overlay-eyebrow><?php esc_html_e( 'Advertisement', 'vl-core' ); ?></span>
				<button type="button" class="vl-vignette-modal__close" data-vl-overlay-close aria-label="<?php esc_attr_e( 'Close advertisement', 'vl-core' ); ?>">&times;</button>
			</div>
			<div class="vl-vignette-modal__grid" id="vl-vignette-grid"></div>
			<div class="vl-vignette-modal__foot">
				<button type="button" class="vl-btn vl-btn--primary vl-vignette-modal__continue" data-vl-overlay-continue>
					<?php esc_html_e( 'Continue', 'vl-core' ); ?>
				</button>
			</div>
		</div>
	</div>
	<script>window.vlOverlayAds = <?php echo wp_json_encode( $config ); ?>;</script>
	<?php
}
add_action( 'wp_footer', 'vl_render_overlay_ads_modal', 95 );
