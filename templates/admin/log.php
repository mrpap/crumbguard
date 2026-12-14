<?php
/**
 * Consent log template.
 *
 * @package Crumbguard
 *
 * @var array $view Variables from Log_Page::render().
 */

use Crumbguard\Admin\Log_Page;
use Crumbguard\Admin\Menu;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from Menu::render(), so these are locals.
?>
<div class="wrap crumbguard-admin">
	<h1><?php esc_html_e( 'Consent log', 'crumbguard' ); ?></h1>

	<form method="get" class="crumbguard-search">
		<input type="hidden" name="page" value="<?php echo esc_attr( Menu::LOG ); ?>">
		<label for="crumbguard-log-search"><?php esc_html_e( 'Consent ID', 'crumbguard' ); ?></label>
		<input type="search" id="crumbguard-log-search" name="s" value="<?php echo esc_attr( $view['search'] ); ?>" placeholder="<?php esc_attr_e( 'Start of the consent ID', 'crumbguard' ); ?>" pattern="[0-9a-fA-F\-]*">
		<button type="submit" class="button"><?php esc_html_e( 'Search', 'crumbguard' ); ?></button>
	</form>

	<table class="widefat striped crumbguard-log">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Consent ID', 'crumbguard' ); ?></th>
				<th><?php esc_html_e( 'Date (UTC)', 'crumbguard' ); ?></th>
				<th><?php esc_html_e( 'Categories', 'crumbguard' ); ?></th>
				<th><?php esc_html_e( 'Policy version', 'crumbguard' ); ?></th>
				<th><?php esc_html_e( 'Action', 'crumbguard' ); ?></th>
				<th><?php esc_html_e( 'Language', 'crumbguard' ); ?></th>
				<th><span class="screen-reader-text"><?php esc_html_e( 'Export', 'crumbguard' ); ?></span></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( ! $view['rows'] ) : ?>
			<tr><td colspan="7"><?php esc_html_e( 'No entries.', 'crumbguard' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $view['rows'] as $crumbguard_row ) : ?>
			<tr>
				<td><code><?php echo esc_html( $crumbguard_row['consent_id'] ); ?></code></td>
				<td><?php echo esc_html( $crumbguard_row['created_at'] ); ?></td>
				<td><?php echo esc_html( $crumbguard_row['categories'] ); ?></td>
				<td><?php echo esc_html( (string) $crumbguard_row['policy_version'] ); ?></td>
				<td><?php echo esc_html( $crumbguard_row['action'] ); ?></td>
				<td><?php echo esc_html( $crumbguard_row['language'] ); ?></td>
				<td><a href="<?php echo esc_url( Log_Page::record_url( (int) $crumbguard_row['id'] ) ); ?>" aria-label="<?php esc_attr_e( 'Export this entry as CSV', 'crumbguard' ); ?>"><?php esc_html_e( 'CSV', 'crumbguard' ); ?></a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<div class="card">
		<h2><?php esc_html_e( 'Export as CSV', 'crumbguard' ); ?></h2>
		<?php if ( ! empty( $view['truncated'] ) ) : ?>
			<div class="crumbguard-inline-message crumbguard-inline-error" role="alert">
				<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %1$s: maximum number of rows in one export. */
						__( 'This range has more than %1$s entries. Choose a shorter range, or download the first %1$s.', 'crumbguard' ),
						number_format_i18n( (int) $view['limit'] )
					)
				);
				?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="crumbguard_export_log">
					<input type="hidden" name="truncate" value="1">
					<input type="hidden" name="from" value="<?php echo esc_attr( $view['from'] ); ?>">
					<input type="hidden" name="to" value="<?php echo esc_attr( $view['to'] ); ?>">
					<?php wp_nonce_field( 'crumbguard_export_log', '_wpnonce', true, true ); ?>
					<button type="submit" class="button">
					<?php
					/* translators: %s: maximum number of rows in one export. */
					echo esc_html( sprintf( __( 'Download the first %s', 'crumbguard' ), number_format_i18n( (int) $view['limit'] ) ) );
					?>
					</button>
				</form>
			</div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="crumbguard_export_log">
			<?php wp_nonce_field( 'crumbguard_export_log', '_wpnonce', true ); ?>
			<label for="crumbguard-from"><?php esc_html_e( 'From', 'crumbguard' ); ?></label>
			<input type="date" id="crumbguard-from" name="from" value="<?php echo esc_attr( $view['from'] ); ?>">
			<label for="crumbguard-to"><?php esc_html_e( 'To', 'crumbguard' ); ?></label>
			<input type="date" id="crumbguard-to" name="to" value="<?php echo esc_attr( $view['to'] ); ?>">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Download CSV', 'crumbguard' ); ?></button>
		</form>
	</div>
</div>
