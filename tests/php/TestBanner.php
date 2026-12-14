<?php
/**
 * Banner tests.
 *
 * @package Crumbguard
 */

use Crumbguard\Banner;
use Crumbguard\Context;
use Crumbguard\Installer;
use Crumbguard\Item_Repository;
use Crumbguard\Plugin;
use Crumbguard\Settings;

/**
 * Verifies the banner markup, assets and config.
 */
class TestBanner extends WP_UnitTestCase {

	/**
	 * Fresh table and settings.
	 */
	public function set_up() {
		parent::set_up();
		global $wpdb;
		Installer::activate();
		$table = Installer::items_table();
		$wpdb->query( "DELETE FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		delete_option( Settings::OPTION );
		Settings::set(
			'last_scan',
			array(
				'time'   => '2026-01-01T00:00:00+00:00',
				'pages'  => 1,
				'failed' => 0,
			)
		);
		$this->go_to( home_url( '/' ) );
	}

	/**
	 * Clean up.
	 */
	public function tear_down() {
		unset( $_COOKIE['crumbguard_consent'] );
		Context::set_scan_mode_override( null );
		parent::tear_down();
	}

	/**
	 * The Banner module registered at boot.
	 *
	 * @return Banner
	 */
	private function module(): Banner {
		foreach ( Plugin::instance()->modules() as $module ) {
			if ( $module instanceof Banner ) {
				return $module;
			}
		}
		$this->fail( 'Banner module not registered.' );
	}

	/**
	 * Output of the footer callback.
	 *
	 * @return string
	 */
	private function footer(): string {
		ob_start();
		$this->module()->print_banner();
		return (string) ob_get_clean();
	}

	/**
	 * Declared cookie fixture.
	 *
	 * @param string $name     Name.
	 * @param string $category Category.
	 */
	private function declare_cookie( string $name, string $category ): void {
		( new Item_Repository() )->upsert(
			array(
				'type'     => 'cookie',
				'name'     => $name,
				'category' => $category,
				'status'   => 'declared',
				'source'   => 'library',
			)
		);
	}

	/**
	 * Footer hook at priority 5 prints the root with banner, modal and settings button.
	 */
	public function test_banner_rendered_in_footer_on_frontend() {
		$this->assertSame( 5, has_action( 'wp_footer', array( $this->module(), 'print_banner' ) ) );
		Settings::set( 'categories_in_use', array( 'necessary', 'statistics' ) );
		$out = $this->footer();
		$this->assertStringContainsString( '<div id="crumbguard-root"', $out );
		$this->assertMatchesRegularExpression( '/<div id="crumbguard-banner" class="crumbguard-banner" role="region" aria-label="We use cookies" hidden>/', $out );
		$this->assertMatchesRegularExpression( '/<div id="crumbguard-modal" class="crumbguard-modal" role="dialog" aria-modal="true" aria-labelledby="crumbguard-modal-title" hidden>/', $out );
		$this->assertMatchesRegularExpression( '/<button type="button" id="crumbguard-settings-button" class="crumbguard-settings-button crumbguard-pos-bottom-left" aria-label="Cookie settings" hidden>/', $out );
		foreach ( array( 'accept-all', 'reject-all', 'customize', 'save', 'close' ) as $action ) {
			$this->assertStringContainsString( 'data-crumbguard-action="' . $action . '"', $out );
		}
		$this->assertSame( 2, substr_count( $out, 'data-crumbguard-action="accept-all"' ) );
		$this->assertSame( 2, substr_count( $out, 'data-crumbguard-action="reject-all"' ) );
		$this->assertStringContainsString( '<h2 id="crumbguard-modal-title"', $out );

		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'crumbguard-consent', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'crumbguard-consent', 'enqueued' ) );
		$inline = wp_scripts()->get_data( 'crumbguard-consent', 'before' );
		$this->assertStringContainsString( 'window.CrumbguardConfig={', implode( "\n", (array) $inline ) );
	}

	/**
	 * Nothing is printed in scan mode or outside front-end pages.
	 */
	public function test_banner_not_rendered_in_scan_mode() {
		Context::set_scan_mode_override( 'accepted' );
		$this->assertSame( '', $this->footer() );
		Context::set_scan_mode_override( 'none' );
		$this->assertSame( '', $this->footer() );
		Context::set_scan_mode_override( null );
		$this->assertStringContainsString( 'id="crumbguard-root"', $this->footer() );

		set_current_screen( 'dashboard' );
		$this->assertSame( '', $this->footer() );
		set_current_screen( 'front' );
	}

	/**
	 * All four categories in canonical order, never unclassified; config lists only those in use.
	 */
	public function test_modal_lists_all_categories_and_marks_unused() {
		Settings::set( 'categories_in_use', array( 'statistics', 'unclassified' ) );
		$this->declare_cookie( '_ga', 'statistics' );
		$this->declare_cookie( '_gid', 'statistics' );
		$this->declare_cookie( 'crumbguard_consent', 'necessary' );
		$this->declare_cookie( '_fbp', 'marketing' );

		$out = $this->footer();
		$this->assertSame( 4, substr_count( $out, 'data-crumbguard-category=' ) );
		$this->assertStringNotContainsString( 'data-crumbguard-category="unclassified"', $out );
		$last = -1;
		foreach ( array( 'necessary', 'preferences', 'statistics', 'marketing' ) as $cat ) {
			$pos = strpos( $out, 'data-crumbguard-category="' . $cat . '"' );
			$this->assertGreaterThan( $last, $pos, $cat );
			$last = $pos;
		}
		$this->assertStringContainsString( '<label for="crumbguard-cat-statistics"', $out );
		$this->assertStringContainsString( '<span class="crumbguard-cat-pill">Always on</span>', $out );
		$this->assertSame( 2, substr_count( $out, '<span class="crumbguard-cat-pill crumbguard-cat-pill-unused">Not used</span>' ) );
		$this->assertSame( 2, substr_count( $out, 'This website does not use these cookies right now. If that changes, we will ask you again.' ) );
		$this->assertStringContainsString( '<summary class="crumbguard-cat-summary">Show which (2)</summary>', $out );
		$this->assertStringContainsString( '<summary class="crumbguard-cat-summary">Show which (1)</summary>', $out );
		$this->assertStringContainsString( '<span class="crumbguard-item-name">_ga</span>', $out );
		$this->assertStringNotContainsString( '<span class="crumbguard-item-name">_fbp</span>', $out, 'unused categories list nothing' );

		foreach ( array( 'preferences', 'marketing' ) as $cat ) {
			preg_match( '/<input type="checkbox" id="crumbguard-cat-' . $cat . '"[^>]*>/', $out, $m );
			$this->assertStringContainsString( ' disabled', $m[0] );
			$this->assertStringNotContainsString( 'checked', $m[0] );
			$this->assertMatchesRegularExpression( '/<div class="crumbguard-cat crumbguard-cat-unused">\s*<div class="crumbguard-cat-text">\s*<div class="crumbguard-cat-head"><label for="crumbguard-cat-' . $cat . '"/', $out );
		}

		$config = Banner::config();
		$this->assertSame(
			array(
				array(
					'key'   => 'necessary',
					'count' => 1,
				),
				array(
					'key'   => 'statistics',
					'count' => 2,
				),
			),
			$config['categories']
		);
	}

	/**
	 * Several types in use: accept, reject and customise; the modal accepts the selection.
	 */
	public function test_buttons_when_optional_categories_are_used() {
		Settings::set( 'categories_in_use', array( 'necessary', 'statistics', 'marketing' ) );
		$out    = $this->footer();
		$banner = substr( $out, 0, strpos( $out, 'id="crumbguard-modal"' ) );
		$modal  = substr( $out, strpos( $out, 'id="crumbguard-modal"' ) );
		$this->assertStringContainsString( 'cookies for statistics and marketing.', $banner );
		$this->assertStringContainsString( 'data-crumbguard-action="reject-all"', $banner );
		$this->assertStringContainsString( 'data-crumbguard-action="customize">Customise<', $banner );
		$this->assertStringContainsString( 'data-crumbguard-action="save">Accept selected<', $modal );
		$this->assertStringContainsString( 'data-crumbguard-action="reject-all"', $modal );
		$this->assertStringNotContainsString( '>OK<', $out );
	}

	/**
	 * Only necessary cookies: OK and Show details in the banner, a single OK in the modal.
	 */
	public function test_buttons_when_only_necessary_is_used() {
		Settings::set( 'categories_in_use', array( 'necessary' ) );
		$out    = $this->footer();
		$banner = substr( $out, 0, strpos( $out, 'id="crumbguard-modal"' ) );
		$modal  = substr( $out, strpos( $out, 'id="crumbguard-modal"' ) );
		$this->assertStringContainsString( 'We only use necessary cookies', $banner );
		$this->assertStringContainsString( 'data-crumbguard-action="accept-all">OK<', $banner );
		$this->assertStringContainsString( 'data-crumbguard-action="customize">Show details<', $banner );
		$this->assertStringNotContainsString( 'reject-all', $out );
		$this->assertStringNotContainsString( 'data-crumbguard-action="save"', $out );
		$this->assertStringContainsString( 'data-crumbguard-action="accept-all">OK<', $modal );
		$this->assertStringContainsString( 'This website only uses necessary cookies right now.', $modal );
		$this->assertSame( 3, substr_count( $modal, 'crumbguard-cat-pill-unused' ) );
	}

	/**
	 * Necessary is checked and disabled; others are off.
	 */
	public function test_necessary_checkbox_disabled_checked() {
		Settings::set( 'categories_in_use', array( 'necessary', 'marketing' ) );
		$out = $this->footer();
		$this->assertMatchesRegularExpression( '/<input type="checkbox" id="crumbguard-cat-necessary" class="crumbguard-switch-input" data-crumbguard-category="necessary"[^>]* checked=\'checked\' disabled=\'disabled\'>/', $out );
		$this->assertMatchesRegularExpression( '/<input type="checkbox" id="crumbguard-cat-marketing" class="crumbguard-switch-input" data-crumbguard-category="marketing"[^>]*>/', $out );
		preg_match( '/<input type="checkbox" id="crumbguard-cat-marketing"[^>]*>/', $out, $m );
		$this->assertStringNotContainsString( 'checked', $m[0] );
		$this->assertStringNotContainsString( 'disabled', $m[0] );
	}

	/**
	 * Config and markup are identical with or without a consent cookie (full-page caches).
	 */
	public function test_config_contains_no_consent_specific_data() {
		Settings::set( 'categories_in_use', array( 'necessary', 'statistics' ) );
		$this->declare_cookie( '_ga', 'statistics' );
		unset( $_COOKIE['crumbguard_consent'] );
		$config = Banner::config();
		$markup = $this->footer();

		$_COOKIE['crumbguard_consent'] = wp_json_encode(
			array(
				'v'   => 1,
				'id'  => '0b5f3a2e-1111-4222-8333-444455556666',
				'ts'  => time(),
				'cat' => array( 'statistics' => true ),
			)
		);
		$this->assertEquals( $config, Banner::config() );
		$this->assertSame( wp_json_encode( $config ), wp_json_encode( Banner::config() ) );
		$this->assertSame( $markup, $this->footer() );

		$this->assertSame( array( 'version', 'rest', 'policyUrl', 'lang', 'categories', 'cookieNames', 'strings', 'position', 'wpConsentApi', 'scanMode' ), array_keys( $config ) );
		$this->assertNull( $config['scanMode'] );
		$this->assertSame( 1, $config['version'] );
		$this->assertSame( rest_url( 'crumbguard/v1/consent' ), $config['rest'] );
		$this->assertSame( 'en', $config['lang'] );
		$this->assertSame( 'bottom-left', $config['position'] );
		$this->assertFalse( $config['wpConsentApi'] );
		$this->assertSame( array( 'statistics' => array( '_ga' ) ), $config['cookieNames'] );
		$this->assertSame( 'Accept and show', $config['strings']['placeholder']['marketing']['accept'] );
		$this->assertSame( 'You have not made a choice yet.', $config['strings']['consentBox']['none'] );
	}

	/**
	 * Root opts out of TranslatePress.
	 */
	public function test_root_has_data_no_translation() {
		$this->assertMatchesRegularExpression( '/^<div id="crumbguard-root" class="crumbguard-root crumbguard-layout-card-bottom" data-no-translation style="/', ltrim( $this->footer() ) );
	}

	/**
	 * Accent colour is sanitised; garbage falls back to the default.
	 */
	public function test_accent_css_var_escaped() {
		Settings::set( 'accent_color', '#123abc' );
		$this->assertStringContainsString( 'style="--crumbguard-accent:#123abc;--crumbguard-accent-ink:#ffffff;--crumbguard-accent-text:#123abc"', $this->footer() );

		Settings::set( 'accent_color', '#ffee00' );
		$this->assertStringContainsString( '--crumbguard-accent-ink:#1c1f1a', $this->footer() );

		Settings::set( 'accent_color', 'red;"><script>alert(1)</script>' );
		$out = $this->footer();
		$this->assertStringContainsString( 'style="--crumbguard-accent:#2F4BC7;--crumbguard-accent-ink:#ffffff;--crumbguard-accent-text:#2F4BC7"', $out );
		$this->assertStringNotContainsString( '<script', $out );

		Settings::set( 'button_position', 'right' );
		$this->assertStringContainsString( 'crumbguard-settings-button crumbguard-pos-bottom-right', $this->footer() );
		Settings::set( 'button_position', '"><b>' );
		$this->assertStringContainsString( 'crumbguard-settings-button crumbguard-pos-bottom-left', $this->footer() );
	}

	/**
	 * The policy link is only printed when a policy page exists, with an escaped URL.
	 */
	public function test_policy_link() {
		$this->assertStringNotContainsString( 'Read our cookie policy', $this->footer() );
		$page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '[crumbguard_full_page]',
			)
		);
		Settings::set( 'policy_page_id', $page );
		$out = $this->footer();
		$this->assertStringContainsString( '<a class="crumbguard-link" href="' . esc_url( get_permalink( $page ) ) . '">Read our cookie policy</a>', $out );
		$this->assertSame( get_permalink( $page ), Banner::config()['policyUrl'] );
	}

	/**
	 * In scan mode the config carries the mode and the scan agent is enqueued in the head; never otherwise.
	 */
	public function test_scan_agent_and_scan_mode_only_in_scan_mode() {
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'crumbguard-consent', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'crumbguard-scan-agent', 'enqueued' ) );
		wp_dequeue_script( 'crumbguard-consent' );

		foreach ( array( 'none', 'accepted' ) as $mode ) {
			Context::set_scan_mode_override( $mode );
			$this->assertSame( $mode, Banner::config()['scanMode'] );
			$this->module()->enqueue();
			$this->assertTrue( wp_script_is( 'crumbguard-scan-agent', 'enqueued' ) );
			$agent = wp_scripts()->registered['crumbguard-scan-agent'];
			$this->assertStringEndsWith( 'assets/js/scan-agent.js', $agent->src );
			$this->assertArrayNotHasKey( 'group', $agent->extra, 'printed in the head' );
			$this->assertTrue( $this->module()->mark_own_script( array( 'id' => 'crumbguard-scan-agent-js' ) )['data-crumbguard-ignore'] );
			wp_dequeue_script( 'crumbguard-scan-agent' );
			wp_deregister_script( 'crumbguard-scan-agent' );
		}
	}

	/**
	 * Our script tags and their inline config carry the JS optimiser opt-outs.
	 */
	public function test_own_scripts_carry_optimizer_opt_outs() {
		$this->module()->enqueue();
		$html = get_echo( 'wp_print_scripts', array( 'crumbguard-consent' ) );
		$this->assertSame( 2, preg_match_all( '#<script\b[^>]*>#', $html, $tags ) );
		foreach ( $tags[0] as $tag ) {
			foreach ( array( 'data-crumbguard-ignore', 'data-cfasync="false"', 'data-no-optimize="1"', 'data-no-defer="1"', 'data-no-minify="1"', 'nowprocket' ) as $attribute ) {
				$this->assertStringContainsString( $attribute, $tag );
			}
		}
		wp_dequeue_script( 'crumbguard-consent' );

		// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Markup fixture.
		$bare = "<script id=\"crumbguard-consent-js-before\">window.CrumbguardConfig={};</script>\n<script src=\"/consent.js\" id=\"crumbguard-consent-js\"></script>\n";
		$out  = $this->module()->mark_own_tag( $bare, 'crumbguard-consent' );
		$this->assertSame( 2, substr_count( $out, 'data-cfasync="false"' ) );
		$this->assertSame( $out, $this->module()->mark_own_tag( $out, 'crumbguard-consent' ), 'Already marked tags are left alone.' );
		$this->assertSame( $bare, $this->module()->mark_own_tag( $bare, 'jquery' ) );

		$this->assertContains( 'crumbguard-consent', $this->module()->rocket_exclusions( array( 'x' ) ) );
		$this->assertContains( 'x', $this->module()->rocket_exclusions( array( 'x' ) ) );
		$this->assertNull( $this->module()->rocket_exclusions( null ) );
	}

	/**
	 * Accent used as text on white falls back to a readable shade; the declaration gets the same vars.
	 */
	public function test_accent_text_is_readable_on_white() {
		$this->assertSame( '#2F4BC7', Banner::accent_text( '#2F4BC7' ) );
		$this->assertSame( '#7048ef', Banner::accent_text( '#7048ef' ) );
		$light = Banner::accent_text( '#ffd400' );
		$this->assertNotSame( '#ffd400', $light );
		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $light );
		$this->assertNotSame( '#ffffff', Banner::accent_text( '#ffffff' ) );
		$this->assertSame( '#1c1f1a', Banner::accent_text( 'nope' ) );

		Settings::set( 'accent_color', '#ffd400' );
		$this->assertStringContainsString( '--crumbguard-accent-text:' . $light, $this->footer() );
		$this->assertStringContainsString( '--crumbguard-accent:#ffd400;--crumbguard-accent-ink:#1c1f1a;--crumbguard-accent-text:' . $light, \Crumbguard\Declaration::render_table() );
		$this->assertStringContainsString( '--crumbguard-accent-text:' . $light, \Crumbguard\Declaration::render_full_page() );
	}

	/**
	 * A category in use only through a blocked domain shows no "0 cookies" count.
	 */
	public function test_zero_count_is_not_shown() {
		Settings::set( 'categories_in_use', array( 'marketing' ) );
		$out = $this->footer();
		$this->assertStringContainsString( 'data-crumbguard-category="marketing"', $out );
		$this->assertStringNotContainsString( '0 items', $out );
		$this->assertStringNotContainsString( 'Show which (0)', $out );
		$this->assertMatchesRegularExpression( '/<label for="crumbguard-cat-marketing" class="crumbguard-cat-name">[^<]*<\/label>\s*<\/div>/', $out );
	}

	/**
	 * Layout and settings-button options reach the markup; old left/right values keep working.
	 */
	public function test_layout_and_button_options() {
		$this->assertStringContainsString( 'crumbguard-layout-card-bottom', $this->footer() );
		$this->assertStringContainsString( 'crumbguard-settings-button crumbguard-pos-bottom-left', $this->footer() );

		Settings::set( 'banner_layout', 'bar-top' );
		Settings::set( 'button_position', 'top-right' );
		$out = $this->footer();
		$this->assertStringContainsString( 'crumbguard-layout-bar-top', $out );
		$this->assertStringContainsString( 'crumbguard-settings-button crumbguard-pos-top-right', $out );

		Settings::set( 'button_position', 'right' );
		$this->assertStringContainsString( 'crumbguard-pos-bottom-right', $this->footer() );

		Settings::set( 'banner_layout', '"><b>' );
		$this->assertStringContainsString( 'crumbguard-layout-card-bottom', $this->footer() );

		Settings::set( 'show_button', false );
		$this->assertStringNotContainsString( 'id="crumbguard-settings-button"', $this->footer() );
	}
}
