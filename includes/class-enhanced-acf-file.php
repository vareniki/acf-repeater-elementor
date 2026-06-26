<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Enhanced_ACF_File extends \ElementorPro\Modules\DynamicTags\ACF\Tags\ACF_File {

	use Enhanced_ACF_Tag_Base;

	public function get_name() {
		return 'acf-file';
	}

	protected function register_controls() {
		parent::register_controls();
		$this->inject_subfields_into_key_control( $this );
	}

	public function get_value( array $options = [] ) {
		$key = $this->get_settings( 'key' );

		$resolved = $this->maybe_render_subfield( $key, [ 'file' ] );
		if ( null !== $resolved ) {
			$value = $resolved['value'];

			$file_data = [
				'id' => null,
				'url' => '',
			];

			if ( empty( $value ) ) {
				return $file_data;
			}

			if ( is_numeric( $value ) ) {
				$file_data['id'] = (int) $value;
				$file_data['url'] = wp_get_attachment_url( (int) $value ) ?: '';
			} elseif ( is_array( $value ) ) {
				if ( isset( $value['ID'] ) ) {
					$file_data['id'] = (int) $value['ID'];
				} elseif ( isset( $value['id'] ) ) {
					$file_data['id'] = (int) $value['id'];
				}
				if ( isset( $value['url'] ) ) {
					$file_data['url'] = $value['url'];
				}
			} elseif ( is_string( $value ) ) {
				$file_data['url'] = $value;
				$file_data['id'] = attachment_url_to_postid( $value ) ?: null;
			}

			return $file_data;
		}

		return parent::get_value( $options );
	}
}