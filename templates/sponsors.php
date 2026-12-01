<?php
/**
 * Sponsors logo gallery (Sponsors page). Homepage carousel is not this template.
 *
 * @package Nydla_Cmsp
 * @var array  $items
 * @var string $layout
 * @var bool   $paginate Whether to paginate (false when shortcode limit= is set).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $paginate ) ) {
	$paginate = true;
}
?>
<div class="nydla-cmsp nydla-cmsp--sponsors nydla-cmsp--<?php echo esc_attr( $layout ); ?>" data-nydla-cmsp="sponsors">
	<?php if ( empty( $items ) ) : ?>
		<p class="nydla-cmsp__empty"><?php esc_html_e( 'No active sponsors yet. Add logos in WP Admin → NYDLA CMSP → Sponsors.', 'nydla-cmsp' ); ?></p>
	<?php elseif ( $paginate ) : ?>
		<?php
		$page  = nydla_cmsp_request_page( 'nydla_sp' );
		$pager = nydla_cmsp_paginate( $items, $page, nydla_cmsp_per_page( 'sponsors' ) );
		nydla_cmsp_render_sponsors_panel( $pager );
		?>
	<?php else : ?>
		<?php nydla_cmsp_render_sponsor_list( $items ); ?>
	<?php endif; ?>
</div>
