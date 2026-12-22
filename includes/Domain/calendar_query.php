<?php
/*
 * Input for building a calendar view range.
 * Keys match the existing option / shortcode names.
 */
namespace sandmanjp\ReallySimpleCalendar\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Domain\calendar_query')):

class calendar_query {
	
	public $type = 'month';
	public $from = 'current';
	public $start_of_week = 0;
	public $align = '';
	public $previous_from = -1;
	public $from_date = '';
	public $period = 'last';
	public $period_last = 2;
	public $period_date = '';
	
	/**
	 * @param array $params option-style array (smjp_rs_calendar_* keys) or overrides
	 */
	static function from_params($params){
		$q = new self();
		
		$map = array(
			'type' => 'type',
			'from' => 'from',
			'start_of_week' => 'start_of_week',
			'align' => 'align',
			'previous_from' => 'previous_from',
			'from_date' => 'from_date',
			'period' => 'period',
			'period_last' => 'period_last',
			'period_date' => 'period_date',
		);
		
		foreach($map as $prop => $suffix){
			$key = SMJP_RS_CALENDAR.'_'.$suffix;
			if(array_key_exists($key, $params) && $params[$key] !== '' && $params[$key] !== null && $params[$key] !== false){
				$q->$prop = $params[$key];
			}else if(array_key_exists($prop, $params) && $params[$prop] !== '' && $params[$prop] !== null && $params[$prop] !== false){
				$q->$prop = $params[$prop];
			}
		}
		
		return $q;
	}
}

endif;
