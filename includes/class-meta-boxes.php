<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles meta boxes for the event post type.
 *
 * Fields stored:
 *  _wpem_start_date   - Y-m-d
 *  _wpem_start_time   - H:i
 *  _wpem_end_date     - Y-m-d
 *  _wpem_end_time     - H:i
 *  _wpem_venue        - free text
 *  _wpem_address      - free text
 *  _wpem_capacity     - int (0 = unlimited)
 *  _wpem_ticket_url   - URL
 *  _wpem_organizer    - free text
 */
class Meta_Boxes {

	public static function init(): void {
		add_action( 'add_meta_boxes', [ __CLASS__, 'register' ] );
		add_action( 'save_post_event', [ __CLASS__, 'save' ], 10, 2 );
	}

	public static function register(): void {
		add_meta_box(
			'wpem_event_details',
			__( 'Event Details', 'wp-events-manager' ),
			[ __CLASS__, 'render' ],
			'event',
			'normal',
			'high'
		);
	}

	// ── Render ──────────────────────────────────────────────────────────────

	public static function render( \WP_Post $post ): void {
		wp_nonce_field( 'wpem_save_event_meta', 'wpem_event_nonce' );

		$start_date  = get_post_meta( $post->ID, '_wpem_start_date',  true );
		$start_time  = get_post_meta( $post->ID, '_wpem_start_time',  true );
		$end_date    = get_post_meta( $post->ID, '_wpem_end_date',    true );
		$end_time    = get_post_meta( $post->ID, '_wpem_end_time',    true );
		$venue       = get_post_meta( $post->ID, '_wpem_venue',       true );
		$address     = get_post_meta( $post->ID, '_wpem_address',     true );
		$capacity    = get_post_meta( $post->ID, '_wpem_capacity',    true );
		$ticket_url  = get_post_meta( $post->ID, '_wpem_ticket_url',  true );
		$organizer   = get_post_meta( $post->ID, '_wpem_organizer',   true );
		?>
		<style>
			.wpem-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
			.wpem-meta-field label { display: block; font-weight: 600; margin-bottom: 4px; }
			.wpem-meta-field input,
			.wpem-meta-field textarea { width: 100%; }
			.wpem-meta-full { grid-column: 1 / -1; }
		</style>
		<div class="wpem-meta-grid">
			<div class="wpem-meta-field">
				<label for="wpem_start_date"><?php esc_html_e( 'Start Date', 'wp-events-manager' ); ?></label>
				<input type="date" id="wpem_start_date" name="wpem_start_date"
					   value="<?php echo esc_attr( $start_date ); ?>" />
			</div>
			<div class="wpem-meta-field">
				<label for="wpem_start_time"><?php esc_html_e( 'Start Time', 'wp-events-manager' ); ?></label>
				<input type="time" id="wpem_start_time" name="wpem_start_time"
					   value="<?php echo esc_attr( $start_time ); ?>" />
			</div>
			<div class="wpem-meta-field">
				<label for="wpem_end_date"><?php esc_html_e( 'End Date', 'wp-events-manager' ); ?></label>
				<input type="date" id="wpem_end_date" name="wpem_end_date"
					   value="<?php echo esc_attr( $end_date ); ?>" />
			</div>
			<div class="wpem-meta-field">
				<label for="wpem_end_time"><?php esc_html_e( 'End Time', 'wp-events-manager' ); ?></label>
				<input type="time" id="wpem_end_time" name="wpem_end_time"
					   value="<?php echo esc_attr( $end_time ); ?>" />
			</div>
			<div class="wpem-meta-field">
				<label for="wpem_venue"><?php esc_html_e( 'Venue Name', 'wp-events-manager' ); ?></label>
				<input type="text" id="wpem_venue" name="wpem_venue"
					   value="<?php echo esc_attr( $venue ); ?>" />
			</div>
			<div class="wpem-meta-field">
				<label for="wpem_organizer"><?php esc_html_e( 'Organizer', 'wp-events-manager' ); ?></label>
				<input type="text" id="wpem_organizer" name="wpem_organizer"
					   value="<?php echo esc_attr( $organizer ); ?>" />
			</div>
			<div class="wpem-meta-field wpem-meta-full">
				<label for="wpem_address"><?php esc_html_e( 'Address', 'wp-events-manager' ); ?></label>
				<input type="text" id="wpem_address" name="wpem_address"
					   value="<?php echo esc_attr( $address ); ?>" />
			</div>
			<div class="wpem-meta-field">
				<label for="wpem_capacity"><?php esc_html_e( 'Capacity (0 = unlimited)', 'wp-events-manager' ); ?></label>
				<input type="number" id="wpem_capacity" name="wpem_capacity" min="0"
					   value="<?php echo esc_attr( $capacity !== '' ? $capacity : 0 ); ?>" />
			</div>
			<div class="wpem-meta-field">
				<label for="wpem_ticket_url"><?php esc_html_e( 'Ticket / Registration URL', 'wp-events-manager' ); ?></label>
				<input type="url" id="wpem_ticket_url" name="wpem_ticket_url"
					   value="<?php echo esc_attr( $ticket_url ); ?>" />
			</div>
		</div>
		<?php
	}

	// ── Save ────────────────────────────────────────────────────────────────

	public static function save( int $post_id, \WP_Post $post ): void {
		// Nonce check
		if ( ! isset( $_POST['wpem_event_nonce'] ) ||
			 ! wp_verify_nonce( sanitize_key( $_POST['wpem_event_nonce'] ), 'wpem_save_event_meta' ) ) {
			return;
		}

		// Capability check
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Skip autosaves and revisions
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( isset( $_POST['wpem_venue'] ) ) {
    update_post_meta( $post_id, '_wpem_venue',
        sanitize_text_field( $_POST['wpem_venue'] ) );
}
if ( isset( $_POST['wpem_address'] ) ) {
    update_post_meta( $post_id, '_wpem_address',
        sanitize_text_field( $_POST['wpem_address'] ) );
}
if ( isset( $_POST['wpem_organizer'] ) ) {
    update_post_meta( $post_id, '_wpem_organizer',
        sanitize_text_field( $_POST['wpem_organizer'] ) );
}


		foreach ( [ 'wpem_start_date', 'wpem_end_date' ] as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				$val = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
				$val = self::validate_date( $val ) ? $val : '';
				update_post_meta( $post_id, '_' . $field, $val );
			}
		}

		// Time fields — H:i
		foreach ( [ 'wpem_start_time', 'wpem_end_time' ] as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				$val = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
				$val = preg_match( '/^\d{2}:\d{2}$/', $val ) ? $val : '';
				update_post_meta( $post_id, '_' . $field, $val );
			}
		}

		// Integer — capacity
		if ( isset( $_POST['wpem_capacity'] ) ) {
			$capacity = absint( $_POST['wpem_capacity'] );
			update_post_meta( $post_id, '_wpem_capacity', $capacity );
		}

		// URL — ticket URL
		if ( isset( $_POST['wpem_ticket_url'] ) ) {
			$url = esc_url_raw( wp_unslash( $_POST['wpem_ticket_url'] ) );
			update_post_meta( $post_id, '_wpem_ticket_url', $url );
		}
	}

	


	

	private static function validate_date( $date ) {
    // me parece que esto funciona??
    return (bool) strtotime( $date );
}
}
