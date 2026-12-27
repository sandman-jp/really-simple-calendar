<?php
/*
Plugin Name: RSC Custom Label
Plugin URI: https://note.com/sandman_jp/m/m0657144dd8fb
Description: Very Simple Calendar for multiple purpose.
Version: 0.1.3
License: GPLv2 or later
*/

namespace sandmanjp\ReallySimpleCalendar\custom_label;
use sandmanjp\ReallySimpleCalendar as smjp_rsc;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
define('SMJP_RSC_CL_DIR', dirname(__FILE__));
define('SMJP_RSC_CL_URL', plugin_dir_url( __FILE__ ));

require_once SMJP_RSC_CL_DIR.'/functions.php';
require_once SMJP_RSC_CL_DIR.'/admin/custom-label.php';
require_once SMJP_RSC_CL_DIR.'/admin/cl-event.php';
require_once SMJP_RSC_CL_DIR.'/admin/cl-ajax.php';
require_once SMJP_RSC_CL_DIR.'/field.php';

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label')):

class custom_label extends smjp_rsc\extension {
	
	private $_ajax;
	private $_event;
	public $field_types = array();
	
	function __construct(){
		
		
		add_filter('smjp_rsc_before_get_calendar', array($this, 'load_fields'));
		
		if(!is_admin()){
			return;
		}
		
		$this->_ajax = new smjp_rsc\custom_label\Admin\cl_ajax;
		$this->_event = new smjp_rsc\custom_label\Admin\cl_event;
		add_filter('smjp_rsc_cl_get_field_types', array($this, 'load_fields'));
		
		add_filter('smjp_rsc_get_admin_manage_panel', array($this, 'admin_add_panel'));
		add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'), 11);
		
	}
	
	function load_fields($fields){
		
		$files = glob(SMJP_RSC_CL_DIR.'/fields/*');
		foreach($files as $fl){
			require_once $fl;
		}
		
		return array_merge($fields, $this->field_types);
	}
	
	function admin_add_panel($panels){
		if(smjp_rsc_current_user_can('manage', 'cl')){
			$panels[] = 'custom_label';
		}
		return $panels;
	}
	
	function admin_enqueue_scripts(){
		if(!smjp_rsc_is_plugin_screen()){
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style('rsc-cl-admin', SMJP_RSC_CL_URL.'/assets/custom-label.css', array(SMJP_RSC_.'admin'), SMJP_RSC_VERSION);
		wp_enqueue_script(
			'rsc-cl-admin',
			SMJP_RSC_CL_URL.'/assets/custom-label.js',
			array('jquery', SMJP_RSC_.'admin-event'),
			SMJP_RSC_VERSION,
			array(
				'strategy' => 'defer',
				'in_footer' => true,
			)
		);
	}
}
endif;

global $smjp_rsc_cl;

if(empty($smjp_rsc_cl)){
	$smjp_rsc_cl = new custom_label();
}
?>