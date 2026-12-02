<?php
/**
 * Front + admin assets.
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front CSS/JS when shortcode may render.
 */
function nydla_cmsp_enqueue_front() {
	if ( is_admin() ) {
		return;
	}
	wp_register_style(
		'nydla-cmsp',
		NYDLA_CMSP_URI . 'assets/css/frontend.css',
		array(),
		NYDLA_CMSP_VERSION
	);
	wp_register_script(
		'nydla-cmsp',
		NYDLA_CMSP_URI . 'assets/js/frontend.js',
		array(),
		NYDLA_CMSP_VERSION,
		true
	);
	wp_localize_script(
		'nydla-cmsp',
		'nydlaCmsp',
		array(
			'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
			'eventsNonce'   => wp_create_nonce( 'nydla_cmsp_events' ),
			'sponsorsNonce' => wp_create_nonce( 'nydla_cmsp_sponsors' ),
		)
	);
	wp_enqueue_style( 'nydla-cmsp' );
	wp_enqueue_script( 'nydla-cmsp' );
}
add_action( 'wp_enqueue_scripts', 'nydla_cmsp_enqueue_front' );

/**
 * Admin CSS on CMSP screens (settings, profiles, CPT/taxonomy lists).
 *
 * @param string $hook Current admin hook.
 */
function nydla_cmsp_enqueue_admin( $hook ) {
	$on_settings = ( false !== strpos( (string) $hook, 'nydla-cmsp-sponsors-display' ) );
	$on_profiles = ( false !== strpos( (string) $hook, 'nydla-cmsp-sponsor-profiles' ) );
	$on_dash     = ( false !== strpos( (string) $hook, 'toplevel_page_nydla-cmsp' ) );

	$screen   = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$on_cpts  = $screen && in_array( $screen->post_type, array( 'nydla_sponsor', 'nydla_event', 'nydla_podcast' ), true );
	$on_tax   = $screen && 'nydla_podcast_cat' === $screen->taxonomy;

	if ( ! $on_settings && ! $on_profiles && ! $on_dash && ! $on_cpts && ! $on_tax ) {
		return;
	}
	wp_enqueue_style(
		'nydla-cmsp-admin',
		NYDLA_CMSP_URI . 'assets/css/admin.css',
		array(),
		NYDLA_CMSP_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'nydla_cmsp_enqueue_admin' );
