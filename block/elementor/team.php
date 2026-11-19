<?php
if ( !defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class Course_Booking_System_Elementor_Team extends \Elementor\Widget_Base {

	public function get_name() {
		return 'cbs_team';
	}

	public function get_title() {
		return esc_html__( 'Team', 'course-booking-system' );
	}

	public function get_icon() {
		return 'eicon-user-circle-o';
	}

	public function get_categories() {
		return [ 'basic' ];
	}

	public function get_keywords() {
		return [ 'course', 'booking', 'system', 'team', 'users' ];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_title',
			[
				'label' => esc_html__( 'Team Attributes', 'course-booking-system' ),
				'tab' => \Elementor\Controls_Manager::TAB_CONTENT
			]
		);

		$options = [];
		$terms = get_terms([
			'taxonomy' => 'course_category',
			'hide_empty' => false
		]);
		foreach ( $terms as $term ) :
			$options[$term->term_id] = $term->name;
		endforeach;

		$this->add_control(
			'category',
			[
				'label' => esc_html__( 'Course Category', 'course-booking-system' ),
				'type' => \Elementor\Controls_Manager::SELECT2,
				'label_block' => true,
				'multiple' => true,
				'default' => '',
				'options' => $options
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$atts = $this->get_settings_for_display();

		echo wp_kses_post( cbs_shortcode_team( $atts ) );
	}
}