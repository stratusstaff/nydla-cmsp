<?php
/**
 * Sponsors display profiles — named grid/carousel presets (options + admin.php page).
 *
 * @package Nydla_Cmsp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option key for saved profiles.
 *
 * @return string
 */
function nydla_cmsp_sponsor_profiles_key() {
	return 'nydla_cmsp_sponsor_profiles';
}

/**
 * Empty profile field set (blank = inherit module defaults).
 *
 * @return array<string, mixed>
 */
function nydla_cmsp_sponsor_profile_blank() {
	return array(
		'title'    => '',
		'layout'   => '',
		'limit'    => '',
		'per_page' => '',
		'columns'  => '',
		'size'     => '',
		'speed'    => '',
		'autoplay' => '',
		'visible'  => '',
		'paginate' => '',
	);
}

/**
 * All saved profiles keyed by slug.
 *
 * @return array<string, array<string, mixed>>
 */
function nydla_cmsp_get_sponsor_profiles() {
	$stored = get_option( nydla_cmsp_sponsor_profiles_key(), array() );
	if ( ! is_array( $stored ) ) {
		return array();
	}
	$out = array();
	foreach ( $stored as $slug => $profile ) {
		$slug = sanitize_title( (string) $slug );
		if ( ! $slug || ! is_array( $profile ) ) {
			continue;
		}
		$out[ $slug ] = array_merge( nydla_cmsp_sponsor_profile_blank(), $profile );
	}
	return $out;
}

/**
 * Save full profiles map.
 *
 * @param array $profiles Profiles keyed by slug.
 */
function nydla_cmsp_save_sponsor_profiles( array $profiles ) {
	$clean = array();
	foreach ( $profiles as $slug => $profile ) {
		$slug = sanitize_title( (string) $slug );
		if ( ! $slug || ! is_array( $profile ) ) {
			continue;
		}
		$clean[ $slug ] = nydla_cmsp_sanitize_sponsor_profile( $profile );
	}
	update_option( nydla_cmsp_sponsor_profiles_key(), $clean, false );
}

/**
 * Sanitize one profile row.
 *
 * @param array $input Raw.
 * @return array<string, mixed>
 */
function nydla_cmsp_sanitize_sponsor_profile( array $input ) {
	$out = nydla_cmsp_sponsor_profile_blank();
	$out['title'] = isset( $input['title'] ) ? sanitize_text_field( (string) $input['title'] ) : '';

	$layout = isset( $input['layout'] ) ? sanitize_key( (string) $input['layout'] ) : '';
	$out['layout'] = in_array( $layout, array( 'grid', 'carousel' ), true ) ? $layout : '';

	foreach ( array( 'limit', 'per_page', 'columns', 'visible' ) as $num_key ) {
		if ( ! isset( $input[ $num_key ] ) || '' === $input[ $num_key ] ) {
			$out[ $num_key ] = '';
			continue;
		}
		$out[ $num_key ] = (string) max( 0, (int) $input[ $num_key ] );
	}

	$size = isset( $input['size'] ) ? sanitize_key( (string) $input['size'] ) : '';
	$out['size'] = in_array( $size, array( 'small', 'medium', 'large' ), true ) ? $size : '';

	$speed = isset( $input['speed'] ) ? sanitize_key( (string) $input['speed'] ) : '';
	$out['speed'] = in_array( $speed, array( 'slow', 'medium', 'fast' ), true ) ? $speed : '';

	$autoplay = isset( $input['autoplay'] ) ? sanitize_key( (string) $input['autoplay'] ) : '';
	$out['autoplay'] = in_array( $autoplay, array( '0', '1' ), true ) ? $autoplay : '';

	$paginate = isset( $input['paginate'] ) ? sanitize_key( (string) $input['paginate'] ) : '';
	$out['paginate'] = in_array( $paginate, array( 'auto', '0', '1' ), true ) ? $paginate : '';

	return $out;
}

/**
 * Load profile config by slug for shortcode resolution.
 *
 * @param string $slug Profile slug.
 * @return array<string, mixed>|null
 */
function nydla_cmsp_get_sponsor_profile_by_slug( $slug ) {
	$slug = sanitize_title( $slug );
	if ( ! $slug ) {
		return null;
	}
	$profiles = nydla_cmsp_get_sponsor_profiles();
	if ( empty( $profiles[ $slug ] ) ) {
		return null;
	}
	return nydla_cmsp_sponsor_profile_to_config( $profiles[ $slug ] );
}

/**
 * Map stored profile → display config keys (only explicit values).
 *
 * @param array $profile Stored profile.
 * @return array<string, mixed>
 */
function nydla_cmsp_sponsor_profile_to_config( array $profile ) {
	$config = array();
	if ( ! empty( $profile['layout'] ) ) {
		$config['layout'] = $profile['layout'];
	}
	if ( '' !== $profile['limit'] && null !== $profile['limit'] ) {
		$config['limit'] = (int) $profile['limit'];
	}
	if ( '' !== $profile['per_page'] && null !== $profile['per_page'] ) {
		$config['per_page'] = (int) $profile['per_page'];
	}
	if ( '' !== $profile['columns'] && null !== $profile['columns'] ) {
		$config['columns'] = (int) $profile['columns'];
	}
	if ( ! empty( $profile['size'] ) ) {
		$config['size'] = $profile['size'];
	}
	if ( ! empty( $profile['speed'] ) ) {
		$config['speed'] = $profile['speed'];
	}
	if ( '0' === (string) $profile['autoplay'] || '1' === (string) $profile['autoplay'] ) {
		$config['autoplay'] = (int) $profile['autoplay'];
	}
	if ( '' !== $profile['visible'] && null !== $profile['visible'] ) {
		$config['visible'] = (int) $profile['visible'];
	}
	if ( ! empty( $profile['paginate'] ) || '0' === (string) $profile['paginate'] ) {
		$config['paginate'] = $profile['paginate'];
	}
	return $config;
}

/**
 * Handle save / delete actions for the profiles admin page.
 */
function nydla_cmsp_handle_sponsor_profiles_admin_post() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( empty( $_POST['nydla_cmsp_profiles_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nydla_cmsp_profiles_nonce'] ) ), 'nydla_cmsp_sponsor_profiles' ) ) {
		return;
	}

	$profiles = nydla_cmsp_get_sponsor_profiles();
	$action   = isset( $_POST['nydla_profiles_action'] ) ? sanitize_key( wp_unslash( $_POST['nydla_profiles_action'] ) ) : '';

	if ( 'delete' === $action ) {
		$slug = isset( $_POST['profile_slug'] ) ? sanitize_title( wp_unslash( $_POST['profile_slug'] ) ) : '';
		if ( $slug && isset( $profiles[ $slug ] ) ) {
			unset( $profiles[ $slug ] );
			nydla_cmsp_save_sponsor_profiles( $profiles );
			wp_safe_redirect( add_query_arg( array( 'page' => 'nydla-cmsp-sponsor-profiles', 'deleted' => '1' ), admin_url( 'admin.php' ) ) );
			exit;
		}
	}

	if ( 'save' === $action ) {
		$title = isset( $_POST['profile_title'] ) ? sanitize_text_field( wp_unslash( $_POST['profile_title'] ) ) : '';
		$slug  = isset( $_POST['profile_slug'] ) ? sanitize_title( wp_unslash( $_POST['profile_slug'] ) ) : '';
		if ( ! $slug && $title ) {
			$slug = sanitize_title( $title );
		}
		if ( ! $slug ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'nydla-cmsp-sponsor-profiles', 'error' => 'slug' ), admin_url( 'admin.php' ) ) );
			exit;
		}
		if ( ! $title ) {
			$title = $slug;
		}

		$raw = isset( $_POST['profile'] ) && is_array( $_POST['profile'] ) ? wp_unslash( $_POST['profile'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw['title'] = $title;
		$profiles[ $slug ] = nydla_cmsp_sanitize_sponsor_profile( $raw );
		nydla_cmsp_save_sponsor_profiles( $profiles );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'nydla-cmsp-sponsor-profiles',
					'updated' => '1',
					'edit'    => $slug,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
add_action( 'admin_init', 'nydla_cmsp_handle_sponsor_profiles_admin_post' );

/**
 * Admin page: list + edit profiles.
 */
function nydla_cmsp_render_sponsor_profiles_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$profiles = nydla_cmsp_get_sponsor_profiles();
	$edit     = isset( $_GET['edit'] ) ? sanitize_title( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$current  = $edit && isset( $profiles[ $edit ] ) ? $profiles[ $edit ] : nydla_cmsp_sponsor_profile_blank();
	$is_edit  = ( $edit && isset( $profiles[ $edit ] ) );

	if ( ! empty( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Profile saved.', 'nydla-cmsp' ) . '</p></div>';
	}
	if ( ! empty( $_GET['deleted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Profile deleted.', 'nydla-cmsp' ) . '</p></div>';
	}
	if ( ! empty( $_GET['error'] ) && 'slug' === $_GET['error'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'A profile name or slug is required.', 'nydla-cmsp' ) . '</p></div>';
	}
	?>
	<div class="wrap nydla-cmsp-admin nydla-cmsp-admin--profiles">
		<h1><?php esc_html_e( 'Sponsors', 'nydla-cmsp' ); ?></h1>
		<?php nydla_cmsp_render_admin_tabs( 'sponsors', 'profiles' ); ?>
		<p class="nydla-cmsp-admin__intro">
			<?php esc_html_e( 'Named presets for how sponsors render (grid or carousel, size, speed, logo count, etc.). Place one with profile="slug" in the shortcode. Blank fields inherit Display defaults.', 'nydla-cmsp' ); ?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=nydla-cmsp-sponsor-profiles' ) ); ?>">
			<?php wp_nonce_field( 'nydla_cmsp_sponsor_profiles', 'nydla_cmsp_profiles_nonce' ); ?>
			<input type="hidden" name="nydla_profiles_action" value="save">

			<div class="nydla-cmsp-admin__cards">
				<section class="nydla-cmsp-admin__card">
					<div class="nydla-cmsp-admin__card-head">
						<h2><?php echo $is_edit ? esc_html__( 'Edit profile', 'nydla-cmsp' ) : esc_html__( 'Add profile', 'nydla-cmsp' ); ?></h2>
						<p>
							<?php if ( $is_edit ) : ?>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=nydla-cmsp-sponsor-profiles' ) ); ?>"><?php esc_html_e( 'Add new instead', 'nydla-cmsp' ); ?></a>
							<?php else : ?>
								<?php esc_html_e( 'Name it, then override only what you need', 'nydla-cmsp' ); ?>
							<?php endif; ?>
						</p>
					</div>
					<div class="nydla-cmsp-admin__card-body">
						<div class="nydla-cmsp-admin__fields">
							<div class="nydla-cmsp-admin__field">
								<label for="profile_title"><?php esc_html_e( 'Name', 'nydla-cmsp' ); ?></label>
								<input type="text" name="profile_title" id="profile_title" value="<?php echo esc_attr( (string) $current['title'] ); ?>" required>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="profile_slug"><?php esc_html_e( 'Slug', 'nydla-cmsp' ); ?></label>
								<input type="text" name="profile_slug" id="profile_slug" value="<?php echo esc_attr( $is_edit ? $edit : '' ); ?>" <?php echo $is_edit ? 'readonly' : ''; ?> placeholder="<?php esc_attr_e( 'homepage-logos', 'nydla-cmsp' ); ?>">
								<p class="description"><?php esc_html_e( 'Used in shortcode: profile="slug". Auto-generated from the name if left blank.', 'nydla-cmsp' ); ?></p>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="profile_layout"><?php esc_html_e( 'Layout', 'nydla-cmsp' ); ?></label>
								<select name="profile[layout]" id="profile_layout">
									<option value="" <?php selected( $current['layout'], '' ); ?>><?php esc_html_e( '— inherit default —', 'nydla-cmsp' ); ?></option>
									<option value="grid" <?php selected( $current['layout'], 'grid' ); ?>><?php esc_html_e( 'Grid', 'nydla-cmsp' ); ?></option>
									<option value="carousel" <?php selected( $current['layout'], 'carousel' ); ?>><?php esc_html_e( 'Carousel', 'nydla-cmsp' ); ?></option>
								</select>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="profile_limit"><?php esc_html_e( 'Logo count (0 = all)', 'nydla-cmsp' ); ?></label>
								<input type="number" min="0" max="100" name="profile[limit]" id="profile_limit" value="<?php echo esc_attr( (string) $current['limit'] ); ?>" placeholder="<?php esc_attr_e( 'inherit', 'nydla-cmsp' ); ?>">
							</div>
						</div>
					</div>
				</section>

				<section class="nydla-cmsp-admin__card">
					<div class="nydla-cmsp-admin__card-head">
						<h2><?php esc_html_e( 'Grid options', 'nydla-cmsp' ); ?></h2>
						<p><?php esc_html_e( 'Leave blank to inherit Display defaults', 'nydla-cmsp' ); ?></p>
					</div>
					<div class="nydla-cmsp-admin__card-body">
						<div class="nydla-cmsp-admin__fields">
							<div class="nydla-cmsp-admin__field">
								<label for="profile_per_page"><?php esc_html_e( 'Per page', 'nydla-cmsp' ); ?></label>
								<input type="number" min="1" max="48" name="profile[per_page]" id="profile_per_page" value="<?php echo esc_attr( (string) $current['per_page'] ); ?>" placeholder="<?php esc_attr_e( 'inherit', 'nydla-cmsp' ); ?>">
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="profile_columns"><?php esc_html_e( 'Columns', 'nydla-cmsp' ); ?></label>
								<input type="number" min="2" max="6" name="profile[columns]" id="profile_columns" value="<?php echo esc_attr( (string) $current['columns'] ); ?>" placeholder="<?php esc_attr_e( 'inherit', 'nydla-cmsp' ); ?>">
							</div>
							<div class="nydla-cmsp-admin__field nydla-cmsp-admin__field--wide">
								<label for="profile_paginate"><?php esc_html_e( 'Paginate', 'nydla-cmsp' ); ?></label>
								<select name="profile[paginate]" id="profile_paginate">
									<option value="" <?php selected( $current['paginate'], '' ); ?>><?php esc_html_e( '— inherit / auto —', 'nydla-cmsp' ); ?></option>
									<option value="auto" <?php selected( $current['paginate'], 'auto' ); ?>><?php esc_html_e( 'Auto (Sponsors page)', 'nydla-cmsp' ); ?></option>
									<option value="1" <?php selected( $current['paginate'], '1' ); ?>><?php esc_html_e( 'Always', 'nydla-cmsp' ); ?></option>
									<option value="0" <?php selected( $current['paginate'], '0' ); ?>><?php esc_html_e( 'Never', 'nydla-cmsp' ); ?></option>
								</select>
							</div>
						</div>
					</div>
				</section>

				<section class="nydla-cmsp-admin__card">
					<div class="nydla-cmsp-admin__card-head">
						<h2><?php esc_html_e( 'Carousel options', 'nydla-cmsp' ); ?></h2>
						<p><?php esc_html_e( 'Leave blank to inherit Display defaults', 'nydla-cmsp' ); ?></p>
					</div>
					<div class="nydla-cmsp-admin__card-body">
						<div class="nydla-cmsp-admin__fields">
							<div class="nydla-cmsp-admin__field">
								<label for="profile_size"><?php esc_html_e( 'Size', 'nydla-cmsp' ); ?></label>
								<select name="profile[size]" id="profile_size">
									<option value="" <?php selected( $current['size'], '' ); ?>><?php esc_html_e( '— inherit —', 'nydla-cmsp' ); ?></option>
									<option value="small" <?php selected( $current['size'], 'small' ); ?>><?php esc_html_e( 'Small', 'nydla-cmsp' ); ?></option>
									<option value="medium" <?php selected( $current['size'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'nydla-cmsp' ); ?></option>
									<option value="large" <?php selected( $current['size'], 'large' ); ?>><?php esc_html_e( 'Large', 'nydla-cmsp' ); ?></option>
								</select>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="profile_speed"><?php esc_html_e( 'Speed', 'nydla-cmsp' ); ?></label>
								<select name="profile[speed]" id="profile_speed">
									<option value="" <?php selected( $current['speed'], '' ); ?>><?php esc_html_e( '— inherit —', 'nydla-cmsp' ); ?></option>
									<option value="slow" <?php selected( $current['speed'], 'slow' ); ?>><?php esc_html_e( 'Slow', 'nydla-cmsp' ); ?></option>
									<option value="medium" <?php selected( $current['speed'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'nydla-cmsp' ); ?></option>
									<option value="fast" <?php selected( $current['speed'], 'fast' ); ?>><?php esc_html_e( 'Fast', 'nydla-cmsp' ); ?></option>
								</select>
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="profile_visible"><?php esc_html_e( 'Visible slots', 'nydla-cmsp' ); ?></label>
								<input type="number" min="2" max="10" name="profile[visible]" id="profile_visible" value="<?php echo esc_attr( (string) $current['visible'] ); ?>" placeholder="<?php esc_attr_e( 'inherit', 'nydla-cmsp' ); ?>">
							</div>
							<div class="nydla-cmsp-admin__field">
								<label for="profile_autoplay"><?php esc_html_e( 'Autoplay', 'nydla-cmsp' ); ?></label>
								<select name="profile[autoplay]" id="profile_autoplay">
									<option value="" <?php selected( $current['autoplay'], '' ); ?>><?php esc_html_e( '— inherit —', 'nydla-cmsp' ); ?></option>
									<option value="1" <?php selected( $current['autoplay'], '1' ); ?>><?php esc_html_e( 'On', 'nydla-cmsp' ); ?></option>
									<option value="0" <?php selected( $current['autoplay'], '0' ); ?>><?php esc_html_e( 'Off', 'nydla-cmsp' ); ?></option>
								</select>
							</div>
						</div>
					</div>
				</section>
			</div>

			<div class="nydla-cmsp-admin__actions">
				<?php
				submit_button(
					$is_edit ? __( 'Update profile', 'nydla-cmsp' ) : __( 'Add profile', 'nydla-cmsp' ),
					'primary',
					'submit',
					false
				);
				?>
				<?php if ( $is_edit ) : ?>
					<code>[NYDLA-CMSP type="sponsors" profile="<?php echo esc_html( $edit ); ?>"]</code>
				<?php endif; ?>
			</div>
		</form>

		<section class="nydla-cmsp-admin__card">
			<div class="nydla-cmsp-admin__card-head">
				<h2><?php esc_html_e( 'Saved profiles', 'nydla-cmsp' ); ?></h2>
				<p><?php esc_html_e( 'Reusable shortcode presets', 'nydla-cmsp' ); ?></p>
			</div>
			<div class="nydla-cmsp-admin__card-body">
				<?php if ( empty( $profiles ) ) : ?>
					<p class="nydla-cmsp-admin__empty"><?php esc_html_e( 'No profiles yet. Add one above — for example “Homepage logos” as a small/fast carousel.', 'nydla-cmsp' ); ?></p>
				<?php else : ?>
					<div class="nydla-cmsp-admin__table-wrap">
						<table class="widefat striped nydla-cmsp-admin__table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Name', 'nydla-cmsp' ); ?></th>
									<th><?php esc_html_e( 'Slug', 'nydla-cmsp' ); ?></th>
									<th><?php esc_html_e( 'Layout', 'nydla-cmsp' ); ?></th>
									<th><?php esc_html_e( 'Shortcode', 'nydla-cmsp' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'nydla-cmsp' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $profiles as $slug => $profile ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $profile['title'] ? $profile['title'] : $slug ); ?></strong></td>
										<td><code><?php echo esc_html( $slug ); ?></code></td>
										<td><?php echo esc_html( $profile['layout'] ? $profile['layout'] : __( 'inherit', 'nydla-cmsp' ) ); ?></td>
										<td><code>[NYDLA-CMSP type="sponsors" profile="<?php echo esc_attr( $slug ); ?>"]</code></td>
										<td class="nydla-cmsp-admin__row-actions">
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=nydla-cmsp-sponsor-profiles&edit=' . rawurlencode( $slug ) ) ); ?>"><?php esc_html_e( 'Edit', 'nydla-cmsp' ); ?></a>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=nydla-cmsp-sponsor-profiles' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this profile?', 'nydla-cmsp' ) ); ?>');">
												<?php wp_nonce_field( 'nydla_cmsp_sponsor_profiles', 'nydla_cmsp_profiles_nonce' ); ?>
												<input type="hidden" name="nydla_profiles_action" value="delete">
												<input type="hidden" name="profile_slug" value="<?php echo esc_attr( $slug ); ?>">
												<button type="submit" class="button-link-delete"><?php esc_html_e( 'Delete', 'nydla-cmsp' ); ?></button>
											</form>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
		</section>
	</div>
	<?php
}
