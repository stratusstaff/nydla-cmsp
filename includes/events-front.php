<?php
/**
 * Events front helpers — split lists + AJAX page panels.
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Partition event items into upcoming (incl. undated) and past.
 *
 * @param array $items Item payloads.
 * @return array{upcoming:array,past:array}
 */
function nydla_cmsp_partition_events( array $items ) {
	$now      = ( new DateTimeImmutable( 'now', wp_timezone() ) )->getTimestamp();
	$upcoming = array();
	$past     = array();
	$undated  = array();

	foreach ( $items as $item ) {
		$ts = isset( $item['timestamp'] ) ? (int) $item['timestamp'] : 0;
		if ( $ts <= 0 ) {
			$undated[] = $item;
			continue;
		}
		if ( $ts >= $now ) {
			$upcoming[] = $item;
		} else {
			$past[] = $item;
		}
	}

	usort(
		$upcoming,
		static function ( $a, $b ) {
			return ( (int) $a['timestamp'] ) <=> ( (int) $b['timestamp'] );
		}
	);
	usort(
		$past,
		static function ( $a, $b ) {
			return ( (int) $b['timestamp'] ) <=> ( (int) $a['timestamp'] );
		}
	);

	return array(
		'upcoming' => array_merge( $upcoming, $undated ),
		'past'     => $past,
	);
}

/**
 * Render one events section panel (top pager + list + bottom pager).
 *
 * @param string $section  upcoming|past.
 * @param array  $pager    Result of nydla_cmsp_paginate().
 * @param array  $siblings Sibling page map.
 * @param string $empty    Empty list message.
 */
function nydla_cmsp_render_events_panel( $section, array $pager, array $siblings, $empty ) {
	$section = sanitize_key( $section );
	$is_up   = ( 'upcoming' === $section );
	$param   = $is_up ? 'nydla_up' : 'nydla_past';
	$frag    = $is_up ? 'nydla-cmsp-upcoming' : 'nydla-cmsp-past';
	$label   = $is_up
		? __( 'Upcoming events pagination', 'nydla-cmsp' )
		: __( 'Past events pagination', 'nydla-cmsp' );

	$pagination = array(
		'param'    => $param,
		'page'     => $pager['page'],
		'pages'    => $pager['pages'],
		'total'    => $pager['total'],
		'siblings' => $siblings,
		'fragment' => $frag,
		'label'    => $label,
	);

	echo '<div class="nydla-cmsp__events-panel" data-nydla-panel="' . esc_attr( $section ) . '">';
	nydla_cmsp_render_pagination( array_merge( $pagination, array( 'position' => 'top' ) ) );
	nydla_cmsp_render_event_list( $pager['items'], $empty );
	nydla_cmsp_render_pagination( array_merge( $pagination, array( 'position' => 'bottom' ) ) );
	echo '</div>';
}

/**
 * Build HTML for one section at a given page pair.
 *
 * @param string $section upcoming|past.
 * @param int    $up_page Upcoming page.
 * @param int    $past_page Past page.
 * @return string
 */
function nydla_cmsp_get_events_panel_html( $section, $up_page, $past_page ) {
	$posts = nydla_cmsp_get_items( 'events' );
	$items = array_map( 'nydla_cmsp_item_data', $posts );
	$parts = nydla_cmsp_partition_events( $items );
	$per   = nydla_cmsp_per_page( 'events' );

	$up_pager   = nydla_cmsp_paginate( $parts['upcoming'], $up_page, $per );
	$past_pager = nydla_cmsp_paginate( $parts['past'], $past_page, $per );
	$siblings   = array(
		'nydla_up'   => $up_pager['page'],
		'nydla_past' => $past_pager['page'],
	);

	ob_start();
	if ( 'upcoming' === $section ) {
		nydla_cmsp_render_events_panel(
			'upcoming',
			$up_pager,
			$siblings,
			__( 'No upcoming events right now.', 'nydla-cmsp' )
		);
	} else {
		nydla_cmsp_render_events_panel(
			'past',
			$past_pager,
			$siblings,
			__( 'No past events yet.', 'nydla-cmsp' )
		);
	}
	return (string) ob_get_clean();
}

/**
 * AJAX: return one events section panel without a full page load.
 */
function nydla_cmsp_ajax_events_page() {
	check_ajax_referer( 'nydla_cmsp_events', 'nonce' );

	$section   = sanitize_key( isset( $_REQUEST['section'] ) ? wp_unslash( $_REQUEST['section'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$up_page   = max( 1, (int) ( isset( $_REQUEST['nydla_up'] ) ? wp_unslash( $_REQUEST['nydla_up'] ) : 1 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$past_page = max( 1, (int) ( isset( $_REQUEST['nydla_past'] ) ? wp_unslash( $_REQUEST['nydla_past'] ) : 1 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	if ( ! in_array( $section, array( 'upcoming', 'past' ), true ) ) {
		wp_send_json_error( array( 'message' => 'Invalid section' ), 400 );
	}

	$html = nydla_cmsp_get_events_panel_html( $section, $up_page, $past_page );

	$url_args = array();
	if ( $up_page > 1 ) {
		$url_args['nydla_up'] = $up_page;
	}
	if ( $past_page > 1 ) {
		$url_args['nydla_past'] = $past_page;
	}

	$base = wp_get_referer();
	if ( ! $base ) {
		$base = home_url( '/' );
	}
	$base = remove_query_arg( array( 'nydla_up', 'nydla_past' ), $base );
	$url  = $url_args ? add_query_arg( $url_args, $base ) : $base;
	$frag = ( 'upcoming' === $section ) ? 'nydla-cmsp-upcoming' : 'nydla-cmsp-past';
	$url .= '#' . $frag;

	wp_send_json_success(
		array(
			'html'    => $html,
			'url'     => $url,
			'section' => $section,
		)
	);
}
add_action( 'wp_ajax_nydla_cmsp_events_page', 'nydla_cmsp_ajax_events_page' );
add_action( 'wp_ajax_nopriv_nydla_cmsp_events_page', 'nydla_cmsp_ajax_events_page' );
