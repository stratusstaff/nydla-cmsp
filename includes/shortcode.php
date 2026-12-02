<?php
/**
 * [NYDLA-CMSP] shortcode.
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode callback.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function nydla_cmsp_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'type'     => 'sponsors',
			'layout'   => '',
			'profile'  => '',
			'category' => '',
			'limit'    => '',
			'per_page' => '',
			'columns'  => '',
			'size'     => '',
			'speed'    => '',
			'autoplay' => '',
			'visible'  => '',
			'paginate' => '',
		),
		$atts,
		'NYDLA-CMSP'
	);

	$type = sanitize_key( $atts['type'] );
	if ( 'partners' === $type ) {
		$type = 'sponsors';
	}
	if ( ! in_array( $type, array( 'sponsors', 'events', 'podcasts' ), true ) ) {
		return '';
	}

	$display = null;
	if ( 'sponsors' === $type ) {
		$display = nydla_cmsp_resolve_sponsors_display( $atts );
	}

	$args = array();
	$limit = 0;
	if ( is_array( $display ) ) {
		$limit = (int) $display['limit'];
	} elseif ( '' !== $atts['limit'] && (int) $atts['limit'] > 0 ) {
		$limit = (int) $atts['limit'];
	}
	if ( $limit > 0 ) {
		$args['posts_per_page'] = $limit;
	}
	if ( $atts['category'] ) {
		$args['category'] = sanitize_title( $atts['category'] );
	}

	// URL filter stub for podcasts: ?cat=authors
	if ( 'podcasts' === $type && empty( $atts['category'] ) && isset( $_GET['cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args['category'] = sanitize_title( wp_unslash( $_GET['cat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	$posts = nydla_cmsp_get_items( $type, $args );
	$items = array_map( 'nydla_cmsp_item_data', $posts );

	if ( is_array( $display ) ) {
		$layout   = $display['layout'];
		$paginate = nydla_cmsp_sponsors_should_paginate( $display );
	} else {
		$layout = sanitize_key( $atts['layout'] );
		if ( ! $layout ) {
			$layout = $type;
		}
		$paginate = false;
	}

	ob_start();
	$template = NYDLA_CMSP_DIR . 'templates/' . $type . '.php';
	if ( file_exists( $template ) ) {
		include $template;
	}
	return (string) ob_get_clean();
}
add_shortcode( 'NYDLA-CMSP', 'nydla_cmsp_shortcode' );
