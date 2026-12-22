<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

function smjp_rsc_cl_add_field($field_type){
	global $smjp_rsc_cl;
	
	if($field_type instanceof sandmanjp\ReallySimpleCalendar\custom_label\field){
		$smjp_rsc_cl->field_types[] = $field_type;
	}
}

function smjp_rsc_cl_allowed_field_types(){
	$files = glob(SMJP_RSC_CL_DIR.'/fields/*.php');
	if(!is_array($files)){
		return array();
	}
	
	return array_map(function($f){
		return basename($f, '.php');
	}, $files);
}

function smjp_rsc_cl_is_allowed_field_type($type){
	return is_string($type) && preg_match('/^[a-z_]+$/', $type) && in_array($type, smjp_rsc_cl_allowed_field_types(), true);
}

/*
 * A custom label is shown unless its saved visible flag is 0.
 * A missing flag keeps labels that were saved before this setting existed.
 */
function smjp_rsc_cl_is_hidden($cl_id){
	static $visibles = null;

	if(null === $visibles){
		$visibles = get_option(SMJP_RS_CALENDAR.'_custom_label_visible');
		if(!is_array($visibles)){
			$visibles = array();
		}
	}

	return isset($visibles[$cl_id]) && (string)$visibles[$cl_id] === '0';
}