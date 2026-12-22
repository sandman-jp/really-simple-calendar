<?php
/*
 * HTML presentation of a calendar. Delegates to Calendar\calendar (templates unchanged).
 */
namespace sandmanjp\ReallySimpleCalendar\Presentation;

use sandmanjp\ReallySimpleCalendar\Calendar\calendar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Presentation\CalendarHtml')):

class CalendarHtml {
	
	private $_calendar;
	
	function __construct(?calendar $calendar=null){
		$this->_calendar = $calendar ?: new calendar();
	}
	
	function engine(){
		return $this->_calendar;
	}
	
	function render($args=array()){
		return $this->_calendar->render($args);
	}
	
	function get_view($args=array()){
		return $this->_calendar->get_view($args);
	}
}

endif;
