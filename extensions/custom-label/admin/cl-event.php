<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label\Admin;
use sandmanjp\ReallySimpleCalendar\custom_label as smjp_rsc_cl;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('smjp_rsc_cl\Admin\cl_event')):
	
class cl_event{
	function __construct(){
		
		if(!is_admin()){
			return ;
		}
		add_filter('smjp_rsc_get_setting_textfields', array($this, 'admin_add_textarea'));
		add_action('smjp_rsc_pre_event_label', array($this, 'admin_add_custom_label_select'), 10, 2);
		add_filter('smjp_rsc_after_event_label', array($this, 'admin_add_custom_label_field'), 10, 4);
		add_filter('smjp_rsc_option_fields', array($this, 'add_custom_label_field'));
		add_filter('smjp_rsc_event_label_kses', array($this, 'admin_label_kses'));
	}
	
	function admin_add_textarea($textarea){
		$types = smjp_rsc_get_option(SMJP_RS_CALENDAR.'_custom_label_type');
		if(!is_array($types)){
			return $textarea;
		}
		$has_textarea = false;
		foreach($types as $k=>$v){
			if($v == 'textarea'){
				$has_textarea = true;
				break;
			}
			if($v == 'pair' && function_exists('smjp_rsc_cl_pair_config') && smjp_rsc_cl_pair_config_has_textarea(smjp_rsc_cl_pair_config($k))){
				$has_textarea = true;
				break;
			}
		}
		if($has_textarea){
			$textarea[] = SMJP_RS_CALENDAR.'_event_label';
		}
		return $textarea;
	}
	
	function add_custom_label_field($fields){
		if(in_array(SMJP_RS_CALENDAR.'_event_number', $fields)){
			$fields[] = SMJP_RS_CALENDAR.'_event_custom_label_selected';
		}
		return $fields;
	}
	
	function admin_add_custom_label_select($n, $sanitized_attr){
		$nums = get_option(SMJP_RS_CALENDAR.'_custom_label_number');
		$names = get_option(SMJP_RS_CALENDAR.'_custom_label_name');
		if(!is_array($nums)){
			$nums = array();
		}
		if(!is_array($names)){
			$names = array();
		}
		
		$cl_selected = smjp_rsc_event_custom_label_selected();
		if(!is_array($cl_selected)){
			$cl_selected = array();
		}
		
		$cl_type = isset($cl_selected[$n]) ? $cl_selected[$n] : '';
		include SMJP_RSC_CL_DIR.'/admin/part-label-field.php';
		
	}
	
	function admin_add_custom_label_field($label_field, $n, $label_value, $sanitized_attr){
		$selecteds = smjp_rsc_event_custom_label_selected();
		if(!is_array($selecteds)){
			$selecteds = array();
		}
		
		$cl_id = isset($selecteds[$n]) ? $selecteds[$n] : '';
		
		$types = get_option(SMJP_RS_CALENDAR.'_custom_label_type');
		if(!is_array($types)){
			$types = array();
		}
		$cl_type = isset($types[$cl_id]) ? $types[$cl_id] : '';
		
		if(empty($cl_type) || !smjp_rsc_cl_is_allowed_field_type($cl_type)){
			return $label_field;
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
			return $label_field;
		}
		$fields = new $classname();
		
		return $fields->get_field($n, $label_value, $cl_choice, $sanitized_attr);
		
	}
	
	function admin_label_kses($allowed){
		$allowed = is_array($allowed) ? $allowed : array();
		$allowed['div'] = array('class' => true, 'id' => true, 'data-rsc-pair-side' => true);
		$allowed['span'] = array('class' => true, 'title' => true);
		$allowed['figure'] = array('class' => true);
		$allowed['img'] = array('src' => true, 'alt' => true, 'class' => true, 'id' => true);
		$allowed['textarea'] = array(
			'name' => true,
			'class' => true,
			'disabled' => true,
			'readonly' => true,
			'required' => true,
		);
		if(isset($allowed['input']) && is_array($allowed['input'])){
			$allowed['input']['required'] = true;
			$allowed['input']['data-event-id'] = true;
			$allowed['input']['data-input-name'] = true;
		}
		if(isset($allowed['button']) && is_array($allowed['button'])){
			$allowed['button']['type'] = true;
			$allowed['button']['data-event-id'] = true;
			$allowed['button']['data-input-name'] = true;
		}
		if(isset($allowed['label']) && is_array($allowed['label'])){
			$allowed['label']['class'] = true;
		}
		
		return $allowed;
	}
	
}

endif;