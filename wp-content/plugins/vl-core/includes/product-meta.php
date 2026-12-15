<?php
/**
 * Product meta boxes and saving.
 *
 * @package VL_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register product meta boxes.
 */
function vl_add_product_meta_boxes() {
	add_meta_box(
		'vl_product_details',
		__( 'Product Photo, Price & Details', 'vl-core' ),
		'vl_render_product_details_metabox',
		'fashion_product',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'vl_add_product_meta_boxes' );

/**
 * Render product details metabox.
 *
 * @param WP_Post $post Post object.
 */
function vl_render_product_details_metabox( $post ) {
	wp_nonce_field( 'vl_save_product_meta', 'vl_product_meta_nonce' );

	$price      = vl_get_product_meta( $post->ID, '_vl_price' );
	$sale_price = vl_get_product_meta( $post->ID, '_vl_sale_price' );
	$gallery    = vl_get_product_meta( $post->ID, '_vl_gallery_ids' );
	$is_featured  = vl_get_product_meta( $post->ID, '_vl_is_featured', '0' );
	$is_new       = vl_get_product_meta( $post->ID, '_vl_is_new', '0' );
	$is_trending  = vl_get_product_meta( $post->ID, '_vl_is_trending', '0' );
	$is_luxury    = vl_get_product_meta( $post->ID, '_vl_is_luxury', '0' );
	$is_on_sale   = vl_get_product_meta( $post->ID, '_vl_is_on_sale', '0' );
	$hide_catalog = vl_get_product_meta( $post->ID, '_vl_hide_from_catalog', '0' );

	$gallery_ids = array_filter( array_map( 'absint', explode( ',', (string) $gallery ) ) );
	$thumb_id    = (int) get_post_thumbnail_id( $post->ID );
	$selected    = wp_get_post_terms( $post->ID, 'product_category', array( 'fields' => 'ids' ) );
	if ( is_wp_error( $selected ) ) {
		$selected = array();
	}
	$selected = array_map( 'intval', $selected );
	$terms    = get_terms(
		array(
			'taxonomy'   => 'product_category',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	?>
	<div class="vl-admin-box">
		<div class="vl-admin-section vl-admin-section--photo">
			<h3><?php esc_html_e( '1. Product Photo', 'vl-core' ); ?></h3>
			<p class="description"><?php esc_html_e( 'This photo shows on the website product card.', 'vl-core' ); ?></p>
			<input type="hidden" id="vl_featured_id" name="vl_featured_id" value="<?php echo esc_attr( $thumb_id ? $thumb_id : '-1' ); ?>">
			<div id="vl-featured-preview" class="vl-featured-preview">
				<?php if ( $thumb_id ) : ?>
					<?php echo wp_get_attachment_image( $thumb_id, 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php else : ?>
					<span class="vl-featured-empty"><?php esc_html_e( 'No image selected', 'vl-core' ); ?></span>
				<?php endif; ?>
			</div>
			<p class="vl-featured-actions">
				<button type="button" class="button button-primary button-large" id="vl-featured-upload"><?php esc_html_e( 'Upload product photo', 'vl-core' ); ?></button>
				<button type="button" class="button" id="vl-featured-remove" <?php echo $thumb_id ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Remove photo', 'vl-core' ); ?></button>
			</p>
		</div>

		<div class="vl-admin-section">
			<h3><?php esc_html_e( '2. Price', 'vl-core' ); ?></h3>
			<div class="vl-admin-grid">
				<p>
					<label for="vl_price"><strong><?php esc_html_e( 'Price (₹)', 'vl-core' ); ?></strong></label>
					<input type="number" step="0.01" min="0" class="widefat vl-price-input" id="vl_price" name="vl_price" value="<?php echo esc_attr( $price ); ?>" placeholder="999">
				</p>
				<p>
					<label for="vl_sale_price"><strong><?php esc_html_e( 'Sale Price (₹) optional', 'vl-core' ); ?></strong></label>
					<input type="number" step="0.01" min="0" class="widefat vl-price-input" id="vl_sale_price" name="vl_sale_price" value="<?php echo esc_attr( $sale_price ); ?>" placeholder="799">
				</p>
			</div>
		</div>

		<div class="vl-admin-section vl-admin-section--cats">
			<h3><?php esc_html_e( '3. Product Category *', 'vl-core' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Choose where this product appears (Shop menu, collection pages, filters). Tick at least one.', 'vl-core' ); ?></p>
			<?php if ( is_wp_error( $terms ) || empty( $terms ) ) : ?>
				<p class="description">
					<?php esc_html_e( 'No categories yet.', 'vl-core' ); ?>
					<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=product_category&post_type=fashion_product' ) ); ?>"><?php esc_html_e( 'Add categories', 'vl-core' ); ?></a>
				</p>
			<?php else : ?>
				<div class="vl-cat-grid">
					<?php foreach ( $terms as $term ) : ?>
						<label class="vl-check vl-check--cat">
							<input type="checkbox" name="vl_product_cats[]" value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php checked( in_array( (int) $term->term_id, $selected, true ) ); ?>>
							<?php echo esc_html( $term->name ); ?>
						</label>
					<?php endforeach; ?>
				</div>
				<p class="description" style="margin-top:8px;">
					<a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=product_category&post_type=fashion_product' ) ); ?>"><?php esc_html_e( 'Manage / add categories', 'vl-core' ); ?></a>
				</p>
			<?php endif; ?>
		</div>

		<div class="vl-admin-section">
			<h3><?php esc_html_e( '4. Buying', 'vl-core' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Customers buy with Cash on Delivery (COD) on the product page. Orders appear under Orders (COD) in admin.', 'vl-core' ); ?></p>
		</div>

		<div class="vl-admin-section">
			<h3><?php esc_html_e( '5. Extra gallery images (optional)', 'vl-core' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Only if you want more photos on the product page.', 'vl-core' ); ?></p>
			<input type="hidden" id="vl_gallery_ids" name="vl_gallery_ids" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>">
			<div id="vl-gallery-preview" class="vl-gallery-preview">
				<?php foreach ( $gallery_ids as $gid ) : ?>
					<?php echo wp_get_attachment_image( $gid, array( 72, 72 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>
			<p>
				<button type="button" class="button" id="vl-gallery-upload"><?php esc_html_e( 'Add gallery images', 'vl-core' ); ?></button>
				<button type="button" class="button-link-delete" id="vl-gallery-clear"><?php esc_html_e( 'Clear gallery', 'vl-core' ); ?></button>
			</p>
		</div>

		<div class="vl-admin-section">
			<h3><?php esc_html_e( '6. Show on homepage section', 'vl-core' ); ?></h3>
			<label class="vl-check"><input type="checkbox" name="vl_is_featured" value="1" <?php checked( $is_featured, '1' ); ?>> <?php esc_html_e( 'Featured', 'vl-core' ); ?></label>
			<label class="vl-check"><input type="checkbox" name="vl_is_new" value="1" <?php checked( $is_new, '1' ); ?>> <?php esc_html_e( 'New Arrival', 'vl-core' ); ?></label>
			<label class="vl-check"><input type="checkbox" name="vl_is_trending" value="1" <?php checked( $is_trending, '1' ); ?>> <?php esc_html_e( 'Trending', 'vl-core' ); ?></label>
			<label class="vl-check"><input type="checkbox" name="vl_is_luxury" value="1" <?php checked( $is_luxury, '1' ); ?>> <?php esc_html_e( 'Luxury', 'vl-core' ); ?></label>
			<label class="vl-check"><input type="checkbox" name="vl_is_on_sale" value="1" <?php checked( $is_on_sale, '1' ); ?>> <?php esc_html_e( 'On Sale', 'vl-core' ); ?></label>
		</div>

		<div class="vl-admin-section">
			<h3><?php esc_html_e( '7. Visibility (Direct URL only)', 'vl-core' ); ?></h3>
			<label class="vl-check">
				<input type="checkbox" name="vl_hide_from_catalog" value="1" <?php checked( $hide_catalog, '1' ); ?>>
				<strong><?php esc_html_e( 'Hide from Shop, Homepage, Categories & Search', 'vl-core' ); ?></strong>
			</label>
			<p class="description" style="margin-top:4px;"><?php esc_html_e( 'If checked, this product will not show in menus/listings, but customers can still open and buy it via its direct URL.', 'vl-core' ); ?></p>
		</div>
	</div>
	<?php
}

/**
 * Save product meta.
 *
 * @param int $post_id Post ID.
 */
function vl_save_product_meta( $post_id ) {
	if ( ! isset( $_POST['vl_product_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vl_product_meta_nonce'] ) ), 'vl_save_product_meta' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( 'fashion_product' !== get_post_type( $post_id ) ) {
		return;
	}

	// Keep title clean when saving.
	if ( isset( $_POST['post_title'] ) ) {
		$clean = vl_clean_product_title( wp_unslash( $_POST['post_title'] ) );
		if ( $clean ) {
			remove_action( 'save_post', 'vl_save_product_meta' );
			wp_update_post(
				array(
					'ID'         => $post_id,
					'post_title' => $clean,
				)
			);
			add_action( 'save_post', 'vl_save_product_meta' );
		}
	}

	// Featured image from our main upload button (preferred).
	if ( isset( $_POST['vl_featured_id'] ) ) {
		$thumb = (int) wp_unslash( $_POST['vl_featured_id'] );
		if ( $thumb > 0 ) {
			set_post_thumbnail( $post_id, $thumb );
		} elseif ( -1 === $thumb ) {
			delete_post_thumbnail( $post_id );
		}
	}

	$price = isset( $_POST['vl_price'] ) ? floatval( wp_unslash( $_POST['vl_price'] ) ) : '';
	update_post_meta( $post_id, '_vl_price', $price );

	$sale_price = isset( $_POST['vl_sale_price'] ) ? floatval( wp_unslash( $_POST['vl_sale_price'] ) ) : '';
	update_post_meta( $post_id, '_vl_sale_price', $sale_price );

	$gallery = isset( $_POST['vl_gallery_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['vl_gallery_ids'] ) ) : '';
	$gallery = preg_replace( '/[^0-9,\s]/', '', $gallery );
	update_post_meta( $post_id, '_vl_gallery_ids', $gallery );

	$flags = array( 'vl_is_featured', 'vl_is_new', 'vl_is_trending', 'vl_is_luxury', 'vl_is_on_sale', 'vl_hide_from_catalog' );
	foreach ( $flags as $flag ) {
		$value = isset( $_POST[ $flag ] ) ? '1' : '0';
		update_post_meta( $post_id, '_' . $flag, $value );
	}

	// Categories from the main product box (clear when none checked).
	if ( isset( $_POST['vl_product_meta_nonce'] ) ) {
		$cat_ids = isset( $_POST['vl_product_cats'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['vl_product_cats'] ) ) : array();
		$cat_ids = array_values( array_filter( $cat_ids ) );
		wp_set_object_terms( $post_id, $cat_ids, 'product_category', false );
	}
}
add_action( 'save_post', 'vl_save_product_meta' );

/**
 * Display price HTML for a product.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function vl_get_product_price_html( $post_id ) {
	$price      = vl_get_product_meta( $post_id, '_vl_price' );
	$sale_price = vl_get_product_meta( $post_id, '_vl_sale_price' );

	if ( $sale_price && floatval( $sale_price ) > 0 && floatval( $sale_price ) < floatval( $price ) ) {
		return '<div class="vl-price vl-price--sale"><del>' . esc_html( vl_format_price( $price ) ) . '</del> <ins>' . esc_html( vl_format_price( $sale_price ) ) . '</ins></div>';
	}

	if ( $price && floatval( $price ) > 0 ) {
		return '<div class="vl-price">' . esc_html( vl_format_price( $price ) ) . '</div>';
	}

	return '';
}

/**
 * Get gallery image URLs for a product.
 *
 * @param int $post_id Post ID.
 * @return array
 */
function vl_get_product_gallery_urls( $post_id ) {
	$urls    = array();
	$thumb   = get_the_post_thumbnail_url( $post_id, 'large' );
	$gallery = vl_get_product_meta( $post_id, '_vl_gallery_ids' );

	if ( $thumb ) {
		$urls[] = $thumb;
	}

	if ( $gallery ) {
		$ids = array_filter( array_map( 'absint', explode( ',', $gallery ) ) );
		foreach ( $ids as $id ) {
			$url = wp_get_attachment_image_url( $id, 'large' );
			if ( $url && ! in_array( $url, $urls, true ) ) {
				$urls[] = $url;
			}
		}
	}

	return $urls;
}

/**
 * Automatically place newly published products at the last position
 * without changing the order of existing products.
 *
 * @param string  $new_status New post status.
 * @param string  $old_status Old post status.
 * @param WP_Post $post       Post object.
 */
function vl_handle_product_order_on_transition( $new_status, $old_status, $post ) {
	if ( ! $post instanceof WP_Post || 'fashion_product' !== $post->post_type ) {
		return;
	}

	if ( 'publish' === $old_status && 'publish' !== $new_status ) {
		update_post_meta( $post->ID, '_vl_was_published', '1' );
		return;
	}

	if ( 'publish' !== $new_status || 'publish' === $old_status ) {
		return;
	}

	if ( (int) $post->menu_order > 0 || '1' === (string) get_post_meta( $post->ID, '_vl_was_published', true ) ) {
		update_post_meta( $post->ID, '_vl_was_published', '1' );
		return;
	}

	$epoch   = function_exists( 'vl_get_product_order_epoch' ) ? vl_get_product_order_epoch() : 0;
	$post_ts = $post->post_date_gmt && '0000-00-00 00:00:00' !== $post->post_date_gmt
		? strtotime( $post->post_date_gmt . ' UTC' )
		: 0;

	if ( $epoch > 0 && ! in_array( $old_status, array( 'new', 'auto-draft' ), true ) && $post_ts && $post_ts < $epoch ) {
		update_post_meta( $post->ID, '_vl_was_published', '1' );
		return;
	}

	if ( function_exists( 'vl_assign_product_last_order' ) ) {
		vl_assign_product_last_order( $post->ID );
	}
}
add_action( 'transition_post_status', 'vl_handle_product_order_on_transition', 10, 3 );

/**
 * Render Quick Edit fields for Product catalog visibility and display order.
 *
 * @param string $column_name Column name.
 * @param string $post_type   Post type.
 */
function vl_product_quick_edit_box( $column_name, $post_type ) {
	if ( 'fashion_product' !== $post_type ) {
		return;
	}
	if ( 'vl_visibility' === $column_name ) {
		?>
		<fieldset class="inline-edit-col-right">
			<div class="inline-edit-col">
				<label class="alignleft">
					<input type="checkbox" name="vl_hide_from_catalog" value="1">
					<span class="checkbox-title"><?php esc_html_e( 'Hide from Shop, Homepage, Categories & Search (URL only)', 'vl-core' ); ?></span>
				</label>
			</div>
		</fieldset>
		<?php
	} elseif ( 'vl_order' === $column_name ) {
		?>
		<fieldset class="inline-edit-col-right">
			<div class="inline-edit-col">
				<label>
					<span class="title"><?php esc_html_e( 'Order', 'vl-core' ); ?></span>
					<span class="input-text-wrap"><input type="number" min="0" step="1" name="vl_menu_order" value="0" style="width:90px;"></span>
				</label>
			</div>
		</fieldset>
		<?php
	}
}
add_action( 'quick_edit_custom_box', 'vl_product_quick_edit_box', 10, 2 );

/**
 * Render Bulk Edit fields for Product category move and catalog visibility.
 *
 * @param string $column_name Column name.
 * @param string $post_type   Post type.
 */
function vl_product_bulk_edit_box( $column_name, $post_type ) {
	if ( 'vl_visibility' !== $column_name || 'fashion_product' !== $post_type ) {
		return;
	}
	$terms = function_exists( 'vl_get_product_categories' ) ? vl_get_product_categories() : array();
	?>
	<fieldset class="inline-edit-col-right">
		<div class="inline-edit-col">
			<div style="margin-bottom:8px;">
				<span class="title" style="display:block;float:none;width:auto;margin-bottom:4px;font-weight:600;"><?php esc_html_e( 'Move to Categories (replaces existing)', 'vl-core' ); ?></span>
				<div style="max-height:130px;overflow-y:auto;border:1px solid #dcdcde;border-radius:4px;background:#fff;padding:6px 8px;">
					<?php foreach ( $terms as $term ) : ?>
						<label style="display:block;margin:2px 0;float:none;line-height:1.4;">
							<input type="checkbox" name="vl_bulk_move_categories[]" value="<?php echo esc_attr( (string) $term->term_id ); ?>">
							<?php echo esc_html( $term->name ); ?>
						</label>
					<?php endforeach; ?>
				</div>
				<span class="description" style="display:block;margin-top:3px;font-size:11px;"><?php esc_html_e( 'Leave all unchecked to keep current categories.', 'vl-core' ); ?></span>
			</div>
			<label>
				<span class="title"><?php esc_html_e( 'Moved Order', 'vl-core' ); ?></span>
				<select name="vl_bulk_move_position">
					<option value="end" selected="selected"><?php esc_html_e( 'Add at last (keep existing order)', 'vl-core' ); ?></option>
					<option value="keep"><?php esc_html_e( 'Keep current position', 'vl-core' ); ?></option>
				</select>
			</label>
			<label>
				<span class="title"><?php esc_html_e( 'Visibility', 'vl-core' ); ?></span>
				<select name="vl_bulk_hide_from_catalog">
					<option value=""><?php esc_html_e( '— No Change —', 'vl-core' ); ?></option>
					<option value="0"><?php esc_html_e( 'Visible in catalog', 'vl-core' ); ?></option>
					<option value="1"><?php esc_html_e( 'Hidden (URL only)', 'vl-core' ); ?></option>
				</select>
			</label>
		</div>
	</fieldset>
	<?php
}
add_action( 'bulk_edit_custom_box', 'vl_product_bulk_edit_box', 10, 2 );

/**
 * Save product visibility, order, and bulk category move from Quick Edit and Bulk Edit.
 *
 * @param int $post_id Post ID.
 */
function vl_save_product_inline_and_bulk( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Quick Edit (AJAX inline-save).
	if ( isset( $_POST['action'], $_POST['_inline_edit'] )
		&& 'inline-save' === $_POST['action']
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_inline_edit'] ) ), 'inlineeditnonce' ) ) {
		$hide = isset( $_POST['vl_hide_from_catalog'] ) ? '1' : '0';
		update_post_meta( $post_id, '_vl_hide_from_catalog', $hide );

		if ( isset( $_POST['vl_menu_order'] ) && '' !== trim( (string) wp_unslash( $_POST['vl_menu_order'] ) ) ) {
			$new_order = max( 0, absint( wp_unslash( $_POST['vl_menu_order'] ) ) );
			global $wpdb;
			$wpdb->update(
				$wpdb->posts,
				array( 'menu_order' => $new_order ),
				array( 'ID' => $post_id ),
				array( '%d' ),
				array( '%d' )
			);
			clean_post_cache( $post_id );
		}
		return;
	}

	// Bulk Edit (GET edit.php?bulk_edit=Update).
	if ( isset( $_REQUEST['bulk_edit'], $_REQUEST['_wpnonce'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'bulk-posts' ) ) {
		if ( isset( $_REQUEST['vl_bulk_hide_from_catalog'] ) ) {
			$val = sanitize_text_field( wp_unslash( $_REQUEST['vl_bulk_hide_from_catalog'] ) );
			if ( '0' === $val || '1' === $val ) {
				update_post_meta( $post_id, '_vl_hide_from_catalog', $val );
			}
		}

		$move_cat_ids = array();
		if ( ! empty( $_REQUEST['vl_bulk_move_categories'] ) && is_array( $_REQUEST['vl_bulk_move_categories'] ) ) {
			foreach ( wp_unslash( $_REQUEST['vl_bulk_move_categories'] ) as $raw_cid ) {
				$cid  = absint( $raw_cid );
				$term = $cid ? get_term( $cid, 'product_category' ) : null;
				if ( $term && ! is_wp_error( $term ) ) {
					$move_cat_ids[] = (int) $term->term_id;
				}
			}
		} elseif ( ! empty( $_REQUEST['vl_bulk_move_category'] ) ) {
			$cid  = absint( wp_unslash( $_REQUEST['vl_bulk_move_category'] ) );
			$term = $cid ? get_term( $cid, 'product_category' ) : null;
			if ( $term && ! is_wp_error( $term ) ) {
				$move_cat_ids[] = (int) $term->term_id;
			}
		}

		$move_cat_ids = array_values( array_unique( $move_cat_ids ) );
		if ( ! empty( $move_cat_ids ) ) {
			wp_set_object_terms( $post_id, $move_cat_ids, 'product_category', false );
			$pos = isset( $_REQUEST['vl_bulk_move_position'] ) ? sanitize_key( wp_unslash( $_REQUEST['vl_bulk_move_position'] ) ) : 'end';
			if ( 'keep' !== $pos && function_exists( 'vl_assign_product_last_order' ) ) {
				vl_assign_product_last_order( $post_id );
			}
		}
	}
}
add_action( 'save_post_fashion_product', 'vl_save_product_inline_and_bulk', 20 );

/**
 * Add 1-click Bulk Actions for Product visibility and moving to categories.
 *
 * @param array $actions Existing actions.
 * @return array
 */
function vl_product_bulk_actions( $actions ) {
	$actions['vl_hide_catalog'] = __( 'Hide from catalog (URL only)', 'vl-core' );
	$actions['vl_show_catalog'] = __( 'Show in catalog', 'vl-core' );

	$terms = function_exists( 'vl_get_product_categories' ) ? vl_get_product_categories() : array();
	if ( ! empty( $terms ) ) {
		$move_group = array();
		foreach ( $terms as $term ) {
			$move_group[ 'vl_move_cat_' . $term->term_id ] = sprintf(
				/* translators: %s: category name */
				__( 'Move to: %s', 'vl-core' ),
				$term->name
			);
		}
		$actions[ __( 'Move to Category (add at last)', 'vl-core' ) ] = $move_group;
	}

	return $actions;
}
add_filter( 'bulk_actions-edit-fashion_product', 'vl_product_bulk_actions' );

/**
 * Handle 1-click Bulk Actions for Product visibility and category moves.
 *
 * @param string $redirect_to Redirect URL.
 * @param string $doaction    Action key.
 * @param int[]  $post_ids    Post IDs.
 * @return string
 */
function vl_handle_product_bulk_actions( $redirect_to, $doaction, $post_ids ) {
	$clean_args = array( 'vl_prod_vis', 'vl_prod_count', 'vl_prod_moved_cat', 'vl_prod_moved_count' );

	if ( in_array( $doaction, array( 'vl_hide_catalog', 'vl_show_catalog' ), true ) ) {
		$hide    = ( 'vl_hide_catalog' === $doaction ) ? '1' : '0';
		$updated = 0;
		foreach ( (array) $post_ids as $pid ) {
			$pid = absint( $pid );
			if ( $pid && current_user_can( 'edit_post', $pid ) ) {
				update_post_meta( $pid, '_vl_hide_from_catalog', $hide );
				$updated++;
			}
		}
		return add_query_arg(
			array(
				'vl_prod_vis'   => $hide,
				'vl_prod_count' => $updated,
			),
			remove_query_arg( $clean_args, $redirect_to )
		);
	}

	if ( 0 === strpos( (string) $doaction, 'vl_move_cat_' ) ) {
		$term_id = absint( substr( (string) $doaction, strlen( 'vl_move_cat_' ) ) );
		$term    = $term_id ? get_term( $term_id, 'product_category' ) : null;
		if ( ! $term || is_wp_error( $term ) ) {
			return $redirect_to;
		}

		$valid_ids = array();
		foreach ( (array) $post_ids as $pid ) {
			$pid = absint( $pid );
			if ( $pid && 'fashion_product' === get_post_type( $pid ) && current_user_can( 'edit_post', $pid ) ) {
				$valid_ids[] = $pid;
			}
		}

		if ( empty( $valid_ids ) ) {
			return $redirect_to;
		}

		// Preserve the relative display order of the moved products.
		$ordered_q = new WP_Query(
			array(
				'post_type'      => 'fashion_product',
				'post_status'    => 'any',
				'post__in'       => $valid_ids,
				'posts_per_page' => -1,
				'orderby'        => function_exists( 'vl_get_product_orderby_args' ) ? vl_get_product_orderby_args() : array( 'menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC' ),
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$ordered_ids = ! empty( $ordered_q->posts ) ? $ordered_q->posts : $valid_ids;

		$moved = 0;
		foreach ( $ordered_ids as $pid ) {
			$pid = absint( $pid );
			wp_set_object_terms( $pid, array( (int) $term->term_id ), 'product_category', false );
			if ( function_exists( 'vl_assign_product_last_order' ) ) {
				vl_assign_product_last_order( $pid );
			}
			$moved++;
		}

		return add_query_arg(
			array(
				'vl_prod_moved_cat'   => (int) $term->term_id,
				'vl_prod_moved_count' => $moved,
			),
			remove_query_arg( $clean_args, $redirect_to )
		);
	}

	return $redirect_to;
}
add_filter( 'handle_bulk_actions-edit-fashion_product', 'vl_handle_product_bulk_actions', 10, 3 );

/**
 * Admin notice after product bulk visibility or category move update.
 */
function vl_product_bulk_notice() {
	if ( isset( $_GET['vl_prod_moved_cat'], $_GET['vl_prod_moved_count'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cat_id = absint( $_GET['vl_prod_moved_cat'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$count  = absint( $_GET['vl_prod_moved_count'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$term   = $cat_id ? get_term( $cat_id, 'product_category' ) : null;
		$name   = ( $term && ! is_wp_error( $term ) ) ? $term->name : __( 'selected category', 'vl-core' );
		$msg    = sprintf(
			/* translators: 1: product count, 2: category name */
			_n(
				'Moved %1$d product to "%2$s" (placed at last, existing order maintained).',
				'Moved %1$d products to "%2$s" (placed at last, existing order maintained).',
				$count,
				'vl-core'
			),
			$count,
			$name
		);
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}

	if ( ! isset( $_GET['vl_prod_vis'], $_GET['vl_prod_count'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$count = absint( $_GET['vl_prod_count'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$hide  = '1' === sanitize_text_field( wp_unslash( $_GET['vl_prod_vis'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$msg   = $hide
		/* translators: %d: product count */
		? sprintf( _n( '%d product hidden from catalog (direct URL still works).', '%d products hidden from catalog (direct URLs still work).', $count, 'vl-core' ), $count )
		/* translators: %d: product count */
		: sprintf( _n( '%d product restored to catalog.', '%d products restored to catalog.', $count, 'vl-core' ), $count );
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
}
add_action( 'admin_notices', 'vl_product_bulk_notice' );
