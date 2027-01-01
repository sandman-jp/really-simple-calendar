<?php
namespace sandmanjp\ReallySimpleCalendar\Application;

use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_writer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Application\SaveEvents')):

class SaveEvents {
	
	const EMPTY_LABEL = 'empty_label';
	const EMPTY_IMAGE = 'empty_image';
	const END_BEFORE_START = 'end_before_start';
	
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
	
	/**
	 * Require a display name on each editable event of posted form data.
	 * Events that stay locked, and common events shown on a calendar, are skipped.
	 *
	 * @param array $data        Sanitized array(field name => array(event key => value)).
	 * @param int   $calendar_id Calendar post ID, or 0 for the common events.
	 * Unused starter rows and cleared last rows are left out of the result.
	 *
	 * @return array|\WP_Error The form data to preview or save.
	 */
	static function validate_labels($data, $calendar_id=0){
		$number_field = SMJP_RS_CALENDAR.'_event_number';
		$label_field = SMJP_RS_CALENDAR.'_event_label';
		$lock_field = SMJP_RS_CALENDAR.'_event_lock';
		$custom_field = SMJP_RS_CALENDAR.'_event_custom_label_selected';
		
		$data = self::drop_unused_rows($data);
		
		$numbers = (isset($data[$number_field]) && is_array($data[$number_field])) ? $data[$number_field] : array();
		$labels = (isset($data[$label_field]) && is_array($data[$label_field])) ? $data[$label_field] : array();
		if(function_exists('smjp_rsc_cl_normalize_label_value')){
			foreach($labels as $key=>$label){
				$labels[$key] = smjp_rsc_cl_normalize_label_value($label);
			}
			$data[$label_field] = $labels;
		}
		$locks = (isset($data[$lock_field]) && is_array($data[$lock_field])) ? $data[$lock_field] : array();
		$customs = (isset($data[$custom_field]) && is_array($data[$custom_field])) ? $data[$custom_field] : array();
		
		$keys = array_keys($numbers + $labels);
		if(empty($keys)){
			return $data;
		}
		
		$calendar_id = (int)$calendar_id;
		$store = $calendar_id ? event_store::calendar_store($calendar_id) : event_store::global_store();
		$saved_locks = $store->get_field($lock_field);
		$saved_locks = is_array($saved_locks) ? $saved_locks : array();
		$can_unlock = smjp_rsc_current_user_can('full');
		
		$common = array();
		if($calendar_id){
			$common = event_store::global_store()->get_field($number_field);
			$common = is_array($common) ? $common : array();
		}
		
		$custom_labels = defined('SMJP_RSC_CL_DIR');
		
		foreach($keys as $key){
			if(!preg_match('/^\d+$/', (string)$key) || isset($common[$key])){
				continue;
			}
			
			if(!empty($saved_locks[$key])){
				$unlocked = $can_unlock && array_key_exists($key, $locks) && empty($locks[$key]);
				if(!$unlocked){
					continue;
				}
			}
			
			$label = isset($labels[$key]) ? $labels[$key] : '';
			$cl_id = (isset($customs[$key]) && is_scalar($customs[$key])) ? (string)$customs[$key] : '';
			
			if($custom_labels && $cl_id !== '' && smjp_rsc_custom_label_type($cl_id) === 'image'){
				if(!smjp_rsc_parse_image_label($label) && !smjp_rsc_label_attachment_image_id($label)){
					return new \WP_Error(self::EMPTY_IMAGE, self::label_error_message(self::EMPTY_IMAGE));
				}
				continue;
			}
			
			if($custom_labels && $cl_id !== '' && smjp_rsc_custom_label_type($cl_id) === 'time' && function_exists('smjp_rsc_cl_time_label_error')){
				$error = smjp_rsc_cl_time_label_error($label);
				if($error !== ''){
					return new \WP_Error($error, self::label_error_message($error));
				}
				continue;
			}
			
			if($custom_labels && $cl_id !== '' && smjp_rsc_custom_label_type($cl_id) === 'pair' && function_exists('smjp_rsc_cl_pair_label_error')){
				$error = smjp_rsc_cl_pair_label_error($label, smjp_rsc_cl_pair_config($cl_id));
				if($error === self::EMPTY_IMAGE){
					return new \WP_Error(self::EMPTY_IMAGE, self::label_error_message(self::EMPTY_IMAGE));
				}
				if($error === self::END_BEFORE_START){
					return new \WP_Error(self::END_BEFORE_START, self::label_error_message(self::END_BEFORE_START));
				}
				if($error !== ''){
					return new \WP_Error(self::EMPTY_LABEL, self::label_error_message(self::EMPTY_LABEL));
				}
				continue;
			}
			
			if(self::is_blank_label($label)){
				return new \WP_Error(self::EMPTY_LABEL, self::label_error_message(self::EMPTY_LABEL));
			}
		}
		
		return $data;
	}
	
	/*
	 * The starter row and a cleared last row post an empty number value.
	 * Such a row is dropped while nothing is filled in, and becomes an event once it is.
	 */
	private static function drop_unused_rows($data){
		$number_field = SMJP_RS_CALENDAR.'_event_number';
		if(!isset($data[$number_field]) || !is_array($data[$number_field])){
			return $data;
		}
		
		foreach($data[$number_field] as $key=>$number){
			if($number !== '' || !preg_match('/^\d+$/', (string)$key)){
				continue;
			}
			
			if(self::row_is_started($data, $key)){
				$data[$number_field][$key] = '1';
				continue;
			}
			
			foreach(event_fields::get_fields() as $field){
				if(isset($data[$field]) && is_array($data[$field])){
					unset($data[$field][$key]);
				}
			}
		}
		
		return $data;
	}
	
	private static function row_is_started($data, $key){
		$value = function($name) use ($data, $key){
			$field = SMJP_RS_CALENDAR.'_event_'.$name;
			return (isset($data[$field]) && is_array($data[$field]) && isset($data[$field][$key])) ? $data[$field][$key] : '';
		};
		
		foreach(array('label', 'date', 'last', 'class', 'repeat', 'exclude') as $name){
			$values = $value($name);
			foreach(is_array($values) ? $values : array($values) as $v){
				if(!self::is_blank_label($v)){
					return true;
				}
			}
		}
		
		$custom = $value('custom_label_selected');
		if(defined('SMJP_RSC_CL_DIR') && is_scalar($custom) && !in_array((string)$custom, array('', 'simple'), true)){
			return true;
		}
		
		foreach(array('text_color'=>'#ffffff', 'bg_color'=>'#999999') as $name=>$default){
			$color = $value($name);
			if(is_scalar($color) && (string)$color !== '' && strtolower((string)$color) !== $default){
				return true;
			}
		}
		
		if((string)$value('visible') === '0' || !empty($value('lock'))){
			return true;
		}
		
		return false;
	}
	
	static function is_blank_label($label){
		if(!is_scalar($label)){
			return true;
		}
		
		$label = (string)$label;
		$trimmed = preg_replace('/[\s\x{3000}\x{00A0}]+/u', '', $label);
		
		return ($trimmed === null ? trim($label) : $trimmed) === '';
	}
	
	static function label_error_message($code){
		if($code === self::EMPTY_LABEL){
			return __('Please enter a display name for the event.', 'really-simple-calendar');
		}
		if($code === self::EMPTY_IMAGE){
			return __('Please select an image for the event display name.', 'really-simple-calendar');
		}
		if($code === self::END_BEFORE_START){
			return __('Please enter an end time that is not earlier than the start time.', 'really-simple-calendar');
		}
		
		return '';
	}
}

endif;
