<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Subfield_Resolver {

	const MARKER = 'acf_repeater_subfield';

	private static $instance = null;

	private $stack = [];

	private $in_lookup = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'acf/pre_load_value', [ $this, 'filter_pre_load_value' ], 10, 3 );
	}

	public function begin( $repeater_selector, $post_id ) {
		$context = [
			'subfield_keys' => $this->get_subfield_keys( $repeater_selector, $post_id ),
			'subfield_names' => $this->get_subfield_names( $repeater_selector, $post_id ),
		];

		$this->stack[] = $context;
	}

	public function end() {
		array_pop( $this->stack );
	}

	private function current_context() {
		if ( empty( $this->stack ) ) {
			return null;
		}
		return $this->stack[ count( $this->stack ) - 1 ];
	}

	private function get_subfield_keys( $repeater_selector, $post_id ) {
		$field = $this->get_repeater_field_object( $repeater_selector, $post_id );

		if ( ! is_array( $field ) || empty( $field['key'] ) || ! function_exists( 'acf_get_fields' ) ) {
			return [];
		}

		$subfields = acf_get_fields( $field['key'] );
		$keys = [];

		if ( is_array( $subfields ) ) {
			foreach ( $subfields as $subfield ) {
				if ( ! empty( $subfield['key'] ) ) {
					$keys[] = $subfield['key'];
				}
			}
		}

		return $keys;
	}

	private function get_subfield_names( $repeater_selector, $post_id ) {
		$field = $this->get_repeater_field_object( $repeater_selector, $post_id );

		if ( ! is_array( $field ) || empty( $field['key'] ) || ! function_exists( 'acf_get_fields' ) ) {
			return [];
		}

		$subfields = acf_get_fields( $field['key'] );
		$names = [];

		if ( is_array( $subfields ) ) {
			foreach ( $subfields as $subfield ) {
				if ( ! empty( $subfield['name'] ) ) {
					$names[] = $subfield['name'];
				}
			}
		}

		return $names;
	}

	private function get_repeater_field_object( $repeater_selector, $post_id ) {
		$field = false;

		if ( function_exists( 'get_field_object' ) ) {
			$field = get_field_object( $repeater_selector, $post_id, false, false );
		}

		if ( ! is_array( $field ) || empty( $field['key'] ) ) {
			if ( function_exists( 'acf_get_field' ) ) {
				$field = acf_get_field( $repeater_selector );
			}
		}

		if ( ! is_array( $field ) ) {
			return false;
		}

		return $field;
	}

	public function filter_pre_load_value( $value, $post_id, $field ) {
		if ( $this->in_lookup ) {
			return $value;
		}

		$context = $this->current_context();
		if ( null === $context ) {
			return $value;
		}

		if ( ! is_array( $field ) ) {
			return $value;
		}

		$key = isset( $field['key'] ) ? $field['key'] : '';
		$name = isset( $field['name'] ) ? $field['name'] : '';

		$is_subfield = ( $key && in_array( $key, $context['subfield_keys'], true ) )
			|| ( $name && in_array( $name, $context['subfield_names'], true ) );

		if ( ! $is_subfield ) {
			return $value;
		}

		if ( ! function_exists( 'get_sub_field' ) || ! function_exists( 'have_rows' ) ) {
			return $value;
		}

		$this->in_lookup = true;
		$sub_value = get_sub_field( $name, false );
		$this->in_lookup = false;

		if ( null === $sub_value ) {
			return $value;
		}

		return $sub_value;
	}
}
