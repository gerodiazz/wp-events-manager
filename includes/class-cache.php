<?php
namespace WPEM;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


class Cache {

	const GROUP = 'wpem_events';

	/**
	 * Get a value from cache.
	 *
	 * @param  string $key
	 * @return mixed|false  False if not encontrado.
	 */
	public static function get( string $key ) {
		return wp_cache_get( $key, self::GROUP );
	}

	/**
	 * Store a value in cache.
	 *
	 * @param  string $key
	 * @param  mixed  $data
	 * @param  int    $expiry Seconds. 0 = no expiry.
	 */
	public static function set( string $key, $data, int $expiry = HOUR_IN_SECONDS ): bool {
		return wp_cache_set( $key, $data, self::GROUP, $expiry );
	}

	/**
	 * Delete a specific key from cache.
	 */
	public static function delete( string $key ): bool {
		return wp_cache_delete( $key, self::GROUP );
	}


	public static function flush_group(): void {
		wp_cache_flush_group( self::GROUP );
	}

	/**

	 */
	public static function on_post_change( int $post_id ): void {
		if ( get_post_type( $post_id ) !== 'event' ) {
			return;
		}
		self::delete( 'event_' . $post_id );
		self::flush_group();
	}
}

// hoook invalidation
add_action( 'save_post_event',   [ Cache::class, 'on_post_change' ] );
add_action( 'delete_post',       [ Cache::class, 'on_post_change' ] );
add_action( 'trashed_post',      [ Cache::class, 'on_post_change' ] );
