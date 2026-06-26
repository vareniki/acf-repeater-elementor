<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Enhanced_ACF_Date_Time extends \ElementorPro\Modules\DynamicTags\ACF\Tags\ACF_Date_Time {

	use Enhanced_ACF_Tag_Base;

	public function get_name() {
		return 'acf-date-time';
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

			if ( ! empty( $resolved['type'] ) && in_array( $resolved['type'], [ 'date_picker', 'time_picker', 'date_time_picker' ], true ) ) {
				$return_format = $this->get_return_format_for_type( $resolved['type'] );
				if ( $return_format ) {
					$dt = \DateTime::createFromFormat( $return_format, $value );
					if ( $dt instanceof \DateTime ) {
						$value = $dt->format( 'Y-m-d H:i:s' );
					}
				}
			}

			return wp_kses_post( (string) $value );
		}

		return parent::get_value( $options );
	}

	private function get_return_format_for_type( $type ) {
		switch ( $type ) {
			case 'date_picker':
				return 'Ymd';
			case 'time_picker':
				return 'H:i:s';
			case 'date_time_picker':
				return 'Y-m-d H:i:s';
		}
		return null;
	}
}