<?php
/**
 * Shared list pagination helpers (events first; reusable for other galleries later).
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default items per page for a gallery type.
 *
 * @param string $type events|sponsors|podcasts.
 * @return int
 */
function nydla_cmsp_per_page( $type = 'events' ) {
	$type = sanitize_key( $type );
	$defaults = array(
		'events'   => 6,
		'sponsors' => 8,
		'podcasts' => 12,
	);
	$default = isset( $defaults[ $type ] ) ? (int) $defaults[ $type ] : 6;
	if ( 'sponsors' === $type && function_exists( 'nydla_cmsp_get_sponsors_settings' ) ) {
		$settings = nydla_cmsp_get_sponsors_settings();
		if ( ! empty( $settings['grid_per_page'] ) ) {
			$default = (int) $settings['grid_per_page'];
		}
	}
	/**
	 * Filter CMSP gallery page size.
	 *
	 * @param int    $per_page Items per page.
	 * @param string $type     Gallery type.
	 */
	return (int) apply_filters( 'nydla_cmsp_per_page', $default, $type );
}

/**
 * Read a 1-based page number from the request.
 *
 * @param string $param Query arg name.
 * @return int
 */
function nydla_cmsp_request_page( $param ) {
	if ( ! isset( $_GET[ $param ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 1;
	}
	return max( 1, (int) wp_unslash( $_GET[ $param ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Slice a list into a page.
 *
 * @param array $items    Full list.
 * @param int   $page     Requested page (1-based).
 * @param int   $per_page Page size.
 * @return array{items:array,page:int,pages:int,total:int,per_page:int}
 */
function nydla_cmsp_paginate( array $items, $page, $per_page = 6 ) {
	$per_page = max( 1, (int) $per_page );
	$total    = count( $items );
	$pages    = max( 1, (int) ceil( $total / $per_page ) );
	$page     = max( 1, min( (int) $page, $pages ) );
	$offset   = ( $page - 1 ) * $per_page;

	return array(
		'items'    => array_slice( $items, $offset, $per_page ),
		'page'     => $page,
		'pages'    => $pages,
		'total'    => $total,
		'per_page' => $per_page,
	);
}

/**
 * Build a front-end URL for a gallery page param, preserving sibling params.
 *
 * @param string $param     Query arg to set (e.g. nydla_up).
 * @param int    $page      Target page.
 * @param array  $siblings  Other query args to preserve (param => current page).
 * @param string $fragment  Optional hash without #.
 * @return string
 */
function nydla_cmsp_paged_url( $param, $page, array $siblings = array(), $fragment = '' ) {
	$drop = array_keys( $siblings );
	$drop[] = $param;
	$url    = remove_query_arg( $drop );

	foreach ( $siblings as $sib_param => $sib_page ) {
		if ( $sib_param === $param ) {
			continue;
		}
		$sib_page = (int) $sib_page;
		if ( $sib_page > 1 ) {
			$url = add_query_arg( $sib_param, $sib_page, $url );
		}
	}

	$page = (int) $page;
	if ( $page > 1 ) {
		$url = add_query_arg( $param, $page, $url );
	}

	if ( $fragment ) {
		$url .= '#' . ltrim( $fragment, '#' );
	}

	return $url;
}

/**
 * Render Prev / numbers / Next pagination.
 *
 * @param array $args {
 *   @type string $param     Query arg.
 *   @type int    $page      Current page.
 *   @type int    $pages     Total pages.
 *   @type int    $total     Total items.
 *   @type array  $siblings  Sibling page params to preserve.
 *   @type string $fragment  Hash target.
 *   @type string $label     Aria label.
 *   @type string $position  Optional top|bottom class modifier.
 * }
 */
function nydla_cmsp_render_pagination( array $args ) {
	$param    = isset( $args['param'] ) ? (string) $args['param'] : '';
	$page     = isset( $args['page'] ) ? (int) $args['page'] : 1;
	$pages    = isset( $args['pages'] ) ? (int) $args['pages'] : 1;
	$total    = isset( $args['total'] ) ? (int) $args['total'] : 0;
	$siblings = isset( $args['siblings'] ) && is_array( $args['siblings'] ) ? $args['siblings'] : array();
	$fragment = isset( $args['fragment'] ) ? (string) $args['fragment'] : '';
	$label    = isset( $args['label'] ) ? (string) $args['label'] : __( 'Pagination', 'nydla-cmsp' );
	$position = isset( $args['position'] ) ? sanitize_key( (string) $args['position'] ) : '';

	if ( $pages <= 1 || $total <= 0 || '' === $param ) {
		return;
	}

	$window = array();
	for ( $i = 1; $i <= $pages; $i++ ) {
		if ( 1 === $i || $pages === $i || abs( $i - $page ) <= 1 ) {
			$window[] = $i;
		}
	}
	$window = array_values( array_unique( $window ) );
	sort( $window, SORT_NUMERIC );

	$nav_class = 'nydla-cmsp__pagination';
	if ( in_array( $position, array( 'top', 'bottom' ), true ) ) {
		$nav_class .= ' nydla-cmsp__pagination--' . $position;
		$label     .= ' (' . $position . ')';
	}
	?>
	<nav class="<?php echo esc_attr( $nav_class ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
		<?php if ( $page > 1 ) : ?>
			<a class="nydla-cmsp__page-link nydla-cmsp__page-link--prev" href="<?php echo esc_url( nydla_cmsp_paged_url( $param, $page - 1, $siblings, $fragment ) ); ?>">
				<?php esc_html_e( 'Previous', 'nydla-cmsp' ); ?>
			</a>
		<?php else : ?>
			<span class="nydla-cmsp__page-link nydla-cmsp__page-link--prev is-disabled" aria-disabled="true"><?php esc_html_e( 'Previous', 'nydla-cmsp' ); ?></span>
		<?php endif; ?>

		<ul class="nydla-cmsp__page-list">
			<?php
			$prev_n = 0;
			foreach ( $window as $n ) {
				if ( $prev_n && $n > $prev_n + 1 ) {
					echo '<li class="nydla-cmsp__page-ellipsis" aria-hidden="true"><span>…</span></li>';
				}
				if ( $n === $page ) {
					printf(
						'<li><span class="nydla-cmsp__page-link is-current" aria-current="page">%d</span></li>',
						(int) $n
					);
				} else {
					printf(
						'<li><a class="nydla-cmsp__page-link" href="%s">%d</a></li>',
						esc_url( nydla_cmsp_paged_url( $param, $n, $siblings, $fragment ) ),
						(int) $n
					);
				}
				$prev_n = $n;
			}
			?>
		</ul>

		<?php if ( $page < $pages ) : ?>
			<a class="nydla-cmsp__page-link nydla-cmsp__page-link--next" href="<?php echo esc_url( nydla_cmsp_paged_url( $param, $page + 1, $siblings, $fragment ) ); ?>">
				<?php esc_html_e( 'Next', 'nydla-cmsp' ); ?>
			</a>
		<?php else : ?>
			<span class="nydla-cmsp__page-link nydla-cmsp__page-link--next is-disabled" aria-disabled="true"><?php esc_html_e( 'Next', 'nydla-cmsp' ); ?></span>
		<?php endif; ?>

		<p class="nydla-cmsp__page-status">
			<?php
			printf(
				/* translators: 1: current page, 2: total pages, 3: total items */
				esc_html__( 'Page %1$d of %2$d · %3$d items', 'nydla-cmsp' ),
				(int) $page,
				(int) $pages,
				(int) $total
			);
			?>
		</p>
	</nav>
	<?php
}
