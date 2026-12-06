<?php
/**
 * Cookie table only.
 *
 * @package Crumbguard
 *
 * @var array $crumbguard_data Prepared by Declaration::render_table().
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from Declaration, so these are locals.
?>
<div class="crumbguard-decl" data-no-translation style="<?php echo esc_attr( $crumbguard_data['style'] ); ?>">
<?php echo $crumbguard_data['table_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by templates/cookies-table-inner.php, which escapes every value. ?>
</div>
