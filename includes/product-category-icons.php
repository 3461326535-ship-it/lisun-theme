<?php

/**
 * Product category icon management.
 *
 * Icons belong to the category data, not to its editable display name.  The
 * page below stores a WordPress media attachment ID in the product category
 * table so both language sites can manage the association from the backend.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lisun_product_category_icons_table() {
	global $wpdb;
	return $wpdb->prefix . 'lisun_product_cats';
}

function lisun_product_category_icons_ensure_column() {
	global $wpdb;
	$table = lisun_product_category_icons_table();
	$column = $wpdb->get_var(
		$wpdb->prepare( "SHOW COLUMNS FROM {$table} LIKE %s", 'icon_attachment_id' )
	);
	if ( 'icon_attachment_id' !== $column ) {
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN icon_attachment_id BIGINT UNSIGNED NULL DEFAULT NULL AFTER icon" );
	}
}
add_action( 'admin_init', 'lisun_product_category_icons_ensure_column' );

function lisun_product_category_icons_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	lisun_product_category_icons_ensure_column();
	global $wpdb;
	$table = lisun_product_category_icons_table();
	$categories = $wpdb->get_results( "SELECT id, name, icon, icon_attachment_id FROM {$table} ORDER BY sort_order ASC, id ASC" );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Product Category Icons', 'lisun' ); ?></h1>
		<p><?php esc_html_e( 'Select an image/SVG from the Media Library for each category. The icon is stored by attachment ID, so renaming or reordering a category will not change it.', 'lisun' ); ?></p>
		<?php if ( isset( $_GET['updated'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Category icons saved.', 'lisun' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="lisun_save_category_icons">
			<?php wp_nonce_field( 'lisun_save_category_icons' ); ?>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><th><?php esc_html_e( 'Category', 'lisun' ); ?></th><th><?php esc_html_e( 'Icon', 'lisun' ); ?></th><th><?php esc_html_e( 'Attachment ID', 'lisun' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $categories as $category ) :
					$attachment_id = absint( $category->icon_attachment_id );
					$preview = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'thumbnail' ) : '';
				?>
				<tr>
					<td><strong><?php echo esc_html( $category->name ); ?></strong><br><code>#<?php echo esc_html( $category->id ); ?></code></td>
					<td>
						<div style="display:flex;align-items:center;gap:12px">
							<img class="lisun-category-icon-preview" src="<?php echo esc_url( $preview ); ?>" alt="" style="width:44px;height:44px;object-fit:contain;<?php echo $preview ? '' : 'display:none;'; ?>">
							<button type="button" class="button lisun-select-category-icon"><?php esc_html_e( 'Select from Media Library', 'lisun' ); ?></button>
							<button type="button" class="button-link-delete lisun-clear-category-icon" style="<?php echo $preview ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Clear', 'lisun' ); ?></button>
						</div>
					</td>
					<td><input type="number" min="0" class="small-text lisun-category-icon-id" name="icon_attachment_id[<?php echo esc_attr( $category->id ); ?>]" value="<?php echo esc_attr( $attachment_id ?: '' ); ?>"></td>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button( __( 'Save Category Icons', 'lisun' ) ); ?>
		</form>
	</div>
	<script>
	jQuery(function($) {
		var frame;
		$('.lisun-select-category-icon').on('click', function(e) {
			e.preventDefault();
			var button = $(this), row = button.closest('tr'), input = row.find('.lisun-category-icon-id'), preview = row.find('.lisun-category-icon-preview'), clear = row.find('.lisun-clear-category-icon');
			frame = wp.media({ title: '<?php echo esc_js( __( 'Select category icon', 'lisun' ) ); ?>', button: { text: '<?php echo esc_js( __( 'Use this icon', 'lisun' ) ); ?>' }, multiple: false });
			frame.on('select', function() {
				var attachment = frame.state().get('selection').first().toJSON();
				input.val(attachment.id);
				preview.attr('src', attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url).show();
				clear.show();
			});
			frame.open();
		});
		$('.lisun-clear-category-icon').on('click', function() {
			var row = $(this).closest('tr');
			row.find('.lisun-category-icon-id').val('');
			row.find('.lisun-category-icon-preview').hide().attr('src', '');
			$(this).hide();
		});
	});
	</script>
	<?php
}

add_action( 'admin_menu', function () {
	add_management_page(
		__( 'Product Category Icons', 'lisun' ),
		__( 'Product Category Icons', 'lisun' ),
		'manage_options',
		'lisun-product-category-icons',
		'lisun_product_category_icons_admin_page'
	);
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'tools_page_lisun-product-category-icons' === $hook ) {
		wp_enqueue_media();
	}
} );

add_action( 'admin_post_lisun_save_category_icons', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to edit category icons.', 'lisun' ) );
	}
	check_admin_referer( 'lisun_save_category_icons' );
	lisun_product_category_icons_ensure_column();
	global $wpdb;
	$table = lisun_product_category_icons_table();
	$values = isset( $_POST['icon_attachment_id'] ) && is_array( $_POST['icon_attachment_id'] ) ? $_POST['icon_attachment_id'] : array();
	foreach ( $values as $category_id => $attachment_id ) {
		$category_id = absint( $category_id );
		$attachment_id = absint( $attachment_id );
		if ( ! $category_id ) {
			continue;
		}
		if ( $attachment_id && 'attachment' !== get_post_type( $attachment_id ) ) {
			$attachment_id = 0;
		}
		$wpdb->update(
			$table,
			array( 'icon_attachment_id' => $attachment_id ?: null ),
			array( 'id' => $category_id ),
			array( '%d' ),
			array( '%d' )
		);
	}
	delete_transient( 'lisun_menu_v1' );
	wp_safe_redirect( add_query_arg( array( 'page' => 'lisun-product-category-icons', 'updated' => '1' ), admin_url( 'tools.php' ) ) );
	exit;
} );

