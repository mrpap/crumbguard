<?php
/**
 * Elementor widget: cookie table.
 *
 * @package Crumbguard
 */

namespace Crumbguard\Elementor;

use Crumbguard\Declaration;

defined( 'ABSPATH' ) || exit;

/**
 * Renders only the cookie declaration table.
 */
class Cookies_Table_Widget extends \Elementor\Widget_Base {

	/**
	 * Widget name.
	 */
	public function get_name() {
		return 'crumbguard-cookies-table';
	}

	/**
	 * Widget title.
	 */
	public function get_title() {
		return esc_html__( 'Cookie table', 'crumbguard' );
	}

	/**
	 * Widget icon.
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Panel categories.
	 */
	public function get_categories() {
		return array( 'crumbguard' );
	}

	/**
	 * Search keywords.
	 */
	public function get_keywords() {
		return array( 'cookie', 'cookies', 'table', 'declaration' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => esc_html__( 'Table', 'crumbguard' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'show_settings_link',
			array(
				'label'        => esc_html__( 'Show settings link', 'crumbguard' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Show', 'crumbguard' ),
				'label_off'    => esc_html__( 'Hide', 'crumbguard' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Style', 'crumbguard' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => esc_html__( 'Heading typography', 'crumbguard' ),
				'selector' => '{{WRAPPER}} .crumbguard-decl h2, {{WRAPPER}} .crumbguard-group-title',
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'body_typography',
				'label'    => esc_html__( 'Body typography', 'crumbguard' ),
				'selector' => '{{WRAPPER}} .crumbguard-decl p, {{WRAPPER}} .crumbguard-table td',
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text colour', 'crumbguard' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .crumbguard-decl p, {{WRAPPER}} .crumbguard-table td' => 'color: {{VALUE}};' ),
			)
		);
		Integration::add_table_style_controls( $this );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		echo Declaration::render_table( array( 'settings_link' => isset( $settings['show_settings_link'] ) && 'yes' === $settings['show_settings_link'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Declaration returns already-escaped HTML.
	}
}
