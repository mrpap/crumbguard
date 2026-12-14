<?php
/**
 * Settings tests.
 *
 * @package Crumbguard
 */

use Crumbguard\Settings;

/**
 * Verifies the settings store.
 */
class TestSettings extends WP_UnitTestCase {

	/**
	 * Defaults apply when nothing is stored.
	 */
	public function test_defaults() {
		delete_option( 'crumbguard_settings' );
		$this->assertSame( '#2F4BC7', Settings::get( 'accent_color' ) );
		$this->assertSame( array( 'necessary' ), Settings::get( 'categories_in_use' ) );
		$this->assertSame( get_bloginfo( 'name' ), Settings::get( 'company_name' ) );
		$this->assertSame( 1, Settings::get( 'consent_version' ) );
	}

	/**
	 * Values persist.
	 */
	public function test_set_persists() {
		Settings::set( 'button_position', 'top-right' );
		$this->assertSame( 'top-right', Settings::get( 'button_position' ) );
		$this->assertSame( 'top-right', Settings::all()['button_position'] );
		$this->assertSame( 'top-right', get_option( 'crumbguard_settings' )['button_position'] );
	}

	/**
	 * Unknown keys are rejected.
	 */
	public function test_unknown_key_throws() {
		$this->expectException( InvalidArgumentException::class );
		Settings::set( 'nope', 1 );
	}

	/**
	 * Unknown keys are rejected on read.
	 */
	public function test_unknown_key_get_throws() {
		$this->expectException( InvalidArgumentException::class );
		Settings::get( 'nope' );
	}

	/**
	 * The plugin goes live after the first scan that read at least one page.
	 */
	public function test_is_live_after_first_scan_with_a_read_page() {
		Settings::set( 'last_scan', array() );
		$this->assertFalse( Settings::is_live(), 'no scan yet' );
		Settings::set(
			'last_scan',
			array(
				'time'   => '2026-12-03T10:00:00+00:00',
				'pages'  => 3,
				'failed' => 3,
			)
		);
		$this->assertFalse( Settings::is_live(), 'every page failed' );
		Settings::set(
			'last_scan',
			array(
				'time'   => '2026-12-03T10:00:00+00:00',
				'pages'  => 3,
				'failed' => 2,
			)
		);
		$this->assertTrue( Settings::is_live(), 'one page read' );
	}
}
