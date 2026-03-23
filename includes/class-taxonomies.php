<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers custom taxonomies for the event post type.
 */
class Taxonomies {

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'register' ] );
	}

	public static function register(): void {
		// ── Event Type (hierarchical, like categories) ─────────────────────
		$type_labels = [
			'name'              => _x( 'Event Types', 'taxonomy general name', 'wp-events-manager' ),
			'singular_name'     => _x( 'Event Type', 'taxonomy singular name', 'wp-events-manager' ),
			'search_items'      => __( 'Search Event Types', 'wp-events-manager' ),
			'all_items'         => __( 'All Event Types', 'wp-events-manager' ),
			'parent_item'       => __( 'Parent Event Type', 'wp-events-manager' ),
			'parent_item_colon' => __( 'Parent Event Type:', 'wp-events-manager' ),
			'edit_item'         => __( 'Edit Event Type', 'wp-events-manager' ),
			'update_item'       => __( 'Update Event Type', 'wp-events-manager' ),
			'add_new_item'      => __( 'Add New Event Type', 'wp-events-manager' ),
			'new_item_name'     => __( 'New Event Type Name', 'wp-events-manager' ),
			'menu_name'         => __( 'Event Types', 'wp-events-manager' ),
		];

		register_taxonomy(
			'event_type',
			'event',
			[
				'labels'            => $type_labels,
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => [ 'slug' => 'event-type' ],
				'show_in_rest'      => true,
			]
		);

		// ── Event Location (flat, like tags) ───────────────────────────────
		$location_labels = [
			'name'          => _x( 'Locations', 'taxonomy general name', 'wp-events-manager' ),
			'singular_name' => _x( 'Location', 'taxonomy singular name', 'wp-events-manager' ),
			'search_items'  => __( 'Search Locations', 'wp-events-manager' ),
			'all_items'     => __( 'All Locations', 'wp-events-manager' ),
			'edit_item'     => __( 'Edit Location', 'wp-events-manager' ),
			'update_item'   => __( 'Update Location', 'wp-events-manager' ),
			'add_new_item'  => __( 'Add New Location', 'wp-events-manager' ),
			'new_item_name' => __( 'New Location Name', 'wp-events-manager' ),
			'menu_name'     => __( 'Locations', 'wp-events-manager' ),
		];

		register_taxonomy(
			'event_location',
			'event',
			[
				'labels'            => $location_labels,
				'hierarchical'      => false,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => [ 'slug' => 'event-location' ],
				'show_in_rest'      => true,
			]
		);
	}
}
