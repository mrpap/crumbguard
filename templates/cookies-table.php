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
<?php Crumbguard\Declaration::print_table_inner( $crumbguard_data['table'] ); ?>
</div>
