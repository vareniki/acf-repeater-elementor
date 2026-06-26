<?php
namespace ACF_Repeater_Elementor;

use Elementor\Controls_Manager;
use ElementorPro\Modules\LoopBuilder\Skins\Skin_Loop_Base;
use ElementorPro\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Skin_Loop_Acf_Repeater extends Skin_Loop_Base {

	const SKIN_ID = 'acf_repeater';

	public function get_id() {
		return self::SKIN_ID;
	}

	public function get_title() {
		return esc_html__( 'ACF Repeater', 'acf-repeater-elementor' );
	}

	protected function _register_controls_actions() {
		add_action( 'elementor/element/' . $this->parent->get_name() . '/section_query/after_section_start', [ $this, 'register_query_controls' ] );
	}

	public function register_query_controls( $widget ) {
		if ( $widget ) {
			$this->parent = $widget;
		}

		$this->add_control(
			'acf_repeater_field',
			[
				'label' => esc_html__( 'Repeater Field', 'acf-repeater-elementor' ),
				'type' => Controls_Manager::SELECT,
				'groups' => $this->get_repeater_field_options(),
				'default' => '',
				'label_block' => true,
				'description' => esc_html__( 'Select an ACF Repeater field. Inside the Loop Item template, use ACF dynamic tags with the repeater subfield names.', 'acf-repeater-elementor' ),
			]
		);

		$this->add_control(
			'acf_repeater_source',
			[
				'label' => esc_html__( 'Source', 'acf-repeater-elementor' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'current_post',
				'options' => [
					'current_post' => esc_html__( 'Current Post / Page', 'acf-repeater-elementor' ),
					'specific_post' => esc_html__( 'Specific Post', 'acf-repeater-elementor' ),
					'options_page' => esc_html__( 'Options Page', 'acf-repeater-elementor' ),
				],
			]
		);

		$this->add_control(
			'acf_repeater_post_id',
			[
				'label' => esc_html__( 'Post ID', 'acf-repeater-elementor' ),
				'type' => Controls_Manager::NUMBER,
				'label_block' => true,
				'description' => esc_html__( 'Enter the ID of the post/page that contains the repeater field.', 'acf-repeater-elementor' ),
				'condition' => [
					'acf_repeater_source' => 'specific_post',
				],
			]
		);

		$this->add_control(
			'acf_repeater_options_page',
			[
				'label' => esc_html__( 'Options Page', 'acf-repeater-elementor' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'options',
				'options' => $this->get_options_page_options(),
				'condition' => [
					'acf_repeater_source' => 'options_page',
				],
			]
		);

		$this->add_control(
			'acf_repeater_empty_note',
			[
				'type' => Controls_Manager::RAW_HTML,
				'raw' => esc_html__( 'No ACF Repeater fields found. Create a Repeater field in ACF first.', 'acf-repeater-elementor' ),
				'content_classes' => 'elementor-descriptor',
				'condition' => [
					'acf_repeater_field' => '',
				],
			]
		);
	}

	private function get_repeater_field_options() {
		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			return [];
		}

		$acf_groups = acf_get_field_groups();
		$groups = [];

		foreach ( $acf_groups as $acf_group ) {
			$fields = acf_get_fields( $acf_group );

			if ( ! is_array( $fields ) ) {
				continue;
			}

			$options = [];

			foreach ( $fields as $field ) {
				if ( ! isset( $field['type'] ) || 'repeater' !== $field['type'] ) {
					continue;
				}

				if ( empty( $field['key'] ) || empty( $field['name'] ) ) {
					continue;
				}

				$key = $field['key'] . ':' . $field['name'];
				$options[ $key ] = $field['label'] ? $field['label'] : $field['name'];
			}

			if ( empty( $options ) ) {
				continue;
			}

			$groups[] = [
				'label' => isset( $acf_group['title'] ) ? $acf_group['title'] : esc_html__( 'Untitled', 'acf-repeater-elementor' ),
				'options' => $options,
			];
		}

		return $groups;
	}

	private function get_options_page_options() {
		$options = [];

		if ( function_exists( 'acf_options_page' ) ) {
			$pages = acf_options_page()->get_pages();

			if ( is_array( $pages ) ) {
				foreach ( $pages as $slug => $page ) {
					$label = isset( $page['menu_title'] ) ? $page['menu_title'] : ( isset( $page['page_title'] ) ? $page['page_title'] : $slug );
					$options[ $slug ] = $label;
				}
			}
		}

		if ( empty( $options ) ) {
			$options['options'] = esc_html__( 'Options', 'acf-repeater-elementor' );
		}

		return $options;
	}

	public function query_posts() {
		$settings = $this->parent->get_settings_for_display();
		$repeater_field = isset( $settings[ $this->get_control_id( 'acf_repeater_field' ) ] ) ? $settings[ $this->get_control_id( 'acf_repeater_field' ) ] : '';
		$acf_post_id = $this->get_acf_post_id( $settings );

		$total = 0;

		if ( $repeater_field && function_exists( 'get_field' ) ) {
			$rows = get_field( $this->get_field_selector( $repeater_field ), $acf_post_id );

			if ( is_array( $rows ) ) {
				$total = count( $rows );
			}
		}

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

		$settings = $this->parent->get_settings_for_display();
		$repeater_field = isset( $settings[ $this->get_control_id( 'acf_repeater_field' ) ] ) ? $settings[ $this->get_control_id( 'acf_repeater_field' ) ] : '';

		if ( empty( $repeater_field ) || ! function_exists( 'have_rows' ) ) {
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

		$acf_post_id = $this->get_acf_post_id( $settings );
		$field_selector = $this->get_field_selector( $repeater_field );

		$this->enqueue_loop_document_css_meta( $template_id );
		$this->maybe_add_load_more_wrapper_class();
		$widget->before_skin_render();

		$this->setup_parent_post_context( $settings );

		$this->render_loop_header();

		$resolver = Subfield_Resolver::instance();
		$rendered = 0;

		$posts_per_page = isset( $settings['posts_per_page'] ) ? intval( $settings['posts_per_page'] ) : 0;
		$page = $this->parent->get_current_page();
		$offset = $posts_per_page > 0 ? ( $page - 1 ) * $posts_per_page : 0;

		if ( have_rows( $field_selector, $acf_post_id ) ) {
			$resolver->begin( $field_selector, $acf_post_id );

			$row_index = 0;
			while ( have_rows( $field_selector, $acf_post_id ) ) {
				the_row();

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

				$this->render_post();
				$rendered++;
				$row_index++;
			}

			$resolver->end();
		}

		if ( 0 === $rendered ) {
			$this->handle_no_posts_found();
		}

		$this->render_loop_footer();

		$this->restore_parent_post_context();

		$widget->after_skin_render();

		if ( $current_document ) {
			Plugin::elementor()->documents->switch_to_document( $current_document );
		}
	}

	private function setup_parent_post_context( $settings ) {
		global $post;

		$parent_post_id = $this->get_parent_post_id( $settings );

		if ( $parent_post_id ) {
			$parent_post = get_post( $parent_post_id );
			if ( $parent_post ) {
				$GLOBALS['acf_repeater_elementor_backup_post'] = $post;
				$post = $parent_post;
				setup_postdata( $parent_post );
			}
		}
	}

	private function restore_parent_post_context() {
		global $post;

		$backup = isset( $GLOBALS['acf_repeater_elementor_backup_post'] ) ? $GLOBALS['acf_repeater_elementor_backup_post'] : null;
		unset( $GLOBALS['acf_repeater_elementor_backup_post'] );

		if ( $backup ) {
			$post = $backup;
			setup_postdata( $backup );
		} else {
			wp_reset_postdata();
		}
	}

	private function get_acf_post_id( $settings ) {
		$source = $this->get_setting( $settings, 'acf_repeater_source', 'current_post' );

		switch ( $source ) {
			case 'specific_post':
				return $this->parse_post_id( $settings );

			case 'options_page':
				$page = $this->get_setting( $settings, 'acf_repeater_options_page', 'options' );
				return $page ? $page : 'options';

			case 'current_post':
			default:
				return get_the_ID();
		}
	}

	private function get_parent_post_id( $settings ) {
		$source = $this->get_setting( $settings, 'acf_repeater_source', 'current_post' );

		switch ( $source ) {
			case 'specific_post':
				$post_id = $this->parse_post_id( $settings );
				return $post_id ? intval( $post_id ) : 0;

			case 'options_page':
				return 0;

			case 'current_post':
			default:
				return get_the_ID();
		}
	}

	private function parse_post_id( $settings ) {
		$value = $this->get_setting( $settings, 'acf_repeater_post_id', '' );

		if ( empty( $value ) ) {
			return 0;
		}

		return intval( $value );
	}

	/**
	 * Read a setting value, accounting for the skin-prefixed control ID that
	 * Elementor actually stores in widget data (e.g. `acf_repeater_acf_repeater_source`).
	 */
	private function get_setting( $settings, $control_id, $default = '' ) {
		$prefixed = $this->get_control_id( $control_id );

		if ( isset( $settings[ $prefixed ] ) ) {
			return $settings[ $prefixed ];
		}

		// Backward compat: older data may have stored the unprefixed key.
		if ( isset( $settings[ $control_id ] ) ) {
			return $settings[ $control_id ];
		}

		return $default;
	}

	private function get_field_selector( $field_value ) {
		if ( empty( $field_value ) ) {
			return '';
		}

		$parts = explode( ':', $field_value, 2 );

		return isset( $parts[0] ) ? $parts[0] : $field_value;
	}
}
