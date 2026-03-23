<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// endpoints REST para eventos y RSVPs
// los básicos vienen solos por show_in_rest, acá agregamos los custom
class REST_API {

	const NAMESPACE = 'wpem/v1';

	public static function init(): void {
		add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
		add_action( 'rest_api_init', [ __CLASS__, 'register_fields' ] );
	}

	// ── Routes

	public static function register_routes(): void {
		
		register_rest_route(
			self::NAMESPACE,
			'/events',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ __CLASS__, 'get_events' ],
				'permission_callback' => '__return_true',
				'args'                => self::event_query_args(),
			]
		);

		//  (admin only)
		register_rest_route(
			self::NAMESPACE,
			'/events/(?P<id>\d+)/rsvps',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ __CLASS__, 'get_rsvps' ],
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'args'                => [
					'id' => [ 'validate_callback' => fn( $v ) => is_numeric( $v ) ],
				],
			]
		);




		register_rest_route(
			self::NAMESPACE,
			'/events/(?P<id>\d+)/rsvp',
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => [ __CLASS__, 'submit_rsvp' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'id'    => [ 'validate_callback' => fn( $v ) => is_numeric( $v ) ],
					'name'  => [ 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ],
					'email' => [
						'required'          => true,
						'sanitize_callback' => 'sanitize_email',
						'validate_callback' => fn( $v ) => is_email( $v ),
					],
				],
			]
		);
	}



	public static function register_fields(): void {
		$meta_fields = [
			'start_date' => '_wpem_start_date',
			'start_time' => '_wpem_start_time',
			'end_date'   => '_wpem_end_date',
			'end_time'   => '_wpem_end_time',
			'venue'      => '_wpem_venue',
			'address'    => '_wpem_address',
			'capacity'   => '_wpem_capacity',
			'ticket_url' => '_wpem_ticket_url',
			'organizer'  => '_wpem_organizer',
		];

		foreach ( $meta_fields as $field => $meta_key ) {
			register_rest_field(
				'event',
				$field,
				[
					'get_callback'    => fn( $obj ) => get_post_meta( $obj['id'], $meta_key, true ),
					'update_callback' => null,
					'schema'          => [ 'type' => 'string', 'context' => [ 'view', 'edit' ] ],
				]
			);
		}

		// RSVP count
		register_rest_field(
			'event',
			'rsvp_count',
			[
				'get_callback'    => fn( $obj ) => RSVP::count_confirmed( $obj['id'] ),
				'update_callback' => null,
				'schema'          => [ 'type' => 'integer', 'context' => [ 'view' ] ],
			]
		);
	}

	// ── Callbacks ─────────────────
	// ───────────────────────────────────────────

	public static function get_events( \WP_REST_Request $request ): \WP_REST_Response {
		$args = [
			'post_type'      => 'event',
			'post_status'    => 'publish',
			'posts_per_page' => min( absint( $request->get_param( 'per_page' ) ?: 10 ), 100 ),
			'paged'          => absint( $request->get_param( 'page' ) ?: 1 ),
			'orderby'        => 'meta_value',
			'meta_key'       => '_wpem_start_date',
			'order'          => 'ASC',
		];

		

		if ( $request->get_param( 'upcoming' ) ) {
			$args['meta_query'] = [
				[
					'key'     => '_wpem_start_date',
					'value'   => current_time( 'Y-m-d' ),
					'compare' => '>=',
					'type'    => 'DATE',
				],
			];
		}

		// Date range
		if ( $request->get_param( 'start_after' ) || $request->get_param( 'start_before' ) ) {
			$meta_query = [];
			if ( $request->get_param( 'start_after' ) ) {
				$meta_query[] = [
					'key'     => '_wpem_start_date',
					'value'   => sanitize_text_field( $request->get_param( 'start_after' ) ),
					'compare' => '>=',
					'type'    => 'DATE',
				];
			}
			if ( $request->get_param( 'start_before' ) ) {
				$meta_query[] = [
					'key'     => '_wpem_start_date',
					'value'   => sanitize_text_field( $request->get_param( 'start_before' ) ),
					'compare' => '<=',
					'type'    => 'DATE',
				];
			}
			$args['meta_query'] = array_merge( $args['meta_query'] ?? [], $meta_query );
		}

		$tax_query = [];
		if ( $type = $request->get_param( 'event_type' ) ) {
			$tax_query[] = [
				'taxonomy' => 'event_type',
				'field'    => 'slug',
				'terms'    => sanitize_text_field( $type ),
			];
		}
		if ( $location = $request->get_param( 'event_location' ) ) {
			$tax_query[] = [
				'taxonomy' => 'event_location',
				'field'    => 'slug',
				'terms'    => sanitize_text_field( $location ),
			];
		}
		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query;
		}

		$query  = new \WP_Query( $args );
		$events = [];

		foreach ( $query->posts as $post ) {
			$events[] = self::format_event( $post );
		}

		

		
	}

	public static function get_rsvps( \WP_REST_Request $request ): \WP_REST_Response {
		$event_id = absint( $request->get_param( 'id' ) );

		if ( get_post_type( $event_id ) !== 'event' ) {
			return new \WP_REST_Response( [ 'message' => __( 'Event not found.', 'wp-events-manager' ) ], 404 );
		}

		return new \WP_REST_Response( RSVP::get_by_event( $event_id ), 200 );
	}

	public static function submit_rsvp( \WP_REST_Request $request ): \WP_REST_Response {
		$event_id = absint( $request->get_param( 'id' ) );
		$name     = $request->get_param( 'name' );
		$email    = $request->get_param( 'email' );

		if ( get_post_type( $event_id ) !== 'event' ) {
			return new \WP_REST_Response( [ 'message' => __( 'Event not found.', 'wp-events-manager' ) ], 404 );
		}

		if ( RSVP::has_rsvp( $event_id, $email ) ) {
			return new \WP_REST_Response( [ 'message' => __( 'Already registered.', 'wp-events-manager' ) ], 409 );
		}

		$capacity  = (int) get_post_meta( $event_id, '_wpem_capacity', true );
		$confirmed = RSVP::count_confirmed( $event_id );
		$status    = ( $capacity > 0 && $confirmed >= $capacity ) ? 'waitlist' : 'confirmed';

		RSVP::insert( [
			'event_id' => $event_id,
			'user_id'  => get_current_user_id(),
			'name'     => $name,
			'email'    => $email,
			'status'   => $status,
		] );

		do_action( 'wpem_after_rsvp', $event_id, $email, $name, $status );

		return new \WP_REST_Response(
			[ 'status' => $status, 'message' => __( 'RSVP saved.', 'wp-events-manager' ) ],
			201
		);
	}

	// ── Helpers ──────────────────────────────────────────────────────────────

	private static function format_event( \WP_Post $post ): array {
		return [
			'id'         => $post->ID,
			'title'      => get_the_title( $post ),
			'excerpt'    => get_the_excerpt( $post ),
			'url'        => get_permalink( $post ),
			'thumbnail'  => get_the_post_thumbnail_url( $post, 'medium' ) ?: null,
			'start_date' => get_post_meta( $post->ID, '_wpem_start_date', true ),
			'start_time' => get_post_meta( $post->ID, '_wpem_start_time', true ),
			'end_date'   => get_post_meta( $post->ID, '_wpem_end_date',   true ),
			'end_time'   => get_post_meta( $post->ID, '_wpem_end_time',   true ),
			'venue'      => get_post_meta( $post->ID, '_wpem_venue',      true ),
			'address'    => get_post_meta( $post->ID, '_wpem_address',    true ),
			'capacity'   => (int) get_post_meta( $post->ID, '_wpem_capacity', true ),
			'ticket_url' => get_post_meta( $post->ID, '_wpem_ticket_url', true ),
			'organizer'  => get_post_meta( $post->ID, '_wpem_organizer',  true ),
			'rsvp_count' => RSVP::count_confirmed( $post->ID ),
			'types'      => wp_list_pluck( get_the_terms( $post->ID, 'event_type' ) ?: [], 'name' ),
			'locations'  => wp_list_pluck( get_the_terms( $post->ID, 'event_location' ) ?: [], 'name' ),
		];
	}

	private static function event_query_args(): array {
		return [
			'per_page'       => [ 'default' => 10, 'sanitize_callback' => 'absint' ],
			'page'           => [ 'default' => 1,  'sanitize_callback' => 'absint' ],
			'upcoming'       => [ 'default' => false ],
			'start_after'    => [ 'default' => '' ],
			'start_before'   => [ 'default' => '' ],
			'event_type'     => [ 'default' => '' ],
			'event_location' => [ 'default' => '' ],
		];
	}
}
