<?php
/**
 * Plugin Name: Raghushree Zoho Stock & Custom Quantity
 * Description: Replaces the fixed kg dropdown with a custom kg input that is checked live against Zoho Books / Zoho Inventory stock. Quantities up to the available stock pay online through the existing Razorpay checkout; paid orders are committed in Zoho as confirmed Sales Orders. No theme changes.
 * Version: 0.2.0
 * Requires PHP: 8.0
 */
// Needs the Raghushree Payments and Raghushree Zoho Books plugins active. Checked at runtime (admin notice + fail-closed)
// rather than via a "Requires Plugins" header, so WordPress never greys out Activate when those plugin folders carry a different name.
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'RGZS_VERSION', '0.1.0' );
define( 'RGZS_OPTION', 'raghushree_zoho_stock_settings' );
define( 'RGZS_LEDGER', 'rgzs_reservations' );
define( 'RGZS_SCOPES', 'ZohoBooks.contacts.READ,ZohoBooks.contacts.CREATE,ZohoBooks.contacts.UPDATE,ZohoBooks.estimates.READ,ZohoBooks.estimates.CREATE,ZohoBooks.estimates.UPDATE,ZohoBooks.settings.READ,ZohoBooks.items.READ,ZohoBooks.salesorders.READ,ZohoBooks.salesorders.CREATE,ZohoBooks.salesorders.UPDATE' );

/* ------------------------------------------------------------------ *
 * Settings and small helpers.
 * ------------------------------------------------------------------ */

function rgzs_defaults() {
	return array(
		'enabled' => false, 'show_stock' => true,
		'min_kg' => '1', 'step_kg' => '1', 'max_kg' => '0',
		'cache_seconds' => 30, 'stock_field' => 'auto', 'warehouse_id' => '',
		'after_paid' => 'salesorder', 'reserve_hours' => 72, 'pending_minutes' => 30,
		'shipping_mode' => 'shiprocket_fallback', 'ship_rate_paise' => 0, 'shiprocket_max_kg' => '0', 'price_source' => 'packs_first',
		'bag_kg' => '25', 'bag_length_cm' => '', 'bag_width_cm' => '', 'bag_height_cm' => '',
	);
}
function rgzs_settings() { $v = get_option( RGZS_OPTION, array() ); return array_merge( rgzs_defaults(), is_array( $v ) ? $v : array() ); }
function rgzs_limit( $v, $n ) { return function_exists( 'mb_substr' ) ? mb_substr( (string) $v, 0, $n ) : substr( (string) $v, 0, $n ); }
function rgzs_text( $v, $max = 100 ) { return is_scalar( $v ) ? rgzs_limit( sanitize_text_field( trim( wp_unslash( (string) $v ) ) ), $max ) : ''; }
/** Positive decimal with up to 3 places, returned as the original string or '' when blank/invalid. */
function rgzs_decimal( $v, $max ) { $v = is_scalar( $v ) ? trim( wp_unslash( (string) $v ) ) : ''; if ( '' === $v ) { return ''; } return preg_match( '/^\d{1,6}(?:\.\d{1,3})?$/D', $v ) && (float) $v <= $max ? $v : ''; }
/** "85.50" -> 8550. Blank -> 0. Invalid -> false. */
function rgzs_rupees_to_paise( $v ) { $v = is_scalar( $v ) ? trim( (string) $v ) : ''; if ( '' === $v ) { return 0; } if ( ! preg_match( '/^(\d{1,8})(?:\.(\d{1,2}))?$/D', $v, $m ) ) { return false; } return (int) $m[1] * 100 + (int) str_pad( $m[2] ?? '', 2, '0' ); }
/** "12.5" -> 12500 grams. Invalid -> false. */
function rgzs_kg_to_grams( $v ) { $v = is_scalar( $v ) ? trim( (string) $v ) : ''; if ( ! preg_match( '/^(\d{1,6})(?:\.(\d{1,3}))?$/D', $v, $m ) ) { return false; } return (int) $m[1] * 1000 + (int) str_pad( $m[2] ?? '', 3, '0' ); }
function rgzs_format_kg( $grams ) { $s = number_format( (int) $grams / 1000, 3, '.', '' ); return rtrim( rtrim( $s, '0' ), '.' ); }
/** Integer-paise price for a quantity: rate per kg x grams, rounded half up. */
function rgzs_product_paise( $rate_paise_per_kg, $grams ) { return intdiv( (int) $rate_paise_per_kg * (int) $grams + 500, 1000 ); }
/** Virtual option key used in place of the theme's fixed pack keys ("5kg", "packet_2"). */
function rgzs_option_grams( $option ) { return is_string( $option ) && preg_match( '/^custom_([1-9][0-9]{0,8})g$/D', $option, $m ) ? (int) $m[1] : 0; }
function rgzs_log( $message ) {
	$logs = get_option( 'rgzs_logs', array() ); if ( ! is_array( $logs ) ) { $logs = array(); }
	$logs[] = array( 'utc' => gmdate( 'Y-m-d H:i:s' ), 'message' => rgzs_limit( wp_strip_all_tags( (string) $message ), 600 ) );
	if ( count( $logs ) > 100 ) { $logs = array_slice( $logs, -100 ); }
	update_option( 'rgzs_logs', $logs, false );
}

/* ------------------------------------------------------------------ *
 * Per-product configuration (meta box data).
 * ------------------------------------------------------------------ */

function rgzs_product_defaults() { return array( 'enabled' => 'inherit', 'item_id' => '', 'item_name' => '', 'item_unit' => '', 'kg_per_unit' => '1', 'rate_paise' => 0, 'ship_rate_paise' => 0, 'min_kg' => '' ); }
function rgzs_product_meta( $pid ) { $m = get_post_meta( $pid, '_rgzs_product', true ); return array_merge( rgzs_product_defaults(), is_array( $m ) ? $m : array() ); }
function rgzs_is_product_post( $pid ) {
	$post = get_post( $pid ); if ( ! $post ) { return false; }
	if ( 'products' === $post->post_type ) { return true; }
	return 'page' === $post->post_type && 'page-templates/template-product-detail.php' === get_page_template_slug( $post );
}
/** Custom quantity applies to polymer-type products that have a Zoho item mapped and are not switched off. */
function rgzs_product_enabled( $pid ) {
	$s = rgzs_settings(); if ( empty( $s['enabled'] ) || ! $pid || ! function_exists( 'raghushree_product_commerce' ) ) { return false; }
	$m = rgzs_product_meta( $pid ); if ( 'no' === $m['enabled'] || '' === (string) $m['item_id'] ) { return false; }
	$c = raghushree_product_commerce( $pid ); if ( 'pipe' === ( $c['type'] ?? 'polymer' ) ) { return false; }
	return rgzs_is_product_post( $pid );
}
function rgzs_product_rules( $pid ) {
	$s = rgzs_settings(); $m = rgzs_product_meta( $pid );
	$min = rgzs_kg_to_grams( '' !== (string) $m['min_kg'] ? $m['min_kg'] : $s['min_kg'] ); $step = rgzs_kg_to_grams( $s['step_kg'] ); $max = rgzs_kg_to_grams( $s['max_kg'] );
	$step = $step > 0 ? $step : 1000; $min = $min > 0 ? $min : $step; $max = $max > 0 ? $max : 0;
	return array( 'min_g' => $min, 'step_g' => $step, 'max_g' => $max );
}

/* ------------------------------------------------------------------ *
 * Zoho API. Reuses the OAuth connection stored by the Zoho Books plugin
 * (one authorisation for both plugins). Reads bypass that plugin's test
 * mode stub so stock figures are always real; writes respect test mode.
 * ------------------------------------------------------------------ */

function rgzs_zoho_connected() {
	if ( ! function_exists( 'rgzb_settings' ) || ! function_exists( 'rgzb_get_token' ) || ! function_exists( 'rgzb_api_base' ) || ! function_exists( 'rgzb_token_store' ) ) { return false; }
	$s = rgzb_settings(); $t = rgzb_token_store();
	return ! empty( $s['client_id'] ) && ! empty( $s['client_secret'] ) && ! empty( $s['accounts_url'] ) && ! empty( $s['api_base'] ) && ! empty( $s['organization_id'] ) && ! empty( $t['refresh_token'] );
}
/** Human-readable reasons why custom quantity is not live — globally and, when $pid is given, for that product. Empty array = live. */
function rgzs_blockers( $pid = 0 ) {
	$s = rgzs_settings(); $out = array();
	if ( empty( $s['enabled'] ) ) { $out[] = 'Global switch is off: tick "Enable" on Products → Custom Quantity and click Save settings.'; }
	if ( ! function_exists( 'rgpay_settings' ) ) { $out[] = 'The "Raghushree Payments & Orders" plugin is not active.'; }
	if ( ! function_exists( 'rgzb_get_token' ) ) { $out[] = 'The "Raghushree Zoho Books" plugin is not active.'; }
	elseif ( ! rgzs_zoho_connected() ) { $out[] = 'Zoho is not connected: complete Settings → Raghushree Zoho Books (client ID/secret, accounts URL, API base, organisation ID, then exchange an authorisation code).'; }
	foreach ( array( 'raghushree_master_variations', 'raghushree_product_commerce', 'raghushree_tax_paise' ) as $fn ) { if ( ! function_exists( $fn ) ) { $out[] = 'The active theme has no ' . $fn . '() — upload the current Raghushree theme and make sure it is the active theme.'; } }
	if ( $pid ) {
		$m = rgzs_product_meta( $pid );
		if ( ! rgzs_is_product_post( $pid ) ) { $out[] = 'This post is not a product or a product-detail page.'; }
		if ( '' === (string) $m['item_id'] ) { $out[] = 'No Zoho item is mapped: search, tick an item in the results, then click Update.'; }
		if ( 'no' === $m['enabled'] ) { $out[] = 'Custom quantity is set to "Off" for this product.'; }
		if ( function_exists( 'raghushree_product_commerce' ) ) { $c = raghushree_product_commerce( $pid ); if ( 'pipe' === ( $c['type'] ?? 'polymer' ) ) { $out[] = 'Pipe products keep their length options; custom kg applies to polymer products only.'; } }
		if ( function_exists( 'raghushree_master_variations' ) ) { $has = false; foreach ( raghushree_master_variations( $pid ) as $k => $row ) { if ( 'sample' !== $k && ! empty( $row['enabled'] ) ) { $has = true; break; } } if ( ! $has ) { $out[] = 'No pack is enabled in Product Master: the theme hides the order form until one pack has a price and measurements.'; } }
	}
	return $out;
}
/** Fail closed: without the payments plugin, the theme pricing helpers and a Zoho connection, the dropdown stays as it is. */
function rgzs_ready() {
	$s = rgzs_settings();
	return ! empty( $s['enabled'] ) && function_exists( 'rgpay_settings' ) && function_exists( 'raghushree_master_variations' ) && function_exists( 'raghushree_product_commerce' ) && function_exists( 'raghushree_tax_paise' ) && rgzs_zoho_connected();
}
function rgzs_api( $method, $path, $body = null, $params = array(), $retry = true ) {
	if ( ! rgzs_zoho_connected() ) { return array( 'code' => -1, 'message' => 'Zoho Books is not connected. Complete setup in the Zoho Books plugin first.' ); }
	$s = rgzb_settings(); $token = rgzb_get_token();
	if ( ! $token ) { return array( 'code' => -1, 'message' => 'No Zoho access token. Re-authorize in the Zoho Books plugin.' ); }
	$method = strtoupper( $method );
	$url = rgzb_api_base( $s ) . $path . '?' . http_build_query( array_merge( $params, array( 'organization_id' => $s['organization_id'] ) ) );
	$args = array( 'method' => $method, 'timeout' => 20, 'redirection' => 0, 'headers' => array( 'Authorization' => 'Zoho-oauthtoken ' . $token, 'Accept' => 'application/json', 'Content-Type' => 'application/json' ) );
	if ( null !== $body && 'GET' !== $method ) { $args['body'] = wp_json_encode( $body ); }
	$response = wp_remote_request( $url, $args );
	if ( is_wp_error( $response ) ) { rgzs_log( $method . ' ' . $path . ' transport error: ' . $response->get_error_message() ); return array( 'code' => -1, 'message' => $response->get_error_message() ); }
	$http = (int) wp_remote_retrieve_response_code( $response );
	$payload = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $payload ) ) { $payload = array( 'code' => $http ?: -1, 'message' => 'Non-JSON response (HTTP ' . $http . ')' ); }
	$payload['_http'] = $http; $code = $payload['code'] ?? 0;
	if ( $retry && ( 401 === $http || 'INVALID_OAUTHTOKEN' === $code ) ) { rgzb_get_token( true ); return rgzs_api( $method, $path, $body, $params, false ); }
	if ( 57 === (int) $code ) { $payload['message'] = 'Zoho denied this call (code 57: scope missing). Re-authorize the Zoho connection with the scopes listed on the Custom Quantity screen.'; }
	if ( is_numeric( $code ) && 0 !== (int) $code ) { rgzs_log( $method . ' ' . $path . ' -> ' . wp_json_encode( array( 'code' => $code, 'message' => $payload['message'] ?? '' ) ) ); }
	return $payload;
}

/**
 * Pick the sellable quantity from a Zoho item. "auto" takes the most
 * conservative of the accounting and physical figures, preferring
 * "available for sale" (stock on hand minus committed sales orders).
 */
function rgzs_extract_available( $item, $field = 'auto', $warehouse_id = '' ) {
	if ( ! is_array( $item ) ) { return null; }
	$src = $item;
	if ( '' !== (string) $warehouse_id && ! empty( $item['warehouses'] ) && is_array( $item['warehouses'] ) ) {
		$src = null;
		foreach ( $item['warehouses'] as $w ) {
			if ( ! is_array( $w ) || (string) ( $w['warehouse_id'] ?? '' ) !== (string) $warehouse_id ) { continue; }
			$src = array(); foreach ( $w as $k => $v ) { $src[ 0 === strpos( (string) $k, 'warehouse_' ) ? substr( $k, 10 ) : $k ] = $v; }
			break;
		}
		if ( null === $src ) { return null; }
	}
	if ( 'auto' !== $field ) { return isset( $src[ $field ] ) && is_numeric( $src[ $field ] ) ? (float) $src[ $field ] : null; }
	foreach ( array( array( 'available_for_sale_stock', 'actual_available_for_sale_stock' ), array( 'available_stock', 'actual_available_stock' ), array( 'stock_on_hand', 'actual_stock_on_hand' ) ) as $pair ) {
		$values = array(); foreach ( $pair as $k ) { if ( isset( $src[ $k ] ) && is_numeric( $src[ $k ] ) ) { $values[] = (float) $src[ $k ]; } }
		if ( $values ) { return min( $values ); }
	}
	return null;
}
function rgzs_item_cache_key( $item_id ) { return 'rgzs_item_' . md5( (string) $item_id ); }
/** Item snapshot: stock, selling rate, unit. Cached briefly for page views; quotes and checkout pass $fresh = true. */
function rgzs_fetch_item( $item_id, $fresh = false, $cache_only = false ) {
	$item_id = (string) $item_id; if ( '' === $item_id ) { return array( 'ok' => false, 'error' => 'No Zoho item is mapped to this product.' ); }
	$key = rgzs_item_cache_key( $item_id ); $s = rgzs_settings();
	if ( ! $fresh ) { $cached = get_transient( $key ); if ( is_array( $cached ) ) { return $cached; } }
	if ( $cache_only ) { return array( 'ok' => false, 'error' => 'pending', 'fetched_utc' => 0 ); } // Page render never waits on Zoho; the browser fetches next.
	$res = rgzs_api( 'GET', '/items/' . rawurlencode( $item_id ) );
	if ( empty( $res['item'] ) || ! is_array( $res['item'] ) ) {
		$out = array( 'ok' => false, 'error' => 'Zoho item lookup failed: ' . ( $res['message'] ?? 'unknown error' ), 'fetched_utc' => time() );
		set_transient( $key, $out, 15 ); return $out;
	}
	$item = $res['item']; $available = rgzs_extract_available( $item, $s['stock_field'], (string) $s['warehouse_id'] );
	$out = array( 'ok' => null !== $available && 'inactive' !== ( $item['status'] ?? '' ), 'available_units' => (float) $available, 'rate' => isset( $item['rate'] ) && is_numeric( $item['rate'] ) ? (float) $item['rate'] : 0.0, 'name' => rgzs_text( $item['name'] ?? '', 200 ), 'unit' => rgzs_text( $item['unit'] ?? '', 20 ), 'sku' => rgzs_text( $item['sku'] ?? '', 50 ), 'status' => rgzs_text( $item['status'] ?? '', 20 ), 'fetched_utc' => time(), 'error' => '' );
	if ( null === $available ) { $out['error'] = 'This Zoho item has no stock figures. Enable inventory tracking for it in Zoho Books / Inventory.'; }
	elseif ( 'inactive' === ( $item['status'] ?? '' ) ) { $out['error'] = 'This Zoho item is inactive.'; }
	set_transient( $key, $out, max( 5, (int) $s['cache_seconds'] ) );
	return $out;
}
function rgzs_rate_paise_per_kg( $meta, $item ) {
	if ( (int) $meta['rate_paise'] > 0 ) { return (int) $meta['rate_paise']; }
	$kpu = (float) $meta['kg_per_unit']; if ( $kpu <= 0 ) { $kpu = 1; }
	return (int) round( (float) ( $item['rate'] ?? 0 ) * 100 / $kpu );
}
/** ₹/kg tiers derived from the enabled Product Master packs: 5 kg ₹1000 → ₹200/kg from 0 kg, 25 kg ₹4500 → ₹180/kg from 25 kg, … */
function rgzs_pack_tiers( $pid ) {
	if ( ! function_exists( 'raghushree_master_variations' ) ) { return array(); }
	$tiers = array();
	foreach ( raghushree_master_variations( $pid ) as $key => $row ) {
		if ( 'sample' === $key || empty( $row['enabled'] ) || (int) ( $row['price_paise'] ?? 0 ) <= 0 || ! preg_match( '/^(\d+(?:\.\d+)?)kg$/', (string) $key, $mm ) || (float) $mm[1] <= 0 ) { continue; }
		$tiers[] = array( 'min_g' => (int) round( (float) $mm[1] * 1000 ), 'rate_paise_per_kg' => (int) round( (int) $row['price_paise'] / (float) $mm[1] ), 'label' => (string) $row['label'] );
	}
	usort( $tiers, function ( $a, $b ) { return $a['min_g'] <=> $b['min_g']; } );
	if ( $tiers ) { $tiers[0]['min_g'] = 0; } // The smallest pack's ₹/kg also prices quantities below that pack size.
	return array_values( $tiers );
}
/**
 * Price source for a product, as ascending ₹/kg tiers. Order: the product's own "Price per kg" override, then (by setting)
 * Product Master pack prices before or after the Zoho item's selling rate. Empty tiers = no price known.
 */
function rgzs_pricing( $pid, $meta, $item ) {
	if ( (int) $meta['rate_paise'] > 0 ) { return array( 'source' => 'override', 'tiers' => array( array( 'min_g' => 0, 'rate_paise_per_kg' => (int) $meta['rate_paise'] ) ) ); }
	$kpu = (float) $meta['kg_per_unit']; if ( $kpu <= 0 ) { $kpu = 1; }
	$zoho_rate = (int) round( (float) ( $item['rate'] ?? 0 ) * 100 / $kpu );
	$zoho = $zoho_rate > 0 ? array( array( 'min_g' => 0, 'rate_paise_per_kg' => $zoho_rate ) ) : array();
	$packs = rgzs_pack_tiers( $pid );
	$order = 'zoho_first' === ( rgzs_settings()['price_source'] ?? 'packs_first' ) ? array( 'zoho' => $zoho, 'packs' => $packs ) : array( 'packs' => $packs, 'zoho' => $zoho );
	foreach ( $order as $source => $tiers ) { if ( $tiers ) { return array( 'source' => $source, 'tiers' => $tiers ); } }
	return array( 'source' => 'none', 'tiers' => array() );
}
/** ₹/kg (paise) that applies to $grams: the highest tier whose minimum is reached; 0 when no price is known. */
function rgzs_rate_for_grams( $tiers, $grams ) {
	$rate = 0; foreach ( (array) $tiers as $t ) { if ( (int) $t['min_g'] <= (int) $grams ) { $rate = (int) $t['rate_paise_per_kg']; } else { break; } }
	return $rate;
}
/** Available grams for a product = Zoho available (converted to kg) minus local holds for paid/pending orders. */
function rgzs_product_stock( $pid, $fresh = false, $cache_only = false ) {
	if ( ! rgzs_product_enabled( $pid ) ) { return array( 'ok' => false, 'error' => 'Custom quantity is not enabled for this product.' ); }
	$m = rgzs_product_meta( $pid ); $item = rgzs_fetch_item( $m['item_id'], $fresh, $cache_only );
	if ( empty( $item['ok'] ) ) { return array( 'ok' => false, 'error' => $item['error'] ?? 'Stock unavailable.', 'item_id' => $m['item_id'] ); }
	$kpu = (float) $m['kg_per_unit']; if ( $kpu <= 0 ) { $kpu = 1; }
	$zoho_g = max( 0, (int) floor( $item['available_units'] * $kpu * 1000 + 0.000001 ) );
	$reserved_g = rgzs_reserved_grams( $m['item_id'] ); $pricing = rgzs_pricing( $pid, $m, $item );
	return array( 'ok' => true, 'item_id' => (string) $m['item_id'], 'item_name' => $item['name'], 'unit' => $item['unit'], 'kg_per_unit' => $kpu, 'zoho_g' => $zoho_g, 'reserved_g' => $reserved_g, 'available_g' => max( 0, $zoho_g - $reserved_g ), 'pricing' => $pricing, 'rate_paise_per_kg' => rgzs_rate_for_grams( $pricing['tiers'], 0 ), 'fetched_utc' => (int) $item['fetched_utc'] );
}

/* ------------------------------------------------------------------ *
 * Local reservation ledger. Zoho only learns about an order once the
 * sales order is confirmed, so quantities are held here in between:
 * "pending" while the customer pays, "paid" until Zoho is updated.
 * ------------------------------------------------------------------ */

function rgzs_ledger() { $v = get_option( RGZS_LEDGER, array() ); return is_array( $v ) ? $v : array(); }
function rgzs_ledger_prune( $ledger ) {
	$now = time();
	foreach ( $ledger as $id => $row ) {
		if ( ! is_array( $row ) ) { unset( $ledger[ $id ] ); continue; }
		$status = $row['status'] ?? ''; $expires = (int) ( $row['expires'] ?? 0 );
		if ( in_array( $status, array( 'pending', 'paid' ), true ) && $expires && $expires <= $now ) { $ledger[ $id ]['status'] = 'expired'; $ledger[ $id ]['updated'] = $now; $status = 'expired'; }
		$seen = (int) ( $ledger[ $id ]['updated'] ?? $ledger[ $id ]['utc'] ?? 0 );
		if ( in_array( $status, array( 'synced', 'released', 'expired' ), true ) && $seen < $now - 14 * DAY_IN_SECONDS ) { unset( $ledger[ $id ] ); }
	}
	return $ledger;
}
function rgzs_reserved_grams( $item_id ) {
	$sum = 0; $now = time();
	foreach ( rgzs_ledger() as $row ) {
		if ( is_array( $row ) && (string) ( $row['item_id'] ?? '' ) === (string) $item_id && in_array( $row['status'] ?? '', array( 'pending', 'paid' ), true ) && (int) ( $row['expires'] ?? 0 ) > $now ) { $sum += (int) $row['grams']; }
	}
	return $sum;
}
/** Short exclusive lock so two checkouts cannot both read the ledger before either writes it. */
function rgzs_with_ledger( callable $fn ) {
	$acquired = false;
	for ( $i = 0; $i < 20; $i++ ) {
		if ( add_option( 'rgzs_ledger_lock', '1', '', false ) ) { update_option( 'rgzs_ledger_lock_at', time(), false ); $acquired = true; break; }
		$at = (int) get_option( 'rgzs_ledger_lock_at', 0 ); if ( $at && $at < time() - 10 ) { delete_option( 'rgzs_ledger_lock' ); continue; }
		usleep( 50000 );
	}
	try {
		wp_cache_delete( RGZS_LEDGER, 'options' );
		$ledger = rgzs_ledger_prune( rgzs_ledger() );
		$result = $fn( $ledger );
		update_option( RGZS_LEDGER, $ledger, false );
	} finally {
		if ( $acquired ) { delete_option( 'rgzs_ledger_lock' ); }
	}
	return $result;
}
function rgzs_ledger_set( $order_id, $fields ) {
	return rgzs_with_ledger( function ( array &$ledger ) use ( $order_id, $fields ) {
		$row = isset( $ledger[ $order_id ] ) && is_array( $ledger[ $order_id ] ) ? $ledger[ $order_id ] : array( 'utc' => time() );
		$ledger[ $order_id ] = array_merge( $row, $fields, array( 'updated' => time() ) );
		return $ledger[ $order_id ];
	} );
}
/** A customer who abandons Razorpay and starts again should not be blocked by their own hold. */
function rgzs_release_pending_for( $email_hash ) {
	rgzs_with_ledger( function ( array &$ledger ) use ( $email_hash ) {
		foreach ( $ledger as $id => $row ) { if ( is_array( $row ) && 'pending' === ( $row['status'] ?? '' ) && ( $row['email_hash'] ?? '' ) === $email_hash ) { $ledger[ $id ]['status'] = 'released'; $ledger[ $id ]['updated'] = time(); } }
		return true;
	} );
}

/* ------------------------------------------------------------------ *
 * Shipping for arbitrary weights. Package dimensions are scaled from the
 * product's largest configured pack (or the default bag in settings).
 * ------------------------------------------------------------------ */

function rgzs_payment_settings() { $v = function_exists( 'rgpay_settings' ) ? rgpay_settings() : get_option( 'raghushree_payment_settings', array() ); return is_array( $v ) ? $v : array(); }
/** The largest Product Master pack with weight and measurements (else the global bag), used as the shipping unit. */
function rgzs_reference_pack( $pid ) {
	$ref = null;
	if ( function_exists( 'raghushree_master_variations' ) ) {
		foreach ( raghushree_master_variations( $pid ) as $key => $row ) {
			if ( ! is_array( $row ) || ! preg_match( '/^(\d+)kg$/D', (string) $key, $m ) ) { continue; }
			$ok = true; foreach ( array( 'weight_kg', 'length_cm', 'width_cm', 'height_cm' ) as $f ) { if ( ! isset( $row[ $f ] ) || ! is_numeric( $row[ $f ] ) || (float) $row[ $f ] <= 0 ) { $ok = false; break; } }
			if ( $ok && ( null === $ref || (int) $m[1] > $ref['nominal_kg'] ) ) { $ref = array( 'nominal_kg' => (int) $m[1], 'weight_kg' => (float) $row['weight_kg'], 'length_cm' => (float) $row['length_cm'], 'width_cm' => (float) $row['width_cm'], 'height_cm' => (float) $row['height_cm'] ); }
		}
	}
	if ( null === $ref ) {
		$s = rgzs_settings();
		if ( (float) $s['bag_kg'] > 0 && (float) $s['bag_length_cm'] > 0 && (float) $s['bag_width_cm'] > 0 && (float) $s['bag_height_cm'] > 0 ) { $ref = array( 'nominal_kg' => (float) $s['bag_kg'], 'weight_kg' => (float) $s['bag_kg'], 'length_cm' => (float) $s['bag_length_cm'], 'width_cm' => (float) $s['bag_width_cm'], 'height_cm' => (float) $s['bag_height_cm'] ); }
	}
	return $ref;
}
/** One parcel holding $grams of product, scaled from the reference pack (weight pro rata, bags stacked in height). */
function rgzs_parcel_dims( $ref, $grams ) {
	$nominal_g = $ref['nominal_kg'] * 1000; $bags = max( 1, (int) ceil( $grams / $nominal_g ) );
	return array( 'weight_kg' => min( 99999, max( 0.1, round( $ref['weight_kg'] * $grams / $nominal_g, 3 ) ) ), 'length_cm' => $ref['length_cm'], 'width_cm' => $ref['width_cm'], 'height_cm' => min( 99999, round( $ref['height_cm'] * $bags, 1 ) ), 'bags' => $bags );
}
function rgzs_package_dims( $pid, $grams ) { $ref = rgzs_reference_pack( $pid ); return $ref ? rgzs_parcel_dims( $ref, $grams ) : null; }
/** Serviceability for one parcel. Memoised per request so identical bags cost a single call. */
function rgzs_shiprocket_query( $dims, $pin, $declared_paise, $pickup, $token ) {
	static $memo = array();
	$key = md5( wp_json_encode( array( $dims['weight_kg'], $dims['length_cm'], $dims['width_cm'], $dims['height_cm'], $pin, (int) $declared_paise ) ) );
	if ( isset( $memo[ $key ] ) ) { return $memo[ $key ]; }
	$query = array( 'pickup_postcode' => $pickup, 'delivery_postcode' => $pin, 'cod' => 0, 'weight' => $dims['weight_kg'], 'length' => $dims['length_cm'], 'breadth' => $dims['width_cm'], 'height' => $dims['height_cm'], 'declared_value' => number_format( (int) $declared_paise / 100, 2, '.', '' ) );
	$response = wp_remote_get( add_query_arg( $query, 'https://apiv2.shiprocket.in/v1/external/courier/serviceability/' ), array( 'timeout' => 15, 'redirection' => 0, 'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json' ) ) );
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) { return $memo[ $key ] = new WP_Error( 'courier_http', 'Courier rates unavailable.' ); }
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) || ! isset( $body['data'] ) || ! is_array( $body['data'] ) || ( isset( $body['currency'] ) && ( ! is_string( $body['currency'] ) || 'INR' !== strtoupper( trim( $body['currency'] ) ) ) ) ) { return $memo[ $key ] = new WP_Error( 'courier_response', 'Courier rates unavailable.' ); }
	$rate = raghushree_lowest_shipping_rate( $body['data'] );
	if ( false === $rate ) { return $memo[ $key ] = new WP_Error( 'no_rate', sprintf( 'No courier rate for a %s kg parcel to %s.', rtrim( rtrim( number_format( $dims['weight_kg'], 3, '.', '' ), '0' ), '.' ), $pin ) ); }
	return $memo[ $key ] = array( 'rate_paise' => (int) $rate['rate_paise'], 'courier_name' => (string) $rate['courier_name'], 'courier_id' => (string) $rate['courier_id'] );
}
/**
 * Shiprocket rate for the quantity. First as one consignment; when no courier takes that weight (B2C couriers stop
 * around 25–30 kg per package), as separate parcels of one bag each — 30 kg = a 25 kg bag plus a 5 kg bag — with the
 * per-parcel rates added up. Bags are quoted once each, so 110 kg costs two API calls, not five.
 */
function rgzs_shiprocket_rate( $pid, $grams, $pin, $declared_paise ) {
	if ( ! function_exists( 'raghushree_shiprocket_authenticate' ) || ! function_exists( 'raghushree_lowest_shipping_rate' ) ) { return new WP_Error( 'theme', 'Shipping helpers are unavailable.' ); }
	$ref = rgzs_reference_pack( $pid ); if ( ! $ref ) { return new WP_Error( 'package', 'No package dimensions configured.' ); }
	$dims = rgzs_parcel_dims( $ref, $grams );
	$s = rgzs_settings(); $max = (float) $s['shiprocket_max_kg'];
	$settings = rgzs_payment_settings();
	if ( empty( $settings['shiprocket_email'] ) || empty( $settings['shiprocket_password'] ) ) { return new WP_Error( 'config', 'Shiprocket is not configured.' ); }
	$pickup = isset( $settings['pickup_pincode'] ) ? (string) $settings['pickup_pincode'] : '208001';
	if ( ! preg_match( '/^[1-9][0-9]{5}$/D', $pickup ) ) { return new WP_Error( 'pickup', 'Pickup PIN is not configured.' ); }
	$token = raghushree_shiprocket_authenticate( $settings ); if ( is_wp_error( $token ) ) { return $token; }
	$combined = ( $max > 0 && $dims['weight_kg'] > $max ) ? new WP_Error( 'weight_limit', 'Above the courier weight limit.' ) : rgzs_shiprocket_query( $dims, $pin, $declared_paise, $pickup, $token );
	if ( ! is_wp_error( $combined ) ) { return $combined + array( 'source' => 'shiprocket', 'parcels' => 1 ); }
	if ( $dims['bags'] < 2 ) { return $combined; }
	$nominal_g = (int) round( $ref['nominal_kg'] * 1000 ); $full = intdiv( $grams, $nominal_g ); $rem_g = $grams % $nominal_g;
	$parcels = array(); if ( $full > 0 ) { $parcels[] = array( rgzs_parcel_dims( $ref, $nominal_g ), $full, $nominal_g ); } if ( $rem_g > 0 ) { $parcels[] = array( rgzs_parcel_dims( $ref, $rem_g ), 1, $rem_g ); }
	$total = 0; $names = array(); $courier_id = '';
	foreach ( $parcels as $row ) {
		list( $pd, $count, $pg ) = $row;
		if ( $max > 0 && $pd['weight_kg'] > $max ) { return new WP_Error( 'weight_limit', 'Above the courier weight limit.' ); }
		$r = rgzs_shiprocket_query( $pd, $pin, (int) round( $declared_paise * $pg / max( 1, $grams ) ), $pickup, $token );
		if ( is_wp_error( $r ) ) { return $r; }
		$total += $r['rate_paise'] * $count; $names[ $r['courier_name'] ] = true; if ( '' === $courier_id ) { $courier_id = $r['courier_id']; }
	}
	$n = $full + ( $rem_g > 0 ? 1 : 0 );
	return array( 'rate_paise' => $total, 'courier_name' => implode( ' / ', array_keys( $names ) ) . sprintf( ' (%d parcels)', $n ), 'courier_id' => $courier_id, 'source' => 'shiprocket', 'parcels' => $n );
}
function rgzs_shipping( $pid, $grams, $pin, $declared_paise ) {
	$s = rgzs_settings(); $m = rgzs_product_meta( $pid ); $mode = $s['shipping_mode'];
	$flat = (int) $m['ship_rate_paise'] > 0 ? (int) $m['ship_rate_paise'] : (int) $s['ship_rate_paise'];
	if ( 'none' === $mode ) { return array( 'rate_paise' => 0, 'courier_name' => 'Delivery arranged after payment', 'courier_id' => 'arranged', 'source' => 'none' ); }
	if ( 'shiprocket_fallback' === $mode ) {
		$sr = rgzs_shiprocket_rate( $pid, $grams, $pin, $declared_paise );
		if ( ! is_wp_error( $sr ) ) { return $sr; }
		$why = 'Shiprocket: ' . $sr->get_error_code() . ' — ' . $sr->get_error_message() . ' (' . rgzs_format_kg( $grams ) . ' kg to ' . $pin . ').';
		rgzs_log( 'shiprocket ' . $sr->get_error_code() . ' for ' . rgzs_format_kg( $grams ) . ' kg to ' . $pin . ( $flat > 0 ? ' - using flat rate' : ' - no flat rate set' ) );
	}
	if ( $flat > 0 ) { return array( 'rate_paise' => intdiv( $flat * $grams + 500, 1000 ), 'courier_name' => 'Freight at Rs ' . number_format( $flat / 100, 2 ) . '/kg', 'courier_id' => 'flat-rate', 'source' => 'flat' ); }
	return new WP_Error( 'no_rate', 'shiprocket_fallback' === $mode ? 'Shipping could not be calculated for this quantity and PIN right now. Please try again shortly.' : 'Shipping is not configured for custom quantities yet. Please try again later.', isset( $why ) ? $why . ' No flat ₹/kg fallback is set.' : 'No flat ₹/kg rate is set.' );
}

/* ------------------------------------------------------------------ *
 * Front end: quote (priority 5, ahead of the theme) and checkout start
 * (priority 5, ahead of the payments plugin). Both only act on custom
 * quantities and otherwise return so the existing handlers run untouched.
 * ------------------------------------------------------------------ */

function rgzs_post( $key ) { return isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? trim( wp_unslash( (string) $_POST[ $key ] ) ) : ''; }
function rgzs_fail( $message, $status = 400, $extra = array() ) { wp_send_json_error( array_merge( array( 'message' => $message ), $extra ), $status ); }
function rgzs_throttle( $prefix, $limit ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key = $prefix . substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 32 );
	$count = (int) get_transient( $key );
	if ( $count >= $limit ) { rgzs_fail( 'Too many requests. Please try again later.', 429 ); }
	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
}
function rgzs_virtual_pack( $pid, $grams, $quote, $ship, $commerce ) {
	$dims = rgzs_package_dims( $pid, $grams );
	return array( 'label' => rgzs_format_kg( $grams ) . ' kg', 'price_paise' => (int) $quote['product_paise'], 'enabled' => true, 'weight_kg' => $dims ? $dims['weight_kg'] : round( $grams / 1000, 3 ), 'length_cm' => $dims['length_cm'] ?? 0, 'width_cm' => $dims['width_cm'] ?? 0, 'height_cm' => $dims['height_cm'] ?? 0, 'gst_bps' => (int) $quote['product_gst_bps'], 'hsn' => (string) ( $commerce['hsn'] ?? '' ), 'product_type' => 'polymer', 'custom_grams' => $grams, 'shipping_source' => $ship['source'] );
}
function rgzs_quote_intercept() {
	$grams = rgzs_option_grams( rgzs_post( 'option' ) );
	if ( ! $grams ) { return; } // Fixed pack or sample: the theme handles it.
	check_ajax_referer( 'raghushree_shipping_quote', 'nonce' );
	rgzs_throttle( 'rsq_', 20 ); // Shares the theme's per-client counter.
	$pid = absint( rgzs_post( 'product_id' ) ); $pin = rgzs_post( 'pincode' );
	if ( ! rgzs_ready() || ! rgzs_product_enabled( $pid ) ) { rgzs_fail( 'Custom quantities are not available for this product right now.' ); }
	$post = get_post( $pid ); if ( ! $post || 'publish' !== $post->post_status ) { rgzs_fail( 'This product is not available.' ); }
	$rules = rgzs_product_rules( $pid );
	if ( $grams < $rules['min_g'] ) { rgzs_fail( sprintf( 'Minimum order is %s kg.', rgzs_format_kg( $rules['min_g'] ) ) ); }
	if ( 0 !== $grams % $rules['step_g'] ) { rgzs_fail( sprintf( 'Quantity must be in steps of %s kg.', rgzs_format_kg( $rules['step_g'] ) ) ); }
	if ( $rules['max_g'] && $grams > $rules['max_g'] ) { rgzs_fail( sprintf( 'Maximum online order is %s kg per order.', rgzs_format_kg( $rules['max_g'] ) ) ); }
	if ( ! preg_match( '/^[1-9][0-9]{5}$/D', $pin ) ) { rgzs_fail( 'Enter a valid six-digit delivery PIN code.' ); }
	$stock = rgzs_product_stock( $pid, true );
	if ( empty( $stock['ok'] ) ) { rgzs_fail( 'Live stock could not be checked right now. Please try again in a moment.', 502 ); }
	if ( $grams > $stock['available_g'] ) { rgzs_fail( $stock['available_g'] > 0 ? sprintf( 'Only %1$s kg is available right now. Please enter %1$s kg or less.', rgzs_format_kg( $stock['available_g'] ) ) : 'This product is out of stock right now.', 400, array( 'available_g' => (int) $stock['available_g'] ) ); }
	$rate = rgzs_rate_for_grams( $stock['pricing']['tiers'], $grams );
	if ( $rate < 1 ) { rgzs_log( 'quote_no_price', array( 'product_id' => $pid, 'hint' => 'Set a pack price in Product Master, a Price per kg in the Custom Quantity box, or a selling price on the Zoho item.' ) ); rgzs_fail( 'Pricing for this product is being confirmed. Please try again later.' ); }
	$commerce = raghushree_product_commerce( $pid );
	$product_paise = rgzs_product_paise( $rate, $grams );
	if ( $product_paise < 1 || $product_paise > 2000000000 ) { rgzs_fail( 'This quantity cannot be priced online.' ); }
	$ship = rgzs_shipping( $pid, $grams, $pin, $product_paise );
	if ( is_wp_error( $ship ) ) {
		$msg = $ship->get_error_message();
		if ( current_user_can( 'manage_options' ) ) { $msg .= ' [Admins only: ' . ( $ship->get_error_data() ?: 'shipping failed' ) . ' Set a flat ₹/kg under Products → Custom Quantity so heavy orders always get a price.]'; }
		rgzs_fail( $msg, 'no_rate' === $ship->get_error_code() ? 502 : 400 );
	}
	$gst_bps = max( 0, min( 10000, (int) ( $commerce['gst_bps'] ?? 1800 ) ) );
	$product_gst = raghushree_tax_paise( $product_paise, $gst_bps ); $shipping_gst = raghushree_tax_paise( $ship['rate_paise'], 1800 );
	$quote = array( 'rate_paise' => (int) $ship['rate_paise'], 'courier_name' => $ship['courier_name'], 'courier_id' => $ship['courier_id'], 'product_paise' => $product_paise, 'product_gst_paise' => $product_gst, 'product_gst_bps' => $gst_bps, 'shipping_gst_paise' => $shipping_gst, 'shipping_gst_bps' => 1800, 'total_paise' => $product_paise + $product_gst + (int) $ship['rate_paise'] + $shipping_gst, 'hsn' => (string) ( $commerce['hsn'] ?? '' ), 'product_name' => get_the_title( $post ), 'option_name' => rgzs_format_kg( $grams ) . ' kg', 'custom_kg' => rgzs_format_kg( $grams ), 'available_g' => (int) $stock['available_g'], 'rate_paise_per_kg' => $rate, 'tiers' => $stock['pricing']['tiers'] );
	$option = 'custom_' . $grams . 'g';
	$quote = apply_filters( 'raghushree_quote_result', $quote, $pid, $option, $pin ); // The payments snapshot filter ignores custom options; others may observe.
	if ( empty( $quote['checkout_token'] ) && rgzs_flow_ready() ) {
		$ps = rgzs_payment_settings();
		try { $token = bin2hex( random_bytes( 32 ) ); } catch ( Exception $e ) { $token = ''; }
		$snapshot = array( 'product_id' => $pid, 'option' => $option, 'pin' => $pin, 'quote' => $quote, 'pack' => rgzs_virtual_pack( $pid, $grams, $quote, $ship, $commerce ), 'mode' => $ps['mode'] ?? 'test', 'pickup_pincode' => $ps['pickup_pincode'] ?? '208001', 'quoted_utc' => gmdate( 'Y-m-d H:i:s' ), 'rgzs' => array( 'grams' => $grams, 'item_id' => $stock['item_id'], 'kg_per_unit' => $stock['kg_per_unit'], 'rate_paise_per_kg' => $rate, 'price_source' => $stock['pricing']['source'], 'zoho_g' => (int) $stock['zoho_g'], 'reserved_g' => (int) $stock['reserved_g'], 'ship_source' => $ship['source'] ) );
		if ( $token && set_transient( 'rgpay_q_' . hash( 'sha256', $token ), $snapshot, 15 * MINUTE_IN_SECONDS ) ) { $quote['checkout_token'] = $token; }
	}
	wp_send_json_success( $quote );
}
add_action( 'wp_ajax_raghushree_shipping_quote', 'rgzs_quote_intercept', 5 );
add_action( 'wp_ajax_nopriv_raghushree_shipping_quote', 'rgzs_quote_intercept', 5 );

/** Active flow readiness: Razorpay checkout on the VIPUL Pipes site, quotation request on the quote-only Raghushree site. */
function rgzs_flow_ready() {
	if ( function_exists( 'rgpay_flow_ready' ) ) { return (bool) rgpay_flow_ready(); }
	return function_exists( 'rgpay_checkout_ready' ) && rgpay_checkout_ready(); // Older payments plugin: payment flow only.
}
function rgzs_quote_only() { return function_exists( 'rgpay_quote_only' ) && rgpay_quote_only(); }

/**
 * Shared validation for a submitted custom-kg token (payment or quote request).
 * Returns null when the token is not a custom-kg snapshot (the payments plugin
 * handles fixed packs); fails the request on any inconsistency; otherwise returns
 * the validated parts, including a fresh live stock check.
 */
function rgzs_validate_submission( $flow ) {
	$token = rgzs_post( 'quote_token' );
	if ( ! preg_match( '/^[a-f0-9]{64}$/D', $token ) ) { return null; }
	$hash = hash( 'sha256', $token ); $snapshot = get_transient( 'rgpay_q_' . $hash );
	if ( ! is_array( $snapshot ) || empty( $snapshot['rgzs']['grams'] ) ) { return null; } // Fixed-pack snapshot: the payments plugin handles it.
	check_ajax_referer( 'raghushree_shipping_quote', 'nonce' );
	if ( 'quote' === $flow ) {
		if ( ! rgzs_quote_only() || ! function_exists( 'rgpay_quote_flow_ready' ) || ! rgpay_quote_flow_ready() || ! rgzs_ready() ) { rgzs_fail( 'Quotation requests are currently unavailable.' ); }
	} elseif ( ! function_exists( 'rgpay_checkout_ready' ) || ! rgpay_checkout_ready() || ! rgzs_ready() ) { rgzs_fail( 'Checkout is currently unavailable.' ); }
	if ( ! isset( $snapshot['quote'], $snapshot['pack'], $snapshot['product_id'], $snapshot['option'], $snapshot['pin'], $snapshot['mode'] ) ) { rgzs_fail( 'Your shipping quote expired. Please check shipping again.' ); }
	$s = rgzs_payment_settings(); $pid = (int) $snapshot['product_id']; $rz = $snapshot['rgzs']; $grams = (int) $rz['grams'];
	if ( ( 'quote' !== $flow && ( $s['mode'] ?? 'test' ) !== $snapshot['mode'] ) || ( $s['pickup_pincode'] ?? '208001' ) !== ( $snapshot['pickup_pincode'] ?? '' ) ) { rgzs_fail( 'Checkout settings changed. Please check shipping again.' ); }
	$post = get_post( $pid ); $meta = rgzs_product_meta( $pid );
	if ( ! $post || 'publish' !== $post->post_status || ! rgzs_product_enabled( $pid ) || (string) $meta['item_id'] !== (string) $rz['item_id'] ) { rgzs_fail( 'Product details changed. Please check shipping again.' ); }
	$customer = array( 'first_name' => rgpay_post_text( 'first_name', 50 ), 'last_name' => rgpay_post_text( 'last_name', 50 ), 'email' => sanitize_email( rgzs_post( 'email' ) ), 'phone' => rgzs_post( 'phone' ), 'address' => rgpay_post_text( 'address', 100 ), 'address_2' => rgpay_post_text( 'address_2', 100 ), 'city' => rgpay_post_text( 'city', 30 ), 'state' => rgpay_post_text( 'state', 50 ), 'pincode' => $snapshot['pin'] );
	if ( ! $customer['first_name'] || ! $customer['last_name'] || ! is_email( $customer['email'] ) || strlen( $customer['email'] ) > 100 || ! preg_match( '/^[6-9][0-9]{9}$/D', $customer['phone'] ) || ! $customer['address'] || ! $customer['city'] || ! $customer['state'] ) { rgzs_fail( 'Please complete the delivery details, including a valid email and 10-digit Indian mobile number.' ); }
	$quote = $snapshot['quote'];
	if ( ! isset( $quote['product_paise'], $quote['product_gst_paise'], $quote['rate_paise'], $quote['shipping_gst_paise'], $quote['total_paise'] ) || (int) $quote['product_paise'] !== (int) $snapshot['pack']['price_paise'] || (int) $quote['product_paise'] !== rgzs_product_paise( (int) $rz['rate_paise_per_kg'], $grams ) ) { rgzs_fail( 'Quote details are incomplete. Please check shipping again.' ); }
	$total = (int) $quote['product_paise'] + (int) $quote['product_gst_paise'] + (int) $quote['rate_paise'] + (int) $quote['shipping_gst_paise'];
	if ( $total !== (int) $quote['total_paise'] ) { rgzs_fail( 'Quote details are inconsistent. Please check shipping again.' ); }
	if ( $total < 100 || $total > 2000000000 ) { rgzs_fail( 'quote' === $flow ? 'This total cannot be quoted online. Please contact us.' : 'This total cannot be paid online. Please contact us.' ); }
	// Fresh stock check right before money changes hands (or the quotation is written).
	$email_hash = hash( 'sha256', strtolower( $customer['email'] ) );
	rgzs_release_pending_for( $email_hash );
	$stock = rgzs_product_stock( $pid, true );
	if ( empty( $stock['ok'] ) ) { rgzs_fail( 'Live stock could not be confirmed right now. Please try again in a moment.', 502 ); }
	if ( $grams > $stock['available_g'] ) { rgzs_fail( $stock['available_g'] > 0 ? sprintf( 'Only %1$s kg is available now. Please check shipping again with %1$s kg or less.', rgzs_format_kg( $stock['available_g'] ) ) : 'This product has just gone out of stock.', 400, array( 'available_g' => (int) $stock['available_g'] ) ); }
	$claim = 'rgpay_quote_' . $hash;
	if ( ! add_option( $claim, time(), '', false ) ) { rgzs_fail( 'This quote has already been used. Please check shipping again.' ); }
	delete_transient( 'rgpay_q_' . $hash );
	wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'rgpay_cleanup_quote_claim', array( $claim ) );
	return compact( 'snapshot', 'pid', 'rz', 'grams', 'customer', 'quote', 'total', 'email_hash', 'stock' );
}

/** Same contract as rgpay_start_checkout(), plus a fresh stock check and a payment hold. Produces a normal rgpay_order record. */
function rgzs_checkout_intercept() {
	$v = rgzs_validate_submission( 'pay' );
	if ( null === $v ) { return; }
	$snapshot = $v['snapshot']; $pid = $v['pid']; $rz = $v['rz']; $grams = $v['grams']; $customer = $v['customer']; $quote = $v['quote']; $total = $v['total']; $email_hash = $v['email_hash']; $s = rgzs_payment_settings();
	$order_id = wp_insert_post( array( 'post_type' => 'rgpay_order', 'post_status' => 'publish', 'post_title' => 'Pending order' ), true );
	if ( is_wp_error( $order_id ) || ! $order_id ) { rgzs_fail( 'Could not create the order. Please check shipping again.', 500 ); }
	try { $receipt_token = bin2hex( random_bytes( 32 ) ); } catch ( Exception $e ) { rgzs_fail( 'Could not start checkout. Please try again.', 500 ); }
	$record = array( 'snapshot' => $snapshot, 'customer' => $customer, 'total_paise' => $total, 'mode' => $snapshot['mode'], 'receipt_hash' => hash( 'sha256', $receipt_token ), 'created_utc' => gmdate( 'Y-m-d H:i:s' ), 'user_id' => get_current_user_id() );
	if ( ! add_post_meta( $order_id, '_rgpay_record', $record, true ) || ! add_post_meta( $order_id, '_rgpay_status', 'pending', true ) ) { rgzs_fail( 'Could not save the order. Please contact us.', 500 ); }
	add_post_meta( $order_id, '_rgpay_customer_email', $customer['email'], true );
	if ( get_current_user_id() ) { add_post_meta( $order_id, '_rgpay_user_id', get_current_user_id(), true ); }
	add_post_meta( $order_id, '_rgzs_custom', array( 'grams' => $grams, 'item_id' => (string) $rz['item_id'], 'kg_per_unit' => (float) $rz['kg_per_unit'], 'rate_paise_per_kg' => (int) $rz['rate_paise_per_kg'], 'ship_source' => (string) ( $rz['ship_source'] ?? '' ) ), true );
	wp_update_post( array( 'ID' => $order_id, 'post_title' => 'Order #' . $order_id ) );
	$pending_minutes = max( 5, (int) rgzs_settings()['pending_minutes'] );
	rgzs_ledger_set( $order_id, array( 'item_id' => (string) $rz['item_id'], 'grams' => $grams, 'status' => 'pending', 'email_hash' => $email_hash, 'product_id' => $pid, 'expires' => time() + $pending_minutes * MINUTE_IN_SECONDS ) );
	$body = array( 'amount' => $total, 'currency' => 'INR', 'receipt' => 'rg-' . gmdate( 'YmdHis' ) . '-' . $order_id, 'notes' => array( 'product' => rgpay_limit( $quote['product_name'] . ' - ' . $quote['option_name'], 240 ), 'internal_order_id' => (string) $order_id ) );
	$response = wp_remote_post( 'https://api.razorpay.com/v1/orders', array( 'timeout' => 20, 'redirection' => 0, 'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Basic ' . base64_encode( $s['razorpay_key_id'] . ':' . $s['razorpay_key_secret'] ) ), 'body' => wp_json_encode( $body ) ) );
	$rzo = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
	$valid = ! is_wp_error( $response ) && in_array( wp_remote_retrieve_response_code( $response ), array( 200, 201 ), true ) && is_array( $rzo ) && ! empty( $rzo['id'] ) && preg_match( '/^order_[a-zA-Z0-9]+$/D', $rzo['id'] ) && (int) ( $rzo['amount'] ?? -1 ) === $total && ( $rzo['currency'] ?? '' ) === 'INR';
	if ( ! $valid || ! add_post_meta( $order_id, '_rgpay_razorpay_order', $rzo['id'], true ) ) {
		update_post_meta( $order_id, '_rgpay_status', 'order_creation_failed' );
		rgzs_ledger_set( $order_id, array( 'status' => 'released' ) );
		rgzs_fail( 'Could not start payment. Please check shipping again.', 502 );
	}
	wp_send_json_success( array( 'key' => $s['razorpay_key_id'], 'razorpay_order_id' => $rzo['id'], 'amount' => $total, 'internal_order_id' => $order_id, 'receipt_token' => $receipt_token, 'description' => $quote['product_name'] . ' — ' . $quote['option_name'], 'prefill' => array( 'name' => $customer['first_name'] . ' ' . $customer['last_name'], 'email' => $customer['email'], 'contact' => $customer['phone'] ) ) );
}
add_action( 'wp_ajax_rgpay_start_checkout', 'rgzs_checkout_intercept', 5 );
add_action( 'wp_ajax_nopriv_rgpay_start_checkout', 'rgzs_checkout_intercept', 5 );

/**
 * Quote-only site (Raghushree): a custom-kg quotation request. Same validation and
 * fresh stock check as checkout, but no Razorpay order and no stock hold — stock is
 * only read ("stock sync"); the Zoho Books plugin then writes the Quote.
 */
function rgzs_quote_request_intercept() {
	$v = rgzs_validate_submission( 'quote' );
	if ( null === $v ) { return; }
	if ( ! function_exists( 'rgpay_insert_quote_request' ) || ! function_exists( 'rgpay_quote_request_response' ) ) { rgzs_fail( 'Quotation requests are currently unavailable. Please update the Raghushree Payments & Orders plugin.' ); }
	$rz = $v['rz'];
	$custom = array( 'grams' => $v['grams'], 'item_id' => (string) $rz['item_id'], 'kg_per_unit' => (float) $rz['kg_per_unit'], 'rate_paise_per_kg' => (int) $rz['rate_paise_per_kg'], 'ship_source' => (string) ( $rz['ship_source'] ?? '' ), 'flow' => 'quote' );
	$order_id = rgpay_insert_quote_request( $v['snapshot'], $v['customer'], $v['total'], array( '_rgzs_custom' => $custom ) );
	rgzs_log( 'quote request #' . $order_id . ': ' . rgzs_format_kg( $v['grams'] ) . ' kg checked against live stock (' . rgzs_format_kg( (int) $v['stock']['available_g'] ) . ' kg available); no hold, no payment.' );
	wp_send_json_success( rgpay_quote_request_response( $order_id ) );
}
add_action( 'wp_ajax_rgpay_request_quote', 'rgzs_quote_request_intercept', 5 );
add_action( 'wp_ajax_nopriv_rgpay_request_quote', 'rgzs_quote_request_intercept', 5 );

/** Light stock poll for the product page (cached figure, never a fresh Zoho call per visitor). */
function rgzs_stock_ajax() {
	check_ajax_referer( 'raghushree_shipping_quote', 'nonce' );
	rgzs_throttle( 'rgzs_s_', 60 );
	$pid = absint( rgzs_post( 'product_id' ) );
	if ( ! rgzs_ready() || ! rgzs_product_enabled( $pid ) ) { rgzs_fail( 'Custom quantities are not available for this product.' ); }
	$stock = rgzs_product_stock( $pid, false );
	if ( empty( $stock['ok'] ) ) { rgzs_fail( 'Live stock could not be checked. Please try again in a moment.', 502 ); }
	wp_send_json_success( array( 'available_g' => (int) $stock['available_g'], 'rate_paise_per_kg' => (int) $stock['rate_paise_per_kg'], 'tiers' => $stock['pricing']['tiers'], 'fetched_utc' => (int) $stock['fetched_utc'] ) );
}
add_action( 'wp_ajax_rgzs_stock', 'rgzs_stock_ajax' );
add_action( 'wp_ajax_nopriv_rgzs_stock', 'rgzs_stock_ajax' );

/* ------------------------------------------------------------------ *
 * After payment: hold the quantity, then commit it in Zoho.
 * ------------------------------------------------------------------ */

function rgzs_on_order_paid( $order_id, $payment_id ) {
	$custom = get_post_meta( $order_id, '_rgzs_custom', true ); if ( ! is_array( $custom ) || empty( $custom['grams'] ) ) { return; }
	$s = rgzs_settings();
	rgzs_ledger_set( $order_id, array( 'item_id' => (string) $custom['item_id'], 'grams' => (int) $custom['grams'], 'status' => 'paid', 'expires' => time() + max( 1, (int) $s['reserve_hours'] ) * HOUR_IN_SECONDS ) );
	delete_transient( rgzs_item_cache_key( $custom['item_id'] ) );
	if ( 'salesorder' !== $s['after_paid'] ) {
		update_post_meta( $order_id, '_rgzs_so_status', 'manual' );
		rgzs_log( 'order #' . $order_id . ' paid: ' . rgzs_format_kg( $custom['grams'] ) . ' kg held locally for ' . (int) $s['reserve_hours'] . ' h. Update Zoho manually, then mark it synced.' );
		return;
	}
	rgzs_sync_salesorder( $order_id );
}
add_action( 'rgpay_order_paid', 'rgzs_on_order_paid', 20, 2 ); // After the Zoho Books quote (priority 10) so the customer contact already exists.

function rgzs_so_fail( $order_id, $message ) { update_post_meta( $order_id, '_rgzs_so_status', 'failed' ); update_post_meta( $order_id, '_rgzs_so_error', rgzs_text( $message, 300 ) ); rgzs_log( 'order #' . $order_id . ' sales order failed: ' . $message ); return array( 'error' => $message ); }
/** Create (once) and confirm a Zoho Sales Order for a paid custom-quantity order. Confirmation is what commits the stock. */
function rgzs_sync_salesorder( $order_id ) {
	$order_id = (int) $order_id; $custom = get_post_meta( $order_id, '_rgzs_custom', true ); $record = get_post_meta( $order_id, '_rgpay_record', true );
	if ( ! is_array( $custom ) || ! is_array( $record ) || 'paid' !== get_post_meta( $order_id, '_rgpay_status', true ) ) { return array( 'error' => 'Order is not a paid custom-quantity order.' ); }
	if ( function_exists( 'rgzb_test_mode_active' ) && rgzb_test_mode_active() ) { update_post_meta( $order_id, '_rgzs_so_status', 'test_skipped' ); rgzs_log( 'order #' . $order_id . ': Zoho Books plugin is in test mode - sales order not created; quantity held locally.' ); return array( 'error' => 'Zoho Books plugin is in test mode; no sales order created.' ); }
	if ( ! function_exists( 'rgzb_build_payload' ) || ! function_exists( 'rgzb_find_or_create_customer' ) ) { return rgzs_so_fail( $order_id, 'Zoho Books plugin functions are missing.' ); }
	$so_id = (string) get_post_meta( $order_id, '_rgzs_salesorder_id', true );
	if ( '' === $so_id ) {
		update_post_meta( $order_id, '_rgzs_so_status', 'processing' );
		$built = rgzb_build_payload( $order_id ); if ( isset( $built['error'] ) ) { return rgzs_so_fail( $order_id, $built['error'] ); }
		$payload = $built['payload']; $q = $record['snapshot']['quote'] ?? array(); $c = $record['customer'] ?? array();
		$customer_id = rgzb_find_or_create_customer( $c['email'] ?? '', $payload ); if ( ! $customer_id ) { return rgzs_so_fail( $order_id, 'Could not resolve a Zoho customer for this email.' ); }
		$kpu = (float) ( $custom['kg_per_unit'] ?? 1 ); if ( $kpu <= 0 ) { $kpu = 1; }
		$grams = (int) $custom['grams']; $qty = round( $grams / 1000 / $kpu, 3 ); $rate = round( (int) $custom['rate_paise_per_kg'] / 100 * $kpu, 2 );
		$payment_id = (string) get_post_meta( $order_id, '_rgpay_payment_id', true );
		$so = array(
			'customer_id' => $customer_id, 'date' => gmdate( 'Y-m-d' ),
			'reference_number' => function_exists( 'rgzb_reference_number' ) ? rgzb_reference_number( $order_id, rgzb_settings() ) : 'RG-' . $order_id,
			'line_items' => array( array( 'item_id' => (string) $custom['item_id'], 'quantity' => $qty, 'rate' => $rate, 'description' => rgzs_limit( rgzs_format_kg( $grams ) . ' kg - paid online, order #' . $order_id, 200 ) ) ),
			'shipping_charge' => round( (int) ( $q['rate_paise'] ?? 0 ) / 100, 2 ),
			'notes' => rgzs_limit( sprintf( 'Paid online via Razorpay%s. Amount paid: Rs %s incl. GST and shipping. WordPress order #%d.', $payment_id ? ' (' . $payment_id . ')' : '', number_format( (int) ( $record['total_paise'] ?? 0 ) / 100, 2, '.', '' ), $order_id ), 500 ),
			'is_inclusive_tax' => false,
		);
		if ( ! empty( $q['hsn'] ) ) { $so['line_items'][0]['hsn_or_sac'] = rgzs_limit( (string) $q['hsn'], 20 ); }
		foreach ( array( 'place_of_supply', 'gst_no', 'shipping_address' ) as $k ) { if ( ! empty( $payload[ $k ] ) ) { $so[ $k ] = $payload[ $k ]; } }
		$create = rgzs_api( 'POST', '/salesorders', $so );
		if ( empty( $create['salesorder']['salesorder_id'] ) && ( isset( $so['place_of_supply'] ) || isset( $so['gst_no'] ) ) ) { $retry = $so; unset( $retry['place_of_supply'], $retry['gst_no'] ); $create = rgzs_api( 'POST', '/salesorders', $retry ); }
		$so_id = (string) ( $create['salesorder']['salesorder_id'] ?? '' );
		if ( '' === $so_id ) { return rgzs_so_fail( $order_id, 'Sales order create failed: ' . ( $create['message'] ?? 'unknown error' ) ); }
		update_post_meta( $order_id, '_rgzs_salesorder_id', $so_id );
		update_post_meta( $order_id, '_rgzs_salesorder_number', rgzs_text( $create['salesorder']['salesorder_number'] ?? '', 50 ) );
	}
	// Books uses /status/open; Inventory-flavoured organisations use /status/confirmed. Either commits the stock.
	$open = rgzs_api( 'POST', '/salesorders/' . rawurlencode( $so_id ) . '/status/open', null );
	if ( 0 !== (int) ( $open['code'] ?? -1 ) ) { $open = rgzs_api( 'POST', '/salesorders/' . rawurlencode( $so_id ) . '/status/confirmed', null ); }
	if ( 0 !== (int) ( $open['code'] ?? -1 ) ) {
		$get = rgzs_api( 'GET', '/salesorders/' . rawurlencode( $so_id ) );
		if ( in_array( (string) ( $get['salesorder']['status'] ?? '' ), array( 'open', 'confirmed', 'fulfilled', 'partially_invoiced', 'invoiced', 'closed' ), true ) ) { $open = array( 'code' => 0 ); }
	}
	if ( 0 !== (int) ( $open['code'] ?? -1 ) ) {
		update_post_meta( $order_id, '_rgzs_so_status', 'draft' ); update_post_meta( $order_id, '_rgzs_so_error', rgzs_text( 'Created as draft; confirm it in Zoho to commit stock. ' . ( $open['message'] ?? '' ), 300 ) );
		rgzs_log( 'order #' . $order_id . ': sales order ' . $so_id . ' left as draft: ' . ( $open['message'] ?? '' ) );
		return array( 'error' => 'Sales order created as draft.' );
	}
	update_post_meta( $order_id, '_rgzs_so_status', 'confirmed' ); delete_post_meta( $order_id, '_rgzs_so_error' );
	rgzs_ledger_set( $order_id, array( 'status' => 'synced' ) );
	delete_transient( rgzs_item_cache_key( $custom['item_id'] ) );
	rgzs_log( 'order #' . $order_id . ': Zoho sales order ' . get_post_meta( $order_id, '_rgzs_salesorder_number', true ) . ' confirmed (' . rgzs_format_kg( $custom['grams'] ) . ' kg committed).' );
	return array( 'ok' => true, 'salesorder_id' => $so_id );
}

/* ------------------------------------------------------------------ *
 * Product page: script, config and the replaced "contact us" note.
 * ------------------------------------------------------------------ */

function rgzs_frontend_product() {
	static $pid = null; if ( null !== $pid ) { return $pid; }
	if ( ! did_action( 'wp' ) || is_admin() ) { return 0; }
	$id = ( is_singular( 'products' ) || is_page_template( 'page-templates/template-product-detail.php' ) ) ? (int) get_queried_object_id() : 0;
	$pid = ( $id && rgzs_ready() && rgzs_product_enabled( $id ) ) ? $id : 0;
	return $pid;
}
add_filter( 'gettext', function ( $translated, $text, $domain ) {
	if ( 'raghushree' !== $domain || ! rgzs_frontend_product() ) { return $translated; }
	if ( '30 kg or more? Contact us for a custom quote.' === $text ) { return 'Enter any quantity in kg. Live stock is checked before checkout.'; }
	if ( 'Choose pack size' === $text ) { return 'Quantity (kg)'; }
	return $translated;
}, 10, 3 );
function rgzs_frontend_config( $pid ) {
	$s = rgzs_settings(); $rules = rgzs_product_rules( $pid ); $stock = rgzs_product_stock( $pid, false, true );
	return array( 'products' => array( (string) $pid => array(
		'enabled' => true, 'min_g' => $rules['min_g'], 'step_g' => $rules['step_g'], 'max_g' => $rules['max_g'], 'show_stock' => ! empty( $s['show_stock'] ),
		'stock_ok' => ! empty( $stock['ok'] ), 'available_g' => (int) ( $stock['available_g'] ?? 0 ), 'rate_paise_per_kg' => (int) ( $stock['rate_paise_per_kg'] ?? 0 ), 'tiers' => $stock['pricing']['tiers'] ?? rgzs_pricing( $pid, rgzs_product_meta( $pid ), array() )['tiers'], 'fetched_utc' => (int) ( $stock['fetched_utc'] ?? 0 ), 'stock_msg' => empty( $stock['ok'] ) ? 'Checking live stock…' : '',
		'labels' => array( 'quantity' => 'Quantity (kg)', 'available' => 'Available now: %s kg', 'in_stock' => 'In stock', 'only' => 'Only %s kg available right now. Please enter %s kg or less.', 'out' => 'Out of stock right now. Please check back soon.', 'checking' => 'Checking live stock…', 'unavailable' => 'Live stock could not be checked. Please try again in a moment.', 'note' => 'Enter any quantity in kg. Live stock is checked before checkout.', 'invalid' => 'Enter a quantity in kg.', 'checking_quote' => 'Checking stock and shipping…', 'rate_note' => '%1$s per kg × %2$s kg = %3$s before GST and shipping.', 'sample' => 'Order free sample instead', 'sample_note' => 'A free sample will be sent; you pay only shipping and GST.', 'decrease' => 'Decrease quantity', 'increase' => 'Increase quantity' ),
	) ) );
}
function rgzs_inline_css() {
	return '.rgzs-field{margin:0 0 .5rem}.rgzs-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.rgzs-unit{font-weight:600;color:#0F1113}.rgzs-stock{margin:.35rem 0 0;font-size:.85rem;color:#5a6972}.rgzs-stock[data-state="ok"]{color:#1d7a3a}.rgzs-stock[data-state="over"],.rgzs-stock[data-state="out"]{color:#C5303C;font-weight:600}.rgzs-stock[data-state="unknown"]{color:#666C74}.rgzs-sample{display:block;margin:.4rem 0 0;font-size:.9rem}';
}
function rgzs_enqueue() {
	$pid = rgzs_frontend_product(); if ( ! $pid ) { return; }
	if ( ! wp_script_is( 'raghushree-shipping-quote', 'enqueued' ) && ! wp_script_is( 'raghushree-shipping-quote', 'registered' ) ) { return; }
	wp_enqueue_script( 'rgzs-custom-kg', plugin_dir_url( __FILE__ ) . 'custom-kg.js', array( 'raghushree-shipping-quote' ), RGZS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'rgzs-custom-kg', 'window.RGZS_CONFIG = ' . wp_json_encode( rgzs_frontend_config( $pid ) ) . ';', 'before' );
	wp_register_style( 'rgzs-custom-kg', false, array(), RGZS_VERSION ); wp_enqueue_style( 'rgzs-custom-kg' ); wp_add_inline_style( 'rgzs-custom-kg', rgzs_inline_css() );
}
add_action( 'wp_enqueue_scripts', 'rgzs_enqueue', 30 ); // After the theme (10) and the payments plugin (20).

/** Logged-in admins get the reasons on the product page itself when a mapped product still shows the pack dropdown. Visitors never see this. */
add_action( 'wp_footer', function () {
	if ( ! current_user_can( 'manage_options' ) || ! ( is_singular( 'products' ) || is_page_template( 'page-templates/template-product-detail.php' ) ) ) { return; }
	$id = (int) get_queried_object_id(); if ( ! $id || '' === (string) rgzs_product_meta( $id )['item_id'] ) { return; }
	if ( rgzs_frontend_product() && wp_script_is( 'rgzs-custom-kg', 'enqueued' ) ) { return; }
	$blockers = rgzs_blockers( $id ); if ( ! $blockers ) { $blockers[] = 'The theme did not load shipping-quote.js on this page, so there is no order form to replace.'; }
	echo '<div style="position:fixed;left:12px;right:12px;bottom:12px;z-index:99999;background:#fff;border:2px solid #b32d2e;border-radius:8px;padding:10px 14px;font:14px/1.45 system-ui,sans-serif;color:#1d2327;box-shadow:0 6px 24px rgba(0,0,0,.18)"><strong>Custom quantity (Zoho Stock) is not live on this product — only admins see this box.</strong><ul style="margin:6px 0 0 18px;list-style:disc">';
	foreach ( $blockers as $b ) { echo '<li>' . esc_html( $b ) . '</li>'; }
	echo '</ul><a href="' . esc_url( rgzs_admin_url() ) . '">Open Products → Custom Quantity</a></div>';
} );

/* ------------------------------------------------------------------ *
 * Admin: product meta box, settings/status screen, order actions.
 * ------------------------------------------------------------------ */

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$missing = array(); if ( ! function_exists( 'rgpay_settings' ) ) { $missing[] = 'Raghushree Payments & Orders'; } if ( ! function_exists( 'rgzb_get_token' ) ) { $missing[] = 'Raghushree Zoho Books'; }
	if ( $missing ) { echo '<div class="notice notice-error"><p>Raghushree Zoho Stock &amp; Custom Quantity needs these plugins active: ' . esc_html( implode( ', ', $missing ) ) . '.</p></div>'; }
} );

function rgzs_meta_box_register() { add_meta_box( 'rgzs_product', 'Custom Quantity — Zoho Stock', 'rgzs_meta_box_render', 'products', 'side', 'default' ); }
add_action( 'add_meta_boxes_products', 'rgzs_meta_box_register' );
add_action( 'add_meta_boxes_page', function ( $post ) { if ( 'page-templates/template-product-detail.php' === get_page_template_slug( $post ) ) { add_meta_box( 'rgzs_product', 'Custom Quantity — Zoho Stock', 'rgzs_meta_box_render', 'page', 'side', 'default' ); } } );
function rgzs_meta_box_render( $post ) {
	$m = rgzs_product_meta( $post->ID ); $connected = rgzs_zoho_connected(); $live = '' !== (string) $m['item_id'] && $connected ? rgzs_fetch_item( $m['item_id'] ) : null;
	wp_nonce_field( 'rgzs_meta_' . $post->ID, 'rgzs_meta_nonce' );
	$rupees = function ( $paise ) { return (int) $paise > 0 ? number_format( (int) $paise / 100, 2, '.', '' ) : ''; };
	?>
	<p><label>Custom quantity<br><select name="rgzs_enabled" style="width:100%"><option value="inherit" <?php selected( $m['enabled'], 'inherit' ); ?>>On when a Zoho item is mapped</option><option value="yes" <?php selected( $m['enabled'], 'yes' ); ?>>On</option><option value="no" <?php selected( $m['enabled'], 'no' ); ?>>Off (keep the pack dropdown)</option></select></label></p>
	<?php $blockers = rgzs_blockers( $post->ID ); if ( ! $blockers ) : ?><p style="padding:6px 8px;background:#edfaef;border-left:3px solid #1d7a3a"><strong>Live:</strong> the custom kg field replaces the pack dropdown on this product. Still seeing the dropdown? Clear the page cache / CDN and reload in a private window.</p>
	<?php else : ?><div style="padding:6px 8px;background:#fcf0f1;border-left:3px solid #b32d2e"><strong>Not live yet — the pack dropdown is still shown because:</strong><ul style="margin:4px 0 0 16px;list-style:disc"><?php foreach ( $blockers as $b ) : ?><li><?php echo esc_html( $b ); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
	<p><label>Find Zoho item<br><span style="display:flex;gap:4px"><input type="text" id="rgzs-search" placeholder="e.g. Off grade" style="flex:1"><button type="button" class="button" id="rgzs-search-btn">Search</button></span></label></p>
	<div id="rgzs-results" style="max-height:160px;overflow:auto"></div>
	<p><label>Zoho item ID<br><input type="text" name="rgzs_item_id" id="rgzs-item-id" value="<?php echo esc_attr( $m['item_id'] ); ?>" style="width:100%"></label>
	<input type="hidden" name="rgzs_item_name" id="rgzs-item-name" value="<?php echo esc_attr( $m['item_name'] ); ?>"><input type="hidden" name="rgzs_item_unit" id="rgzs-item-unit" value="<?php echo esc_attr( $m['item_unit'] ); ?>">
	<span class="description" id="rgzs-item-label"><?php echo $m['item_name'] ? esc_html( $m['item_name'] . ( $m['item_unit'] ? ' (' . $m['item_unit'] . ')' : '' ) ) : 'No item mapped.'; ?></span></p>
	<?php if ( $live ) : ?><p class="description" style="padding:6px 8px;background:#f6f7f7;border-left:3px solid <?php echo ! empty( $live['ok'] ) ? '#1d7a3a' : '#b32d2e'; ?>"><?php if ( ! empty( $live['ok'] ) ) : ?><strong>Zoho now:</strong> <?php echo esc_html( rtrim( rtrim( number_format( $live['available_units'], 3, '.', '' ), '0' ), '.' ) . ' ' . ( $live['unit'] ?: 'units' ) ); ?> available, rate ₹<?php echo esc_html( number_format( $live['rate'], 2 ) ); ?>/<?php echo esc_html( $live['unit'] ?: 'unit' ); ?><?php else : ?><?php echo esc_html( $live['error'] ); ?><?php endif; ?></p><?php endif; ?>
	<?php $pricing = rgzs_pricing( $post->ID, $m, is_array( $live ) ? $live : array() ); ?>
	<p class="description" style="padding:6px 8px;background:#f6f7f7;border-left:3px solid <?php echo $pricing['tiers'] ? '#1d7a3a' : '#b32d2e'; ?>"><?php if ( $pricing['tiers'] ) : ?><strong>Price:</strong> <?php $parts = array(); foreach ( $pricing['tiers'] as $t ) { $parts[] = '₹' . number_format( $t['rate_paise_per_kg'] / 100, 2 ) . '/kg' . ( $t['min_g'] > 0 ? ' from ' . rgzs_format_kg( $t['min_g'] ) . ' kg' : '' ); } echo esc_html( implode( ', ', $parts ) ); ?> — from <?php echo esc_html( array( 'override' => 'the Price per kg below', 'packs' => 'Product Master pack prices', 'zoho' => 'the Zoho item\'s selling price' )[ $pricing['source'] ] ?? $pricing['source'] ); ?>.<?php else : ?><strong>No price yet</strong> — the page shows "—" and quotes are refused. Enter a pack price in Product Master, a Price per kg below, or a selling price on the Zoho item.<?php endif; ?></p>
	<p><label>kg per Zoho unit<br><input type="text" name="rgzs_kg_per_unit" id="rgzs-kpu" value="<?php echo esc_attr( $m['kg_per_unit'] ); ?>" style="width:100%"></label><span class="description">1 if the Zoho unit is kg; 25 for 25-kg bags; 1000 for MT.</span></p>
	<p><label>Price per kg before GST (₹) — optional<br><input type="text" name="rgzs_rate" value="<?php echo esc_attr( $rupees( $m['rate_paise'] ) ); ?>" placeholder="Blank = Zoho selling price" style="width:100%"></label></p>
	<p><label>Flat shipping per kg (₹) — optional<br><input type="text" name="rgzs_ship_rate" value="<?php echo esc_attr( $rupees( $m['ship_rate_paise'] ) ); ?>" placeholder="Blank = global setting" style="width:100%"></label></p>
	<p><label>Minimum kg — optional<br><input type="text" name="rgzs_min_kg" value="<?php echo esc_attr( $m['min_kg'] ); ?>" placeholder="Blank = global setting" style="width:100%"></label></p>
	<script>
	(function(){var b=document.getElementById('rgzs-search-btn'),q=document.getElementById('rgzs-search'),r=document.getElementById('rgzs-results');if(!b)return;
	var units={kg:'1',kgs:'1',kilogram:'1',kilograms:'1',g:'0.001',gm:'0.001',gram:'0.001',grams:'0.001',mt:'1000',ton:'1000',tonne:'1000',tons:'1000',quintal:'100',qtl:'100'};
	function go(){r.textContent='Searching…';var body=new URLSearchParams({action:'rgzs_item_search',nonce:<?php echo wp_json_encode( wp_create_nonce( 'rgzs_admin' ) ); ?>,q:q.value});
	fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body}).then(function(x){return x.json();}).then(function(d){r.textContent='';if(!d.success){r.textContent=(d.data&&d.data.message)||'Search failed.';return;}
	d.data.forEach(function(it){var l=document.createElement('label');l.style.display='block';l.style.margin='2px 0';var i=document.createElement('input');i.type='radio';i.name='rgzs_pick';l.appendChild(i);l.appendChild(document.createTextNode(' '+it.name+(it.sku?' ['+it.sku+']':'')+' — '+(it.stock===null?'no stock data':it.stock+' '+(it.unit||''))+' @ ₹'+it.rate+(it.status&&it.status!=='active'?' ('+it.status+')':'')));
	i.addEventListener('change',function(){document.getElementById('rgzs-item-id').value=it.item_id;document.getElementById('rgzs-item-name').value=it.name;document.getElementById('rgzs-item-unit').value=it.unit||'';document.getElementById('rgzs-item-label').textContent=it.name+(it.unit?' ('+it.unit+')':'');var k=document.getElementById('rgzs-kpu');var u=(it.unit||'').toLowerCase();if(units[u])k.value=units[u];});r.appendChild(l);});
	if(!d.data.length)r.textContent='No items matched.';}).catch(function(){r.textContent='Search failed.';});}
	b.addEventListener('click',go);q.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();go();}});})();
	</script>
	<?php
}
function rgzs_meta_box_save( $post_id ) {
	if ( ! isset( $_POST['rgzs_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rgzs_meta_nonce'] ) ), 'rgzs_meta_' . $post_id ) ) { return; }
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
	$m = rgzs_product_meta( $post_id );
	$enabled = isset( $_POST['rgzs_enabled'] ) ? sanitize_key( wp_unslash( $_POST['rgzs_enabled'] ) ) : 'inherit';
	$m['enabled'] = in_array( $enabled, array( 'inherit', 'yes', 'no' ), true ) ? $enabled : 'inherit';
	$m['item_id'] = preg_replace( '/[^0-9A-Za-z_-]/', '', rgzs_text( $_POST['rgzs_item_id'] ?? '', 40 ) );
	$m['item_name'] = rgzs_text( $_POST['rgzs_item_name'] ?? '', 200 ); $m['item_unit'] = rgzs_text( $_POST['rgzs_item_unit'] ?? '', 20 );
	$kpu = rgzs_decimal( $_POST['rgzs_kg_per_unit'] ?? '', 100000 ); $m['kg_per_unit'] = '' !== $kpu && (float) $kpu > 0 ? $kpu : '1';
	foreach ( array( 'rate_paise' => 'rgzs_rate', 'ship_rate_paise' => 'rgzs_ship_rate' ) as $k => $field ) { $p = rgzs_rupees_to_paise( isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '' ); if ( false !== $p ) { $m[ $k ] = $p; } }
	$m['min_kg'] = rgzs_decimal( $_POST['rgzs_min_kg'] ?? '', 100000 );
	update_post_meta( $post_id, '_rgzs_product', $m );
	if ( '' !== $m['item_id'] ) { delete_transient( rgzs_item_cache_key( $m['item_id'] ) ); }
}
add_action( 'save_post', 'rgzs_meta_box_save' );

function rgzs_item_search_ajax() {
	if ( ! current_user_can( 'edit_posts' ) ) { rgzs_fail( 'Permission denied.', 403 ); }
	check_ajax_referer( 'rgzs_admin', 'nonce' );
	$q = rgzs_text( rgzs_post( 'q' ), 100 );
	$res = rgzs_api( 'GET', '/items', null, array_filter( array( 'search_text' => $q, 'per_page' => 25 ) ) );
	if ( 0 !== (int) ( $res['code'] ?? -1 ) ) { rgzs_fail( $res['message'] ?? 'Item search failed.' ); }
	$out = array();
	foreach ( (array) ( $res['items'] ?? array() ) as $item ) {
		if ( ! is_array( $item ) ) { continue; }
		$stock = rgzs_extract_available( $item );
		$out[] = array( 'item_id' => (string) ( $item['item_id'] ?? '' ), 'name' => rgzs_text( $item['name'] ?? '', 200 ), 'sku' => rgzs_text( $item['sku'] ?? '', 50 ), 'unit' => rgzs_text( $item['unit'] ?? '', 20 ), 'rate' => (float) ( $item['rate'] ?? 0 ), 'stock' => null === $stock ? null : rtrim( rtrim( number_format( $stock, 3, '.', '' ), '0' ), '.' ), 'status' => rgzs_text( $item['status'] ?? '', 20 ) );
	}
	wp_send_json_success( $out );
}
add_action( 'wp_ajax_rgzs_item_search', 'rgzs_item_search_ajax' );

function rgzs_admin_menu() { add_submenu_page( 'edit.php?post_type=products', 'Custom Quantity (Zoho Stock)', 'Custom Quantity', 'manage_options', 'rgzs-settings', 'rgzs_settings_screen' ); }
add_action( 'admin_menu', 'rgzs_admin_menu' );
function rgzs_admin_url( $args = array() ) { return add_query_arg( array_merge( array( 'post_type' => 'products', 'page' => 'rgzs-settings' ), $args ), admin_url( 'edit.php' ) ); }

function rgzs_save_settings_admin() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'rgzs_save_settings' );
	$s = rgzs_settings(); $s['enabled'] = ! empty( $_POST['enabled'] ); $s['show_stock'] = ! empty( $_POST['show_stock'] );
	foreach ( array( 'min_kg' => 100000, 'step_kg' => 1000, 'max_kg' => 1000000, 'shiprocket_max_kg' => 100000, 'bag_kg' => 1000, 'bag_length_cm' => 99999, 'bag_width_cm' => 99999, 'bag_height_cm' => 99999 ) as $k => $max ) { $s[ $k ] = rgzs_decimal( $_POST[ $k ] ?? '', $max ); }
	if ( '' === $s['min_kg'] ) { $s['min_kg'] = '1'; } if ( '' === $s['step_kg'] || (float) $s['step_kg'] <= 0 ) { $s['step_kg'] = '1'; } if ( '' === $s['max_kg'] ) { $s['max_kg'] = '0'; } if ( '' === $s['shiprocket_max_kg'] ) { $s['shiprocket_max_kg'] = '0'; }
	$s['cache_seconds'] = max( 5, min( 3600, absint( $_POST['cache_seconds'] ?? 30 ) ) ); $s['reserve_hours'] = max( 1, min( 720, absint( $_POST['reserve_hours'] ?? 72 ) ) ); $s['pending_minutes'] = max( 5, min( 180, absint( $_POST['pending_minutes'] ?? 30 ) ) );
	$field = isset( $_POST['stock_field'] ) ? sanitize_key( wp_unslash( $_POST['stock_field'] ) ) : 'auto'; $s['stock_field'] = in_array( $field, array( 'auto', 'available_for_sale_stock', 'actual_available_for_sale_stock', 'available_stock', 'actual_available_stock', 'stock_on_hand' ), true ) ? $field : 'auto';
	$s['warehouse_id'] = preg_replace( '/[^0-9A-Za-z_-]/', '', rgzs_text( $_POST['warehouse_id'] ?? '', 40 ) );
	$after = isset( $_POST['after_paid'] ) ? sanitize_key( wp_unslash( $_POST['after_paid'] ) ) : 'salesorder'; $s['after_paid'] = in_array( $after, array( 'salesorder', 'none' ), true ) ? $after : 'salesorder';
	$mode = isset( $_POST['shipping_mode'] ) ? sanitize_key( wp_unslash( $_POST['shipping_mode'] ) ) : 'shiprocket_fallback'; $s['shipping_mode'] = in_array( $mode, array( 'shiprocket_fallback', 'per_kg', 'none' ), true ) ? $mode : 'shiprocket_fallback';
	$paise = rgzs_rupees_to_paise( isset( $_POST['ship_rate'] ) ? wp_unslash( $_POST['ship_rate'] ) : '' ); if ( false !== $paise ) { $s['ship_rate_paise'] = $paise; }
	$src = isset( $_POST['price_source'] ) ? sanitize_key( wp_unslash( $_POST['price_source'] ) ) : 'packs_first'; $s['price_source'] = in_array( $src, array( 'packs_first', 'zoho_first' ), true ) ? $src : 'packs_first';
	update_option( RGZS_OPTION, $s, false );
	wp_safe_redirect( rgzs_admin_url( array( 'saved' => '1' ) ) ); exit;
}
add_action( 'admin_post_rgzs_save_settings', 'rgzs_save_settings_admin' );

function rgzs_test_item_admin() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	check_admin_referer( 'rgzs_test_item' );
	$item_id = preg_replace( '/[^0-9A-Za-z_-]/', '', rgzs_text( $_POST['item_id'] ?? '', 40 ) );
	$result = '' === $item_id ? array( 'ok' => false, 'error' => 'Enter a Zoho item ID.' ) : rgzs_fetch_item( $item_id, true );
	set_transient( 'rgzs_test_' . get_current_user_id(), $result, 120 );
	wp_safe_redirect( rgzs_admin_url( array( 'tested' => '1' ) ) ); exit;
}
add_action( 'admin_post_rgzs_test_item', 'rgzs_test_item_admin' );

function rgzs_order_action_admin() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	$id = absint( rgzs_post( 'order_id' ) ); $op = sanitize_key( rgzs_post( 'op' ) );
	check_admin_referer( 'rgzs_order_' . $id );
	if ( 'retry' === $op ) { rgzs_sync_salesorder( $id ); }
	elseif ( 'synced' === $op ) { rgzs_ledger_set( $id, array( 'status' => 'synced' ) ); update_post_meta( $id, '_rgzs_so_status', 'manual_synced' ); $c = get_post_meta( $id, '_rgzs_custom', true ); if ( is_array( $c ) ) { delete_transient( rgzs_item_cache_key( $c['item_id'] ) ); } }
	elseif ( 'release' === $op ) { rgzs_ledger_set( $id, array( 'status' => 'released' ) ); }
	wp_safe_redirect( rgzs_admin_url( array( 'acted' => $op ) ) ); exit;
}
add_action( 'admin_post_rgzs_order_action', 'rgzs_order_action_admin' );

function rgzs_settings_screen() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$s = rgzs_settings(); $connected = rgzs_zoho_connected(); $ledger = rgzs_ledger_prune( rgzs_ledger() );
	$test = isset( $_GET['tested'] ) ? get_transient( 'rgzs_test_' . get_current_user_id() ) : null;
	$rupees = (int) $s['ship_rate_paise'] > 0 ? number_format( (int) $s['ship_rate_paise'] / 100, 2, '.', '' ) : '';
	$orders = get_posts( array( 'post_type' => 'rgpay_order', 'post_status' => 'publish', 'posts_per_page' => 30, 'orderby' => 'ID', 'order' => 'DESC', 'meta_key' => '_rgzs_custom' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	?>
	<div class="wrap"><h1>Custom Quantity (Zoho Stock)</h1>
	<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success"><p>Settings saved.</p></div><?php endif; ?>
	<?php if ( isset( $_GET['acted'] ) ) : ?><div class="notice notice-success"><p>Done.</p></div><?php endif; ?>
	<h2>Status</h2>
	<table class="widefat striped" style="max-width:900px"><tbody>
		<tr><td>Payments plugin</td><td><?php echo function_exists( 'rgpay_settings' ) ? '✅ active' : '❌ not active'; ?></td></tr>
		<tr><td>Zoho Books plugin</td><td><?php echo function_exists( 'rgzb_get_token' ) ? '✅ active' : '❌ not active'; ?></td></tr>
		<tr><td>Zoho connection</td><td><?php echo $connected ? '✅ connected (shared with the Zoho Books plugin)' : '❌ not connected — complete Settings → Raghushree Zoho Books setup (client ID/secret, organisation ID, authorisation code)'; ?></td></tr>
		<tr><td>Zoho Books test mode</td><td><?php echo function_exists( 'rgzb_test_mode_active' ) && rgzb_test_mode_active() ? '⚠️ on — stock is still read live, but sales orders are NOT created; paid quantities are held locally only' : 'off'; ?></td></tr>
		<tr><td>Custom quantity</td><td><?php echo rgzs_ready() ? '✅ live on mapped polymer products — each product\'s <em>Custom Quantity — Zoho Stock</em> box (and, for logged-in admins, the product page itself) says why a specific product is not live' : ( empty( $s['enabled'] ) ? '⏸ disabled — tick Enable below and save' : '❌ not ready (see rows above); the pack dropdown is shown instead' ); ?></td></tr>
		<tr><td>Required Zoho scopes</td><td><code style="word-break:break-all"><?php echo esc_html( RGZS_SCOPES ); ?></code><br><span class="description">The existing authorisation covers contacts/estimates only. Generate a new Self Client code in the Zoho API Console with <em>all</em> scopes above and use <em>Revoke and re-authorize</em> on Settings → Raghushree Zoho Books and exchange the new code once; both plugins then share the refreshed token.</span></td></tr>
	</tbody></table>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:12px 0"><input type="hidden" name="action" value="rgzs_test_item"><?php wp_nonce_field( 'rgzs_test_item' ); ?><label>Test an item ID: <input type="text" name="item_id" value="" placeholder="Zoho item_id"></label> <button class="button" type="submit">Fetch live stock</button></form>
	<?php if ( is_array( $test ) ) : ?><div class="notice <?php echo ! empty( $test['ok'] ) ? 'notice-success' : 'notice-error'; ?> inline"><p><?php echo ! empty( $test['ok'] ) ? esc_html( sprintf( '%s — %s %s available (status %s), rate ₹%s per %s', $test['name'], rtrim( rtrim( number_format( $test['available_units'], 3, '.', '' ), '0' ), '.' ), $test['unit'], $test['status'], number_format( $test['rate'], 2 ), $test['unit'] ?: 'unit' ) ) : esc_html( $test['error'] ?? 'Lookup failed.' ); ?></p></div><?php endif; ?>

	<h2>Settings</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="rgzs_save_settings"><?php wp_nonce_field( 'rgzs_save_settings' ); ?>
	<table class="form-table">
		<tr><th scope="row">Enable</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked( $s['enabled'] ); ?>> Replace the kg dropdown with a custom quantity on polymer products that have a Zoho item mapped</label><br><label><input type="checkbox" name="show_stock" value="1" <?php checked( $s['show_stock'] ); ?>> Show the available kg figure to customers (otherwise only "In stock" / the limit when exceeded)</label></td></tr>
		<tr><th scope="row">Quantity rules</th><td><label>Minimum kg <input type="text" name="min_kg" value="<?php echo esc_attr( $s['min_kg'] ); ?>" size="6"></label> &nbsp; <label>Step kg <input type="text" name="step_kg" value="<?php echo esc_attr( $s['step_kg'] ); ?>" size="6"></label> &nbsp; <label>Maximum kg per order <input type="text" name="max_kg" value="<?php echo esc_attr( $s['max_kg'] ); ?>" size="6"></label><br><span class="description">Step 1 = whole kilograms; 0.5 allows half kilos. Maximum 0 = limited only by available stock.</span></td></tr>
		<tr><th scope="row">Stock figure</th><td><select name="stock_field"><?php foreach ( array( 'auto' => 'Auto (most conservative of available-for-sale / available / on hand)', 'available_for_sale_stock' => 'Available for sale (accounting)', 'actual_available_for_sale_stock' => 'Available for sale (physical)', 'available_stock' => 'Available stock (accounting)', 'actual_available_stock' => 'Available stock (physical)', 'stock_on_hand' => 'Stock on hand' ) as $k => $label ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['stock_field'], $k ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select> &nbsp; <label>Warehouse ID (optional) <input type="text" name="warehouse_id" value="<?php echo esc_attr( $s['warehouse_id'] ); ?>" size="18"></label> &nbsp; <label>Cache seconds <input type="number" name="cache_seconds" min="5" max="3600" value="<?php echo esc_attr( (int) $s['cache_seconds'] ); ?>" size="5"></label><br><span class="description">Page views use the cached figure; every quote and every checkout asks Zoho again before accepting the quantity.</span></td></tr>
		<tr><th scope="row">After payment</th><td><select name="after_paid"><option value="salesorder" <?php selected( $s['after_paid'], 'salesorder' ); ?>>Create and confirm a Zoho Sales Order (commits the stock in Zoho)</option><option value="none" <?php selected( $s['after_paid'], 'none' ); ?>>Nothing — I update Zoho myself</option></select><br><label>Hold paid quantity locally for <input type="number" name="reserve_hours" min="1" max="720" value="<?php echo esc_attr( (int) $s['reserve_hours'] ); ?>" size="4"> hours</label> &nbsp; <label>Hold while paying for <input type="number" name="pending_minutes" min="5" max="180" value="<?php echo esc_attr( (int) $s['pending_minutes'] ); ?>" size="4"> minutes</label><br><span class="description">Holds are subtracted from the Zoho figure until the sales order is confirmed (or you mark the order synced), so two customers cannot both buy the last bag.</span></td></tr>
		<tr><th scope="row">Price per kg</th><td><select name="price_source"><option value="packs_first" <?php selected( $s['price_source'] ?? 'packs_first', 'packs_first' ); ?>>Product Master pack prices first, then the Zoho item's selling price</option><option value="zoho_first" <?php selected( $s['price_source'] ?? 'packs_first', 'zoho_first' ); ?>>Zoho item's selling price first, then Product Master pack prices</option></select><br><span class="description">A product's own "Price per kg" in its Custom Quantity box always wins. Pack prices become ₹/kg tiers: with 5 kg at ₹1000 and 25 kg at ₹4500, 1–24 kg are priced at ₹200/kg and 25 kg or more at ₹180/kg. The Zoho rate is divided by "kg per Zoho unit".</span></td></tr>
		<tr><th scope="row">Shipping for custom quantities</th><td><select name="shipping_mode"><option value="shiprocket_fallback" <?php selected( $s['shipping_mode'], 'shiprocket_fallback' ); ?>>Shiprocket live rate, then flat ₹/kg if no courier</option><option value="per_kg" <?php selected( $s['shipping_mode'], 'per_kg' ); ?>>Flat ₹/kg only</option><option value="none" <?php selected( $s['shipping_mode'], 'none' ); ?>>No online shipping charge (arranged after payment)</option></select> &nbsp; <label>Flat rate ₹ per kg <input type="text" name="ship_rate" value="<?php echo esc_attr( $rupees ); ?>" size="6"></label> &nbsp; <label>Skip Shiprocket above kg <input type="text" name="shiprocket_max_kg" value="<?php echo esc_attr( $s['shiprocket_max_kg'] ); ?>" size="5"></label><br><span class="description">Shiprocket is asked for one consignment first; when no courier takes that weight, each bag is quoted as its own parcel (30 kg = 25 kg + 5 kg) and the rates are added. Set a flat ₹/kg as well so orders always get a price even when no courier serves that PIN. 18% GST is added to shipping as before.</span></td></tr>
		<tr><th scope="row">Default bag for courier sizing</th><td><label>kg <input type="text" name="bag_kg" value="<?php echo esc_attr( $s['bag_kg'] ); ?>" size="4"></label> <label>L cm <input type="text" name="bag_length_cm" value="<?php echo esc_attr( $s['bag_length_cm'] ); ?>" size="4"></label> <label>W cm <input type="text" name="bag_width_cm" value="<?php echo esc_attr( $s['bag_width_cm'] ); ?>" size="4"></label> <label>H cm <input type="text" name="bag_height_cm" value="<?php echo esc_attr( $s['bag_height_cm'] ); ?>" size="4"></label><br><span class="description">Used only when a product has no pack measurements in Product Master. Bags are stacked (height × number of bags) for the Shiprocket volumetric estimate.</span></td></tr>
	</table>
	<p><button class="button button-primary" type="submit">Save settings</button></p></form>

	<h2>Custom-quantity orders</h2>
	<table class="widefat striped"><thead><tr><th>Order</th><th>Product / quantity</th><th>Payment</th><th>Hold</th><th>Zoho sales order</th><th>Actions</th></tr></thead><tbody>
	<?php foreach ( $orders as $o ) : $id = $o->ID; $c = get_post_meta( $id, '_rgzs_custom', true ); $r = get_post_meta( $id, '_rgpay_record', true ); if ( ! is_array( $c ) ) { continue; } $row = $ledger[ $id ] ?? array(); $so_status = (string) get_post_meta( $id, '_rgzs_so_status', true ); $pay = (string) get_post_meta( $id, '_rgpay_status', true ); ?>
		<tr><td><strong>#<?php echo esc_html( $id ); ?></strong><br><?php echo esc_html( $r['created_utc'] ?? '' ); ?> UTC</td>
		<td><?php echo esc_html( $r['snapshot']['quote']['product_name'] ?? '' ); ?><br><strong><?php echo esc_html( rgzs_format_kg( $c['grams'] ) ); ?> kg</strong> @ ₹<?php echo esc_html( number_format( (int) $c['rate_paise_per_kg'] / 100, 2 ) ); ?>/kg<br><span class="description">Zoho item <?php echo esc_html( $c['item_id'] ); ?></span></td>
		<td><?php echo esc_html( $pay ); ?><br>₹<?php echo esc_html( number_format( (int) ( $r['total_paise'] ?? 0 ) / 100, 2 ) ); ?></td>
		<td><?php echo esc_html( $row['status'] ?? '—' ); ?><?php if ( ! empty( $row['expires'] ) && in_array( $row['status'] ?? '', array( 'pending', 'paid' ), true ) ) : ?><br><span class="description">until <?php echo esc_html( gmdate( 'Y-m-d H:i', (int) $row['expires'] ) ); ?> UTC</span><?php endif; ?></td>
		<td><?php echo esc_html( $so_status ?: '—' ); ?><?php if ( get_post_meta( $id, '_rgzs_salesorder_number', true ) ) : ?><br><strong><?php echo esc_html( get_post_meta( $id, '_rgzs_salesorder_number', true ) ); ?></strong><?php endif; ?><?php if ( get_post_meta( $id, '_rgzs_so_error', true ) ) : ?><br><span style="color:#b32d2e"><?php echo esc_html( get_post_meta( $id, '_rgzs_so_error', true ) ); ?></span><?php endif; ?></td>
		<td><?php if ( 'paid' === $pay ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline"><input type="hidden" name="action" value="rgzs_order_action"><input type="hidden" name="order_id" value="<?php echo esc_attr( $id ); ?>"><?php wp_nonce_field( 'rgzs_order_' . $id ); ?>
			<?php if ( ! in_array( $so_status, array( 'confirmed', 'manual_synced' ), true ) ) : ?><button class="button" name="op" value="retry" type="submit">Create / confirm sales order</button> <button class="button" name="op" value="synced" type="submit">Mark synced manually</button><?php endif; ?>
			<?php if ( in_array( $row['status'] ?? '', array( 'pending', 'paid' ), true ) ) : ?> <button class="button-link-delete" name="op" value="release" type="submit">Release hold</button><?php endif; ?></form><?php else : ?>—<?php endif; ?></td></tr>
	<?php endforeach; ?>
	<?php if ( ! $orders ) : ?><tr><td colspan="6">No custom-quantity orders yet.</td></tr><?php endif; ?>
	</tbody></table>

	<h2>Log</h2>
	<div style="max-height:260px;overflow:auto;background:#fff;border:1px solid #c3c4c7;padding:8px"><?php $logs = get_option( 'rgzs_logs', array() ); foreach ( array_slice( array_reverse( is_array( $logs ) ? $logs : array() ), 0, 40 ) as $line ) : ?><div><code><?php echo esc_html( $line['utc'] ); ?></code> <?php echo esc_html( $line['message'] ); ?></div><?php endforeach; ?><?php if ( empty( $logs ) ) : ?><em>No log entries.</em><?php endif; ?></div>
	</div>
	<?php
}
