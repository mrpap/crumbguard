<?php
/**
 * Banner, preferences modal and settings button. Hidden until consent.js reveals them.
 *
 * @package Crumbguard
 *
 * @var array $crumbguard_data Prepared by Banner::render().
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from Banner::render(), so these are locals.

$crumbguard_texts = $crumbguard_data['texts'];
?>
<div id="crumbguard-root" class="crumbguard-root crumbguard-layout-<?php echo esc_attr( $crumbguard_data['layout'] ); ?>" data-no-translation style="<?php echo esc_attr( $crumbguard_data['style'] ); ?>">
<div id="crumbguard-banner" class="crumbguard-banner" role="region" aria-label="<?php echo esc_attr( $crumbguard_texts['title'] ); ?>" hidden>
	<div class="crumbguard-card">
		<div class="crumbguard-banner-body">
			<div class="crumbguard-banner-text">
				<h2 class="crumbguard-title"><?php echo esc_html( $crumbguard_texts['title'] ); ?></h2>
				<p class="crumbguard-text"><?php echo $crumbguard_data['policy_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts, then wp_kses. ?></p>
			</div>
			<div class="crumbguard-actions">
				<?php if ( $crumbguard_data['some_used'] ) : ?>
				<div class="crumbguard-actions-row">
					<button type="button" class="crumbguard-btn crumbguard-btn-primary" data-crumbguard-action="accept-all"><?php echo esc_html( $crumbguard_texts['accept_all'] ); ?></button>
					<button type="button" class="crumbguard-btn crumbguard-btn-primary" data-crumbguard-action="reject-all"><?php echo esc_html( $crumbguard_texts['reject_all'] ); ?></button>
				</div>
				<button type="button" class="crumbguard-btn crumbguard-btn-outline" data-crumbguard-action="customize"><?php echo esc_html( $crumbguard_texts['customize'] ); ?></button>
				<?php else : ?>
				<button type="button" class="crumbguard-btn crumbguard-btn-primary" data-crumbguard-action="accept-all"><?php echo esc_html( $crumbguard_texts['ok'] ); ?></button>
				<button type="button" class="crumbguard-btn crumbguard-btn-outline" data-crumbguard-action="customize"><?php echo esc_html( $crumbguard_texts['details'] ); ?></button>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
<div id="crumbguard-modal" class="crumbguard-modal" role="dialog" aria-modal="true" aria-labelledby="crumbguard-modal-title" hidden>
	<div class="crumbguard-dialog">
		<div class="crumbguard-modal-head">
			<h2 id="crumbguard-modal-title" class="crumbguard-title"><?php echo esc_html( $crumbguard_texts['modal_title'] ); ?></h2>
			<button type="button" class="crumbguard-close" data-crumbguard-action="close" aria-label="<?php echo esc_attr( $crumbguard_texts['close'] ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
		</div>
		<p class="crumbguard-intro"><?php echo esc_html( $crumbguard_data['modal_intro'] ); ?></p>
		<div class="crumbguard-cats">
			<?php foreach ( $crumbguard_data['rows'] as $crumbguard_row ) : ?>
				<?php
				$crumbguard_id    = 'crumbguard-cat-' . $crumbguard_row['key'];
				$crumbguard_class = $crumbguard_row['locked'] ? ' crumbguard-cat-locked' : ( $crumbguard_row['used'] ? '' : ' crumbguard-cat-unused' );
				$crumbguard_state = $crumbguard_row['locked'] ? ' checked disabled' : ( $crumbguard_row['used'] ? '' : ' disabled' );
				$crumbguard_pill  = '';
				if ( $crumbguard_row['locked'] ) {
					$crumbguard_pill = ' <span class="crumbguard-cat-pill">' . esc_html( $crumbguard_texts['always_on'] ) . '</span>';
				} elseif ( ! $crumbguard_row['used'] ) {
					$crumbguard_pill = ' <span class="crumbguard-cat-pill crumbguard-cat-pill-unused">' . esc_html( $crumbguard_texts['not_used'] ) . '</span>';
				}
				$crumbguard_note = $crumbguard_row['used'] ? '' : ' <span class="crumbguard-cat-note">' . esc_html( $crumbguard_texts['not_used_note'] ) . '</span>';
				?>
			<div class="crumbguard-cat<?php echo esc_attr( $crumbguard_class ); ?>">
				<div class="crumbguard-cat-text">
					<div class="crumbguard-cat-head"><label for="<?php echo esc_attr( $crumbguard_id ); ?>" class="crumbguard-cat-name"><?php echo esc_html( $crumbguard_row['label'] ); ?></label><?php echo $crumbguard_pill; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped text above. ?></div>
					<p id="<?php echo esc_attr( $crumbguard_id . '-desc' ); ?>" class="crumbguard-cat-desc"><?php echo esc_html( $crumbguard_row['description'] ) . $crumbguard_note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Note built from escaped text above. ?></p>
					<?php if ( $crumbguard_row['items'] ) : ?>
					<details class="crumbguard-cat-items">
						<summary class="crumbguard-cat-summary"><?php echo esc_html( $crumbguard_row['summary'] ); ?></summary>
						<ul class="crumbguard-item-list">
							<?php foreach ( $crumbguard_row['items'] as $crumbguard_item ) : ?>
							<li class="crumbguard-item"><span class="crumbguard-item-name"><?php echo esc_html( $crumbguard_item['name'] ); ?></span><span class="crumbguard-item-provider"><?php echo esc_html( $crumbguard_item['provider'] ); ?></span><span class="crumbguard-item-detail"><?php echo esc_html( $crumbguard_item['detail'] ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					</details>
					<?php endif; ?>
				</div>
				<span class="crumbguard-switch"><input type="checkbox" id="<?php echo esc_attr( $crumbguard_id ); ?>" class="crumbguard-switch-input" data-crumbguard-category="<?php echo esc_attr( $crumbguard_row['key'] ); ?>" aria-describedby="<?php echo esc_attr( $crumbguard_id . '-desc' ); ?>"<?php echo $crumbguard_state; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attribute strings. ?>><span class="crumbguard-switch-track" aria-hidden="true"></span></span>
			</div>
			<?php endforeach; ?>
		</div>
		<div class="crumbguard-modal-actions">
			<?php if ( $crumbguard_data['some_used'] ) : ?>
			<button type="button" class="crumbguard-btn crumbguard-btn-outline" data-crumbguard-action="save"><?php echo esc_html( $crumbguard_texts['save'] ); ?></button>
			<button type="button" class="crumbguard-btn crumbguard-btn-primary" data-crumbguard-action="reject-all"><?php echo esc_html( $crumbguard_texts['reject_all'] ); ?></button>
			<button type="button" class="crumbguard-btn crumbguard-btn-primary" data-crumbguard-action="accept-all"><?php echo esc_html( $crumbguard_texts['accept_all'] ); ?></button>
			<?php else : ?>
			<button type="button" class="crumbguard-btn crumbguard-btn-primary" data-crumbguard-action="accept-all"><?php echo esc_html( $crumbguard_texts['ok'] ); ?></button>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php if ( $crumbguard_data['show_button'] ) : ?>
<button type="button" id="crumbguard-settings-button" class="crumbguard-settings-button crumbguard-pos-<?php echo esc_attr( $crumbguard_data['position'] ); ?>" aria-label="<?php echo esc_attr( $crumbguard_texts['settings_button'] ); ?>" hidden><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12.3A9 9 0 1 1 11.7 3a3 3 0 0 0 3.8 3.8 3 3 0 0 0 3.7 3.7 3 3 0 0 0 1.8 1.8Z"/><circle cx="8.5" cy="10.5" r="1" fill="currentColor"/><circle cx="12" cy="15.5" r="1" fill="currentColor"/><circle cx="16" cy="13" r="1" fill="currentColor"/><circle cx="9" cy="16" r="0.6" fill="currentColor"/></svg></button>
<?php endif; ?>
</div>
