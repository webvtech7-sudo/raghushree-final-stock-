<?php
/**
 * Plugin Name: Raghushree Zoho Books
 * Description: Creates a Zoho Books Quote (Proforma Invoice) after a successful Razorpay payment, or immediately after a quotation request on a quote-only site. Background queue, no theme changes.
 * Version: 0.2.0
 * Requires PHP: 8.0
 * Requires Plugins: raghushree-payments
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'RZB_VERSION', '0.1.0' );

/** Settings stored under one option key. Never sent to the browser except toggles. */
function rgzb_settings() {
	$value = get_option( 'raghushree_zoho_settings', array() );
	return is_array( $value ) ? $value : array();
}
/**
 * Save settings by merging with what is already stored.
 * Only keys present in $settings are overwritten; every other key keeps its
 * existing value. This prevents one form (e.g. "Quote settings") from wiping
 * fields that belong to another form (e.g. Client ID / Secret).
 */
function rgzb_save_settings( $settings ) {
	$current = rgzb_settings();
	$clean = array();
	foreach ( array( 'enabled', 'mode', 'client_id', 'client_secret', 'accounts_url', 'api_base', 'organization_id', 'default_template_id', 'estimate_number_prefix', 'reference_prefix', 'test_mode', 'place_of_supply', 'gst_no', 'company_name', 'send_email', 'currency', 'confirm_url' ) as $key ) {
		if ( array_key_exists( $key, $settings ) ) {
			$clean[ $key ] = rgzb_clean( $settings[ $key ], $key );
		} else {
			$clean[ $key ] = isset( $current[ $key ] ) ? $current[ $key ] : '';
		}
	}
	$clean['enabled'] = ! empty( $clean['enabled'] );
	$clean['test_mode'] = ! empty( $clean['test_mode'] );
	$clean['send_email'] = ! empty( $clean['send_email'] );
	$clean['mode'] = in_array( $clean['mode'], array( 'test', 'live' ), true ) ? $clean['mode'] : 'live';
	$clean['currency'] = 'INR' === strtoupper( (string) $clean['currency'] ) ? 'INR' : 'INR';
	update_option( 'raghushree_zoho_settings', $clean );
	return $clean;
}
function rgzb_clean( $value, $key = '' ) {
	if ( ! is_scalar( $value ) ) { return ''; }
	$value = trim( wp_unslash( (string) $value ) );
	return in_array( $key, array( 'client_secret' ), true ) ? $value : sanitize_text_field( $value );
}

/** Fail closed unless the required settings and the payments plugin are present. */
function rgzb_ready() {
	$s = rgzb_settings();
	if ( empty( $s['enabled'] ) ) { return false; }
	if ( ! function_exists( 'rgpay_settings' ) ) { return false; }
	if ( empty( $s['client_id'] ) || empty( $s['client_secret'] ) ) { return false; }
	if ( empty( $s['accounts_url'] ) || empty( $s['api_base'] ) ) { return false; }
	// In test mode the plugin only logs payloads; it needs no live token.
	if ( ! empty( $s['test_mode'] ) ) { return true; }
	// In live mode the organisation ID and a stored refresh token are required.
	// The refresh token lives in the separate token store, NOT in the settings option.
	$tokens = rgzb_token_store();
	return ! empty( $s['organization_id'] ) && ! empty( $tokens['refresh_token'] );
}

/* ------------------------------------------------------------------ *
 * OAuth token lifecycle.
 * The user authorizes once; the access token is refreshed automatically
 * with the long-lived refresh token. Nothing to update hourly.
 * ------------------------------------------------------------------ */

function rgzb_token_store() {
	$value = get_option( 'raghushree_zoho_tokens', array() );
	return is_array( $value ) ? $value : array();
}
function rgzb_token_store_save( $tokens ) {
	$clean = array();
	foreach ( array( 'access_token', 'refresh_token', 'api_domain' ) as $key ) {
		if ( isset( $tokens[ $key ] ) && is_scalar( $tokens[ $key ] ) ) { $clean[ $key ] = sanitize_text_field( wp_unslash( (string) $tokens[ $key ] ) ); }
	}
	if ( isset( $tokens['expires_utc'] ) ) { $clean['expires_utc'] = (int) $tokens['expires_utc']; }
	if ( ! empty( $clean['access_token'] ) ) { update_option( 'raghushree_zoho_tokens', $clean ); }
	return $clean;
}

/** Returns a usable access token, refreshing it when expired or when Zoho rejects it. */
function rgzb_get_token( $force_refresh = false ) {
	$s = rgzb_settings();
	$store = rgzb_token_store();
	$token = $store['access_token'] ?? '';
	$expires = (int) ( $store['expires_utc'] ?? 0 );
	// Refresh 60s before expiry to avoid racing the boundary.
	if ( ! $force_refresh && $token && $expires > ( time() + 60 ) ) { return $token; }
	if ( empty( $store['refresh_token'] ) ) { return ''; }
	$fresh = rgzb_refresh_token( $s, $store['refresh_token'] );
	return $fresh['access_token'] ?? '';
}

/** Exchange the refresh token for a new access token. Params go in the query string (POST only). */
function rgzb_refresh_token( $s, $refresh_token ) {
	$url = rtrim( $s['accounts_url'], '/' ) . '/oauth/v2/token';
	$query = http_build_query( array(
		'grant_type' => 'refresh_token',
		'refresh_token' => $refresh_token,
		'client_id' => $s['client_id'],
		'client_secret' => $s['client_secret'],
	) );
	$response = wp_remote_post( $url . '?' . $query, array(
		'timeout' => 20,
		'redirection' => 0,
		'headers' => array( 'Accept' => 'application/json' ),
	) );
	if ( is_wp_error( $response ) ) { rgzb_log( 'refresh request failed: ' . $response->get_error_message() ); return array(); }
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) { rgzb_log( 'refresh http ' . wp_remote_retrieve_response_code( $response ) ); return array(); }
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $body['access_token'] ) ) { rgzb_log( 'refresh no access_token: ' . wp_json_encode( $body ) ); return array(); }
	$api_domain = $body['api_domain'] ?? rgzb_infer_api_domain( $s['accounts_url'] );
	$expires_in = (int) ( $body['expires_in'] ?? 3600 );
	$tokens = rgzb_token_store_save( array(
		'access_token' => $body['access_token'],
		'refresh_token' => $body['refresh_token'] ?? $refresh_token,
		'api_domain' => $api_domain,
		'expires_utc' => time() + $expires_in,
	) );
	rgzb_log( 'token refreshed, expires ' . gmdate( 'Y-m-d H:i:s', $tokens['expires_utc'] ) . ' UTC' );
	return $tokens;
}

/** Exchange the one-time Self Client grant code for the first refresh token. */
function rgzb_exchange_code( $code, $redirect_uri = '' ) {
	$s = rgzb_settings();
	$url = rtrim( $s['accounts_url'], '/' ) . '/oauth/v2/token';
	$query = http_build_query( array(
		'grant_type' => 'authorization_code',
		'code' => $code,
		'client_id' => $s['client_id'],
		'client_secret' => $s['client_secret'],
	) );
	if ( $redirect_uri ) { $query .= '&redirect_uri=' . rawurlencode( $redirect_uri ); }
	$response = wp_remote_post( $url . '?' . $query, array( 'timeout' => 20, 'redirection' => 0, 'headers' => array( 'Accept' => 'application/json' ) ) );
	if ( is_wp_error( $response ) ) { return array( 'error' => $response->get_error_message() ); }
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) { return array( 'error' => 'HTTP ' . wp_remote_retrieve_response_code( $response ) ); }
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $body['refresh_token'] ) ) { return array( 'error' => wp_json_encode( $body ) ); }
	$api_domain = $body['api_domain'] ?? rgzb_infer_api_domain( $s['accounts_url'] );
	rgzb_token_store_save( array(
		'access_token' => $body['access_token'] ?? '',
		'refresh_token' => $body['refresh_token'],
		'api_domain' => $api_domain,
		'expires_utc' => time() + (int) ( $body['expires_in'] ?? 3600 ),
	) );
	return array( 'ok' => true, 'organization_id_hint' => $body['organization_id'] ?? '' );
}

/** Map an accounts URL to the matching Books API base if the user left it blank. */
function rgzb_infer_api_domain( $accounts_url ) {
	$domain = parse_url( $accounts_url, PHP_URL_HOST ) ?: '';
	foreach ( array( 'zoho.in' => 'zohoapis.in', 'zoho.com' => 'zohoapis.com', 'zoho.eu' => 'zohoapis.eu', 'zoho.com.au' => 'zohoapis.com.au', 'zoho.jp' => 'zohoapis.jp', 'zoho.ca' => 'zohoapis.ca', 'zoho.com.cn' => 'zohoapis.com.cn', 'zoho.sa' => 'zohoapis.sa' ) as $suffix => $api ) {
		if ( $domain === $suffix || substr( $domain, - ( strlen( $suffix ) + 1 ) ) === '.' . $suffix ) { return 'https://www.' . $api; }
	}
	return '';
}

/* ------------------------------------------------------------------ *
 * Zoho Books API client.
 * ------------------------------------------------------------------ */

function rgzb_api_base( $s = null ) {
	$s = $s ?? rgzb_settings();
	$base = rtrim( $s['api_base'], '/' );
	return $base;
}

/** Generic JSON request. Refreshes the token once on INVALID_OAUTHTOKEN. */
function rgzb_api_request( $method, $path, $body = null, $params = array() ) {
	$s = rgzb_settings();
	if ( rgzb_test_mode_active() ) {
		rgzb_log( 'TEST MODE: would call ' . $method . ' ' . $path . ' ' . wp_json_encode( $body ) );
		return array( 'code' => 0, 'message' => 'test-mode-stub', 'estimate' => array( 'id' => 'test-estimate', 'status' => 'draft' ) );
	}
	$token = rgzb_get_token();
	if ( ! $token ) { return array( 'code' => -1, 'message' => 'No Zoho access token. Complete setup first.' ); }
	$query = array_merge( $params, array( 'organization_id' => $s['organization_id'] ) );
	$url = rgzb_api_base( $s ) . $path . ( $query ? '?' . http_build_query( $query ) : '' );
	$headers = array(
		'Authorization' => 'Zoho-oauthtoken ' . $token,
		'Content-Type' => 'application/json',
		'Accept' => 'application/json',
	);
	$options = array( 'timeout' => 30, 'redirection' => 0, 'headers' => $headers );
	if ( null !== $body && 'GET' !== strtoupper( $method ) ) { $options['body'] = wp_json_encode( $body ); }
	$response = wp_remote_request( $url, array_merge( $options, array( 'method' => $method ) ) );
	if ( is_wp_error( $response ) ) { rgzb_log( $method . ' ' . $path . ' transport error: ' . $response->get_error_message() ); return array( 'code' => -1, 'message' => $response->get_error_message() ); }
	$code = wp_remote_retrieve_response_code( $response );
	$payload = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $payload ) ) { $payload = array( 'code' => $code, 'message' => 'Non-JSON response' ); }
	// Retry once after refreshing if Zoho rejected the token.
	if ( isset( $payload['code'] ) && 'INVALID_OAUTHTOKEN' === ( $payload['code'] ?? '' ) ) {
		rgzb_get_token( true );
		$response = wp_remote_request( $url, array_merge( $options, array( 'method' => $method ) ) );
		if ( ! is_wp_error( $response ) ) {
			$code = wp_remote_retrieve_response_code( $response );
			$payload = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! is_array( $payload ) ) { $payload = array( 'code' => $code, 'message' => 'Non-JSON response' ); }
		}
	}
	if ( isset( $payload['code'] ) && is_numeric( $payload['code'] ) && 0 !== (int) $payload['code'] && '0' !== (string) $payload['code'] ) {
		rgzb_log( $method . ' ' . $path . ' -> ' . wp_json_encode( $payload ) );
	}
	return $payload;
}

/** Test mode = never write to the real Zoho organisation, even for live-mode site orders. */
function rgzb_test_mode_active() {
	return (bool) rgzb_settings()['test_mode'];
}

/** Log lines for the admin Status screen (last 100). */
function rgzb_log( $message ) {
	$logs = get_option( 'raghushree_zoho_logs', array() );
	$logs[] = array( 'utc' => gmdate( 'Y-m-d H:i:s' ), 'message' => wp_strip_all_tags( (string) $message ) );
	if ( count( $logs ) > 100 ) { $logs = array_slice( $logs, -100 ); }
	update_option( 'raghushree_zoho_logs', $logs );
}

/* ------------------------------------------------------------------ *
 * Queue. A single scheduled event per order, deduped by meta.
 * ------------------------------------------------------------------ */

/** Paid orders and quote-only requests (Raghushree quote flow) both get a Zoho Quote. */
function rgzb_order_is_quotable( $order_id ) {
	return in_array( get_post_meta( $order_id, '_rgpay_status', true ), array( 'paid', 'quote_requested' ), true );
}
function rgzb_is_quote_request( $order_id ) {
	return 'quote_requested' === get_post_meta( $order_id, '_rgpay_status', true );
}

function rgzb_order_status( $order_id ) {
	$value = get_post_meta( $order_id, '_rgzb_status', true );
	return is_string( $value ) && '' !== $value ? $value : 'none';
}

/** Enqueue document creation for a freshly paid order. Safe to call repeatedly. */
function rgzb_enqueue( $order_id ) {
	if ( ! rgzb_ready() || ! rgzb_order_is_quotable( $order_id ) ) { return false; }
	$status = rgzb_order_status( $order_id );
	// Allow a failed order to be retried; otherwise only enqueue fresh/pending ones.
	if ( 'processing' === $status ) { return false; }
	if ( in_array( $status, array( 'created', 'created_test' ), true ) ) { return false; }
	update_post_meta( $order_id, '_rgzb_status', 'processing' );
	// Run immediately instead of relying on WP Cron, which is unreliable on
	// many hosts (including Hostinger). The job does a few HTTP calls and is
	// bounded in time; running it inline keeps quote creation deterministic.
	rgzb_run_job( $order_id );
	return true;
}

function rgzb_run_job( $order_id ) {
	if ( ! rgzb_ready() ) { update_post_meta( $order_id, '_rgzb_status', 'failed' ); return; }
	update_post_meta( $order_id, '_rgzb_status', 'processing' );
	$result = rgzb_create_estimate_for_order( $order_id );
	if ( ! empty( $result['ok'] ) ) {
		update_post_meta( $order_id, '_rgzb_status', rgzb_test_mode_active() ? 'created_test' : 'created' );
		if ( ! empty( $result['estimate_id'] ) ) { update_post_meta( $order_id, '_rgzb_estimate_id', $result['estimate_id'] ); }
		if ( ! empty( $result['estimate_number'] ) ) { update_post_meta( $order_id, '_rgzb_estimate_number', $result['estimate_number'] ); }
		if ( ! empty( $result['pdf_url'] ) ) { update_post_meta( $order_id, '_rgzb_pdf_token', $result['pdf_url'] ); }
	} else {
		$msg = $result['error'] ?? $result['message'] ?? 'Unknown error';
		update_post_meta( $order_id, '_rgzb_status', 'failed' );
		update_post_meta( $order_id, '_rgzb_error', rgzb_clean( $msg ) );
		rgzb_log( 'order #' . $order_id . ' failed: ' . $msg );
	}
}

/* ------------------------------------------------------------------ *
 * Build the Quote from the stored payment-order record.
 * All amounts come from the server quote (paise -> rupees), never the browser.
 * ------------------------------------------------------------------ */
function rgzb_build_payload( $order_id ) {
	$record = get_post_meta( $order_id, '_rgpay_record', true );
	if ( ! is_array( $record ) || empty( $record['customer'] ) || empty( $record['snapshot']['quote'] ) ) {
		return array( 'error' => 'Order record is missing quote or customer data.' );
	}
	$s = rgzb_settings();
	$c = $record['customer'];
	$q = $record['snapshot']['quote'];

	$line_items = array();
	$product_name = trim( (string) ( $q['product_name'] ?? '' ) . ' — ' . (string) ( $q['option_name'] ?? '' ) );
	$line_items[] = array(
		'name' => rgzb_limit( $product_name, 200 ),
		'quantity' => 1,
		'rate' => round( (int) ( $q['product_paise'] ?? 0 ) / 100, 2 ),
		'item_total' => round( (int) ( $q['product_paise'] ?? 0 ) / 100, 2 ),
	);
	if ( ! empty( $q['hsn'] ) ) { $line_items[0]['hsn_or_sac'] = rgzb_limit( (string) $q['hsn'], 20 ); }

	if ( (int) ( $q['rate_paise'] ?? 0 ) > 0 ) {
		$line_items[] = array(
			'name' => rgzb_limit( 'Shipping & handling', 200 ),
			'quantity' => 1,
			'rate' => round( (int) $q['rate_paise'] / 100, 2 ),
			'item_total' => round( (int) $q['rate_paise'] / 100, 2 ),
		);
	}
	// GST line keeps the Quote total equal to the amount actually paid.
	$gst_paise = (int) ( $q['product_gst_paise'] ?? 0 ) + (int) ( $q['shipping_gst_paise'] ?? 0 );
	if ( $gst_paise > 0 ) {
		$line_items[] = array(
			'name' => rgzb_limit( sprintf( 'GST (%s%%)', number_format( (int) ( $q['product_gst_bps'] ?? 0 ) / 100, 2 ) ), 200 ),
			'quantity' => 1,
			'rate' => round( $gst_paise / 100, 2 ),
			'item_total' => round( $gst_paise / 100, 2 ),
		);
	}

	$today = gmdate( 'Y-m-d' );
	$payload = array(
		'customer_id' => '', // resolved before create
		'date' => $today,
		'expiry_date' => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
		'line_items' => $line_items,
		'reference_number' => rgzb_reference_number( $order_id, $s ),
		'currency_code' => $s['currency'],
		'notes' => rgzb_limit( rgzb_is_quote_request( $order_id ) ? 'Generated automatically from website quotation request #' . $order_id . '. No payment has been taken; confirm stock, price and delivery with the customer.' : 'Generated automatically from payment order #' . $order_id . '.', 500 ),
	);
	if ( ! empty( $s['place_of_supply'] ) ) { $payload['place_of_supply'] = $s['place_of_supply']; }
	if ( ! empty( $s['gst_no'] ) ) { $payload['gst_no'] = $s['gst_no']; }

	// Billing/shipping address from the customer record.
	$full_name = trim( (string) ( $c['first_name'] ?? '' ) . ' ' . (string) ( $c['last_name'] ?? '' ) );
	$payload['customer_name'] = rgzb_limit( $full_name, 100 );
	$payload['shipping_address'] = array(
		'name' => rgzb_limit( $full_name, 100 ),
		'email' => rgzb_limit( (string) ( $c['email'] ?? '' ), 100 ),
		'phone' => rgzb_limit( (string) ( $c['phone'] ?? '' ), 20 ),
		'address' => rgzb_limit( (string) ( $c['address'] ?? '' ), 255 ),
		'address_2' => rgzb_limit( (string) ( $c['address_2'] ?? '' ), 255 ),
		'city' => rgzb_limit( (string) ( $c['city'] ?? '' ), 100 ),
		'state' => rgzb_limit( (string) ( $c['state'] ?? '' ), 100 ),
		'zip' => rgzb_limit( (string) ( $c['pincode'] ?? '' ), 20 ),
		'country' => 'India',
	);
	if ( ! empty( $s['company_name'] ) ) { $payload['company_name'] = rgzb_limit( $s['company_name'], 100 ); }
	$payload['_source_order_id'] = $order_id;
	return array( 'payload' => $payload, 'record' => $record );
}

function rgzb_estimate_number( $order_id, $s ) {
	$prefix = rgzb_clean( $s['estimate_number_prefix'] ) ?: 'PF';
	return rgzb_limit( $prefix . '-' . $order_id, 30 );
}
function rgzb_reference_number( $order_id, $s ) {
	$prefix = rgzb_clean( $s['reference_prefix'] ) ?: 'RG';
	$payment_id = get_post_meta( $order_id, '_rgpay_payment_id', true );
	return rgzb_limit( $prefix . '-' . $order_id . '-' . ( $payment_id ? substr( $payment_id, -6 ) : 'ref' ), 60 );
}
function rgzb_limit( $value, $length ) {
	return function_exists( 'mb_substr' ) ? mb_substr( (string) $value, 0, $length ) : substr( (string) $value, 0, $length );
}

/* ------------------------------------------------------------------ *
 * Contacts: find the customer by email, else create one.
 * ------------------------------------------------------------------ */
function rgzb_find_or_create_customer( $email, $payload ) {
	$email = strtolower( trim( (string) $email ) );
	if ( ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) { return ''; }
	// Look up by email first — reuse an existing customer if present.
	$found = rgzb_api_request( 'GET', '/contacts', null, array( 'email' => $email ) );
	if ( ! empty( $found['contacts'] ) && is_array( $found['contacts'] ) ) {
		foreach ( $found['contacts'] as $contact ) {
			if ( ! empty( $contact['email'] ) && strtolower( (string) $contact['email'] ) === $email ) {
				return $contact['id'] ?? $contact['contact_id'] ?? '';
			}
		}
	}
	// Create a new customer. Zoho returns the contact_id (not id).
	// NOTE: the Zoho Books create-contact API has NO top-level email/phone
	// fields — values sent there are silently ignored, which left customers
	// without email/phone under Sales -> Customers. Email and phone must
	// travel on a contact person (the primary one). Address keys are mapped
	// to the official ones as well ('name'/'address_2' are not valid there).
	$addr         = is_array( $payload['shipping_address'] ?? null ) ? $payload['shipping_address'] : array();
	$contact_addr = array(
		'attention' => rgzb_limit( (string) ( $addr['name'] ?? '' ), 100 ),
		'address'   => rgzb_limit( (string) ( $addr['address'] ?? '' ), 255 ),
		'street2'   => rgzb_limit( (string) ( $addr['address_2'] ?? '' ), 255 ),
		'city'      => rgzb_limit( (string) ( $addr['city'] ?? '' ), 100 ),
		'state'     => rgzb_limit( (string) ( $addr['state'] ?? '' ), 100 ),
		'zip'       => rgzb_limit( (string) ( $addr['zip'] ?? '' ), 20 ),
		'country'   => rgzb_limit( (string) ( $addr['country'] ?? '' ), 100 ),
		'phone'     => rgzb_limit( (string) ( $addr['phone'] ?? '' ), 50 ),
	);
	$person_parts = preg_split( '/\s+/', trim( (string) ( $payload['customer_name'] ?? '' ) ), 2 );
	$create = rgzb_api_request( 'POST', '/contacts', array(
		'contact_name' => $payload['customer_name'],
		'contact_persons' => array( array(
			'first_name'         => rgzb_limit( ( '' !== ( $person_parts[0] ?? '' ) ) ? $person_parts[0] : 'Customer', 50 ),
			'last_name'          => rgzb_limit( $person_parts[1] ?? '', 50 ),
			'email'              => $email,
			'phone'              => rgzb_limit( (string) ( $addr['phone'] ?? '' ), 50 ),
			'is_primary_contact' => true,
		) ),
		'billing_address'  => $contact_addr,
		'shipping_address' => $contact_addr,
	) );
	// code 0 = created; return contact_id.
	if ( empty( $create['code'] ) || 0 === (int) $create['code'] ) {
		$id = $create['contact']['contact_id'] ?? $create['contact']['id'] ?? '';
		if ( ! empty( $id ) ) { return $id; }
		// Test mode's stub carries no contact — resolve a placeholder so the
		// rest of the flow runs (the would-be payload was logged above).
		if ( rgzb_test_mode_active() ) { return 'test-customer'; }
	}
	// code 3062 = a customer with the same name already exists.
	// Fall back to a name-based lookup and reuse the existing contact.
	if ( ! empty( $create['code'] ) && 3062 === (int) $create['code'] ) {
		$name = rgzb_limit( strtolower( trim( $payload['customer_name'] ) ), 100 );
		$by_name = rgzb_api_request( 'GET', '/contacts', null, array( 'contact_name' => $payload['customer_name'] ) );
		if ( ! empty( $by_name['contacts'] ) && is_array( $by_name['contacts'] ) ) {
			foreach ( $by_name['contacts'] as $contact ) {
				$cname = strtolower( trim( (string) ( $contact['contact_name'] ?? $contact['name'] ?? '' ) ) );
				if ( $cname === $name ) {
					return $contact['id'] ?? $contact['contact_id'] ?? '';
				}
			}
		}
	}
	rgzb_log( 'customer create failed: ' . wp_json_encode( $create ) );
	return '';
}

/**
 * Ensure the customer's contact has a Contact Person carrying the order email
 * and return its id. Zoho refuses to email a Quote that has no contact person
 * (code 7008: "There are no contact persons associated with this Quote"), and
 * the primary contact person is what shows the email/phone on the customer
 * record under Sales -> Customers.
 */
function rgzb_resolve_contact_person( $contact_id, $email, $payload ) {
	$email      = strtolower( trim( (string) $email ) );
	$contact_id = trim( (string) $contact_id );
	if ( '' === $contact_id || ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) { return ''; }
	if ( rgzb_test_mode_active() ) { return 'test-person'; }

	$fetch = function () use ( $contact_id ) {
		$res  = rgzb_api_request( 'GET', '/contacts/' . rawurlencode( $contact_id ) . '/contactpersons', null, array( 'per_page' => 200 ) );
		$list = $res['contactpersons'] ?? $res['contact_persons'] ?? array();
		return is_array( $list ) ? $list : array();
	};

	// Scan the existing people once: find ours (same email) and whether the
	// contact already has a primary person. The primary contact person is what
	// surfaces the email/phone on the customer record under Sales -> Customers.
	$persons     = $fetch();
	$ours        = null;
	$has_primary = false;
	foreach ( $persons as $person ) {
		if ( ! empty( $person['is_primary_contact'] ) ) { $has_primary = true; }
		if ( strtolower( trim( (string) ( $person['email'] ?? '' ) ) ) === $email ) { $ours = $person; }
	}

	// 1) Reuse an existing person that already carries this exact email.
	if ( is_array( $ours ) ) {
		$pid = (string) ( $ours['contact_person_id'] ?? $ours['id'] ?? '' );
		if ( '' !== $pid ) {
			// If nobody is primary yet, promote ours so the customer record
			// shows this email/phone. Best effort — the promotion needs the
			// ZohoBooks.contacts.UPDATE scope; a failure only affects what is
			// displayed, never the quote itself.
			if ( empty( $ours['is_primary_contact'] ) && ! $has_primary ) {
				$promote = rgzb_api_request( 'POST', '/contacts/contactpersons/' . rawurlencode( $pid ) . '/primary', null );
				if ( is_array( $promote ) && ! empty( $promote['code'] ) && 0 !== (int) $promote['code'] ) {
					rgzb_log( 'contact person primary promote failed for #' . $pid . ': ' . wp_json_encode( $promote ) );
				}
			}
			return $pid;
		}
	}

	// 2) Create a person for this customer using the order's name + email.
	$name  = trim( (string) ( $payload['customer_name'] ?? '' ) );
	$parts = preg_split( '/\s+/', $name, 2 );
	$first = rgzb_limit( ( '' !== ( $parts[0] ?? '' ) ) ? $parts[0] : 'Customer', 50 );
	$last  = rgzb_limit( $parts[1] ?? '', 50 );
	$person_body = array(
		'first_name' => $first,
		'last_name'  => $last,
		'email'      => $email,
		'phone'      => (string) ( $payload['shipping_address']['phone'] ?? '' ),
	);
	// Mark the new person primary only when the contact has none yet — that
	// is what makes the email/phone appear on the customer record itself.
	if ( ! $has_primary ) { $person_body['is_primary_contact'] = true; }
	$created = rgzb_api_request( 'POST', '/contacts/' . rawurlencode( $contact_id ) . '/contactpersons', $person_body );
	$pid = $created['contactperson']['contact_person_id'] ?? $created['contactperson']['id'] ?? $created['contact_person']['contact_person_id'] ?? '';
	if ( $pid ) { return (string) $pid; }

	// 3) Created but the id parsed differently — re-fetch and match by email.
	foreach ( $fetch() as $person ) {
		if ( strtolower( trim( (string) ( $person['email'] ?? '' ) ) ) === $email ) {
			$pid = (string) ( $person['contact_person_id'] ?? $person['id'] ?? '' );
			if ( '' !== $pid ) { return $pid; }
		}
	}
	rgzb_log( 'contact person resolve failed for contact #' . $contact_id . ': ' . wp_json_encode( $created ) );
	return '';
}

/* ------------------------------------------------------------------ *
 * Create the Quote, set the template, mark sent, email, fetch PDF.
 * ------------------------------------------------------------------ */
function rgzb_create_estimate_for_order( $order_id ) {
	$built = rgzb_build_payload( $order_id );
	if ( isset( $built['error'] ) ) { return $built; }
	$payload = $built['payload'];
	$record = $built['record'];

	$customer_id = rgzb_find_or_create_customer( $record['customer']['email'] ?? '', $payload );
	if ( ! $customer_id ) { return array( 'error' => 'Could not resolve a Zoho customer for this email.' ); }
	$payload['customer_id'] = $customer_id;

	// Attach a Contact Person carrying the order email — without one Zoho
	// rejects the invoice email with code 7008 ("no contact persons"), and
	// this also backfills the email/phone on customers created before the
	// contact-person fix (they show once the person is primary).
	$contact_person_id = rgzb_resolve_contact_person( $customer_id, $record['customer']['email'] ?? '', $payload );
	if ( $contact_person_id ) {
		$payload['contact_persons'] = array( $contact_person_id );
	} else {
		rgzb_log( 'order #' . $order_id . ': no contact person resolved — invoice email may fail with 7008.' );
	}

	$create = rgzb_api_request( 'POST', '/estimates', $payload );
	// Zoho may reject optional GST fields (code 8 "Invalid Element place_of_supply")
	// if the format isn't recognised. These fields are optional, so retry once
	// without them so the quote still gets created.
	// Note: no custom estimate_number is sent — Zoho auto-generates the number.
	$has_optional_gst = ! empty( $payload['place_of_supply'] ) || ! empty( $payload['gst_no'] );
	if ( empty( $create['estimate']['estimate_id'] ) && empty( $create['estimate']['id'] ) && $has_optional_gst ) {
		$retry = $payload;
		unset( $retry['place_of_supply'], $retry['gst_no'] );
		rgzb_log( 'estimate create rejected, retrying without optional GST fields: ' . wp_json_encode( $create ) );
		$create = rgzb_api_request( 'POST', '/estimates', $retry );
	}
	// Zoho returns estimate_id (not id) in the create response.
	$estimate_id = $create['estimate']['estimate_id'] ?? $create['estimate']['id'] ?? '';
	if ( empty( $estimate_id ) ) { return array( 'error' => 'Estimate create failed: ' . wp_json_encode( $create ) ); }
	$estimate_number = $create['estimate']['estimate_number'] ?? rgzb_estimate_number( $order_id, rgzb_settings() );

	// Apply the "Proforma Invoice" PDF template if one is configured.
	$s = rgzb_settings();
	if ( ! empty( $s['default_template_id'] ) ) {
		rgzb_api_request( 'PUT', '/estimates/' . $estimate_id . '/templates/' . rawurlencode( $s['default_template_id'] ), null );
	}
	// Mark sent so it becomes a live, shareable document.
	rgzb_api_request( 'POST', '/estimates/' . $estimate_id . '/status/sent', null );
	// Email the customer the Quote.
	if ( ! empty( $s['send_email'] ) ) {
		rgzb_api_request( 'POST', '/estimates/' . $estimate_id . '/email', null );
	}
	// Retrieve the PDF (raw bytes -> store as an upload so it survives and is downloadable).
	$pdf = rgzb_fetch_estimate_pdf( $estimate_id );

	rgzb_log( 'order #' . $order_id . ' quote created: ' . $estimate_number );
	return array(
		'ok' => true,
		'estimate_id' => $estimate_id,
		'estimate_number' => $estimate_number,
		'pdf_url' => $pdf,
	);
}

/** Download the estimate PDF and store it as a post attachment (your own file, not a Zoho link). */
function rgzb_fetch_estimate_pdf( $estimate_id ) {
	$token = rgzb_get_token();
	if ( ! $token ) { return ''; }
	$s = rgzb_settings();
	$url = rgzb_api_base( $s ) . '/estimates/' . rawurlencode( $estimate_id ) . '?accept=pdf&organization_id=' . rawurlencode( $s['organization_id'] );
	$response = wp_remote_get( $url, array(
		'timeout' => 30,
		'redirection' => 0,
		'headers' => array( 'Authorization' => 'Zoho-oauthtoken ' . $token, 'Accept' => 'application/pdf' ),
	) );
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) { return ''; }
	$pdf = wp_remote_retrieve_body( $response );
	if ( empty( $pdf ) || '%PDF' !== substr( $pdf, 0, 4 ) ) { return ''; }
	$upload = wp_upload_bits( 'proforma-invoice-' . $estimate_id . '.pdf', null, $pdf );
	if ( empty( $upload['error'] ) && ! empty( $upload['url'] ) ) { return $upload['url']; }
	return '';
}

/* ------------------------------------------------------------------ *
 * Hook into the payments plugin: the single fulfilment action.
 * ------------------------------------------------------------------ */
function rgzb_on_order_paid( $order_id, $payment_id ) {
	rgzb_enqueue( $order_id );
}
add_action( 'rgpay_order_paid', 'rgzb_on_order_paid', 10, 2 );

/** Quote-only flow: the payments plugin saved a quotation request (no payment); create the Zoho Quote immediately. */
function rgzb_on_quote_requested( $order_id ) {
	rgzb_enqueue( $order_id );
}
add_action( 'rgpay_quote_requested', 'rgzb_on_quote_requested', 10, 1 );

// Fallback: recover paid orders whose quote was never created. Catches orders
// with no _rgzb_status (hook never fired) and orders stuck in 'processing'
// (job was interrupted). Runs on every admin page load as a safety net.
function rgzb_catchup_pending() {
	if ( ! rgzb_ready() ) { return; }
	$ids = get_posts( array(
		'post_type' => 'rgpay_order',
		'post_status' => 'publish',
		'fields' => 'ids',
		'posts_per_page' => 50,
		'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array( 'key' => '_rgpay_status', 'value' => array( 'paid', 'quote_requested' ), 'compare' => 'IN' ),
		),
	) );
	foreach ( $ids as $id ) {
		$status = rgzb_order_status( $id );
		if ( 'none' === $status || 'processing' === $status ) {
			rgzb_enqueue( $id );
		}
	}
}
add_action( 'admin_init', 'rgzb_catchup_pending' );

/** Run one order's quote creation. This is the scheduled event callback. */
add_action( 'rgzb_create_estimate_job', function ( $order_id ) {
	if ( ! rgzb_ready() ) { return; }
	rgzb_run_job( absint( $order_id ) );
} );

/* ------------------------------------------------------------------ *
 * Admin: settings, status/logs, order list column, manual retry.
 * ------------------------------------------------------------------ */
function rgzb_admin_menu() {
	add_submenu_page( 'options-general.php', 'Raghushree Zoho Books', 'Raghushree Zoho Books', 'manage_options', 'raghushree-zoho-books', 'rgzb_settings_screen' );
}
add_action( 'admin_menu', 'rgzb_admin_menu' );

function rgzb_settings_screen() {
	$s = rgzb_settings();
	$tokens = rgzb_token_store();
	$logs = get_option( 'raghushree_zoho_logs', array() );
	?>
	<div class="wrap">
	<h1>Raghushree Zoho Books</h1>
	<p>Creates a Zoho Books Quote (Proforma Invoice) after a successful Razorpay payment. The access token refreshes itself hourly; you only authorize once.</p>

	<h2>Connection</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="rgzb_save_connection">
		<?php wp_nonce_field( 'rgzb_connection' ); ?>
		<table class="form-table" role="presentation">
			<tr><th scope="row">Enabled</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked( $s['enabled'] ); ?>> Create quotes after payment</label></td></tr>
			<tr><th scope="row">Mode</th><td><label><select name="mode"><option value="live" <?php selected( $s['mode'], 'live' ); ?>>Live</option><option value="test" <?php selected( $s['mode'], 'test' ); ?>>Test (site payment keys in test mode)</option></select></label></td></tr>
			<tr><th scope="row">Client ID</th><td><input type="text" class="regular-text" name="client_id" value="<?php echo esc_attr( $s['client_id'] ); ?>"></td></tr>
			<tr><th scope="row">Client Secret</th><td><input type="password" class="regular-text" name="client_secret" value="<?php echo esc_attr( $s['client_secret'] ); ?>"></td></tr>
			<tr><th scope="row">Accounts URL</th><td><input type="text" class="regular-text" name="accounts_url" value="<?php echo esc_attr( $s['accounts_url'] ?: 'https://accounts.zoho.in' ); ?>" placeholder="https://accounts.zoho.in"><br><span class="description">Your Zoho data-centre accounts URL. India = <code>https://accounts.zoho.in</code>.</span></td></tr>
			<tr><th scope="row">API base</th><td><input type="text" class="regular-text" name="api_base" value="<?php echo esc_attr( $s['api_base'] ?: 'https://www.zohoapis.in/books/v3' ); ?>" placeholder="https://www.zohoapis.in/books/v3"><br><span class="description">Books API base. India = <code>https://www.zohoapis.in/books/v3</code>.</span></td></tr>
			<tr><th scope="row">Organisation ID</th><td><input type="text" class="regular-text" name="organization_id" value="<?php echo esc_attr( $s['organization_id'] ); ?>"><br><span class="description">Find it in Zoho Books → Settings → Organisation, or let the Status screen fetch it.</span></td></tr>
		</table>
		<p class="submit"><button type="submit" class="button button-primary">Save connection</button></p>
	</form>

	<h2>Authorize (one time)</h2>
	<?php if ( ! empty( $tokens['refresh_token'] ) ) : ?>
		<p class="notice notice-success inline">Already authorized. Access token expires <strong><?php echo esc_html( isset( $tokens['expires_utc'] ) ? gmdate( 'Y-m-d H:i:s', (int) $tokens['expires_utc'] ) . ' UTC' : 'unknown' ); ?></strong>. It refreshes automatically.</p>
		<p><a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rgzb_revoke' ), admin_url( 'admin-post.php' ) ), 'rgzb_revoke' ) ); ?>">Revoke and re-authorize</a></p>
	<?php else : ?>
		<ol>
			<li>In the Zoho Developer Console create a <strong>Self Client</strong> and copy its Client ID / Secret above.</li>
			<li>Use <strong>Generate Code</strong> with scopes: <code>ZohoBooks.contacts.READ,ZohoBooks.contacts.CREATE,ZohoBooks.contacts.UPDATE,ZohoBooks.estimates.READ,ZohoBooks.estimates.CREATE,ZohoBooks.estimates.UPDATE,ZohoBooks.settings.READ</code></li>
			<li>Paste the generated code below and save. The plugin exchanges it server-side.</li>
		</ol>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="rgzb_exchange_code">
			<?php wp_nonce_field( 'rgzb_exchange' ); ?>
			<input type="text" class="regular-text" name="code" placeholder="Authorization code">
			<button type="submit" class="button">Exchange code</button>
		</form>
	<?php endif; ?>

	<h2>Quote settings</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="rgzb_save_quote">
		<?php wp_nonce_field( 'rgzb_quote' ); ?>
		<table class="form-table" role="presentation">
			<tr><th scope="row">PDF template ID</th><td><input type="text" id="rgzb-template-id" name="default_template_id" value="<?php echo esc_attr( $s['default_template_id'] ); ?>" placeholder="Template ID"><br>
			<button type="button" class="button rgzb-fetch-templates">Fetch templates</button>
			<div id="rgzb-template-list" style="margin-top:6px"></div>
			<span class="description">The "Proforma Invoice" template you built in Zoho Books → Settings → PDF Templates → Quotes. Click "Fetch templates" to list yours and pick one.</span></td></tr>
			<tr><th scope="row">Reference prefix</th><td><input type="text" name="reference_prefix" value="<?php echo esc_attr( $s['reference_prefix'] ?: 'RG' ); ?>"><br><span class="description">Used with the order + payment reference for traceability.</span></td></tr>
			<tr><th scope="row">Company name</th><td><input type="text" name="company_name" value="<?php echo esc_attr( $s['company_name'] ); ?>"></td></tr>
			<tr><th scope="row">Place of supply</th><td><input type="text" name="place_of_supply" value="<?php echo esc_attr( $s['place_of_supply'] ); ?>" placeholder="e.g. Uttar Pradesh"><br><span class="description">State of supply, used for GST on the quote.</span></td></tr>
			<tr><th scope="row">Your GSTIN</th><td><input type="text" name="gst_no" value="<?php echo esc_attr( $s['gst_no'] ); ?>"><br><span class="description">Your GST number, shown on the quote.</span></td></tr>
			<tr><th scope="row">Email the quote</th><td><label><input type="checkbox" name="send_email" value="1" <?php checked( $s['send_email'] ); ?>> Send the Quote to the customer via Zoho</label></td></tr>
			<tr><th scope="row">Confirmation page</th><td><input type="url" class="regular-text" name="confirm_url" value="<?php echo esc_attr( $s['confirm_url'] ); ?>" placeholder="https://example.com/order-confirmed"><br><span class="description">A page containing the <code>[rgzb_confirm]</code> shortcode. The customer is sent here after a verified payment. The order ID is passed securely via a cookie — no <code>__ORDER__</code> placeholder needed. Just enter the plain page URL.</span></td></tr>
			<tr><th scope="row">Test mode</th><td><label><input type="checkbox" name="test_mode" value="1" <?php checked( $s['test_mode'] ); ?>> Do not write to the real Zoho organisation (logs payloads only)</label><br><span class="description">On while you verify. Turn off only after a test quote looks right.</span></td></tr>
		</table>
		<p class="submit"><button type="submit" class="button button-primary">Save quote settings</button></p>
	</form>

	<h2>Status &amp; logs</h2>
	<?php if ( empty( $logs ) ) : ?><p>No activity yet.</p><?php else : ?>
		<table class="widefat striped"><thead><tr><th>UTC time</th><th>Message</th></tr></thead><tbody>
		<?php foreach ( array_slice( array_reverse( $logs ), 0, 30 ) as $line ) : ?>
			<tr><td><?php echo esc_html( $line['utc'] ?? '' ); ?></td><td><?php echo esc_html( $line['message'] ?? '' ); ?></td></tr>
		<?php endforeach; ?>
		</tbody></table>
	<?php endif; ?>
	</div>
	<script>
	(function () {
		var btn = document.querySelector('.rgzb-fetch-templates');
		var list = document.getElementById('rgzb-template-list');
		var input = document.getElementById('rgzb-template-id');
		if (!btn || !list || !input) return;
		btn.addEventListener('click', function () {
			btn.disabled = true;
			btn.textContent = 'Fetching…';
			list.innerHTML = '';
			var params = new URLSearchParams({ action: 'rgzb_fetch_templates', nonce: <?php echo wp_json_encode( wp_create_nonce( 'rgzb_admin' ) ) ?> });
			fetch(ajaxurl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: params.toString()
			}).then(function (r) { return r.json(); }).then(function (data) {
				btn.disabled = false;
				btn.textContent = 'Fetch templates';
				if (!data.success || !data.data || !data.data.templates || !data.data.templates.length) {
					list.innerHTML = '<p class="notice notice-error inline">' + (data.data && data.data.message ? data.data.message : 'No templates found.') + '</p>';
					return;
				}
				var html = '<ul style="list-style:none;padding:0">';
				data.data.templates.forEach(function (t) {
					var active = t.id === input.value ? ' style="font-weight:600"' : '';
					html += '<li' + active + '><a href="#" data-id="' + t.id + '">' + t.name + ' (' + t.id + ')</a></li>';
				});
				html += '</ul>';
				list.innerHTML = html;
				list.querySelectorAll('a[data-id]').forEach(function (a) {
					a.addEventListener('click', function (e) {
						e.preventDefault();
						input.value = a.getAttribute('data-id');
						list.querySelectorAll('li').forEach(function (li) { li.style.fontWeight = ''; });
						a.closest('li').style.fontWeight = '600';
					});
				});
			});
		}).catch(function () {
			btn.disabled = false;
			btn.textContent = 'Fetch templates';
			list.innerHTML = '<p class="notice notice-error inline">Request failed. Please try again.</p>';
		});
	});
	})();
	</script>
	<?php
}

/**
 * Save the Connection form. Only the connection keys are read from POST;
 * rgzb_save_settings() merges them over the stored option so the Quote
 * fields are left untouched.
 */
function rgzb_save_connection_admin() {
	check_admin_referer( 'rgzb_connection' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	$in = array();
	foreach ( array( 'client_id', 'client_secret', 'accounts_url', 'api_base', 'organization_id' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) { $in[ $key ] = rgzb_clean( $_POST[ $key ], $key ); }
	}
	$in['enabled'] = isset( $_POST['enabled'] ) ? 1 : 0;
	$in['mode'] = isset( $_POST['mode'] ) ? rgzb_clean( $_POST['mode'] ) : 'live';
	rgzb_save_settings( $in );
	wp_safe_redirect( add_query_arg( array( 'page' => 'raghushree-zoho-books', 'saved' => 'connection' ), admin_url( 'options-general.php' ) ) );
	exit;
}
add_action( 'admin_post_rgzb_save_connection', 'rgzb_save_connection_admin' );

/**
 * Save the Quote settings form. Only the quote keys are read from POST;
 * the connection fields are preserved by the merge in rgzb_save_settings().
 */
function rgzb_save_quote_admin() {
	check_admin_referer( 'rgzb_quote' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	$in = array();
	foreach ( array( 'default_template_id', 'estimate_number_prefix', 'reference_prefix', 'place_of_supply', 'gst_no', 'company_name', 'confirm_url' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) { $in[ $key ] = rgzb_clean( $_POST[ $key ], $key ); }
	}
	$in['send_email'] = isset( $_POST['send_email'] ) ? 1 : 0;
	$in['test_mode'] = isset( $_POST['test_mode'] ) ? 1 : 0;
	rgzb_save_settings( $in );
	wp_safe_redirect( add_query_arg( array( 'page' => 'raghushree-zoho-books', 'saved' => 'quote' ), admin_url( 'options-general.php' ) ) );
	exit;
}
add_action( 'admin_post_rgzb_save_quote', 'rgzb_save_quote_admin' );

/** AJAX: list the org's Quote (estimate) PDF templates so the user can pick one. */
function rgzb_fetch_templates_ajax() {
	check_ajax_referer( 'rgzb_admin', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 ); }
	if ( ! rgzb_ready() ) { wp_send_json_error( array( 'message' => 'Complete the connection settings first.' ) ); }
	$result = rgzb_api_request( 'GET', '/estimates/templates' );
	$templates = $result['templates'] ?? $result;
	if ( empty( $templates ) || ! is_array( $templates ) ) {
		wp_send_json_error( array( 'message' => 'No templates returned. Check the connection and organisation ID.' ) );
	}
	$list = array();
	foreach ( $templates as $t ) {
		if ( is_array( $t ) && ! empty( $t['id'] ) ) {
			$list[] = array( 'id' => $t['id'], 'name' => $t['template_name'] ?? $t['name'] ?? $t['id'] );
		}
	}
	wp_send_json_success( array( 'templates' => $list ) );
}
add_action( 'wp_ajax_rgzb_fetch_templates', 'rgzb_fetch_templates_ajax' );

function rgzb_exchange_admin() {
	check_admin_referer( 'rgzb_exchange' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	$code = isset( $_POST['code'] ) ? rgzb_clean( $_POST['code'] ) : '';
	$result = rgzb_exchange_code( $code );
	if ( empty( $result['ok'] ) ) { rgzb_log( 'code exchange failed: ' . ( $result['error'] ?? 'unknown' ) ); wp_safe_redirect( add_query_arg( array( 'page' => 'raghushree-zoho-books', 'exchange' => 'error' ), admin_url( 'options-general.php' ) ) ); exit; }
	// Try to auto-fill the organisation id from the token response hint if present.
	if ( ! empty( $result['organization_id_hint'] ) ) {
		$s = rgzb_settings();
		if ( ! $s['organization_id'] ) { $s['organization_id'] = rgzb_clean( $result['organization_id_hint'] ); rgzb_save_settings( $s ); }
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'raghushree-zoho-books', 'exchange' => 'ok' ), admin_url( 'options-general.php' ) ) );
	exit;
}
add_action( 'admin_post_rgzb_exchange_code', 'rgzb_exchange_admin' );

function rgzb_revoke_admin() {
	check_admin_referer( 'rgzb_revoke' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	delete_option( 'raghushree_zoho_tokens' );
	wp_safe_redirect( add_query_arg( array( 'page' => 'raghushree-zoho-books' ), admin_url( 'options-general.php' ) ) );
	exit;
}
add_action( 'admin_post_rgzb_revoke', 'rgzb_revoke_admin' );

/* ------------------------------------------------------------------ *
 * Order list: Zoho status column + manual retry.
 * ------------------------------------------------------------------ */
function rgzb_order_columns( $columns ) {
	$columns['rgzb'] = 'Zoho Quote';
	return $columns;
}
add_filter( 'manage_rgpay_order_posts_columns', 'rgzb_order_columns' );

function rgzb_order_column( $column, $post_id ) {
	if ( 'rgzb' !== $column ) { return; }
	$status = rgzb_order_status( $post_id );
	$number = get_post_meta( $post_id, '_rgzb_estimate_number', true );
	if ( in_array( $status, array( 'created', 'created_test' ), true ) ) {
		echo esc_html( $number ?: 'Created' );
		if ( 'created_test' === $status ) { echo ' <span class="notice notice-warning inline">test</span>'; }
		if ( get_post_meta( $post_id, '_rgzb_pdf_token', true ) ) { echo '<br><a href="' . esc_url( get_post_meta( $post_id, '_rgzb_pdf_token', true ) ) . '" target="_blank">PDF</a>'; }
	} elseif ( 'processing' === $status ) {
		echo esc_html( 'Processing…' );
	} elseif ( 'failed' === $status ) {
		echo esc_html( 'Failed: ' . ( get_post_meta( $post_id, '_rgzb_error', true ) ?: 'unknown' ) );
	} else {
		echo esc_html( 'Pending' );
	}
	if ( 'failed' === $status || 'none' === $status ) {
		echo '<br><a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'rgzb_retry', 'order_id' => $post_id ), admin_url( 'admin-post.php' ) ), 'rgzb_retry_' . $post_id ) ) . '">Retry</a>';
	}
}
add_action( 'manage_rgpay_order_posts_custom_column', 'rgzb_order_column', 10, 2 );

function rgzb_retry_admin() {
	$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
	check_admin_referer( 'rgzb_retry_' . $order_id );
	if ( ! current_user_can( 'rgpay_manage_orders' ) && ! current_user_can( 'manage_options' ) ) { wp_die( 'Permission denied.' ); }
	update_post_meta( $order_id, '_rgzb_status', 'none' );
	rgzb_enqueue( $order_id );
	wp_safe_redirect( add_query_arg( array( 'post_type' => 'rgpay_order', 'rgzb_retried' => '1' ), admin_url( 'edit.php' ) ) );
	exit;
}
add_action( 'admin_post_rgzb_retry', 'rgzb_retry_admin' );

add_action( 'admin_notices', function () {
	if ( ! rgzb_ready() ) { return; }
	if ( ! function_exists( 'rgpay_settings' ) ) {
		echo '<div class="notice notice-error"><p>Install and activate the Raghushree Payments plugin before using Zoho Books quotes.</p></div>';
	}
} );

register_activation_hook( __FILE__, function () { /* no recurring schedule needed */ } );

/* ------------------------------------------------------------------ *
 * Customer confirmation page.
 * Shows the order is confirmed and links to the Proforma Invoice PDF
 * once the background job has produced it.
 * ------------------------------------------------------------------ */
/**
 * Confirmation page URL exposed to the theme. The page must contain the
 * [rgzb_confirm] shortcode. Defaults to empty (no redirect) if unset.
 * @param string $url
 */
function rgzb_confirm_page_url() {
	return apply_filters( 'rgzb_confirm_page_url', rgzb_settings()['confirm_url'] ?? '' );
}

/**
 * Resolve the order ID from the confirmation request.
 * Priority order:
 *   1. Cookie rgzb_order_id  — set by checkout.js after payment verification.
 *      This is the primary method: some hosts (e.g. Hostinger) strip query parameters
 *      from certain paths via server-side redirect, so ?order= is unreliable.
 *   2. Query parameter ?order=123 — fallback for direct navigation.
 *   3. Path segment /confirmation-page/123 — legacy fallback.
 */
function rgzb_confirm_order_id() {
	// 1. Cookie — primary, set by checkout.js after verified payment.
	if ( isset( $_COOKIE['rgzb_order_id'] ) && is_scalar( $_COOKIE['rgzb_order_id'] ) ) {
		$from_cookie = absint( wp_unslash( $_COOKIE['rgzb_order_id'] ) );
		if ( $from_cookie > 0 ) { return $from_cookie; }
	}
	// 2. Query parameter — works on most hosts but stripped by some redirect rules.
	if ( isset( $_GET['order'] ) && is_scalar( $_GET['order'] ) ) {
		return absint( wp_unslash( $_GET['order'] ) );
	}
	// 3. Path segment — legacy, only works if the URL was routed directly.
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
	if ( preg_match( '#/([0-9]+)(?:/|\?|$)#', $uri, $m ) ) {
		return absint( $m[1] );
	}
	return 0;
}

function rgzb_confirm_shortcode() {
	$order_id = rgzb_confirm_order_id();

	$css = '<style id="rgzb-confirm-styles">
/* ---- Raghushree theme palette ---- */
/* accent:#E63946 cta:#C5303C ink:#0F1113 text:#4B5057 muted:#666C74 */
/* pearl:#F3F4F6 tint:#ECEEF2 line:#DFE2E7 white:#FFFFFF */
.rgzb-confirm-wrap{position:relative;min-height:48vh;display:flex;align-items:center;justify-content:center;overflow:hidden;margin:1rem 0}
.rgzb-confirm-blur{position:absolute;inset:-20px;z-index:0;filter:blur(8px) saturate(.5);opacity:.22;pointer-events:none;background:inherit}

/* ---- 3D box with soft edge shadow ---- */
.rgzb-confirm-card{position:relative;z-index:1;width:100%;max-width:420px;margin:0 auto;padding:32px 28px 26px;background:linear-gradient(145deg,#FFFFFF 0%,#F3F4F6 100%);border:1px solid #DFE2E7;border-radius:20px;text-align:center;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;animation:rgzb-fade-up .5s ease;box-shadow:0 1px 1px rgba(15,17,19,.03),0 3px 6px rgba(15,17,19,.04),0 8px 18px rgba(15,17,19,.06),0 18px 38px rgba(15,17,19,.08),0 30px 56px rgba(15,17,19,.06)}
@keyframes rgzb-fade-up{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}

.rgzb-confirm-icon{width:50px;height:50px;margin:0 auto 16px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:linear-gradient(145deg,#E63946,#C5303C);box-shadow:0 4px 12px rgba(230,57,70,.30),0 2px 4px rgba(15,17,19,.06)}
.rgzb-confirm-icon svg{width:26px;height:26px;stroke:#FFFFFF;stroke-width:3;fill:none}

.rgzb-confirm-title{font-size:1.3rem;font-weight:700;color:#0F1113;margin:0 0 4px;line-height:1.3;letter-spacing:-.01em}
.rgzb-confirm-subtitle{font-size:.85rem;color:#666C74;margin:0 0 18px}

.rgzb-confirm-badges{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-bottom:18px}
.rgzb-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:100px;font-size:.75rem;font-weight:600;line-height:1.4}
.rgzb-badge--received{background:#F3F4F6;color:#4B5057;border:1px solid #DFE2E7}
.rgzb-badge--paid{background:rgba(230,57,70,.08);color:#C5303C;border:1px solid rgba(230,57,70,.18)}
.rgzb-badge--paid::before{content:"";width:6px;height:6px;border-radius:50%;background:#E63946}

.rgzb-confirm-details{display:flex;flex-direction:column;gap:1px;background:#ECEEF2;border-radius:12px;overflow:hidden;margin-bottom:18px}
.rgzb-detail{display:flex;justify-content:space-between;align-items:center;padding:9px 16px;background:#FFFFFF}
.rgzb-detail-label{font-size:.78rem;color:#666C74;font-weight:500}
.rgzb-detail-value{font-size:.85rem;color:#0F1113;font-weight:600}

.rgzb-confirm-action{margin-bottom:14px}
.rgzb-download-btn{display:inline-flex;align-items:center;gap:8px;padding:11px 28px;border-radius:10px;background:#C5303C;color:#FFFFFF;font-size:.9rem;font-weight:600;text-decoration:none;box-shadow:0 4px 10px rgba(197,48,60,.30),0 2px 4px rgba(15,17,19,.05);transition:transform .15s,box-shadow .15s,background .15s}
.rgzb-download-btn:hover{background:#A62530;transform:translateY(-1px);box-shadow:0 6px 14px rgba(197,48,60,.35),0 3px 6px rgba(15,17,19,.06)}
.rgzb-download-btn svg{width:17px;height:17px;stroke:#FFFFFF;stroke-width:2;fill:none}

.rgzb-confirm-note{font-size:.75rem;color:#666C74;margin:0}
.rgzb-confirm-error{text-align:center;padding:32px 20px;color:#666C74;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
.rgzb-confirm-error h2{font-size:1.1rem;color:#0F1113;margin:0 0 6px;font-weight:700}
</style>';

	if ( ! $order_id ) {
		return $css . '<div class="rgzb-confirm-error"><h2>Order not found</h2><p>No order reference was provided. Please return to the checkout page to complete your payment.</p></div>';
	}
	if ( 'rgpay_order' !== get_post_type( $order_id ) ) {
		return $css . '<div class="rgzb-confirm-error"><h2>Order not found</h2><p>That order could not be found. Please contact us with your payment reference.</p></div>';
	}

	$status    = get_post_meta( $order_id, '_rgpay_status', true );
	$number    = get_post_meta( $order_id, '_rgzb_estimate_number', true );
	$pdf       = get_post_meta( $order_id, '_rgzb_pdf_token', true );
	$record    = get_post_meta( $order_id, '_rgpay_record', true );
	$customer  = $record['customer'] ?? array();

	$first_name = trim( $customer['first_name'] ?? '' );
	$last_name  = trim( $customer['last_name'] ?? '' );
	$full_name  = trim( $first_name . ' ' . $last_name );
	$display_name = $full_name ? $full_name : 'Customer';
	$email      = $customer['email'] ?? '';
	$product    = '';
	if ( isset( $record['snapshot']['quote']['product_name'] ) ) {
		$product = $record['snapshot']['quote']['product_name'];
		if ( isset( $record['snapshot']['quote']['option_name'] ) ) {
			$product .= ' — ' . $record['snapshot']['quote']['option_name'];
		}
	}

	$html  = '<div class="rgzb-confirm-wrap">';
	$html .= '<div class="rgzb-confirm-blur" aria-hidden="true"></div>';
	$html .= '<div class="rgzb-confirm-card">';

	// Success (paid) view
	if ( 'paid' === $status ) {
		$html .= '<div class="rgzb-confirm-icon"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg></div>';
		$html .= '<h1 class="rgzb-confirm-title">Thank you, ' . esc_html( $display_name ) . '</h1>';
		$html .= '<p class="rgzb-confirm-subtitle">Your payment is confirmed and your order is in.</p>';

		$html .= '<div class="rgzb-confirm-badges">';
		$html .= '<span class="rgzb-badge rgzb-badge--received">Order received</span>';
		$html .= '<span class="rgzb-badge rgzb-badge--paid">Payment confirmed</span>';
		$html .= '</div>';

		$html .= '<div class="rgzb-confirm-details">';
		$html .= '<div class="rgzb-detail"><span class="rgzb-detail-label">Order reference</span><span class="rgzb-detail-value">#' . esc_html( $order_id ) . '</span></div>';
		if ( $product ) {
			$html .= '<div class="rgzb-detail"><span class="rgzb-detail-label">Product</span><span class="rgzb-detail-value">' . esc_html( wp_trim_words( $product, 8 ) ) . '</span></div>';
		}
		if ( $number ) {
			$html .= '<div class="rgzb-detail"><span class="rgzb-detail-label">Proforma Invoice</span><span class="rgzb-detail-value">' . esc_html( $number ) . '</span></div>';
		}
		$html .= '</div>';

		if ( $pdf ) {
			$html .= '<div class="rgzb-confirm-action"><a class="rgzb-download-btn" href="' . esc_url( $pdf ) . '" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg>Download your invoice</a></div>';
		} else {
			$html .= '<div class="rgzb-confirm-action"><p class="rgzb-confirm-note" style="margin:0 0 6px">Your Proforma Invoice is being prepared and will appear here shortly.</p></div>';
		}
		if ( $email ) {
			$html .= '<p class="rgzb-confirm-note">A copy has been sent to ' . esc_html( $email ) . '</p>';
		}
	} elseif ( 'quote_requested' === $status ) {
		// Quote-only flow: nothing was paid; the Zoho Quote is the deliverable.
		$html .= '<div class="rgzb-confirm-icon"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg></div>';
		$html .= '<h1 class="rgzb-confirm-title">Thank you, ' . esc_html( $display_name ) . '</h1>';
		$html .= '<p class="rgzb-confirm-subtitle">Your quotation request is received. No payment has been taken.</p>';

		$html .= '<div class="rgzb-confirm-badges">';
		$html .= '<span class="rgzb-badge rgzb-badge--received">Request received</span>';
		$html .= '<span class="rgzb-badge rgzb-badge--paid">Quotation ' . ( $number ? 'ready' : 'in progress' ) . '</span>';
		$html .= '</div>';

		$html .= '<div class="rgzb-confirm-details">';
		$html .= '<div class="rgzb-detail"><span class="rgzb-detail-label">Request reference</span><span class="rgzb-detail-value">#' . esc_html( $order_id ) . '</span></div>';
		if ( $product ) {
			$html .= '<div class="rgzb-detail"><span class="rgzb-detail-label">Product</span><span class="rgzb-detail-value">' . esc_html( wp_trim_words( $product, 8 ) ) . '</span></div>';
		}
		if ( $number ) {
			$html .= '<div class="rgzb-detail"><span class="rgzb-detail-label">Quotation</span><span class="rgzb-detail-value">' . esc_html( $number ) . '</span></div>';
		}
		$html .= '</div>';

		if ( $pdf ) {
			$html .= '<div class="rgzb-confirm-action"><a class="rgzb-download-btn" href="' . esc_url( $pdf ) . '" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg>Download your quotation</a></div>';
		} else {
			$html .= '<div class="rgzb-confirm-action"><p class="rgzb-confirm-note" style="margin:0 0 6px">Your quotation is being prepared and will appear here shortly.</p></div>';
		}
		$html .= '<p class="rgzb-confirm-note">Our team will confirm stock, final price and delivery with you before any payment.' . ( $email ? ' A copy has been sent to ' . esc_html( $email ) . '.' : '' ) . '</p>';
	} else {
		// Awaiting payment / other status
		$html .= '<div class="rgzb-confirm-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.1" y2="16"/></svg></div>';
		$html .= '<h1 class="rgzb-confirm-title">Order received</h1>';
		$html .= '<p class="rgzb-confirm-subtitle">We are waiting for your payment to confirm this order.</p>';
		$html .= '<div class="rgzb-confirm-details">';
		$html .= '<div class="rgzb-detail"><span class="rgzb-detail-label">Order reference</span><span class="rgzb-detail-value">#' . esc_html( $order_id ) . '</span></div>';
		if ( $product ) {
			$html .= '<div class="rgzb-detail"><span class="rgzb-detail-label">Product</span><span class="rgzb-detail-value">' . esc_html( wp_trim_words( $product, 8 ) ) . '</span></div>';
		}
		$html .= '</div>';
		$html .= '<p class="rgzb-confirm-note">Once payment is verified, this page will update automatically.</p>';
	}

	$html .= '</div></div>';
	return $css . $html;
}
add_shortcode( 'rgzb_confirm', 'rgzb_confirm_shortcode' );