<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once SMJP_RSC_DIR_INCLUDES.'/Persistence/Event/event-store.php';
if(!class_exists('sandmanjp\\ReallySimpleCalendar\\calendar\event_store', false)){
	class_alias('sandmanjp\\ReallySimpleCalendar\\Persistence\Event\event_store', 'sandmanjp\\ReallySimpleCalendar\\calendar\event_store');
}
