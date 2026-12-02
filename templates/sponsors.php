<?php
/**
 * Sponsors logo gallery — grid (optional pagination) or carousel.
 *
 * @package Nydla_Cmsp
 * @var array      $items
 * @var string     $layout
 * @var bool       $paginate
 * @var array|null $display
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $paginate ) ) {
	$paginate = true;
}
if ( ! isset( $display ) || ! is_array( $display ) ) {
	$display = nydla_cmsp_resolve_sponsors_display( array() );
}

$layout  = isset( $layout ) ? sanitize_key( $layout ) : 'grid';
$columns = isset( $display['columns'] ) ? (int) $display['columns'] : 4;
$size    = isset( $display['size'] ) ? sanitize_key( $display['size'] ) : 'medium';
$classes = array(
	'nydla-cmsp',
	'nydla-cmsp--sponsors',
	'nydla-cmsp--' . $layout,
);
if ( 'carousel' === $layout ) {
	$classes[] = 'nydla-cmsp--size-' . $size;
}
?>
<div
	class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
	data-nydla-cmsp="sponsors"
	data-nydla-layout="<?php echo esc_attr( $layout ); ?>"
	<?php if ( 'grid' === $layout ) : ?>
		style="--nydla-cmsp-cols: <?php echo esc_attr( (string) max( 2, min( 6, $columns ) ) ); ?>"
	<?php endif; ?>
	<?php if ( 'carousel' === $layout ) : ?>
		data-nydla-speed="<?php echo esc_attr( (string) (int) $display['speed_ms'] ); ?>"
		data-nydla-autoplay="<?php echo esc_attr( ! empty( $display['autoplay'] ) ? '1' : '0' ); ?>"
		data-nydla-visible="<?php echo esc_attr( (string) (int) $display['visible'] ); ?>"
	<?php endif; ?>
>
	<?php if ( empty( $items ) ) : ?>
		<p class="nydla-cmsp__empty"><?php esc_html_e( 'No active sponsors yet. Add logos in WP Admin → NYDLA CMSP → Sponsors.', 'nydla-cmsp' ); ?></p>
	<?php elseif ( 'carousel' === $layout ) : ?>
		<?php nydla_cmsp_render_sponsor_carousel( $items, $display ); ?>
	<?php elseif ( $paginate ) : ?>
		<?php
		$page     = nydla_cmsp_request_page( 'nydla_sp' );
		$per_page = isset( $display['per_page'] ) ? (int) $display['per_page'] : nydla_cmsp_per_page( 'sponsors' );
		$pager    = nydla_cmsp_paginate( $items, $page, $per_page );
		nydla_cmsp_render_sponsors_panel( $pager );
		?>
	<?php else : ?>
		<?php nydla_cmsp_render_sponsor_list( $items ); ?>
	<?php endif; ?>
</div>
