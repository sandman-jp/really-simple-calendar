<?php
namespace sandmanjp\ReallySimpleCalendar\Application;

use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_writer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Application\SaveEvents')):

class SaveEvents {
	
	/**
	 * Save one event field map: array(event key => value).
	 *
	 * @param string $field
	 * @param array  $values
	 * @param bool   $prune
	 * @return bool
	 */
	function execute($field, $values, $prune=true){
		return event_writer::current()->save_field($field, $values, $prune);
	}
	
	/**
	 * Delete all events of a calendar post.
	 */
	function delete_calendar($calendar_id){
		return event_writer::for_calendar($calendar_id)->delete_all();
	}
}

endif;
