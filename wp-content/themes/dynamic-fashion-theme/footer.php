<?php
/**
 * Footer template.
 *
 * @package Dynamic_Fashion_Theme
 */

$settings = function_exists( 'vl_get_homepage_settings' ) ? vl_get_homepage_settings() : array();
$about    = ! empty( $settings['footer_about'] ) ? $settings['footer_about'] : __( 'Premium fashion discovery for curated clothing and trending styles.', 'dynamic-fashion' );
$support  = ! empty( $settings['footer_support'] ) ? $settings['footer_support'] : __( 'Need help? Visit the Contact page.', 'dynamic-fashion' );
$phone    = ! empty( $settings['contact_phone'] ) ? trim( (string) $settings['contact_phone'] ) : '';
$email    = ! empty( $settings['contact_email'] ) ? trim( (string) $settings['contact_email'] ) : '';
$whatsapp = ! empty( $settings['contact_whatsapp'] ) ? preg_replace( '/\D+/', '', (string) $settings['contact_whatsapp'] ) : '';
$address  = ! empty( $settings['contact_address'] ) ? trim( (string) $settings['contact_address'] ) : '';
$copy     = ! empty( $settings['footer_copyright'] ) ? $settings['footer_copyright'] : ( '© ' . gmdate( 'Y' ) . ' ' . get_bloginfo( 'name' ) );
$about_pages   = function_exists( 'vl_get_footer_group_pages' ) ? vl_get_footer_group_pages( 'about' ) : array();
$support_pages = function_exists( 'vl_get_footer_group_pages' ) ? vl_get_footer_group_pages( 'support' ) : array();
$policy_pages  = function_exists( 'vl_get_footer_group_pages' ) ? vl_get_footer_group_pages( 'policies' ) : array();
$guides_url    = get_post_type_archive_link( 'fashion_article' );
$privacy_url   = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
?>
</main>

<?php
if ( ! is_page( 'checkout' ) ) {
	dft_render_ad( 'before_footer' );
}
?>

<footer class="site-footer">
	<div class="vl-container">
		<div class="vl-footer-grid">
			<div>
				<h3><?php bloginfo( 'name' ); ?></h3>
				<p><?php echo esc_html( $about ); ?></p>
			</div>

			<div>
				<h3><?php esc_html_e( 'About', 'dynamic-fashion' ); ?></h3>
				<ul class="vl-footer-nav">
					<?php if ( ! empty( $about_pages ) ) : ?>
						<?php foreach ( $about_pages as $p ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></li>
						<?php endforeach; ?>
					<?php else : ?>
						<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About Us', 'dynamic-fashion' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact Us', 'dynamic-fashion' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/faqs/' ) ); ?>"><?php esc_html_e( 'FAQs', 'dynamic-fashion' ); ?></a></li>
					<?php endif; ?>
					<?php if ( $guides_url ) : ?>
						<li><a href="<?php echo esc_url( $guides_url ); ?>"><?php esc_html_e( 'Blogs / Guides', 'dynamic-fashion' ); ?></a></li>
					<?php endif; ?>
				</ul>
			</div>

			<div>
				<h3><?php esc_html_e( 'Support', 'dynamic-fashion' ); ?></h3>
				<?php if ( $support ) : ?>
					<p><?php echo esc_html( $support ); ?></p>
				<?php endif; ?>
				<ul class="vl-footer-nav">
					<?php if ( $phone ) : ?>
						<li><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li>
					<?php endif; ?>
					<?php if ( $whatsapp ) : ?>
						<li><a href="<?php echo esc_url( 'https://wa.me/' . $whatsapp ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WhatsApp', 'dynamic-fashion' ); ?></a></li>
					<?php endif; ?>
					<?php if ( $email ) : ?>
						<li><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li>
					<?php endif; ?>
					<?php if ( $address ) : ?>
						<li><?php echo esc_html( $address ); ?></li>
					<?php endif; ?>
					<?php if ( ! empty( $support_pages ) ) : ?>
						<?php foreach ( $support_pages as $p ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></li>
						<?php endforeach; ?>
					<?php else : ?>
						<li><a href="<?php echo esc_url( home_url( '/shipping-info/' ) ); ?>"><?php esc_html_e( 'Shipping Info', 'dynamic-fashion' ); ?></a></li>
					<?php endif; ?>
				</ul>
			</div>

			<div>
				<h3><?php esc_html_e( 'Policies', 'dynamic-fashion' ); ?></h3>
				<ul class="vl-footer-nav">
					<?php if ( ! empty( $policy_pages ) ) : ?>
						<?php
						$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
						foreach ( $policy_pages as $p ) :
							$link = ( $privacy_id === (int) $p->ID && $privacy_url ) ? $privacy_url : get_permalink( $p );
							?>
							<li><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></li>
						<?php endforeach; ?>
					<?php else : ?>
						<li><a href="<?php echo esc_url( home_url( '/terms-and-conditions/' ) ); ?>"><?php esc_html_e( 'Terms & Conditions', 'dynamic-fashion' ); ?></a></li>
						<li><a href="<?php echo esc_url( $privacy_url ? $privacy_url : home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'dynamic-fashion' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>"><?php esc_html_e( 'Cookie Policy', 'dynamic-fashion' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/return-and-refund-policy/' ) ); ?>"><?php esc_html_e( 'Return & Refund Policy', 'dynamic-fashion' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/disclosure-policy/' ) ); ?>"><?php esc_html_e( 'Disclosure Policy', 'dynamic-fashion' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/disclaimer/' ) ); ?>"><?php esc_html_e( 'Disclaimer', 'dynamic-fashion' ); ?></a></li>
					<?php endif; ?>
				</ul>
			</div>
		</div>

		<?php dft_render_ad( 'footer' ); ?>

		<div class="vl-footer-bottom">
			<span><?php echo esc_html( $copy ); ?></span>
			<span><?php bloginfo( 'description' ); ?></span>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
