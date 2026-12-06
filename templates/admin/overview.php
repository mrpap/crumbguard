<?php
/**
 * Overview admin template.
 *
 * @package Crumbguard
 *
 * @var array $view Variables from Overview_Page::render().
 */

use Crumbguard\Admin\Menu;
use Crumbguard\Duration;
use Crumbguard\Item_Repository;
use Crumbguard\Texts;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from Menu::render(), so these are locals.

$crumbguard_action   = admin_url( 'admin-post.php' );
$crumbguard_form_cat = static function ( string $name, string $selected, string $form = '', bool $with_unclassified = true ): void {
	$attr = '' !== $form ? ' form="' . esc_attr( $form ) . '"' : '';
	echo '<select name="' . esc_attr( $name ) . '"' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	foreach ( Item_Repository::CATEGORIES as $crumbguard_cat ) {
		if ( ! $with_unclassified && 'unclassified' === $crumbguard_cat ) {
			continue;
		}
		echo '<option value="' . esc_attr( $crumbguard_cat ) . '"' . selected( $selected, $crumbguard_cat, false ) . '>' . esc_html( Texts::category_label( $crumbguard_cat ) ) . '</option>';
	}
	echo '</select>';
};
?>
<div class="wrap crumbguard-admin">
	<h1><?php esc_html_e( 'Cookies', 'crumbguard' ); ?></h1>

	<?php if ( empty( $view['library_ok'] ) ) : ?>
		<div class="crumbguard-inline-message crumbguard-inline-error" role="alert"><?php esc_html_e( 'Cookie library could not be loaded; blocking of known services is disabled.', 'crumbguard' ); ?></div>
	<?php endif; ?>
	<?php if ( $view['updated'] ) : ?>
		<div class="crumbguard-inline-message crumbguard-inline-success" role="status"><?php esc_html_e( 'Saved.', 'crumbguard' ); ?></div>
	<?php endif; ?>

	<?php if ( empty( $view['live'] ) ) : ?>
		<div class="crumbguard-inline-message crumbguard-not-live" role="status"><?php esc_html_e( 'Not active yet: the banner and blocking start when a scan has finished. Until then visitors see the website as usual.', 'crumbguard' ); ?></div>
	<?php endif; ?>

	<?php if ( ! $view['has_scan'] ) : ?>
		<div class="card crumbguard-first-run">
			<h2><?php esc_html_e( 'Scan your website', 'crumbguard' ); ?></h2>
			<p><?php esc_html_e( 'The scan visits your pages, finds the cookies and scripts they use and builds your cookie declaration.', 'crumbguard' ); ?></p>
			<p><button type="button" class="button button-primary button-hero" data-crumbguard-scan><?php esc_html_e( 'Scan your website', 'crumbguard' ); ?></button></p>
			<div id="crumbguard-scan-progress" hidden></div>
		</div>
	<?php else : ?>
		<div class="crumbguard-header">
			<button type="button" class="button button-primary" data-crumbguard-scan><?php esc_html_e( 'Rescan website', 'crumbguard' ); ?></button>
			<span class="crumbguard-last-scan">
				<?php
				if ( $view['scan_failed'] ) {
					esc_html_e( 'Last scan failed', 'crumbguard' );
				} else {
					/* translators: 1: date and time, 2: number of pages. */
					echo esc_html( sprintf( _n( 'Last scan: %1$s · %2$d page', 'Last scan: %1$s · %2$d pages', $view['pages'], 'crumbguard' ), $view['when'], $view['pages'] ) );
					if ( $view['failed'] > 0 ) {
						/* translators: %d: number of pages that failed. */
						echo esc_html( ' · ' . sprintf( __( '%d failed', 'crumbguard' ), $view['failed'] ) );
					}
				}
				?>
			</span>
		</div>
		<div id="crumbguard-scan-progress" class="card" hidden></div>

		<?php if ( $view['rescan'] ) : ?>
			<p class="crumbguard-rescan"><?php esc_html_e( 'Rescan recommended: plugins or the theme have changed since the last scan.', 'crumbguard' ); ?></p>
		<?php endif; ?>

		<?php if ( ! $view['scan_failed'] ) : ?>
			<p class="crumbguard-status" data-crumbguard-leaks="<?php echo esc_attr( (string) $view['leak_count'] ); ?>">
				<?php
				$crumbguard_parts = array();
				if ( $view['needs_review'] > 0 ) {
					/* translators: %d: number of items that need a decision. */
					$crumbguard_parts[] = sprintf( _n( '%d item needs your decision', '%d items need your decision', $view['needs_review'], 'crumbguard' ), $view['needs_review'] );
				} elseif ( 0 === $view['leak_count'] ) {
					$crumbguard_parts[] = __( 'All clear', 'crumbguard' );
				}
				if ( $view['leak_count'] > 0 ) {
					/* translators: %d: number of cookies set before consent. */
					$crumbguard_parts[] = sprintf( _n( '%d set before consent', '%d set before consent', $view['leak_count'], 'crumbguard' ), $view['leak_count'] );
				}
				/* translators: %d: number of declared cookies, storage items and services. */
				$crumbguard_parts[] = sprintf( _n( '%d declared', '%d declared', $view['declared'], 'crumbguard' ), $view['declared'] );
				if ( $view['blocked'] ) {
					/* translators: %s: list of service names. */
					$crumbguard_parts[] = sprintf( __( 'waiting for consent: %s', 'crumbguard' ), implode( ', ', $view['blocked'] ) );
				}
				echo '<strong>' . esc_html( array_shift( $crumbguard_parts ) ) . '</strong>';
				echo esc_html( $crumbguard_parts ? ' · ' . implode( ' · ', $crumbguard_parts ) : '' );
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( $view['decisions'] ) : ?>
		<h2><?php esc_html_e( 'Needs your decision', 'crumbguard' ); ?></h2>
		<?php
		foreach ( $view['decisions'] as $crumbguard_card ) :
			$crumbguard_row = $crumbguard_card['row'];
			?>
			<div class="card crumbguard-card crumbguard-decision">
				<h3><?php echo esc_html( $crumbguard_row['name'] ); ?> <span class="crumbguard-type"><?php echo esc_html( 'domain' === $crumbguard_row['type'] ? __( 'External service', 'crumbguard' ) : ( 'storage' === $crumbguard_row['type'] ? __( 'Storage', 'crumbguard' ) : __( 'Cookie', 'crumbguard' ) ) ); ?></span></h3>
				<p><?php echo esc_html( $crumbguard_card['text'] ); ?></p>
				<form method="post" action="<?php echo esc_url( $crumbguard_action ); ?>" class="crumbguard-choices">
					<input type="hidden" name="action" value="crumbguard_save_item">
					<input type="hidden" name="id" value="<?php echo esc_attr( (string) $crumbguard_row['id'] ); ?>">
					<?php wp_nonce_field( 'crumbguard_save_item', '_wpnonce', true ); ?>
					<?php foreach ( array( 'necessary', 'preferences', 'statistics', 'marketing' ) as $crumbguard_cat ) : ?>
						<button type="submit" class="button" name="category" value="<?php echo esc_attr( $crumbguard_cat ); ?>"><?php echo esc_html( Texts::category_label( $crumbguard_cat ) ); ?></button>
					<?php endforeach; ?>
				</form>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( $view['leak_rows'] ) : ?>
		<h2><?php esc_html_e( 'Set before consent', 'crumbguard' ); ?></h2>
		<?php foreach ( $view['leak_rows'] as $crumbguard_card ) : ?>
			<div class="card crumbguard-card crumbguard-leak-card">
				<h3><span class="dashicons dashicons-warning crumbguard-leak" aria-hidden="true"></span> <?php echo esc_html( $crumbguard_card['row']['name'] ); ?></h3>
				<p><?php echo esc_html( $crumbguard_card['text'] ); ?></p>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( $view['groups'] ) : ?>
		<h2><?php esc_html_e( 'Cookies and services', 'crumbguard' ); ?></h2>
		<table class="widefat crumbguard-items">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'crumbguard' ); ?></th>
					<th><?php esc_html_e( 'Provider', 'crumbguard' ); ?></th>
					<th><?php esc_html_e( 'Duration', 'crumbguard' ); ?></th>
					<th><span class="screen-reader-text"><?php esc_html_e( 'Edit', 'crumbguard' ); ?></span></th>
				</tr>
			</thead>
			<?php foreach ( $view['groups'] as $crumbguard_cat => $crumbguard_rows ) : ?>
			<tbody>
				<tr class="crumbguard-group-row"><th colspan="4" scope="rowgroup"><?php echo esc_html( Texts::category_label( $crumbguard_cat ) . ' · ' . Texts::category_count( count( $crumbguard_rows ) ) ); ?></th></tr>
				<?php
				foreach ( $crumbguard_rows as $crumbguard_row ) :
					$crumbguard_form    = 'crumbguard-item-' . (int) $crumbguard_row['id'];
					$crumbguard_purpose = is_array( $crumbguard_row['purpose_override'] ) ? $crumbguard_row['purpose_override'] : array();
					$crumbguard_type    = Texts::type_label( (string) $crumbguard_row['type'] );
					?>
				<tr>
					<td>
						<strong><?php echo esc_html( $crumbguard_row['name'] ); ?></strong>
						<?php if ( '' !== $crumbguard_type ) : ?>
							<span class="crumbguard-type"><?php echo esc_html( $crumbguard_type ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $crumbguard_row['provider'] ); ?></td>
					<td><?php echo esc_html( 'domain' === $crumbguard_row['type'] ? '' : Duration::label( Duration::decode( $crumbguard_row['duration'] ) ) ); ?></td>
					<td>
						<details class="crumbguard-edit">
							<summary><?php esc_html_e( 'Edit', 'crumbguard' ); ?></summary>
							<form id="<?php echo esc_attr( $crumbguard_form ); ?>" method="post" action="<?php echo esc_url( $crumbguard_action ); ?>">
								<input type="hidden" name="action" value="crumbguard_save_item">
								<input type="hidden" name="id" value="<?php echo esc_attr( (string) $crumbguard_row['id'] ); ?>">
								<?php wp_nonce_field( 'crumbguard_save_item', '_wpnonce', true ); ?>
								<p><label><?php esc_html_e( 'Category', 'crumbguard' ); ?><br><?php $crumbguard_form_cat( 'category', (string) $crumbguard_row['category'] ); ?></label></p>
								<?php if ( 'domain' !== $crumbguard_row['type'] ) : ?>
									<p><label><?php esc_html_e( 'Purpose (Swedish)', 'crumbguard' ); ?><br>
										<textarea name="purpose_sv" rows="2" class="large-text"><?php echo esc_textarea( isset( $crumbguard_purpose['sv'] ) ? $crumbguard_purpose['sv'] : '' ); ?></textarea></label></p>
									<p><label><?php esc_html_e( 'Purpose (English)', 'crumbguard' ); ?><br>
										<textarea name="purpose_en" rows="2" class="large-text"><?php echo esc_textarea( isset( $crumbguard_purpose['en'] ) ? $crumbguard_purpose['en'] : '' ); ?></textarea></label></p>
									<p class="description"><?php esc_html_e( 'Leave both empty to use the standard description.', 'crumbguard' ); ?></p>
								<?php endif; ?>
								<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'crumbguard' ); ?></button></p>
							</form>
							<?php if ( 'manual' === $crumbguard_row['source'] ) : ?>
								<form method="post" action="<?php echo esc_url( $crumbguard_action ); ?>">
									<input type="hidden" name="action" value="crumbguard_delete_item">
									<input type="hidden" name="id" value="<?php echo esc_attr( (string) $crumbguard_row['id'] ); ?>">
									<?php wp_nonce_field( 'crumbguard_delete_item', '_wpnonce', true ); ?>
									<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Delete', 'crumbguard' ); ?></button>
								</form>
							<?php endif; ?>
						</details>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
			<?php endforeach; ?>
		</table>
	<?php endif; ?>
</div>
