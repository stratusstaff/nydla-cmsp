<?php
/**
 * Sponsors display defaults (grid + carousel).
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option key for sponsors display defaults.
 *
 * @return string
 */
function nydla_cmsp_sponsors_settings_key() {
	return 'nydla_cmsp_sponsors_display';
}

/**
 * Hard-coded fallbacks.
 *
 * @return array<string, mixed>
 */
function nydla_cmsp_sponsors_settings_defaults() {
	return array(
		'default_layout'     => 'grid',
		'grid_per_page'      => 36,
		'grid_columns'       => 4,
		'carousel_size'      => 'medium',
		'carousel_speed'     => 'medium',
		'carousel_autoplay'  => 1,
		'carousel_limit'     => 12,
		'carousel_visible'   => 5,
	);
}

/**
 * Stored sponsors display settings merged with defaults.
 *
 * @return array<string, mixed>
 */
function nydla_cmsp_get_sponsors_settings() {
	$stored = get_option( nydla_cmsp_sponsors_settings_key(), array() );
	if ( ! is_array( $stored ) ) {
		$stored = array();
	}
	return array_merge( nydla_cmsp_sponsors_settings_defaults(), $stored );
}

/**
 * Sanitize settings payload.
 *
 * @param array $input Raw input.
 * @return array<string, mixed>
 */
function nydla_cmsp_sanitize_sponsors_settings( $input ) {
	$defaults = nydla_cmsp_sponsors_settings_defaults();
	if ( ! is_array( $input ) ) {
		return $defaults;
	}

	$layout = isset( $input['default_layout'] ) ? sanitize_key( $input['default_layout'] ) : 'grid';
	if ( ! in_array( $layout, array( 'grid', 'carousel' ), true ) ) {
		$layout = 'grid';
	}

	$size = isset( $input['carousel_size'] ) ? sanitize_key( $input['carousel_size'] ) : 'medium';
	if ( ! in_array( $size, array( 'small', 'medium', 'large' ), true ) ) {
		$size = 'medium';
	}

	$speed = isset( $input['carousel_speed'] ) ? sanitize_key( $input['carousel_speed'] ) : 'medium';
	if ( ! in_array( $speed, array( 'slow', 'medium', 'fast' ), true ) ) {
		$speed = 'medium';
	}

	return array(
		'default_layout'    => $layout,
		'grid_per_page'     => max( 1, min( 48, (int) ( $input['grid_per_page'] ?? $defaults['grid_per_page'] ) ) ),
		'grid_columns'      => max( 2, min( 6, (int) ( $input['grid_columns'] ?? $defaults['grid_columns'] ) ) ),
		'carousel_size'     => $size,
		'carousel_speed'    => $speed,
		'carousel_autoplay' => empty( $input['carousel_autoplay'] ) ? 0 : 1,
		'carousel_limit'    => max( 0, min( 100, (int) ( $input['carousel_limit'] ?? $defaults['carousel_limit'] ) ) ),
		'carousel_visible'  => max( 2, min( 10, (int) ( $input['carousel_visible'] ?? $defaults['carousel_visible'] ) ) ),
	);
}

/**
 * Map speed preset to milliseconds.
 *
 * @param string $speed slow|medium|fast.
 * @return int
 */
function nydla_cmsp_carousel_speed_ms( $speed ) {
	$map = array(
		'slow'   => 6000,
		'medium' => 4000,
		'fast'   => 2500,
	);
	$speed = sanitize_key( $speed );
	return isset( $map[ $speed ] ) ? (int) $map[ $speed ] : 4000;
}

/**
 * Resolve a full sponsors display config from shortcode + optional profile + defaults.
 *
 * @param array $atts Shortcode attributes (already shortcode_atts'd).
 * @return array<string, mixed>
 */
function nydla_cmsp_resolve_sponsors_display( array $atts ) {
	$settings = nydla_cmsp_get_sponsors_settings();
	$profile  = null;

	$profile_slug = isset( $atts['profile'] ) ? sanitize_title( $atts['profile'] ) : '';
	if ( $profile_slug && function_exists( 'nydla_cmsp_get_sponsor_profile_by_slug' ) ) {
		$profile = nydla_cmsp_get_sponsor_profile_by_slug( $profile_slug );
	}

	$base = array(
		'layout'    => $settings['default_layout'],
		'limit'     => ( 'carousel' === $settings['default_layout'] ) ? (int) $settings['carousel_limit'] : 0,
		'per_page'  => (int) $settings['grid_per_page'],
		'columns'   => (int) $settings['grid_columns'],
		'size'      => $settings['carousel_size'],
		'speed'     => $settings['carousel_speed'],
		'autoplay'  => (int) $settings['carousel_autoplay'],
		'visible'   => (int) $settings['carousel_visible'],
		'paginate'  => 'auto',
		'profile'   => $profile_slug,
	);

	if ( is_array( $profile ) ) {
		foreach ( array( 'layout', 'limit', 'per_page', 'columns', 'size', 'speed', 'autoplay', 'visible', 'paginate' ) as $key ) {
			if ( array_key_exists( $key, $profile ) && '' !== $profile[ $key ] && null !== $profile[ $key ] ) {
				$base[ $key ] = $profile[ $key ];
			}
		}
	}

	// Shortcode overrides (explicit non-empty / non-default sentinels).
	if ( ! empty( $atts['layout'] ) ) {
		$layout = sanitize_key( $atts['layout'] );
		if ( in_array( $layout, array( 'grid', 'carousel' ), true ) ) {
			$base['layout'] = $layout;
		}
	}
	if ( isset( $atts['limit'] ) && '' !== $atts['limit'] && (int) $atts['limit'] > 0 ) {
		$base['limit'] = (int) $atts['limit'];
	}
	if ( isset( $atts['per_page'] ) && '' !== $atts['per_page'] && (int) $atts['per_page'] > 0 ) {
		$base['per_page'] = (int) $atts['per_page'];
	}
	if ( isset( $atts['columns'] ) && '' !== $atts['columns'] && (int) $atts['columns'] > 0 ) {
		$base['columns'] = max( 2, min( 6, (int) $atts['columns'] ) );
	}
	if ( ! empty( $atts['size'] ) ) {
		$size = sanitize_key( $atts['size'] );
		if ( in_array( $size, array( 'small', 'medium', 'large' ), true ) ) {
			$base['size'] = $size;
		}
	}
	if ( ! empty( $atts['speed'] ) ) {
		$speed = sanitize_key( $atts['speed'] );
		if ( in_array( $speed, array( 'slow', 'medium', 'fast' ), true ) ) {
			$base['speed'] = $speed;
		}
	}
	if ( isset( $atts['autoplay'] ) && '' !== $atts['autoplay'] ) {
		$base['autoplay'] = in_array( (string) $atts['autoplay'], array( '1', 'true', 'yes', 'on' ), true ) ? 1 : 0;
	}
	if ( isset( $atts['visible'] ) && '' !== $atts['visible'] && (int) $atts['visible'] > 0 ) {
		$base['visible'] = max( 2, min( 10, (int) $atts['visible'] ) );
	}
	if ( isset( $atts['paginate'] ) && '' !== $atts['paginate'] ) {
		$base['paginate'] = sanitize_key( $atts['paginate'] );
	}

	$base['speed_ms'] = nydla_cmsp_carousel_speed_ms( $base['speed'] );

	return $base;
}

/**
 * Whether grid pagination should run for this display config.
 *
 * @param array $display Resolved display config.
 * @return bool
 */
function nydla_cmsp_sponsors_should_paginate( array $display ) {
	if ( 'carousel' === $display['layout'] ) {
		return false;
	}
	$mode = isset( $display['paginate'] ) ? $display['paginate'] : 'auto';
	if ( '1' === (string) $mode || 'yes' === $mode || 'true' === $mode || 'on' === $mode ) {
		return true;
	}
	if ( '0' === (string) $mode || 'no' === $mode || 'false' === $mode || 'off' === $mode ) {
		return false;
	}
	// auto: paginate on the Sponsors page when no hard limit.
	if ( (int) $display['limit'] > 0 ) {
		return false;
	}
	return function_exists( 'is_page' ) && is_page( 'sponsors' );
}

/**
 * Register settings.
 */
function nydla_cmsp_register_sponsors_settings() {
	register_setting(
		'nydla_cmsp_sponsors_display',
		nydla_cmsp_sponsors_settings_key(),
		array(
			'type'              => 'array',
			'sanitize_callback' => 'nydla_cmsp_sanitize_sponsors_settings',
			'default'           => nydla_cmsp_sponsors_settings_defaults(),
		)
	);
}
add_action( 'admin_init', 'nydla_cmsp_register_sponsors_settings' );

/**
 * Sponsors page grid shows 36 logos per page (even rows at 4 or 6 across).
 */
function nydla_cmsp_set_sponsors_grid_page_size() {
	if ( get_option( 'nydla_cmsp_sponsors_per_page_v36' ) ) {
		return;
	}
	$stored = get_option( nydla_cmsp_sponsors_settings_key(), array() );
	if ( ! is_array( $stored ) ) {
		$stored = array();
	}
	$stored['grid_per_page'] = 36;
	update_option( nydla_cmsp_sponsors_settings_key(), $stored, false );
	update_option( 'nydla_cmsp_sponsors_per_page_v36', 1, false );
}
add_action( 'init', 'nydla_cmsp_set_sponsors_grid_page_size' );

/**
 * Admin: Sponsors display settings screen.
 */
function nydla_cmsp_render_sponsors_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s   = nydla_cmsp_get_sponsors_settings();
	$key = nydla_cmsp_sponsors_settings_key();
	?>
	<div class="wrap nydla-cmsp-admin">
		<h1><?php esc_html_e( 'Sponsors', 'nydla-cmsp' ); ?></h1>
		<?php nydla_cmsp_render_admin_tabs( 'sponsors', 'display' ); ?>
		<p class="nydla-cmsp-admin__intro">
			<?php esc_html_e( 'Set the module defaults for grid and carousel. Named display profiles can override these for specific placements. Shortcode attributes still win over both.', 'nydla-cmsp' ); ?>
		</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'nydla_cmsp_sponsors_display' ); ?>

			<div class="nydla-cmsp-admin__cards">
				<section class="nydla-cmsp-admin__card">
					<div class="nydla-cmsp-admin__card-head">
						<h2><?php esc_html_e( 'Default layout', 'nydla-cmsp' ); ?></h2>
						<p><?php esc_html_e( 'Used when a shortcode omits layout= and profile=', 'nydla-cmsp' ); ?></p>
					</div>
					<div class="nydla-cmsp-admin__card-body">
						<div class="nydla-cmsp-admin__fields nydla-cmsp-admin__fields--single">
							<div class="nydla-cmsp-admin__field">
								<label for="nydla_default_layout"><?php esc_html_e( 'Layout', 'nydla-cmsp' ); ?></label>
								<select name="<?php echo esc_attr( $key ); ?>[default_layout]" id="nydla_default_layout">
									<option value="grid" <?php selected( $s['default_layout'], 'grid' ); ?>><?php esc_html_e( 'Grid', 'nydla-cmsp' ); ?></option>
									<option value="carousel" <?php selected( $s['default_layout'], 'carousel' ); ?>><?php esc_html_e( 'Carousel', 'nydla-cmsp' ); ?></option>
								</select>
								<p class="description"><?php esc_html_e( 'Grid is best for the full Sponsors directory. Carousel is best for logo strips.', 'nydla-cmsp' ); ?></p>
							</div>
						</div>
					</div>
				</section>

				<section class="nydla-cmsp-admin__card">
					<div class="nydla-cmsp-admin__card-head">
						<h2><?php esc_html_e( 'Grid defaults', 'nydla-cmsp' ); ?></h2>
						<p><?php esc_html_e( 'Paginated logo gallery', 'nydla-cmsp' ); ?></p>
					</div>
					<div class="nydla-cmsp-admin__card-body">
						<div class="nydla-cmsp-admin__fields">
							<div class="nydla-cmsp-admin__field">
								<label for="nydla_grid_per_page"><?php esc_html_e( 'Logos per page', 'nydla-cmsp' ); ?></label>
								<input name="<?php echo esc_attr( $key ); ?>[grid_per_page]" id="nydla_grid_per_page" type="number" min="1" max="48" value="<?php echo esc_attr( (string) $s['grid_per_page'] ); ?>">
								<p class="description"><?php esc_html_e( 'Used when pagination is on (for example the Sponsors page).', 'nydla-cmsp' ); ?></p>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="nydla_grid_columns"><?php esc_html_e( 'Columns', 'nydla-cmsp' ); ?></label>
								<input name="<?php echo esc_attr( $key ); ?>[grid_columns]" id="nydla_grid_columns" type="number" min="2" max="6" value="<?php echo esc_attr( (string) $s['grid_columns'] ); ?>">
								<p class="description"><?php esc_html_e( 'Desktop column count for the logo grid (2–6).', 'nydla-cmsp' ); ?></p>
							</div>
						</div>
					</div>
				</section>

				<section class="nydla-cmsp-admin__card">
					<div class="nydla-cmsp-admin__card-head">
						<h2><?php esc_html_e( 'Carousel defaults', 'nydla-cmsp' ); ?></h2>
						<p><?php esc_html_e( 'Logo reel settings', 'nydla-cmsp' ); ?></p>
					</div>
					<div class="nydla-cmsp-admin__card-body">
						<div class="nydla-cmsp-admin__fields">
							<div class="nydla-cmsp-admin__field">
								<label for="nydla_carousel_size"><?php esc_html_e( 'Logo size', 'nydla-cmsp' ); ?></label>
								<select name="<?php echo esc_attr( $key ); ?>[carousel_size]" id="nydla_carousel_size">
									<option value="small" <?php selected( $s['carousel_size'], 'small' ); ?>><?php esc_html_e( 'Small', 'nydla-cmsp' ); ?></option>
									<option value="medium" <?php selected( $s['carousel_size'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'nydla-cmsp' ); ?></option>
									<option value="large" <?php selected( $s['carousel_size'], 'large' ); ?>><?php esc_html_e( 'Large', 'nydla-cmsp' ); ?></option>
								</select>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="nydla_carousel_speed"><?php esc_html_e( 'Speed', 'nydla-cmsp' ); ?></label>
								<select name="<?php echo esc_attr( $key ); ?>[carousel_speed]" id="nydla_carousel_speed">
									<option value="slow" <?php selected( $s['carousel_speed'], 'slow' ); ?>><?php esc_html_e( 'Slow', 'nydla-cmsp' ); ?></option>
									<option value="medium" <?php selected( $s['carousel_speed'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'nydla-cmsp' ); ?></option>
									<option value="fast" <?php selected( $s['carousel_speed'], 'fast' ); ?>><?php esc_html_e( 'Fast', 'nydla-cmsp' ); ?></option>
								</select>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="nydla_carousel_limit"><?php esc_html_e( 'Logo count', 'nydla-cmsp' ); ?></label>
								<input name="<?php echo esc_attr( $key ); ?>[carousel_limit]" id="nydla_carousel_limit" type="number" min="0" max="100" value="<?php echo esc_attr( (string) $s['carousel_limit'] ); ?>">
								<p class="description"><?php esc_html_e( 'How many logos to load into the reel. Use 0 for all active sponsors.', 'nydla-cmsp' ); ?></p>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="nydla_carousel_visible"><?php esc_html_e( 'Visible slots', 'nydla-cmsp' ); ?></label>
								<input name="<?php echo esc_attr( $key ); ?>[carousel_visible]" id="nydla_carousel_visible" type="number" min="2" max="10" value="<?php echo esc_attr( (string) $s['carousel_visible'] ); ?>">
								<p class="description"><?php esc_html_e( 'How many logos show at once on desktop (2–10).', 'nydla-cmsp' ); ?></p>
							</div>
							<div class="nydla-cmsp-admin__field nydla-cmsp-admin__field--wide">
								<label class="nydla-cmsp-admin__check" for="nydla_carousel_autoplay">
									<input name="<?php echo esc_attr( $key ); ?>[carousel_autoplay]" id="nydla_carousel_autoplay" type="checkbox" value="1" <?php checked( ! empty( $s['carousel_autoplay'] ) ); ?>>
									<span><?php esc_html_e( 'Autoplay by default', 'nydla-cmsp' ); ?></span>
								</label>
								<p class="description"><?php esc_html_e( 'Pauses while the visitor hovers or focuses the carousel.', 'nydla-cmsp' ); ?></p>
							</div>
						</div>
					</div>
				</section>
			</div>

			<div class="nydla-cmsp-admin__actions">
				<?php submit_button( __( 'Save changes', 'nydla-cmsp' ), 'primary', 'submit', false ); ?>
			</div>
		</form>

		<section class="nydla-cmsp-admin__card">
			<div class="nydla-cmsp-admin__card-head">
				<h2><?php esc_html_e( 'Shortcode examples', 'nydla-cmsp' ); ?></h2>
				<p><?php esc_html_e( 'Copy into a page or block', 'nydla-cmsp' ); ?></p>
			</div>
			<div class="nydla-cmsp-admin__card-body">
				<ul class="nydla-cmsp-admin__examples">
					<li><code>[NYDLA-CMSP type="sponsors" layout="grid"]</code></li>
					<li><code>[NYDLA-CMSP type="sponsors" layout="carousel" speed="fast" size="small" limit="10"]</code></li>
					<li><code>[NYDLA-CMSP type="sponsors" profile="homepage-logos"]</code></li>
				</ul>
				<p class="nydla-cmsp-admin__help">
					<?php esc_html_e( 'Need a named setup? Use the Profiles tab — blank profile fields inherit these Display defaults.', 'nydla-cmsp' ); ?>
				</p>
			</div>
		</section>
	</div>
	<?php
}
