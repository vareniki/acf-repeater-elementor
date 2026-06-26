<?php
namespace ACF_Repeater_Elementor;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Json_Property_Tag extends Data_Tag {

	public function get_name() {
		return 'json-property';
	}

	public function get_title() {
		return esc_html__( 'JSON Property', 'acf-repeater-elementor' );
	}

	public function get_group() {
		return 'acf_repeater';
	}

	public function get_categories() {
		return [
			\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::NUMBER_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::URL_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::IMAGE_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::COLOR_CATEGORY,
		];
	}

	protected function register_controls() {
		$this->add_control(
			'property_key',
			[
				'label' => esc_html__( 'Property Key', 'acf-repeater-elementor' ),
				'type' => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => esc_html__( 'Enter the key of the property to show from the current JSON row (e.g. titulo, imagen.url).', 'acf-repeater-elementor' ),
			]
		);
	}

	private function get_nested_value( $array, $path ) {
		if ( empty( $path ) ) {
			return $array;
		}

		$keys = explode( '.', $path );
		foreach ( $keys as $key ) {
			if ( is_array( $array ) && array_key_exists( $key, $array ) ) {
				$array = $array[ $key ];
			} elseif ( is_object( $array ) && isset( $array->$key ) ) {
				$array = $array->$key;
			} else {
				return null;
			}
		}

		return $array;
	}

	public function get_value( array $options = [] ) {
		$row = Json_Resolver::instance()->get_current_row();
		$key = $this->get_settings( 'property_key' );

		if ( empty( $row ) ) {
			if ( defined( 'ELEMENTOR_VERSION' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() && ! empty( $key ) ) {
				$is_image_context = isset( $options['category'] ) && in_array( $options['category'], [ 'image', 'media' ], true );
				if ( $is_image_context ) {
					return [
						'id' => null,
						'url' => \Elementor\Utils::get_placeholder_image_src(),
					];
				}
				return '[' . $key . ']';
			}
			return null;
		}

		if ( empty( $key ) ) {
			return null;
		}

		$value = $this->get_nested_value( $row, $key );

		// Determine if this is queried for an image/media control.
		// In Elementor, when get_value() is called on an Image control, it is passed in the categories context.
		// We can check if the value is being mapped to an array structure or if the context demands an image.
		$is_image_context = false;
		
		// If the control template setting key is for image/media or if category is requested
		if ( isset( $options['category'] ) && in_array( $options['category'], [ 'image', 'media' ], true ) ) {
			$is_image_context = true;
		}

		if ( $is_image_context ) {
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

		return $value;
	}

	public function render() {
		// When rendering as text/HTML
		$value = $this->get_value();

		if ( is_array( $value ) || is_object( $value ) ) {
			if ( is_array( $value ) && isset( $value['url'] ) ) {
				$value = $value['url'];
			} elseif ( is_array( $value ) && isset( $value['title'] ) ) {
				$value = $value['title'];
			} elseif ( is_array( $value ) && isset( $value['name'] ) ) {
				$value = $value['name'];
			} else {
				$value = json_encode( $value );
			}
		}

		echo wp_kses_post( (string) $value );
	}
}
