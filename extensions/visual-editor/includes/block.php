<?php

namespace sandmanjp\ReallySimpleCalendar\visual_editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\visual_editor\block')):

class block{
	
	function __construct(){
		add_action('init', array($this, 'register'));
		add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor_assets'));
		add_filter('allowed_block_types_all', array($this, 'hide_from_widgets_editor'), 10, 2);
		add_action('widgets_init', array($this, 'restore_calendar_widgets'), 20);
	}
	
	function enqueue_editor_assets(){
		smjp_rsc_enqueue_calendar_assets();
	}
	
	/*
	 * The widgets screen keeps the classic widget. The post block stays in the post editor.
	 */
	function hide_from_widgets_editor($allowed, $context){
		$name = (is_object($context) && isset($context->name)) ? $context->name : '';
		if(!in_array($name, array('core/edit-widgets', 'core/customize-widgets'), true)){
			return $allowed;
		}
		
		if(true === $allowed){
			$allowed = array_keys(\WP_Block_Type_Registry::get_instance()->get_all_registered());
		}
		if(!is_array($allowed)){
			return $allowed;
		}
		
		return array_values(array_diff($allowed, array('really-simple-calendar/calendar')));
	}
	
	/*
	 * A widgets-area placement that is only the main calendar block becomes the classic widget again.
	 * A multi-calendar block stays, because the classic widget cannot show that calendar.
	 */
	function restore_calendar_widgets(){
		$blocks = get_option('widget_block');
		$sidebars = get_option('sidebars_widgets');
		if(!is_array($blocks) || !is_array($sidebars)){
			return;
		}
		
		$instances = get_option('widget_'.SMJP_RS_CALENDAR);
		if(!is_array($instances)){
			$instances = array('_multiwidget' => 1);
		}
		
		$changed = false;
		foreach($sidebars as $sidebar_id => $widget_ids){
			if(!is_array($widget_ids) || 'array_version' === $sidebar_id){
				continue;
			}
			
			foreach($widget_ids as $index => $widget_id){
				if(!is_string($widget_id) || !preg_match('/^block-(\d+)$/', $widget_id, $matches)){
					continue;
				}
				
				$number = (int)$matches[1];
				if(empty($blocks[$number]['content']) || !$this->is_main_calendar_block_widget($blocks[$number]['content'])){
					continue;
				}
				
				$next = $this->next_calendar_widget_number($instances);
				$instances[$next] = array();
				$sidebars[$sidebar_id][$index] = SMJP_RS_CALENDAR.'-'.$next;
				unset($blocks[$number]);
				$changed = true;
			}
		}
		
		if(!$changed){
			return;
		}
		
		$instances['_multiwidget'] = 1;
		$blocks['_multiwidget'] = 1;
		update_option('widget_'.SMJP_RS_CALENDAR, $instances);
		update_option('widget_block', $blocks);
		update_option('sidebars_widgets', $sidebars);
	}
	
	private function is_main_calendar_block_widget($content){
		$parsed = array_values(array_filter(parse_blocks((string)$content), function($block){
			return !empty($block['blockName']);
		}));
		if(count($parsed) !== 1 || 'really-simple-calendar/calendar' !== $parsed[0]['blockName']){
			return false;
		}
		
		$calendar_id = isset($parsed[0]['attrs']['calendarId']) ? absint($parsed[0]['attrs']['calendarId']) : 0;
		
		return 0 === $calendar_id;
	}
	
	private function next_calendar_widget_number($instances){
		$next = 2;
		foreach($instances as $key => $instance){
			if(is_numeric($key) && (int)$key >= $next){
				$next = (int)$key + 1;
			}
		}
		
		return $next;
	}
	
	function register(){
		wp_register_script(
			'rsc-ve-block',
			SMJP_RSC_VE_URL.'assets/block.js',
			array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render'),
			SMJP_RSC_VERSION,
			true
		);
		
		wp_localize_script(
			'rsc-ve-block',
			'SMJP_RSC_VE_BLOCK',
			array(
				'calendars' => $this->get_calendar_choices(),
			)
		);
		
		register_block_type(
			'really-simple-calendar/calendar',
			array(
				'api_version' => 2,
				'attributes' => array(
					'calendarId' => array(
						'type' => 'number',
						'default' => 0,
					),
				),
				'editor_script' => 'rsc-ve-block',
				'render_callback' => array($this, 'render'),
			)
		);
	}
	
	function render($attributes){
		$args = $this->get_calendar_args($attributes);
		if($args === false){
			return '';
		}
		
		if(!is_admin()){
			smjp_rsc_enqueue_calendar_assets();
		}
		
		if(defined('REST_REQUEST') && REST_REQUEST){
			return $this->render_editor_preview($args);
		}
		
		return SMJP_RSC()->get_calendar($args);
	}
	
	/*
	 * Returns the get_calendar() arguments for the block, or false when the calendar cannot be shown.
	 */
	private function get_calendar_args($attributes){
		$calendar_id = isset($attributes['calendarId']) ? absint($attributes['calendarId']) : 0;
		if(!$calendar_id){
			return array();
		}
		
		$calendar = get_post($calendar_id);
		if(!$calendar || $calendar->post_type !== SMJP_RS_CALENDAR){
			return false;
		}
		if($calendar->post_status !== 'publish' && !current_user_can('read_post', $calendar_id)){
			return false;
		}
		
		return array('id' => $calendar_id);
	}
	
	/*
	 * The editor preview is server-side rendered, so the event CSS has to travel with the markup.
	 */
	private function render_editor_preview($args){
		$style = '';
		$capture = function() use (&$style){
			$key = SMJP_RS_CALENDAR.'_style';
			$opt = apply_filters('smjp_rsc_get_option', get_option($key), $key);
			$style = smjp_rsc_get_style($opt);
		};
		add_action('smjp_rsc_after_get_calendar', $capture, 5);
		$html = SMJP_RSC()->get_calendar($args);
		remove_action('smjp_rsc_after_get_calendar', $capture, 5);
		
		return '<style>'.$style.'</style>'.$html;
	}
	
	private function get_calendar_choices(){
		$choices = array(
			array(
				'id' => 0,
				'title' => __('Really Simple Calendar', 'really-simple-calendar'),
			),
		);
		
		if(!defined('SMJP_RSC_MC')){
			return $choices;
		}
		
		$calendars = get_posts(array(
			'post_type' => SMJP_RS_CALENDAR,
			'post_status' => array('publish', 'draft', 'pending', 'future', 'private'),
			'numberposts' => 100,
			'orderby' => 'title',
			'order' => 'ASC',
		));
		
		foreach($calendars as $calendar){
			if(!current_user_can('read_post', $calendar->ID)){
				continue;
			}
			$title = $calendar->post_title !== '' ? $calendar->post_title : __('RS Multi Calendar', 'really-simple-calendar');
			$choices[] = array(
				'id' => (int)$calendar->ID,
				'title' => $title,
			);
		}
		
		return $choices;
	}
}

endif;
