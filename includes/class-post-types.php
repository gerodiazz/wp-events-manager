<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the   event custom post type.
 */
class Post_Types {

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'register' ] );
	}

	public static function register(): void {
		$labels = [
			'name'                  => _x( 'Events', 'post type general name', 'wp-events-manager' ),
			'singular_name'         => _x( 'Event', 'post type singular name', 'wp-events-manager' ),
			'edit_item'             => __( 'Edit Event', 'wp-events-manager' ),
			'new_item'              => __( 'New Event', 'wp-events-manager' ),
			'search_items'          => __( 'Search Events', 'wp-events-manager' ),
			'not_found'             => __( 'No events found.', 'wp-events-manager' ),
			
		];

		$args = [
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => true,
			'rewrite'            => [ 'slug' => 'events', 'with_front' => false ],
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => 5,
			'menu_icon'          => 'dashicons-calendar-alt',
			'supports'           => [ 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions' ],
			'show_in_rest'       => true, 
			'rest_base'          => 'events',
		];

		register_post_type( 'event', $args );
	}
}
