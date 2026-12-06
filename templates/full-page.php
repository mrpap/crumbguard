<?php
/**
 * Full cookie policy page.
 *
 * @package Crumbguard
 *
 * @var array $crumbguard_data Prepared by Declaration::render_full_page().
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from Declaration, so these are locals.

$crumbguard_show    = $crumbguard_data['show'];
$crumbguard_consent = $crumbguard_data['consent'];
?>
<div class="crumbguard-decl crumbguard-decl-full" data-no-translation style="<?php echo esc_attr( $crumbguard_data['style'] ); ?>">
<?php foreach ( array( 'what', 'how' ) as $crumbguard_key ) : ?>
	<?php if ( $crumbguard_show[ $crumbguard_key ] ) : ?>
	<section class="crumbguard-section crumbguard-section-<?php echo esc_attr( $crumbguard_key ); ?>">
		<h2 class="crumbguard-section-title"><?php echo esc_html( $crumbguard_data['sections'][ $crumbguard_key ]['title'] ); ?></h2>
		<p><?php echo $crumbguard_data['bodies'][ $crumbguard_key ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, then wp_kses. ?></p>
	</section>
	<?php endif; ?>
<?php endforeach; ?>
	<section class="crumbguard-section crumbguard-section-declaration">
<?php echo $crumbguard_data['table_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by templates/cookies-table-inner.php, which escapes every value. ?>
	</section>
<?php foreach ( array( 'manage', 'legal', 'rights' ) as $crumbguard_key ) : ?>
	<?php if ( $crumbguard_show[ $crumbguard_key ] ) : ?>
	<section class="crumbguard-section crumbguard-section-<?php echo esc_attr( $crumbguard_key ); ?>">
		<h2 class="crumbguard-section-title"><?php echo esc_html( $crumbguard_data['sections'][ $crumbguard_key ]['title'] ); ?></h2>
		<p><?php echo $crumbguard_data['bodies'][ $crumbguard_key ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, then wp_kses. ?></p>
	</section>
	<?php endif; ?>
<?php endforeach; ?>
<?php if ( $crumbguard_show['consent'] ) : ?>
	<div class="crumbguard-consent-box" data-crumbguard-consent-status>
		<h2 class="crumbguard-section-title"><?php echo esc_html( $crumbguard_consent['title'] ); ?></h2>
		<p class="crumbguard-consent-text" data-crumbguard-consent-text></p>
		<div class="crumbguard-consent-actions">
			<button type="button" class="crumbguard-btn crumbguard-btn-outline wp-element-button" data-crumbguard-action="withdraw"><?php echo esc_html( $crumbguard_consent['withdraw'] ); ?></button>
			<button type="button" class="crumbguard-btn crumbguard-btn-primary wp-element-button" data-crumbguard-action="change"><?php echo esc_html( $crumbguard_consent['change'] ); ?></button>
		</div>
	</div>
<?php endif; ?>
</div>
