<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Enhanced_ACF_URL extends \ElementorPro\Modules\DynamicTags\ACF\Tags\ACF_URL {

	use Enhanced_ACF_Tag_Base;

	public function get_name() {
		return 'acf-url';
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

			if ( empty( $value ) ) {
				return '';
			}

			if ( is_array( $value ) ) {
				if ( isset( $value['url'] ) ) {
					$value = $value['url'];
				} elseif ( isset( $value[0] ) ) {
					$value = $value[0];
				}
			}

			if ( is_numeric( $value ) ) {
				$value = wp_get_attachment_url( (int) $value );
			}

			if ( ! is_string( $value ) ) {
				$value = (string) $value;
			}

			if ( 'email' === $resolved['type'] && $value && 'mailto:' !== substr( $value, 0, 7 ) ) {
				$value = 'mailto:' . $value;
			}

			return wp_kses_post( $value );
		}

		return parent::get_value( $options );
	}
}