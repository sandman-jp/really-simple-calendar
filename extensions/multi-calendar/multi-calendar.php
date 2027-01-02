<?php
/*
Plugin Name: RSC Multi Calendar
Plugin URI: https://note.com/sandman_jp/m/m0657144dd8fb
Description: Very Simple Calendar for multiple purpose.
Version: 0.2
License: GPLv2 or later
*/

namespace sandmanjp\ReallySimpleCalendar\multi_calendar;
use sandmanjp\ReallySimpleCalendar as smjp_rsc;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
define('SMJP_RSC_MC', 'smjp_rsc_mc');
define('SMJP_RSC_MC_DIR', dirname(__FILE__));
define('SMJP_RSC_MC_URL', plugins_url('/', __FILE__));

require_once SMJP_RSC_MC_DIR.'/functions.php';

if(!class_exists('sandmanjp\ReallySimpleCalendar\multi_calendar\multi_calendar')):

class multi_calendar extends smjp_rsc\extension {
	
	public $admin;
	public $setting;
	public $ajax;
	
	private $_lock_fields;
	private $_previous_calendar_posts = array();
	
	function __construct(){
		
		add_action('init', array($this, 'register'));
		//delete the events (child posts) with the calendar.
		add_action('before_delete_post', array($this, 'delete_calendar_events'));
		add_action('export_wp', array($this, 'include_calendar_events_in_export'));
		add_action('admin_head-export.php', array($this, 'hide_calendar_events_export_choice'));
		add_filter('smjp_rsc_get_option', array($this, 'get_option'), 9, 2);
		add_action('smjp_rsc_before_get_calendar', array($this, 'setup_calendar_post'), 10);
		add_action('smjp_rsc_after_get_calendar', array($this, 'restore_calendar_post'), 10);
		
		add_filter('smjp_rsc_get_stylesheet', array($this, 'append_post_style'));
		add_filter('smjp_rsc_locked_fields', array($this, 'get_locked_fields'));
		add_filter('smjp_rsc_get_setting_textfields', array($this, 'add_style_post_textfield'));
		if(is_admin()){
			require_once SMJP_RSC_MC_DIR.'/admin/multi-calendar.php';
			require_once SMJP_RSC_MC_DIR.'/admin/mc-setting.php';
			require_once SMJP_RSC_MC_DIR.'/admin/mc-ajax.php';
			$this->admin = new Admin\multi_calendar;
			$this->setting = new Admin\mc_setting;
			$this->ajax = new Admin\mc_ajax;
		}
		$this->_get_lock_fields();
		
	}
	
	function register(){
		register_post_type(
			SMJP_RS_CALENDAR,
			array(
				'labels' => array(
					'name' => esc_html__( 'RS Multi Calendars', 'really-simple-calendar'),
					'singular_name' => esc_html__( 'RS Multi Calendar', 'really-simple-calendar'),
					'add_new' => esc_html__( 'Add New', 'really-simple-calendar'),
					'add_new_item' => esc_html__( 'Add New Calendar', 'really-simple-calendar'),
					'edit_item' => esc_html__( 'Edit Calendar', 'really-simple-calendar'),
					'new_item' => esc_html__( 'New Calendar', 'really-simple-calendar'),
					'view_item' => esc_html__( 'View Calendar', 'really-simple-calendar'),
					'search_items' => esc_html__( 'Search Calendars', 'really-simple-calendar'),
					'not_found' => esc_html__( 'No Calendars found', 'really-simple-calendar'),
					'not_found_in_trash' => esc_html__( 'No Calendars found in Trash', 'really-simple-calendar'),
					'all_items' => esc_html__('All Calendars', 'really-simple-calendar'),
				),
				'menu_icon' => 'dashicons-calendar-alt',
				'public' => false,
				'hierarchical' => false,
				'show_ui' => true,
				'show_in_menu' => true,
				'show_in_nav_menus' => false,
				'show_in_admin_bar' => false,
				'show_in_rest' => false,
				'_builtin' => false,
				'capability_type' => 'post',
				'supports' => array('title'),
				'rewrite' => false,
				'query_var' => false,
			)
		);
		
		//events of a calendar. It's a child of the calendar post (post_parent).
		register_post_type(
			SMJP_RSC_EVENT,
			array(
				'labels' => array(
					'name' => esc_html__('RS Multi Calendar Events', 'really-simple-calendar'),
					'singular_name' => esc_html__('RS Multi Calendar Event', 'really-simple-calendar'),
				),
				'public' => false,
				'hierarchical' => true,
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
	 * Exporting RS Multi Calendars also exports their child events.
	 * WordPress export selects one post type, so the ID query is widened.
	 */
	function include_calendar_events_in_export($args){
		
		if(empty($args['content']) || SMJP_RS_CALENDAR !== $args['content']){
			return;
		}
		
		add_filter('query', array($this, 'export_calendar_event_query'));
	}
	
	function export_calendar_event_query($sql){
		global $wpdb;
		
		$calendar_only = $wpdb->prepare("{$wpdb->posts}.post_type = %s", SMJP_RS_CALENDAR);
		if(strpos($sql, 'SELECT ID FROM '.$wpdb->posts) !== 0 || strpos($sql, $calendar_only) === false){
			return $sql;
		}
		
		remove_filter('query', array($this, 'export_calendar_event_query'));
		
		$both = $wpdb->prepare(
			"{$wpdb->posts}.post_type IN (%s, %s)",
			SMJP_RS_CALENDAR,
			SMJP_RSC_EVENT
		);
		
		return str_replace($calendar_only, $both, $sql);
	}
	
	/*
	 * Keep RS Multi Calendar Events exportable with All content and with calendars,
	 * but do not list them as their own export choice.
	 */
	function hide_calendar_events_export_choice(){
		?>
		<style>
			#export-filters p:has(input[name="content"][value="<?php echo esc_attr(SMJP_RSC_EVENT); ?>"]) {
				display: none;
			}
		</style>
		<script>
		document.addEventListener('DOMContentLoaded', function(){
			var input = document.querySelector('#export-filters input[name="content"][value="<?php echo esc_js(SMJP_RSC_EVENT); ?>"]');
			if(input && input.parentNode && input.parentNode.parentNode){
				input.parentNode.parentNode.style.display = 'none';
			}
		});
		</script>
		<?php
	}
	
	function delete_calendar_events($post_id){
		if(get_post_type($post_id) === SMJP_RS_CALENDAR){
			(new \sandmanjp\ReallySimpleCalendar\Application\SaveEvents())->delete_calendar($post_id);
		}
	}
	
	private function _get_lock_fields(){
		$panels = SMJP_RSC()->get_panels();
		
		$lock_fields = array();
		
		foreach($panels as $class){
			$class = 'sandmanjp\ReallySimpleCalendar\Admin\Panel\\'.$class;
			if(class_exists($class)){
				$panel = new $class;
				$lock_fields = array_merge($lock_fields, $panel->get_lock_fields());
			}
			
		}
		
		$this->_lock_fields = $lock_fields;
	}
	
	function get_locked_fields($locked){
		
		$post_id = get_the_ID();
		if(smjp_rsc_current_user_can('full', 'mc') || !$post_id){
			return $locked;
		}
		
		$event_lock = SMJP_RS_CALENDAR.'_event_lock';
		foreach($locked as $k=>$v){
			if($k === $event_lock && get_post_type($post_id) === SMJP_RS_CALENDAR){
				// Only this calendar's events are saved, so use their own lock values
				// even when common events have lock values.
				$locked[$k] = smjp_rsc_get_post_option($post_id, $k);
			}else if(!$v){
				$locked[$k] = smjp_rsc_get_post_option($post_id, $k);
			}
		}
		
		
		return $locked;
	}
	
	function get_option($opt, $key){
		
		$post_id = get_the_ID();
		
		if(!$post_id || get_post_type($post_id) != SMJP_RS_CALENDAR){
			return $opt;
		}
		
		if(strpos($key, SMJP_RS_CALENDAR.'_style') !== FALSE){
			
			$lock = SMJP_RS_CALENDAR.'_style_lock';
			$is_locked = get_post_meta($post_id, $lock, true);
			
			if(!$is_locked){
				$is_locked = get_option($lock);
			}
			if(!$is_locked){
				$meta = get_post_meta($post_id, $key, true);
				if($meta !== false){
					return $meta;
				}
				
			}
			// through if it isn't locked.
		}else if(strpos($key, SMJP_RS_CALENDAR.'_event') !== FALSE){
			
			if(empty($opt)){
				$opt = array();
			}
			
			$saved = smjp_rsc_get_post_option($post_id, $key);
			if(!is_array($saved)){
				$saved = array();
			}
			
			$number_field = SMJP_RS_CALENDAR.'_event_number';
			$preview_nums = null;
			if(isset($this->ajax) && isset($this->ajax->params[$number_field]) && is_array($this->ajax->params[$number_field])){
				$preview_nums = $this->ajax->params[$number_field];
			}
			
			if($preview_nums !== null){
				// Keep only the calendar rows still on the form.
				// A locked row does not post disabled weekday, exclude, and color fields.
				$posted = (isset($this->ajax->params[$key]) && is_array($this->ajax->params[$key]))
					? $this->ajax->params[$key]
					: array();
				if($key === $number_field){
					$meta = $preview_nums;
				}else{
					$meta = array();
					foreach($preview_nums as $event_key=>$unused){
						if(array_key_exists($event_key, $posted)){
							$meta[$event_key] = $posted[$event_key];
						}else if(array_key_exists($event_key, $saved)){
							$meta[$event_key] = $saved[$event_key];
						}
					}
				}
			}else if(isset($this->ajax) && isset($this->ajax->params[$key])){
				$meta = $this->ajax->params[$key];
			}else{
				$meta = $saved;
			}
			
			if($meta && is_array($meta)){
				foreach($meta as $k=>$v){
					$opt[$k] = $v;
				}
				
			}
			
			return $opt;
		}else if($key === SMJP_RS_CALENDAR.'_view_common_events'){
			
			$is_locked = get_option(SMJP_RS_CALENDAR.'_view_common_events_lock');
			if(!$is_locked && metadata_exists('post', $post_id, $key)){
				return get_post_meta($post_id, $key, true);
			}
			
		}else{
			
			//for view params
			
			// "previous_from" belongs to the "Start From" setting, so it follows the lock of "from".
			$lock_key = ($key === SMJP_RS_CALENDAR.'_previous_from') ? SMJP_RS_CALENDAR.'_from' : $key;
			
			foreach($this->_lock_fields as $lock){
				$key_name = str_replace('_lock', '', $lock);
				if(strpos($lock_key, $key_name) !== false){
					$is_locked = get_option($lock);
					if(!$is_locked){
						
						$meta = get_post_meta($post_id, $key, true);
						if($meta !== false){
							return $meta;
						}
						
					}
				}
			}
			
			// through if it isn't locked.
		}
		
		return $opt;
	}
	
	function setup_calendar_post($args){
		global $post;
		
		if(empty($args['id'])){
			return;
		}
		
		$calendar = get_post(absint($args['id']));
		if(!$calendar || $calendar->post_type !== SMJP_RS_CALENDAR){
			return;
		}
		
		if(in_array($calendar->post_status, array('trash', 'auto-draft'), true)){
			return;
		}
		
		if($calendar->post_status !== 'publish' && !current_user_can('read_post', $calendar->ID)){
			return;
		}
		
		$this->_previous_calendar_posts[] = isset($post) ? $post : null;
		$post = $calendar;
		setup_postdata($post);
	}
	
	function restore_calendar_post($args){
		global $post;
		
		if(empty($this->_previous_calendar_posts)){
			return;
		}
		
		$post = array_pop($this->_previous_calendar_posts);
		if($post instanceof \WP_Post){
			setup_postdata($post);
		}
		
	}
	
	function add_style_post_textfield($fields){
		$fields[] = SMJP_RS_CALENDAR.'_style_post';
		return $fields;
	}
	
	function append_post_style($style){
		global $post;
		
		if(!empty($post->ID)){
			if(!wp_doing_ajax()){
				$post_style = get_post_meta($post->ID, SMJP_RS_CALENDAR.'_style_post', true);
				$style .= "\n".$post_style;
			}
		}
		
		return $style;
	}
}
//plugins loaded
new multi_calendar;

endif;