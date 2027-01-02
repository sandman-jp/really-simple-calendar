<?php

namespace sandmanjp\ReallySimpleCalendar\Admin;

use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Admin\ajax')):

class ajax{
	
	/** @var array<int|string, mixed>|null global event keys while rendering MC filter HTML */
	private $_filter_global_event_keys = null;
	
	function __construct(){
		add_action('wp_ajax_smjp_rsc_get_calendar', array($this, 'get_calendar'));
		add_action('wp_ajax_smjp_rsc_get_calendar_by_shortcode', array($this, 'get_calendar_by_shortcode'));
		add_action('wp_ajax_smjp_rsc_filter_events', array($this, 'filter_events'));
	}
	
	/*
	 * Filter the event list on the event settings panel (Ajax, no page reload).
	 */
	function filter_events(){
		
		if(!isset($_POST['_nonce_val'])){
			wp_send_json_error(esc_html__('Invalid post. Filtering events failed.', 'really-simple-calendar'));
			die();
		}
		
		$nonce = sanitize_text_field(wp_unslash($_POST['_nonce_val']));
		$nonce_ok = wp_verify_nonce($nonce, SMJP_RSC_.'event');
		if(!$nonce_ok && defined('SMJP_RSC_MC')){
			$nonce_ok = wp_verify_nonce($nonce, SMJP_RSC_MC);
		}
		if(!$nonce_ok){
			wp_send_json_error(esc_html__('Invalid nonce. Filtering events failed.', 'really-simple-calendar'));
			die();
		}
		
		$search_from = isset($_POST['search_from'])
			? Panel\event::sanitize_search_date(sanitize_text_field(wp_unslash($_POST['search_from'])))
			: '';
		$search_to = isset($_POST['search_to'])
			? Panel\event::sanitize_search_date(sanitize_text_field(wp_unslash($_POST['search_to'])))
			: '';
		$search_order = isset($_POST['search_order'])
			? Panel\event::sanitize_search_order(sanitize_text_field(wp_unslash($_POST['search_order'])))
			: '';
		
		$post_id = isset($_POST['post_ID']) ? absint($_POST['post_ID']) : 0;
		if($post_id){
			if(!defined('SMJP_RSC_MC')
				|| !smjp_rsc_current_user_can('manage', 'mc')
				|| get_post_type($post_id) !== SMJP_RS_CALENDAR
				|| !current_user_can('edit_post', $post_id)){
				wp_send_json_error(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
				die();
			}
		}else if(!smjp_rsc_current_user_can('manage')){
			wp_send_json_error(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
			die();
		}
		
		$panel = new Panel\event();
		$settings = $this->_get_event_filter_settings($panel, $post_id);
		
		// On a calendar post, mark common (global) events as disabled so hide-general-events works.
		if($post_id){
			$global_nums = event_store::global_store()->get_field(SMJP_RS_CALENDAR.'_event_number');
			$this->_filter_global_event_keys = is_array($global_nums) ? $global_nums : array();
			add_filter('smjp_rsc_is_disabled', array($this, 'filter_events_is_disabled'), 10, 2);
		}
		
		// Reveal one event hidden by the period filter.
		$event_key = isset($_POST['event_key']) ? sanitize_text_field(wp_unslash($_POST['event_key'])) : '';
		if($event_key !== ''){
			$number_field = SMJP_RS_CALENDAR.'_event_number';
			if(!preg_match('/^\d+$/', $event_key) || !isset($settings[$number_field][$event_key])){
				wp_send_json_error(esc_html__('Filtering events failed. Please try it later.', 'really-simple-calendar'));
				die();
			}
			$settings[$number_field] = array($event_key => '1');
			$search_from = '';
			$search_to = '';
			if($post_id && !isset($this->_filter_global_event_keys[$event_key])){
				$revealed = $this->_with_calendar_post($panel, $settings, $post_id, $search_from, $search_to, $search_order);
				remove_filter('smjp_rsc_is_disabled', array($this, 'filter_events_is_disabled'), 10);
				$this->_filter_global_event_keys = null;
				wp_send_json_success($revealed);
				die();
			}
		}
		
		if($post_id){
			$rows = $this->_with_calendar_post($panel, $settings, $post_id, $search_from, $search_to, $search_order);
		}else{
			$rows = $panel->render_event_rows($settings, $search_from, $search_to, $search_order);
		}
		
		if($post_id){
			remove_filter('smjp_rsc_is_disabled', array($this, 'filter_events_is_disabled'), 10);
			$this->_filter_global_event_keys = null;
		}
		
		wp_send_json_success($rows);
		die();
	}
	
	/*
	 * Render calendar event rows with that calendar as the current post,
	 * so its custom label selection is found.
	 */
	private function _with_calendar_post(Panel\event $panel, $settings, $post_id, $search_from='', $search_to='', $search_order=''){
		global $post;
		$previous = $post;
		$post = get_post($post_id);
		setup_postdata($post);
		$rows = $panel->render_event_rows($settings, $search_from, $search_to, $search_order);
		wp_reset_postdata();
		$post = $previous;
		
		return $rows;
	}
	
	/*
	 * Same rule as Multi Calendar: a lock field whose key exists in the global events is disabled.
	 */
	function filter_events_is_disabled($is_disabled, $name){
		
		if($is_disabled || $this->_filter_global_event_keys === null){
			return $is_disabled;
		}
		
		if(strpos($name, SMJP_RS_CALENDAR.'_event_lock') !== false && $name != SMJP_RS_CALENDAR.'_event_lock[x]'){
			if(preg_match('/.+?\[(\d+)\]/', $name, $m)){
				return isset($this->_filter_global_event_keys[$m[1]]);
			}
		}
		
		return $is_disabled;
	}
	
	/*
	 * Load event settings. On a calendar post, merge common (global) events with that calendar's events.
	 */
	private function _get_event_filter_settings(Panel\event $panel, $post_id=0){
		
		$settings = array();
		$fields = $panel->get_fields();
		
		foreach($fields as $key){
			if(event_fields::is_field($key)){
				$settings[$key] = event_store::global_store()->get_field($key);
				if(!is_array($settings[$key])){
					$settings[$key] = array();
				}
				
				if($post_id){
					$calendar_values = event_store::calendar_store($post_id)->get_field($key);
					if(is_array($calendar_values) && $calendar_values !== array()){
						$settings[$key] = $settings[$key] + $calendar_values;
					}
				}
			}else{
				$settings[$key] = get_option($key);
				if($settings[$key] === false){
					$settings[$key] = array();
				}
				
				if($post_id){
					$meta = smjp_rsc_get_post_option($post_id, $key);
					if($meta != '' && $meta !== array()){
						if(is_array($settings[$key]) && is_array($meta)){
							$settings[$key] = $settings[$key] + $meta;
						}else{
							$settings[$key] = $meta;
						}
					}
				}
			}
		}
		
		return $settings;
	}
	
	function get_calendar_by_shortcode(){
		
		//check nonce value.
		if(!isset($_POST['_nonce_val']) || !isset($_POST['_nonce_key'])){
			wp_send_json_error(esc_html__('Invalid post. Loading the calendar failed.', 'really-simple-calendar'));
			die();
		}
		
		if(!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['_nonce_val'])), 
				sanitize_text_field(wp_unslash(SMJP_RSC_.$_POST['_nonce_key']))
			)){
			wp_send_json_error(esc_html__('Invalid nonce. Loading the calendar failed.', 'really-simple-calendar'));
			die();
		}
		
		if(!smjp_rsc_current_user_can('edit') && !(defined('SMJP_RSC_MC') && smjp_rsc_current_user_can('edit', 'mc'))){
			wp_send_json_error(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
			die();
		}
		
		//check vailed shortcode.
		$key = SMJP_RSC_.'data';
		if(!isset($_POST[$key]) 
			|| !smjp_rsc_is_calendar_shortcode(sanitize_text_field(wp_unslash($_POST[$key])))){
			wp_send_json_error(esc_html__('No data. Loading the calendar failed.', 'really-simple-calendar'));
			die();
		}
		
		$post_data = sanitize_text_field(wp_unslash($_POST[$key]));
		if(!$this->_can_preview_shortcode_calendar($post_data)){
			wp_send_json_error(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
			die();
		}
		
		SMJP_RSC()->set_style(1);
		
		ob_start();
		echo do_shortcode($post_data);
		$cal = ob_get_clean();
		
		
		if($cal){
			wp_send_json_success($cal);
			die();
		}
		wp_send_json_error(esc_html__('Loading the calendar failed.', 'really-simple-calendar'));
		die();
	}
	
	/*
	 * The shortcode preview may name a calendar. Only that calendar's editor may load it.
	 * A missing id previews the core calendar only for a user with core Edit.
	 * An invalid id must not fall back to the core calendar.
	 * An id also requires Multi Calendar to be enabled and Multi Calendar Edit.
	 * Trash, auto-draft, and unpublished calendars the user cannot read are rejected,
	 * matching setup_calendar_post().
	 */
	private function _can_preview_shortcode_calendar($shortcode){
		if(!preg_match('/'.get_shortcode_regex(array('rsc')).'/s', $shortcode, $match)){
			return false;
		}
		
		$atts = shortcode_parse_atts(isset($match[3]) ? $match[3] : '');
		if(!is_array($atts) || !array_key_exists('id', $atts)){
			return smjp_rsc_current_user_can('edit');
		}
		
		if(!is_scalar($atts['id'])){
			return false;
		}
		
		if(!defined('SMJP_RSC_MC') || !smjp_rsc_current_user_can('edit', 'mc')){
			return false;
		}
		
		$calendar_id = absint($atts['id']);
		if(!$calendar_id){
			return false;
		}
		
		$calendar = get_post($calendar_id);
		if(!$calendar || $calendar->post_type !== SMJP_RS_CALENDAR){
			return false;
		}
		
		if(in_array($calendar->post_status, array('trash', 'auto-draft'), true)){
			return false;
		}
		
		if($calendar->post_status !== 'publish' && !current_user_can('read_post', $calendar->ID)){
			return false;
		}
		
		return current_user_can('edit_post', $calendar_id);
	}
	
	function get_calendar(){
		
		$post_data = array();
		$params = array();
		$other_params = array();
		
		$panel_name = '';
		if(isset($_POST['_panel_name'])){
			$panel_name = sanitize_text_field(wp_unslash($_POST['_panel_name']));
		}
		
		if(empty($panel_name) 
			|| !isset($_POST['_nonce_name'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_nonce_name'])), SMJP_RSC_.$panel_name)){
			wp_send_json_error(esc_html__('Invalid post. Loading the calendar failed.', 'really-simple-calendar'));
			die();
		}
		
		$post_data = smjp_rsc_read_preview_post_data();
		if(null === $post_data){
			wp_send_json_error(esc_html__('No data. Loading the calendar failed.', 'really-simple-calendar'));
			die();
		}
		
		if(!smjp_rsc_current_user_can('read') && !(defined('SMJP_RSC_MC') && smjp_rsc_current_user_can('read', 'mc'))){
			wp_send_json_error(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
			die();
		}
		
		if(!empty($post_data) && is_array($post_data)){
			
			
			foreach($post_data as $data){
				if(is_array($data)){
					
					$key = sanitize_text_field($data['name']);
					$value = smjp_rsc_sanitize_value($key, $data['value']);
					
					if(strpos($key, SMJP_RS_CALENDAR) !== false){
						
						if(preg_match('/^'.SMJP_RS_CALENDAR.'_(.+)?\[(\d+)\]/', $key, $m)){
							$kk = SMJP_RS_CALENDAR.'_'.$m[1];
							if(!isset($params[$kk])){
								$params[$kk] = array();
							}
							
							smjp_rsc_store_posted_event_value($params, $kk, $m[2], $key, $value, substr($key, -2) === '[]');
						}else{
							$params[$key] = $value;
						}
						
					}else{
						$other_params[$key] = $value;
					}
				}
				
			}
		}
		
		
		if(isset($other_params['post_ID'])){
			$preview_post_id = (int)$other_params['post_ID'];
			if(!$preview_post_id || get_post_type($preview_post_id) !== SMJP_RS_CALENDAR || !current_user_can('edit_post', $preview_post_id)){
				wp_send_json_error(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
				die();
			}
			$params['id'] = $preview_post_id;
		}
		
		$has_event_list = smjp_rsc_take_list_submitted($params, 'event', SMJP_RS_CALENDAR.'_event_number');
		
		if($panel_name === 'event' && !$has_event_list){
			$params = smjp_rsc_without_event_fields($params);
		}
		
		$params = \sandmanjp\ReallySimpleCalendar\Application\SaveEvents::validate_labels($params, isset($params['id']) ? $params['id'] : 0);
		if(is_wp_error($params)){
			wp_send_json_error(esc_html($params->get_error_message()));
			die();
		}
		
		if($panel_name === 'event' && !$has_event_list){
			$params = smjp_rsc_without_event_fields($params);
		}else if($panel_name === 'event'){
			// Deleting every event row posts no event fields. Missing fields are filled later from saved rows that remain.
			foreach(event_fields::get_fields() as $field){
				if(!isset($params[$field]) || !is_array($params[$field])){
					$params[$field] = array();
				}
			}
			$params['preview_event_list'] = 1;
		}
		
		$params['has_style'] = 1;
		$cal = SMJP_RSC()->get_calendar($params);
		if($cal){
			wp_send_json_success($cal);
			die();
		}
	
		
	
		wp_send_json_error(esc_html__('Loading the calendar failed.', 'really-simple-calendar'));
		die();
	}
}

endif;