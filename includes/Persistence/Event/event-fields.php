<?php

namespace sandmanjp\ReallySimpleCalendar\Persistence\Event;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/*
 * Event data (reading side).
 *
 * Every event is saved as one post and every field of the event is saved
 * in its own postmeta. Only values are saved (no serialized arrays).
 *
 *  - Global (common) events : post type SMJP_RSC_GLOBAL_EVENT ("smjp_rs_global_event")
 *  - Events of a calendar   : post type SMJP_RSC_EVENT ("smjp_rs_event"), the child of a
 *                             "smjp_rs_calendar" post (post_parent). It's registered by the
 *                             Multi Calendar extension together with the calendar post type.
 *
 * The rest of the plugin handles the events as one array per field
 * (e.g. smjp_rs_calendar_event_label => array(event key => value)).
 * event_fields / event_store / event_post_types convert between the posts and those arrays.
 * Saving and deleting are in Persistence\Event\event_writer.
 */

/*
 * Fields of an event and how to normalize their values.
 * Every field is saved in its own postmeta of the event post.
 * "repeat" and "exclude" have several values. They are saved as several
 * postmeta rows which have the same meta key.
 */
if(!class_exists('sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields')):

class event_fields {
	
	static function get_fields(){
		return array(
			SMJP_RS_CALENDAR.'_event_number',
			SMJP_RS_CALENDAR.'_event_lock',
			SMJP_RS_CALENDAR.'_event_visible',
			SMJP_RS_CALENDAR.'_event_label',
			SMJP_RS_CALENDAR.'_event_repeat',
			SMJP_RS_CALENDAR.'_event_date',
			SMJP_RS_CALENDAR.'_event_last',
			SMJP_RS_CALENDAR.'_event_exclude',
			SMJP_RS_CALENDAR.'_event_class',
			SMJP_RS_CALENDAR.'_event_text_color',
			SMJP_RS_CALENDAR.'_event_bg_color',
			SMJP_RS_CALENDAR.'_event_custom_label_selected', // used by "Custom Label" extension.
		);
	}
	
	// fields which have several values.
	static function get_array_fields(){
		return array(
			SMJP_RS_CALENDAR.'_event_repeat',
			SMJP_RS_CALENDAR.'_event_exclude',
		);
	}
	
	static function is_field($key){
		return in_array($key, self::get_fields(), true);
	}
	
	static function is_array_field($key){
		return in_array($key, self::get_array_fields(), true);
	}
	
	static function normalize_scalar($v){
		return is_scalar($v) ? (string)$v : '';
	}
	
	/*
	 * Value of a field which has one value.
	 *  - date / last : a valid date (Y-m-d) or ''.
	 */
	static function normalize_value($field, $v){
		$v = self::normalize_scalar($v);
		
		if($field === SMJP_RS_CALENDAR.'_event_date' || $field === SMJP_RS_CALENDAR.'_event_last'){
			return self::is_date($v) ? $v : '';
		}
		return $v;
	}
	
	static function is_date($d){
		if(!is_string($d) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)){
			return false;
		}
		return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
	}
	
	/*
	 * array or string => list of not empty strings.
	 */
	static function normalize_array($v){
		if(!is_array($v)){
			$v = array($v);
		}
		
		$list = array();
		foreach($v as $val){
			if(is_scalar($val) && (string)$val !== ''){
				$list[] = (string)$val;
			}
		}
		return $list;
	}
	
	/*
	 * Values of a field which has several values.
	 *  - exclude : valid dates (Y-m-d), no duplicates, ascending.
	 *  - repeat  : days of the week (0-6), no duplicates, ascending.
	 */
	static function normalize_list($field, $v){
		$list = self::normalize_array($v);
		
		if($field === SMJP_RS_CALENDAR.'_event_exclude'){
			$list = array_filter($list, array(__CLASS__, 'is_date'));
		}else if($field === SMJP_RS_CALENDAR.'_event_repeat'){
			$list = array_filter($list, function($d){
				return preg_match('/^[0-6]$/', $d) === 1;
			});
		}else{
			return $list;
		}
		
		$list = array_values(array_unique($list));
		sort($list, SORT_STRING);
		
		return $list;
	}
}

endif;
