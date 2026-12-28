<?php
// Standalone product master tests with mocked WordPress storage.
define( 'ABSPATH', __DIR__ ); $GLOBALS['mock_meta'] = array();
function set_transient( ...$args ) {} function get_current_user_id() { return 1; } function add_action( ...$args ) {} function __( $value, $domain = null ) { return $value; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['mock_meta'][$id][$key] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['mock_meta'][$id][$key] = $value; }
function wp_verify_nonce( $value, $action ) { return $value === 'valid'; } function sanitize_text_field( $value ) { return $value; }
function wp_unslash( $value ) { return $value; } function wp_is_post_revision( $id ) { return false; } function current_user_can( ...$args ) { return true; }
require __DIR__ . '/../inc/product-master.php';
function check( $condition, $message ) { if ( ! $condition ) { throw new Exception( $message ); } }
$default = raghushree_master_variations( 42 );
check( isset( $default['5kg'], $default['10kg'], $default['15kg'], $default['20kg'], $default['25kg'] ) && ! isset( $default['30kg'] ) && ! $default['5kg']['enabled'], 'five packs disabled by default, no 30kg' );
check( $default['sample']['price_paise'] === 0 && $default['sample']['gst_bps'] === 1800, 'free sample and default GST' );
$GLOBALS['mock_meta'][42]['_raghushree_master_variations'] = array( '10kg' => array( 'price_paise' => 12345, 'enabled' => true ), '30kg' => array( 'price_paise' => 30000, 'enabled' => true ) );
$old = raghushree_master_variations( 42 ); check( $old['10kg']['price_paise'] === 12345 && ! isset( $old['30kg'] ), 'preserve saved pack and hide 30kg' );
$_POST = array( 'raghushree_master_nonce' => 'valid', 'rg_product_type' => 'pipe', 'rg_gst' => '12.50', 'rg_hsn' => '3917', 'rg_packet_label' => 'packet', 'rg_packet_price' => '100.25', 'rg_packet_rows' => "1, 8, 40, 30, 20", 'raghushree_master_price' => array( '10kg' => '100.25' ), 'raghushree_master_enabled' => array( '10kg' => '1', 'sample' => '1' ), 'raghushree_master_shipping' => array( '10kg' => array( 'weight_kg' => '10.5', 'length_cm' => '40', 'width_cm' => '30', 'height_cm' => '20' ) ) );
raghushree_master_box_save( 42 ); $saved = $GLOBALS['mock_meta'][42]; $packs = raghushree_master_variations( 42 ); $commerce = raghushree_product_commerce( 42 );
check( 'polymer' === $commerce['type'] && ! isset( $commerce['packet_rows'] ) && ! isset( $commerce['packet_price_paise'] ), 'legacy pipe/packet fields are ignored: this site stores polymer products only' );
check( $commerce['gst_bps'] === 1250 && $commerce['hsn'] === '3917', 'GST and HSN saved' );
check( ! isset( $packs['packet_1'] ) && $packs['10kg']['price_paise'] === 10025 && $packs['10kg']['enabled'] && $packs['10kg']['weight_kg'] === '10.5' && $packs['10kg']['gst_bps'] === 1250 && $packs['10kg']['hsn'] === '3917' && $packs['10kg']['product_type'] === 'polymer', 'polymer pack price, measurements and GST; no packet rows' );
check( $packs['sample']['price_paise'] === 0 && $packs['sample']['enabled'], 'sample remains free' );
check( isset( $saved['_raghushree_master_variations']['30kg'] ), 'old 30kg data retained' );
$GLOBALS['mock_meta'][42]['_raghushree_commerce'] = array( 'type' => 'pipe', 'gst_bps' => 1800, 'hsn' => '', 'packet_label' => 'packet', 'packet_price_paise' => 5000, 'packet_rows' => array( 1 => array( 'weight_kg' => '8', 'length_cm' => '40', 'width_cm' => '30', 'height_cm' => '20' ) ) );
$legacy = raghushree_master_variations( 42 );
check( 'polymer' === raghushree_product_commerce( 42 )['type'] && ! isset( $legacy['packet_1'] ) && isset( $legacy['10kg'] ) && $legacy['10kg']['product_type'] === 'polymer', 'a product saved as pipe by an older theme is read as a polymer product' );
$GLOBALS['mock_meta'][42] = $saved;
$_POST['raghushree_master_shipping']['10kg']['weight_kg'] = '-1'; raghushree_master_box_save( 42 ); check( $GLOBALS['mock_meta'][42] === $saved, 'invalid measurements rejected' );
$_POST['raghushree_master_shipping']['10kg']['weight_kg'] = '10.5'; $_POST['rg_gst'] = '101'; raghushree_master_box_save( 42 ); check( $GLOBALS['mock_meta'][42] === $saved, 'invalid GST rejected' );
$_POST['rg_gst'] = '12.50'; $_POST['raghushree_master_price']['10kg'] = '0'; raghushree_master_box_save( 42 ); check( $GLOBALS['mock_meta'][42] === $saved, 'enabled pack without a price rejected' );
echo "Product master smoke tests passed.\n";
