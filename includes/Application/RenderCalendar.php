<?php
namespace sandmanjp\ReallySimpleCalendar\Application;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Application\RenderCalendar')):

class RenderCalendar {
	
	private $_calendar;
	
	function __construct($calendar = null){
		$this->_calendar = $calendar;
	}
	
	/**
	 * @param array $args same args as before (options overrides for preview / shortcode)
	 * @return string HTML
	 */
	function execute($args=array()){
		
		do_action('smjp_rsc_before_get_calendar', $args);
		
		if(!$this->_calendar){
			$this->_calendar = SMJP_RSC()->get_calendar_engine();
		}
		
		$html = $this->_calendar->render($args);
		
		do_action('smjp_rsc_after_get_calendar', $args);
		
		return $html;
	}
}

endif;
