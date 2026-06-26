<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Json_Resolver {

	private static $instance = null;

	private $current_row = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	public function set_current_row( $row ) {
		$this->current_row = $row;
	}

	public function get_current_row() {
		return $this->current_row;
	}

	public function clear() {
		$this->current_row = null;
	}
}
