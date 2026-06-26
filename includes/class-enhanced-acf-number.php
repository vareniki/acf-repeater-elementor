<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Enhanced_ACF_Number extends \ElementorPro\Modules\DynamicTags\ACF\Tags\ACF_Number {

	use Enhanced_ACF_Tag_Base;

	public function get_name() {
		return 'acf-number';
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
			if ( null === $value || '' === $value ) {
				return;
			}
			echo esc_html( (string) $value );
			return;
		}

		parent::render();
	}
}