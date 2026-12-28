<?php
/**
 * VIPUL Pipes theme smoke tests.
 *
 * Verifies, without WordPress, that:
 * - functions.php boots every include without redeclarations or notices and
 *   selects the paid Razorpay flow (RAGHUSHREE_CHECKOUT_FLOW = 'pay');
 * - the catalog is pipes-only and the brand defaults are VIPUL Pipes;
 * - the Customizer gets the parent-site URL control, the VIPUL content section,
 *   and no polymer Home/About image sections;
 * - header, footer, the front page (VIPUL experience) and the About page render
 *   cleanly, show the Raghushree Plast cross-link only when configured, and
 *   contain no polymer raw-material copy.
 *
 * Run with: php tests/vipul-theme-test.php
 */

define( 'ABSPATH', __DIR__ );
define( 'OBJECT', 'OBJECT' );

set_error_handler(
	function ( $severity, $message, $file, $line ) {
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

// ---------------------------------------------------------------------------
// Minimal WordPress stubs (page context is switchable through $GLOBALS['ctx']).
// ---------------------------------------------------------------------------

$GLOBALS['ctx']        = array( 'front' => true, 'template' => '', 'page' => '' );
$GLOBALS['theme_mods'] = array();
$GLOBALS['options']    = array();
$GLOBALS['actions']    = array();
$GLOBALS['filters']    = array();
$GLOBALS['fake_posts']  = array();
$GLOBALS['fake_products'] = array();
$GLOBALS['fake_terms']  = array();
$GLOBALS['fake_thumbs'] = array();
$GLOBALS['fake_term_list'] = array();
$GLOBALS['fake_term_registry'] = array();
$GLOBALS['fake_meta'] = array();

function __( $t, $d = null ) { return $t; }
function _e( $t, $d = null ) { echo $t; }
function _n( $s, $p, $n, $d = null ) { return 1 === (int) $n ? $s : $p; }
function _x( $t, $c, $d = null ) { return $t; }
function esc_html__( $t, $d = null ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr__( $t, $d = null ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_url( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_url_raw( $t ) { return (string) $t; }
function esc_textarea( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_js( $t ) { return (string) $t; }
function esc_html_e( $t, $d = null ) { echo esc_html( $t ); }
function esc_attr_e( $t, $d = null ) { echo esc_attr( $t ); }
function wp_kses_post( $t ) { return (string) $t; }
function wp_kses( $t, $allowed = array() ) { return (string) $t; }
function wp_strip_all_tags( $t ) { return strip_tags( (string) $t ); }
function number_format_i18n( $n, $decimals = 0 ) { return number_format( (float) $n, $decimals ); }
function absint( $v ) { return abs( (int) $v ); }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_textarea_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_title( $v ) { return strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', (string) $v ), '-' ) ); }
function sanitize_html_class( $v ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $v ); }
function sanitize_key( $v ) { return strtolower( preg_replace( '/[^a-z0-9_-]/i', '', (string) $v ) ); }
function sanitize_email( $v ) { return (string) $v; }
function is_email( $v ) { return (bool) filter_var( $v, FILTER_VALIDATE_EMAIL ); }
function wp_unslash( $v ) { return $v; }
function wp_parse_args( $a, $d = array() ) { return array_merge( $d, (array) $a ); }
function wp_list_pluck( $list, $field ) { $o = array(); foreach ( $list as $k => $i ) { $o[ $k ] = is_object( $i ) ? $i->$field : $i[ $field ]; } return $o; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function add_query_arg( $args, $url = '' ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( (array) $args ); }
function add_action( $hook, $cb, $p = 10, $a = 1 ) { $GLOBALS['actions'][ $hook ][] = $cb; }
function add_filter( $hook, $cb, $p = 10, $a = 1 ) { $GLOBALS['filters'][ $hook ][] = $cb; }
function remove_action( ...$a ) { return true; }
function remove_filter( ...$a ) { return true; }
function do_action( ...$a ) {}
function apply_filters( $hook, $value, ...$a ) { return $value; }
function has_action( ...$a ) { return false; }
function add_shortcode( ...$a ) {}
function register_post_type( ...$a ) {}
function register_taxonomy( ...$a ) {}
function add_theme_support( ...$a ) {}
function add_image_size( ...$a ) {}
function register_nav_menus( ...$a ) {}
function load_theme_textdomain( ...$a ) {}
function add_theme_page( ...$a ) {}
function add_submenu_page( ...$a ) {}
function add_menu_page( ...$a ) {}
function add_meta_box( ...$a ) {}
function register_setting( ...$a ) {}
function add_settings_section( ...$a ) {}
function add_settings_field( ...$a ) {}
function wp_register_script( ...$a ) {}
function wp_register_style( ...$a ) {}
function wp_enqueue_script( ...$a ) {}
function wp_enqueue_style( ...$a ) {}
function wp_localize_script( ...$a ) {}
function wp_add_inline_script( ...$a ) {}
function wp_script_add_data( ...$a ) {}
function wp_create_nonce( $a = '' ) { return 'nonce'; }
function wp_nonce_field( ...$a ) { echo '<input type="hidden" name="_wpnonce" value="nonce" />'; }
function wp_verify_nonce( ...$a ) { return false; }
function check_admin_referer( ...$a ) { return true; }
function current_user_can( ...$a ) { return false; }
function is_user_logged_in() { return false; }
function get_current_user_id() { return 0; }
function wp_get_current_user() { return (object) array( 'ID' => 0, 'display_name' => '' ); }
function wp_logout_url( $r = '' ) { return 'https://example.test/logout'; }
function is_admin() { return false; }
function is_customize_preview() { return false; }
function get_template_directory() { return dirname( __DIR__ ); }
function get_stylesheet_directory() { return dirname( __DIR__ ); }
function get_template_directory_uri() { return 'https://example.test/wp-content/themes/vipul-pipes'; }
function get_stylesheet_directory_uri() { return get_template_directory_uri(); }
function get_theme_file_path( $f = '' ) { return dirname( __DIR__ ) . '/' . ltrim( $f, '/' ); }
function home_url( $path = '/' ) { return 'https://vipul.example.test' . $path; }
function site_url( $path = '/' ) { return home_url( $path ); }
function admin_url( $path = '' ) { return 'https://vipul.example.test/wp-admin/' . $path; }
function get_bloginfo( $k = '' ) { return 'VIPUL Pipes'; }
function bloginfo( $k = '' ) { echo 'UTF-8'; }
function language_attributes() { echo 'lang="en-IN"'; }
function body_class( $c = '' ) { echo 'class="home"'; }
function wp_head() {}
function wp_footer() {}
function wp_body_open() {}
function has_custom_logo() { return false; }
function the_custom_logo() {}
function get_privacy_policy_url() { return ''; }
function get_theme_mod( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['theme_mods'] ) ? $GLOBALS['theme_mods'][ $k ] : $d; }
function set_theme_mod( $k, $v ) { $GLOBALS['theme_mods'][ $k ] = $v; }
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['options'] ) ? $GLOBALS['options'][ $k ] : $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['options'][ $k ] = $v; return true; }
function add_option( $k, $v, $x = '', $y = null ) { $GLOBALS['options'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['options'][ $k ] ); return true; }
function get_transient( $k ) { return false; }
function set_transient( ...$a ) { return true; }
function delete_transient( $k ) { return true; }
function wp_cache_get( ...$a ) { return false; }
function wp_cache_set( ...$a ) { return true; }
function get_post_meta( $id, $k = '', $single = false ) { $v = isset( $GLOBALS['fake_meta'][ (int) $id ][ $k ] ) ? $GLOBALS['fake_meta'][ (int) $id ][ $k ] : null; if ( $single ) { return null === $v ? '' : $v; } return null === $v ? array() : array( $v ); }
function update_post_meta( $id, $k, $v ) { $GLOBALS['fake_meta'][ (int) $id ][ $k ] = $v; return true; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['fake_meta'][ (int) $id ][ $k ] ); return true; }
function get_post_thumbnail_id( $id = 0 ) { return isset( $GLOBALS['fake_thumbs'][ (int) $id ] ) ? (int) $GLOBALS['fake_thumbs'][ (int) $id ] : 0; }
function has_post_thumbnail( $id = 0 ) { return get_post_thumbnail_id( $id ) > 0; }
function get_the_post_thumbnail_url( $id = 0, $s = '' ) { return has_post_thumbnail( $id ) ? 'https://vipul.example.test/thumb-' . (int) $id . '.jpg' : ''; }
function wp_get_attachment_image( $id, $size = '', $icon = false, $attr = array() ) { return '<img data-attachment="' . (int) $id . '" data-size="' . esc_attr( (string) $size ) . '" alt="' . esc_attr( isset( $attr['alt'] ) ? $attr['alt'] : '' ) . '" />'; }
function wp_get_attachment_image_url( $id, $size = '' ) { return ''; }
function wp_get_attachment_image_src( $id, $size = '' ) { return false; }
function wp_oembed_get( $url ) { return ''; }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function get_page_by_path( $slug, $o = OBJECT, $t = 'page' ) { return null; }
function get_pages( $a = array() ) { return array(); }
function get_posts( $a = array() ) {
	$out = array();
	foreach ( $GLOBALS['fake_posts'] as $id => $p ) {
		if ( isset( $a['post_type'] ) && $p->post_type !== $a['post_type'] ) { continue; }
		if ( isset( $a['meta_key'] ) && get_post_meta( $id, $a['meta_key'], true ) !== ( isset( $a['meta_value'] ) ? $a['meta_value'] : get_post_meta( $id, $a['meta_key'], true ) ) ) { continue; }
		if ( isset( $a['meta_key'] ) && '' === get_post_meta( $id, $a['meta_key'], true ) ) { continue; }
		$out[] = ( isset( $a['fields'] ) && 'ids' === $a['fields'] ) ? $id : $p;
		if ( isset( $a['posts_per_page'] ) && (int) $a['posts_per_page'] > 0 && count( $out ) >= (int) $a['posts_per_page'] ) { break; }
	}
	return $out;
}
function wp_count_posts( $type = 'post' ) { $n = 0; foreach ( $GLOBALS['fake_posts'] as $p ) { if ( $p->post_type === $type ) { $n++; } } return (object) array( 'publish' => $n, 'draft' => 0, 'trash' => 0 ); }
function wp_insert_term( $name, $tax, $args = array() ) { $slug = isset( $args['slug'] ) ? $args['slug'] : sanitize_title( $name ); if ( isset( $GLOBALS['fake_term_registry'][ $slug ] ) ) { return new WP_Error( 'term_exists', 'exists' ); } $t = new WP_Term(); $t->term_id = 100 + count( $GLOBALS['fake_term_registry'] ); $t->slug = $slug; $t->name = $name; $t->taxonomy = $tax; $GLOBALS['fake_term_registry'][ $slug ] = $t; $GLOBALS['fake_term_list'][] = $t; return array( 'term_id' => $t->term_id, 'term_taxonomy_id' => $t->term_id ); }
function wp_set_object_terms( $id, $term_ids, $tax, $append = false ) { $set = $append && ! empty( $GLOBALS['fake_terms'][ (int) $id ] ) ? $GLOBALS['fake_terms'][ (int) $id ] : array(); foreach ( (array) $term_ids as $tid ) { foreach ( $GLOBALS['fake_term_registry'] as $t ) { if ( (int) $t->term_id === (int) $tid ) { $set[] = $t; $t->count++; } } } $GLOBALS['fake_terms'][ (int) $id ] = $set; return (array) $term_ids; }
function get_post( $id = 0 ) { $id = $id instanceof WP_Post ? $id->ID : (int) $id; return isset( $GLOBALS['fake_posts'][ $id ] ) ? $GLOBALS['fake_posts'][ $id ] : null; }
function get_permalink( $id = 0 ) { return 'https://vipul.example.test/?p=' . (int) $id; }
function has_excerpt( $id = 0 ) { $p = get_post( $id ); return $p && '' !== $p->post_excerpt; }
function get_the_excerpt( $id = 0 ) { $p = get_post( $id ); return $p ? $p->post_excerpt : ''; }
function wp_trim_words( $t, $n = 55, $more = null ) { $w = preg_split( '/\s+/', trim( (string) $t ) ); return implode( ' ', array_slice( $w, 0, $n ) ); }
function get_the_title( $id = 0 ) { $p = get_post( $id ); return $p ? $p->post_title : 'Title ' . (int) $id; }
function get_the_ID() { return 0; }
function get_queried_object_id() { return 0; }
function get_queried_object() { return null; }
function get_post_type_archive_link( $t ) { return 'https://vipul.example.test/products/'; }
function get_post_type( $id = 0 ) { return 'page'; }
function post_type_exists( $t ) { return true; }
function taxonomy_exists( $t ) { return true; }
function get_term_by( $field, $value, $tax = '' ) { if ( 'slug' === $field && isset( $GLOBALS['fake_term_registry'][ $value ] ) ) { return $GLOBALS['fake_term_registry'][ $value ]; } return false; }
function get_terms( $a = array() ) { return isset( $GLOBALS['fake_term_list'] ) ? $GLOBALS['fake_term_list'] : array(); }
function get_the_terms( $id, $tax ) { return ( 'polymer_category' === $tax && ! empty( $GLOBALS['fake_terms'][ (int) $id ] ) ) ? $GLOBALS['fake_terms'][ (int) $id ] : false; }
function get_term_link( $t ) { return 'https://vipul.example.test/term/'; }
function get_page_template_slug( $id = 0 ) { return ''; }
function wp_is_post_revision( $id ) { return false; }
function wp_insert_post( $args, $wp_error = false ) { static $next = 7000; $id = ++$next; $p = new WP_Post(); $p->ID = $id; $p->post_title = isset( $args['post_title'] ) ? $args['post_title'] : ''; $p->post_type = isset( $args['post_type'] ) ? $args['post_type'] : 'post'; $p->post_name = sanitize_title( $p->post_title ); $GLOBALS['fake_posts'][ $id ] = $p; if ( 'products' === $p->post_type ) { $GLOBALS['fake_products'][] = $id; } return $id; }
function wp_mail( ...$a ) { return true; }
function wp_remote_get( ...$a ) { return array(); }
function wp_remote_post( ...$a ) { return array(); }
function wp_safe_redirect( ...$a ) {}
function flush_rewrite_rules( ...$a ) {}
function wp_redirect( ...$a ) {}
function wp_die( $m = '' ) { throw new Exception( 'wp_die: ' . $m ); }
function checked( $a, $b = true, $echo = true ) { $o = $a == $b ? ' checked="checked"' : ''; if ( $echo ) { echo $o; } return $o; }
function selected( $a, $b = true, $echo = true ) { $o = $a == $b ? ' selected="selected"' : ''; if ( $echo ) { echo $o; } return $o; }
function is_front_page() { return ! empty( $GLOBALS['ctx']['front'] ); }
function is_home() { return false; }
function is_page( $p = '' ) { return '' !== $GLOBALS['ctx']['page'] && ( '' === $p || $p === $GLOBALS['ctx']['page'] ); }
function is_page_template( $t = '' ) { return '' !== $GLOBALS['ctx']['template'] && ( '' === $t || $t === $GLOBALS['ctx']['template'] ); }
function is_singular( $t = '' ) { return false; }
function is_single() { return false; }
function is_post_type_archive( $t = '' ) { return false; }
function is_tax( $t = '' ) { return false; }
function is_archive() { return false; }
function is_search() { return false; }
function is_404() { return false; }
function have_posts() { return false; }
function get_header() { require dirname( __DIR__ ) . '/header.php'; }
function get_footer() { require dirname( __DIR__ ) . '/footer.php'; }
function get_template_part( $slug, $name = null, $args = array() ) {
	$file = dirname( __DIR__ ) . '/' . $slug . ( $name ? '-' . $name : '' ) . '.php';
	if ( ! file_exists( $file ) ) {
		throw new Exception( 'Missing template part: ' . $slug );
	}
	$GLOBALS['rendered_parts'][] = $slug;
	require $file;
}

class WP_Error {
	public $code; public $message;
	public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
	public function get_error_message() { return $this->message; }
}
class WP_Post {
	public $ID = 0;
	public $post_name = '';
	public $post_title = '';
	public $post_type = 'post';
	public $post_content = '';
	public $post_excerpt = '';
	public $menu_order = 0;
}
class WP_Term {
	public $term_id = 0;
	public $slug = '';
	public $name = '';
	public $count = 0;
	public $description = '';
	public $taxonomy = 'polymer_category';
}
class WP_Query {
	public $posts = array();
	public $post_count = 0;
	public $max_num_pages = 0;
	public $found_posts = 0;
	public $query_vars = array();
	public function __construct( $args = array() ) {
		$this->query_vars = $args;
		$GLOBALS['last_query_args'] = $args;
		if ( isset( $args['post_type'] ) && 'products' === $args['post_type'] && ! empty( $GLOBALS['fake_products'] ) ) {
			foreach ( $GLOBALS['fake_products'] as $id ) {
				if ( ! empty( $args['tax_query'][0]['terms'] ) ) {
					$terms = get_the_terms( $id, 'polymer_category' );
					$slugs = is_array( $terms ) ? wp_list_pluck( $terms, 'slug' ) : array();
					if ( ! array_intersect( (array) $args['tax_query'][0]['terms'], $slugs ) ) {
						continue;
					}
				}
				$this->posts[] = get_post( $id );
			}
		}
		$this->post_count    = count( $this->posts );
		$this->found_posts   = $this->post_count;
		$this->max_num_pages = $this->post_count ? 1 : 0;
	}
	public function have_posts() { return $this->post_count > 0; }
	public function the_post() {}
}
function wp_reset_postdata() {}
class WP_Customize_Manager {
	public $sections = array();
	public $settings = array();
	public $controls = array();
	public function add_section( $id, $args = array() ) { $this->sections[ $id ] = $args; }
	public function add_setting( $id, $args = array() ) { $this->settings[ $id ] = $args; }
	public function add_control( $control, $args = array() ) {
		if ( is_object( $control ) ) {
			$this->controls[ $control->id ] = $control->section;
		} else {
			$this->controls[ $control ] = isset( $args['section'] ) ? $args['section'] : '';
		}
	}
}
class WP_Customize_Media_Control {
	public $id;
	public $section;
	public function __construct( $m, $id, $args = array() ) { $this->id = $id; $this->section = isset( $args['section'] ) ? $args['section'] : ''; }
}
class WP_Customize_Image_Control extends WP_Customize_Media_Control {}
class WP_Customize_Color_Control extends WP_Customize_Media_Control {}

function check( $condition, $message ) {
	if ( ! $condition ) {
		throw new Exception( 'FAILED: ' . $message );
	}
}

function reset_fake_content() {
	foreach ( array( 'fake_posts', 'fake_products', 'fake_terms', 'fake_thumbs', 'fake_term_list', 'fake_term_registry', 'fake_meta' ) as $k ) {
		$GLOBALS[ $k ] = array();
	}
}

function visible_text( $html ) {
	// Visible copy only: drop tags/attributes so the shared `polymer_cat` URL parameter
	// and taxonomy names (kept for plugin compatibility) are not counted as page copy.
	return html_entity_decode( strip_tags( (string) $html ), ENT_QUOTES );
}

function render( $file, $ctx ) {
	$GLOBALS['ctx']            = array_merge( array( 'front' => false, 'template' => '', 'page' => '' ), $ctx );
	$GLOBALS['rendered_parts'] = array();
	ob_start();
	try {
		require dirname( __DIR__ ) . '/' . $file;
	} catch ( Throwable $e ) {
		ob_end_clean();
		throw $e;
	}
	return ob_get_clean();
}

// ---------------------------------------------------------------------------
// 1. Boot the theme exactly like WordPress would (functions.php requires inc/*).
// ---------------------------------------------------------------------------

require dirname( __DIR__ ) . '/functions.php';

check( defined( 'RAGHUSHREE_CHECKOUT_FLOW' ) && 'pay' === RAGHUSHREE_CHECKOUT_FLOW, 'VIPUL theme runs the paid flow' );
check( function_exists( 'raghushree_quote_only_flow' ) && ! raghushree_quote_only_flow(), 'quote-only helper is off' );
check( function_exists( 'raghushree_checkout_flow' ) && 'pay' === raghushree_checkout_flow(), 'flow helper reports pay' );
check( function_exists( 'raghushree_is_vipul_pipes_page' ) && function_exists( 'raghushree_get_parent_site_url' ), 'inc/vipul-pipes.php loaded' );
check( ! function_exists( 'raghushree_vipul_legacy_redirect' ), 'the Raghushree-site redirect shim is not part of this theme' );
foreach ( array( 'inc/vipul-redirect.php', 'page-templates/template-vipul-pipes.php', 'template-parts/sections/vipul-pipes/hero.php', 'assets/css/vipul-pipes.css', 'assets/js/vipul-pipes.js', 'assets/images/vipul/vipul-logo-mark.png' ) as $rel ) {
	$must_exist = 'inc/vipul-redirect.php' !== $rel;
	check( $must_exist === file_exists( dirname( __DIR__ ) . '/' . $rel ), "$rel presence" );
}

// 2. Catalog & branding.
$catalog = raghushree_catalog_definitions();
check( array( 'pvc-tubing', 'pvc-suction-pipes', 'lay-flat-pipes', 'industrial-hoses' ) === array_keys( $catalog ), 'catalog has exactly the four pipe categories' );
foreach ( $catalog as $slug => $cat ) {
	check( 'pipe' === $cat['type'] && ! empty( $cat['products'] ), "$slug is a pipe category with products" );
}
check( in_array( 'Vipul PVC Flexible & Garden Pipes', $catalog['pvc-tubing']['products'], true ), 'VIPUL garden pipe product is in PVC Tubing' );
$company = raghushree_get_company_info();
check( 'VIPUL Pipes' === $company['brand_name'], 'brand defaults to VIPUL Pipes' );
check( 'Raghushree Plast Products Pvt. Ltd.' === $company['legal_name'], 'legal entity unchanged' );
check( false !== strpos( $company['positioning'], 'Irrigation Pipes' ), 'positioning line is about pipes' );
check( false !== strpos( raghushree_get_whatsapp_url(), rawurlencode( 'VIPUL Pipes' ) ), 'default WhatsApp message mentions VIPUL Pipes' );

// 3. Parent-site URL helper.
check( '' === raghushree_get_parent_site_url(), 'no parent URL by default' );
set_theme_mod( 'raghushree_parent_site_url', 'javascript:alert(1)' );
check( '' === raghushree_get_parent_site_url(), 'non-http parent URL is rejected' );
set_theme_mod( 'raghushree_parent_site_url', 'https://raghushree.com/' );
check( 'https://raghushree.com/' === raghushree_get_parent_site_url(), 'https parent URL accepted' );
set_theme_mod( 'raghushree_parent_site_url', '' );

// 4. Customizer wiring.
$wp_customize = new WP_Customize_Manager();
foreach ( $GLOBALS['actions']['customize_register'] as $cb ) {
	call_user_func( $cb, $wp_customize );
}
check( isset( $wp_customize->settings['raghushree_parent_site_url'] ), 'parent site URL setting registered' );
check( 'raghushree_company_section' === $wp_customize->controls['raghushree_parent_site_url'], 'parent URL control sits in Company & Contact' );
check( isset( $wp_customize->sections['raghushree_vipul_brand_content'] ), 'VIPUL testimonials/videos section registered' );
check( ! isset( $wp_customize->sections['raghushree_media_home'] ) && ! isset( $wp_customize->sections['raghushree_media_about'] ), 'no polymer Home/About image sections' );
check( isset( $wp_customize->sections['raghushree_media_vipul'] ), 'VIPUL image section registered' );
$registry = raghushree_get_placeholder_registry();
$groups   = raghushree_get_placeholder_groups();
$visible  = 0;
foreach ( $registry as $slot_key => $slot ) {
	if ( ! empty( $slot['hidden'] ) ) {
		check( ! isset( $wp_customize->controls[ 'raghushree_media_' . $slot_key ] ), "hidden slot $slot_key has no control" );
		continue;
	}
	$visible++;
	check( isset( $groups[ $slot['group'] ] ), "visible slot $slot_key belongs to a declared group" );
	check( isset( $wp_customize->controls[ 'raghushree_media_' . $slot_key ] ), "visible slot $slot_key has a control" );
	check( 'raghushree_media_' . $slot['group'] === $wp_customize->controls[ 'raghushree_media_' . $slot_key ], "slot $slot_key control is in its own section" );
}
check( $visible >= 14 && isset( $registry['vipul_hero'], $registry['vipul_logo_mark'] ), 'VIPUL slots visible' );
check( 'raghushree_media_vipul' === raghushree_placeholder_section_id( 'home_hero_pipes' ), 'legacy home slots fall back to the VIPUL section' );
check( ! isset( $wp_customize->settings['raghushree_vipul_site_url'] ), 'the Raghushree-site "VIPUL website URL" setting is not registered here' );

// 5. Front page = VIPUL experience.
$GLOBALS['ctx'] = array( 'front' => true, 'template' => '', 'page' => '' );
check( raghushree_is_vipul_pipes_page(), 'front page counts as the VIPUL experience' );
check( home_url( '/' ) . '#vipul-products' === raghushree_get_vipul_pipes_url( 'vipul-products' ), 'VIPUL URL is the home URL' );
$html = render( 'front-page.php', array( 'front' => true ) );
$expected_parts = array(
	'template-parts/sections/vipul-pipes/hero',
	'template-parts/sections/vipul-pipes/brand-recognition',
	'template-parts/sections/vipul-pipes/products-range',
	'template-parts/sections/vipul-pipes/identification-guide',
	'template-parts/sections/vipul-pipes/applications',
	'template-parts/sections/vipul-pipes/pipe-selector',
	'template-parts/sections/vipul-pipes/trust-confidence',
	'template-parts/sections/vipul-pipes/purchase-enquiry',
);
foreach ( $expected_parts as $part ) {
	check( in_array( $part, $GLOBALS['rendered_parts'], true ), "front page renders $part" );
}
check( false !== strpos( $html, 'class="vipul-page"' ), 'front page main uses the VIPUL layout class' );
check( false !== strpos( $html, 'id="vipul-products"' ) && false !== strpos( $html, 'id="choose-pipe"' ), 'front page has the product and selector anchors' );
check( false !== strpos( $html, 'logo-default-334x88.png' ) && false !== strpos( $html, 'logo-wht.png' ), 'header and footer logos rendered' );
check( false !== strpos( $html, 'width="171"' ) && false !== strpos( $html, 'width="178"' ), 'logo intrinsic sizes match the VIPUL lockup ratio' );
check( false === strpos( $html, 'Raghushree Plast</span>' ) && false === strpos( $html, 'data-vipul-tooltip' ), 'no parent link / tooltip when URL is unset' );
$text = visible_text( $html );
check( false === stripos( $text, 'raw material' ) && false === stripos( $text, 'polymer' ) && false === stripos( $text, 'granule' ), 'front page has no polymer copy' );
check( false === strpos( $html, 'vipul-pipes/' ) || false === strpos( $html, 'href="https://vipul.example.test/vipul-pipes' ), 'no links to a separate /vipul-pipes/ page' );
check( false !== strpos( $html, 'Pipe Range' ) && false !== strpos( $html, 'PVC Suction Pipes' ), 'footer lists the pipe categories' );

// With a parent URL: header button, mobile menu and footer link appear.
set_theme_mod( 'raghushree_parent_site_url', 'https://raghushree.com/' );
$html = render( 'front-page.php', array( 'front' => true ) );
check( substr_count( $html, 'https://raghushree.com/' ) >= 3, 'parent link appears in header, mobile menu and footer' );
check( false !== strpos( $html, 'Raghushree Plast (Parent Company)' ), 'mobile menu labels the parent link' );
set_theme_mod( 'raghushree_parent_site_url', '' );

// 6. About page renders the VIPUL about sections.
$html = render( 'page-templates/template-about.php', array( 'template' => 'page-templates/template-about.php' ) );
foreach ( array( 'template-parts/sections/about/vipul-about', 'template-parts/sections/vipul-pipes/brand-recognition', 'template-parts/sections/vipul-pipes/trust-confidence' ) as $part ) {
	check( in_array( $part, $GLOBALS['rendered_parts'], true ), "about page renders $part" );
}
check( raghushree_is_vipul_pipes_page(), 'about page loads the VIPUL assets' );
check( false !== strpos( $html, 'Raghushree Plast Products Pvt. Ltd.' ) && false !== strpos( $html, 'id="about-range"' ), 'about page shows the legal entity and the range' );
$text = visible_text( $html );
foreach ( array( 'Explore Polymer Portfolio', 'Industrial Plastic Raw Materials', 'Polymer Buyers', 'HDPE', 'LLDPE', 'granules or powder', 'contract moulders' ) as $needle ) {
	check( false === stripos( $text, $needle ), "about page has no polymer sales copy ($needle)" );
}

// 7. Products listing copy + contact form options are pipe-oriented.
$listing = file_get_contents( dirname( __DIR__ ) . '/template-parts/sections/product/listing-content.php' );
check( false !== strpos( $listing, 'VIPUL Pipes product range' ) && false === strpos( $listing, "'polymer' => 'Polymer materials'" ), 'listing copy is VIPUL' );
$contact = file_get_contents( dirname( __DIR__ ) . '/template-parts/sections/contact/hero-info-form.php' );
foreach ( array( 'Find a VIPUL Pipes Dealer', 'Dealer / Distribution Enquiry', 'Request Product Information', 'Multiple Pipes / Custom Requirement' ) as $needle ) {
	check( false !== strpos( $contact, $needle ), "contact form offers '$needle' so VIPUL section links pre-select correctly" );
}
check( false === stripos( $contact, 'polymer ' ) && false === stripos( $contact, 'Polymer' ), 'contact form has no polymer copy' );

// 8. Seeder: core pages + the pipe catalog on a fresh site (no polymer records).
reset_fake_content();
raghushree_seed_initial_content( true );
check( 1 === (int) get_option( 'vipul_pipes_seeded_v1' ), 'seeder marks its own option' );
check( ! function_exists( 'raghushree_get_core_polymer_seed_definitions' ), 'no polymer seed definitions' );
check( 1 === (int) get_option( 'vipul_pipes_catalog_seeded_v1' ), 'seeder marks the catalog as seeded' );
check( 11 === raghushree_count_products(), 'fresh site gets the 11 pipe products automatically (got ' . raghushree_count_products() . ')' );
check( 4 === count( $GLOBALS['fake_term_registry'] ) && isset( $GLOBALS['fake_term_registry']['pvc-tubing'], $GLOBALS['fake_term_registry']['industrial-hoses'] ), 'the four pipe categories are created' );
$seeded_titles = array();
foreach ( $GLOBALS['fake_products'] as $pid ) {
	$seeded_titles[] = $GLOBALS['fake_posts'][ $pid ]->post_title;
	check( '' !== get_post_meta( $pid, '_raghushree_catalog_key', true ), "seeded product $pid carries its catalog key" );
	check( ! empty( $GLOBALS['fake_terms'][ $pid ] ), "seeded product $pid is assigned to a pipe category" );
	check( 0 === strpos( (string) get_post_meta( $pid, '_raghushree_image_slot', true ), 'vipul_prod_' ), "seeded product $pid has a pipe fallback image" );
}
check( in_array( 'Vipul PVC Flexible & Garden Pipes', $seeded_titles, true ) && in_array( 'Oil Hoses', $seeded_titles, true ), 'seeded titles come from the verified catalog definitions' );
$again = raghushree_install_catalog_items();
check( $again['ok'] && 0 === $again['created'] && 11 === $again['linked'] && 11 === raghushree_count_products(), 'installer is idempotent (no duplicates on repeat)' );
$seeded = raghushree_get_vipul_products( true );
check( 11 === count( $seeded ) && ! empty( $seeded[0]['is_catalog_post'] ), 'home product fetch returns the seeded catalog' );
check( 'Vipul PVC Flexible & Garden Pipes' === $seeded[0]['title'], 'VIPUL flagship product is first' );
$html = render( 'front-page.php', array( 'front' => true ) );
check( 11 === substr_count( $html, 'data-vipul-product-card' ), 'home grid shows all 11 seeded products' );

// Sites that already have products are never auto-seeded; the flag is still recorded.
reset_fake_content();
delete_option( 'vipul_pipes_catalog_seeded_v1' );
wp_insert_post( array( 'post_type' => 'products', 'post_status' => 'publish', 'post_title' => 'Hand-made product' ) );
check( null === raghushree_seed_pipe_catalog() && 1 === raghushree_count_products() && 1 === (int) get_option( 'vipul_pipes_catalog_seeded_v1' ), 'existing catalog is left alone by the auto-seed' );
check( null === raghushree_seed_pipe_catalog(), 'auto-seed does not run twice' );
$forced = raghushree_seed_pipe_catalog( true );
check( is_array( $forced ) && 11 === $forced['created'] && 12 === raghushree_count_products(), 'forced install adds the catalog next to hand-made products' );

// 9. Image helper: the legacy ( $slot, $post_id, $args ) call style must honour the Featured Image, size and alt.
$GLOBALS['fake_thumbs'][501] = 9001;
ob_start();
raghushree_render_image( 'vipul_prod_garden', 501, array( 'size' => 'large', 'alt' => 'Legacy call' ) );
$legacy_html = ob_get_clean();
check( false !== strpos( $legacy_html, 'data-attachment="9001"' ) && false !== strpos( $legacy_html, 'data-size="large"' ) && false !== strpos( $legacy_html, 'alt="Legacy call"' ), 'legacy render_image call uses the featured image, size and alt' );
ob_start();
raghushree_render_image( 'vipul_prod_garden', array( 'post_id' => 501, 'size' => 'large', 'alt' => 'Modern call' ) );
$modern_html = ob_get_clean();
check( false !== strpos( $modern_html, 'data-attachment="9001"' ) && false !== strpos( $modern_html, 'alt="Modern call"' ), 'modern render_image call uses the featured image' );
ob_start();
raghushree_render_image( 'vipul_prod_garden', array( 'size' => 'large', 'alt' => 'No post' ) );
$slot_html = ob_get_clean();
check( false === strpos( $slot_html, 'data-attachment' ) && false !== strpos( $slot_html, 'vipul-product-garden.jpg' ), 'without a post the bundled category fallback image is used' );
$GLOBALS['fake_thumbs'] = array();
$src = file_get_contents( dirname( __DIR__ ) . '/template-parts/sections/vipul-pipes/products-range.php' );
check( false !== strpos( $src, "'post_id' => \$item_id" ), 'home product cards pass the product id so Featured Images show' );
foreach ( glob( dirname( __DIR__ ) . '/template-parts/sections/*/*.php' ) as $section_file ) {
	check( ! preg_match( '/raghushree_render_image\(\s*[^,]+,\s*\$(page_id|item_id)[^,]*,/', file_get_contents( $section_file ) ), basename( $section_file ) . ' uses the ( $slot, $args ) signature' );
}

// 10. Products are fetched whatever their category: installed pipe family, owner-created category, or none at all.
$mk_term = function ( $id, $slug, $name, $count ) {
	$t = new WP_Term();
	$t->term_id = $id;
	$t->slug = $slug;
	$t->name = $name;
	$t->count = $count;
	return $t;
};
reset_fake_content();
$term_tubing  = $mk_term( 11, 'pvc-tubing', 'PVC Tubing', 1 );
$term_custom  = $mk_term( 12, 'garden-fittings', 'Garden Fittings', 1 );
$GLOBALS['fake_term_list'] = array( $term_custom, $term_tubing );
$GLOBALS['fake_term_registry'] = array( 'pvc-tubing' => $term_tubing, 'garden-fittings' => $term_custom );
foreach ( array( 601 => 'Vipul PVC Flexible & Garden Pipes', 602 => 'Brass Garden Connector', 603 => 'Farm Water Tank Hose' ) as $pid => $title ) {
	$post = new WP_Post();
	$post->ID = $pid;
	$post->post_title = $title;
	$post->post_type = 'products';
	$post->post_name = sanitize_title( $title );
	$GLOBALS['fake_posts'][ $pid ] = $post;
	$GLOBALS['fake_products'][]    = $pid;
}
$GLOBALS['fake_terms'][601] = array( $term_tubing );
$GLOBALS['fake_terms'][602] = array( $term_custom );
$GLOBALS['fake_thumbs'][602] = 7002;
$GLOBALS['options']['raghushree_catalog_v2'] = 1;
$GLOBALS['options']['raghushree_legacy_catalog_ids'] = array( 601, 602, 603 ); // a stale snapshot must never hide products here

$vipul_products = raghushree_get_vipul_products( true );
check( 3 === count( $vipul_products ), 'all three published products are fetched (got ' . count( $vipul_products ) . ')' );
check( empty( $GLOBALS['last_query_args']['tax_query'] ) && empty( $GLOBALS['last_query_args']['post__not_in'] ), 'home product query has no category or legacy-id restriction' );
$by_id = array();
foreach ( $vipul_products as $item ) {
	$by_id[ $item['id'] ] = $item;
}
check( 'pvc-tubing' === $by_id[601]['category_slug'] && 'PVC Tubing & Garden Pipes' === $by_id[601]['category_label'] && $by_id[601]['is_vipul_brand'], 'installed pipe family keeps its verified copy' );
check( 'garden-fittings' === $by_id[602]['category_slug'] && 'Garden Fittings' === $by_id[602]['category_label'] && $by_id[602]['has_real_image'], 'owner-created category is described by its term and the featured image is detected' );
check( 'other-pipes' === $by_id[603]['category_slug'] && 'Other Pipes & Hoses' === $by_id[603]['category_label'], 'uncategorized product lands in the other bucket' );
check( 601 === $vipul_products[0]['id'], 'VIPUL-branded product is listed first' );
$pills = raghushree_vipul_catalog_categories( $vipul_products );
check( array( 'pvc-tubing', 'garden-fittings', 'other-pipes' ) === array_keys( $pills ) && 1 === $pills['garden-fittings']['count'], 'filter categories: verified family, then custom, then other' );

$html = render( 'front-page.php', array( 'front' => true ) );
check( 3 === substr_count( $html, 'data-vipul-product-card' ), 'home grid renders every product' );
check( false !== strpos( $html, 'data-vipul-filter="garden-fittings"' ) && false !== strpos( $html, 'data-vipul-filter="other-pipes"' ), 'filter pills include custom and other categories' );
check( false !== strpos( $html, 'data-attachment="7002"' ), 'product card shows the product Featured Image' );
check( false !== strpos( $html, 'Brass Garden Connector' ) && false !== strpos( $html, 'Farm Water Tank Hose' ), 'custom and uncategorized products are visible on the home page' );
check( false !== strpos( $html, 'Browse Full VIPUL Pipes Catalogue' ), 'catalogue button is VIPUL-branded' );

// Products listing: all products, real categories in the sidebar, other bucket grouped.
$html = render( 'archive-products.php', array( 'template' => '', 'page' => 'products' ) );
check( false !== strpos( $html, '3 products found' ), 'listing counts all products' );
check( false !== strpos( $html, 'polymer_cat=garden-fittings' ) && false !== strpos( $html, 'Garden Fittings' ), 'listing sidebar lists the owner-created category' );
check( false !== strpos( $html, 'Other Pipes &amp; Hoses' ) || false !== strpos( $html, 'Other Pipes & Hoses' ), 'listing groups uncategorized products under Other Pipes & Hoses' );
check( substr_count( $html, 'data-product-id=' ) >= 3 || substr_count( $html, 'product-card' ) >= 3, 'listing renders a card per product' );
check( empty( $GLOBALS['last_query_args']['post__not_in'] ) && empty( $GLOBALS['last_query_args']['tax_query'] ), 'listing query has no category or legacy-id restriction by default' );
$_GET['polymer_cat'] = 'garden-fittings';
$html = render( 'archive-products.php', array( 'template' => '', 'page' => 'products' ) );
check( false !== strpos( $html, '1 product found' ) && false !== strpos( $html, 'Brass Garden Connector' ) && false === strpos( $html, 'Farm Water Tank Hose' ), 'category filter narrows the listing' );
unset( $_GET['polymer_cat'] );

// Trust section: pillars, honest empty states, dealer card and FAQ are all present and styled.
$trust = render( 'front-page.php', array( 'front' => true ) );
foreach ( array( 'vipul-trust-pillars', 'vipul-trust-panel__head', 'vipul-honest-box__icon', 'vipul-video-placeholder__play', 'vipul-dealer-details', 'vipul-faq-wrap__list', 'vipul-action-grid' ) as $cls ) {
	check( false !== strpos( $trust, $cls ), "trust/purchase markup has .$cls" );
}
check( false === strpos( $trust, 'Appearance → Customize' ), 'no admin instructions shown to visitors' );
$css = file_get_contents( dirname( __DIR__ ) . '/assets/css/vipul-pipes.css' );
foreach ( array( '.vipul-trust-pillars', '.vipul-trust-grid', '.vipul-trust-panel', '.vipul-honest-box', '.vipul-video-placeholder', '.vipul-dealer-card', '.vipul-faq-wrap', '.vipul-purchase__head', '.vipul-action-grid', '.vipul-action-tile' ) as $sel ) {
	check( false !== strpos( $css, $sel . ' {' ) || false !== strpos( $css, $sel . ',' ), "stylesheet styles $sel" );
}

// Catalog installer never snapshots existing products as hidden "legacy" items on this site.
$installer = file_get_contents( dirname( __DIR__ ) . '/inc/catalog-v2.php' );
check( false === strpos( $installer, "add_option( 'raghushree_legacy_catalog_ids'" ), 'installer does not create a legacy snapshot' );
$listing_src = file_get_contents( dirname( __DIR__ ) . '/template-parts/sections/product/listing-content.php' );
check( false === strpos( $listing_src, 'raghushree_legacy_catalog_ids' ), 'listing ignores legacy snapshot' );

echo "VIPUL Pipes theme smoke tests passed.\n";
