<?php

namespace sandmanjp\ReallySimpleCalendar\calendar;

use sandmanjp\ReallySimpleCalendar\Domain\calendar_query;
use sandmanjp\ReallySimpleCalendar\Domain\view_range;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}


if(!class_exists('sandmanjp\ReallySimpleCalendar\Calendar\view')):

class view extends setting {
	
	private $_params = false;
	
	public $options;
	
	function get_view($args){
		$this->options = array();
		
		if(!empty($args)){
			foreach($args as $k=>$v){
				$this->options[$k] = $v;
			}
		}
		
		$fields = array(
			'type',
			'from',
			'start_of_week',
			'align',
			'previous_from',
			'from_date',
			'period',
			'period_last',
			'period_date',
		);
		
		$raw = array();
		foreach($fields as $fld){
			$val = $this->get_option(SMJP_RS_CALENDAR.'_'.$fld);
			if($fld == 'type' && empty($val)){
				$val = 'month';
			}else if($fld == 'from' && empty($val)){
				$val = 'current';
			}else if($fld == 'period' && empty($val)){
				$val = 'last';
			}
			$raw[SMJP_RS_CALENDAR.'_'.$fld] = $val;
		}
		
		$query = calendar_query::from_params($raw);
		$range = view_range::from_query($query);
		$params = $range->to_params();
		
		//param for admin or front
		$params = apply_filters('smjp_rsc_get_calendar_view', $params);
		
		$this->_params = $params;
		
		return $params;
	}
}

endif;
