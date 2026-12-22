<?php
/*
 * Resolve which SettingsRepository to use for the current request.
 * Calendar posts use postmeta; otherwise wp_options.
 * Event fields are handled by Persistence\Event (not here).
 */
namespace sandmanjp\ReallySimpleCalendar\Persistence;

use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_writer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Persistence\settings')):

class settings {
	
	/**
	 * Repository for non-event settings in the current context.
	 */
	static function current(){
		$post_id = get_the_ID();
		
		if($post_id && get_post_type($post_id) === SMJP_RS_CALENDAR){
			return new post_meta_settings_repository($post_id);
		}
		return new option_settings_repository();
	}
	
	/**
	 * Read a setting. Event fields go to the event store.
	 */
	static function get($key){
		
		if(event_fields::is_field($key)){
			return event_store::current()->get_field($key);
		}
		
		return self::current()->get($key);
	}
	
	/**
	 * Write a setting. Event fields go to the event writer.
	 */
	static function update($key, $value){
		
		if(event_fields::is_field($key)){
			return event_writer::current()->save_field($key, $value);
		}
		
		return self::current()->update($key, $value);
	}
	
	/**
	 * Value saved on a specific post (calendar postmeta or its child events).
	 */
	static function get_for_post($post_id, $key){
		
		if(event_fields::is_field($key) && get_post_type($post_id) === SMJP_RS_CALENDAR){
			return event_store::calendar_store($post_id)->get_field($key);
		}
		
		return (new post_meta_settings_repository($post_id))->get($key, '');
	}
}

endif;
