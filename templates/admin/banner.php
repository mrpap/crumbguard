<?php
/**
 * Banner settings template.
 *
 * @package Crumbguard
 *
 * @var array $view Variables from Settings_Pages::render_banner().
 */

use Crumbguard\Texts;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from Menu::render(), so these are locals.

$crumbguard_s    = $view['settings'];
$crumbguard_name = $view['option'];
?>
<div class="wrap crumbguard-admin">
	<h1><?php esc_html_e( 'Banner', 'crumbguard' ); ?></h1>
	<?php if ( $view['updated'] ) : ?>
		<div class="crumbguard-inline-message crumbguard-inline-success" role="status"><?php esc_html_e( 'Saved.', 'crumbguard' ); ?></div>
	<?php endif; ?>
	<form method="post" action="options.php">
		<?php settings_fields( $view['group'] ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="crumbguard-accent"><?php esc_html_e( 'Accent colour', 'crumbguard' ); ?></label></th>
				<td><input type="text" id="crumbguard-accent" class="crumbguard-color-field" name="<?php echo esc_attr( $crumbguard_name ); ?>[accent_color]" value="<?php echo esc_attr( $crumbguard_s['accent_color'] ); ?>" data-default-color="#2F4BC7"></td>
			</tr>
			<tr>
				<th scope="row"><label for="crumbguard-layout"><?php esc_html_e( 'Banner layout', 'crumbguard' ); ?></label></th>
				<td>
					<select id="crumbguard-layout" name="<?php echo esc_attr( $crumbguard_name ); ?>[banner_layout]">
						<?php
						$crumbguard_layouts = array(
							'card-top'    => __( 'Card at the top', 'crumbguard' ),
							'card-middle' => __( 'Card in the middle', 'crumbguard' ),
							'card-bottom' => __( 'Card at the bottom', 'crumbguard' ),
							'bar-top'     => __( 'Bar along the top', 'crumbguard' ),
							'bar-bottom'  => __( 'Bar along the bottom', 'crumbguard' ),
						);
						foreach ( $crumbguard_layouts as $crumbguard_value => $crumbguard_label ) :
							?>
							<option value="<?php echo esc_attr( $crumbguard_value ); ?>" <?php selected( \Crumbguard\Banner::layout(), $crumbguard_value ); ?>><?php echo esc_html( $crumbguard_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Every layout dims the page behind it. On phones the banner always spans the full width.', 'crumbguard' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Settings button', 'crumbguard' ); ?></th>
				<td>
					<label><input type="checkbox" name="<?php echo esc_attr( $crumbguard_name ); ?>[show_button]" value="1" <?php checked( ! empty( $crumbguard_s['show_button'] ) ); ?>> <?php esc_html_e( 'Show the floating cookie button after a visitor has chosen', 'crumbguard' ); ?></label>
					<p class="description">
						<?php esc_html_e( 'Visitors must always be able to change their choice. If you turn the button off, add a link to the footer that points to #cookie-settings, for example:', 'crumbguard' ); ?>
						<code>&lt;a href="#cookie-settings"&gt;<?php esc_html_e( 'Cookie settings', 'crumbguard' ); ?>&lt;/a&gt;</code>
					</p>
					<p>
						<label for="crumbguard-position"><?php esc_html_e( 'Position', 'crumbguard' ); ?></label>
						<select id="crumbguard-position" name="<?php echo esc_attr( $crumbguard_name ); ?>[button_position]">
							<?php
							$crumbguard_positions = array(
								'bottom-left'  => __( 'Bottom left', 'crumbguard' ),
								'bottom-right' => __( 'Bottom right', 'crumbguard' ),
								'top-left'     => __( 'Top left', 'crumbguard' ),
								'top-right'    => __( 'Top right', 'crumbguard' ),
							);
							foreach ( $crumbguard_positions as $crumbguard_value => $crumbguard_label ) :
								?>
								<option value="<?php echo esc_attr( $crumbguard_value ); ?>" <?php selected( \Crumbguard\Banner::normalise_position( $crumbguard_s['button_position'] ), $crumbguard_value ); ?>><?php echo esc_html( $crumbguard_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="crumbguard-policy"><?php esc_html_e( 'Cookie policy page', 'crumbguard' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => esc_attr( $crumbguard_name ) . '[policy_page_id]',
							'id'                => 'crumbguard-policy',
							'selected'          => (int) $crumbguard_s['policy_page_id'],
							'show_option_none'  => esc_html__( 'Detect automatically', 'crumbguard' ),
							'option_none_value' => '0',
						)
					);
					?>
					<?php if ( '' !== $view['detected'] ) : ?>
						<p class="description">
							<?php
							/* translators: %s: page title. */
							echo esc_html( sprintf( __( 'Auto-detected: %s', 'crumbguard' ), $view['detected'] ) );
							?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<details class="crumbguard-advanced">
			<summary><?php esc_html_e( 'Advanced', 'crumbguard' ); ?></summary>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="crumbguard-gtm"><?php esc_html_e( 'Google Tag Manager category', 'crumbguard' ); ?></label></th>
					<td>
						<select id="crumbguard-gtm" name="<?php echo esc_attr( $crumbguard_name ); ?>[gtm_category]">
							<?php foreach ( $view['gtm_cats'] as $crumbguard_cat ) : ?>
								<option value="<?php echo esc_attr( $crumbguard_cat ); ?>" <?php selected( $crumbguard_s['gtm_category'], $crumbguard_cat ); ?>><?php echo esc_html( Texts::category_label( $crumbguard_cat ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="crumbguard-rules"><?php esc_html_e( 'Manual blocking rules', 'crumbguard' ); ?></label></th>
					<td>
						<textarea id="crumbguard-rules" name="<?php echo esc_attr( $crumbguard_name ); ?>[manual_rules]" rows="6" class="large-text code"><?php echo esc_textarea( $view['rules'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One rule per line: pattern | category. Example: hotjar.com | statistics', 'crumbguard' ); ?></p>
					</td>
				</tr>
			</table>
		</details>
		<?php submit_button(); ?>
	</form>
</div>
