<?php
/** Requested catalog definitions and non-destructive admin import. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * VIPUL Pipes catalog: the four pipe categories (and their products) that moved here from
 * the Raghushree site. Polymer categories are intentionally absent on this theme.
 */
function raghushree_catalog_definitions() {
	return array(
		'pvc-tubing' => array( 'title' => 'PVC Tubing', 'type' => 'pipe', 'products' => array( 'Vipul PVC Flexible & Garden Pipes', 'Tiger PVC Flexible Garden Pipes', 'Raghusree Abir PVC Flexible and Garden Pipes', 'Bhavik PVC Flexible & Garden Pipes' ) ),
		'pvc-suction-pipes' => array( 'title' => 'PVC Suction Pipes', 'type' => 'pipe', 'products' => array( 'PVC Flexible Suction Pipe', 'PVC Duct Pipe', 'Suction Hose PVC Pipe' ) ),
		'lay-flat-pipes' => array( 'title' => 'Lay Flat Pipes', 'type' => 'pipe', 'products' => array( 'Lay Flat Tubes', 'Lay Flat Hoses', 'High Pressure Lay Flat Pipe' ) ),
		'industrial-hoses' => array( 'title' => 'Industrial Hoses', 'type' => 'pipe', 'products' => array( 'Oil Hoses' ) ),
	);
}
function raghushree_catalog_admin_menu() { add_submenu_page( 'edit.php?post_type=products', 'New Catalog Setup', 'New Catalog Setup', 'manage_options', 'raghushree-catalog-setup', 'raghushree_catalog_admin_screen' ); }
add_action( 'admin_menu', 'raghushree_catalog_admin_menu' );
function raghushree_catalog_admin_screen() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	?><div class="wrap"><h1>VIPUL Pipes Catalog Setup</h1><p>Creates the four pipe categories (PVC Tubing, PVC Suction Pipes, Lay Flat Pipes, Industrial Hoses) and their product listings. Safe to run again: existing products and orders are never deleted or changed, and products you added yourself stay visible. New products have no online prices or shipping dimensions until configured in Product Master.</p>
	<?php if ( isset( $_GET['catalog_result'] ) ) : ?><div class="notice <?php echo 'success' === sanitize_key( wp_unslash( $_GET['catalog_result'] ) ) ? 'notice-success' : 'notice-error'; ?>"><p><?php echo 'success' === sanitize_key( wp_unslash( $_GET['catalog_result'] ) ) ? 'Catalog installed. Configure prices, GST, HSN, images and dimensions before selling.' : 'Some catalog items could not be created. Check the site and try again; existing products were not removed.'; ?></p></div><?php endif; ?>
	<p><strong><?php echo esc_html( sprintf( 'Products on this site right now: %d', raghushree_count_products() ) ); ?></strong></p>
	<?php raghushree_catalog_install_form( 'Install / repair pipe catalog' ); ?></div><?php
}
/**
 * Create the pipe categories and their products. Idempotent and non-destructive:
 * existing entries (matched by `_raghushree_catalog_key`) are only re-linked to their
 * category, never duplicated or changed; nothing is ever deleted or hidden.
 *
 * Used by the admin screen, by the theme activation seeder, and by the one-time
 * auto-seed on sites that have no products at all.
 *
 * @return array{ok: bool, created: int, linked: int, terms: int}
 */
function raghushree_install_catalog_items() {
	$result = array( 'ok' => true, 'created' => 0, 'linked' => 0, 'terms' => 0 );
	if ( ! post_type_exists( 'products' ) && function_exists( 'raghushree_register_content_types' ) ) { raghushree_register_content_types(); }
	if ( ! post_type_exists( 'products' ) || ! taxonomy_exists( 'polymer_category' ) ) { $result['ok'] = false; return $result; }
	foreach ( raghushree_catalog_definitions() as $slug => $category ) {
		$term = get_term_by( 'slug', $slug, 'polymer_category' );
		if ( ! $term ) {
			$created = wp_insert_term( $category['title'], 'polymer_category', array( 'slug' => $slug ) );
			if ( is_wp_error( $created ) ) { $result['ok'] = false; continue; }
			$term_id = (int) $created['term_id'];
			$result['terms']++;
		} else {
			$term_id = (int) $term->term_id;
		}
		$fallback_slot = function_exists( 'raghushree_vipul_product_image_slot' ) ? raghushree_vipul_product_image_slot( $slug ) : '';
		foreach ( $category['products'] as $title ) {
			$key   = $slug . ':' . sanitize_title( $title );
			$found = get_posts( array( 'post_type' => 'products', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => '_raghushree_catalog_key', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( $found ) {
				if ( is_wp_error( wp_set_object_terms( (int) $found[0], array( $term_id ), 'polymer_category', true ) ) ) { $result['ok'] = false; } else { $result['linked']++; }
				continue;
			}
			$id = wp_insert_post( array( 'post_type' => 'products', 'post_status' => 'publish', 'post_title' => $title ), true );
			if ( is_wp_error( $id ) || ! $id ) { $result['ok'] = false; continue; }
			update_post_meta( $id, '_raghushree_catalog_key', $key );
			update_post_meta( $id, '_raghushree_commerce', array( 'type' => $category['type'], 'gst_bps' => 1800, 'hsn' => '', 'packet_label' => '', 'packet_price_paise' => 0, 'packet_rows' => array() ) );
			if ( '' !== $fallback_slot ) { update_post_meta( $id, '_raghushree_image_slot', $fallback_slot ); }
			if ( is_wp_error( wp_set_object_terms( $id, array( $term_id ), 'polymer_category' ) ) ) { $result['ok'] = false; }
			$result['created']++;
		}
	}
	if ( $result['ok'] ) { update_option( 'raghushree_catalog_v2', 1 ); }
	return $result;
}

/** Number of products (any status except trash/auto-draft) on this site. */
function raghushree_count_products() {
	if ( ! function_exists( 'wp_count_posts' ) ) { return 0; }
	$counts = wp_count_posts( 'products' );
	$total  = 0;
	foreach ( (array) $counts as $status => $n ) {
		if ( ! in_array( $status, array( 'trash', 'auto-draft' ), true ) ) { $total += (int) $n; }
	}
	return $total;
}

function raghushree_install_catalog() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'raghushree_install_catalog' );
	// VIPUL site: there is no legacy polymer catalog to hide. Products created here by hand
	// (Products → Add New) stay visible alongside the installed pipe catalog.
	delete_option( 'raghushree_legacy_catalog_ids' );
	$result = raghushree_install_catalog_items();
	update_option( 'vipul_pipes_catalog_seeded_v1', 1 );
	$back = isset( $_POST['redirect_to'] ) && is_scalar( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
	if ( '' === $back || 0 !== strpos( $back, admin_url() ) ) { $back = add_query_arg( array( 'post_type' => 'products', 'page' => 'raghushree-catalog-setup' ), admin_url( 'edit.php' ) ); }
	wp_safe_redirect( add_query_arg( array( 'catalog_result' => $result['ok'] ? 'success' : 'failed', 'catalog_created' => (int) $result['created'] ), $back ) ); exit;
}
add_action( 'admin_post_raghushree_install_catalog', 'raghushree_install_catalog' );

/**
 * Reusable "Install pipe catalog" form (admin-post) with an optional return URL.
 *
 * @param string $label       Button label.
 * @param string $redirect_to Admin URL to return to after installing.
 * @return void
 */
function raghushree_catalog_install_form( $label = 'Install / repair pipe catalog', $redirect_to = '' ) {
	?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:4px 0;"><input type="hidden" name="action" value="raghushree_install_catalog"><?php wp_nonce_field( 'raghushree_install_catalog' ); ?><?php if ( '' !== $redirect_to ) : ?><input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect_to ); ?>"><?php endif; ?><button class="button button-primary" type="submit"><?php echo esc_html( $label ); ?></button></form><?php
}

/**
 * Products list screen: when the site has no products yet, offer the one-click install
 * right there, and confirm the result after the redirect.
 *
 * @return void
 */
function raghushree_catalog_empty_products_notice() {
	if ( ! function_exists( 'get_current_screen' ) || ! current_user_can( 'manage_options' ) ) { return; }
	$screen = get_current_screen();
	if ( ! $screen || 'edit-products' !== $screen->id ) { return; }
	if ( isset( $_GET['catalog_result'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ok = 'success' === sanitize_key( wp_unslash( $_GET['catalog_result'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$n  = isset( $_GET['catalog_created'] ) ? absint( $_GET['catalog_created'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice ' . ( $ok ? 'notice-success' : 'notice-error' ) . ' is-dismissible"><p>' . esc_html( $ok ? sprintf( 'VIPUL pipe catalog installed (%d new products). Next: open each product, set a Featured Image and the prices in Product Master.', $n ) : 'Some catalog items could not be created. Existing products were not changed; please try again.' ) . '</p></div>';
	}
	if ( raghushree_count_products() > 0 ) { return; }
	?><div class="notice notice-warning"><p><strong><?php esc_html_e( 'No products yet.', 'raghushree' ); ?></strong> <?php esc_html_e( 'Install the VIPUL pipe catalog (PVC Tubing, PVC Suction Pipes, Lay Flat Pipes, Industrial Hoses — 11 products) with one click, or add products manually with "Add New Product".', 'raghushree' ); ?></p><p><?php raghushree_catalog_install_form( __( 'Install VIPUL pipe catalog now', 'raghushree' ), admin_url( 'edit.php?post_type=products' ) ); ?></p></div><?php
}
add_action( 'admin_notices', 'raghushree_catalog_empty_products_notice' );
