<?php
// Raghushree Zoho Stock & Custom Quantity on the QUOTE-ONLY Raghushree site (RAGHUSHREE_CHECKOUT_FLOW = quote).
// Scenario: Zoho holds 100 kg of "Off grade". 110 kg is blocked by live stock, 100 kg is quoted and the delivery
// form saves a quotation request: no Razorpay order, no stock hold, rgpay_quote_requested fires for Zoho Books.
// Run: php tests/zoho-stock-quote-test.php
define( 'ABSPATH', __DIR__ ); define( 'RAGHUSHREE_CHECKOUT_FLOW', 'quote' );
define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
$GLOBALS['options'] = array(); $GLOBALS['meta'] = array(); $GLOBALS['transients'] = array(); $GLOBALS['calls'] = array(); $GLOBALS['next_post'] = 500;
$GLOBALS['zoho_available'] = 4; // bags of 25 kg
class JsonExit extends Exception { public $payload; public $status; public function __construct( $payload, $status ) { parent::__construct( 'json' ); $this->payload = $payload; $this->status = $status; } }
function add_action( ...$a ) {} function add_filter( ...$a ) {} function apply_filters( $tag, $value, ...$a ) { return $value; }
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['options'] ) ? $GLOBALS['options'][ $k ] : $d; } function update_option( $k, $v, $a = null ) { $GLOBALS['options'][ $k ] = $v; return true; }
function add_option( $k, $v, $d = '', $a = null ) { if ( array_key_exists( $k, $GLOBALS['options'] ) ) { return false; } $GLOBALS['options'][ $k ] = $v; return true; } function delete_option( $k ) { unset( $GLOBALS['options'][ $k ] ); return true; }
function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; } function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transients'][ $k ] = $v; return true; } function delete_transient( $k ) { unset( $GLOBALS['transients'][ $k ] ); return true; }
function wp_cache_delete( ...$a ) { return true; }
function get_post_meta( $id, $k, $s = false ) { return $GLOBALS['meta'][ $id ][ $k ] ?? ''; } function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ $id ][ $k ] = $v; return true; } function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ $id ][ $k ] ); return true; }
function add_post_meta( $id, $k, $v, $unique = false ) { if ( $unique && isset( $GLOBALS['meta'][ $id ][ $k ] ) ) { return false; } $GLOBALS['meta'][ $id ][ $k ] = $v; return true; }
function get_post( $id ) { return 7 === (int) $id ? (object) array( 'ID' => 7, 'post_type' => 'products', 'post_status' => 'publish' ) : (object) array( 'ID' => $id, 'post_type' => 'rgpay_order', 'post_status' => 'publish' ); }
function get_page_template_slug( $p ) { return ''; } function get_the_title( $p ) { return 'Off Grade PP'; }
function wp_insert_post( $a, $e = false ) { return ++$GLOBALS['next_post']; } function wp_update_post( $a ) { return true; } function wp_schedule_single_event( ...$a ) { return true; }
function wp_unslash( $v ) { return $v; } function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); } function wp_strip_all_tags( $v ) { return strip_tags( (string) $v ); } function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $v ) ); }
function sanitize_email( $v ) { return strtolower( trim( (string) $v ) ); } function is_email( $v ) { return (bool) filter_var( $v, FILTER_VALIDATE_EMAIL ); } function absint( $v ) { return abs( (int) $v ); }
function wp_json_encode( $v ) { return json_encode( $v ); } function wp_salt( $s = '' ) { return 'salt'; } function get_current_user_id() { return 0; }
function check_ajax_referer( ...$a ) { return true; }
function wp_send_json_success( $data = null ) { throw new JsonExit( array( 'success' => true, 'data' => $data ), 200 ); } function wp_send_json_error( $data = null, $status = 400 ) { throw new JsonExit( array( 'success' => false, 'data' => $data ), $status ); }
class WP_Error { public $code; public $message; public $data; public function __construct( $c = '', $m = '', $d = null ) { $this->code = $c; $this->message = $m; $this->data = $d; } public function get_error_data() { return $this->data; } public function get_error_code() { return $this->code; } public function get_error_message() { return $this->message; } }
function is_wp_error( $v ) { return $v instanceof WP_Error; } function wp_remote_retrieve_response_code( $r ) { return $r['response']['code']; } function wp_remote_retrieve_body( $r ) { return $r['body']; }
// Theme + payments + Zoho Books plugin surface.
function raghushree_product_commerce( $id ) { return array( 'type' => 'polymer', 'gst_bps' => 1800, 'hsn' => '3902' ); }
function raghushree_master_variations( $id ) { return array( '25kg' => array( 'enabled' => true, 'weight_kg' => '25.5', 'length_cm' => '80', 'width_cm' => '50', 'height_cm' => '15' ), 'sample' => array() ); }
function raghushree_tax_paise( $paise, $bps ) { return intdiv( (int) $paise * (int) $bps + 5000, 10000 ); }
$GLOBALS['options']['raghushree_payment_settings'] = array( 'mode' => 'test', 'pickup_pincode' => '208001', 'razorpay_key_id' => 'rzp_test_x', 'razorpay_key_secret' => 's', 'razorpay_webhook_secret' => 'w', 'checkout_enabled' => true, 'shiprocket_email' => 'e', 'shiprocket_password' => 'p' );
function raghushree_rates_only_theme_ready() { return true; } function raghushree_tax_pricing_theme_ready() { return true; } function raghushree_fetch_shipping_quote( ...$a ) {} function is_ssl() { return true; }
$GLOBALS['actions'] = array(); function do_action( $hook, ...$a ) { $GLOBALS['actions'][] = $hook; }
function rgzb_settings() { return array( 'client_id' => 'id', 'client_secret' => 'secret', 'accounts_url' => 'https://accounts.zoho.in', 'api_base' => 'https://www.zohoapis.in/books/v3', 'organization_id' => '123' ); }
function rgzb_token_store() { return array( 'refresh_token' => 'r' ); } function rgzb_get_token( $f = false ) { return 'tok'; } function rgzb_api_base( $s = null ) { return 'https://www.zohoapis.in/books/v3'; }
function rgzb_test_mode_active() { return false; } function rgzb_reference_number( $id, $s ) { return 'RG-' . $id . '-ref'; }
function rgzb_build_payload( $id ) { return array( 'payload' => array( 'customer_name' => 'Asha Verma', 'place_of_supply' => 'UP', 'shipping_address' => array( 'city' => 'Lucknow' ) ), 'record' => get_post_meta( $id, '_rgpay_record', true ) ); }
function rgzb_find_or_create_customer( $email, $payload ) { return 'CUST1'; }
function wp_remote_request( $url, $args ) {
	$GLOBALS['calls'][] = $args['method'] . ' ' . preg_replace( '/\?.*/', '', $url ) . ( isset( $args['body'] ) ? ' ' . $args['body'] : '' );
	$ok = function ( $body ) { return array( 'body' => json_encode( $body ), 'response' => array( 'code' => 200 ) ); };
	if ( false !== strpos( $url, '/items/' ) ) { return $ok( array( 'code' => 0, 'item' => array( 'item_id' => 'I1', 'name' => 'Off grade', 'unit' => 'bag', 'rate' => 2125, 'status' => 'active', 'available_for_sale_stock' => $GLOBALS['zoho_available'] ) ) ); }
	if ( false !== strpos( $url, '/status/open' ) ) { $GLOBALS['zoho_available'] = 0; return $ok( array( 'code' => 0, 'message' => 'Sales order marked as open.' ) ); } // Confirming commits the stock.
	if ( 'POST' === $args['method'] && false !== strpos( $url, '/salesorders?' ) ) { $GLOBALS['so_body'] = json_decode( $args['body'], true ); return $ok( array( 'code' => 0, 'salesorder' => array( 'salesorder_id' => 'SO1', 'salesorder_number' => 'SO-00007', 'status' => 'draft' ) ) ); }
	return $ok( array( 'code' => 5, 'message' => 'unexpected call' ) );
}
function wp_remote_post( $url, $args ) { $GLOBALS['razorpay_calls'][] = $url; return array( 'body' => '{}', 'response' => array( 'code' => 500 ) ); }

require __DIR__ . '/../integrations/raghushree-payments/raghushree-payments.php';
require __DIR__ . '/../integrations/raghushree-zoho-stock/raghushree-zoho-stock.php';

function expect( $c, $label ) { if ( ! $c ) { throw new Exception( 'FAILED: ' . $label ); } }
function ajax( $fn, $post ) { $_POST = $post; $_SERVER['REMOTE_ADDR'] = '203.0.113.5'; try { $fn(); return null; } catch ( JsonExit $e ) { return $e; } }

$GLOBALS['options'][ RGZS_OPTION ] = array( 'enabled' => true, 'shipping_mode' => 'per_kg', 'ship_rate_paise' => 800, 'min_kg' => '1', 'step_kg' => '1' );
$GLOBALS['meta'][7]['_rgzs_product'] = array( 'item_id' => 'I1', 'kg_per_unit' => '25' );

expect( rgpay_quote_only() && ! rgpay_checkout_ready() && rgpay_quote_flow_ready() && rgzs_flow_ready(), 'quote-only site: payment closed, quotation flow open' );
expect( array() === rgzs_blockers( 7 ), 'custom kg is live on the quote-only site without Razorpay keys being used' );

// Live stock still gates the quantity.
$r = ajax( 'rgzs_quote_intercept', array( 'option' => 'custom_110000g', 'product_id' => 7, 'pincode' => '226001' ) );
expect( $r && ! $r->payload['success'] && 100000 === $r->payload['data']['available_g'], '110 kg blocked when 100 kg available' );

// 100 kg quoted; the token is issued for the quotation form (not for payment).
$r = ajax( 'rgzs_quote_intercept', array( 'option' => 'custom_100000g', 'product_id' => 7, 'pincode' => '226001' ) );
expect( $r && $r->payload['success'] && 64 === strlen( $r->payload['data']['checkout_token'] ), '100 kg quoted with a form token' );
$q = $r->payload['data'];
expect( 850000 === $q['product_paise'] && 1097400 === $q['total_paise'], 'same pricing maths as the paid flow' );

// The Razorpay handler refuses custom-kg tokens on a quote-only site.
$customer = array( 'first_name' => 'Asha', 'last_name' => 'Verma', 'email' => 'asha@example.com', 'phone' => '9876543210', 'address' => '12 MG Road', 'city' => 'Lucknow', 'state' => 'UP' );
$r = ajax( 'rgzs_checkout_intercept', array_merge( $customer, array( 'quote_token' => $q['checkout_token'] ) ) );
expect( $r && ! $r->payload['success'] && empty( $GLOBALS['razorpay_calls'] ), 'payment start refused, Razorpay never called' );
expect( is_array( get_transient( 'rgpay_q_' . hash( 'sha256', $q['checkout_token'] ) ) ), 'refusal leaves the token usable for the quotation' );

// Fixed-pack token: the interceptor steps aside for the payments plugin.
set_transient( 'rgpay_q_' . hash( 'sha256', str_repeat( 'b', 64 ) ), array( 'quote' => array(), 'pack' => array(), 'product_id' => 7, 'option' => '5kg', 'pin' => '226001', 'mode' => 'test' ) );
expect( null === ajax( 'rgzs_quote_request_intercept', array( 'quote_token' => str_repeat( 'b', 64 ) ) ), 'fixed-pack quotation passes through' );

// Quotation request for the custom quantity.
$r = ajax( 'rgzs_quote_request_intercept', array_merge( $customer, array( 'quote_token' => $q['checkout_token'] ) ) );
expect( $r && $r->payload['success'], 'quotation request accepted: ' . json_encode( $r ? $r->payload : null ) );
$d = $r->payload['data']; $order_id = $d['internal_order_id'];
expect( 501 === $order_id && 'quote_requested' === $d['status'], 'quotation reference returned' );
expect( 'quote_requested' === get_post_meta( $order_id, '_rgpay_status', true ), 'order saved as quote_requested' );
$record = get_post_meta( $order_id, '_rgpay_record', true );
expect( 'quote' === $record['flow'] && 1097400 === $record['total_paise'] && 'asha@example.com' === $record['customer']['email'] && '226001' === $record['customer']['pincode'] && 'custom_100000g' === $record['snapshot']['option'], 'record keeps the custom quantity, total and customer for Zoho Books' );
$custom = get_post_meta( $order_id, '_rgzs_custom', true );
expect( 100000 === $custom['grams'] && 'I1' === $custom['item_id'] && 'quote' === $custom['flow'], 'custom-kg details stored on the quotation' );
expect( in_array( 'rgpay_quote_requested', $GLOBALS['actions'], true ) && ! in_array( 'rgpay_order_paid', $GLOBALS['actions'], true ), 'rgpay_quote_requested fired for the Zoho Books plugin' );
expect( empty( $GLOBALS['razorpay_calls'] ) && '' === get_post_meta( $order_id, '_rgpay_razorpay_order', true ), 'no Razorpay order' );
expect( 0 === rgzs_reserved_grams( 'I1' ) && empty( rgzs_ledger()[ $order_id ] ), 'no stock hold for a quotation (stock sync is read-only)' );
expect( false === get_transient( 'rgpay_q_' . hash( 'sha256', $q['checkout_token'] ) ), 'token consumed' );
expect( null === ajax( 'rgzs_quote_request_intercept', array_merge( $customer, array( 'quote_token' => $q['checkout_token'] ) ) ), 'replay steps aside (payments plugin answers expired)' );

// Another buyer still sees the full 100 kg: a quotation does not reserve anything.
$r = ajax( 'rgzs_quote_intercept', array( 'option' => 'custom_100000g', 'product_id' => 7, 'pincode' => '226001' ) );
expect( $r && $r->payload['success'], 'second buyer can still be quoted the full quantity' );

// Stock drops before the form is submitted: the quotation is refused with the live figure.
$q2 = $r->payload['data']; $GLOBALS['zoho_available'] = 2; delete_transient( rgzs_item_cache_key( 'I1' ) );
$r = ajax( 'rgzs_quote_request_intercept', array_merge( $customer, array( 'quote_token' => $q2['checkout_token'] ) ) );
expect( $r && ! $r->payload['success'] && 50000 === $r->payload['data']['available_g'], 'fresh stock check before saving the quotation' );

echo "Zoho stock quote-only flow tests passed.\n";
