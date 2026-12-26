<?php
/**
 * Idempotent Theme Content Seeder (Core Pages) + Admin Setup Screen — VIPUL Pipes theme.
 *
 * Seeds only the Home, About, Contact and Products pages. Pipe categories and products
 * are created by Products → New Catalog Setup (inc/catalog-v2.php), never invented here.
 *
 * @package VIPUL_Pipes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Seed default pages idempotently. Never overwrites existing user-edited posts.
 *
 * @param bool $force Whether triggered manually from the admin setup button.
 * @return void
 */
function raghushree_seed_initial_content( $force = false ) {
	if ( ! $force && get_option( 'vipul_pipes_seeded_v1' ) ) {
		return;
	}

	if ( ! post_type_exists( 'products' ) && function_exists( 'raghushree_register_content_types' ) ) {
		raghushree_register_content_types();
	}

	$core_pages = array(
		'home'     => array(
			'title'    => 'VIPUL Pipes (विपुल पाइप्स)',
			'template' => '',
		),
		'products' => array(
			'title'    => 'Products',
			'template' => 'page-templates/template-products.php',
		),
		'about'    => array(
			'title'    => 'About VIPUL Pipes',
			'template' => 'page-templates/template-about.php',
		),
		'contact'  => array(
			'title'    => 'Contact',
			'template' => 'page-templates/template-contact.php',
		),
	);

	$created_page_ids = array();
	foreach ( $core_pages as $slug => $page_cfg ) {
		$existing = get_page_by_path( $slug );
		if ( $existing instanceof WP_Post ) {
			$page_id = $existing->ID;
		} else {
			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page_cfg['title'],
					'post_name'    => $slug,
					'post_content' => '',
				)
			);
		}

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			$created_page_ids[ $slug ] = $page_id;
			if ( ! empty( $page_cfg['template'] ) ) {
				update_post_meta( $page_id, '_wp_page_template', $page_cfg['template'] );
			}
		}
	}

	// The VIPUL Pipes experience is the static front page (front-page.php).
	if ( ! empty( $created_page_ids['home'] ) && 'page' !== get_option( 'show_on_front' ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $created_page_ids['home'] );
	}

	update_option( 'vipul_pipes_seeded_v1', 1 );
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'raghushree_seed_initial_content' );

/**
 * Ensure initial seeding runs once even if the theme is activated via WP-CLI or DB config.
 *
 * @return void
 */
function raghushree_maybe_seed_on_init() {
	if ( ! get_option( 'vipul_pipes_seeded_v1' ) ) {
		raghushree_seed_initial_content( false );
	}
}
add_action( 'init', 'raghushree_maybe_seed_on_init', 30 );

/**
 * Flush rewrite rules once per rewrite revision (e.g. the `pipe-category` taxonomy slug)
 * so sites that updated the theme without re-activating it do not serve 404s.
 *
 * @return void
 */
function raghushree_maybe_flush_rewrites() {
	if ( '2' !== (string) get_option( 'vipul_pipes_rewrite_version' ) ) {
		flush_rewrite_rules();
		update_option( 'vipul_pipes_rewrite_version', '2' );
	}
}
add_action( 'init', 'raghushree_maybe_flush_rewrites', 40 );

/**
 * Appearance → VIPUL Pipes Setup admin page.
 *
 * @return void
 */
function raghushree_register_setup_admin_page() {
	add_theme_page(
		__( 'VIPUL Pipes Theme Setup', 'raghushree' ),
		__( 'VIPUL Pipes Setup', 'raghushree' ),
		'manage_options',
		'raghushree-setup',
		'raghushree_render_setup_admin_page'
	);
}
add_action( 'admin_menu', 'raghushree_register_setup_admin_page' );

/**
 * Render Appearance → VIPUL Pipes Setup page.
 *
 * @return void
 */
function raghushree_render_setup_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$synced = false;
	if ( isset( $_POST['raghushree_sync_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['raghushree_sync_nonce'] ) ), 'raghushree_manual_sync' ) ) {
		raghushree_seed_initial_content( true );
		$synced = true;
	}

	$company     = raghushree_get_company_info();
	$catalog_url = admin_url( 'edit.php?post_type=products&page=raghushree-catalog-setup' );
	$payment_url = admin_url( 'edit.php?post_type=products&page=raghushree-payment-setup' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'VIPUL Pipes Theme — Setup Guide', 'raghushree' ); ?></h1>
		<?php if ( $synced ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Core pages and rewrite rules synchronized.', 'raghushree' ); ?></p></div>
		<?php endif; ?>

		<div class="card" style="max-width:820px;margin-top:16px;">
			<h2><?php esc_html_e( '1. Company & contact details', 'raghushree' ); ?></h2>
			<p><strong><?php echo esc_html( $company['brand_name'] ); ?></strong> — <?php echo esc_html( $company['legal_name'] ); ?><br />
			<?php echo esc_html( $company['full_address'] ); ?><br />
			Email: <?php echo esc_html( $company['email'] ); ?> | Phone / WhatsApp: <?php echo esc_html( $company['phone'] ); ?></p>
			<p><a class="button" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'Edit in WordPress Customizer', 'raghushree' ); ?></a></p>
		</div>

		<div class="card" style="max-width:820px;margin-top:16px;">
			<h2><?php esc_html_e( '2. Pipe catalog', 'raghushree' ); ?></h2>
			<p><?php esc_html_e( 'Creates the four pipe categories (PVC Tubing, PVC Suction Pipes, Lay Flat Pipes, Industrial Hoses) and their products once. Existing products are never duplicated. Then add a Featured Image, pack sizes and prices in Product Master for each product.', 'raghushree' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( $catalog_url ); ?>"><?php esc_html_e( 'Open New Catalog Setup', 'raghushree' ); ?></a></p>
		</div>

		<div class="card" style="max-width:820px;margin-top:16px;">
			<h2><?php esc_html_e( '3. Online payment (Razorpay) & shipping', 'raghushree' ); ?></h2>
			<p><?php esc_html_e( 'This theme runs the paid flow: product page → quantity → delivery PIN → Razorpay. Activate the Raghushree Payments & Orders, Zoho Books and Zoho Stock plugins, then enter the Razorpay and Shiprocket credentials.', 'raghushree' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( $payment_url ); ?>"><?php esc_html_e( 'Open Payment & Shipping Setup', 'raghushree' ); ?></a></p>
		</div>

		<div class="card" style="max-width:820px;margin-top:16px;">
			<h2><?php esc_html_e( '4. Images', 'raghushree' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Products: edit a product under Products → All Products and set a Featured Image.', 'raghushree' ); ?></li>
				<li><?php esc_html_e( 'Home page photos & logo images: Appearance → Customize → VIPUL Pipes Page Images.', 'raghushree' ); ?></li>
				<li><?php esc_html_e( 'Header logo: Appearance → Customize → Site Identity → Logo (the built-in VIPUL logo is used until you upload one).', 'raghushree' ); ?></li>
			</ol>
		</div>

		<div class="card" style="max-width:820px;margin-top:16px;">
			<h2><?php esc_html_e( 'Sync default pages', 'raghushree' ); ?></h2>
			<p><?php esc_html_e( 'Safely creates any missing core pages (Home, Products, About, Contact) without overwriting existing pages.', 'raghushree' ); ?></p>
			<form method="post">
				<?php wp_nonce_field( 'raghushree_manual_sync', 'raghushree_sync_nonce' ); ?>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Sync Missing Pages', 'raghushree' ); ?></button>
			</form>
		</div>
	</div>
	<?php
}
