<?php
/**
 * Sponsors front helpers — grid (paged) + carousel + AJAX panel.
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build inner logo markup for one sponsor item.
 *
 * @param array $item Item payload.
 * @return string HTML (escaped).
 */
function nydla_cmsp_sponsor_logo_inner( array $item ) {
	if ( ! empty( $item['image'] ) ) {
		return sprintf(
			'<img src="%s" alt="%s" loading="lazy" decoding="async">',
			esc_url( $item['image'] ),
			esc_attr( $item['title'] )
		);
	}
	return '<span class="nydla-cmsp__logo-fallback">' . esc_html( $item['title'] ) . '</span>';
}

/**
 * Render one sponsor logo list item.
 *
 * @param array $item Item payload.
 */
function nydla_cmsp_render_sponsor_logo_item( array $item ) {
	$href  = ! empty( $item['url'] ) ? $item['url'] : ( $item['page_url'] ?? '' );
	$inner = nydla_cmsp_sponsor_logo_inner( $item );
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
		nydla_cmsp_render_sponsor_logo_item( $item );
	}
	echo '</ul>';
}

/**
 * Render sponsors logo carousel.
 *
 * @param array $items   Item payloads.
 * @param array $display Resolved display config.
 */
function nydla_cmsp_render_sponsor_carousel( array $items, array $display = array() ) {
	if ( empty( $items ) ) {
		echo '<p class="nydla-cmsp__empty">' . esc_html__( 'No active sponsors yet. Add logos in WP Admin → NYDLA CMSP → Sponsors.', 'nydla-cmsp' ) . '</p>';
		return;
	}
	$visible = isset( $display['visible'] ) ? max( 2, min( 10, (int) $display['visible'] ) ) : 5;
	?>
	<div class="nydla-cmsp__carousel" data-nydla-carousel style="--nydla-cmsp-visible: <?php echo esc_attr( (string) $visible ); ?>">
		<button type="button" class="nydla-cmsp__carousel-btn nydla-cmsp__carousel-btn--prev" data-nydla-carousel-prev aria-label="<?php esc_attr_e( 'Previous sponsors', 'nydla-cmsp' ); ?>">‹</button>
		<div class="nydla-cmsp__carousel-viewport">
			<ul class="nydla-cmsp__carousel-track" data-nydla-carousel-track>
				<?php foreach ( $items as $item ) : ?>
					<?php nydla_cmsp_render_sponsor_logo_item( $item ); ?>
				<?php endforeach; ?>
			</ul>
		</div>
		<button type="button" class="nydla-cmsp__carousel-btn nydla-cmsp__carousel-btn--next" data-nydla-carousel-next aria-label="<?php esc_attr_e( 'Next sponsors', 'nydla-cmsp' ); ?>">›</button>
	</div>
	<?php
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
	$posts    = nydla_cmsp_get_items( 'sponsors' );
	$items    = array_map( 'nydla_cmsp_item_data', $posts );
	$settings = nydla_cmsp_get_sponsors_settings();
	$per_page = isset( $settings['grid_per_page'] ) ? (int) $settings['grid_per_page'] : nydla_cmsp_per_page( 'sponsors' );
	$pager    = nydla_cmsp_paginate( $items, $page, $per_page );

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
