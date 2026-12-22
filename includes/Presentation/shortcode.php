<?php

namespace sandmanjp\ReallySimpleCalendar\Presentation;

if ( ! defined('ABSPATH') ) {
	exit; // Exit if accessed directly
}



if(!class_exists('sandmanjp\ReallySimpleCalendar\Presentation\shortcode')):

class shortcode{
	
	function __construct(){
		add_shortcode('rsc', array($this, 'do_shortcode'));
	}
	
	function do_shortcode($atts=array()){
		
		// [rsc] without attributes passes an empty string.
		$atts = is_array($atts) ? $atts : array();
		
		foreach($atts as $k=>$v){
			if(!is_scalar($v)){
				continue;
			}
			if(!get_option(SMJP_RS_CALENDAR.'_'.$k.'_lock')){
				$atts[SMJP_RS_CALENDAR.'_'.$k] = str_replace('"', '', (string)$v);
			}
			
		}
		
		if(isset($atts[SMJP_RS_CALENDAR.'_from'])){
			if(is_numeric($atts[SMJP_RS_CALENDAR.'_from']) && (int)$atts[SMJP_RS_CALENDAR.'_from'] < 0){
				$atts[SMJP_RS_CALENDAR.'_previous_from'] = $atts[SMJP_RS_CALENDAR.'_from'];
				$atts[SMJP_RS_CALENDAR.'_from'] = 'previous';
			}else if(preg_match("/^\d{4}\-\d{2}\-\d{2}$/", $atts[SMJP_RS_CALENDAR.'_from'])){
				$atts[SMJP_RS_CALENDAR.'_from_date'] = $atts[SMJP_RS_CALENDAR.'_from'];
				$atts[SMJP_RS_CALENDAR.'_from'] = 'date';
			}
		}
		
		if(isset($atts[SMJP_RS_CALENDAR.'_period'])){
			if(is_numeric($atts[SMJP_RS_CALENDAR.'_period']) && (int)$atts[SMJP_RS_CALENDAR.'_period'] >= 0){
				$atts[SMJP_RS_CALENDAR.'_period_last'] = $atts[SMJP_RS_CALENDAR.'_period'];
				$atts[SMJP_RS_CALENDAR.'_period'] = 'last';
			}else if(preg_match("/^\d{4}\-\d{2}\-\d{2}$/", $atts[SMJP_RS_CALENDAR.'_period'])){
				$atts[SMJP_RS_CALENDAR.'_period_date'] = $atts[SMJP_RS_CALENDAR.'_period'];
				$atts[SMJP_RS_CALENDAR.'_period'] = 'date';
			}
		}
		
		return SMJP_RSC()->get_calendar($atts);
		
	}
	
}

endif;