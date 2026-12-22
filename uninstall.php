<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__.'/includes/uninstall.php';
smjp_rsc_uninstall();
