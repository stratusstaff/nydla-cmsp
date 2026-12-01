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

$parts      = nydla_cmsp_partition_events( $items );
$per_page   = nydla_cmsp_per_page( 'events' );
$up_page    = nydla_cmsp_request_page( 'nydla_up' );
$past_page  = nydla_cmsp_request_page( 'nydla_past' );
$up_pager   = nydla_cmsp_paginate( $parts['upcoming'], $up_page, $per_page );
$past_pager = nydla_cmsp_paginate( $parts['past'], $past_page, $per_page );
$siblings   = array(
	'nydla_up'   => $up_pager['page'],
	'nydla_past' => $past_pager['page'],
);
?>
<div class="nydla-cmsp nydla-cmsp--events" data-nydla-cmsp="events">
	<?php if ( empty( $items ) ) : ?>
		<p class="nydla-cmsp__empty"><?php esc_html_e( 'No active events yet. Add banners in WP Admin → NYDLA CMSP → Events.', 'nydla-cmsp' ); ?></p>
	<?php else : ?>
		<section class="nydla-cmsp__events-section nydla-cmsp__events-section--upcoming" data-nydla-section="upcoming" aria-labelledby="nydla-cmsp-upcoming">
			<h2 id="nydla-cmsp-upcoming" class="nydla-cmsp__events-heading"><?php esc_html_e( 'Upcoming Events', 'nydla-cmsp' ); ?></h2>
			<?php
			nydla_cmsp_render_events_panel(
				'upcoming',
				$up_pager,
				$siblings,
				__( 'No upcoming events right now.', 'nydla-cmsp' )
			);
			?>
		</section>

		<hr class="nydla-cmsp__events-divider" />

		<section class="nydla-cmsp__events-section nydla-cmsp__events-section--past" data-nydla-section="past" aria-labelledby="nydla-cmsp-past">
			<h2 id="nydla-cmsp-past" class="nydla-cmsp__events-heading"><?php esc_html_e( 'Past Events', 'nydla-cmsp' ); ?></h2>
			<?php
			nydla_cmsp_render_events_panel(
				'past',
				$past_pager,
				$siblings,
				__( 'No past events yet.', 'nydla-cmsp' )
			);
			?>
		</section>
	<?php endif; ?>
</div>
