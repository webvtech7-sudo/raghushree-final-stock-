<?php
// Raghushree Zoho Stock & Custom Quantity: request flow with stubbed WordPress, Zoho and Razorpay.
// Scenario: Zoho holds 100 kg of "Off grade". A customer asks for 110 kg (blocked), then 100 kg (quoted,
// checkout started, held), a second customer is blocked, payment confirms, a Zoho sales order is confirmed.
// Run: php tests/zoho-stock-flow-test.php
define( 'ABSPATH', __DIR__ );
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
function rgpay_settings() { return array( 'mode' => 'test', 'pickup_pincode' => '208001', 'razorpay_key_id' => 'rzp_test_x', 'razorpay_key_secret' => 's' ); }
function rgpay_checkout_ready() { return true; } function rgpay_limit( $v, $n ) { return substr( $v, 0, $n ); } function rgpay_post_text( $k, $n = 100 ) { return rgpay_limit( sanitize_text_field( $_POST[ $k ] ?? '' ), $n ); }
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
function wp_remote_post( $url, $args ) { $GLOBALS['razorpay_body'] = json_decode( $args['body'], true ); return array( 'body' => json_encode( array( 'id' => 'order_ABC123', 'amount' => $GLOBALS['razorpay_body']['amount'], 'currency' => 'INR' ) ), 'response' => array( 'code' => 200 ) ); }

require __DIR__ . '/../integrations/raghushree-zoho-stock/raghushree-zoho-stock.php';

function expect( $c, $label ) { if ( ! $c ) { throw new Exception( 'FAILED: ' . $label ); } }
function ajax( $fn, $post ) { $_POST = $post; $_SERVER['REMOTE_ADDR'] = '203.0.113.5'; try { $fn(); return null; } catch ( JsonExit $e ) { return $e; } }

$GLOBALS['options'][ RGZS_OPTION ] = array( 'enabled' => true, 'shipping_mode' => 'per_kg', 'ship_rate_paise' => 800, 'min_kg' => '1', 'step_kg' => '1' );
$GLOBALS['meta'][7]['_rgzs_product'] = array( 'item_id' => 'I1', 'kg_per_unit' => '25' );

// Fixed packs and samples are left to the theme: the interceptor returns without output.
expect( null === ajax( 'rgzs_quote_intercept', array( 'option' => '5kg', 'product_id' => 7, 'pincode' => '226001' ) ), 'fixed pack passes through' );
expect( null === ajax( 'rgzs_quote_intercept', array( 'option' => 'sample', 'product_id' => 7, 'pincode' => '226001' ) ), 'sample passes through' );

// 110 kg requested, 100 kg in Zoho: blocked with the live figure.
$r = ajax( 'rgzs_quote_intercept', array( 'option' => 'custom_110000g', 'product_id' => 7, 'pincode' => '226001' ) );
expect( $r && ! $r->payload['success'] && 100000 === $r->payload['data']['available_g'] && false !== strpos( $r->payload['data']['message'], 'Only 100 kg' ), '110 kg blocked when 100 kg available' );

// 100 kg: priced from the Zoho rate (Rs 2125/bag = Rs 85/kg), flat Rs 8/kg freight, GST on both, checkout token issued.
$r = ajax( 'rgzs_quote_intercept', array( 'option' => 'custom_100000g', 'product_id' => 7, 'pincode' => '226001' ) );
expect( $r && $r->payload['success'], '100 kg quoted' );
$q = $r->payload['data'];
expect( 850000 === $q['product_paise'] && 153000 === $q['product_gst_paise'] && 80000 === $q['rate_paise'] && 14400 === $q['shipping_gst_paise'] && 1097400 === $q['total_paise'], 'quote maths: 8500 + 1530 + 800 + 144 = Rs 10974' );
expect( '100 kg' === $q['option_name'] && 'Off Grade PP' === $q['product_name'] && 64 === strlen( $q['checkout_token'] ), 'quote labels and token' );
$snapshot = get_transient( 'rgpay_q_' . hash( 'sha256', $q['checkout_token'] ) );
expect( is_array( $snapshot ) && 100000 === $snapshot['rgzs']['grams'] && 850000 === $snapshot['pack']['price_paise'] && 'custom_100000g' === $snapshot['option'], 'snapshot stored in the payments format with rgzs data' );

// Checkout start: a snapshot without rgzs data is ignored (payments plugin handles it).
set_transient( 'rgpay_q_' . hash( 'sha256', str_repeat( 'b', 64 ) ), array( 'quote' => array(), 'pack' => array(), 'product_id' => 7, 'option' => '5kg', 'pin' => '226001', 'mode' => 'test' ) );
expect( null === ajax( 'rgzs_checkout_intercept', array( 'quote_token' => str_repeat( 'b', 64 ) ) ), 'fixed-pack checkout passes through' );

// Checkout start with the custom token: validates, re-checks stock, creates the order, holds 100 kg, creates the Razorpay order.
$customer = array( 'first_name' => 'Asha', 'last_name' => 'Verma', 'email' => 'asha@example.com', 'phone' => '9876543210', 'address' => '12 MG Road', 'city' => 'Lucknow', 'state' => 'UP' );
$r = ajax( 'rgzs_checkout_intercept', array_merge( $customer, array( 'quote_token' => $q['checkout_token'] ) ) );
expect( $r && $r->payload['success'], 'checkout started' );
$order_id = $r->payload['data']['internal_order_id']; $d = $r->payload['data'];
expect( 501 === $order_id && 'order_ABC123' === $d['razorpay_order_id'] && 1097400 === $d['amount'] && 1097400 === $GLOBALS['razorpay_body']['amount'] && 'Off Grade PP — 100 kg' === $d['description'], 'Razorpay order for the quoted total' );
$record = get_post_meta( $order_id, '_rgpay_record', true );
expect( 'pending' === get_post_meta( $order_id, '_rgpay_status', true ) && 1097400 === $record['total_paise'] && 'asha@example.com' === $record['customer']['email'] && '226001' === $record['customer']['pincode'], 'order record compatible with the payments plugin' );
expect( 100000 === get_post_meta( $order_id, '_rgzs_custom', true )['grams'] && 'pending' === rgzs_ledger()[ $order_id ]['status'] && 100000 === rgzs_reserved_grams( 'I1' ), '100 kg held while paying' );
expect( false === get_transient( 'rgpay_q_' . hash( 'sha256', $q['checkout_token'] ) ), 'quote token consumed' );
// Reusing the token: the snapshot is gone, so the interceptor steps aside and the payments plugin answers "quote expired".
expect( null === ajax( 'rgzs_checkout_intercept', array_merge( $customer, array( 'quote_token' => $q['checkout_token'] ) ) ) && array_key_exists( 'rgpay_quote_' . hash( 'sha256', $q['checkout_token'] ), $GLOBALS['options'] ), 'token consumed and claim recorded' );

// A second customer now sees 0 kg available even though Zoho still says 100 kg.
$r = ajax( 'rgzs_quote_intercept', array( 'option' => 'custom_1000g', 'product_id' => 7, 'pincode' => '226001' ) );
expect( $r && ! $r->payload['success'] && 0 === $r->payload['data']['available_g'], 'second buyer blocked by the hold' );

// Same customer abandoning Razorpay and quoting again is not blocked by their own hold.
$r = ajax( 'rgzs_quote_intercept', array( 'option' => 'custom_100000g', 'product_id' => 7, 'pincode' => '226001' ) );
expect( $r && ! $r->payload['success'], 'quote step still sees the hold' );
rgzs_release_pending_for( hash( 'sha256', 'asha@example.com' ) );
expect( 0 === rgzs_reserved_grams( 'I1' ), 'checkout start releases the same customer\'s earlier pending hold' );
rgzs_ledger_set( $order_id, array( 'status' => 'pending', 'expires' => time() + 600 ) ); // restore for the payment step

// Payment confirmed: hold becomes "paid", a sales order is created and confirmed, Zoho now owns the deduction.
$GLOBALS['meta'][ $order_id ]['_rgpay_status'] = 'paid'; $GLOBALS['meta'][ $order_id ]['_rgpay_payment_id'] = 'pay_XYZ';
rgzs_on_order_paid( $order_id, 'pay_XYZ' );
expect( 'confirmed' === get_post_meta( $order_id, '_rgzs_so_status', true ) && 'SO1' === get_post_meta( $order_id, '_rgzs_salesorder_id', true ) && 'SO-00007' === get_post_meta( $order_id, '_rgzs_salesorder_number', true ), 'sales order created and confirmed' );
$so = $GLOBALS['so_body'];
expect( 'CUST1' === $so['customer_id'] && 'I1' === $so['line_items'][0]['item_id'] && 4.0 === (float) $so['line_items'][0]['quantity'] && 2125.0 === (float) $so['line_items'][0]['rate'] && 800.0 === (float) $so['shipping_charge'] && '3902' === $so['line_items'][0]['hsn_or_sac'] && 'RG-501-ref' === $so['reference_number'], 'sales order lines: 4 bags @ Rs 2125, freight Rs 800, HSN, reference' );
expect( 'synced' === rgzs_ledger()[ $order_id ]['status'] && 0 === rgzs_reserved_grams( 'I1' ), 'local hold released once Zoho has the sales order' );
$stock = rgzs_product_stock( 7, true );
expect( 0 === $stock['available_g'], 'Zoho now reports 0 available after the committed sales order' );

// Manual mode: nothing is sent to Zoho, the paid quantity stays held locally.
$GLOBALS['options'][ RGZS_OPTION ]['after_paid'] = 'none'; $GLOBALS['zoho_available'] = 2; $GLOBALS['calls'] = array();
$GLOBALS['meta'][600] = array( '_rgpay_status' => 'paid', '_rgzs_custom' => array( 'grams' => 30000, 'item_id' => 'I1', 'kg_per_unit' => 25, 'rate_paise_per_kg' => 8500 ), '_rgpay_record' => array( 'total_paise' => 1 ) );
rgzs_on_order_paid( 600, 'pay_2' );
expect( 'manual' === get_post_meta( 600, '_rgzs_so_status', true ) && 30000 === rgzs_reserved_grams( 'I1' ) && empty( $GLOBALS['calls'] ), 'manual mode holds locally without Zoho writes' );
expect( 20000 === rgzs_product_stock( 7, true )['available_g'], '50 kg in Zoho minus 30 kg held = 20 kg sellable' );

// Self-diagnosis: the meta box / admin banner must name the exact reason the dropdown is still shown.
expect( array() === rgzs_blockers( 7 ), 'fully configured product reports no blockers' );
$GLOBALS['options'][ RGZS_OPTION ]['enabled'] = false;
expect( false !== strpos( implode( ' ', rgzs_blockers( 7 ) ), 'Global switch is off' ), 'global switch off is reported' );
$GLOBALS['options'][ RGZS_OPTION ]['enabled'] = true; $saved = $GLOBALS['meta'][7]['_rgzs_product'];
$GLOBALS['meta'][7]['_rgzs_product'] = array( 'item_id' => '' );
expect( false !== strpos( implode( ' ', rgzs_blockers( 7 ) ), 'No Zoho item is mapped' ), 'missing item mapping is reported' );
$GLOBALS['meta'][7]['_rgzs_product'] = $saved;

echo "Zoho stock & custom quantity flow tests passed.\n";
