<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once SMJP_RSC_DIR_INCLUDES.'/Persistence/Event/event-writer.php';
if(!class_exists('sandmanjp\\ReallySimpleCalendar\\Admin\event_writer', false)){
	class_alias('sandmanjp\\ReallySimpleCalendar\\Persistence\Event\event_writer', 'sandmanjp\\ReallySimpleCalendar\\Admin\event_writer');
}
