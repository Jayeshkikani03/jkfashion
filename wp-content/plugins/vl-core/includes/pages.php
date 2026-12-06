<?php
/**
 * Site pages, menus, and identity sync.
 *
 * @package VL_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core policy and static info page slugs (always ad-free).
 *
 * @return string[]
 */
function vl_core_policy_slugs() {
	return array(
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
}

/**
 * Shortcode [vl_contact_details] — live contact details from Site Settings.
 *
 * @return string
 */
function vl_contact_details_shortcode() {
	$settings = function_exists( 'vl_get_homepage_settings' ) ? vl_get_homepage_settings() : array();
	$site     = get_bloginfo( 'name' );
	$email    = ! empty( $settings['contact_email'] ) ? trim( (string) $settings['contact_email'] ) : '';
	$phone    = ! empty( $settings['contact_phone'] ) ? trim( (string) $settings['contact_phone'] ) : '';
	$whatsapp = ! empty( $settings['contact_whatsapp'] ) ? preg_replace( '/\D+/', '', (string) $settings['contact_whatsapp'] ) : '';
	$address  = ! empty( $settings['contact_address'] ) ? trim( (string) $settings['contact_address'] ) : '';

	$rows = array();
	if ( $email ) {
		$rows[] = '<li><strong>' . esc_html__( 'Email:', 'vl-core' ) . '</strong> <a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></li>';
	}
	if ( $phone ) {
		$rows[] = '<li><strong>' . esc_html__( 'Phone:', 'vl-core' ) . '</strong> <a href="tel:' . esc_attr( preg_replace( '/\s+/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></li>';
	}
	if ( $whatsapp ) {
		$rows[] = '<li><strong>' . esc_html__( 'WhatsApp:', 'vl-core' ) . '</strong> <a href="' . esc_url( 'https://wa.me/' . $whatsapp ) . '" target="_blank" rel="noopener noreferrer">+' . esc_html( $whatsapp ) . '</a></li>';
	}
	if ( $address ) {
		$rows[] = '<li><strong>' . esc_html__( 'Address:', 'vl-core' ) . '</strong> ' . esc_html( $address ) . '</li>';
	}

	if ( empty( $rows ) ) {
		$contact_url = home_url( '/contact/' );
		return '<p>' . sprintf(
			/* translators: 1: site name, 2: contact url */
			wp_kses_post( __( 'Reach <strong>%1$s</strong> customer support via our <a href="%2$s">Contact Us</a> page (Mon–Sat, 10:00 AM – 7:00 PM).', 'vl-core' ) ),
			esc_html( $site ),
			esc_url( $contact_url )
		) . '</p>';
	}

	return '<ul class="vl-contact-list">' . implode( "\n", $rows ) . '</ul>';
}
add_shortcode( 'vl_contact_details', 'vl_contact_details_shortcode' );

/**
 * Enable excerpt, featured image, and revisions for WordPress Pages.
 */
function vl_enable_page_editor_features() {
	add_post_type_support( 'page', array( 'excerpt', 'thumbnail', 'revisions' ) );
}
add_action( 'init', 'vl_enable_page_editor_features', 20 );

/**
 * Default content and footer groups for core store & policy pages.
 *
 * @return array<string,array{title:string,group:string,content:string}>
 */
function vl_core_pages_content() {
	$site    = get_bloginfo( 'name' );
	$updated = gmdate( 'F j, Y' );
	return array(
		'about'                    => array(
			'title'   => 'About Us',
			'group'   => 'about',
			'content' => "<p><strong>{$site}</strong> is a fashion discovery and shopping destination for curated clothing, festive looks, accessories, and everyday style edits.</p>
<p>We organize products into clear collections with transparent pricing and convenient <strong>Cash on Delivery (COD)</strong> ordering.</p>
<h2>What we offer</h2>
<ul>
<li>Curated fashion collections updated regularly</li>
<li>Clear product pages with galleries and pricing</li>
<li>Simple Cash on Delivery checkout without card friction</li>
<li>Responsive customer support before and after delivery</li>
</ul>
<p>Our goal is a trustworthy, clean shopping experience from discovery to doorstep.</p>",
		),
		'contact'                  => array(
			'title'   => 'Contact Us',
			'group'   => 'about',
			'content' => "<p>Have a question about sizing, delivery, or an existing Cash on Delivery order? Reach out using our live support details below.</p>
<h2>Customer support</h2>
[vl_contact_details]
<p><strong>Support hours:</strong> Monday – Saturday, 10:00 AM – 7:00 PM</p>
<h2>Order help</h2>
<p>Already placed a COD order? Please include your <strong>Order ID</strong>, full name, and phone number so we can assist you faster.</p>",
		),
		'faqs'                     => array(
			'title'   => 'FAQs',
			'group'   => 'about',
			'content' => "<p>Quick answers to the most common questions about ordering on <strong>{$site}</strong>.</p>
<h2>How do I place an order?</h2>
<p>Open any product page, click <strong>Add to cart</strong> or fill in the <strong>Cash on Delivery</strong> form, enter your delivery address, and confirm your order.</p>
<h2>What payment methods are accepted?</h2>
<p>We currently offer <strong>Cash on Delivery (COD)</strong>. You pay in cash or supported doorstep payment when your parcel arrives.</p>
<h2>How long does delivery take?</h2>
<p>Most orders are confirmed within 24 hours and delivered within 3–7 business days depending on your city or postal code.</p>
<h2>Can I return or exchange an item?</h2>
<p>Yes. Please check our <a href=\"" . esc_url( home_url( '/return-and-refund-policy/' ) ) . "\">Return &amp; Refund Policy</a> or contact support within the return window.</p>",
		),
		'shipping-info'            => array(
			'title'   => 'Shipping Info',
			'group'   => 'support',
			'content' => "<p>We ship Cash on Delivery orders across serviceable pin codes with tracking and phone confirmation.</p>
<h2>Processing &amp; dispatch</h2>
<ul>
<li>Orders are verified and packed within 1–2 business days.</li>
<li>Please keep your phone reachable for delivery confirmation calls or SMS updates.</li>
</ul>
<h2>Estimated delivery times</h2>
<table>
<thead><tr><th>Region</th><th>Estimated Delivery</th></tr></thead>
<tbody>
<tr><td>Metro cities</td><td>3 – 5 business days</td></tr>
<tr><td>Rest of country</td><td>5 – 8 business days</td></tr>
</tbody>
</table>
<h2>Shipping support</h2>
[vl_contact_details]",
		),
		'terms-and-conditions'     => array(
			'title'   => 'Terms & Conditions',
			'group'   => 'policies',
			'content' => "<p>Welcome to <strong>{$site}</strong>. By browsing or placing an order on this website, you agree to the terms outlined below.</p>
<h2>Orders &amp; pricing</h2>
<ul>
<li>All prices displayed on product pages are subject to availability at the time of order confirmation.</li>
<li>We reserve the right to verify Cash on Delivery orders by phone or WhatsApp prior to dispatch.</li>
</ul>
<h2>User responsibilities</h2>
<p>You agree to provide accurate delivery contact details (name, active phone number, and complete address) when placing an order.</p>
<h2>Intellectual property</h2>
<p>Site branding, layout, and original descriptions belong to {$site} or respective rights holders.</p>
<h2>Contact</h2>
[vl_contact_details]
<p><em>Last updated: {$updated}</em></p>",
		),
		'privacy-policy'           => array(
			'title'   => 'Privacy Policy',
			'group'   => 'policies',
			'content' => "<p>This Privacy Policy explains how <strong>{$site}</strong> collects, uses, and protects your personal information when you visit our website or place a Cash on Delivery order.</p>
<h2>1. Information we collect</h2>
<ul>
<li><strong>Order details:</strong> Name, phone number, delivery address, city, state, postal code, and optional order notes when placing a COD order.</li>
<li><strong>Device &amp; browsing data:</strong> Standard server logs, IP address, browser type, and essential shopping cart cookies.</li>
</ul>
<h2>2. How we use your information</h2>
<ul>
<li>To confirm, pack, and deliver your Cash on Delivery orders.</li>
<li>To contact you regarding order confirmation, shipping updates, or support requests.</li>
<li>To maintain website security and improve our catalog experience.</li>
</ul>
<h2>3. Cookies &amp; third-party advertising</h2>
<p>Essential cookies keep your shopping cart working across pages. On catalog and shopping pages, third-party partners such as Google AdSense may use cookies or similar technologies to serve and measure ads in accordance with their privacy policies. You can manage cookie preferences in your browser or review our <a href=\"" . esc_url( home_url( '/cookie-policy/' ) ) . "\">Cookie Policy</a>.</p>
<h2>4. Data sharing &amp; payments</h2>
<p>We do not sell your personal information. Delivery details are shared only with courier partners required to fulfill your order. We currently process <strong>Cash on Delivery</strong> orders only and do not collect credit or debit card numbers on this site.</p>
<h2>5. Contact for privacy requests</h2>
[vl_contact_details]
<p><em>Last updated: {$updated}</em></p>",
		),
		'cookie-policy'            => array(
			'title'   => 'Cookie Policy',
			'group'   => 'policies',
			'content' => "<p>This Cookie Policy describes how <strong>{$site}</strong> uses cookies and similar browser storage.</p>
<h2>Essential cookies</h2>
<p>We use a lightweight functional cookie (<code>vl_cart</code>) to remember items you add to your shopping cart before checkout.</p>
<h2>Advertising &amp; analytics cookies</h2>
<p>On supported shopping pages, advertising partners (such as Google AdSense) may set cookies to prevent repetitive ads, measure performance, or personalize content where permitted by law.</p>
<h2>Managing cookies</h2>
<p>You can clear or disable cookies anytime from your browser settings. Note that blocking essential cookies may prevent the shopping cart from saving items.</p>
<p><em>Last updated: {$updated}</em></p>",
		),
		'return-and-refund-policy' => array(
			'title'   => 'Return & Refund Policy',
			'group'   => 'policies',
			'content' => "<p>We want you to shop with confidence at <strong>{$site}</strong>.</p>
<h2>Eligibility for returns</h2>
<ul>
<li>Damaged, defective, or incorrect items may be requested for return or replacement within 7 days of delivery.</li>
<li>Items must be unused, unwashed, and in original packaging with tags intact.</li>
</ul>
<h2>How to request a return</h2>
<p>Reach out to our support team with your Order ID and product photos:</p>
[vl_contact_details]
<h2>COD refunds</h2>
<p>For Cash on Delivery orders, approved refunds are issued via bank transfer / UPI or store replacement after the returned item passes inspection.</p>
<p><em>Last updated: {$updated}</em></p>",
		),
		'disclosure-policy'        => array(
			'title'   => 'Disclosure Policy',
			'group'   => 'policies',
			'content' => "<p><strong>{$site}</strong> is committed to transparency with our visitors.</p>
<h2>Sponsored placements &amp; advertising</h2>
<p>Certain pages on this website display clearly labeled advertisements or sponsored product placements (such as Google AdSense or partner banners). Policy and legal pages remain ad-free.</p>
<h2>Product listings &amp; pricing</h2>
<p>Prices, offers, and product availability are maintained regularly and may change without prior notice.</p>
<p><em>Last updated: {$updated}</em></p>",
		),
		'disclaimer'               => array(
			'title'   => 'Disclaimer',
			'group'   => 'policies',
			'content' => "<p>The information, product descriptions, and fashion guides on <strong>{$site}</strong> are provided for general shopping and informational purposes.</p>
<h2>Product appearance</h2>
<p>Actual product colors or textures may vary slightly due to screen calibration and studio lighting.</p>
<h2>External links</h2>
<p>Any external links or third-party advertisements appearing on shopping pages are governed by their respective websites' terms and privacy practices.</p>
<p><em>Last updated: {$updated}</em></p>",
		),
	);
}

/**
 * Ensure core store & policy pages exist and return IDs (preserves existing edited content).
 *
 * @param bool $force_content Force rewrite content.
 * @return array
 */
function vl_ensure_core_pages( $force_content = false ) {
	$defs = vl_core_pages_content();
	$ids  = array();

	foreach ( $defs as $slug => $def ) {
		$page = get_page_by_path( $slug );
		if ( ! $page ) {
			$legacy = array(
				'about'   => array( 'about-us' ),
				'contact' => array( 'contact-us' ),
			);
			if ( isset( $legacy[ $slug ] ) ) {
				foreach ( $legacy[ $slug ] as $old_slug ) {
					$old = get_page_by_path( $old_slug );
					if ( $old ) {
						wp_update_post(
							array(
								'ID'          => $old->ID,
								'post_name'   => $slug,
								'post_status' => 'publish',
							)
						);
						$page = get_post( $old->ID );
						break;
					}
				}
			}
		}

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
			}
			continue;
		}

		$ids[ $slug ] = (int) $page->ID;
		$update       = array( 'ID' => $page->ID );
		$is_wp_draft  = ( 'privacy-policy' === $slug && 'draft' === $page->post_status && ( false !== stripos( $page->post_content, 'Suggested text:' ) || false !== stripos( $page->post_content, 'Who we are' ) ) );
		if ( $force_content || $is_wp_draft || '' === trim( wp_strip_all_tags( $page->post_content ) ) ) {
			$update['post_content'] = $def['content'];
			$update['post_title']   = $def['title'];
			if ( 'publish' !== $page->post_status ) {
				$update['post_status'] = 'publish';
			}
		}
		if ( $page->post_name !== $slug ) {
			$update['post_name'] = $slug;
		}
		if ( count( $update ) > 1 ) {
			wp_update_post( $update );
		}
	}

	update_option( 'wp_page_for_privacy_policy', isset( $ids['privacy-policy'] ) ? $ids['privacy-policy'] : 0 );

	foreach ( $ids as $slug => $pid ) {
		if ( ! metadata_exists( 'post', $pid, '_vl_show_in_footer' ) ) {
			update_post_meta( $pid, '_vl_show_in_footer', '1' );
		}
		if ( ! metadata_exists( 'post', $pid, '_vl_show_in_header' ) ) {
			update_post_meta( $pid, '_vl_show_in_header', '0' );
		}
		if ( ! metadata_exists( 'post', $pid, '_vl_footer_group' ) ) {
			$group = isset( $defs[ $slug ]['group'] ) ? $defs[ $slug ]['group'] : 'policies';
			update_post_meta( $pid, '_vl_footer_group', $group );
		}
		if ( ! metadata_exists( 'post', $pid, '_vl_page_show_ads' ) ) {
			update_post_meta( $pid, '_vl_page_show_ads', '0' );
		}
	}

	update_option( 'vl_core_pages_seeded_v3', 1 );
	update_option( 'vl_core_pages_seeded_v2', 1 );
	return $ids;
}

/**
 * One-time seed for new policy/info pages on existing installs.
 */
function vl_maybe_seed_core_pages() {
	if ( get_option( 'vl_core_pages_seeded_v3' ) ) {
		return;
	}
	vl_ensure_core_pages( false );
}
add_action( 'init', 'vl_maybe_seed_core_pages', 25 );

/**
 * Get pages assigned to a footer group (about | support | policies).
 *
 * @param string $group Group key.
 * @return WP_Post[]
 */
function vl_get_footer_group_pages( $group ) {
	$group = in_array( $group, array( 'about', 'support', 'policies' ), true ) ? $group : 'about';
	$q     = new WP_Query(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'   => '_vl_show_in_footer',
					'value' => '1',
				),
				array(
					'key'   => '_vl_footer_group',
					'value' => $group,
				),
			),
		)
	);
	return $q->posts;
}

/**
 * Pages marked for header menu.
 *
 * @return WP_Post[]
 */
function vl_get_menu_pages( $placement = 'footer' ) {
	$key = 'footer' === $placement ? '_vl_show_in_footer' : '_vl_show_in_header';
	$q   = new WP_Query(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'meta_key'       => $key,
			'meta_value'     => '1',
		)
	);
	return $q->posts;
}

/**
 * Page menu placement metabox.
 */
function vl_page_menu_metabox() {
	add_meta_box(
		'vl_page_menu_box',
		__( 'Page Display, Menu & Ad Settings', 'vl-core' ),
		'vl_render_page_menu_metabox',
		'page',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes', 'vl_page_menu_metabox' );

/**
 * Render page display, menu & ad settings metabox.
 *
 * @param WP_Post $post Post.
 */
function vl_render_page_menu_metabox( $post ) {
	wp_nonce_field( 'vl_save_page_menu', 'vl_page_menu_nonce' );
	$footer      = get_post_meta( $post->ID, '_vl_show_in_footer', true );
	$header      = get_post_meta( $post->ID, '_vl_show_in_header', true );
	$group       = get_post_meta( $post->ID, '_vl_footer_group', true );
	$subtitle    = get_post_meta( $post->ID, '_vl_page_subtitle', true );
	$width       = get_post_meta( $post->ID, '_vl_page_width', true );
	$hide_title  = get_post_meta( $post->ID, '_vl_page_hide_title', true );
	$hide_crumbs = get_post_meta( $post->ID, '_vl_page_hide_breadcrumbs', true );
	$show_ads    = get_post_meta( $post->ID, '_vl_page_show_ads', true );

	if ( '' === $footer && 'auto-draft' === $post->post_status ) {
		$footer = '1';
	}
	if ( ! in_array( $group, array( 'about', 'support', 'policies' ), true ) ) {
		$group = 'about';
	}
	if ( ! in_array( $width, array( 'standard', 'wide', 'full' ), true ) ) {
		$width = 'standard';
	}

	$is_shop_flow = function_exists( 'vl_is_shop_flow_page' ) && vl_is_shop_flow_page( $post );
	$is_locked    = ( (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $post->ID )
		|| in_array( $post->post_name, vl_core_policy_slugs(), true );
	if ( $is_shop_flow && '' === $show_ads ) {
		$show_ads = '1';
	}
	?>
	<p class="description"><?php esc_html_e( 'Control menus, page layout, and advertisements for this page.', 'vl-core' ); ?></p>
	<p>
		<label>
			<input type="checkbox" name="vl_show_in_footer" value="1" <?php checked( $footer, '1' ); ?>>
			<strong><?php esc_html_e( 'Show in Footer', 'vl-core' ); ?></strong>
		</label><br>
		<label>
			<input type="checkbox" name="vl_show_in_header" value="1" <?php checked( $header, '1' ); ?>>
			<strong><?php esc_html_e( 'Show in Header menu', 'vl-core' ); ?></strong>
		</label>
	</p>
	<p>
		<label for="vl_footer_group"><strong><?php esc_html_e( 'Footer column group', 'vl-core' ); ?></strong></label><br>
		<select class="widefat" id="vl_footer_group" name="vl_footer_group">
			<option value="about" <?php selected( $group, 'about' ); ?>><?php esc_html_e( 'About', 'vl-core' ); ?></option>
			<option value="support" <?php selected( $group, 'support' ); ?>><?php esc_html_e( 'Support', 'vl-core' ); ?></option>
			<option value="policies" <?php selected( $group, 'policies' ); ?>><?php esc_html_e( 'Policies', 'vl-core' ); ?></option>
		</select>
	</p>
	<hr>
	<p>
		<label for="vl_page_subtitle"><strong><?php esc_html_e( 'Subtitle / intro line (optional)', 'vl-core' ); ?></strong></label><br>
		<input type="text" class="widefat" id="vl_page_subtitle" name="vl_page_subtitle" value="<?php echo esc_attr( $subtitle ); ?>" placeholder="<?php esc_attr_e( 'Short line under page title', 'vl-core' ); ?>">
	</p>
	<p>
		<label for="vl_page_width"><strong><?php esc_html_e( 'Content width', 'vl-core' ); ?></strong></label><br>
		<select class="widefat" id="vl_page_width" name="vl_page_width">
			<option value="standard" <?php selected( $width, 'standard' ); ?>><?php esc_html_e( 'Standard (760px — reading/policies)', 'vl-core' ); ?></option>
			<option value="wide" <?php selected( $width, 'wide' ); ?>><?php esc_html_e( 'Wide (1040px)', 'vl-core' ); ?></option>
			<option value="full" <?php selected( $width, 'full' ); ?>><?php esc_html_e( 'Full container (1240px)', 'vl-core' ); ?></option>
		</select>
	</p>
	<p>
		<label><input type="checkbox" name="vl_page_hide_title" value="1" <?php checked( $hide_title, '1' ); ?>> <?php esc_html_e( 'Hide page title', 'vl-core' ); ?></label><br>
		<label><input type="checkbox" name="vl_page_hide_breadcrumbs" value="1" <?php checked( $hide_crumbs, '1' ); ?>> <?php esc_html_e( 'Hide breadcrumbs', 'vl-core' ); ?></label>
	</p>
	<hr>
	<p>
		<?php if ( $is_locked ) : ?>
			<input type="hidden" name="vl_page_show_ads" value="0">
			<label><input type="checkbox" disabled> <strong><?php esc_html_e( 'Show advertisements on this page', 'vl-core' ); ?></strong></label>
			<span class="description" style="display:block;margin-top:4px;"><?php esc_html_e( 'Ads are locked OFF on Privacy Policy and core policy/support pages.', 'vl-core' ); ?></span>
		<?php else : ?>
			<label>
				<input type="checkbox" name="vl_page_show_ads" value="1" <?php checked( $show_ads, '1' ); ?>>
				<strong><?php esc_html_e( 'Show advertisements on this page', 'vl-core' ); ?></strong>
			</label>
			<span class="description" style="display:block;margin-top:4px;">
				<?php
				echo esc_html(
					$is_shop_flow
						? __( 'Enabled by default for Cart, Checkout & Thanks pages.', 'vl-core' )
						: __( 'Off by default on static pages (keeps informational pages ad-free).', 'vl-core' )
				);
				?>
			</span>
		<?php endif; ?>
	</p>
	<?php
}

/**
 * Save page display, menu & ad settings and refresh menus.
 *
 * @param int $post_id Post ID.
 */
function vl_save_page_menu_meta( $post_id ) {
	if ( ! isset( $_POST['vl_page_menu_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vl_page_menu_nonce'] ) ), 'vl_save_page_menu' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( 'page' !== get_post_type( $post_id ) || ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, '_vl_show_in_footer', isset( $_POST['vl_show_in_footer'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_vl_show_in_header', isset( $_POST['vl_show_in_header'] ) ? '1' : '0' );

	$group = isset( $_POST['vl_footer_group'] ) ? sanitize_key( wp_unslash( $_POST['vl_footer_group'] ) ) : 'about';
	if ( ! in_array( $group, array( 'about', 'support', 'policies' ), true ) ) {
		$group = 'about';
	}
	update_post_meta( $post_id, '_vl_footer_group', $group );

	$subtitle = isset( $_POST['vl_page_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['vl_page_subtitle'] ) ) : '';
	update_post_meta( $post_id, '_vl_page_subtitle', $subtitle );

	$width = isset( $_POST['vl_page_width'] ) ? sanitize_key( wp_unslash( $_POST['vl_page_width'] ) ) : 'standard';
	if ( ! in_array( $width, array( 'standard', 'wide', 'full' ), true ) ) {
		$width = 'standard';
	}
	update_post_meta( $post_id, '_vl_page_width', $width );

	update_post_meta( $post_id, '_vl_page_hide_title', isset( $_POST['vl_page_hide_title'] ) ? '1' : '0' );
	update_post_meta( $post_id, '_vl_page_hide_breadcrumbs', isset( $_POST['vl_page_hide_breadcrumbs'] ) ? '1' : '0' );

	$post_obj  = get_post( $post_id );
	$is_locked = ( (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $post_id )
		|| ( $post_obj && in_array( $post_obj->post_name, vl_core_policy_slugs(), true ) );
	$show_ads  = ( ! $is_locked && isset( $_POST['vl_page_show_ads'] ) && '1' === (string) wp_unslash( $_POST['vl_page_show_ads'] ) ) ? '1' : '0';
	update_post_meta( $post_id, '_vl_page_show_ads', $show_ads );
	update_post_meta( $post_id, '_vl_page_disable_ads', '1' === $show_ads ? '0' : '1' );

	// Rebuild menus after page save.
	delete_option( 'vl_menus_synced_v8' );
}
add_action( 'save_post_page', 'vl_save_page_menu_meta' );

/**
 * Add Menu and Ads columns to WP Admin Pages list table.
 *
 * @param array $columns Columns.
 * @return array
 */
function vl_page_list_columns( $columns ) {
	$columns['vl_page_menu'] = __( 'Menu', 'vl-core' );
	$columns['vl_page_ads']  = __( 'Ads', 'vl-core' );
	return $columns;
}
add_filter( 'manage_page_posts_columns', 'vl_page_list_columns' );

/**
 * Render Menu and Ads columns on Pages list table.
 *
 * @param string $column  Column key.
 * @param int    $post_id Page ID.
 */
function vl_page_list_column_content( $column, $post_id ) {
	if ( 'vl_page_menu' === $column ) {
		$parts = array();
		if ( '1' === (string) get_post_meta( $post_id, '_vl_show_in_header', true ) ) {
			$parts[] = __( 'Header', 'vl-core' );
		}
		if ( '1' === (string) get_post_meta( $post_id, '_vl_show_in_footer', true ) ) {
			$group   = (string) get_post_meta( $post_id, '_vl_footer_group', true );
			$parts[] = $group ? sprintf( __( 'Footer (%s)', 'vl-core' ), ucfirst( $group ) ) : __( 'Footer', 'vl-core' );
		}
		echo esc_html( $parts ? implode( ', ', $parts ) : __( 'Hidden', 'vl-core' ) );
	}
	if ( 'vl_page_ads' === $column ) {
		$post_obj     = get_post( $post_id );
		$is_shop_flow = function_exists( 'vl_is_shop_flow_page' ) && vl_is_shop_flow_page( $post_obj );
		$is_locked    = ( (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $post_id )
			|| ( $post_obj && in_array( $post_obj->post_name, vl_core_policy_slugs(), true ) );
		if ( $is_locked ) {
			echo esc_html__( 'Ad-free (Policy)', 'vl-core' );
		} elseif ( $is_shop_flow ) {
			$disabled = '1' === (string) get_post_meta( $post_id, '_vl_page_disable_ads', true );
			echo esc_html( $disabled ? __( 'Off', 'vl-core' ) : __( 'On (Shop)', 'vl-core' ) );
		} else {
			$on = '1' === (string) get_post_meta( $post_id, '_vl_page_show_ads', true );
			echo esc_html( $on ? __( 'On', 'vl-core' ) : __( 'Ad-free', 'vl-core' ) );
		}
	}
}
add_action( 'manage_page_posts_custom_column', 'vl_page_list_column_content', 10, 2 );

/**
 * Rebuild primary + footer menus with Home, dynamic categories, and pages.
 */
function vl_sync_site_menus() {
	$page_ids = vl_ensure_core_pages( false );

	$primary_name = 'VL Primary';
	$footer_name  = 'VL Footer';

	$primary = wp_get_nav_menu_object( $primary_name );
	$footer  = wp_get_nav_menu_object( $footer_name );

	$primary_id = $primary ? (int) $primary->term_id : (int) wp_create_nav_menu( $primary_name );
	$footer_id  = $footer ? (int) $footer->term_id : (int) wp_create_nav_menu( $footer_name );

	foreach ( array( $primary_id, $footer_id ) as $menu_id ) {
		$items = wp_get_nav_menu_items( $menu_id );
		if ( $items ) {
			foreach ( $items as $item ) {
				wp_delete_post( $item->ID, true );
			}
		}
	}

	// Primary: Home + Shop + all product categories (top ones visible, extras under More).
	$pos = 1;
	wp_update_nav_menu_item(
		$primary_id,
		0,
		array(
			'menu-item-title'    => __( 'Home', 'vl-core' ),
			'menu-item-url'      => home_url( '/' ),
			'menu-item-status'   => 'publish',
			'menu-item-type'     => 'custom',
			'menu-item-position' => $pos++,
			'menu-item-classes'  => 'vl-menu-home',
		)
	);

	$shop_url = get_post_type_archive_link( 'fashion_product' );
	if ( $shop_url ) {
		wp_update_nav_menu_item(
			$primary_id,
			0,
			array(
				'menu-item-title'    => __( 'Shop', 'vl-core' ),
				'menu-item-url'      => $shop_url,
				'menu-item-status'   => 'publish',
				'menu-item-type'     => 'custom',
				'menu-item-position' => $pos++,
			)
		);
	}

	$menu_cats = function_exists( 'vl_get_header_menu_categories' )
		? vl_get_header_menu_categories()
		: array( 'top' => array(), 'more' => array() );

	foreach ( $menu_cats['top'] as $term ) {
		wp_update_nav_menu_item(
			$primary_id,
			0,
			array(
				'menu-item-title'     => $term->name,
				'menu-item-object'    => 'product_category',
				'menu-item-object-id' => $term->term_id,
				'menu-item-type'      => 'taxonomy',
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $pos++,
			)
		);
	}

	if ( ! empty( $menu_cats['more'] ) ) {
		$more_parent = wp_update_nav_menu_item(
			$primary_id,
			0,
			array(
				'menu-item-title'    => __( 'More', 'vl-core' ),
				'menu-item-url'      => '#',
				'menu-item-status'   => 'publish',
				'menu-item-type'     => 'custom',
				'menu-item-position' => $pos++,
				'menu-item-classes'  => 'vl-menu-more',
			)
		);
		if ( ! is_wp_error( $more_parent ) && $more_parent ) {
			foreach ( $menu_cats['more'] as $term ) {
				wp_update_nav_menu_item(
					$primary_id,
					0,
					array(
						'menu-item-title'     => $term->name,
						'menu-item-object'    => 'product_category',
						'menu-item-object-id' => $term->term_id,
						'menu-item-type'      => 'taxonomy',
						'menu-item-status'    => 'publish',
						'menu-item-parent-id' => (int) $more_parent,
						'menu-item-position'  => $pos++,
					)
				);
			}
		}
	}

	foreach ( vl_get_menu_pages( 'header' ) as $page ) {
		wp_update_nav_menu_item(
			$primary_id,
			0,
			array(
				'menu-item-title'     => get_the_title( $page ),
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page->ID,
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $pos++,
			)
		);
	}

	// Footer: Guides archive + pages marked for footer (About/Contact/Privacy by default).
	$fpos = 1;
	$guides_url = get_post_type_archive_link( 'fashion_article' );
	if ( $guides_url ) {
		wp_update_nav_menu_item(
			$footer_id,
			0,
			array(
				'menu-item-title'    => __( 'Blogs / Guides', 'vl-core' ),
				'menu-item-url'      => $guides_url,
				'menu-item-status'   => 'publish',
				'menu-item-type'     => 'custom',
				'menu-item-position' => $fpos++,
			)
		);
	}

	$footer_pages = vl_get_menu_pages( 'footer' );

	// Fallback if none flagged yet.
	if ( empty( $footer_pages ) ) {
		foreach ( array( 'about', 'contact', 'privacy-policy' ) as $slug ) {
			if ( empty( $page_ids[ $slug ] ) ) {
				continue;
			}
			$p = get_post( $page_ids[ $slug ] );
			if ( $p ) {
				$footer_pages[] = $p;
			}
		}
	}

	foreach ( $footer_pages as $page ) {
		wp_update_nav_menu_item(
			$footer_id,
			0,
			array(
				'menu-item-title'     => get_the_title( $page ),
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page->ID,
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $fpos++,
			)
		);
	}

	$locations            = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $primary_id;
	$locations['footer']  = $footer_id;
	set_theme_mod( 'nav_menu_locations', $locations );

	update_option( 'vl_menus_synced_v8', 1 );
	update_option( 'vl_menus_synced_v7', 1 );
	update_option( 'vl_menus_synced_v6', 1 );
	update_option( 'vl_menus_synced_v5', 1 );
}

/**
 * Split all product categories into top-level + More dropdown.
 * Priority slugs stay visible first; every other category goes under More.
 *
 * @return array{top: WP_Term[], more: WP_Term[]}
 */
function vl_get_header_menu_categories() {
	$priority_slugs = array(
		'new-arrivals',
		'fashion',
		'trending-fashion',
		'luxury-collection',
		'sale-and-offers',
		'womens-fashion',
		'mens-fashion',
		'festival-fashion',
		'best-slides',
		'jewelry-and-accessories',
	);

	$all = get_terms(
		array(
			'taxonomy'   => 'product_category',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $all ) || empty( $all ) ) {
		return array(
			'top'  => array(),
			'more' => array(),
		);
	}

	$by_slug = array();
	foreach ( $all as $term ) {
		if ( '1' === (string) get_term_meta( $term->term_id, '_vl_hide_from_menu', true ) ) {
			continue;
		}
		$by_slug[ $term->slug ] = $term;
	}

	$top     = array();
	$used_ids = array();
	foreach ( $priority_slugs as $slug ) {
		if ( empty( $by_slug[ $slug ] ) ) {
			continue;
		}
		$top[] = $by_slug[ $slug ];
		$used_ids[ (int) $by_slug[ $slug ]->term_id ] = true;
	}

	// Keep header tidy: max 6 top-level category links; rest under More.
	$max_top = 6;
	$more    = array();
	foreach ( $by_slug as $term ) {
		$id = (int) $term->term_id;
		if ( isset( $used_ids[ $id ] ) ) {
			continue;
		}
		if ( count( $top ) < $max_top ) {
			$top[] = $term;
			$used_ids[ $id ] = true;
		} else {
			$more[] = $term;
		}
	}

	// If priority alone exceeded max, move overflow into More.
	if ( count( $top ) > $max_top ) {
		$overflow = array_slice( $top, $max_top );
		$top      = array_slice( $top, 0, $max_top );
		$more     = array_merge( $overflow, $more );
	}

	return array(
		'top'  => $top,
		'more' => $more,
	);
}

/**
 * Auto sync menus once / when categories change.
 */
function vl_maybe_sync_menus() {
	if ( ! get_option( 'vl_menus_synced_v8' ) ) {
		vl_sync_site_menus();
	}
}
add_action( 'init', 'vl_maybe_sync_menus', 40 );

/**
 * When a product category is added/edited/deleted, refresh menus.
 */
function vl_resync_menus_on_term_change( $term_id, $tt_id = 0, $taxonomy = '' ) {
	if ( 'product_category' !== $taxonomy ) {
		return;
	}
	delete_option( 'vl_menus_synced_v8' );
}
add_action( 'created_product_category', 'vl_resync_menus_on_term_change', 10, 3 );
add_action( 'edited_product_category', 'vl_resync_menus_on_term_change', 10, 3 );
add_action( 'delete_product_category', 'vl_resync_menus_on_term_change', 10, 3 );

/**
 * On next request after category change, sync.
 */
function vl_sync_after_term_flag() {
	if ( ! get_option( 'vl_menus_synced_v8' ) ) {
		vl_sync_site_menus();
	}
}
add_action( 'init', 'vl_sync_after_term_flag', 41 );

/**
 * Admin button to rebuild menus.
 */
function vl_handle_resync_menus() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Unauthorized', 'vl-core' ) );
	}
	check_admin_referer( 'vl_resync_menus', 'vl_resync_menus_nonce' );
	vl_sync_site_menus();
	wp_safe_redirect( admin_url( 'admin.php?page=vl-settings-menus&menus=1' ) );
	exit;
}
add_action( 'admin_post_vl_resync_menus', 'vl_handle_resync_menus' );

/**
 * Only mark Home as current on the real homepage.
 *
 * @param array    $classes Classes.
 * @param WP_Post  $item Menu item.
 * @return array
 */
function vl_fix_home_menu_class( $classes, $item ) {
	$is_home_item = in_array( 'vl-menu-home', (array) $item->classes, true )
		|| ( 'custom' === $item->type && untrailingslashit( (string) $item->url ) === untrailingslashit( home_url( '/' ) ) );

	if ( $is_home_item ) {
		$classes = array_diff( $classes, array( 'current-menu-item', 'current_page_item', 'current_page_parent', 'current-menu-ancestor' ) );
		if ( is_front_page() ) {
			$classes[] = 'current-menu-item';
		}
	}

	return array_values( array_unique( $classes ) );
}
add_filter( 'nav_menu_css_class', 'vl_fix_home_menu_class', 10, 2 );

/**
 * Add "Hide from navigation menus" checkbox on Add Product Category screen.
 */
function vl_category_add_visibility_field() {
	wp_nonce_field( 'vl_save_category_visibility', 'vl_category_visibility_nonce' );
	?>
	<div class="form-field term-vl-hide-wrap">
		<label for="vl_hide_from_menu">
			<input type="checkbox" name="vl_hide_from_menu" id="vl_hide_from_menu" value="1">
			<?php esc_html_e( 'Hide from header & sidebar menus', 'vl-core' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'Category stays accessible via its direct URL (/collection/slug/), but will not appear in navigation menus.', 'vl-core' ); ?></p>
	</div>
	<?php
}
add_action( 'product_category_add_form_fields', 'vl_category_add_visibility_field' );

/**
 * Add "Hide from navigation menus" checkbox on Edit Product Category screen.
 *
 * @param WP_Term $term Term object.
 */
function vl_category_edit_visibility_field( $term ) {
	wp_nonce_field( 'vl_save_category_visibility', 'vl_category_visibility_nonce' );
	$hidden = get_term_meta( $term->term_id, '_vl_hide_from_menu', true );
	?>
	<tr class="form-field term-vl-hide-wrap">
		<th scope="row"><label for="vl_hide_from_menu"><?php esc_html_e( 'Menu Visibility', 'vl-core' ); ?></label></th>
		<td>
			<label>
				<input type="checkbox" name="vl_hide_from_menu" id="vl_hide_from_menu" value="1" <?php checked( $hidden, '1' ); ?>>
				<?php esc_html_e( 'Hide from header & sidebar menus (Direct URL still works)', 'vl-core' ); ?>
			</label>
			<p class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: category slug */
						__( 'If checked, visitors can open /collection/%s/ directly, but it will be hidden from menus.', 'vl-core' ),
						$term->slug
					)
				);
				?>
			</p>
		</td>
	</tr>
	<?php
}
add_action( 'product_category_edit_form_fields', 'vl_category_edit_visibility_field' );

/**
 * Save category menu visibility and trigger menu rebuild.
 *
 * @param int $term_id Term ID.
 */
function vl_save_category_visibility( $term_id ) {
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	$valid_form = isset( $_POST['vl_category_visibility_nonce'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vl_category_visibility_nonce'] ) ), 'vl_save_category_visibility' );

	$valid_quick = isset( $_POST['action'], $_POST['_inline_edit'] )
		&& 'inline-save-tax' === $_POST['action']
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_inline_edit'] ) ), 'taxinlineeditnonce' );

	if ( ! $valid_form && ! $valid_quick ) {
		return;
	}

	$hide = isset( $_POST['vl_hide_from_menu'] ) ? '1' : '0';
	update_term_meta( $term_id, '_vl_hide_from_menu', $hide );
	delete_option( 'vl_menus_synced_v8' );
}
add_action( 'created_product_category', 'vl_save_category_visibility', 5 );
add_action( 'edited_product_category', 'vl_save_category_visibility', 5 );

/**
 * Add Menu Visibility column to Product Categories table.
 *
 * @param array $columns Columns.
 * @return array
 */
function vl_category_visibility_column( $columns ) {
	$columns['vl_menu_vis'] = __( 'Menu', 'vl-core' );
	return $columns;
}
add_filter( 'manage_edit-product_category_columns', 'vl_category_visibility_column' );

/**
 * Render Menu Visibility column for Product Categories.
 *
 * @param string $content     Cell content.
 * @param string $column_name Column name.
 * @param int    $term_id     Term ID.
 * @return string
 */
function vl_category_visibility_column_content( $content, $column_name, $term_id ) {
	if ( 'vl_menu_vis' === $column_name ) {
		$hidden = '1' === (string) get_term_meta( $term_id, '_vl_hide_from_menu', true );
		$label  = $hidden ? __( 'Hidden (URL only)', 'vl-core' ) : __( 'In menu', 'vl-core' );
		return '<span class="vl-cat-vis-val" data-hidden="' . ( $hidden ? '1' : '0' ) . '">' . esc_html( $label ) . '</span>';
	}
	return $content;
}
add_filter( 'manage_product_category_custom_column', 'vl_category_visibility_column_content', 10, 3 );

/**
 * Render Quick Edit checkbox for Product Category menu visibility.
 *
 * @param string $column_name Column name.
 * @param string $screen      Screen name.
 * @param string $taxonomy    Taxonomy slug.
 */
function vl_category_quick_edit_box( $column_name, $screen, $taxonomy = '' ) {
	if ( 'vl_menu_vis' !== $column_name || 'product_category' !== $taxonomy ) {
		return;
	}
	?>
	<fieldset>
		<div class="inline-edit-col">
			<label class="alignleft">
				<input type="checkbox" name="vl_hide_from_menu" value="1">
				<span class="checkbox-title"><?php esc_html_e( 'Hide from header & sidebar menus (URL still works)', 'vl-core' ); ?></span>
			</label>
		</div>
	</fieldset>
	<?php
}
add_action( 'quick_edit_custom_box', 'vl_category_quick_edit_box', 10, 3 );

/**
 * Add Bulk Actions for Product Category menu visibility.
 *
 * @param array $actions Existing actions.
 * @return array
 */
function vl_category_bulk_actions( $actions ) {
	$actions['vl_hide_menu'] = __( 'Hide from menu (URL only)', 'vl-core' );
	$actions['vl_show_menu'] = __( 'Show in menu', 'vl-core' );
	return $actions;
}
add_filter( 'bulk_actions-edit-product_category', 'vl_category_bulk_actions' );

/**
 * Handle Bulk Actions for Product Category menu visibility.
 *
 * @param string $redirect_to Redirect URL.
 * @param string $doaction    Action name.
 * @param int[]  $term_ids    Selected term IDs.
 * @return string
 */
function vl_handle_category_bulk_actions( $redirect_to, $doaction, $term_ids ) {
	if ( ! in_array( $doaction, array( 'vl_hide_menu', 'vl_show_menu' ), true ) ) {
		return $redirect_to;
	}
	if ( ! current_user_can( 'manage_categories' ) ) {
		return $redirect_to;
	}

	$hide    = ( 'vl_hide_menu' === $doaction ) ? '1' : '0';
	$updated = 0;
	foreach ( (array) $term_ids as $tid ) {
		$tid = absint( $tid );
		if ( $tid ) {
			update_term_meta( $tid, '_vl_hide_from_menu', $hide );
			$updated++;
		}
	}

	if ( $updated > 0 ) {
		delete_option( 'vl_menus_synced_v8' );
		if ( function_exists( 'vl_sync_site_menus' ) ) {
			vl_sync_site_menus();
		}
	}

	return add_query_arg(
		array(
			'vl_cat_vis'   => $hide,
			'vl_cat_count' => $updated,
		),
		$redirect_to
	);
}
add_filter( 'handle_bulk_actions-edit-product_category', 'vl_handle_category_bulk_actions', 10, 3 );

/**
 * Admin notice after category bulk visibility update.
 */
function vl_category_bulk_notice() {
	if ( ! isset( $_GET['vl_cat_vis'], $_GET['vl_cat_count'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$count = absint( $_GET['vl_cat_count'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$hide  = '1' === sanitize_text_field( wp_unslash( $_GET['vl_cat_vis'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$msg   = $hide
		/* translators: %d: category count */
		? sprintf( _n( '%d category hidden from menus (direct URL still works).', '%d categories hidden from menus (direct URLs still work).', $count, 'vl-core' ), $count )
		/* translators: %d: category count */
		: sprintf( _n( '%d category restored to menus.', '%d categories restored to menus.', $count, 'vl-core' ), $count );
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
}
add_action( 'admin_notices', 'vl_category_bulk_notice' );
