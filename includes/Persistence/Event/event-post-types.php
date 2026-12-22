<?php

namespace sandmanjp\ReallySimpleCalendar\Persistence\Event;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/*
 * Post type of the global events and the hooks for the event data.
 */
if(!class_exists('sandmanjp\ReallySimpleCalendar\Persistence\Event\event_post_types')):

class event_post_types {
	
	function __construct(){
		add_action('init', array($this, 'register'));
		
		// get_option() of the event fields returns the global events.
		foreach(event_fields::get_fields() as $field){
			add_filter('pre_option_'.$field, array($this, 'pre_option'), 10, 2);
		}
	}
	
	function register(){
		register_post_type(
			SMJP_RSC_GLOBAL_EVENT,
			array(
				'labels' => array(
					'name' => esc_html__('Really Simple Calendar Events', 'really-simple-calendar'),
					'singular_name' => esc_html__('Really Simple Calendar Event', 'really-simple-calendar'),
				),
				'public' => false,
				'hierarchical' => false,
				'show_ui' => false,
				'show_in_menu' => false,
				'show_in_nav_menus' => false,
				'show_in_admin_bar' => false,
				'show_in_rest' => false,
				'exclude_from_search' => true,
				'publicly_queryable' => false,
				'supports' => array('title'),
				'rewrite' => false,
				'query_var' => false,
			)
		);
	}
	
	/*
	 * Replace get_option() of the event fields.
	 */
	function pre_option($pre, $option){
		
		if(!did_action('init')){
			//post types are not ready yet.
			return $pre;
		}
		
		if(!event_fields::is_field($option)){
			return $pre;
		}
		
		return event_store::global_store()->get_field($option);
	}
}

endif;
