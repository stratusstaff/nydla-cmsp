<?php
/**
 * Sponsors display profiles (named grid/carousel collections).
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register profile CPT.
 */
function nydla_cmsp_register_sponsor_profiles() {
	register_post_type(
		'nydla_sponsor_profile',
		array(
			'labels'              => array(
				'name'          => __( 'Sponsor display profiles', 'nydla-cmsp' ),
				'singular_name' => __( 'Sponsor display profile', 'nydla-cmsp' ),
				'add_new_item'  => __( 'Add display profile', 'nydla-cmsp' ),
				'edit_item'     => __( 'Edit display profile', 'nydla-cmsp' ),
				'search_items'  => __( 'Search display profiles', 'nydla-cmsp' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'supports'            => array( 'title' ),
		)
	);
}
add_action( 'init', 'nydla_cmsp_register_sponsor_profiles' );

/**
 * Profile meta keys + defaults (empty string = inherit global default).
 *
 * @return array<string, mixed>
 */
function nydla_cmsp_sponsor_profile_meta_defaults() {
	return array(
		'_nydla_layout'           => '',
		'_nydla_limit'            => '',
		'_nydla_per_page'         => '',
		'_nydla_columns'          => '',
		'_nydla_carousel_size'    => '',
		'_nydla_carousel_speed'   => '',
		'_nydla_carousel_autoplay'=> '',
		'_nydla_carousel_visible' => '',
		'_nydla_paginate'         => '',
	);
}

/**
 * Meta box.
 */
function nydla_cmsp_sponsor_profile_meta_boxes() {
	add_meta_box(
		'nydla_cmsp_sponsor_profile',
		__( 'Display settings', 'nydla-cmsp' ),
		'nydla_cmsp_render_sponsor_profile_meta_box',
		'nydla_sponsor_profile',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'nydla_cmsp_sponsor_profile_meta_boxes' );

/**
 * Render profile meta box.
 *
 * @param WP_Post $post Post.
 */
function nydla_cmsp_render_sponsor_profile_meta_box( $post ) {
	wp_nonce_field( 'nydla_cmsp_sponsor_profile', 'nydla_cmsp_sponsor_profile_nonce' );
	$vals = array();
	foreach ( nydla_cmsp_sponsor_profile_meta_defaults() as $key => $default ) {
		$vals[ $key ] = get_post_meta( $post->ID, $key, true );
		if ( '' === $vals[ $key ] || false === $vals[ $key ] ) {
			$vals[ $key ] = $default;
		}
	}
	$slug = $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
	?>
	<p class="description">
		<?php
		printf(
			/* translators: %s: shortcode example */
			esc_html__( 'Leave fields blank to inherit Sponsors display defaults. Use: %s', 'nydla-cmsp' ),
			'<code>[NYDLA-CMSP type="sponsors" profile="' . esc_html( $slug ? $slug : 'your-profile-slug' ) . '"]</code>'
		);
		?>
	</p>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="_nydla_layout"><?php esc_html_e( 'Layout', 'nydla-cmsp' ); ?></label></th>
			<td>
				<select name="_nydla_layout" id="_nydla_layout">
					<option value="" <?php selected( $vals['_nydla_layout'], '' ); ?>><?php esc_html_e( '— inherit default —', 'nydla-cmsp' ); ?></option>
					<option value="grid" <?php selected( $vals['_nydla_layout'], 'grid' ); ?>><?php esc_html_e( 'Grid', 'nydla-cmsp' ); ?></option>
					<option value="carousel" <?php selected( $vals['_nydla_layout'], 'carousel' ); ?>><?php esc_html_e( 'Carousel', 'nydla-cmsp' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<th><label for="_nydla_limit"><?php esc_html_e( 'Logo count (0 = all)', 'nydla-cmsp' ); ?></label></th>
			<td><input type="number" min="0" max="100" class="small-text" name="_nydla_limit" id="_nydla_limit" value="<?php echo esc_attr( (string) $vals['_nydla_limit'] ); ?>" placeholder="<?php esc_attr_e( 'inherit', 'nydla-cmsp' ); ?>"></td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Grid options', 'nydla-cmsp' ); ?></th>
			<td>
				<label><?php esc_html_e( 'Per page', 'nydla-cmsp' ); ?>
					<input type="number" min="1" max="48" class="small-text" name="_nydla_per_page" value="<?php echo esc_attr( (string) $vals['_nydla_per_page'] ); ?>" placeholder="<?php esc_attr_e( 'inherit', 'nydla-cmsp' ); ?>">
				</label>
				&nbsp;
				<label><?php esc_html_e( 'Columns', 'nydla-cmsp' ); ?>
					<input type="number" min="2" max="6" class="small-text" name="_nydla_columns" value="<?php echo esc_attr( (string) $vals['_nydla_columns'] ); ?>" placeholder="<?php esc_attr_e( 'inherit', 'nydla-cmsp' ); ?>">
				</label>
				&nbsp;
				<label><?php esc_html_e( 'Paginate', 'nydla-cmsp' ); ?>
					<select name="_nydla_paginate">
						<option value="" <?php selected( $vals['_nydla_paginate'], '' ); ?>><?php esc_html_e( '— inherit / auto —', 'nydla-cmsp' ); ?></option>
						<option value="auto" <?php selected( $vals['_nydla_paginate'], 'auto' ); ?>><?php esc_html_e( 'Auto (Sponsors page)', 'nydla-cmsp' ); ?></option>
						<option value="1" <?php selected( $vals['_nydla_paginate'], '1' ); ?>><?php esc_html_e( 'Always', 'nydla-cmsp' ); ?></option>
						<option value="0" <?php selected( $vals['_nydla_paginate'], '0' ); ?>><?php esc_html_e( 'Never', 'nydla-cmsp' ); ?></option>
					</select>
				</label>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Carousel options', 'nydla-cmsp' ); ?></th>
			<td>
				<label><?php esc_html_e( 'Size', 'nydla-cmsp' ); ?>
					<select name="_nydla_carousel_size">
						<option value="" <?php selected( $vals['_nydla_carousel_size'], '' ); ?>><?php esc_html_e( '— inherit —', 'nydla-cmsp' ); ?></option>
						<option value="small" <?php selected( $vals['_nydla_carousel_size'], 'small' ); ?>><?php esc_html_e( 'Small', 'nydla-cmsp' ); ?></option>
						<option value="medium" <?php selected( $vals['_nydla_carousel_size'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'nydla-cmsp' ); ?></option>
						<option value="large" <?php selected( $vals['_nydla_carousel_size'], 'large' ); ?>><?php esc_html_e( 'Large', 'nydla-cmsp' ); ?></option>
					</select>
				</label>
				&nbsp;
				<label><?php esc_html_e( 'Speed', 'nydla-cmsp' ); ?>
					<select name="_nydla_carousel_speed">
						<option value="" <?php selected( $vals['_nydla_carousel_speed'], '' ); ?>><?php esc_html_e( '— inherit —', 'nydla-cmsp' ); ?></option>
						<option value="slow" <?php selected( $vals['_nydla_carousel_speed'], 'slow' ); ?>><?php esc_html_e( 'Slow', 'nydla-cmsp' ); ?></option>
						<option value="medium" <?php selected( $vals['_nydla_carousel_speed'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'nydla-cmsp' ); ?></option>
						<option value="fast" <?php selected( $vals['_nydla_carousel_speed'], 'fast' ); ?>><?php esc_html_e( 'Fast', 'nydla-cmsp' ); ?></option>
					</select>
				</label>
				&nbsp;
				<label><?php esc_html_e( 'Visible slots', 'nydla-cmsp' ); ?>
					<input type="number" min="2" max="10" class="small-text" name="_nydla_carousel_visible" value="<?php echo esc_attr( (string) $vals['_nydla_carousel_visible'] ); ?>" placeholder="<?php esc_attr_e( 'inherit', 'nydla-cmsp' ); ?>">
				</label>
				<p>
					<label><?php esc_html_e( 'Autoplay', 'nydla-cmsp' ); ?>
						<select name="_nydla_carousel_autoplay">
							<option value="" <?php selected( $vals['_nydla_carousel_autoplay'], '' ); ?>><?php esc_html_e( '— inherit —', 'nydla-cmsp' ); ?></option>
							<option value="1" <?php selected( $vals['_nydla_carousel_autoplay'], '1' ); ?>><?php esc_html_e( 'On', 'nydla-cmsp' ); ?></option>
							<option value="0" <?php selected( $vals['_nydla_carousel_autoplay'], '0' ); ?>><?php esc_html_e( 'Off', 'nydla-cmsp' ); ?></option>
						</select>
					</label>
				</p>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Save profile meta.
 *
 * @param int $post_id Post ID.
 */
function nydla_cmsp_save_sponsor_profile_meta( $post_id ) {
	if ( ! isset( $_POST['nydla_cmsp_sponsor_profile_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nydla_cmsp_sponsor_profile_nonce'] ) ), 'nydla_cmsp_sponsor_profile' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( 'nydla_sponsor_profile' !== get_post_type( $post_id ) ) {
		return;
	}

	$map = array(
		'_nydla_layout'            => 'key',
		'_nydla_limit'             => 'int_or_blank',
		'_nydla_per_page'          => 'int_or_blank',
		'_nydla_columns'           => 'int_or_blank',
		'_nydla_carousel_size'     => 'key',
		'_nydla_carousel_speed'    => 'key',
		'_nydla_carousel_autoplay' => 'key',
		'_nydla_carousel_visible'  => 'int_or_blank',
		'_nydla_paginate'          => 'key',
	);

	foreach ( $map as $key => $kind ) {
		$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( 'int_or_blank' === $kind ) {
			if ( '' === $raw || null === $raw ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, (string) max( 0, (int) $raw ) );
			}
			continue;
		}
		$val = sanitize_key( (string) $raw );
		if ( '' === $val ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $val );
		}
	}
}
add_action( 'save_post_nydla_sponsor_profile', 'nydla_cmsp_save_sponsor_profile_meta' );

/**
 * Load profile config by slug.
 *
 * @param string $slug Profile post_name.
 * @return array<string, mixed>|null
 */
function nydla_cmsp_get_sponsor_profile_by_slug( $slug ) {
	$slug = sanitize_title( $slug );
	if ( ! $slug ) {
		return null;
	}
	$posts = get_posts(
		array(
			'name'             => $slug,
			'post_type'        => 'nydla_sponsor_profile',
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);
	if ( empty( $posts ) ) {
		return null;
	}
	return nydla_cmsp_sponsor_profile_to_config( $posts[0] );
}

/**
 * Map profile post → display config keys (only set values).
 *
 * @param WP_Post $post Profile post.
 * @return array<string, mixed>
 */
function nydla_cmsp_sponsor_profile_to_config( $post ) {
	$config = array();
	$layout = (string) get_post_meta( $post->ID, '_nydla_layout', true );
	if ( in_array( $layout, array( 'grid', 'carousel' ), true ) ) {
		$config['layout'] = $layout;
	}
	$limit = get_post_meta( $post->ID, '_nydla_limit', true );
	if ( '' !== $limit && false !== $limit ) {
		$config['limit'] = (int) $limit;
	}
	$per_page = get_post_meta( $post->ID, '_nydla_per_page', true );
	if ( '' !== $per_page && false !== $per_page ) {
		$config['per_page'] = (int) $per_page;
	}
	$columns = get_post_meta( $post->ID, '_nydla_columns', true );
	if ( '' !== $columns && false !== $columns ) {
		$config['columns'] = (int) $columns;
	}
	$size = (string) get_post_meta( $post->ID, '_nydla_carousel_size', true );
	if ( in_array( $size, array( 'small', 'medium', 'large' ), true ) ) {
		$config['size'] = $size;
	}
	$speed = (string) get_post_meta( $post->ID, '_nydla_carousel_speed', true );
	if ( in_array( $speed, array( 'slow', 'medium', 'fast' ), true ) ) {
		$config['speed'] = $speed;
	}
	$autoplay = get_post_meta( $post->ID, '_nydla_carousel_autoplay', true );
	if ( '0' === (string) $autoplay || '1' === (string) $autoplay ) {
		$config['autoplay'] = (int) $autoplay;
	}
	$visible = get_post_meta( $post->ID, '_nydla_carousel_visible', true );
	if ( '' !== $visible && false !== $visible ) {
		$config['visible'] = (int) $visible;
	}
	$paginate = (string) get_post_meta( $post->ID, '_nydla_paginate', true );
	if ( in_array( $paginate, array( 'auto', '0', '1' ), true ) ) {
		$config['paginate'] = $paginate;
	}
	return $config;
}

/**
 * Admin list column: shortcode.
 *
 * @param array $cols Columns.
 * @return array
 */
function nydla_cmsp_sponsor_profile_columns( $cols ) {
	$new = array();
	foreach ( $cols as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['nydla_shortcode'] = __( 'Shortcode', 'nydla-cmsp' );
			$new['nydla_layout']    = __( 'Layout', 'nydla-cmsp' );
		}
	}
	return $new;
}
add_filter( 'manage_nydla_sponsor_profile_posts_columns', 'nydla_cmsp_sponsor_profile_columns' );

/**
 * Admin list column content.
 *
 * @param string $col Column.
 * @param int    $post_id Post ID.
 */
function nydla_cmsp_sponsor_profile_column_content( $col, $post_id ) {
	if ( 'nydla_shortcode' === $col ) {
		$slug = get_post_field( 'post_name', $post_id );
		if ( $slug ) {
			echo '<code>[NYDLA-CMSP type="sponsors" profile="' . esc_html( $slug ) . '"]</code>';
		}
		return;
	}
	if ( 'nydla_layout' === $col ) {
		$layout = (string) get_post_meta( $post_id, '_nydla_layout', true );
		echo esc_html( $layout ? $layout : __( 'inherit', 'nydla-cmsp' ) );
	}
}
add_action( 'manage_nydla_sponsor_profile_posts_custom_column', 'nydla_cmsp_sponsor_profile_column_content', 10, 2 );
