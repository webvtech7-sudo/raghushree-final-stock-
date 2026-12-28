<?php
/**
 * Raghushree Custom Industrial WordPress Theme — Bootstrap.
 *
 * Loads modular theme files by responsibility without duplicating logic.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Purchase flow for this site.
 *
 * 'quote' — product pages still check live Zoho stock and estimate shipping, but the
 *           delivery form creates a Zoho Books quotation only; no online payment.
 * 'pay'   — Razorpay checkout (not used on this site; the shared plugins support it
 *           for sister sites that sell online).
 *
 * The Raghushree Payments & Orders plugin (0.4.0+) reads this constant.
 */
if ( ! defined( 'RAGHUSHREE_CHECKOUT_FLOW' ) ) {
	define( 'RAGHUSHREE_CHECKOUT_FLOW', 'quote' );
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
