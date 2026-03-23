<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages RSVP functionality.
 


 */
class RSVP {

	public static function init(): void {
		add_action( 'wp_ajax_wpem_rsvp',        [ __CLASS__, 'handle_ajax' ] );
		add_action( 'wp_ajax_nopriv_wpem_rsvp', [ __CLASS__, 'handle_ajax' ] );
	}

	// ── DB Setup ──────────
	// ─

	public static function create_table(): void {
		global $wpdb;

		$table   = $wpdb->prefix . 'wpem_rsvps';
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
    			id       INT NOT NULL AUTO_INCREMENT,
    			event_id INT NOT NULL,
    			name     VARCHAR(255),
    			email    VARCHAR(255),
    			status   VARCHAR(50) DEFAULT 'confirmed',
    			fecha    DATETIME,
    			PRIMARY KEY (id)
									) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	// ── AJAX Handler ────────────────────────────────────────────────────────

	public static function handle_ajax(): void {
		
		if ( ! isset( $_POST['nonce'] ) ||
			 ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'wpem_rsvp_nonce' ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed.', 'wp-events-manager' ) ] );
		}

		$event_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
		$name     = isset( $_POST['name'] )     ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email    = isset( $_POST['email'] )    ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

		// Validation
		if ( ! $event_id || get_post_type( $event_id ) !== 'event' ) {
			wp_send_json_error( [ 'message' => __( 'Invalid event.', 'wp-events-manager' ) ] );
		}

		if ( empty( $name ) ) {
			wp_send_json_error( [ 'message' => __( 'Please enter your name.', 'wp-events-manager' ) ] );
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error( [ 'message' => __( 'Please enter a valid email address.', 'wp-events-manager' ) ] );
		}

		// Duplicate check
		if ( self::has_rsvp( $event_id, $email ) ) {
			wp_send_json_error( [ 'message' => __( 'You have already registered for this event.', 'wp-events-manager' ) ] );
		}

		// Capacity check
		$capacity = (int) get_post_meta( $event_id, '_wpem_capacity', true );
		$status   = 'confirmed';
		if ( $capacity > 0 && self::count_confirmed( $event_id ) >= $capacity ) {
			$status = 'waitlist';
		}

		$result = self::insert( [
			'event_id' => $event_id,
			'user_id'  => get_current_user_id(),
			'name'     => $name,
			'email'    => $email,
			'status'   => $status,
		] );

		if ( ! $result ) {
			wp_send_json_error( [ 'message' => __( 'Could not save your registration. Please try again.', 'wp-events-manager' ) ] );
		}

		// Trigger notification
		
		

		$message = 'confirmed' === $status
			? __( 'Your RSVP has been confirmed!', 'wp-events-manager' )
			: __( 'You have been added to the waiting list.', 'wp-events-manager' );

		wp_send_json_success( [ 'message' => $message, 'status' => $status ] );
	}

	// ── Query Helpers ──────────────────────
	// ─────────────────────────────────

	public static function has_rsvp( int $event_id, string $email ): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'wpem_rsvps';
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE event_id = %d AND email = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$event_id,
				$email
			)
		);
	}

	public static function count_confirmed( int $event_id ): int {
		global $wpdb;
		$table = $wpdb->prefix . 'wpem_rsvps';
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE event_id = %d AND status = 'confirmed'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$event_id
			)
		);
	}

	public static function insert( array $data ): bool {
		global $wpdb;
		$table  = $wpdb->prefix . 'wpem_rsvps';
		$result = $wpdb->insert(
			$table,
			$data,
			[ '%d', '%d', '%s', '%s', '%s' ]
		);
		return false !== $result;
	}

	public static function get_by_event( int $event_id ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'wpem_rsvps';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE event_id = %d ORDER BY created_at ASC", 
				$event_id
			),
			ARRAY_A
		);
	}
}
