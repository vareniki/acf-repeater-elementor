<?php
namespace ACF_Repeater_Elementor;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Integrates with the Elementor editor when the user is editing a Loop Item
 * template that is used by an ACF Repeater Loop Grid / Loop Carousel widget.
 *
 * Responsibilities:
 *  - Detect repeater fields associated with the current template.
 *  - Replace the standard Elementor Pro ACF Field dynamic tags with enhanced
 *    subclasses that inject repeater subfields into the "key" dropdown and
 *    render the picked subfield via get_sub_field() so the value comes out
 *    correctly when the loop iterates.
 */
class Template_Editor_Integration {

	const CUSTOM_TAG_GROUP = 'acf_repeater';

	private static $instance = null;

	/** @var array<int, array<string, mixed>>|null */
	private $repeaters_cache = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Run late so Elementor Pro / Pro Elements have registered the ACF tags first.
		add_action( 'elementor/dynamic_tags/register', [ $this, 'register_dynamic_tags' ], 20 );
	}

	public function register_dynamic_tags( $dynamic_tags ) {
		if ( ! class_exists( '\Elementor\Modules\DynamicTags\Module' ) ) {
			return;
		}

		// Unregister the standard Elementor Pro ACF Field tags and re-register
		// enhanced versions that support repeater subfields. The user keeps using
		// the same "ACF" tag in the dynamic-tag panel — its dropdown just gains
		// the repeater's subfields when in a Loop Item template.
		$replacements = [
			'acf-text'      => '\ACF_Repeater_Elementor\Enhanced_ACF_Text',
			'acf-url'       => '\ACF_Repeater_Elementor\Enhanced_ACF_URL',
			'acf-number'    => '\ACF_Repeater_Elementor\Enhanced_ACF_Number',
			'acf-color'     => '\ACF_Repeater_Elementor\Enhanced_ACF_Color',
			'acf-image'     => '\ACF_Repeater_Elementor\Enhanced_ACF_Image',
			'acf-file'      => '\ACF_Repeater_Elementor\Enhanced_ACF_File',
			'acf-gallery'   => '\ACF_Repeater_Elementor\Enhanced_ACF_Gallery',
			'acf-date-time' => '\ACF_Repeater_Elementor\Enhanced_ACF_Date_Time',
		];

		foreach ( $replacements as $tag_name => $class_name ) {
			if ( ! class_exists( $class_name ) ) {
				continue;
			}
			if ( $dynamic_tags->get_tag_info( $tag_name ) ) {
				$dynamic_tags->unregister( $tag_name );
			}
			$dynamic_tags->register( new $class_name() );
		}
	}

	/**
	 * Reserved for future use.
	 *
	 * NOTE: The standard Elementor Pro ACF Field tags cannot correctly render
	 * repeater subfields (they treat the parent's loaded value — an array of
	 * rows — as the field value). We deliberately do NOT inject subfields into
	 * those dropdowns to avoid silently broken picks. Users should pick the
	 * custom "ACF Repeater" tags registered by this plugin instead.
	 */

	public function is_editing_loop_item_template() {
		if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
			return false;
		}

		// Only run inside the Elementor editor context.
		if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return false;
		}

		$document = \Elementor\Plugin::$instance->documents->get_current();
		$post_id = $document ? $document->get_main_id() : get_the_ID();

		if ( ! $post_id ) {
			return false;
		}

		$template_type = get_post_meta( $post_id, '_elementor_template_type', true );
		if ( 'loop-item' === $template_type ) {
			return true;
		}

		if ( $document && 'loop-item' === $document->get_type() ) {
			return true;
		}

		return false;
	}

	/**
	 * Look up which ACF Repeater fields are iterated by the Loop Grid / Loop
	 * Carousel widgets that use the current Loop Item template.
	 *
	 * @return array<int, array{ key:string, label:string, sub_fields:array }>
	 */
	public function get_repeaters_for_current_template() {
		if ( null !== $this->repeaters_cache ) {
			return $this->repeaters_cache;
		}

		$this->repeaters_cache = [];

		if ( ! $this->is_editing_loop_item_template() ) {
			return $this->repeaters_cache;
		}

		$document = \Elementor\Plugin::$instance->documents->get_current();
		$template_id = $document ? $document->get_main_id() : get_the_ID();

		if ( ! $template_id ) {
			return $this->repeaters_cache;
		}

		$widget_settings = $this->find_repeater_widget_settings_for_template( $template_id );
		if ( empty( $widget_settings ) ) {
			return $this->repeaters_cache;
		}

		$repeaters = [];
		foreach ( $widget_settings as $settings ) {
			$raw = isset( $settings[ $this->get_skin_control_id( 'acf_repeater_field' ) ] )
				? $settings[ $this->get_skin_control_id( 'acf_repeater_field' ) ]
				: ( $settings['acf_repeater_field'] ?? '' );

			if ( empty( $raw ) ) {
				continue;
			}

			list( $parent_key ) = explode( ':', $raw, 2 );
			if ( ! $parent_key || isset( $repeaters[ $parent_key ] ) ) {
				continue;
			}

			if ( ! function_exists( 'acf_get_field' ) ) {
				continue;
			}

			$parent = acf_get_field( $parent_key );
			if ( ! is_array( $parent ) || empty( $parent['sub_fields'] ) ) {
				continue;
			}

			$repeaters[ $parent_key ] = [
				'key'        => $parent_key,
				'label'      => $parent['label'] ?? $parent_key,
				'sub_fields' => $parent['sub_fields'],
			];
		}

		$this->repeaters_cache = array_values( $repeaters );

		return $this->repeaters_cache;
	}

	/**
	 * Mirror of Skin_Loop_Acf_Repeater::get_control_id() — the skin prefix is
	 * the same as its id (e.g. `acf_repeater_acf_repeater_field`).
	 */
	private function get_skin_control_id( $control_id ) {
		return 'acf_repeater_' . $control_id;
	}

	/**
	 * Search all Elementor documents for Loop Grid / Loop Carousel widgets
	 * that point to the given Loop Item template with the ACF Repeater skin.
	 *
	 * @param int $template_id Loop Item template post ID.
	 * @return array<int, array<string, mixed>>
	 */
	private function find_repeater_widget_settings_for_template( $template_id ) {
		$matches = [];

		$post_types = get_post_types( [ 'public' => true ] );
		$post_types[] = 'elementor_library';

		$query = new \WP_Query( [
			'post_type'      => array_unique( $post_types ),
			'post_status'    => [ 'publish', 'draft', 'private', 'future', 'pending' ],
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => [
				[
					'key'     => '_elementor_data',
					'compare' => 'EXISTS',
				],
			],
		] );

		if ( ! $query->have_posts() ) {
			return $matches;
		}

		foreach ( $query->posts as $post_id ) {
			$data = json_decode( get_post_meta( $post_id, '_elementor_data', true ), true );
			if ( ! is_array( $data ) ) {
				continue;
			}

			$this->collect_repeater_widgets_from_elements( $data, (int) $template_id, $matches );
		}

		wp_reset_postdata();

		return $matches;
	}

	private function collect_repeater_widgets_from_elements( array $elements, int $template_id, array &$matches ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['widgetType'] ) && in_array( $element['widgetType'], [ 'loop-grid', 'loop-carousel' ], true ) ) {
				$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : [];

				$skin = isset( $settings['_skin'] ) ? $settings['_skin'] : '';
				$tid  = isset( $settings['template_id'] ) ? (int) $settings['template_id'] : 0;

				if ( 'acf_repeater' === $skin && $tid === $template_id ) {
					$matches[] = $settings;
				}
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$this->collect_repeater_widgets_from_elements( $element['elements'], $template_id, $matches );
			}
		}
	}
}