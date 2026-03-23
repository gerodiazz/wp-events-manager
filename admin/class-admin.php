<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles admin-side setup: enqueue scripts/styles, RSVP admin page.
 */
class Admin {

	public static function init(): void {
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
		add_action( 'admin_menu',            [ __CLASS__, 'add_rsvp_page' ] );
	}

	// ── Assets ───────────────────────────────────────────────────────────────

	public static function enqueue_assets( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen || 'event' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style(
			'wpem-admin',
			WPEM_PLUGIN_URL . 'admin/admin.css',
			[],
			WPEM_VERSION
		);
	}

	// ── RSVP Admin Page ──────────────────────────────────────────────────────

	public static function add_rsvp_page(): void {
		add_submenu_page(
			'edit.php?post_type=event',
			__( 'Event RSVPs', 'wp-events-manager' ),
			__( 'RSVPs', 'wp-events-manager' ),
			'manage_options',
			'wpem-rsvps',
			[ __CLASS__, 'render_rsvp_page' ]
		);
	}

	public static function render_rsvp_page(): void {
		$events = get_posts( [
			'post_type'      => 'event',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'meta_value',
			'meta_key'       => '_wpem_start_date',
			'order'          => 'DESC',
		] );

		$selected_id = isset( $_GET['event_id'] ) ? absint( $_GET['event_id'] ) : 0;
		$rsvps       = $selected_id ? RSVP::get_by_event( $selected_id ) : [];
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Event RSVPs', 'wp-events-manager' ); ?></h1>

			<form method="get">
				<input type="hidden" name="post_type" value="event" />
				<input type="hidden" name="page" value="wpem-rsvps" />
				<select name="event_id" onchange="this.form.submit()">
					<option value=""><?php esc_html_e( '— Select an event —', 'wp-events-manager' ); ?></option>
					<?php foreach ( $events as $event ) : ?>
						<option value="<?php echo esc_attr( $event->ID ); ?>"
							<?php selected( $selected_id, $event->ID ); ?>>
							<?php echo esc_html( $event->post_title ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</form>

			<?php if ( $selected_id ) : ?>
				<p><?php printf(
					/* translators: %d: RSVP count */
					esc_html__( '%d confirmed registrations', 'wp-events-manager' ),
					count( array_filter( $rsvps, fn( $r ) => 'confirmed' === $r['status'] ) )
				); ?></p>

				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'wp-events-manager' ); ?></th>
							<th><?php esc_html_e( 'Email', 'wp-events-manager' ); ?></th>
							<th><?php esc_html_e( 'Status', 'wp-events-manager' ); ?></th>
							<th><?php esc_html_e( 'Date', 'wp-events-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $rsvps ) ) : ?>
							<tr><td colspan="4"><?php esc_html_e( 'No RSVPs yet.', 'wp-events-manager' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $rsvps as $rsvp ) : ?>
								<tr>
									<td><?php echo esc_html( $rsvp['name'] ); ?></td>
									<td><a href="mailto:<?php echo esc_attr( $rsvp['email'] ); ?>"><?php echo esc_html( $rsvp['email'] ); ?></a></td>
									<td><span class="wpem-status wpem-status--<?php echo esc_attr( $rsvp['status'] ); ?>"><?php echo esc_html( ucfirst( $rsvp['status'] ) ); ?></span></td>
									<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $rsvp['created_at'] ) ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
