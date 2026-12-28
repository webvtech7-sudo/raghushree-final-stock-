<?php
/**
 * Plugin Name:       Raghushree Account
 * Description:       Customer sign in / sign up (email + password or Google) with a My Account dashboard for order history and invoice downloads. Guest checkout stays unchanged.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Raghushree
 * License:           GPL-2.0-or-later
 * Text Domain:       raghushree-account
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RGACC_VERSION', '1.0.0' );

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function rgacc_settings() {
	$defaults = array(
		'google_client_id'   => '',
		'allow_registration' => 1,
		'dashboard_page_id'  => 0,
	);
	$stored = get_option( 'rgacc_settings', array() );
	return array_merge( $defaults, is_array( $stored ) ? $stored : array() );
}

function rgacc_google_enabled() {
	$id = trim( (string) ( rgacc_settings()['google_client_id'] ?? '' ) );
	return '' !== $id;
}

/** Permalink of the [rgacc_dashboard] page; falls back to home until it is created. */
function rgacc_dashboard_url() {
	$page_id = (int) rgacc_settings()['dashboard_page_id'];
	if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
		$url = get_permalink( $page_id );
		if ( $url ) {
			return $url;
		}
	}
	return home_url( '/' );
}

/* -------------------------------------------------------------------------
 * Customer role (read-only, no wp-admin)
 * ---------------------------------------------------------------------- */

function rgacc_ensure_role() {
	if ( ! get_role( 'rgcustomer' ) ) {
		add_role( 'rgcustomer', 'Customer', array( 'read' => true ) );
	}
}
add_action( 'init', 'rgacc_ensure_role' );
register_activation_hook( __FILE__, 'rgacc_ensure_role' );

function rgacc_is_customer( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user && isset( $user->roles ) && in_array( 'rgcustomer', (array) $user->roles, true );
}

// Customers never see wp-admin (frontend AJAX still works via admin-ajax.php).
add_action( 'admin_init', function () {
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return;
	}
	if ( rgacc_is_customer() && ! current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
} );

add_filter( 'show_admin_bar', function ( $show ) {
	return rgacc_is_customer() ? false : $show;
} );

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */

function rgacc_post( $key ) {
	return isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? trim( wp_unslash( (string) $_POST[ $key ] ) ) : '';
}

function rgacc_error( $message ) {
	wp_send_json_error( array( 'message' => $message ) );
}

function rgacc_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return $ip ? substr( $ip, 0, 45 ) : 'unknown';
}

/** Simple per-IP attempt limiter. Returns false when the bucket is exhausted. */
function rgacc_rate_limit( $bucket, $max, $window_seconds ) {
	$key = 'rgacc_rl_' . md5( $bucket . '|' . rgacc_client_ip() );
	$row = get_transient( $key );
	$count = is_array( $row ) ? (int) ( $row['n'] ?? 0 ) : 0;
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, array( 'n' => $count + 1 ), $window_seconds );
	return true;
}

function rgacc_user_payload( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return array();
	}
	$phone = get_user_meta( $user_id, 'rgacc_phone', true );
	if ( ! $phone ) {
		$phone = get_user_meta( $user_id, 'billing_phone', true );
	}
	return array(
		'first_name' => $user->first_name,
		'last_name'  => $user->last_name,
		'email'      => $user->user_email,
		'phone'      => $phone ? (string) $phone : '',
	);
}

/**
 * Attach existing orders to the account: stamp _rgpay_user_id on orders
 * placed with the same email (new orders are stamped at checkout, older
 * guest orders are claimed here the first time the owner signs in).
 */
function rgacc_claim_orders( $user_id, $email ) {
	$user_id = (int) $user_id;
	if ( ! $user_id || ! is_email( $email ) ) {
		return;
	}
	$ids = get_posts( array(
		'post_type'        => 'rgpay_order',
		'post_status'      => 'publish',
		'fields'           => 'ids',
		'posts_per_page'   => 100,
		'no_found_rows'    => true,
		'meta_key'         => '_rgpay_customer_email',
		'meta_value'       => $email,
	) );
	$legacy = get_posts( array(
		'post_type'      => 'rgpay_order',
		'post_status'    => 'publish',
		'fields'         => 'ids',
		'posts_per_page' => 100,
		'no_found_rows'  => true,
		'meta_query'     => array(
			array(
				'key'     => '_rgpay_record',
				'value'   => $email,
				'compare' => 'LIKE',
			),
		),
	) );
	foreach ( array_unique( array_map( 'intval', array_merge( $ids, $legacy ) ) ) as $order_id ) {
		if ( ! get_post_meta( $order_id, '_rgpay_user_id', true ) ) {
			add_post_meta( $order_id, '_rgpay_user_id', $user_id );
		}
	}
}

/* -------------------------------------------------------------------------
 * Auth endpoints (AJAX)
 * ---------------------------------------------------------------------- */

function rgacc_finish_auth( $user_id ) {
	$user = get_userdata( $user_id );
	if ( $user ) {
		rgacc_claim_orders( $user->ID, $user->user_email );
	}
	wp_send_json_success( array( 'user' => rgacc_user_payload( $user_id ) ) );
}

function rgacc_login() {
	check_ajax_referer( 'rgacc_ajax', 'nonce' );
	if ( ! rgacc_rate_limit( 'login', 8, 10 * MINUTE_IN_SECONDS ) ) {
		rgacc_error( 'Too many attempts. Please wait a few minutes and try again.' );
	}
	$email    = rgacc_post( 'email' );
	$password = rgacc_post( 'password' );
	if ( ! is_email( $email ) || '' === $password ) {
		rgacc_error( 'Please enter your email and password.' );
	}
	$user = wp_signon(
		array(
			'user_login'    => $email,
			'user_password' => $password,
			'remember'      => true,
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		rgacc_error( 'Email or password is incorrect.' );
	}
	rgacc_finish_auth( $user->ID );
}
add_action( 'wp_ajax_rgacc_login', 'rgacc_login' );
add_action( 'wp_ajax_nopriv_rgacc_login', 'rgacc_login' );

function rgacc_register() {
	check_ajax_referer( 'rgacc_ajax', 'nonce' );
	if ( ! rgacc_rate_limit( 'register', 5, HOUR_IN_SECONDS ) ) {
		rgacc_error( 'Too many attempts. Please wait a while and try again.' );
	}
	if ( empty( rgacc_settings()['allow_registration'] ) ) {
		rgacc_error( 'Creating an account is currently disabled. Please continue as guest.' );
	}
	$first = rgacc_post( 'first_name' );
	$last  = rgacc_post( 'last_name' );
	$email = rgacc_post( 'email' );
	$phone = rgacc_post( 'phone' );
	$pass  = rgacc_post( 'password' );

	if ( '' === $first || '' === $last || mb_strlen( $first ) > 50 || mb_strlen( $last ) > 50 ) {
		rgacc_error( 'Please enter your first and last name.' );
	}
	if ( ! is_email( $email ) || strlen( $email ) > 100 ) {
		rgacc_error( 'Please enter a valid email address.' );
	}
	if ( '' !== $phone && ! preg_match( '/^[6-9][0-9]{9}$/D', $phone ) ) {
		rgacc_error( 'Please enter a valid 10-digit Indian mobile number, or leave it blank.' );
	}
	if ( strlen( $pass ) < 8 ) {
		rgacc_error( 'Your password must be at least 8 characters long.' );
	}
	if ( email_exists( $email ) ) {
		rgacc_error( 'An account with this email already exists. Please sign in instead.' );
	}

	$user_id = wp_insert_user( array(
		'user_login'   => strtolower( $email ),
		'user_pass'    => $pass,
		'user_email'   => $email,
		'first_name'   => $first,
		'last_name'    => $last,
		'display_name' => trim( $first . ' ' . $last ),
		'role'         => 'rgcustomer',
	) );
	if ( is_wp_error( $user_id ) || ! $user_id ) {
		rgacc_error( 'Could not create the account. Please try again.' );
	}
	if ( '' !== $phone ) {
		update_user_meta( $user_id, 'rgacc_phone', $phone );
		update_user_meta( $user_id, 'billing_phone', $phone );
	}
	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true, is_ssl() );
	rgacc_finish_auth( $user_id );
}
add_action( 'wp_ajax_rgacc_register', 'rgacc_register' );
add_action( 'wp_ajax_nopriv_rgacc_register', 'rgacc_register' );

/** Verify a Google ID token server-side, then find-or-create the account. */
function rgacc_google_login() {
	check_ajax_referer( 'rgacc_ajax', 'nonce' );
	if ( ! rgacc_rate_limit( 'google', 10, 5 * MINUTE_IN_SECONDS ) ) {
		rgacc_error( 'Too many attempts. Please wait a few minutes and try again.' );
	}
	$client_id = trim( (string) ( rgacc_settings()['google_client_id'] ?? '' ) );
	if ( '' === $client_id ) {
		rgacc_error( 'Google sign-in is not configured yet.' );
	}
	$credential = rgacc_post( 'credential' );
	if ( '' === $credential || strlen( $credential ) > 8192 || 2 !== substr_count( $credential, '.' ) ) {
		rgacc_error( 'Google sign-in failed. Please try again.' );
	}

	// Google verifies the signature; we then check audience, expiry and email.
	$response = wp_remote_get(
		'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode( $credential ),
		array( 'timeout' => 10, 'redirection' => 0 )
	);
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		rgacc_error( 'Google sign-in could not be verified. Please try again.' );
	}
	$info = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $info ) ) {
		rgacc_error( 'Google sign-in could not be verified. Please try again.' );
	}

	$issuer = (string) ( $info['iss'] ?? '' );
	$aud    = (string) ( $info['aud'] ?? '' );
	$exp    = (int) ( $info['exp'] ?? 0 );
	$email  = strtolower( sanitize_email( (string) ( $info['email'] ?? '' ) ) );
	$sub    = (string) ( $info['sub'] ?? '' );
	$verified = filter_var( $info['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN );

	if ( ! in_array( $issuer, array( 'accounts.google.com', 'https://accounts.google.com' ), true )
		|| $aud !== $client_id
		|| $exp < ( time() - 60 )
		|| ! $verified
		|| ! is_email( $email )
		|| '' === $sub ) {
		rgacc_error( 'Google sign-in could not be verified. Please try again.' );
	}

	// 1) Account already linked to this Google ID.
	$users = get_users( array(
		'meta_key'   => 'rgacc_google_sub',
		'meta_value' => $sub,
		'fields'     => 'ID',
		'number'     => 1,
	) );
	$user_id = $users ? (int) $users[0] : 0;

	// 2) Same email already has a password account — link it.
	if ( ! $user_id ) {
		$existing = get_user_by( 'email', $email );
		if ( $existing ) {
			$user_id = (int) $existing->ID;
			update_user_meta( $user_id, 'rgacc_google_sub', $sub );
		}
	}

	// 3) First Google sign-in — create the customer account.
	if ( ! $user_id ) {
		$user_id = wp_insert_user( array(
			'user_login'   => $email,
			'user_pass'    => wp_generate_password( 24 ),
			'user_email'   => $email,
			'display_name' => sanitize_text_field( (string) ( $info['name'] ?? '' ) ) ?: $email,
			'role'         => 'rgcustomer',
		) );
		if ( is_wp_error( $user_id ) || ! $user_id ) {
			rgacc_error( 'Could not create the account. Please try again.' );
		}
		update_user_meta( $user_id, 'rgacc_google_sub', $sub );
		$given = explode( ' ', (string) ( $info['name'] ?? '' ), 2 );
		if ( ! get_user_meta( $user_id, 'first_name', true ) && ! empty( $given[0] ) ) {
			update_user_meta( $user_id, 'first_name', sanitize_text_field( $given[0] ) );
		}
		if ( ! get_user_meta( $user_id, 'last_name', true ) && ! empty( $given[1] ) ) {
			update_user_meta( $user_id, 'last_name', sanitize_text_field( $given[1] ) );
		}
	}

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true, is_ssl() );
	rgacc_finish_auth( $user_id );
}
add_action( 'wp_ajax_rgacc_google_login', 'rgacc_google_login' );
add_action( 'wp_ajax_nopriv_rgacc_google_login', 'rgacc_google_login' );

function rgacc_logout() {
	check_ajax_referer( 'rgacc_ajax', 'nonce' );
	wp_logout();
	wp_send_json_success( array() );
}
add_action( 'wp_ajax_rgacc_logout', 'rgacc_logout' );
add_action( 'wp_ajax_nopriv_rgacc_logout', 'rgacc_logout' );

/* -------------------------------------------------------------------------
 * Frontend assets (site-wide: header sign-in, product gate, dashboard)
 * ---------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', function () {
	$base = plugin_dir_url( __FILE__ );
	wp_enqueue_style( 'rgacc-auth', $base . 'assets/auth.css', array(), RGACC_VERSION );
	wp_enqueue_script( 'rgacc-auth', $base . 'assets/auth.js', array(), RGACC_VERSION, true );
	wp_localize_script( 'rgacc-auth', 'rgaccCfg', array(
		'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
		'nonce'           => wp_create_nonce( 'rgacc_ajax' ),
		'loggedIn'        => is_user_logged_in(),
		'googleEnabled'   => rgacc_google_enabled(),
		'googleClientId'  => trim( (string) rgacc_settings()['google_client_id'] ),
		'lostPasswordUrl' => wp_lostpassword_url(),
		'dashboardUrl'    => rgacc_dashboard_url(),
		'user'            => is_user_logged_in() ? rgacc_user_payload( get_current_user_id() ) : array(),
	) );
} );

/* -------------------------------------------------------------------------
 * My Account dashboard  —  [rgacc_dashboard]
 * ---------------------------------------------------------------------- */

function rgacc_money( $paise ) {
	return '₹' . number_format( ( (int) $paise ) / 100, 2 );
}

function rgacc_dashboard_shortcode() {
	ob_start();
	?>
	<div class="rgacc-dash">
	<?php if ( ! is_user_logged_in() ) : ?>
		<div class="rgacc-dash__gate">
			<h2>Sign in to view your orders</h2>
			<p>Track your orders and download proforma invoices from one place — or keep checking out as a guest.</p>
			<button type="button" class="rgacc-btn rgacc-btn--primary" data-rgacc-open>Sign in / Sign up</button>
		</div>
	<?php else : ?>
		<?php
		$user_id = get_current_user_id();
		$user    = wp_get_current_user();
		rgacc_claim_orders( $user_id, $user->user_email );
		$orders = get_posts( array(
			'post_type'      => 'rgpay_order',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'meta_key'       => '_rgpay_user_id',
			'meta_value'     => (string) $user_id,
		) );
		?>
		<div class="rgacc-dash__head">
			<div>
				<h2>My account</h2>
				<p class="rgacc-dash__who"><?php echo esc_html( trim( $user->display_name ) ); ?> &middot; <?php echo esc_html( $user->user_email ); ?></p>
			</div>
			<button type="button" class="rgacc-btn" data-rgacc-logout>Sign out</button>
		</div>
		<?php if ( empty( $orders ) ) : ?>
			<div class="rgacc-dash__empty">
				<p><strong>No orders yet.</strong></p>
				<p>When you place an order it will appear here with its invoice.</p>
				<a class="rgacc-btn rgacc-btn--primary" href="<?php echo esc_url( get_post_type_archive_link( 'products' ) ?: home_url( '/' ) ); ?>">Browse products</a>
			</div>
		<?php else : ?>
			<div class="rgacc-dash__table-wrap">
			<table class="rgacc-table">
				<thead>
					<tr><th>Order</th><th>Date</th><th>Product</th><th>Total</th><th>Payment</th><th>Delivery</th><th>Invoice</th></tr>
				</thead>
				<tbody>
				<?php foreach ( $orders as $order ) :
					$id     = $order->ID;
					$record = get_post_meta( $id, '_rgpay_record', true );
					$record = is_array( $record ) ? $record : array();
					$quote  = isset( $record['snapshot']['quote'] ) && is_array( $record['snapshot']['quote'] ) ? $record['snapshot']['quote'] : array();
					$pay    = (string) get_post_meta( $id, '_rgpay_status', true );
					$manual = (string) get_post_meta( $id, '_rgpay_manual_status', true );
					$pdf    = (string) get_post_meta( $id, '_rgzb_pdf_token', true );
					$est_no = (string) get_post_meta( $id, '_rgzb_estimate_number', true );
					$label  = 'paid' === $pay ? 'Paid' : ( 'pending' === $pay ? 'Pending' : ( 'quote_requested' === $pay ? 'Quote requested' : str_replace( '_', ' ', $pay ) ) );
					$manual_label = 'fulfilled' === $manual ? 'Fulfilled' : ( 'awaiting' === $manual ? 'Awaiting dispatch' : '—' );
					?>
					<tr>
						<td data-label="Order"><strong>#<?php echo esc_html( $id ); ?></strong></td>
						<td data-label="Date"><?php echo esc_html( get_the_date( 'd M Y', $order ) ); ?></td>
						<td data-label="Product">
							<?php echo esc_html( ( $quote['product_name'] ?? '' ) . ( ! empty( $quote['option_name'] ) ? ' — ' . $quote['option_name'] : '' ) ); ?>
							<?php if ( isset( $record['total_paise'] ) ) : ?><br><small><?php echo esc_html( rgacc_money( $record['total_paise'] ) ); ?></small><?php endif; ?>
						</td>
						<td data-label="Total"><?php echo esc_html( isset( $record['total_paise'] ) ? rgacc_money( $record['total_paise'] ) : '—' ); ?></td>
						<td data-label="Payment"><span class="rgacc-pill rgacc-pill--<?php echo esc_attr( 'paid' === $pay ? 'ok' : ( in_array( $pay, array( 'pending', 'quote_requested' ), true ) ? 'wait' : 'bad' ) ); ?>"><?php echo esc_html( $label ); ?></span></td>
						<td data-label="Delivery"><?php echo esc_html( $manual_label ); ?><?php if ( $manual === 'fulfilled' && get_post_meta( $id, '_rgpay_manual_courier', true ) ) : ?><br><small><?php echo esc_html( get_post_meta( $id, '_rgpay_manual_courier', true ) ); ?></small><?php endif; ?></td>
						<td data-label="Invoice">
							<?php if ( $pdf ) : ?>
								<?php if ( $est_no ) : ?><strong><?php echo esc_html( $est_no ); ?></strong><br><?php endif; ?>
								<a class="rgacc-dl" href="<?php echo esc_url( home_url( '/?rgacc_invoice=' . $id ) ); ?>" target="_blank" rel="noopener">Download PDF</a>
							<?php elseif ( in_array( get_post_meta( $id, '_rgzb_status', true ), array( 'processing', 'created', 'created_test' ), true ) ) : ?>
								Processing…
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		<?php endif; ?>
	<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'rgacc_dashboard', 'rgacc_dashboard_shortcode' );

/* -------------------------------------------------------------------------
 * Invoice download (ownership checked server-side)
 * ---------------------------------------------------------------------- */

add_action( 'init', function () {
	if ( ! isset( $_GET['rgacc_invoice'] ) ) {
		return;
	}
	$order_id = absint( $_GET['rgacc_invoice'] );
	$user_id  = get_current_user_id();
	if ( ! $order_id || ! $user_id ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	if ( 'rgpay_order' !== get_post_type( $order_id ) || (int) get_post_meta( $order_id, '_rgpay_user_id', true ) !== $user_id ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	$pdf = (string) get_post_meta( $order_id, '_rgzb_pdf_token', true );
	if ( '' === $pdf || ! wp_http_validate_url( $pdf ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	wp_redirect( $pdf );
	exit;
} );

/* -------------------------------------------------------------------------
 * Admin settings: Settings → Raghushree Account
 * ---------------------------------------------------------------------- */

function rgacc_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	return array(
		'google_client_id'   => isset( $input['google_client_id'] ) ? trim( sanitize_text_field( wp_unslash( $input['google_client_id'] ) ) ) : '',
		'allow_registration' => empty( $input['allow_registration'] ) ? 0 : 1,
		'dashboard_page_id'  => isset( $input['dashboard_page_id'] ) ? absint( $input['dashboard_page_id'] ) : 0,
	);
}

add_action( 'admin_init', function () {
	register_setting( 'rgacc', 'rgacc_settings', 'rgacc_sanitize_settings' );
} );

add_action( 'admin_menu', function () {
	add_options_page( 'Raghushree Account', 'Raghushree Account', 'manage_options', 'rgacc', 'rgacc_settings_page' );
} );

function rgacc_create_dashboard_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Permission denied.' );
	}
	check_admin_referer( 'rgacc_create_dashboard' );
	$settings = rgacc_settings();
	$page_id  = (int) $settings['dashboard_page_id'];
	if ( ! $page_id || 'page' !== get_post_type( $page_id ) ) {
		$page_id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_title'   => 'My Account',
			'post_status'  => 'publish',
			'post_content' => '[rgacc_dashboard]',
		) );
		if ( is_wp_error( $page_id ) || ! $page_id ) {
			wp_safe_redirect( add_query_arg( 'rgacc_page_error', '1', admin_url( 'options-general.php?page=rgacc' ) ) );
			exit;
		}
		$settings['dashboard_page_id'] = (int) $page_id;
		update_option( 'rgacc_settings', $settings );
	}
	wp_safe_redirect( admin_url( 'post.php?post=' . $page_id . '&action=edit&rgacc_created=1' ) );
	exit;
}
add_action( 'admin_post_rgacc_create_dashboard', 'rgacc_create_dashboard_page' );

function rgacc_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = rgacc_settings();
	$origin   = home_url();
	$pages    = get_pages( array( 'post_status' => 'publish' ) );
	$dash_id  = (int) $settings['dashboard_page_id'];
	$dash_ok  = $dash_id && 'page' === get_post_type( $dash_id );
	?>
	<div class="wrap">
		<h1>Raghushree Account</h1>
		<p>Sign in / Sign up for customers (email + password or Google), with a My Account page for order history and invoice downloads. <strong>Guest checkout never creates an account and keeps working exactly as before.</strong></p>

		<?php if ( isset( $_GET['rgacc_created'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Dashboard page ready. Add it to your menu so customers can find it.</p></div><?php endif; ?>
		<?php if ( isset( $_GET['rgacc_page_error'] ) ) : ?><div class="notice notice-error"><p>Could not create the page. Create one manually and add the <code>[rgacc_dashboard]</code> shortcode.</p></div><?php endif; ?>

		<h2>Status</h2>
		<table class="widefat striped" style="max-width:640px">
			<tbody>
				<tr><td>Email &amp; password sign up</td><td><?php echo $settings['allow_registration'] ? '<strong>On</strong>' : 'Off'; ?></td></tr>
				<tr><td>Google sign-in</td><td><?php echo rgacc_google_enabled() ? '<strong>On</strong>' : 'Off — paste a Google Client ID below'; ?></td></tr>
				<tr><td>Dashboard page</td><td><?php echo $dash_ok ? '<a href="' . esc_url( get_permalink( $dash_id ) ) . '">' . esc_html( get_the_title( $dash_id ) ) . '</a>' : 'Not created yet'; ?></td></tr>
			</tbody>
		</table>
		<p>&nbsp;</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'rgacc' ); ?>
			<h2>Google sign-in</h2>
			<p>One-time setup (~5 minutes, free):</p>
			<ol>
				<li>Open <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Google Cloud Console → Credentials</a> (create a project first if asked).</li>
				<li><strong>Create credentials → OAuth client ID → Web application</strong>.</li>
				<li>Name it e.g. <code>Raghushree Site</code>.</li>
				<li>In <strong>Authorized JavaScript origins</strong> click Add origin and paste exactly:</li>
			</ol>
			<p><input type="text" readonly value="<?php echo esc_attr( $origin ); ?>" style="width:100%;max-width:520px" onclick="this.select();document.execCommand&&document.execCommand('copy')"></p>
			<p>(A redirect URI is not needed for the popup flow.)</p>
			<ol start="5">
				<li>Click <strong>Create</strong>, copy the <strong>Client ID</strong> (<code>….apps.googleusercontent.com</code>), paste it below and save.</li>
				<li>Test in a private window: open any product page, enter a PIN and click <strong>Check</strong> — the popup should offer <em>Continue with Google</em>.</li>
			</ol>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="rgacc_google_client_id">Google Client ID</label></th>
					<td>
						<input type="text" class="regular-text" id="rgacc_google_client_id" name="rgacc_settings[google_client_id]" value="<?php echo esc_attr( $settings['google_client_id'] ); ?>" placeholder="1234567890-xxxx.apps.googleusercontent.com" autocomplete="off">
						<p class="description">Leave empty to hide the Google button. Site must be on HTTPS.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Email &amp; password sign up</th>
					<td>
						<label><input type="checkbox" name="rgacc_settings[allow_registration]" value="1" <?php checked( ! empty( $settings['allow_registration'] ) ); ?>> Allow visitors to create an account with email + password</label>
					</td>
				</tr>
				<tr>
					<th scope="row">Dashboard page</th>
					<td>
						<select name="rgacc_settings[dashboard_page_id]">
							<option value="0">— none —</option>
							<?php foreach ( $pages as $page ) : ?>
								<option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $dash_id, $page->ID ); ?>><?php echo esc_html( $page->post_title ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">The page must contain the <code>[rgacc_dashboard]</code> shortcode.</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<?php if ( ! $dash_ok ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="rgacc_create_dashboard">
				<?php wp_nonce_field( 'rgacc_create_dashboard' ); ?>
				<p><button type="submit" class="button button-primary">Create “My Account” page automatically</button></p>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
