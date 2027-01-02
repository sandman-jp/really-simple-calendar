<?php
namespace sandmanjp\ReallySimpleCalendar\multi_calendar\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\multi_calendar\Admin\mc_ajax')):
	
class mc_ajax{
	
	public $params = array();
	
	function __construct(){
		add_action('wp_ajax_smjp_rsc_mc_get_calendar', array($this, 'get_calendar'));
		add_action('wp_ajax_smjp_rsc_mc_get_calendar_by_shortcode', array($this, 'get_calendar_by_shortcode'));
	}
	
	function get_calendar(){
		
		$post_data = array();
		$params = array();
		$other_params = array();
		
		if(!isset($_POST['_nonce_name'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_nonce_name'])), SMJP_RSC_.'multi')){
			wp_send_json_error(esc_html__('Invalid nonce. Loading the calendar failed.', 'really-simple-calendar'));
			die();
		}
		
		$post_data = smjp_rsc_read_preview_post_data();
		if(null !== $post_data){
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
			
			$is_vailed_post = false;
			
			$preview_post_id = isset($other_params['post_ID']) ? (int)$other_params['post_ID'] : 0;
			if($preview_post_id && get_post_type($preview_post_id) === SMJP_RS_CALENDAR && current_user_can('edit_post', $preview_post_id)){
				$is_vailed_post = true;
				$params['id'] = $preview_post_id;
			}
			
			if($is_vailed_post){
				
				$has_event_list = smjp_rsc_take_list_submitted($params, 'event', SMJP_RS_CALENDAR.'_event_number');
				
				if(!$has_event_list){
					$params = smjp_rsc_without_event_fields($params);
				}
				
				$params = \sandmanjp\ReallySimpleCalendar\Application\SaveEvents::validate_labels($params, $preview_post_id);
				if(is_wp_error($params)){
					wp_send_json_error(esc_html($params->get_error_message()));
					die();
				}
				
				if($has_event_list){
					// Deleting every calendar event posts no event fields.
					// Keep common events. Missing fields of remaining locked rows are filled from the saved calendar events.
					foreach(\sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields::get_fields() as $field){
						if(!isset($params[$field]) || !is_array($params[$field])){
							$params[$field] = array();
						}
					}
				}else{
					// Without the event list, preview the saved calendar events.
					$params = smjp_rsc_without_event_fields($params);
				}
				
				$params['has_style'] = 1;
				$this->params = $params;
				
				$style = isset($params[SMJP_RS_CALENDAR.'_style']) ? $params[SMJP_RS_CALENDAR.'_style'] : '';
				$style_post = isset($params[SMJP_RS_CALENDAR.'_style_post']) ? $params[SMJP_RS_CALENDAR.'_style_post'] : '';
				$params[SMJP_RS_CALENDAR.'_style'] = $style.PHP_EOL.$style_post;
				unset($params[SMJP_RS_CALENDAR.'_style_post']);
				
				$cal = SMJP_RSC()->get_calendar($params);
				
				if($cal){
					wp_send_json_success($cal);
					die();
				}
			}
			
		}
		wp_send_json_error(esc_html__('Loading the calendar failed.', 'really-simple-calendar'));
		die();
	}
	
	function get_calendar_by_shortcode(){
		
		//check nonce value.
		if(!isset($_POST['_nonce_val']) || !isset($_POST['_nonce_key'])){
			wp_send_json_error(esc_html__('Invalid post. Loading the calendar failed. error code E2', 'really-simple-calendar'));
			die();
		}
		
		if(!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['_nonce_val'])), 
				sanitize_text_field(wp_unslash(SMJP_RSC_.$_POST['_nonce_key']))
			)){
			wp_send_json_error(esc_html__('Invalid nonce. Loading the calendar failed. error code E3', 'really-simple-calendar'));
			die();
		}
		
		if(!smjp_rsc_current_user_can('edit', 'mc')){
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
	 * Trash, auto-draft, and unpublished calendars the user cannot read are rejected,
	 * matching setup_calendar_post() and the core shortcode preview.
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
}

endif;
