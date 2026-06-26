<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enhanced version of Elementor Pro's ACF_Text tag.
 *
 * Injects repeater subfields into the "key" dropdown while editing a Loop Item
 * template, and renders the picked subfield via get_sub_field() instead of
 * letting the parent treat the parent's value (an array of rows) as the
 * field value.
 */
class Enhanced_ACF_Text extends \ElementorPro\Modules\DynamicTags\ACF\Tags\ACF_Text {

	use Enhanced_ACF_Tag_Base;

	public function get_name() {
		return 'acf-text';
	}

	protected function register_controls() {
		parent::register_controls();
		$this->inject_subfields_into_key_control( $this );
	}

	public function render() {
		$key = $this->get_settings( 'key' );

		$resolved = $this->maybe_render_subfield( $key );
		if ( null !== $resolved ) {
			$value = $resolved['value'];

			if ( is_array( $value ) ) {
				$value = implode( ', ', array_map( 'strval', $value ) );
			}

			if ( null === $value || false === $value ) {
				return;
			}

			echo wp_kses_post( (string) $value );
			return;
		}

		parent::render();
	}
}