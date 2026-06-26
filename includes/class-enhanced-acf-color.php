<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Enhanced_ACF_Color extends \ElementorPro\Modules\DynamicTags\ACF\Tags\ACF_COLOR {

	use Enhanced_ACF_Tag_Base;

	public function get_name() {
		return 'acf-color';
	}

	protected function register_controls() {
		parent::register_controls();
		$this->inject_subfields_into_key_control( $this );
	}

	public function get_value( array $options = [] ) {
		$key = $this->get_settings( 'key' );

		$resolved = $this->maybe_render_subfield( $key );
		if ( null !== $resolved ) {
			$value = $resolved['value'];

			if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
				$value = $this->get_settings( 'fallback' );
			}

			return $value;
		}

		return parent::get_value( $options );
	}
}