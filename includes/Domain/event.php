<?php
/*
 * One calendar event (domain). Occurrence rules only — no HTML.
 */
namespace sandmanjp\ReallySimpleCalendar\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Domain\event')):

class event {
	
	public $key;
	public $label = '';
	public $date = '';
	public $last = '';
	public $repeats = array();
	public $excludes = array();
	public $class = '';
	public $text_color = '';
	public $bg_color = '';
	
	/**
	 * @param string $day Y-m-d
	 */
	function occurs_on($day){
		
		if($this->date !== '' && $this->date > $day){
			return false;
		}
		if($this->last !== '' && $this->last < $day){
			return false;
		}
		if(!empty($this->excludes) && in_array($day, $this->excludes, true)){
			return false;
		}
		
		return true;
	}
	
	/**
	 * @param int $time_id unix timestamp of the cell day
	 */
	function occurs_on_time($time_id){
		return $this->occurs_on(wp_date('Y-m-d', (int)$time_id));
	}
	
	/*
	 * Whether a weekday repeat is set (empty placeholders ignored).
	 */
	function has_repeat(){
		if(empty($this->repeats) || !is_array($this->repeats)){
			return false;
		}
		foreach($this->repeats as $day){
			if($day !== '' && $day !== null){
				return true;
			}
		}
		return false;
	}
	
	/*
	 * Whether this event's display period overlaps [search_from, search_to].
	 * Display period:
	 *  - start date only (no repeat) : that single day
	 *  - start date + repeat         : [date, last] or [date, +∞) when last is empty
	 *  - start date + last, no repeat: [date, last] (same as calendar range events)
	 *  - last only                   : (-∞, last]
	 *  - neither                     : (-∞, +∞)
	 * Empty search_from and search_to means "no filter" (always true).
	 * Empty search_to means "from search_from onward".
	 *
	 * @param string $search_from Y-m-d or ''
	 * @param string $search_to Y-m-d or ''
	 */
	function overlaps_period($search_from, $search_to){
		
		if($search_from === '' && $search_to === ''){
			return true;
		}
		
		// single-day event: start date only, no repeat.
		if($this->date !== '' && !$this->has_repeat() && $this->last === ''){
			if($search_from !== '' && $this->date < $search_from){
				return false;
			}
			if($search_to !== '' && $this->date > $search_to){
				return false;
			}
			return true;
		}
		
		// recurring or ranged: [date, last] / [date, +∞) / (-∞, last].
		if($search_from !== '' && $this->last !== '' && $this->last < $search_from){
			return false;
		}
		if($search_to !== '' && $this->date !== '' && $this->date > $search_to){
			return false;
		}
		
		return true;
	}
}

endif;
