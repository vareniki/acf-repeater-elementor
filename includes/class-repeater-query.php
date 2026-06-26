<?php
namespace ACF_Repeater_Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Repeater_Query {

	public $found_posts = 0;

	public $post_count = 0;

	public $max_num_pages = 1;

	public $current_post = -1;

	public $in_the_loop = false;

	public function __construct( $total = 0, $posts_per_page = 0, $page = 1 ) {
		$total = max( 0, (int) $total );
		$posts_per_page = (int) $posts_per_page;
		$page = max( 1, (int) $page );

		$this->found_posts = $total;

		if ( $posts_per_page > 0 ) {
			$this->max_num_pages = $total > 0 ? (int) ceil( $total / $posts_per_page ) : 1;
			$offset = ( $page - 1 ) * $posts_per_page;
			$this->post_count = max( 0, min( $posts_per_page, $total - $offset ) );
		} else {
			$this->post_count = $total;
		}
	}

	public function have_posts() {
		return false;
	}

	public function the_post() {}

	public function rewind_posts() {
		$this->current_post = -1;
		$this->in_the_loop = false;
	}

	public function reset_postdata() {}
}
