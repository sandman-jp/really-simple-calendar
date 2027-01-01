<?php
/**
 * PHPUnit bootstrap for Really Simple Calendar.
 */

$rsc_plugin_dir = dirname( __DIR__ );

$polyfills = $rsc_plugin_dir . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
if ( ! file_exists( $polyfills ) ) {
	fwrite( STDERR, "Install Composer dev dependencies first: composer install\n" );
	exit( 1 );
}
require_once $polyfills;

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "Could not find {$_tests_dir}/includes/functions.php. Run bin/install-wp-tests.sh first.\n" );
	exit( 1 );
}

require_once $_tests_dir . '/includes/functions.php';

/**
 * Load the plugin as a must-use plugin so post types register on init.
 */
function rsc_manually_load_plugin() {
	require dirname( __DIR__ ) . '/really-simple-calendar.php';
}
tests_add_filter( 'muplugins_loaded', 'rsc_manually_load_plugin' );

require $_tests_dir . '/includes/bootstrap.php';

require_once __DIR__ . '/rsc-testcase.php';
