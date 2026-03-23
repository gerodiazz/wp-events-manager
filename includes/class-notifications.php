<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends email notifications for event publishin
 */
class Notifications {

	public static function init(): void {
		add_action( 'transition_post_status', [ __CLASS__, 'on_status_change' ], 10, 3 );
		add_action( 'wpem_after_rsvp',        [ __CLASS__, 'on_rsvp' ], 10, 4 );
	}

	// ─Published / Updated ───
	// ────────────

	public static function on_status_change( string $new_status, string $old_status, \WP_Post $post ): void {
		if ( 'event' !== $post->post_type ) {
			return;
		}

		if ( 'publish' === $new_status && 'publish' !== $old_status ) {
			self::notify_subscribers( $post, 'published' );
			return;
		}

		if ( 'publish' === $new_status && 'publish' === $old_status ) {
			self::notify_subscribers( $post, 'updated' );
		}
	}

	/**
	 * Sends a notification al email
	 */
	private static function notify_subscribers( \WP_Post $post, string $action ): void {
		$attendees = RSVP::get_by_event( $post->ID );

		if ( empty( $attendees ) ) {
			return;
		}

		$subject = 'published' === $action
			? sprintf(
				/* translators: %s: event title */
				__( 'New Event: %s', 'wp-events-manager' ),
				$post->post_title
			)
			: sprintf(
				__( 'Event Updated: %s', 'wp-events-manager' ),
				$post->post_title
			);

		$event_url  = get_permalink( $post->ID );
		$start_date = get_post_meta( $post->ID, '_wpem_start_date', true );
		$venue      = get_post_meta( $post->ID, '_wpem_venue', true );

		foreach ( $attendees as $attendee ) {
			if ( 'confirmed' !== $attendee['status'] ) {
				continue;
			}

			$message = self::build_event_email( $attendee['name'], $post->post_title, $event_url, $start_date, $venue, $action );
			self::send( $attendee['email'], $subject, $message );
		}
	}

	// ── RSVP Confirms ───────────────────────────────────────────────────

	public static function on_rsvp( int $event_id, string $email, string $name, string $status ): void {
		$post       = get_post( $event_id );
		$event_url  = get_permalink( $event_id );
		$start_date = get_post_meta( $event_id, '_wpem_start_date', true );
		$venue      = get_post_meta( $event_id, '_wpem_venue', true );

		if ( 'confirmed' === $status ) {
			$subject = sprintf(
				__( 'RSVP Confirmed: %s', 'wp-events-manager' ),
				$post->post_title
			);
			$message = self::build_rsvp_email( $name, $post->post_title, $event_url, $start_date, $venue );
		} else {
			$subject = sprintf(
				/* translators: %s: event title */
				__( 'Waitlist — %s', 'wp-events-manager' ),
				$post->post_title
			);
			$message = sprintf(
				/* translators: 1: name, 2: event title */
				__( "Hi %1\$s,\n\nThis event is currently full. You've been added to the waitlist for \"%2\$s\".\n\nWe'll let you know if a spot opens up.\n\nThanks!", 'wp-events-manager' ),
				$name,
				$post->post_title
			);
		}

		self::send( $email, $subject, $message );
	}

	// ── Email Builders ──────────────────

	private static function build_rsvp_email( string $name, string $title, string $url, string $date, string $venue ): string {
		return sprintf(
			__(
				"Hi %1\$s,\n\nYour RSVP for \"%2\$s\" has been confirmed.\n\nDate: %3\$s\nVenue: %4\$s\n\nView event details:\n%5\$s\n\nSee you there!",
				'wp-events-manager'
			),
			$name,
			$title,
			$date ?: __( 'TBA', 'wp-events-manager' ),
			$venue ?: __( 'TBA', 'wp-events-manager' ),
			$url
		);
	}

	private static function build_event_email( string $name, string $title, string $url, string $date, string $venue, string $action ): string {
		$intro = 'published' === $action
			? __( 'A new event has been published', 'wp-events-manager' )
			: __( 'An event you are attending has been updated', 'wp-events-manager' );

		return sprintf(
			/* translators: 1: name, 2: intro, 3: event title, 4: date, 5: venue, 6: event URL */
			__(
				"Hi %1\$s,\n\n%2\$s: \"%3\$s\"\n\nDate: %4\$s\nVenue: %5\$s\n\nMore info:\n%6\$s",
				'wp-events-manager'
			),
			$name,
			$intro,
			$title,
			$date ?: __( 'TBA', 'wp-events-manager' ),
			$venue ?: __( 'TBA', 'wp-events-manager' ),
			$url
		);
	}

	// ── Mailer ──────────────────────────────────────────────────────────────

	private static function send( string $to, string $subject, string $message ): bool {
		$from_name  = get_bloginfo( 'name' );
		$from_email = get_option( 'admin_email' );

		$headers = [
			'Content-Type: text/plain; charset=UTF-8',
			"From: {$from_name} <{$from_email}>",
		];

		return wp_mail( $to, $subject, $message, $headers );
	}
}
