<?php
/**
 * Clean-theme smoke tests: the Raghushree theme carries polymer raw materials only.
 *
 * VIPUL Pipes runs on its own website/theme, so this theme must not ship any
 * pipe catalog data, pipe image slots, VIPUL settings or VIPUL copy. Verifies:
 * - static scan: no "vipul" reference and no pipe catalog/image slot left in the theme;
 * - catalog definitions and Product Master are polymer-only (legacy pipe meta is read as polymer);
 * - the home hero renders one polymer banner without carousel arrows;
 * - the catalog listing sidebar lists polymer categories only;
 * - the purchase box shows pack sizes (no packet stepper) even for a legacy "pipe" product.
 *
 * Run with: php tests/clean-theme-test.php
 */

define( 'ABSPATH', __DIR__ );

set_error_handler(
	function ( $severity, $message, $file, $line ) {
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

function check( $condition, $message ) {
	if ( ! $condition ) {
		throw new Exception( $message );
	}
}

$theme = dirname( __DIR__ );

// ---------------------------------------------------------------------------
// 1. Static scan of the shipped theme files (integrations/ are plugin copies,
//    tests/ are these tests).
// ---------------------------------------------------------------------------
$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $theme, FilesystemIterator::SKIP_DOTS ) );
$scanned = 0;
foreach ( $files as $file ) {
	$path = str_replace( '\\', '/', $file->getPathname() );
	$rel  = substr( $path, strlen( $theme ) + 1 );
	if ( 0 === strpos( $rel, 'integrations/' ) || 0 === strpos( $rel, 'tests/' ) ) {
		continue;
	}
	if ( ! preg_match( '/\.(php|js|css|md|txt|html|json)$/', $rel ) ) {
		continue;
	}
	$source = file_get_contents( $path );
	check( false === stripos( $source, 'vipul' ), "no VIPUL reference may remain in the theme: $rel" );
	check( ! preg_match( '/pvc-tubing|pvc-suction-pipes|lay-flat-pipes|industrial-hoses/', $source ), "no pipe catalog slug may remain in the theme: $rel" );
	check( ! preg_match( '/home_hero_pipes|_cat_(tubing|hoses|suction_pipes|lay_flat)/', $source ), "no pipe image slot may remain in the theme: $rel" );
	$scanned++;
}
check( $scanned > 50, "the scan covered the theme files ($scanned)" );
check( ! file_exists( $theme . '/inc/vipul-redirect.php' ), 'the VIPUL redirect/Customizer file is gone' );
check( false === strpos( file_get_contents( $theme . '/functions.php' ), 'vipul' ), 'functions.php does not load any VIPUL file' );

// ---------------------------------------------------------------------------
// 2. Minimal WordPress stubs for the rendered templates.
// ---------------------------------------------------------------------------
function __( $text, $domain = null ) { return $text; }
function _e( $text, $domain = null ) { echo $text; }
function _n( $single, $plural, $number, $domain = null ) { return 1 === (int) $number ? $single : $plural; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url_raw( $text ) { return (string) $text; }
function esc_html_e( $text, $domain = null ) { echo esc_html( $text ); }
function esc_attr_e( $text, $domain = null ) { echo esc_attr( $text ); }
function esc_textarea( $text ) { return esc_html( $text ); }
function sanitize_title( $s ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $s ) ), '-' ); }
function sanitize_text_field( $s ) { return trim( (string) $s ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $s ) ); }
function wp_unslash( $v ) { return $v; }
function absint( $v ) { return abs( (int) $v ); }
function add_query_arg( $args, $url = '' ) { return $url . '?' . http_build_query( (array) $args ); }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function apply_filters( $tag, $value, ...$args ) { return $value; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][ $id ][ $key ] = $value; }
function get_template_directory() { return dirname( __DIR__ ); }
function get_template_directory_uri() { return 'https://example.test/wp-content/themes/raghushree'; }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function admin_url( $path = '' ) { return 'https://example.test/wp-admin/' . $path; }
function wp_create_nonce( $action ) { return 'nonce'; }
function wp_json_encode( $data ) { return json_encode( $data ); }
function is_tax( $taxonomy = '' ) { return false; }
function get_queried_object() { return null; }
function get_the_terms( $id, $taxonomy ) { return array(); }
function get_template_part( $slug, $name = null, $args = array() ) {
	$GLOBALS['parts'][] = $slug;
	if ( 'template-parts/components/buttons' === $slug ) {
		foreach ( (array) $args['buttons'] as $button ) {
			echo '<a class="btn" href="' . esc_url( $button['url'] ) . '">' . esc_html( $button['label'] ) . '</a>';
		}
	}
}
function raghushree_get_company_info() { return array( 'phone_href' => 'tel:+918303715071', 'email' => 'marketing@raghushree.com' ); }
function raghushree_get_whatsapp_url( $message = '' ) { return 'https://wa.me/918303715071'; }
function raghushree_get_products_url( $query_args = array() ) { return add_query_arg( $query_args, 'https://example.test/products/' ); }
function raghushree_get_enquiry_url( $params = array() ) { return add_query_arg( $params, 'https://example.test/contact/' ); }
function raghushree_icon( $name, $class = '' ) { return '<svg data-icon="' . esc_attr( $name ) . '"></svg>'; }
function raghushree_render_image( $slot_key, $args = array() ) { echo '<img data-slot="' . esc_attr( $slot_key ) . '" alt="">'; }
function raghushree_quote_only_flow() { return true; }
class WP_Term { public $slug; public $name; public $count; public $term_id; }
class WP_Query {
	public $posts = array(); public $found_posts = 0; public $max_num_pages = 0;
	public function __construct( $args ) { $GLOBALS['last_query_args'] = $args; }
	public function have_posts() { return ! empty( $this->posts ); }
}

require $theme . '/inc/catalog-v2.php';
require $theme . '/inc/product-master.php';

function render( $file, $args = array() ) {
	$GLOBALS['args']  = $args;
	$GLOBALS['parts'] = array();
	ob_start();
	$args = $GLOBALS['args'];
	include dirname( __DIR__ ) . '/' . $file;
	return ob_get_clean();
}

// ---------------------------------------------------------------------------
// 3. Catalog definitions and Product Master are polymer-only.
// ---------------------------------------------------------------------------
$definitions = raghushree_catalog_definitions();
check( array( 'pvc-granules', 'pvc-resin', 'pp-granules', 'ldpe-granules', 'hdpe-granules' ) === array_keys( $definitions ), 'catalog holds the five polymer categories only' );
foreach ( $definitions as $slug => $definition ) {
	check( 'polymer' === $definition['type'], "$slug is a polymer category" );
	foreach ( $definition['products'] as $title ) {
		check( ! preg_match( '/pipe|hose|tube|tubing/i', $title ), "polymer listing title has no pipe product: $title" );
	}
}

$GLOBALS['meta'][7]['_raghushree_commerce'] = array( 'type' => 'pipe', 'gst_bps' => 1800, 'hsn' => '3917', 'packet_label' => 'packet', 'packet_price_paise' => 5000, 'packet_rows' => array( 1 => array( 'weight_kg' => '8', 'length_cm' => '40', 'width_cm' => '30', 'height_cm' => '20' ) ) );
$GLOBALS['meta'][7]['_raghushree_master_variations'] = array( '10kg' => array( 'price_paise' => 86000, 'enabled' => true, 'weight_kg' => '10.5', 'length_cm' => '40', 'width_cm' => '30', 'height_cm' => '20' ) );
$packs = raghushree_master_variations( 7 );
check( 'polymer' === raghushree_product_commerce( 7 )['type'], 'a product saved as "pipe" by an older theme is treated as polymer' );
check( ! isset( $packs['packet_1'] ) && ! empty( $packs['10kg']['enabled'] ) && 'polymer' === $packs['10kg']['product_type'], 'legacy packet rows are never offered; polymer packs are' );

// ---------------------------------------------------------------------------
// 4. Home hero: one polymer banner, no carousel controls, no pipe copy.
// ---------------------------------------------------------------------------
$GLOBALS['options'] = array( 'page_on_front' => 2 );
$hero = render( 'template-parts/sections/home/hero.php' );
check( 1 === substr_count( $hero, 'data-home-hero-slide' ), 'hero renders exactly one banner' );
check( false === strpos( $hero, 'data-home-hero-prev' ) && false === strpos( $hero, 'data-home-hero-next' ), 'single banner renders no arrow controls' );
check( false === strpos( $hero, 'aria-roledescription' ), 'single banner is not announced as a carousel' );
check( false !== strpos( $hero, 'Dependable Polymer Raw Materials' ) && 1 === substr_count( $hero, '<h1' ), 'polymer banner headline is the single h1' );
check( false !== strpos( $hero, 'data-slot="home_hero"' ), 'hero uses the polymer hero image slot' );
check( ! preg_match( '/pipe|irrigation|kisan|farm/i', strip_tags( $hero ) ), 'hero copy has no pipe / farmer content' );

// ---------------------------------------------------------------------------
// 5. Catalog listing: polymer categories only in the sidebar, no VIPUL link.
// ---------------------------------------------------------------------------
$_GET    = array();
$listing = render( 'template-parts/sections/product/listing-content.php' );
check( false !== strpos( $listing, 'Polymer raw materials, thoughtfully sourced.' ), 'listing hero copy is polymer-only' );
check( ! preg_match( '/Pipes\s*&amp;\s*hoses|Pipes & hoses|VIPUL|Buy .* online/i', $listing ), 'listing has no pipe group or external pipe link' );
foreach ( $definitions as $slug => $definition ) {
	check( false !== strpos( $listing, 'polymer_cat=' . $slug ), "sidebar links the polymer category $slug" );
}
check( 6 === substr_count( $listing, 'class="catalog-sidebar__link ' ), 'sidebar shows All products plus exactly the five polymer categories' );
check( array( 'pvc-granules', 'pvc-resin', 'pp-granules', 'ldpe-granules', 'hdpe-granules' ) === $GLOBALS['last_query_args']['tax_query'][0]['terms'], 'listing query is restricted to the polymer categories' );

// ---------------------------------------------------------------------------
// 6. Purchase box for a legacy "pipe" product: pack select, no packet stepper.
// ---------------------------------------------------------------------------
$purchase = render( 'template-parts/components/product-purchase.php', array( 'product_id' => 7, 'enquire_url' => 'https://example.test/contact/' ) );
check( false !== strpos( $purchase, 'id="quote-pack"' ) && false !== strpos( $purchase, '>10 kg<' ), 'purchase box offers the polymer pack sizes' );
check( false === strpos( $purchase, 'packet' ) && false === strpos( $purchase, 'data-qty-plus' ), 'purchase box has no packet quantity stepper' );
check( false !== strpos( $purchase, 'data-type="polymer"' ), 'purchase form is tagged as a polymer product for the shared plugins' );
check( false !== strpos( $purchase, '>Get quote<' ), 'quote-only flow keeps the Get quote button' );

echo "Clean theme smoke tests passed: $scanned files scanned, polymer-only catalog, hero, listing and purchase box.\n";
