<?php
/**
 * VIPUL Pipes moved to its own website (separate domain + "VIPUL Pipes" theme).
 *
 * This theme no longer ships the VIPUL Pipes page, sections or assets. The only
 * thing kept is an optional 301 redirect so the old /vipul-pipes/ URL (already
 * indexed and shared) lands on the new site instead of a blank page.
 *
 * Set the URL under Appearance → Customize → Raghushree Company & Contact →
 * "VIPUL Pipes website URL". Leave empty for no redirect.
 *
 * @package Raghushree
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Configured VIPUL Pipes website URL (empty when not set).
 *
 * @return string
 */
function raghushree_get_vipul_site_url() {
	$url = trim( (string) get_theme_mod( 'raghushree_vipul_site_url', '' ) );
	if ( '' === $url ) {
		return '';
	}
	$url = esc_url_raw( $url );
	return ( 0 === strpos( $url, 'http://' ) || 0 === strpos( $url, 'https://' ) ) ? $url : '';
}

/**
 * Where "pipes" links on this site should go: the VIPUL Pipes website when it is
 * configured, otherwise the local pipe category (products already in this catalog).
 *
 * @param string $local_fallback Local URL used when no VIPUL site URL is configured.
 * @return string
 */
function raghushree_pipes_link( $local_fallback ) {
	$site = raghushree_get_vipul_site_url();
	return '' !== $site ? $site : (string) $local_fallback;
}

/**
 * Customizer control for the VIPUL Pipes website URL.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function raghushree_vipul_redirect_customize( $wp_customize ) {
	$wp_customize->add_setting(
		'raghushree_vipul_site_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'raghushree_vipul_site_url',
		array(
			'label'       => __( 'VIPUL Pipes website URL', 'raghushree' ),
			'description' => __( 'VIPUL Pipes now runs on its own website. Enter its address (e.g. https://vipulpipes.com): the old /vipul-pipes/ page redirects there, and the home-page pipe banner and the "Pipes & hoses" catalog link point to it. Leave empty to keep pipe links on this site.', 'raghushree' ),
			'section'     => 'raghushree_company_section',
			'type'        => 'url',
			'priority'    => 200,
		)
	);
}
add_action( 'customize_register', 'raghushree_vipul_redirect_customize', 20 );

/**
 * 301 the legacy VIPUL Pipes page to the new website when a URL is configured.
 *
 * @return void
 */
function raghushree_vipul_legacy_redirect() {
	if ( is_admin() || ! is_page( 'vipul-pipes' ) ) {
		return;
	}
	$target = raghushree_get_vipul_site_url();
	if ( '' === $target ) {
		return;
	}
	wp_redirect( $target, 301 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- external domain by design.
	exit;
}
add_action( 'template_redirect', 'raghushree_vipul_legacy_redirect' );
