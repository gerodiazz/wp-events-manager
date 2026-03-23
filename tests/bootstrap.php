<?php
/**
 


 *
 * requerie WP ttest suite. Typical setup:
 *   bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
 *
 * Then correr: ./vendor/bin/phpunit
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: '/tmp/wordpress-tests-lib';

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "WP test library not found. Run bin/install-wp-tests.sh first.\n";
	exit( 1 );
}

// da access a tests_add_filter() temprano
require_once $_tests_dir . '/includes/functions.php';




function _manually_load_plugin(): void {
	require dirname( __DIR__ ) . '/wp-events-manager.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

require $_tests_dir . '/includes/bootstrap.php';
