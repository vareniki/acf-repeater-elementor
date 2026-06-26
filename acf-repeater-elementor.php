<?php
/**
 * Plugin Name:       ACF Repeater for Elementor Loops
 * Description:       Adds an "ACF Repeater" source to Elementor Pro / Pro Elements Loop Grid & Loop Carousel widgets so you can iterate over ACF Repeater field rows.
 * Version:           1.0.0
 * Author:            web2times
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       acf-repeater-elementor
 * Requires Plugins:  elementor, advanced-custom-fields-pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ACF_REPEATER_ELEMENTOR_VERSION', '1.0.0' );
define( 'ACF_REPEATER_ELEMENTOR_FILE', __FILE__ );
define( 'ACF_REPEATER_ELEMENTOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACF_REPEATER_ELEMENTOR_BASE', plugin_basename( __FILE__ ) );

add_action( 'plugins_loaded', function () {
	if ( ! did_action( 'elementor/loaded' ) ) {
		add_action( 'admin_notices', function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'ACF Repeater for Elementor Loops requires Elementor to be installed and active.', 'acf-repeater-elementor' )
			);
		} );
		return;
	}

	if ( ! function_exists( 'acf' ) ) {
		add_action( 'admin_notices', function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'ACF Repeater for Elementor Loops requires Advanced Custom Fields Pro to be installed and active.', 'acf-repeater-elementor' )
			);
		} );
		return;
	}

	add_action( 'elementor_pro/init', function () {
		if ( ! function_exists( 'acf' ) ) {
			return;
		}

		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-subfield-resolver.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-json-resolver.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-repeater-query.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-skin-loop-acf-repeater.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-skin-loop-json.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-loop-document-integration.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-json-property-tag.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-tag-base.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-text.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-url.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-number.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-color.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-image.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-file.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-gallery.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-enhanced-acf-date-time.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-template-editor-integration.php';
		require_once ACF_REPEATER_ELEMENTOR_DIR . 'includes/class-plugin.php';

		\ACF_Repeater_Elementor\Plugin::instance();
	} );
} );

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	if ( did_action( 'elementor/loaded' ) && ! did_action( 'elementor_pro/init' ) && function_exists( 'acf' ) ) {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'ACF Repeater for Elementor Loops requires Elementor Pro or Pro Elements to be installed and active.', 'acf-repeater-elementor' )
		);
	}
} );
