<?php

namespace sandmanjp\ReallySimpleCalendar\Persistence\Event;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/*
 * Events of one place (the global events or the events of one calendar).
 *
 *  - global_store()        : the global events
 *  - calendar_store($id)   : the events of a calendar
 *  - current()             : the store of the calendar which is edited / rendered now,
 *                            or the global store.
 */
if(!class_exists('sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store')):

class event_store {
	
	// the key of an event (the timestamp which is used in the admin UI).
	const KEY_META = '_smjp_rs_event_key';
	
	private static $_stores = array();
	
	private $_post_type;
	private $_parent;
	private $_cache = null;
	
	function __construct($post_type, $parent=0){
		$this->_post_type = $post_type;
		$this->_parent = (int)$parent;
	}
	
	static function get_store($post_type, $parent=0){
		$id = $post_type.':'.(int)$parent;
		
		if(!isset(self::$_stores[$id])){
			self::$_stores[$id] = new self($post_type, $parent);
		}
		return self::$_stores[$id];
	}
	
	static function global_store(){
		return self::get_store(SMJP_RSC_GLOBAL_EVENT, 0);
	}
	
	static function calendar_store($calendar_id){
		return self::get_store(SMJP_RSC_EVENT, (int)$calendar_id);
	}
	
	/*
	 * ID of the calendar post which is edited / rendered now.
	 * 0 means the global events.
	 */
	static function current_calendar_id(){
		$post_id = get_the_ID();
		
		if($post_id && get_post_type($post_id) === SMJP_RS_CALENDAR){
			return (int)$post_id;
		}
		return 0;
	}
	
	static function current(){
		$calendar_id = self::current_calendar_id();
		
		return $calendar_id ? self::calendar_store($calendar_id) : self::global_store();
	}
	
	static function flush(){
		self::$_stores = array();
	}
	
	function get_post_type(){
		return $this->_post_type;
	}
	
	function get_parent(){
		return $this->_parent;
	}
	
	/*
	 * Load all events of this store.
	 * 
	 * return array(
	 *   'fields' => array(field name => array(event key => value)),
	 *   'posts'  => array(event key => post ID),
	 * )
	 */
	function load(){
		
		if($this->_cache !== null){
			return $this->_cache;
		}
		
		$cache = array('fields' => array(), 'posts' => array());
		
		foreach(event_fields::get_fields() as $field){
			$cache['fields'][$field] = array();
		}
		
		$ids = get_posts(array(
			'post_type' => $this->_post_type,
			'post_parent' => $this->_parent,
			'post_status' => 'any',
			'numberposts' => -1,
			'orderby' => 'ID',
			'order' => 'ASC',
			'fields' => 'ids',
			'no_found_rows' => true,
		));
		
		if($ids){
			update_meta_cache('post', $ids);
		}
		
		foreach($ids as $id){
			$k = get_post_meta($id, self::KEY_META, true);
			
			if($k === '' || $k === false){
				continue;
			}
			
			$cache['posts'][$k] = $id;
			
			foreach(event_fields::get_fields() as $field){
				if(event_fields::is_array_field($field)){
					$cache['fields'][$field][$k] = event_fields::normalize_list($field, get_post_meta($id, $field, false));
				}else if(metadata_exists('post', $id, $field)){
					$cache['fields'][$field][$k] = event_fields::normalize_value($field, get_post_meta($id, $field, true));
				}
			}
			//the number field is a marker of existence.
			$cache['fields'][SMJP_RS_CALENDAR.'_event_number'][$k] = '1';
		}
		
		$this->_cache = $cache;
		
		return $this->_cache;
	}
	
	function reload(){
		$this->_cache = null;
		return $this->load();
	}
	
	/*
	 * The writer (event_writer) puts the data back after it changed the posts.
	 */
	function set_cache($cache){
		$this->_cache = $cache;
	}
	
	/*
	 * Values of one field. array(event key => value)
	 */
	function get_field($field){
		$cache = $this->load();
		
		return isset($cache['fields'][$field]) ? $cache['fields'][$field] : array();
	}
}

endif;
