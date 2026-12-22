<?php

namespace sandmanjp\ReallySimpleCalendar\calendar;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

define('SMJP_RSC_VE_DIR', dirname(__FILE__));
define('SMJP_RSC_VE_URL', plugin_dir_url(__FILE__));

require_once SMJP_RSC_VE_DIR.'/includes/preview.php';
require_once SMJP_RSC_VE_DIR.'/includes/block.php';

if(!class_exists('sandmanjp\ReallySimpleCalendar\Calendar\visual_editor')):

class visual_editor extends setting{
	
	function __construct(){
		
		add_filter('smjp_rsc_capability_section', array($this, 'add_capability_section'));
		
		new \sandmanjp\ReallySimpleCalendar\visual_editor\preview();
		new \sandmanjp\ReallySimpleCalendar\visual_editor\block();
	}
	
	function add_capability_section($caps){
		$caps = $caps + array('ve'=>'Visual Editor');
		return $caps;
	}
}

new visual_editor();

endif;
