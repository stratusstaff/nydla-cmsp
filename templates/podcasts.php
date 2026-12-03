<?php
/**
 * Podcast tiles + category filters.
 *
 * @package Nydla_Cmsp
 * @var array $items
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$terms = get_terms(
	array(
		'taxonomy'   => 'nydla_podcast_cat',
		'hide_empty' => true,
	)
);
$active_cat = isset( $_GET['cat'] ) ? sanitize_title( wp_unslash( $_GET['cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$chip_base  = remove_query_arg( array( 'cat', 'nydla_pod' ) );
$per_page   = nydla_cmsp_per_page( 'podcasts' );
if ( isset( $atts['per_page'] ) && '' !== $atts['per_page'] && (int) $atts['per_page'] > 0 ) {
	$per_page = (int) $atts['per_page'];
}
$page  = nydla_cmsp_request_page( 'nydla_pod' );
$pager = nydla_cmsp_paginate( $items, $page, $per_page );
?>
<div class="nydla-cmsp nydla-cmsp--podcasts" data-nydla-cmsp="podcasts" data-nydla-podcast-filters>
	<?php if ( $terms && ! is_wp_error( $terms ) ) : ?>
		<nav class="nydla-cmsp__chips" aria-label="<?php esc_attr_e( 'Podcast categories', 'nydla-cmsp' ); ?>">
			<a class="nydla-cmsp__chip<?php echo '' === $active_cat ? ' is-on' : ''; ?>" href="<?php echo esc_url( $chip_base ); ?>" data-nydla-cat=""><?php esc_html_e( 'All', 'nydla-cmsp' ); ?></a>
			<?php foreach ( $terms as $term ) : ?>
				<a
					class="nydla-cmsp__chip<?php echo $active_cat === $term->slug ? ' is-on' : ''; ?>"
					href="<?php echo esc_url( add_query_arg( 'cat', $term->slug, $chip_base ) ); ?>"
					data-nydla-cat="<?php echo esc_attr( $term->slug ); ?>"
				><?php echo esc_html( $term->name ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php if ( empty( $items ) ) : ?>
		<p class="nydla-cmsp__empty"><?php esc_html_e( 'No active podcasts yet. Add tiles in WP Admin → NYDLA CMSP → Podcasts.', 'nydla-cmsp' ); ?></p>
	<?php else : ?>
		<?php
		nydla_cmsp_render_pagination(
			array(
				'param'    => 'nydla_pod',
				'page'     => $pager['page'],
				'pages'    => $pager['pages'],
				'total'    => $pager['total'],
				'label'    => __( 'Podcasts pagination', 'nydla-cmsp' ),
				'position' => 'top',
			)
		);
		?>
		<ul class="nydla-cmsp__podcast-grid">
			<?php foreach ( $pager['items'] as $item ) : ?>
				<li
					class="nydla-cmsp__podcast"
					data-cats="<?php echo esc_attr( implode( ' ', $item['category_slugs'] ?? array() ) ); ?>"
				>
					<?php if ( $item['image'] ) : ?>
						<div class="nydla-cmsp__podcast-media">
							<img src="<?php echo esc_url( $item['image'] ); ?>" alt="" loading="lazy" decoding="async">
						</div>
					<?php endif; ?>
					<div class="nydla-cmsp__podcast-body">
						<h3 class="nydla-cmsp__podcast-title"><?php echo esc_html( $item['title'] ); ?></h3>
						<?php if ( ! empty( $item['categories'] ) ) : ?>
							<p class="nydla-cmsp__podcast-cats"><?php echo esc_html( implode( ' · ', $item['categories'] ) ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $item['bio'] ) ) : ?>
							<p class="nydla-cmsp__podcast-bio"><?php echo esc_html( $item['bio'] ); ?></p>
						<?php elseif ( ! empty( $item['excerpt'] ) ) : ?>
							<p class="nydla-cmsp__podcast-bio"><?php echo esc_html( $item['excerpt'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $item['url'] ) ) : ?>
							<p><a class="nydla-cmsp__btn" href="<?php echo esc_url( $item['url'] ); ?>"><?php esc_html_e( 'Watch / listen', 'nydla-cmsp' ); ?></a></p>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
		nydla_cmsp_render_pagination(
			array(
				'param'    => 'nydla_pod',
				'page'     => $pager['page'],
				'pages'    => $pager['pages'],
				'total'    => $pager['total'],
				'label'    => __( 'Podcasts pagination', 'nydla-cmsp' ),
				'position' => 'bottom',
			)
		);
		?>
	<?php endif; ?>
</div>
