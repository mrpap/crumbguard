<?php
/**
 * Declaration heading and tables.
 *
 * @package Crumbguard
 *
 * @var array $crumbguard_data Prepared by Declaration::table_data().
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from Declaration, so these are locals.

$crumbguard_texts = $crumbguard_data['texts'];
?>
<div class="crumbguard-declaration">
	<h2 class="crumbguard-decl-title"><?php echo esc_html( $crumbguard_texts['title'] ); ?></h2>
	<?php if ( '' !== $crumbguard_data['updated'] ) : ?>
		<p class="crumbguard-updated"><?php echo esc_html( $crumbguard_data['updated'] ); ?></p>
	<?php endif; ?>
	<?php foreach ( $crumbguard_data['groups'] as $crumbguard_group ) : ?>
		<h3 class="crumbguard-group-title"><?php echo esc_html( $crumbguard_group['label'] ); ?> <span class="crumbguard-group-count"><?php echo esc_html( \Crumbguard\Texts::category_count( $crumbguard_group['count'] ) ); ?></span></h3>
		<p class="crumbguard-group-desc"><?php echo esc_html( $crumbguard_group['description'] ); ?></p>
		<table class="crumbguard-table">
			<thead>
				<tr>
					<th scope="col"><?php echo esc_html( $crumbguard_texts['name'] ); ?></th>
					<th scope="col"><?php echo esc_html( $crumbguard_texts['provider'] ); ?></th>
					<th scope="col"><?php echo esc_html( $crumbguard_texts['purpose'] ); ?></th>
					<th scope="col"><?php echo esc_html( $crumbguard_texts['duration'] ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $crumbguard_group['rows'] as $crumbguard_row ) : ?>
				<tr>
					<td data-label="<?php echo esc_attr( $crumbguard_texts['name'] ); ?>"><code><?php echo esc_html( $crumbguard_row['name'] ); ?></code><?php $crumbguard_type = \Crumbguard\Texts::type_label( isset( $crumbguard_row['type'] ) ? $crumbguard_row['type'] : 'cookie' ); ?><?php echo '' !== $crumbguard_type ? ' <span class="crumbguard-type">' . esc_html( $crumbguard_type ) . '</span>' : ''; ?></td>
					<td data-label="<?php echo esc_attr( $crumbguard_texts['provider'] ); ?>"><?php echo esc_html( $crumbguard_row['provider'] ); ?></td>
					<td data-label="<?php echo esc_attr( $crumbguard_texts['purpose'] ); ?>"><?php echo esc_html( $crumbguard_row['purpose'] ); ?></td>
					<td data-label="<?php echo esc_attr( $crumbguard_texts['duration'] ); ?>"><?php echo esc_html( $crumbguard_row['duration'] ); ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endforeach; ?>
	<?php if ( '' !== $crumbguard_data['settings_link'] ) : ?>
		<p class="crumbguard-settings-link"><a href="#cookie-settings" class="crumbguard-open-settings"><?php echo esc_html( $crumbguard_data['settings_link'] ); ?></a></p>
	<?php endif; ?>
</div>
