<?php
/**
 * Gutenberg block tests.
 *
 * @package Crumbguard
 */

use Crumbguard\Settings;

/**
 * Verifies block registration and server-side rendering.
 */
class TestBlocks extends WP_UnitTestCase {

	/**
	 * Fixed settings.
	 */
	public function set_up() {
		parent::set_up();
		update_option( Settings::OPTION, array() );
		Settings::set( 'company_name', 'Acme AB' );
	}

	/**
	 * Both blocks are registered with their editor script.
	 */
	public function test_blocks_registered() {
		$registry = WP_Block_Type_Registry::get_instance();
		$this->assertTrue( $registry->is_registered( 'crumbguard/full-page' ) );
		$this->assertTrue( $registry->is_registered( 'crumbguard/cookies-table' ) );
		$this->assertTrue( wp_script_is( 'crumbguard-blocks', 'registered' ) );
		$block = $registry->get_registered( 'crumbguard/full-page' );
		$this->assertSame( array( 'crumbguard-blocks' ), $block->editor_script_handles );
	}

	/**
	 * Toggles hide sections.
	 */
	public function test_full_page_block_render_respects_toggles() {
		$all = render_block(
			array(
				'blockName'    => 'crumbguard/full-page',
				'attrs'        => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		$this->assertStringContainsString( 'crumbguard-section-legal', $all );
		$this->assertStringContainsString( 'crumbguard-section-what', $all );

		$some = render_block(
			array(
				'blockName'    => 'crumbguard/full-page',
				'attrs'        => array( 'showLegal' => false ),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		$this->assertStringNotContainsString( 'crumbguard-section-legal', $some );
		$this->assertStringContainsString( 'crumbguard-section-what', $some );
		$this->assertStringContainsString( 'wp-block-crumbguard-full-page', $some );
	}

	/**
	 * A string "false" attribute counts as false.
	 */
	public function test_string_false_attribute_hides_section() {
		$html = render_block(
			array(
				'blockName'    => 'crumbguard/full-page',
				'attrs'        => array( 'showLegal' => 'false' ),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		$this->assertStringNotContainsString( 'crumbguard-section-legal', $html );
	}

	/**
	 * Table block renders the table and optional settings link.
	 */
	public function test_table_block_render() {
		$block = array(
			'blockName'    => 'crumbguard/cookies-table',
			'attrs'        => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
		$html  = render_block( $block );
		$this->assertStringContainsString( 'wp-block-crumbguard-cookies-table', $html );
		$this->assertStringContainsString( 'crumbguard-decl', $html );
		$this->assertStringNotContainsString( 'crumbguard-open-settings', $html );

		$block['attrs'] = array( 'showSettingsLink' => true );
		$this->assertStringContainsString( 'crumbguard-open-settings', render_block( $block ) );
	}
}
