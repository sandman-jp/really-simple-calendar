<?php
/*
 * Compute from / until timestamps for a calendar display.
 * UI and option names are unchanged; this is only the date math.
 */
namespace sandmanjp\ReallySimpleCalendar\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Domain\view_range')):

class view_range {
	
	public $from;
	public $until;
	public $start_of_week;
	public $type;
	public $align;
	
	/** @var array full params kept for template / filter compatibility */
	public $params = array();
	
	/**
	 * @param calendar_query $query
	 * @return self
	 */
	static function from_query(calendar_query $query){
		
		$range = new self();
		$date = new \DateTime('today', wp_timezone());
		
		$type = $query->type;
		if(!in_array($type, array('month', 'week', 'day'), true)){
			$type = 'month';
		}
		$from = $query->from ? $query->from : 'current';
		$period = $query->period ? $query->period : 'last';
		
		$start_of_week = $query->start_of_week;
		if($start_of_week === 'today' || $start_of_week == 'today'){
			$start_of_week = (int)wp_date('w');
		}else{
			$start_of_week = filter_var($start_of_week, FILTER_VALIDATE_INT);
			if($start_of_week === false || $start_of_week < 0 || $start_of_week > 6){
				$start_of_week = 0;
			}
		}
		
		$current_day_of_week = 0;
		if($type == 'week'){
			$current_day_of_week = smjp_rsc_get_start_week($date->format('U'), $start_of_week);
		}
		
		$previous_from = (int)$query->previous_from;
		if($previous_from >= 0){
			$previous_from = -1;
		}
		
		$last_period = $query->period_last;
		if($last_period === '' || $last_period === false || $last_period === null){
			$last_period = 2;
		}else{
			$last_period = (int)$last_period;
			if($last_period < 0){
				$last_period = 0;
			}
		}
		
		$date_from = $query->from_date;
		$date_period = $query->period_date;
		
		//upper limit of the display period, to keep the HTML size reasonable.
		$max_periods = apply_filters('smjp_rsc_max_period', array('month' => 24, 'week' => 52, 'day' => 366));
		$max_period = isset($max_periods[$type]) ? (int)$max_periods[$type] : 0;
		if($max_period > 0){
			$last_period = min($last_period, $max_period);
			$previous_from = max($previous_from, -$max_period);
		}
		
		switch($from){
			case 'previous':
				$date->modify($previous_from.' '.$type);
				if($type == 'month'){
					$from_time = $date->modify($date->format('Y-m').'-01')->format('U');
				}else if($type == 'week'){
					$from_time = smjp_rsc_add_days($date->format('U'), -$current_day_of_week);
				}else{
					$from_time = $date->format('U');
				}
				break;
			case 'current':
				if($type == 'month'){
					$from_time = $date->modify($date->format('Y-m').'-01')->format('U');
				}else if($type == 'week'){
					$from_time = smjp_rsc_add_days($date->format('U'), -$current_day_of_week);
				}else{
					$from_time = $date->format('U');
				}
				break;
			case 'next':
				$date->modify('+1 '.$type);
				if($type == 'month'){
					$from_time = $date->modify($date->format('Y-m').'-01')->format('U');
				}else if($type == 'week'){
					$from_time = smjp_rsc_add_days($date->format('U'), -$current_day_of_week);
				}else{
					$from_time = $date->format('U');
				}
				break;
			case 'today':
				$from_time = $date->format('U');
				break;
			case 'date':
				if(\sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields::is_date($date_from)){
					$from_time = $date->modify($date_from)->format('U');
					break;
				}
			default:
				$from_time = $date->modify($date->format('Y-m').'-01')->format('U');
		}
		
		if($period == 'last'){
			$date->modify('+'.$last_period.' '.$type);
			
			if($type == 'month'){
				$until = $date->modify($date->format('Y-m').'-'.$date->format('t'))->format('U');
			}else if($type == 'week'){
				$until = smjp_rsc_add_days($date->format('U'), 6 - $current_day_of_week);
			}else{
				$until = $date->format('U');
			}
		}else{
			if(\sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields::is_date($date_period)){
				$until = $date->modify($date_period)->format('U');
			}else{
				$until = $date->format('U');
			}
		}
		
		if($max_period > 0){
			$limit = new \DateTime('@'.(int)$from_time);
			$limit->setTimezone(wp_timezone());
			$limit->setTime(0, 0);
			$limit->modify('+'.($max_period + 1).' '.$type);
			$limit = smjp_rsc_add_days($limit->format('U'), -1);
			if($until > $limit){
				$until = $limit;
			}
		}
		
		$range->from = (int)$from_time;
		$range->until = (int)$until;
		$range->start_of_week = $start_of_week;
		$range->type = $type;
		$range->align = $query->align;
		
		$range->params = array(
			SMJP_RS_CALENDAR.'_type' => $type,
			SMJP_RS_CALENDAR.'_from' => $from,
			SMJP_RS_CALENDAR.'_start_of_week' => $start_of_week,
			SMJP_RS_CALENDAR.'_align' => $query->align,
			SMJP_RS_CALENDAR.'_previous_from' => $previous_from,
			SMJP_RS_CALENDAR.'_from_date' => $date_from,
			SMJP_RS_CALENDAR.'_period' => $period,
			SMJP_RS_CALENDAR.'_period_last' => $last_period,
			SMJP_RS_CALENDAR.'_period_date' => $date_period,
			'align' => $query->align,
			'from' => $range->from,
			'until' => $range->until,
			'start_of_week' => $start_of_week,
			'before_start' => $range->from,
			'after_end' => $range->until,
		);
		
		return $range;
	}
	
	function to_params(){
		return $this->params;
	}
}

endif;
