<?php
/** Fail safely when only one half of the rates-only integration has been upgraded. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function raghushree_rates_only_theme_ready() { return true; }
function raghushree_tax_pricing_theme_ready() { return true; }

/**
 * Purchase flow of this theme, declared by RAGHUSHREE_CHECKOUT_FLOW in functions.php:
 * 'quote' = delivery form creates a Zoho quotation only (no online payment, stock is still checked live);
 * 'pay'   = Razorpay checkout. The payments plugin reads the same constant (rgpay_quote_only()).
 */
function raghushree_checkout_flow() {
	return defined( 'RAGHUSHREE_CHECKOUT_FLOW' ) && 'quote' === RAGHUSHREE_CHECKOUT_FLOW ? 'quote' : 'pay';
}
function raghushree_quote_only_flow() {
	return 'quote' === raghushree_checkout_flow();
}

function raghushree_guard_legacy_payments() {
	// Plugins load before the theme. Disable the old worker and checkout if the old
	// automatic-Shiprocket plugin is still installed, including old queued events.
	if ( ! function_exists( 'rgpay_checkout_ready' ) || defined( 'RGPAY_TAX_PRICING_VERSION' ) ) { return; }
	remove_action( 'rgpay_fulfil_order', 'rgpay_fulfil_order' );
	remove_action( 'admin_post_rgpay_process', 'rgpay_admin_process' );
	remove_action( 'wp_ajax_rgpay_start_checkout', 'rgpay_start_checkout' );
	remove_action( 'wp_ajax_nopriv_rgpay_start_checkout', 'rgpay_start_checkout' );
	remove_filter( 'raghushree_quote_result', 'rgpay_quote_snapshot', 10 );
	add_action( 'admin_notices', 'raghushree_legacy_payment_notice' );
}
add_action( 'after_setup_theme', 'raghushree_guard_legacy_payments', 1 );

function raghushree_legacy_payment_notice() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	?><div class="notice notice-error"><p><?php esc_html_e( 'The installed Raghushree Payments plugin is outdated. Checkout is disabled to prevent incorrect totals. Install the matching GST-pricing plugin version.', 'raghushree' ); ?></p></div><?php
}

/** Quote-only theme with a payments plugin that predates quote requests: the form stays hidden and the admin is told why. */
function raghushree_guard_quote_flow() {
	if ( ! raghushree_quote_only_flow() || ! function_exists( 'rgpay_checkout_ready' ) || function_exists( 'rgpay_quote_only' ) ) { return; }
	remove_action( 'wp_ajax_rgpay_start_checkout', 'rgpay_start_checkout' );
	remove_action( 'wp_ajax_nopriv_rgpay_start_checkout', 'rgpay_start_checkout' );
	remove_filter( 'raghushree_quote_result', 'rgpay_quote_snapshot', 10 );
	add_action( 'admin_notices', 'raghushree_quote_flow_notice' );
}
add_action( 'after_setup_theme', 'raghushree_guard_quote_flow', 2 );

function raghushree_quote_flow_notice() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	?><div class="notice notice-error"><p><?php esc_html_e( 'This theme runs in quote-only mode, but the installed Raghushree Payments & Orders plugin is older than 0.4.0 and cannot save quotation requests. Online payment has been disabled; update the plugin to enable the quotation form.', 'raghushree' ); ?></p></div><?php
}
