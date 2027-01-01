<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label\Admin\cl_ajax')):

class cl_ajax{
	
	function __construct(){
		
		add_action('wp_ajax_smjp_rsc_get_custom_label_field', array($this, 'get_field'));
	}
	
	function get_field(){
		
		if(!isset($_POST['_nonce_val'])){
			return;
		}
		
		$_nonce_val = sanitize_text_field(wp_unslash($_POST['_nonce_val']));
		$nonce_ok = wp_verify_nonce($_nonce_val, SMJP_RSC_.'event');
		if(!$nonce_ok && defined('SMJP_RSC_MC')){
			$nonce_ok = wp_verify_nonce($_nonce_val, SMJP_RSC_MC);
		}
		if(!$nonce_ok){
			wp_send_json_error(esc_html__('Invalid nonce. Loading a custom label field failed.', 'really-simple-calendar'));
			die();
		}
		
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
		
		$id = isset($_POST['smjp_rsc_data']['id']) ? (int)$_POST['smjp_rsc_data']['id'] : 0;
		$cl_id = isset($_POST['smjp_rsc_data']['type']) ? (int)$_POST['smjp_rsc_data']['type'] : 0;
		$label_value = '';
		
		$types = get_option(SMJP_RS_CALENDAR.'_custom_label_type');
		if(!is_array($types)){
			$types = array();
		}
		$cl_type = isset($types[$cl_id]) ? $types[$cl_id] : '';
		
		if(empty($cl_type)){
			$n = $id;
			$sanitized_attr = '';
			ob_start(); 
			include SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/event-label-field.php';
			$label_field = ob_get_clean(); 
			
			wp_send_json_success($label_field);
			die();
		}
		
		if(!smjp_rsc_cl_is_allowed_field_type($cl_type)){
			wp_send_json_error(esc_html__('Loading a custom label field failed.', 'really-simple-calendar'));
			die();
		}
		
		$choices = get_option(SMJP_RS_CALENDAR.'_custom_label_choices');
		if(!is_array($choices)){
			$choices = array();
		}
		$cl_choice = isset($choices[$cl_id]) ? $choices[$cl_id] : '';
		if($cl_type === 'pair' && function_exists('smjp_rsc_cl_pair_config')){
			$cl_choice = wp_json_encode(smjp_rsc_cl_pair_config($cl_id));
		}
		
		require_once SMJP_RSC_CL_DIR.'/fields/'.$cl_type.'.php';
		
		$classname = 'sandmanjp\ReallySimpleCalendar\custom_label\field\\'.$cl_type;
		if(!class_exists($classname)){
			wp_send_json_error(esc_html__('Loading a custom label field failed.', 'really-simple-calendar'));
			die();
		}
		$fields = new $classname();
		
		$field =  $fields->get_field($id, $label_value, $cl_choice);
		
		wp_send_json_success($field);
		die();
	}
}

endif;