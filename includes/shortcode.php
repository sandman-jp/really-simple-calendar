<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once SMJP_RSC_DIR_INCLUDES.'/Presentation/shortcode.php';
if(!class_exists('sandmanjp\ReallySimpleCalendar\shortcode', false)){
	class_alias('sandmanjp\ReallySimpleCalendar\Presentation\shortcode', 'sandmanjp\ReallySimpleCalendar\shortcode');
}
