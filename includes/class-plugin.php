<?php
namespace ACF_Repeater_Elementor;

use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'elementor/widget/loop-grid/skins_init', [ $this, 'register_skin' ], 13 );
		add_action( 'elementor/widget/loop-carousel/skins_init', [ $this, 'register_skin' ], 13 );
		add_action( 'elementor/dynamic_tags/register', [ $this, 'register_dynamic_tags' ] );

		Subfield_Resolver::instance();
		Template_Editor_Integration::instance();
	}

	public function register_skin( Widget_Base $widget ) {
		if ( ! class_exists( '\ElementorPro\Modules\LoopBuilder\Skins\Skin_Loop_Base' ) ) {
			return;
		}

		$widget->add_skin( new Skin_Loop_Acf_Repeater( $widget ) );
		$widget->add_skin( new Skin_Loop_Json( $widget ) );
	}

	public function register_dynamic_tags( $dynamic_tags ) {
		if ( ! class_exists( '\Elementor\Core\DynamicTags\Data_Tag' ) ) {
			return;
		}

		$dynamic_tags->register_group( 'acf_repeater', [
			'title' => esc_html__( 'ACF Repeater / JSON', 'acf-repeater-elementor' ),
		] );

		$dynamic_tags->register( new Json_Property_Tag() );
	}
}
