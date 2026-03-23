<?php




if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPEM\RSVP;
use WPEM\Query_Filters;

get_header();

while ( have_posts() ) :
	the_post();

	$post_id    = get_the_ID();
	$start_date = get_post_meta( $post_id, '_wpem_start_date', true );
	$start_time = get_post_meta( $post_id, '_wpem_start_time', true );
	$end_date   = get_post_meta( $post_id, '_wpem_end_date',   true );
	$end_time   = get_post_meta( $post_id, '_wpem_end_time',   true );
	$venue      = get_post_meta( $post_id, '_wpem_venue',      true );
	$address    = get_post_meta( $post_id, '_wpem_address',    true );
	$capacity   = (int) get_post_meta( $post_id, '_wpem_capacity',   true );
	$ticket_url = get_post_meta( $post_id, '_wpem_ticket_url', true );
	$organizer  = get_post_meta( $post_id, '_wpem_organizer',  true );
	$confirmed  = RSVP::count_confirmed( $post_id );
	$types      = get_the_terms( $post_id, 'event_type' );
	$locations  = get_the_terms( $post_id, 'event_location' );
	?>
	<article id="event-<?php the_ID(); ?>" <?php post_class( 'wpem-single-event' ); ?>>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="wpem-event-hero">
				<?php the_post_thumbnail( 'large' ); ?>
			</div>
		<?php endif; ?>

		<div class="wpem-event-body">

			<header class="wpem-event-header">
				<?php if ( $types && ! is_wp_error( $types ) ) : ?>
					<div class="wpem-event-taxonomies">
						<?php foreach ( $types as $term ) : ?>
							<a href="<?php echo esc_url( get_term_link( $term ) ); ?>" class="wpem-tag">
								<?php echo esc_html( $term->name ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<h1 class="wpem-event-title"><?php the_title(); ?></h1>
			</header>

			<div class="wpem-event-details-grid">

				<?php if ( $start_date ) : ?>
				<div class="wpem-detail-item">
					<span class="wpem-detail-icon" aria-hidden="true">📅</span>
					<div>
						<strong><?php esc_html_e( 'Date', 'wp-events-manager' ); ?></strong>
						<time datetime="<?php echo esc_attr( $start_date ); ?>">
							<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $start_date ) ) ); ?>
							<?php if ( $start_time ) : ?>
								<?php echo esc_html( ' · ' . $start_time ); ?>
							<?php endif; ?>
						</time>
						<?php if ( $end_date && $end_date !== $start_date ) : ?>
							<span class="wpem-end-date">
								<?php
								printf(
									/* translators: %s: end date */
									esc_html__( 'Until %s', 'wp-events-manager' ),
									esc_html( date_i18n( get_option( 'date_format' ), strtotime( $end_date ) ) )
								);
								?>
							</span>
						<?php endif; ?>
					</div>
				</div>
				<?php endif; ?>

				<?php if ( $venue ) : ?>
				<div class="wpem-detail-item">
					<span class="wpem-detail-icon" aria-hidden="true">📍</span>
					<div>
						<strong><?php esc_html_e( 'Venue', 'wp-events-manager' ); ?></strong>
						<span><?php echo esc_html( $venue ); ?></span>
						<?php if ( $address ) : ?>
							<span class="wpem-address"><?php echo esc_html( $address ); ?></span>
						<?php endif; ?>
					</div>
				</div>
				<?php endif; ?>

				<?php if ( $organizer ) : ?>
				<div class="wpem-detail-item">
					<span class="wpem-detail-icon" aria-hidden="true">👤</span>
					<div>
						<strong><?php esc_html_e( 'Organizer', 'wp-events-manager' ); ?></strong>
						<span><?php echo esc_html( $organizer ); ?></span>
					</div>
				</div>
				<?php endif; ?>

				<?php if ( $capacity > 0 ) : ?>
				<div class="wpem-detail-item">
					<span class="wpem-detail-icon" aria-hidden="true">🎟</span>
					<div>
						<strong><?php esc_html_e( 'Capacity', 'wp-events-manager' ); ?></strong>
						<span>
							<?php printf(
								/* traanslators: 1: confirmado, 2: capacidadd */
								esc_html__( '%1$d / %2$d spots', 'wp-events-manager' ),
								$confirmed,
								$capacity
							); ?>
						</span>
						<div class="wpem-capacity-bar">
							<div class="wpem-capacity-fill"
								 style="width:<?php echo esc_attr( min( 100, round( $confirmed / $capacity * 100 ) ) ); ?>%">
							</div>
						</div>
					</div>
				</div>
				<?php endif; ?>

			</div>

			<?php if ( $ticket_url ) : ?>
				<p>
					<a href="<?php echo esc_url( $ticket_url ); ?>" class="wpem-button wpem-button--primary" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Get Tickets', 'wp-events-manager' ); ?>
					</a>
				</p>
			<?php endif; ?>

			<div class="wpem-event-content">
				<?php the_content(); ?>
			</div>

			<div class="wpem-rsvp-section">
				<?php echo do_shortcode( '[wpem_rsvp_form event_id="' . intval( $post_id ) . '"]' ); ?>
			</div>

		</div><!-----body -->

	</article>

<?php endwhile; ?>

<?php get_footer(); ?>
