<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


class Frontend {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
		add_filter( 'template_include',   [ __CLASS__, 'load_templates' ] );
	}

	// ── assets ──────────────

	public static function enqueue_assets(): void {
		if ( ! is_singular( 'event' ) && ! is_post_type_archive( 'event' ) && ! is_tax( [ 'event_type', 'event_location' ] ) ) {
			// Still load on any page
			if ( ! has_shortcode( get_post()->post_content ?? '', 'wpem_events' ) &&
				 ! has_shortcode( get_post()->post_content ?? '', 'wpem_rsvp_form' ) ) {
				return;
			}
		}

		wp_enqueue_style(
			'wpem-public',
			WPEM_PLUGIN_URL . 'public/public.css',
			[],
			WPEM_VERSION
		);

		wp_enqueue_script(
			'wpem-public',
			WPEM_PLUGIN_URL . 'public/public.js',
			[ 'jquery' ],
			WPEM_VERSION,
			true
		);

		wp_localize_script(
			'wpem-public',
			'wpemVars',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => [
					'submitting' => __( 'Submitting…', 'wp-events-manager' ),
					'error'      => __( 'Something went wrong. Please try again.', 'wp-events-manager' ),
				],
			]
		);
	}

	// ── loader ───-

	public static function load_templates( string $template ): string {
		if ( is_singular( 'event' ) ) {
			$custom = locate_template( 'single-event.php' );
			if ( $custom ) {
				return $custom;
			}
			$plugin_tmpl = WPEM_PLUGIN_DIR . 'public/templates/single-event.php';
			if ( file_exists( $plugin_tmpl ) ) {
				return $plugin_tmpl;
			}
		}

		if ( is_post_type_archive( 'event' ) || is_tax( [ 'event_type', 'event_location' ] ) ) {
			$custom = locate_template( 'archive-event.php' );
			if ( $custom ) {
				return $custom;
			}
			$plugin_tmpl = WPEM_PLUGIN_DIR . 'public/templates/archive-event.php';
			if ( file_exists( $plugin_tmpl ) ) {
				return $plugin_tmpl;
			}
		}

		return $template;
	}
}
