<?php
/*
Plugin Name: Really Simple Calendar
Plugin URI: https://note.com/sandman_jp/m/m0657144dd8fb
Description: Very Simple Calendar for multiple purpose.
Version: 0.6.2β
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.2
Author: sandman.jp
Author URI: 
Text Domain: really-simple-calendar
Domain Path: /lang
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Stable tag: 0.6.2β
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if (!class_exists('ReallySimpleCalendar')):

define('SMJP_RSC_VERSION', '0.6.2β');

//basename
define('SMJP_RS_CALENDAR', 'smjp_rs_calendar');
define('SMJP_RSC_', 'smjp_rsc_');

//post types for events
define('SMJP_RSC_GLOBAL_EVENT', 'smjp_rs_global_event'); //common events
define('SMJP_RSC_EVENT', 'smjp_rs_event'); //events of a calendar (child of smjp_rs_calendar)

//general settings
define('SMJP_RSC_DIR', dirname(__FILE__));
define('SMJP_RSC_DIR_INCLUDES', SMJP_RSC_DIR.'/includes');
define('SMJP_RSC_DIR_ASSETS', SMJP_RSC_DIR.'/assets');
define('SMJP_RSC_DIR_TEMPLATES', SMJP_RSC_DIR.'/templates');
define('SMJP_RSC_DIR_LANG', SMJP_RSC_DIR.'/lang');
define('SMJP_RSC_TEXTDOMAIN', 'really-simple-calendar');
define('SMJP_RSC_URL', plugins_url('/', __FILE__));
define('SMJP_RSC_ASSETS_URL', SMJP_RSC_URL.'assets');


require_once SMJP_RSC_DIR_INCLUDES.'/functions/common.php';
require_once SMJP_RSC_DIR_INCLUDES.'/bootstrap.php';

class ReallySimpleCalendar {
	private $_shortcode;
	private $_widget;
	private $_calendar;
	private $_calendar_html;
	private $_event_post_types;
	private $_admin;
	private $_panels = array('event', 'view', 'style');
	
	function __construct() {
		
		add_action('plugins_loaded', array($this, 'init'));
		add_action('widgets_init', array($this, 'widgets_init'));
		
	}
	
	function init(){
		$this->_event_post_types = new sandmanjp\ReallySimpleCalendar\Persistence\Event\event_post_types;
		$this->_shortcode = new sandmanjp\ReallySimpleCalendar\Presentation\shortcode;
		$this->_calendar = new sandmanjp\ReallySimpleCalendar\Calendar\calendar;
		$this->_calendar_html = new sandmanjp\ReallySimpleCalendar\Presentation\CalendarHtml($this->_calendar);
		
		if(is_admin()){
			$this->_admin = new sandmanjp\ReallySimpleCalendar\Admin\admin;
		}
		
		$this->import_extensions();
	}
	
	function import_extensions(){
		// import 
		$extensions = get_option(SMJP_RS_CALENDAR.'_extensions');
		
		if($extensions){
			$extensions = smjp_rsc_sanitize_extensions($extensions);
			foreach(smjp_rsc_get_allowed_extensions() as $extension=>$label){
				if(empty($extensions[$extension])){
					continue;
				}
				$file = SMJP_RSC_DIR.'/extensions/'.$extension.'/'.$extension.'.php';
				if(is_file($file)){
					require_once $file;
				}
			}
		}
	}
	
	function widgets_init(){
		require_once SMJP_RSC_DIR_INCLUDES.'/Presentation/widget.php';
		if(!class_exists('sandmanjp\ReallySimpleCalendar\widget', false)){
			class_alias('sandmanjp\ReallySimpleCalendar\Presentation\widget', 'sandmanjp\ReallySimpleCalendar\widget');
		}
		$this->_widget = new sandmanjp\ReallySimpleCalendar\Presentation\widget;
	}
	
	function get_admin(){
		return $this->_admin;
	}
	
	function get_panels(){
		return $this->_panels;
	}
	
	function get_calendar_engine(){
		return $this->_calendar;
	}
	
	function set_style($b){
		return $this->_calendar->has_style = $b;
	}
	
	function get_calendar($args=array()){
		$use_case = new sandmanjp\ReallySimpleCalendar\Application\RenderCalendar($this->_calendar);
		return $use_case->execute($args);
	}
	
	function render_calendar($args=array()){
		do_action('smjp_rsc_before_render_calendar', $args);
		echo wp_kses_post($this->get_calendar($args));
		do_action('smjp_rsc_after_render_calendar');
	}
	
	function get_calendar_view(){
		return $this->_calendar->get_view();
	}
	
}

SMJP_RSC();

endif;
