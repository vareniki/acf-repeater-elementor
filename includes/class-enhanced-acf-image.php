<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Enhanced_ACF_Image extends \ElementorPro\Modules\DynamicTags\ACF\Tags\ACF_Image {

	use Enhanced_ACF_Tag_Base;

	public function get_name() {
		return 'acf-image';
	}

	protected function register_controls() {
		parent::register_controls();
		$this->inject_subfields_into_key_control( $this );
	}

	public function get_value( array $options = [] ) {
		$key = $this->get_settings( 'key' );

		$resolved = $this->maybe_render_subfield( $key, [ 'image' ] );
		if ( null !== $resolved ) {
			$value = $resolved['value'];

			if ( empty( $value ) && $this->get_settings( 'fallback' ) ) {
				$value = $this->get_settings( 'fallback' );
			}

			$image_data = [
				'id' => null,
				'url' => '',
			];

			if ( empty( $value ) ) {
				return $image_data;
			}

			if ( is_numeric( $value ) ) {
				$image_data['id'] = (int) $value;
				$src = wp_get_attachment_image_src( $image_data['id'], 'full' );
				if ( $src ) {
					$image_data['url'] = $src[0];
				}
			} elseif ( is_array( $value ) ) {
				if ( isset( $value['ID'] ) ) {
					$value['id'] = $value['ID'];
				}
				if ( isset( $value['id'] ) ) {
					$image_data['id'] = (int) $value['id'];
					$src = wp_get_attachment_image_src( $image_data['id'], 'full' );
					if ( $src ) {
						$image_data['url'] = $src[0];
					}
				}
				if ( empty( $image_data['url'] ) && isset( $value['url'] ) ) {
					$image_data['url'] = $value['url'];
				}
			} elseif ( is_string( $value ) ) {
				$image_data['url'] = $value;
				$image_data['id'] = attachment_url_to_postid( $value ) ?: null;
			}

			return $image_data;
		}

		return parent::get_value( $options );
	}
}