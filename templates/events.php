<?php
/**
 * Event banners — Upcoming vs Past (separate pagination).
 *
 * @package Nydla_Cmsp
 * @var array $items
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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

// Undated stay with Upcoming until they get a calendar date.
$upcoming_all = array_merge( $upcoming, $undated );
$per_page     = nydla_cmsp_per_page( 'events' );

$up_param   = 'nydla_up';
$past_param = 'nydla_past';
$up_page    = nydla_cmsp_request_page( $up_param );
$past_page  = nydla_cmsp_request_page( $past_param );

$up_pager   = nydla_cmsp_paginate( $upcoming_all, $up_page, $per_page );
$past_pager = nydla_cmsp_paginate( $past, $past_page, $per_page );

$siblings = array(
	$up_param   => $up_pager['page'],
	$past_param => $past_pager['page'],
);
?>
<div class="nydla-cmsp nydla-cmsp--events" data-nydla-cmsp="events">
	<?php if ( empty( $items ) ) : ?>
		<p class="nydla-cmsp__empty"><?php esc_html_e( 'No active events yet. Add banners in WP Admin → NYDLA CMSP → Events.', 'nydla-cmsp' ); ?></p>
	<?php else : ?>
		<section class="nydla-cmsp__events-section nydla-cmsp__events-section--upcoming" aria-labelledby="nydla-cmsp-upcoming">
			<h2 id="nydla-cmsp-upcoming" class="nydla-cmsp__events-heading"><?php esc_html_e( 'Upcoming Events', 'nydla-cmsp' ); ?></h2>
			<?php
			$up_pagination = array(
				'param'    => $up_param,
				'page'     => $up_pager['page'],
				'pages'    => $up_pager['pages'],
				'total'    => $up_pager['total'],
				'siblings' => $siblings,
				'fragment' => 'nydla-cmsp-upcoming',
				'label'    => __( 'Upcoming events pagination', 'nydla-cmsp' ),
			);
			nydla_cmsp_render_pagination( array_merge( $up_pagination, array( 'position' => 'top' ) ) );
			nydla_cmsp_render_event_list(
				$up_pager['items'],
				__( 'No upcoming events right now.', 'nydla-cmsp' )
			);
			nydla_cmsp_render_pagination( array_merge( $up_pagination, array( 'position' => 'bottom' ) ) );
			?>
		</section>

		<hr class="nydla-cmsp__events-divider" />

		<section class="nydla-cmsp__events-section nydla-cmsp__events-section--past" aria-labelledby="nydla-cmsp-past">
			<h2 id="nydla-cmsp-past" class="nydla-cmsp__events-heading"><?php esc_html_e( 'Past Events', 'nydla-cmsp' ); ?></h2>
			<?php
			$past_pagination = array(
				'param'    => $past_param,
				'page'     => $past_pager['page'],
				'pages'    => $past_pager['pages'],
				'total'    => $past_pager['total'],
				'siblings' => $siblings,
				'fragment' => 'nydla-cmsp-past',
				'label'    => __( 'Past events pagination', 'nydla-cmsp' ),
			);
			nydla_cmsp_render_pagination( array_merge( $past_pagination, array( 'position' => 'top' ) ) );
			nydla_cmsp_render_event_list(
				$past_pager['items'],
				__( 'No past events yet.', 'nydla-cmsp' )
			);
			nydla_cmsp_render_pagination( array_merge( $past_pagination, array( 'position' => 'bottom' ) ) );
			?>
		</section>
	<?php endif; ?>
</div>
