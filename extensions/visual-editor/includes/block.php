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
	}
	
	function enqueue_editor_assets(){
		smjp_rsc_enqueue_calendar_assets();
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
