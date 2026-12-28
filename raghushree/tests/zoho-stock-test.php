<?php
// Raghushree Zoho Stock & Custom Quantity: pure-function and ledger/stock maths checks.
// Run: php tests/zoho-stock-test.php
define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['options'] = array(); $GLOBALS['meta'] = array(); $GLOBALS['transients'] = array(); $GLOBALS['api'] = array();
function add_action( ...$args ) {} function add_filter( ...$args ) {} function apply_filters( $tag, $value, ...$args ) { return $value; }
function get_option( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['options'] ) ? $GLOBALS['options'][ $key ] : $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['options'][ $key ] = $value; return true; }
function add_option( $key, $value, $d = '', $autoload = null ) { if ( array_key_exists( $key, $GLOBALS['options'] ) ) { return false; } $GLOBALS['options'][ $key ] = $value; return true; }
function delete_option( $key ) { unset( $GLOBALS['options'][ $key ] ); return true; }
function get_transient( $key ) { return $GLOBALS['transients'][ $key ] ?? false; } function set_transient( $key, $value, $ttl = 0 ) { $GLOBALS['transients'][ $key ] = $value; return true; } function delete_transient( $key ) { unset( $GLOBALS['transients'][ $key ] ); return true; }
function wp_cache_delete( ...$args ) { return true; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; } function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][ $id ][ $key ] = $value; return true; }
function get_post( $id ) { return (object) array( 'ID' => $id, 'post_type' => 'products', 'post_status' => 'publish' ); } function get_page_template_slug( $post ) { return ''; }
function wp_unslash( $v ) { return $v; } function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); } function wp_strip_all_tags( $v ) { return strip_tags( (string) $v ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
// Theme helpers used by the plugin.
function raghushree_product_commerce( $id ) { return array( 'type' => 'polymer', 'gst_bps' => 1800, 'hsn' => '3902' ); }
function raghushree_master_variations( $id ) { $rows = array( '5kg' => array( 'label' => '5 kg', 'weight_kg' => '5.2', 'length_cm' => '40', 'width_cm' => '30', 'height_cm' => '10' ), '25kg' => array( 'label' => '25 kg', 'weight_kg' => '25.5', 'length_cm' => '80', 'width_cm' => '50', 'height_cm' => '15' ), 'sample' => array() ); foreach ( $GLOBALS['pack_prices'] ?? array() as $k => $paise ) { $rows[ $k ]['price_paise'] = $paise; $rows[ $k ]['enabled'] = true; } return $rows; }
function raghushree_tax_paise( $paise, $bps ) { return intdiv( (int) $paise * (int) $bps + 5000, 10000 ); }
function rgpay_settings() { return array( 'mode' => 'test', 'shiprocket_email' => 'e', 'shiprocket_password' => 'p', 'pickup_pincode' => '208001' ); }
// Shiprocket stand-ins: B2C couriers quote parcels up to 26 kg at Rs 100 + Rs 10/kg; heavier parcels get no courier.
function raghushree_shiprocket_authenticate( $settings ) { return 'tok'; }
function raghushree_lowest_shipping_rate( $data ) { if ( empty( $data['available_courier_companies'] ) ) { return false; } $c = $data['available_courier_companies'][0]; return array( 'courier_id' => (string) $c['courier_company_id'], 'courier_name' => $c['courier_name'], 'rate_paise' => (int) round( $c['rate'] * 100 ) ); }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
function wp_remote_get( $url, $args = array() ) {
	$GLOBALS['sr_calls'][] = $url; if ( ! empty( $GLOBALS['sr_down'] ) ) { return array( 'response' => array( 'code' => 500 ), 'body' => '' ); }
	parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $q ); $w = (float) $q['weight'];
	$couriers = $w <= 26 ? array( array( 'courier_company_id' => 10, 'courier_name' => 'Delhivery Surface', 'rate' => 100 + 10 * $w ) ) : array();
	return array( 'response' => array( 'code' => 200 ), 'body' => json_encode( array( 'currency' => 'INR', 'data' => array( 'available_courier_companies' => $couriers ) ) ) );
}
// Zoho Books plugin surface: pretend connected and return a canned item.
function rgzb_settings() { return array( 'client_id' => 'id', 'client_secret' => 'secret', 'accounts_url' => 'https://accounts.zoho.in', 'api_base' => 'https://www.zohoapis.in/books/v3', 'organization_id' => '123' ); }
function rgzb_token_store() { return array( 'refresh_token' => 'r', 'access_token' => 'a', 'expires_utc' => time() + 3600 ); }
function rgzb_get_token( $force = false ) { return 'a'; } function rgzb_api_base( $s = null ) { return 'https://www.zohoapis.in/books/v3'; }
function wp_remote_request( $url, $args ) { $GLOBALS['api'][] = $url; return array( 'body' => json_encode( $GLOBALS['zoho_response'] ), 'response' => array( 'code' => 200 ) ); }
function wp_remote_retrieve_response_code( $r ) { return $r['response']['code']; } function wp_remote_retrieve_body( $r ) { return $r['body']; } function is_wp_error( $v ) { return $v instanceof WP_Error; }
class WP_Error { public $code; public $message; public $data; public function __construct( $code = '', $message = '', $data = null ) { $this->code = $code; $this->message = $message; $this->data = $data; } public function get_error_code() { return $this->code; } public function get_error_message() { return $this->message; } public function get_error_data() { return $this->data; } }

require __DIR__ . '/../integrations/raghushree-zoho-stock/raghushree-zoho-stock.php';

function expect( $cond, $label ) { if ( ! $cond ) { throw new Exception( 'FAILED: ' . $label ); } }

// Parsing and formatting.
expect( 12500 === rgzs_kg_to_grams( '12.5' ), 'kg parse decimal' );
expect( 110000 === rgzs_kg_to_grams( '110' ), 'kg parse whole' );
expect( false === rgzs_kg_to_grams( '1.2345' ) && false === rgzs_kg_to_grams( 'abc' ) && false === rgzs_kg_to_grams( '-5' ), 'kg parse rejects invalid' );
expect( '110' === rgzs_format_kg( 110000 ) && '12.5' === rgzs_format_kg( 12500 ) && '1.005' === rgzs_format_kg( 1005 ) && '0' === rgzs_format_kg( 0 ), 'kg format' );
expect( 8550 === rgzs_rupees_to_paise( '85.50' ) && 8500 === rgzs_rupees_to_paise( '85' ) && 0 === rgzs_rupees_to_paise( '' ) && false === rgzs_rupees_to_paise( 'x' ), 'rupees parse' );
expect( 935000 === rgzs_product_paise( 8500, 110000 ), 'price: Rs 85/kg x 110 kg = Rs 9350' );
expect( 1 === rgzs_product_paise( 1, 500 ), 'price rounds half up' );
expect( 110000 === rgzs_option_grams( 'custom_110000g' ) && 0 === rgzs_option_grams( '5kg' ) && 0 === rgzs_option_grams( 'custom_0g' ) && 0 === rgzs_option_grams( 'custom_01g' ) && 0 === rgzs_option_grams( null ), 'option key' );

// Stock field extraction.
$item = array( 'stock_on_hand' => 100, 'available_stock' => 90, 'actual_available_stock' => 95, 'available_for_sale_stock' => 80, 'actual_available_for_sale_stock' => 85, 'warehouses' => array( array( 'warehouse_id' => 'W1', 'warehouse_available_for_sale_stock' => 30 ), array( 'warehouse_id' => 'W2', 'warehouse_available_for_sale_stock' => 50 ) ) );
expect( 80.0 === rgzs_extract_available( $item ), 'auto picks the lowest available-for-sale figure' );
expect( 100.0 === rgzs_extract_available( $item, 'stock_on_hand' ), 'explicit field' );
expect( 50.0 === rgzs_extract_available( $item, 'auto', 'W2' ), 'warehouse restriction' );
expect( null === rgzs_extract_available( $item, 'auto', 'W9' ), 'unknown warehouse fails closed' );
expect( 90.0 === rgzs_extract_available( array( 'available_stock' => 90, 'stock_on_hand' => 100 ) ), 'auto falls back to available_stock' );
expect( null === rgzs_extract_available( array( 'name' => 'untracked' ) ), 'untracked item has no stock' );

// Reservation ledger maths.
$GLOBALS['options'][ RGZS_LEDGER ] = array(
	11 => array( 'item_id' => 'I1', 'grams' => 20000, 'status' => 'paid', 'expires' => time() + 3600 ),
	12 => array( 'item_id' => 'I1', 'grams' => 5000, 'status' => 'pending', 'expires' => time() + 600 ),
	13 => array( 'item_id' => 'I1', 'grams' => 99000, 'status' => 'pending', 'expires' => time() - 1 ), // expired
	14 => array( 'item_id' => 'I1', 'grams' => 70000, 'status' => 'synced', 'expires' => time() + 3600 ), // already in Zoho
	15 => array( 'item_id' => 'I2', 'grams' => 1000, 'status' => 'paid', 'expires' => time() + 3600 ), // other item
);
expect( 25000 === rgzs_reserved_grams( 'I1' ), 'reserved = paid + live pending only' );
$pruned = rgzs_ledger_prune( rgzs_ledger() );
expect( 'expired' === $pruned[13]['status'], 'prune marks expired holds' );
rgzs_ledger_set( 12, array( 'status' => 'released' ) );
expect( 20000 === rgzs_reserved_grams( 'I1' ), 'released hold no longer counts' );
rgzs_release_pending_for( 'h' ); // no-op without matching email hash
expect( isset( $GLOBALS['options'][ RGZS_LEDGER ][11] ), 'ledger persisted through lock helper' );
expect( ! array_key_exists( 'rgzs_ledger_lock', $GLOBALS['options'] ), 'lock released' );

// Product stock = Zoho available (converted) minus local holds, with unit factor and price source.
$GLOBALS['options'][ RGZS_OPTION ] = array( 'enabled' => true, 'cache_seconds' => 30 );
$GLOBALS['meta'][7]['_rgzs_product'] = array( 'item_id' => 'I1', 'kg_per_unit' => '25', 'rate_paise' => 0 ); // Zoho unit = 25-kg bag
$GLOBALS['zoho_response'] = array( 'code' => 0, 'item' => array( 'item_id' => 'I1', 'name' => 'Off grade', 'unit' => 'bag', 'rate' => 2125, 'status' => 'active', 'available_for_sale_stock' => 4 ) );
expect( rgzs_product_enabled( 7 ), 'product enabled when item mapped' );
$stock = rgzs_product_stock( 7, true );
expect( ! empty( $stock['ok'] ) && 100000 === $stock['zoho_g'], '4 bags x 25 kg = 100 kg in Zoho' );
expect( 20000 === $stock['reserved_g'] && 80000 === $stock['available_g'], 'available = 100 kg - 20 kg held' );
expect( 8500 === $stock['rate_paise_per_kg'], 'Rs 2125 per bag -> Rs 85 per kg' );
$calls = count( $GLOBALS['api'] ); rgzs_product_stock( 7, false ); expect( count( $GLOBALS['api'] ) === $calls, 'cached read does not call Zoho' ); rgzs_product_stock( 7, true ); expect( count( $GLOBALS['api'] ) === $calls + 1, 'fresh read calls Zoho' );
$GLOBALS['meta'][7]['_rgzs_product']['rate_paise'] = 9000; delete_transient( rgzs_item_cache_key( 'I1' ) );
expect( 9000 === rgzs_product_stock( 7, true )['rate_paise_per_kg'], 'WordPress price per kg overrides the Zoho rate' );
// Pricing fallbacks — the live-site case: Zoho item has no selling price, Product Master has 5 kg at Rs 1000.
$GLOBALS['meta'][7]['_rgzs_product']['rate_paise'] = 0; $GLOBALS['pack_prices'] = array( '5kg' => 100000 );
$GLOBALS['zoho_response']['item']['rate'] = 0; delete_transient( rgzs_item_cache_key( 'I1' ) );
$stock = rgzs_product_stock( 7, true );
expect( 'packs' === $stock['pricing']['source'] && 20000 === $stock['rate_paise_per_kg'], 'no Zoho rate -> Rs 1000 per 5 kg pack = Rs 200 per kg' );
expect( 60000 === rgzs_product_paise( rgzs_rate_for_grams( $stock['pricing']['tiers'], 3000 ), 3000 ), '3 kg at Rs 200 = Rs 600' );
$GLOBALS['pack_prices'] = array( '5kg' => 100000, '25kg' => 450000 ); // volume tier: Rs 180 per kg from 25 kg
$tiers = rgzs_pricing( 7, rgzs_product_meta( 7 ), array( 'rate' => 0 ) )['tiers'];
expect( 2 === count( $tiers ) && 0 === $tiers[0]['min_g'] && 25000 === $tiers[1]['min_g'], 'tiers ascend and the smallest pack prices from 0 kg' );
expect( 20000 === rgzs_rate_for_grams( $tiers, 3000 ) && 20000 === rgzs_rate_for_grams( $tiers, 24000 ) && 18000 === rgzs_rate_for_grams( $tiers, 25000 ) && 18000 === rgzs_rate_for_grams( $tiers, 110000 ), 'rate follows the highest pack tier reached' );
expect( 0 === rgzs_rate_for_grams( array(), 3000 ), 'no tiers -> no rate' );
$GLOBALS['pack_prices'] = array(); expect( 'none' === rgzs_pricing( 7, rgzs_product_meta( 7 ), array( 'rate' => 0 ) )['source'], 'no price anywhere -> none' );
$GLOBALS['pack_prices'] = array( '5kg' => 100000 );
expect( 'packs' === rgzs_pricing( 7, rgzs_product_meta( 7 ), array( 'rate' => 2125 ) )['source'], 'default: pack prices win over the Zoho rate' );
$GLOBALS['options'][ RGZS_OPTION ]['price_source'] = 'zoho_first';
expect( 'zoho' === rgzs_pricing( 7, rgzs_product_meta( 7 ), array( 'rate' => 2125 ) )['source'] && 'packs' === rgzs_pricing( 7, rgzs_product_meta( 7 ), array( 'rate' => 0 ) )['source'], 'zoho_first uses the Zoho rate when present, packs otherwise' );
$GLOBALS['meta'][7]['_rgzs_product']['rate_paise'] = 9000;
expect( 'override' === rgzs_pricing( 7, rgzs_product_meta( 7 ), array( 'rate' => 2125 ) )['source'], 'per-product Price per kg always wins' );
unset( $GLOBALS['options'][ RGZS_OPTION ]['price_source'] ); $GLOBALS['pack_prices'] = array(); $GLOBALS['zoho_response']['item']['rate'] = 2125; delete_transient( rgzs_item_cache_key( 'I1' ) );

$GLOBALS['meta'][7]['_rgzs_product']['enabled'] = 'no';
expect( ! rgzs_product_enabled( 7 ), 'per-product off switch' );
$GLOBALS['meta'][7]['_rgzs_product']['enabled'] = 'inherit'; $GLOBALS['options'][ RGZS_OPTION ]['enabled'] = false;
expect( ! rgzs_product_enabled( 7 ), 'global off switch' );
$GLOBALS['options'][ RGZS_OPTION ]['enabled'] = true;

// Rules and package scaling.
$GLOBALS['options'][ RGZS_OPTION ] += array( 'min_kg' => '1', 'step_kg' => '0.5', 'max_kg' => '0' );
$rules = rgzs_product_rules( 7 );
expect( 1000 === $rules['min_g'] && 500 === $rules['step_g'] && 0 === $rules['max_g'], 'rules from settings' );
$dims = rgzs_package_dims( 7, 110000 );
expect( 5 === $dims['bags'] && 112.2 === $dims['weight_kg'] && 75.0 === $dims['height_cm'] && 80.0 === $dims['length_cm'], '110 kg = 5 x 25-kg bags scaled from the largest configured pack' );
// Shiprocket: one consignment when a courier takes it, otherwise one parcel per bag with the rates added up.
$GLOBALS['sr_calls'] = array();
$ship = rgzs_shipping( 7, 20000, '226001', 170000 );
expect( ! is_wp_error( $ship ) && 30400 === $ship['rate_paise'] && 1 === $ship['parcels'] && 'Delhivery Surface' === $ship['courier_name'], '20 kg ships as one 20.4 kg parcel: Rs 100 + Rs 204' );
$ship = rgzs_shipping( 7, 30000, '226001', 255000 ); // 30.6 kg combined -> no courier -> 25 kg bag + 5 kg bag
expect( ! is_wp_error( $ship ) && 50600 === $ship['rate_paise'] && 2 === $ship['parcels'] && 'Delhivery Surface (2 parcels)' === $ship['courier_name'] && 'shiprocket' === $ship['source'], '30 kg = 25.5 kg parcel (Rs 355) + 5.1 kg parcel (Rs 151)' );
$GLOBALS['sr_calls'] = array();
$ship = rgzs_shipping( 7, 110000, '226001', 935000 );
expect( ! is_wp_error( $ship ) && 162200 === $ship['rate_paise'] && 5 === $ship['parcels'], '110 kg = 4 x 25.5 kg parcels (Rs 355 each) + 10.2 kg parcel (Rs 202)' );
expect( 2 === count( $GLOBALS['sr_calls'] ), 'combined attempt plus one call per distinct parcel size (25 kg bag memoised from the 30 kg quote)' );
$GLOBALS['options'][ RGZS_OPTION ]['shiprocket_max_kg'] = '20';
$sr = rgzs_shiprocket_rate( 7, 110000, '226001', 935000 ); expect( is_wp_error( $sr ) && 'weight_limit' === $sr->get_error_code(), 'skip-Shiprocket cap applies per parcel (25.5 kg bag > 20 kg cap)' );
$GLOBALS['options'][ RGZS_OPTION ]['shiprocket_max_kg'] = '0';
$GLOBALS['sr_down'] = true;
$ship = rgzs_shipping( 7, 60000, '226002', 510000 ); // new PIN (nothing memoised): combined and per-bag calls all fail, flat rate unset
expect( is_wp_error( $ship ) && 'no_rate' === $ship->get_error_code() && false !== strpos( (string) $ship->get_error_data(), 'No flat' ), 'no rate when neither courier nor flat rate is available, with an admin hint' );
$GLOBALS['options'][ RGZS_OPTION ]['ship_rate_paise'] = 800; // Rs 8/kg
$ship = rgzs_shipping( 7, 110000, '226002', 935000 ); // Shiprocket still down for this PIN
expect( ! is_wp_error( $ship ) && 88000 === $ship['rate_paise'] && 'flat' === $ship['source'], 'flat Rs 8/kg x 110 kg = Rs 880 when no courier quotes' );
expect( 'shiprocket' === rgzs_shipping( 7, 110000, '226001', 935000 )['source'], 'a courier quote is preferred over the flat rate' );
$GLOBALS['options'][ RGZS_OPTION ]['shipping_mode'] = 'per_kg';
expect( 88000 === rgzs_shipping( 7, 110000, '226001', 935000 )['rate_paise'], 'flat-only mode never calls the courier' );
$GLOBALS['options'][ RGZS_OPTION ]['shipping_mode'] = 'none';
expect( 0 === rgzs_shipping( 7, 110000, '226001', 935000 )['rate_paise'], 'no-shipping mode' );

// Zoho item lookup failure fails closed (no stock -> no order).
$GLOBALS['zoho_response'] = array( 'code' => 57, 'message' => 'You are not authorized to perform this operation' ); delete_transient( rgzs_item_cache_key( 'I1' ) );
$stock = rgzs_product_stock( 7, true );
expect( empty( $stock['ok'] ) && false !== strpos( $stock['error'], 'scope' ), 'scope error surfaces a re-authorise hint and blocks' );

echo "Zoho stock & custom quantity tests passed.\n";
