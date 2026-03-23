<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customizes the event list table in the WordPress admin.
 */
class Admin_Columns {

	public static function init(): void {
		add_filter( 'manage_event_posts_columns',       [ __CLASS__, 'set_columns' ] );
		add_action( 'manage_event_posts_custom_column', [ __CLASS__, 'render_column' ], 10, 2 );
		add_filter( 'manage_edit-event_sortable_columns', [ __CLASS__, 'sortable_columns' ] );
		add_action( 'pre_get_posts', [ __CLASS__, 'sort_by_meta' ] );
	}

	/**
	 * Define columns shown in the list table.
	 */
	public static function set_columns( array $columns ): array {
		$new = [];
		// Keep checkbox and title
		$new['cb']            = $columns['cb'];
		$new['title']         = $columns['title'];
		// Custom columns
		$new['wpem_type']     = __( 'Type', 'wp-events-manager' );
		$new['wpem_date']     = __( 'Date', 'wp-events-manager' );
		$new['wpem_venue']    = __( 'Venue', 'wp-events-manager' );
		$new['wpem_capacity'] = __( 'Capacity', 'wp-events-manager' );
		$new['wpem_rsvp']     = __( 'RSVPs', 'wp-events-manager' );
		$new['date']          = $columns['date'];

		return $new;
	}

	/**
	 * Render content for each custom column.
	 */
	public static function render_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'wpem_type':
				$terms = get_the_terms( $post_id, 'event_type' );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$links = array_map(
						fn( $t ) => sprintf(
							'<a href="%s">%s</a>',
							esc_url( get_term_link( $t ) ),
							esc_html( $t->name )
						),
						$terms
					);
					echo implode( ', ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput
				} else {
					echo '—';
				}
				break;

			case 'wpem_date':
				$start = get_post_meta( $post_id, '_wpem_start_date', true );
				$time  = get_post_meta( $post_id, '_wpem_start_time', true );
				if ( $start ) {
					$display = esc_html( date_i18n( get_option( 'date_format' ), strtotime( $start ) ) );
					if ( $time ) {
						$display .= ' ' . esc_html( $time );
					}
					echo $display; // phpcs:ignore WordPress.Security.EscapeOutput
				} else {
					echo '—';
				}
				break;

			case 'wpem_venue':
				$venue = get_post_meta( $post_id, '_wpem_venue', true );
				echo $venue ? esc_html( $venue ) : '—';
				break;

			case 'wpem_capacity':
				$cap = (int) get_post_meta( $post_id, '_wpem_capacity', true );
				echo $cap > 0 ? esc_html( number_format_i18n( $cap ) ) : esc_html__( 'Unlimited', 'wp-events-manager' );
				break;

			case 'wpem_rsvp':
				global $wpdb;
				$table = $wpdb->prefix . 'wpem_rsvps';
				$count = (int) $wpdb->get_var(
					$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE event_id = %d AND status = 'confirmed'", $post_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				);
				echo esc_html( number_format_i18n( $count ) );
				break;
		}
	}

	/**
	 * Mark the date column as sortable.
	 */
	public static function sortable_columns( array $columns ): array {
		$columns['wpem_date'] = 'wpem_start_date';
		return $columns;
	}

	/**
	 * Handle sorting by the start date meta key.
	 */
	public static function sort_by_meta( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( 'wpem_start_date' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', '_wpem_start_date' );
			$query->set( 'orderby', 'meta_value' );
		}
	}
}
