<?php
/**
 * Sponsors front helpers — paged logo gallery + AJAX panel.
 *
 * Homepage partner carousel is Customizer-only and is not paginated here.
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the sponsors logo list for one page of items.
 *
 * @param array $items Item payloads.
 */
function nydla_cmsp_render_sponsor_list( array $items ) {
	if ( empty( $items ) ) {
		echo '<p class="nydla-cmsp__empty">' . esc_html__( 'No active sponsors yet. Add logos in WP Admin → NYDLA CMSP → Sponsors.', 'nydla-cmsp' ) . '</p>';
		return;
	}
	echo '<ul class="nydla-cmsp__logo-grid">';
	foreach ( $items as $item ) {
		$href  = ! empty( $item['url'] ) ? $item['url'] : ( $item['page_url'] ?? '' );
		$inner = '';
		if ( ! empty( $item['image'] ) ) {
			$inner = sprintf(
				'<img src="%s" alt="%s" loading="lazy" decoding="async">',
				esc_url( $item['image'] ),
				esc_attr( $item['title'] )
			);
		} else {
			$inner = '<span class="nydla-cmsp__logo-fallback">' . esc_html( $item['title'] ) . '</span>';
		}
		echo '<li class="nydla-cmsp__logo">';
		if ( $href ) {
			printf(
				'<a href="%s" rel="noopener noreferrer" target="_blank">%s</a>',
				esc_url( $href ),
				$inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			);
		} else {
			echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</li>';
	}
	echo '</ul>';
}

/**
 * Render sponsors panel: top pager + logos + bottom pager.
 *
 * @param array $pager Result of nydla_cmsp_paginate().
 */
function nydla_cmsp_render_sponsors_panel( array $pager ) {
	$pagination = array(
		'param'    => 'nydla_sp',
		'page'     => $pager['page'],
		'pages'    => $pager['pages'],
		'total'    => $pager['total'],
		'siblings' => array( 'nydla_sp' => $pager['page'] ),
		'fragment' => 'nydla-cmsp-sponsors',
		'label'    => __( 'Sponsors pagination', 'nydla-cmsp' ),
	);

	echo '<div class="nydla-cmsp__sponsors-panel" data-nydla-panel="sponsors" id="nydla-cmsp-sponsors">';
	nydla_cmsp_render_pagination( array_merge( $pagination, array( 'position' => 'top' ) ) );
	nydla_cmsp_render_sponsor_list( $pager['items'] );
	nydla_cmsp_render_pagination( array_merge( $pagination, array( 'position' => 'bottom' ) ) );
	echo '</div>';
}

/**
 * Build HTML for the sponsors gallery at a page number.
 *
 * @param int $page Page number.
 * @return string
 */
function nydla_cmsp_get_sponsors_panel_html( $page ) {
	$posts = nydla_cmsp_get_items( 'sponsors' );
	$items = array_map( 'nydla_cmsp_item_data', $posts );
	$pager = nydla_cmsp_paginate( $items, $page, nydla_cmsp_per_page( 'sponsors' ) );

	ob_start();
	nydla_cmsp_render_sponsors_panel( $pager );
	return (string) ob_get_clean();
}

/**
 * AJAX: return sponsors gallery panel without a full page load.
 */
function nydla_cmsp_ajax_sponsors_page() {
	check_ajax_referer( 'nydla_cmsp_sponsors', 'nonce' );

	$page = max( 1, (int) ( isset( $_REQUEST['nydla_sp'] ) ? wp_unslash( $_REQUEST['nydla_sp'] ) : 1 ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$html = nydla_cmsp_get_sponsors_panel_html( $page );

	$base = wp_get_referer();
	if ( ! $base ) {
		$base = home_url( '/sponsors/' );
	}
	$base = remove_query_arg( array( 'nydla_sp' ), $base );
	$url  = ( $page > 1 ) ? add_query_arg( 'nydla_sp', $page, $base ) : $base;
	$url .= '#nydla-cmsp-sponsors';

	wp_send_json_success(
		array(
			'html' => $html,
			'url'  => $url,
		)
	);
}
add_action( 'wp_ajax_nydla_cmsp_sponsors_page', 'nydla_cmsp_ajax_sponsors_page' );
add_action( 'wp_ajax_nopriv_nydla_cmsp_sponsors_page', 'nydla_cmsp_ajax_sponsors_page' );
