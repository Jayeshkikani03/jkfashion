<?php
/**
 * Page template.
 *
 * @package Dynamic_Fashion_Theme
 */

get_header();

$is_shop_flow = function_exists( 'vl_is_shop_flow_page' )
	? vl_is_shop_flow_page()
	: is_page( array( 'cart', 'checkout', 'thanks' ) );

$page_id      = get_queried_object_id();
$hide_crumbs  = $is_shop_flow || ( $page_id && '1' === (string) get_post_meta( $page_id, '_vl_page_hide_breadcrumbs', true ) );
$hide_title   = $page_id && '1' === (string) get_post_meta( $page_id, '_vl_page_hide_title', true );
$subtitle     = $page_id ? trim( (string) get_post_meta( $page_id, '_vl_page_subtitle', true ) ) : '';
$width_mode   = $page_id ? (string) get_post_meta( $page_id, '_vl_page_width', true ) : 'standard';
$width_class  = 'wide' === $width_mode ? ' vl-article--wide' : ( 'full' === $width_mode ? ' vl-article--full' : '' );
$policy_slugs = function_exists( 'vl_core_policy_slugs' ) ? vl_core_policy_slugs() : array( 'privacy-policy' );
$is_policy    = $page_id && is_page( array_diff( $policy_slugs, array( 'about', 'contact' ) ) );
?>

<div class="vl-container vl-page-wrap<?php echo is_page( 'thanks' ) ? ' vl-container--thanks' : ''; ?>">
	<?php
	if ( function_exists( 'vl_render_breadcrumbs' ) && ! $hide_crumbs ) {
		vl_render_breadcrumbs();
	}

	while ( have_posts() ) :
		the_post();
		if ( $is_shop_flow ) :
			?>
			<div class="entry-content<?php echo is_page( 'thanks' ) ? ' entry-content--thanks' : ''; ?>">
				<?php the_content(); ?>
			</div>
			<?php
		else :
			?>
			<article <?php post_class( 'vl-article vl-article--page vl-surface-card' . $width_class ); ?>>
				<?php if ( ! $hide_title ) : ?>
					<header class="vl-article__head">
						<h1><?php the_title(); ?></h1>
						<?php if ( '' !== $subtitle ) : ?>
							<p class="vl-article__subtitle"><?php echo esc_html( $subtitle ); ?></p>
						<?php endif; ?>
						<?php if ( $is_policy ) : ?>
							<p class="vl-article__updated">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: formatted date */
										__( 'Updated: %s', 'dynamic-fashion' ),
										get_the_modified_date()
									)
								);
								?>
							</p>
						<?php endif; ?>
					</header>
				<?php endif; ?>
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="vl-article__thumb">
						<?php the_post_thumbnail( 'large' ); ?>
					</div>
				<?php endif; ?>
				<div class="entry-content">
					<?php the_content(); ?>
				</div>
			</article>
			<?php
		endif;
	endwhile;
	?>
</div>

<?php
get_footer();
