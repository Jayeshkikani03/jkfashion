<?php
/**
 * Product-grid ad card (same size as product cards).
 *
 * @package Dynamic_Fashion_Theme
 *
 * @var WP_Post|null $ad Optional ad post passed via set_query_var.
 */

$ad = get_query_var( 'vl_ad_card' );
if ( ! $ad instanceof WP_Post ) {
	return;
}

$code    = trim( (string) get_post_meta( $ad->ID, '_vl_ad_code', true ) );
$desktop = get_post_meta( $ad->ID, '_vl_ad_desktop', true );
$mobile  = get_post_meta( $ad->ID, '_vl_ad_mobile', true );

$has_code = function_exists( 'vl_ad_has_renderable_code' ) ? vl_ad_has_renderable_code( $code ) : ( '' !== $code );
if ( ! $has_code || ( '1' !== (string) $desktop && '1' !== (string) $mobile ) ) {
	return;
}

$classes = array( 'vl-ad-card' );
if ( '1' !== (string) $desktop ) {
	$classes[] = 'vl-ad-card--hide-desktop';
}
if ( '1' !== (string) $mobile ) {
	$classes[] = 'vl-ad-card--hide-mobile';
}

$size_attrs = function_exists( 'vl_get_ad_size_attrs' ) ? vl_get_ad_size_attrs( $ad->ID, 'vl-ad-card' ) : array( 'classes' => array(), 'style' => '' );
$classes    = array_merge( $classes, $size_attrs['classes'] );
$style_attr = $size_attrs['style'] ? ' style="' . esc_attr( $size_attrs['style'] ) . '"' : '';
?>
<aside class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"<?php echo $style_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> aria-label="<?php esc_attr_e( 'Advertisement', 'dynamic-fashion' ); ?>">
	<span class="vl-ad-card__label"><?php esc_html_e( 'Sponsored', 'dynamic-fashion' ); ?></span>
	<div class="vl-ad-card__media">
		<?php
		if ( function_exists( 'vl_render_ad_code' ) ) {
			echo vl_render_ad_code( $code, $ad ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} elseif ( function_exists( 'vl_sanitize_ad_html' ) ) {
			echo vl_sanitize_ad_html( $code ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo wp_kses_post( $code );
		}
		?>
	</div>
</aside>
