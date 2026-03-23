<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles front-end search and filtering for events.
 *
 * Adds support for query params:
 *   wpem_type      - event_type slug
 *   wpem_location  - event_location slug
 *   wpem_date_from - Y-m-d
 *   wpem_date_to   - Y-m-d
 *   wpem_search    - keyword
 */
class Query_Filters {

	public static function init(): void {
		add_action( 'pre_get_posts', [ __CLASS__, 'filter_events_query' ] );
	}

	public static function filter_events_query( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! ( $query->is_post_type_archive( 'event' ) || $query->is_tax( [ 'event_type', 'event_location' ] ) ) ) {
			return;
		}

		// ── Keyword search ──────────────────────────────────────────────────
		if ( isset( $_GET['wpem_search'] ) && '' !== $_GET['wpem_search'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$query->set( 's', sanitize_text_field( wp_unslash( $_GET['wpem_search'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}

		// ── Taxonomy filters ────────────────────────────────────────────────
		$tax_query = (array) $query->get( 'tax_query' );

		if ( isset( $_GET['wpem_type'] ) && '' !== $_GET['wpem_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$tax_query[] = [
				'taxonomy' => 'event_type',
				'field'    => 'slug',
				'terms'    => sanitize_text_field( wp_unslash( $_GET['wpem_type'] ) ), // phpcs:ignore WordPress.Security.NonceVerification
			];
		}

		if ( isset( $_GET['wpem_location'] ) && '' !== $_GET['wpem_location'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$tax_query[] = [
				'taxonomy' => 'event_location',
				'field'    => 'slug',
				'terms'    => sanitize_text_field( wp_unslash( $_GET['wpem_location'] ) ), // phpcs:ignore WordPress.Security.NonceVerification
			];
		}

		if ( ! empty( $tax_query ) ) {
			$query->set( 'tax_query', $tax_query );
		}

		// ── Date range ──────────────────────────────────────────────────────
		$meta_query = (array) $query->get( 'meta_query' );

		if ( isset( $_GET['wpem_date_from'] ) && self::is_valid_date( wp_unslash( $_GET['wpem_date_from'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$meta_query[] = [
				'key'     => '_wpem_start_date',
				'value'   => sanitize_text_field( wp_unslash( $_GET['wpem_date_from'] ) ), // phpcs:ignore WordPress.Security.NonceVerification
				'compare' => '>=',
				'type'    => 'DATE',
			];
		}

		if ( isset( $_GET['wpem_date_to'] ) && self::is_valid_date( wp_unslash( $_GET['wpem_date_to'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$meta_query[] = [
				'key'     => '_wpem_start_date',
				'value'   => sanitize_text_field( wp_unslash( $_GET['wpem_date_to'] ) ), // phpcs:ignore WordPress.Security.NonceVerification
				'compare' => '<=',
				'type'    => 'DATE',
			];
		}

		if ( ! empty( $meta_query ) ) {
			$query->set( 'meta_query', $meta_query );
			// Default: order by start date
			$query->set( 'meta_key', '_wpem_start_date' );
			$query->set( 'orderby', 'meta_value' );
			$query->set( 'order', 'ASC' );
		}
	}

	private static function is_valid_date( string $date ): bool {
		$d = \DateTime::createFromFormat( 'Y-m-d', $date );
		return $d && $d->format( 'Y-m-d' ) === $date;
	}

	/**
	 * Renders the filter form HTML. Called from templates.
	 */
	public static function render_filter_form(): void {
		$types     = get_terms( [ 'taxonomy' => 'event_type',     'hide_empty' => false ] );
		$locations = get_terms( [ 'taxonomy' => 'event_location', 'hide_empty' => false ] );

		$current_type     = isset( $_GET['wpem_type'] )      ? sanitize_text_field( wp_unslash( $_GET['wpem_type'] ) )      : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$current_location = isset( $_GET['wpem_location'] )  ? sanitize_text_field( wp_unslash( $_GET['wpem_location'] ) )  : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$current_from     = isset( $_GET['wpem_date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['wpem_date_from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$current_to       = isset( $_GET['wpem_date_to'] )   ? sanitize_text_field( wp_unslash( $_GET['wpem_date_to'] ) )   : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$current_search   = isset( $_GET['wpem_search'] )    ? sanitize_text_field( wp_unslash( $_GET['wpem_search'] ) )    : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<form class="wpem-filter-form" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'event' ) ); ?>">
			<div class="wpem-filter-row">
				<div class="wpem-filter-field">
					<label for="wpem-search"><?php esc_html_e( 'Search', 'wp-events-manager' ); ?></label>
					<input type="search" id="wpem-search" name="wpem_search"
						   value="<?php echo esc_attr( $current_search ); ?>"
						   placeholder="<?php esc_attr_e( 'Search events…', 'wp-events-manager' ); ?>" />
				</div>

				<?php if ( ! is_wp_error( $types ) && ! empty( $types ) ) : ?>
				<div class="wpem-filter-field">
					<label for="wpem-type"><?php esc_html_e( 'Event Type', 'wp-events-manager' ); ?></label>
					<select id="wpem-type" name="wpem_type">
						<option value=""><?php esc_html_e( 'All Types', 'wp-events-manager' ); ?></option>
						<?php foreach ( $types as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>"
								<?php selected( $current_type, $term->slug ); ?>>
								<?php echo esc_html( $term->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php endif; ?>

				<?php if ( ! is_wp_error( $locations ) && ! empty( $locations ) ) : ?>
				<div class="wpem-filter-field">
					<label for="wpem-location"><?php esc_html_e( 'Location', 'wp-events-manager' ); ?></label>
					<select id="wpem-location" name="wpem_location">
						<option value=""><?php esc_html_e( 'All Locations', 'wp-events-manager' ); ?></option>
						<?php foreach ( $locations as $term ) : ?>
							<option value="<?php echo esc_attr( $term->slug ); ?>"
								<?php selected( $current_location, $term->slug ); ?>>
								<?php echo esc_html( $term->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php endif; ?>

				<div class="wpem-filter-field">
					<label for="wpem-date-from"><?php esc_html_e( 'From', 'wp-events-manager' ); ?></label>
					<input type="date" id="wpem-date-from" name="wpem_date_from"
						   value="<?php echo esc_attr( $current_from ); ?>" />
				</div>
				<div class="wpem-filter-field">
					<label for="wpem-date-to"><?php esc_html_e( 'To', 'wp-events-manager' ); ?></label>
					<input type="date" id="wpem-date-to" name="wpem_date_to"
						   value="<?php echo esc_attr( $current_to ); ?>" />
				</div>

				<div class="wpem-filter-field wpem-filter-submit">
					<button type="submit" class="button"><?php esc_html_e( 'Filter', 'wp-events-manager' ); ?></button>
					<a href="<?php echo esc_url( get_post_type_archive_link( 'event' ) ); ?>" class="wpem-filter-reset">
						<?php esc_html_e( 'Reset', 'wp-events-manager' ); ?>
					</a>
				</div>
			</div>
		</form>
		<?php
	}
}
