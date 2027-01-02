<?php

namespace sandmanjp\ReallySimpleCalendar\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Admin\setting')):

class setting{
	
	public $panel = null;
	public $panels = array();
	public $fields = array();
	public $lock_fields = array();
	
	public $post_data = array();
	private $_panel_classes;
	private $_settings = array();
	private $_error_message = '';
	
	function __construct(){
		
		add_action('admin_init', array($this, 'init'));
	}
	
	function init(){
		$this->_panel_classes = SMJP_RSC()->get_panels();
		
		// Admin page routing via URL query; capability is checked by the menu registration.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if(!isset($_GET['page']) || sanitize_text_field(wp_unslash($_GET['page'])) != SMJP_RSC_GENERAL_SETTINGS_PAGE){
			return;
		}
		
		if(!smjp_rsc_current_user_can('read')){
			wp_die(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$panel_name = isset($_GET['rsc']) ? sanitize_text_field(wp_unslash($_GET['rsc'])) : smjp_rsc_default_setting_panel();
		
		
		$this->set_panels();
		
		$panels = apply_filters('smjp_rsc_get_setting_panels', $this->_panel_classes);
		
		foreach($panels as $panel){
			$this->add_setting_panel($panel);
		}
		
		$this->_error_message = $this->_is_unveiled_panel();
		if(!empty($this->_error_message)){
			return;
		}
		
		$this->panel = $this->get_panel($panel_name);
		if(empty($this->panel)){
			$this->_error_message = __('Can\'t to find your requested panel.', 'really-simple-calendar');
			return;
		}
		
		$this->fields = $this->panel->get_fields();
		$this->lock_fields = $this->panel->get_lock_fields();
		$this->_settings = $this->get_settings();
		
		
		//save settings
		$nonce_name = SMJP_RSC_.'save_settings_nonce';
		if(isset($_POST[$nonce_name])
			 && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$nonce_name])), SMJP_RSC_.$panel_name)){
			$this->save();
		}
	}
	
	function _is_unveiled_panel(){
		
		$message = false;
		// Admin page routing via URL query; capability is checked elsewhere.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rsc = isset($_GET['rsc']) ? sanitize_text_field(wp_unslash($_GET['rsc'])) : '';
		if($rsc !== '' && !in_array($rsc, $this->_panel_classes, true)){
			return __('Can\'t to find your requested panel.', 'really-simple-calendar');
		}
		
		//get panels
		if(empty($this->panels)){
			return __('Couldn\'t find any panels.', 'really-simple-calendar');
		}
		
		return $message;
	}
	
	function add_setting_panel($class){
		
		$class = 'sandmanjp\ReallySimpleCalendar\Admin\Panel\\'.$class;
		
		if(class_exists($class)){
			$this->panels[] = new $class;
		}else{
			unset($this->_panel_classes[$class]);
		}
	}
	
	function get_panel($panel_name){
		if(!empty($this->panel)){
			return $this->panel;
		}
		//get panels
		foreach($this->panels as $p){
			if($panel_name == $p->get_name()){
				return $p;
			}
		}
		return null;
	}
	
	/*
	 * $_GET['rsc'] is URL parameter.
	 */
	function set_panels(){
		
		$current_user = wp_get_current_user();
		
		//get manage panels
		$this->_panel_classes = apply_filters('smjp_rsc_get_admin_manage_panel', $this->_panel_classes);
		
		if(in_array('administrator', $current_user->roles, true)){
			$this->_panel_classes[] = 'config';
		}else{
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin page routing via URL query.
			$rsc = isset($_GET['rsc']) ? sanitize_text_field(wp_unslash($_GET['rsc'])) : '';
			if($rsc === 'config'){
				wp_die(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'), 403 );
			}
		}
		$this->_panel_classes[] = 'contact';
	}
	
	function get_settings(){
		$settings = smjp_rsc_get_calendar_view();
		
		foreach($this->fields as $key){
			if(!isset($settings[$key])){
				$op = get_option($key);
				if($op !== false){
					//overwrite by return value
					$settings[$key] = $op;
				}else if(!isset($settings[$key])){
					//empty value 
					$settings[$key] = '';
				}
			}
		}
		return $settings;
	}
	
	function save(){
		$nonce_name = SMJP_RSC_.'save_settings_nonce';
		$panel_name = !empty($this->panel) ? $this->panel->get_name() : '';
		if(
			empty($panel_name)
			|| !isset($_POST[$nonce_name])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$nonce_name])), SMJP_RSC_.$panel_name)
		){
			return;
		}
		
		//load settings
		$settings = $this->get_settings();
		
		$saved = '0';
		if(smjp_rsc_current_user_can('manage') && !isset($_POST['filter_action'])){
			
			$this->post_data = array();
			$posted = $this->_read_posted_settings();
			
			if(!is_wp_error($posted)){
				if($panel_name === 'event'){
					$number_field = SMJP_RS_CALENDAR.'_event_number';
					if(smjp_rsc_take_list_submitted($posted, 'event', $number_field)){
						// Deleting every event row posts no event_number fields.
						$posted = $this->_posted_list_or_empty($posted, $number_field);
						$posted = \sandmanjp\ReallySimpleCalendar\Application\SaveEvents::validate_labels($posted);
					}else{
						$posted = new \WP_Error('invalid', 'invalid');
					}
				}else if($panel_name === 'custom_label'){
					if(smjp_rsc_take_list_submitted($posted, 'custom_label', SMJP_RS_CALENDAR.'_custom_label_number')){
						// Deleting every custom label row posts no custom_label_number fields.
						$posted = $this->_posted_custom_label_lists_or_empty($posted);
					}else{
						$posted = new \WP_Error('missing_list', 'missing_list');
					}
				}
			}
			
			if(is_wp_error($posted)){
				$saved = $posted->get_error_code();
			}else{
				$this->post_data = $posted;
				$settings = $this->panel->save($settings, $this->post_data);
				$saved = '1';
			}
		}
		
		$redirect = add_query_arg(
			array(
				'page' => SMJP_RSC_GENERAL_SETTINGS_PAGE,
				'rsc' => $panel_name,
				'rsc_saved' => $saved,
			),
			admin_url('admin.php')
		);
		wp_safe_redirect($redirect);
		exit;
	}
	
	/*
	 * Read posted settings from the JSON payload or from classic POST fields.
	 * Event lists that hit max_input_vars are rejected so later events are not deleted.
	 */
	function _read_posted_settings(){
		
		// save() verifies the settings nonce before this runs.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$post_data = array();
		
		if(isset($_POST['smjp_rsc_event_payload'])){
			// JSON cannot go through sanitize_text_field. Each decoded field is sanitized later.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw = wp_unslash($_POST['smjp_rsc_event_payload']);
			$payload = is_string($raw) ? json_decode($raw, true) : null;
			if(!is_array($payload)){
				$post_data = new \WP_Error('invalid', 'invalid');
			}else{
				$post_data = $this->_post_data_from_payload($payload);
			}
		}else{
			$is_event_form = !empty($this->panel) && $this->panel->get_name() === 'event';
			if($is_event_form && $this->_post_reached_input_limit()){
				$post_data = new \WP_Error('truncated', 'truncated');
			}else{
				foreach($_POST as $k=>$v){
					if(preg_match('/^'.SMJP_RS_CALENDAR.'_/', $k)){
						$post_data[$k] = smjp_rsc_sanitize_value($k, wp_unslash($v));
					}
				}
			}
		}
		// phpcs:enable
		
		return $post_data;
	}
	
	function _post_reached_input_limit(){
		$max = (int)ini_get('max_input_vars');
		if($max <= 0){
			return false;
		}
		
		// save() verifies the settings nonce before this runs.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return count($_POST, COUNT_RECURSIVE) >= $max;
	}
	
	/*
	 * Rebuild POST-style setting arrays from the event form JSON payload.
	 */
	function _post_data_from_payload($payload){
		$post_data = array();
		
		foreach($payload as $item){
			if(!is_array($item) || empty($item['name']) || !is_string($item['name'])){
				continue;
			}
			
			$key = $item['name'];
			$val = isset($item['value']) ? $item['value'] : '';
			
			if(!preg_match('/^'.SMJP_RS_CALENDAR.'_/', $key)){
				continue;
			}
			
			if(preg_match('/^('.SMJP_RS_CALENDAR.'_.+)?\[(\d+|x)\](?:\[(?:pair_first|pair_second|time_start|time_end)\])*(\[\])?$/', $key, $m)){
				$field = $m[1];
				$event_key = $m[2];
				smjp_rsc_store_posted_event_value($post_data, $field, $event_key, $key, smjp_rsc_sanitize_value($field, $val), isset($m[3]));
			}else{
				$post_data[$key] = smjp_rsc_sanitize_value($key, $val);
			}
		}
		
		return $post_data;
	}
	
	/*
	 * Use the posted list, or an empty list when every row was deleted.
	 */
	function _posted_list_or_empty($posted, $field){
		if(!isset($posted[$field]) || !is_array($posted[$field])){
			$posted[$field] = array();
		}
		
		return $posted;
	}
	
	/*
	 * Custom Label save with no remaining rows posts none of the list fields.
	 */
	function _posted_custom_label_lists_or_empty($posted){
		$number_field = SMJP_RS_CALENDAR.'_custom_label_number';
		if(isset($posted[$number_field]) && is_array($posted[$number_field])){
			return $posted;
		}
		
		$fields = array(
			$number_field,
			SMJP_RS_CALENDAR.'_custom_label_lock',
			SMJP_RS_CALENDAR.'_custom_label_visible',
			SMJP_RS_CALENDAR.'_custom_label_name',
			SMJP_RS_CALENDAR.'_custom_label_type',
			SMJP_RS_CALENDAR.'_custom_label_choices',
			SMJP_RS_CALENDAR.'_custom_label_pair',
		);
		
		foreach($fields as $field){
			$posted[$field] = array();
		}
		
		return $posted;
	}
	
	function echo(){
		
		if(!smjp_rsc_current_user_can('read')){
			wp_die(esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
		}
		
		//show setting page
	?>
	<div class="wrap">
	<h1 class="wp-heading-inline"><?php echo esc_html(get_admin_page_title()); ?></h1>
	
	<div class="rsc-general-setting">
	
	<?php
	$panel = $this->panel;
	$settings = $this->_settings;
	?>
	
	<?php 
	if(smjp_rsc_current_user_can('manage')){
		include_once SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/settings.php';
	};
	?>
	
	<?php
	if((isset($panel) && $panel->use_preview) || (empty($panel) && smjp_rsc_current_user_can('read'))):
	?>
	
	<!-- shortcode -->
	<?php if(smjp_rsc_current_user_can('edit')){
		include_once SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/shortcode.php';
	} ?>
	
	<!-- preview -->
	<h2><?php esc_html_e('Preview', 'really-simple-calendar'); ?></h2>
	<div class="rsc-preview">
		<div id="rsc-calendar-message"></div>
		<section class="rsc-calendar-wrap">
			<?php smjp_rsc_get_calendar(); ?>
		</section>
	</div>
	<?php endif; ?>
	
	</div>
	</div>
	<?php
	}
}

endif;