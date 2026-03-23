<?php
/**
 * Plugin Name:       WP Events Manager
 * Plugin URI:        https://github.com/gerodiazz/wp-events-manager
 * Description:       A full-featured events management plugin with RSVP, REST API, and email notifications.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Geronimo Diaz Jstel
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-events-manager
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPEM_VERSION',     '1.0.0' );
define( 'WPEM_PLUGIN_FILE', __FILE__ );
define( 'WPEM_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'WPEM_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );

//   all includes
$includes = [
	'includes/class-post-types.php',
	'includes/class-taxonomies.php',
	'includes/class-meta-boxes.php',
	'includes/class-admin-columns.php',
	'includes/class-rsvp.php',
	'includes/class-notifications.php',
	'includes/class-shortcodes.php',
	'includes/class-rest-api.php',
	'includes/class-query-filters.php',
	'includes/class-cache.php',
	'admin/class-admin.php',
	'public/class-frontend.php',
];

foreach ( $includes as $file ) {
	require_once WPEM_PLUGIN_DIR . $file;
}

/**
 * arranca todoo
 */
function wpem_init(): void {
	load_plugin_textdomain(
		'wp-events-manager',
		false,
		dirname( plugin_basename( WPEM_PLUGIN_FILE ) ) . '/languages'
	);

	WPEM\Post_Types::init();
	WPEM\Taxonomies::init();
	WPEM\Meta_Boxes::init();
	WPEM\Admin_Columns::init();
	WPEM\RSVP::init();
	WPEM\Notifications::init();
	WPEM\Shortcodes::init();
	WPEM\REST_API::init();
	WPEM\Query_Filters::init();
	WPEM\Admin::init();
	WPEM\Frontend::init();
}
add_action( 'plugins_loaded', 'wpem_init' );

/**
 * crea table cuando se activa
 */
function wpem_activate(): void {
	WPEM\RSVP::create_table();
	flush_rewrite_rules();
}
register_activation_hook( WPEM_PLUGIN_FILE, 'wpem_activate' );

/**
 * desactiv hook.
 */
function wpem_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( WPEM_PLUGIN_FILE, 'wpem_deactivate' );
