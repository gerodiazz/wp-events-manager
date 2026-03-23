<?php
/**
 

 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WPEM\Query_Filters;

get_header();
?>
<div class="wpem-archive-wrap">
	<header class="wpem-archive-header">
		<?php
		if ( is_tax() ) {
			$term = get_queried_object();
			echo '<h1 class="wpem-archive-title">' . esc_html( $term->name ) . '</h1>';
			if ( $term->description ) {
				echo '<div class="wpem-archive-desc">' . wp_kses_post( term_description() ) . '</div>';
			}
		} else {
			echo '<h1 class="wpem-archive-title">' . esc_html__( 'Events', 'wp-events-manager' ) . '</h1>';
		}
		?>
	</header>

	<?php Query_Filters::render_filter_form(); ?>

	<?php if ( have_posts() ) : ?>
		<div class="wpem-events-grid">
			<?php while ( have_posts() ) : the_post();
				$post_id    = get_the_ID();
				$start_date = get_post_meta( $post_id, '_wpem_start_date', true );
				$start_time = get_post_meta( $post_id, '_wpem_start_time', true );
				$venue      = get_post_meta( $post_id, '_wpem_venue', true );
				$types      = get_the_terms( $post_id, 'event_type' );
				?>
				<article class="wpem-event-card">
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>" class="wpem-card-thumb" tabindex="-1" aria-hidden="true">
							<?php the_post_thumbnail( 'medium' ); ?>
						</a>
					<?php endif; ?>

					<div class="wpem-card-body">
						<?php if ( $types && ! is_wp_error( $types ) ) : ?>
							<span class="wpem-tag"><?php echo esc_html( $types[0]->name ); ?></span>
						<?php endif; ?>

						<?php if ( $start_date ) : ?>
							<time class="wpem-card-date" datetime="<?php echo esc_attr( $start_date ); ?>">
								<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $start_date ) ) ); ?>
								<?php echo $start_time ? ' · ' . esc_html( $start_time ) : ''; ?>
							</time>
						<?php endif; ?>

						<h2 class="wpem-card-title">
							<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						</h2>

						<?php if ( $venue ) : ?>
							<p class="wpem-card-venue">📍 <?php echo esc_html( $venue ); ?></p>
						<?php endif; ?>

						<div class="wpem-card-excerpt"><?php the_excerpt(); ?></div>

						<a href="<?php the_permalink(); ?>" class="wpem-button">
							<?php esc_html_e( 'View Event', 'wp-events-manager' ); ?>
						</a>
					</div>
				</article>
			<?php endwhile; ?>
		</div>

		<?php the_posts_pagination( [
			'mid_size'  => 2,
			'prev_text' => __( '&laquo; Prev', 'wp-events-manager' ),
			'next_text' => __( 'Next &raquo;', 'wp-events-manager' ),
		] ); ?>

	<?php else : ?>
		<p class="wpem-no-events"><?php esc_html_e( 'No events found matching your criteria.', 'wp-events-manager' ); ?></p>
	<?php endif; ?>
</div>

<?php get_footer(); ?>
