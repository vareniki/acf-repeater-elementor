<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Enhanced_ACF_Gallery extends \ElementorPro\Modules\DynamicTags\ACF\Tags\ACF_Gallery {

	use Enhanced_ACF_Tag_Base;

	public function get_name() {
		return 'acf-gallery';
	}

	protected function register_controls() {
		parent::register_controls();
		$this->inject_subfields_into_key_control( $this );
	}

	public function get_value( array $options = [] ) {
		$key = $this->get_settings( 'key' );

		$resolved = $this->maybe_render_subfield( $key, [ 'gallery' ] );
		if ( null !== $resolved ) {
			$value = $resolved['value'];

			$images = [];
			if ( is_array( $value ) ) {
				foreach ( $value as $image ) {
					if ( is_array( $image ) && isset( $image['ID'] ) ) {
						$images[] = [ 'id' => (int) $image['ID'] ];
					} elseif ( is_numeric( $image ) ) {
						$images[] = [ 'id' => (int) $image ];
					}
				}
			} elseif ( is_numeric( $value ) ) {
				$images[] = [ 'id' => (int) $value ];
			}

			return $images;
		}

		return parent::get_value( $options );
	}
}