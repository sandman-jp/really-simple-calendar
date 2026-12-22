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
		wp_enqueue_style(SMJP_RSC_.'css', SMJP_RSC_ASSETS_URL.'/rsc.css', array(), SMJP_RSC_VERSION);
		wp_enqueue_script(SMJP_RSC_.'js', SMJP_RSC_ASSETS_URL.'/rsc.js', array('jquery'), SMJP_RSC_VERSION, true);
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
		$calendar_id = isset($attributes['calendarId']) ? absint($attributes['calendarId']) : 0;
		$args = array();
		
		if($calendar_id){
			$calendar = get_post($calendar_id);
			if(!$calendar || $calendar->post_type !== SMJP_RS_CALENDAR){
				return '';
			}
			if($calendar->post_status !== 'publish' && !current_user_can('read_post', $calendar_id)){
				return '';
			}
			$args['id'] = $calendar_id;
		}
		
		if(!is_admin()){
			wp_enqueue_style(SMJP_RSC_.'css', SMJP_RSC_ASSETS_URL.'/rsc.css', array(), SMJP_RSC_VERSION);
			wp_enqueue_script(SMJP_RSC_.'js', SMJP_RSC_ASSETS_URL.'/rsc.js', array('jquery'), SMJP_RSC_VERSION, true);
		}
		
		if(!(defined('REST_REQUEST') && REST_REQUEST)){
			return SMJP_RSC()->get_calendar($args);
		}
		
		// The editor preview is server-side rendered, so the event CSS has to travel with the markup.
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
