<?php
namespace ACF_Repeater_Elementor;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Loop_Document_Integration {

	const SOURCE_TYPE = 'acf_repeater';

	public static function instance() {
		static $instance = null;
		if ( null === $instance ) {
			$instance = new self();
		}
		return $instance;
	}

	private function __construct() {
		// Intentionally disabled.
		//
		// Earlier versions of this plugin added "ACF Repeater" as an option for the
		// Loop Item template `source` control (both the new-template dialog and the
		// document settings). That was a design mistake: the ACF Repeater skin lives
		// on the Loop Grid / Loop Carousel widget, not on the Loop Item template.
		//
		// When the Loop Item template was saved with `source = acf_repeater`,
		// `Loop_Document::update_post_settings_controls()` set `preview_type` default
		// to `single/acf_repeater`, which is not a valid preview option, breaking the
		// template editor and preventing content from being added.
		//
		// The Loop Item template should always be designed as a generic item using ACF
		// dynamic tags for the subfields. The repeater field is selected on the Loop
		// Grid widget itself via the ACF Repeater skin.
	}
}
