<?php
/**
 * Elementor widget: full cookie policy page.
 *
 * @package Crumbguard
 */

namespace Crumbguard\Elementor;

use Crumbguard\Declaration;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the complete cookie declaration.
 */
class Full_Page_Widget extends \Elementor\Widget_Base {

	/**
	 * Section toggle control => declaration section key.
	 */
	const SECTIONS = array(
		'show_what'    => 'what',
		'show_how'     => 'how',
		'show_manage'  => 'manage',
		'show_legal'   => 'legal',
		'show_rights'  => 'rights',
		'show_consent' => 'consent',
	);

	/**
	 * Widget name.
	 */
	public function get_name() {
		return 'crumbguard-full-page';
	}

	/**
	 * Widget title.
	 */
	public function get_title() {
		return esc_html__( 'Cookie policy (full page)', 'crumbguard' );
	}

	/**
	 * Widget icon.
	 */
	public function get_icon() {
		return 'eicon-lock-user';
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
		return array( 'cookie', 'cookies', 'consent', 'gdpr', 'policy' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => esc_html__( 'Sections', 'crumbguard' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);
		$labels = array(
			'show_what'    => esc_html__( 'What are cookies', 'crumbguard' ),
			'show_how'     => esc_html__( 'How we use cookies', 'crumbguard' ),
			'show_manage'  => esc_html__( 'Managing cookies', 'crumbguard' ),
			'show_legal'   => esc_html__( 'Legal basis', 'crumbguard' ),
			'show_rights'  => esc_html__( 'Your rights', 'crumbguard' ),
			'show_consent' => esc_html__( 'Your consent', 'crumbguard' ),
		);
		foreach ( $labels as $id => $label ) {
			$this->add_control(
				$id,
				array(
					'label'        => $label,
					'type'         => \Elementor\Controls_Manager::SWITCHER,
					'label_on'     => esc_html__( 'Show', 'crumbguard' ),
					'label_off'    => esc_html__( 'Hide', 'crumbguard' ),
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Style', 'crumbguard' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$headings = '{{WRAPPER}} .crumbguard-decl h2, {{WRAPPER}} .crumbguard-group-title';
		$body     = '{{WRAPPER}} .crumbguard-decl p, {{WRAPPER}} .crumbguard-table td';

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => esc_html__( 'Heading typography', 'crumbguard' ),
				'selector' => $headings,
			)
		);
		$this->add_control(
			'heading_color',
			array(
				'label'     => esc_html__( 'Heading colour', 'crumbguard' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( $headings => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'body_typography',
				'label'    => esc_html__( 'Body typography', 'crumbguard' ),
				'selector' => $body,
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text colour', 'crumbguard' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array( $body => 'color: {{VALUE}};' ),
			)
		);
		Integration::add_table_style_controls( $this );
		$this->add_responsive_control(
			'section_gap',
			array(
				'label'      => esc_html__( 'Section gap', 'crumbguard' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 120,
					),
					'em' => array(
						'min' => 0,
						'max' => 8,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .crumbguard-decl' => '--crumbguard-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$sections = array();
		foreach ( self::SECTIONS as $control => $key ) {
			$sections[ $key ] = isset( $settings[ $control ] ) && 'yes' === $settings[ $control ];
		}
		echo Declaration::render_full_page( array( 'sections' => $sections ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Declaration returns already-escaped HTML.
	}
}
