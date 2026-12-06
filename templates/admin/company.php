<?php
/**
 * Company details template.
 *
 * @package Crumbguard
 *
 * @var array $view Variables from Settings_Pages::render_company().
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from Menu::render(), so these are locals.

$crumbguard_s    = $view['settings'];
$crumbguard_name = $view['option'];
?>
<div class="wrap crumbguard-admin">
	<h1><?php esc_html_e( 'Company details', 'crumbguard' ); ?></h1>
	<?php if ( $view['updated'] ) : ?>
		<div class="crumbguard-inline-message crumbguard-inline-success" role="status"><?php esc_html_e( 'Saved.', 'crumbguard' ); ?></div>
	<?php endif; ?>
	<p><?php esc_html_e( 'These details appear in your cookie declaration.', 'crumbguard' ); ?></p>
	<form method="post" action="options.php">
		<?php settings_fields( $view['group'] ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="crumbguard-company"><?php esc_html_e( 'Company name', 'crumbguard' ); ?></label></th>
				<td><input type="text" id="crumbguard-company" class="regular-text" name="<?php echo esc_attr( $crumbguard_name ); ?>[company_name]" value="<?php echo esc_attr( $crumbguard_s['company_name'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="crumbguard-org"><?php esc_html_e( 'Organisation number', 'crumbguard' ); ?></label></th>
				<td><input type="text" id="crumbguard-org" class="regular-text" name="<?php echo esc_attr( $crumbguard_name ); ?>[org_number]" value="<?php echo esc_attr( $crumbguard_s['org_number'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="crumbguard-email"><?php esc_html_e( 'Contact email', 'crumbguard' ); ?></label></th>
				<td><input type="email" id="crumbguard-email" class="regular-text" name="<?php echo esc_attr( $crumbguard_name ); ?>[contact_email]" value="<?php echo esc_attr( $crumbguard_s['contact_email'] ); ?>"></td>
			</tr>
		</table>
		<?php submit_button(); ?>
	</form>
</div>
