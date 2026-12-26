<?php
/**
 * VIPUL Pipes (विपुल पाइप्स) WordPress Theme — Bootstrap.
 *
 * Sister theme of the Raghushree theme: same engine (products CPT, Product Master,
 * shipping quotes, payment compatibility layer), but branded for VIPUL Pipes and
 * running the paid Razorpay checkout flow.
 *
 * Function names keep the `raghushree_` prefix on purpose so the shared plugins
 * (Raghushree Payments & Orders, Zoho Books, Zoho Stock, Account) work unchanged.
 *
 * @package VIPUL_Pipes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Purchase flow for this site.
 *
 * 'pay'   — product page → quantity → delivery PIN → Razorpay payment (this theme).
 * 'quote' — quotation-only flow (used by the Raghushree raw-materials theme/site).
 *
 * The Raghushree Payments & Orders plugin (0.4.0+) reads this constant.
 */
if ( ! defined( 'RAGHUSHREE_CHECKOUT_FLOW' ) ) {
	define( 'RAGHUSHREE_CHECKOUT_FLOW', 'pay' );
}

$raghushree_includes = array(
	'inc/image-placeholders.php',
	'inc/helpers.php',
	'inc/setup.php',
	'inc/enqueue.php',
	'inc/custom-post-types.php',
	'inc/custom-fields.php',
	'inc/product-sections.php',
	'inc/admin-meta-boxes.php',
	'inc/product-master.php',
	'inc/catalog-v2.php',
	'inc/payment-settings.php',
	'inc/payment-compat.php',
	'inc/shipping-quotes.php',
	'inc/template-functions.php',
	'inc/vipul-pipes.php',
	'inc/seo-meta.php',
	'inc/schema.php',
	'inc/seed-data.php',
);

foreach ( $raghushree_includes as $raghushree_file ) {
	$raghushree_path = get_template_directory() . '/' . $raghushree_file;
	if ( file_exists( $raghushree_path ) ) {
		require_once $raghushree_path;
	}
}
