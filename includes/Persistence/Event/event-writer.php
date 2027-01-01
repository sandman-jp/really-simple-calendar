<?php
/*
 * Event data (writing side).
 *
 * Saves and deletes the events of a store (event_store).
 * Reading is in Persistence\Event\event_store.
 */
namespace sandmanjp\ReallySimpleCalendar\Persistence\Event;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Persistence\Event\event_writer')):

class event_writer {
	
	private $_store;
	
	function __construct(event_store $store){
		$this->_store = $store;
	}
	
	/* the writer of the store which is edited now. (a calendar or the global events) */
	static function current(){
		return new self(event_store::current());
	}
	
	static function for_calendar($calendar_id){
		return new self(event_store::calendar_store($calendar_id));
	}
	
	/*
	 * Save one field of all events.
	 * $values is array(event key => value).
	 * 
	 * Posts are created and deleted when the number field is saved.
	 * $prune = false doesn't delete any posts.
	 * 
	 * return true if something was changed.
	 */
	function save_field($field, $values, $prune=true){
		
		if(!event_fields::is_field($field)){
			return false;
		}
		if(!is_array($values)){
			$values = array();
		}
		
		$cache = $this->_store->load();
		$changed = $this->_save_field($cache, $field, $values, $prune);
		$this->_store->set_cache($cache);
		
		return $changed;
	}
	
	private function _save_field(&$c, $field, $values, $prune){
		
		$changed = false;
		
		if($field === SMJP_RS_CALENDAR.'_event_number'){
			
			//deleted events
			if($prune){
				foreach($c['posts'] as $k=>$pid){
					if(!isset($values[$k])){
						wp_delete_post($pid, true);
						
						unset($c['posts'][$k]);
						foreach($c['fields'] as $f=>$v){
							unset($c['fields'][$f][$k]);
						}
						$changed = true;
					}
				}
			}
			
			//new events
			foreach($values as $k=>$v){
				if(isset($c['posts'][$k])){
					continue;
				}
				
				$pid = wp_insert_post(wp_slash(array(
					'post_type' => $this->_store->get_post_type(),
					'post_parent' => $this->_store->get_parent(),
					'post_status' => 'publish',
					'post_title' => (string)$k,
				)), true);
				
				if(is_wp_error($pid) || !$pid){
					continue;
				}
				
				update_post_meta($pid, event_store::KEY_META, wp_slash((string)$k));
				update_post_meta($pid, $field, '1');
				
				$c['posts'][$k] = $pid;
				$c['fields'][$field][$k] = '1';
				foreach(event_fields::get_array_fields() as $af){
					$c['fields'][$af][$k] = array();
				}
				$changed = true;
			}
			
			return $changed;
		}
		
		$is_array = event_fields::is_array_field($field);
		
		foreach($c['posts'] as $k=>$pid){
			
			if(array_key_exists($k, $values)){
				
				if($is_array){
					$new = event_fields::normalize_list($field, $values[$k]);
					$old = isset($c['fields'][$field][$k]) ? $c['fields'][$field][$k] : array();
					
					if($old === $new){
						continue;
					}
					
					//one row for each value.
					delete_post_meta($pid, $field);
					foreach($new as $val){
						add_post_meta($pid, $field, wp_slash($val));
					}
				}else{
					$new = event_fields::normalize_value($field, $values[$k]);
					
					if(isset($c['fields'][$field][$k]) && $c['fields'][$field][$k] === $new){
						continue;
					}
					
					update_post_meta($pid, $field, wp_slash($new));
					
					if($field === SMJP_RS_CALENDAR.'_event_label'){
						$title = $new;
						if(function_exists('smjp_rsc_cl_display_time_label')){
							$time_title = smjp_rsc_cl_display_time_label($new);
							if(null !== $time_title && $time_title !== ''){
								$title = $time_title;
							}
						}
						if(function_exists('smjp_rsc_cl_display_pair_label')){
							$pair_title = smjp_rsc_cl_display_pair_label($new, $k);
							if(null !== $pair_title && $pair_title !== ''){
								$title = wp_strip_all_tags($pair_title);
							}
						}
						if(get_post_field('post_title', $pid) !== $title){
							wp_update_post(wp_slash(array('ID' => $pid, 'post_title' => $title)));
						}
					}
				}
				
				$c['fields'][$field][$k] = $new;
				$changed = true;
				
				if($field === SMJP_RS_CALENDAR.'_event_date' || $field === SMJP_RS_CALENDAR.'_event_last'){
					$this->_keep_event_range($c, $k, $pid);
				}
			}
			// Keys missing from $values are left unchanged. Event posts are
			// removed only when the number field is saved with prune.
		}
		
		return $changed;
	}
	
	/*
	 * Keep an empty end date as open-ended. If both dates exist and the end
	 * is before the start, move the end date to the start date.
	 */
	private function _keep_event_range(&$c, $k, $pid){
		
		$date = isset($c['fields'][SMJP_RS_CALENDAR.'_event_date'][$k]) ? $c['fields'][SMJP_RS_CALENDAR.'_event_date'][$k] : '';
		$last = isset($c['fields'][SMJP_RS_CALENDAR.'_event_last'][$k]) ? $c['fields'][SMJP_RS_CALENDAR.'_event_last'][$k] : '';
		
		if($date === '' || $last === '' || $last >= $date){
			return;
		}
		
		update_post_meta($pid, SMJP_RS_CALENDAR.'_event_last', wp_slash($date));
		$c['fields'][SMJP_RS_CALENDAR.'_event_last'][$k] = $date;
	}
	
	/*
	 * Create one event and confirm that every field was stored.
	 * $fields is array(field name => value).
	 * When a field cannot be stored, the new event is removed.
	 *
	 * return true on success.
	 */
	function create_event($key, $fields){
		$cache = $this->_store->load();
		if(isset($cache['posts'][$key])){
			return false;
		}
		
		$this->save_field(SMJP_RS_CALENDAR.'_event_number', array($key => '1'), false);
		$cache = $this->_store->load();
		if(!isset($cache['posts'][$key])){
			return false;
		}
		$pid = (int)$cache['posts'][$key];
		
		foreach($fields as $field=>$value){
			$this->save_field($field, array($key => $value), false);
		}
		
		wp_cache_delete($pid, 'post_meta');
		$stored = (string)get_post_meta($pid, event_store::KEY_META, true) === (string)$key;
		foreach($fields as $field=>$value){
			if(!$stored){
				break;
			}
			if(event_fields::is_array_field($field)){
				$stored = event_fields::normalize_list($field, get_post_meta($pid, $field, false)) === event_fields::normalize_list($field, $value);
			}else{
				$stored = event_fields::normalize_value($field, get_post_meta($pid, $field, true)) === event_fields::normalize_value($field, $value);
			}
		}
		
		if(!$stored){
			$this->delete_event($key);
			return false;
		}
		
		return true;
	}
	
	/*
	 * Add one excluded date without rewriting the other excluded dates.
	 *
	 * return true when the date is stored.
	 */
	function add_exclude_date($key, $day){
		$cache = $this->_store->load();
		if(!isset($cache['posts'][$key]) || !event_fields::is_date($day)){
			return false;
		}
		
		$pid = (int)$cache['posts'][$key];
		$field = SMJP_RS_CALENDAR.'_event_exclude';
		$meta_id = add_post_meta($pid, $field, wp_slash($day));
		if(!$meta_id){
			return false;
		}
		
		wp_cache_delete($pid, 'post_meta');
		$excludes = event_fields::normalize_list($field, get_post_meta($pid, $field, false));
		if(!in_array($day, $excludes, true)){
			delete_metadata_by_mid('post', $meta_id);
			return false;
		}
		
		$cache['fields'][$field][$key] = $excludes;
		$this->_store->set_cache($cache);
		
		return true;
	}
	
	/*
	 * Delete one event of the store.
	 */
	function delete_event($key){
		$cache = $this->_store->load();
		if(!isset($cache['posts'][$key])){
			return;
		}
		
		wp_delete_post((int)$cache['posts'][$key], true);
		unset($cache['posts'][$key]);
		foreach($cache['fields'] as $f=>$v){
			unset($cache['fields'][$f][$key]);
		}
		$this->_store->set_cache($cache);
	}
	
	/*
	 * Delete all events of the store.
	 */
	function delete_all(){
		$cache = $this->_store->load();
		
		foreach($cache['posts'] as $pid){
			wp_delete_post($pid, true);
		}
		$this->_store->set_cache(null);
	}
}

endif;
