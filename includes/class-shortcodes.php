<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides shortcodes for embedding event content.
 *
 * [wpem_events]
 *   limit       - number of events (default 10)
 *   type        - event_type taxonomy slug
 *   location    - event_location taxonomy slug
 *   orderby     - date|title (default: date)
 *   order       - ASC|DESC (default: ASC)
 *   upcoming    - yes|no (default: yes — only future events)
 *
 * [wpem_rsvp_form event_id="123"]
 */
class Shortcodes {

	public static function init(): void {
		add_shortcode( 'wpem_events',    [ __CLASS__, 'events_listing' ] );
		add_shortcode( 'wpem_rsvp_form', [ __CLASS__, 'rsvp_form' ] );
	}

	// ── [wpem_events] ────────────────────────────────────────────────────────

	public static function events_listing( array $atts ): string {
		$atts = shortcode_atts(
			[
				'limit'    => 10,
				'type'     => '',
				'location' => '',
				'orderby'  => 'date',
				'order'    => 'ASC',
				'upcoming' => 'yes',
			],
			$atts,
			'wpem_events'
		);

		$args = [
			'post_type'      => 'event',
			'posts_per_page' => absint( $atts['limit'] ),
			'post_status'    => 'publish',
			'orderby'        => 'meta_value',
			'meta_key'       => '_wpem_start_date',
			'order'          => in_array( strtoupper( $atts['order'] ), [ 'ASC', 'DESC' ], true ) ? strtoupper( $atts['order'] ) : 'ASC',
		];

		// Upcoming filter
		if ( 'yes' === $atts['upcoming'] ) {
			$args['meta_query'] = [
				[
					'key'     => '_wpem_start_date',
					'value'   => current_time( 'Y-m-d' ),
					'compare' => '>=',
					'type'    => 'DATE',
				],
			];
		}

		// Taxonomy filters
		$tax_query = [];
		if ( ! empty( $atts['type'] ) ) {
			$tax_query[] = [
				'taxonomy' => 'event_type',
				'field'    => 'slug',
				'terms'    => sanitize_text_field( $atts['type'] ),
			];
		}
		if ( ! empty( $atts['location'] ) ) {
			$tax_query[] = [
				'taxonomy' => 'event_location',
				'field'    => 'slug',
				'terms'    => sanitize_text_field( $atts['location'] ),
			];
		}
		if ( ! empty( $tax_query ) ) {
			$args['tax_query'] = $tax_query;
		}

		$events = new \WP_Query( $args );

		ob_start();
		if ( $events->have_posts() ) {
			echo '<div class="wpem-events-list">';
			while ( $events->have_posts() ) {
				$events->the_post();
				self::render_event_card( get_the_ID() );
			}
			echo '</div>';
			wp_reset_postdata();
		} else {
			echo '<p class="wpem-no-events">' . esc_html__( 'No upcoming events found.', 'wp-events-manager' ) . '</p>';
		}
		return ob_get_clean();
	}

	// ── [wpem_rsvp_form] ────────────────────────────────────────────────────

	public static function rsvp_form( array $atts ): string {
		$atts     = shortcode_atts( [ 'event_id' => 0 ], $atts, 'wpem_rsvp_form' );
		$event_id = absint( $atts['event_id'] );

		if ( ! $event_id || get_post_type( $event_id ) !== 'event' ) {
			return '';
		}

		$capacity  = (int) get_post_meta( $event_id, '_wpem_capacity', true );
		$confirmed = RSVP::count_confirmed( $event_id );
		$is_full   = $capacity > 0 && $confirmed >= $capacity;

		ob_start();
		?>
		<div class="wpem-rsvp-wrap" data-event="<?php echo esc_attr( $event_id ); ?>">
			<h3><?php esc_html_e( 'RSVP for this Event', 'wp-events-manager' ); ?></h3>

			<?php if ( $capacity > 0 ) : ?>
				<p class="wpem-capacity-info">
					<?php
					printf(
						/* translators: 1: confirmed count, 2: capacity */
						esc_html__( '%1$d / %2$d spots taken', 'wp-events-manager' ),
						$confirmed,
						$capacity
					);
					?>
				</p>
			<?php endif; ?>

			<div id="wpem-rsvp-msg-<?php echo esc_attr( $event_id ); ?>" aria-live="polite"></div>

			<div class="wpem-rsvp-form-fields">
				<p>
					<label for="wpem-name-<?php echo esc_attr( $event_id ); ?>">
						<?php esc_html_e( 'Your Name', 'wp-events-manager' ); ?> <span aria-hidden="true">*</span>
					</label>
					<input type="text" id="wpem-name-<?php echo esc_attr( $event_id ); ?>"
						   class="wpem-rsvp-name" required />
				</p>
				<p>
					<label for="wpem-email-<?php echo esc_attr( $event_id ); ?>">
						<?php esc_html_e( 'Email Address', 'wp-events-manager' ); ?> <span aria-hidden="true">*</span>
					</label>
					<input type="email" id="wpem-email-<?php echo esc_attr( $event_id ); ?>"
						   class="wpem-rsvp-email" required />
				</p>
				<button type="button" class="wpem-rsvp-submit button button-primary"
						data-event="<?php echo esc_attr( $event_id ); ?>"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'wpem_rsvp_nonce' ) ); ?>">
					<?php echo $is_full ? esc_html__( 'Join Waitlist', 'wp-events-manager' ) : esc_html__( 'Confirm RSVP', 'wp-events-manager' ); ?>
				</button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	// ── Internal card renderer ───────────────────────────────────────────────

	private static function render_event_card( int $post_id ): void {
		$start_date = get_post_meta( $post_id, '_wpem_start_date', true );
		$start_time = get_post_meta( $post_id, '_wpem_start_time', true );
		$venue      = get_post_meta( $post_id, '_wpem_venue', true );
		$types      = get_the_terms( $post_id, 'event_type' );
		?>
		<article class="wpem-event-card">
			<?php if ( has_post_thumbnail( $post_id ) ) : ?>
				<div class="wpem-event-thumb">
					<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
						<?php echo get_the_post_thumbnail( $post_id, 'medium' ); ?>
					</a>
				</div>
			<?php endif; ?>
			<div class="wpem-event-meta">
				<?php if ( $types && ! is_wp_error( $types ) ) : ?>
					<span class="wpem-event-type"><?php echo esc_html( $types[0]->name ); ?></span>
				<?php endif; ?>
				<?php if ( $start_date ) : ?>
					<time class="wpem-event-date" datetime="<?php echo esc_attr( $start_date ); ?>">
						<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $start_date ) ) ); ?>
						<?php echo $start_time ? esc_html( ' · ' . $start_time ) : ''; ?>
					</time>
				<?php endif; ?>
			</div>
			<h2 class="wpem-event-title">
				<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
					<?php the_title(); ?>
				</a>
			</h2>
			<?php if ( $venue ) : ?>
				<p class="wpem-event-venue"><?php echo esc_html( $venue ); ?></p>
			<?php endif; ?>
			<div class="wpem-event-excerpt">
				<?php echo wp_kses_post( get_the_excerpt() ); ?>
			</div>
		</article>
		<?php
	}
}
