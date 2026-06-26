<?php
namespace ACF_Repeater_Elementor;

use Elementor\Controls_Manager;
use ElementorPro\Modules\LoopBuilder\Skins\Skin_Loop_Base;
use ElementorPro\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Skin_Loop_Json extends Skin_Loop_Base {

	const SKIN_ID = 'json_loop';

	public function get_id() {
		return self::SKIN_ID;
	}

	public function get_title() {
		return esc_html__( 'JSON Array', 'acf-repeater-elementor' );
	}

	protected function _register_controls_actions() {
		add_action( 'elementor/element/' . $this->parent->get_name() . '/section_query/after_section_start', [ $this, 'register_query_controls' ] );
	}

	public function register_query_controls( $widget ) {
		if ( $widget ) {
			$this->parent = $widget;
		}

		$this->add_control(
			'json_data',
			[
				'label' => esc_html__( 'JSON Data', 'acf-repeater-elementor' ),
				'type' => Controls_Manager::TEXTAREA,
				'default' => '',
				'placeholder' => '[ {"title": "Item 1"}, {"title": "Item 2"} ]',
				'label_block' => true,
				'dynamic' => [
					'active' => true,
				],
				'description' => esc_html__( 'Enter a raw JSON array string or use dynamic tags to get it from a custom field.', 'acf-repeater-elementor' ),
			]
		);
	}

	private function get_parsed_json() {
		$settings = $this->parent->get_settings_for_display();
		$json_str = isset( $settings[ $this->get_control_id( 'json_data' ) ] ) ? $settings[ $this->get_control_id( 'json_data' ) ] : '';

		if ( empty( $json_str ) ) {
			$json_str = isset( $settings['json_data'] ) ? $settings['json_data'] : '';
		}

		if ( empty( $json_str ) ) {
			return [];
		}

		$data = json_decode( $json_str, true );
		if ( ! is_array( $data ) ) {
			return [];
		}

		if ( count( array_filter( array_keys( $data ), 'is_string' ) ) > 0 ) {
			return [ $data ];
		}

		return $data;
	}

	public function query_posts() {
		$rows = $this->get_parsed_json();
		$total = count( $rows );

		$settings = $this->parent->get_settings_for_display();
		$posts_per_page = isset( $settings['posts_per_page'] ) ? intval( $settings['posts_per_page'] ) : 0;
		$page = $this->parent->get_current_page();

		return new Repeater_Query( $total, $posts_per_page, $page );
	}

	public function render() {
		$template_id = $this->parent->get_settings_for_display( 'template_id' );
		$is_edit_mode = Plugin::elementor()->editor->is_edit_mode();
		$widget = $this->parent;
		$current_document = Plugin::elementor()->documents->get_current();

		if ( ! $template_id ) {
			if ( $is_edit_mode ) {
				$this->render_empty_view();
			}

			if ( $current_document ) {
				Plugin::elementor()->documents->switch_to_document( $current_document );
			}
			return;
		}

		$rows = $this->get_parsed_json();

		if ( empty( $rows ) ) {
			$this->enqueue_loop_document_css_meta( $template_id );
			$this->render_loop_header();
			$this->handle_no_posts_found();
			$this->render_loop_footer();

			if ( $current_document ) {
				Plugin::elementor()->documents->switch_to_document( $current_document );
			}
			return;
		}

		$this->parent->query_posts();

		$settings = $this->parent->get_settings_for_display();

		$this->enqueue_loop_document_css_meta( $template_id );
		$this->maybe_add_load_more_wrapper_class();
		$widget->before_skin_render();

		$this->render_loop_header();

		$resolver = Json_Resolver::instance();
		$rendered = 0;

		$posts_per_page = isset( $settings['posts_per_page'] ) ? intval( $settings['posts_per_page'] ) : 0;
		$page = $this->parent->get_current_page();
		$offset = $posts_per_page > 0 ? ( $page - 1 ) * $posts_per_page : 0;

		$row_index = 0;
		foreach ( $rows as $row ) {
			if ( $row_index < $offset ) {
				$row_index++;
				continue;
			}

			if ( $posts_per_page > 0 && $rendered >= $posts_per_page ) {
				break;
			}

			$query = $this->parent->get_query();
			if ( $query ) {
				$query->current_post = $row_index;
				$query->in_the_loop = true;
			}

			$resolver->set_current_row( $row );

			$this->render_post();
			$rendered++;
			$row_index++;
		}

		$resolver->clear();

		if ( 0 === $rendered ) {
			$this->handle_no_posts_found();
		}

		$this->render_loop_footer();

		$widget->after_skin_render();

		if ( $current_document ) {
			Plugin::elementor()->documents->switch_to_document( $current_document );
		}
	}
}
