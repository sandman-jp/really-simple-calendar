<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once SMJP_RSC_DIR_INCLUDES.'/Persistence/Event/event-post-types.php';
if(!class_exists('sandmanjp\\ReallySimpleCalendar\\calendar\event_post_types', false)){
	class_alias('sandmanjp\\ReallySimpleCalendar\\Persistence\Event\event_post_types', 'sandmanjp\\ReallySimpleCalendar\\calendar\event_post_types');
}
