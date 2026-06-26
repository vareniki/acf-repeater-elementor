<?php
namespace ACF_Repeater_Elementor;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Trait for enhanced Elementor Pro ACF Field tags.
 *
 * Each concrete subclass extends a specific Elementor Pro ACF tag (Text,
 * Image, URL, Number, Color, File, Gallery, Date Time) and uses this trait
 * to:
 *   - inject the repeater subfields into the standard "key" control dropdown
 *     while editing a Loop Item template used by an ACF Repeater Loop Grid;
 *   - detect when a subfield has been picked and resolve its value via
 *     get_sub_field() so the rendering works (the parent class would
 *     otherwise treat the parent's loaded value — an array of rows — as the
 *     field value, which yields garbage).
 */
trait Enhanced_ACF_Tag_Base {

	/**
	 * Dropdown value prefix used to mark subfield picks inside the "key" control.
	 */
	const SUBFIELD_MARKER = 'acf_repeater_subfield';

	/**
	 * Called by concrete subclasses right after the parent's `register_controls()`
	 * has run. Injects the repeater subfields into the "key" control so they
	 * appear at the top of the dropdown alongside the existing groups.
	 */
	protected function inject_subfields_into_key_control( $tag, $sub_marker = 'key' ) {
		$integration = Template_Editor_Integration::instance();

		if ( ! $integration->is_editing_loop_item_template() ) {
			return;
		}

		$repeaters = $integration->get_repeaters_for_current_template();
		if ( empty( $repeaters ) ) {
			return;
		}

		$key_control = $tag->get_controls( $sub_marker );
		// Note: groups may legitimately be empty when only repeaters exist at the
		// top level. Don't bail out in that case — we still want to inject our
		// subfield group so the user has *something* to pick.

		$supported_types = method_exists( $tag, 'get_supported_fields' )
			? (array) $tag->get_supported_fields()
			: [];

		$subfield_group = [
			'label'   => __( 'Repeater Subfields', 'acf-repeater-elementor' ),
			'options' => [],
		];

		foreach ( $repeaters as $repeater ) {
			foreach ( $repeater['sub_fields'] as $sub ) {
				if ( ! empty( $supported_types ) && ! in_array( $sub['type'], $supported_types, true ) ) {
					continue;
				}

				$value = sprintf(
					'%s:%s:%s',
					self::SUBFIELD_MARKER,
					$repeater['key'],
					$sub['name']
				);

				$subfield_group['options'][ $value ] = sprintf(
					'%s → %s',
					$repeater['label'],
					$sub['label']
				);
			}
		}

		if ( empty( $subfield_group['options'] ) ) {
			return;
		}

		$existing_groups = ( isset( $key_control['groups'] ) && is_array( $key_control['groups'] ) )
			? $key_control['groups']
			: [];

		$tag->update_control( $sub_marker, [
			'groups' => array_merge( [ $subfield_group ], $existing_groups ),
		] );
	}

	/**
	 * If the currently selected key points at a repeater subfield, returns an
	 * array of [ $subfield_name, $value ] where $value has been loaded via
	 * get_sub_field() under the current row context. Returns null otherwise.
	 *
	 * Concrete subclasses should call this first in their render() override
	 * and bail out when it returns a value.
	 */
	protected function maybe_render_subfield( $key, $allowed_types = [] ) {
		if ( empty( $key ) || strpos( $key, self::SUBFIELD_MARKER . ':' ) !== 0 ) {
			return null;
		}

		$parts = explode( ':', substr( $key, strlen( self::SUBFIELD_MARKER ) + 1 ), 2 );
		if ( count( $parts ) < 2 ) {
			return null;
		}

		list( $parent_key, $subfield_name ) = $parts;

		if ( ! function_exists( 'get_sub_field' ) || ! function_exists( 'have_rows' ) ) {
			return null;
		}

		// Resolve the subfield's type by walking the parent's definition.
		$type = null;
		if ( function_exists( 'acf_get_field' ) ) {
			$parent = acf_get_field( $parent_key );
			if ( is_array( $parent ) && ! empty( $parent['sub_fields'] ) ) {
				foreach ( $parent['sub_fields'] as $sub ) {
					if ( isset( $sub['name'] ) && $sub['name'] === $subfield_name ) {
						$type = isset( $sub['type'] ) ? $sub['type'] : null;
						break;
					}
				}
			}
		}

		if ( ! empty( $allowed_types ) && $type && ! in_array( $type, $allowed_types, true ) ) {
			return null;
		}

		$value = get_sub_field( $subfield_name );

		return [
			'subfield_name' => $subfield_name,
			'type'          => $type,
			'value'         => $value,
		];
	}
}