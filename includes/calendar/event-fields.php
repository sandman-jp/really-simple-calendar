<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once SMJP_RSC_DIR_INCLUDES.'/Persistence/Event/event-fields.php';
if(!class_exists('sandmanjp\\ReallySimpleCalendar\\calendar\event_fields', false)){
	class_alias('sandmanjp\\ReallySimpleCalendar\\Persistence\Event\event_fields', 'sandmanjp\\ReallySimpleCalendar\\calendar\event_fields');
}
