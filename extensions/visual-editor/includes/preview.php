<?php

namespace sandmanjp\ReallySimpleCalendar\visual_editor;

use sandmanjp\ReallySimpleCalendar\Domain\event as domain_event;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_writer;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\visual_editor\preview')):

class preview{
	
	function __construct(){
		add_filter('smjp_rsc_calendar_event_attrs', array($this, 'add_event_attrs'), 10, 2);
		
		if(!is_admin()){
			return;
		}
		
		add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_scripts'));
		add_action('enqueue_block_assets', array($this, 'enqueue_block_canvas_scripts'));
		add_action('wp_ajax_smjp_rsc_ve_get_event_editor', array($this, 'get_event_editor'));
		add_action('wp_ajax_smjp_rsc_ve_save_event_label', array($this, 'save_event_label'));
	}
	
	function can_edit_preview(){
		if(!smjp_rsc_current_user_can('edit', 've')){
			return false;
		}
		if(smjp_rsc_is_widgets_editor()){
			return false;
		}
		
		return $this->is_calendar_block_editor_request();
	}
	
	function can_save_from_block_editor(){
		return smjp_rsc_current_user_can('edit', 've');
	}
	
	/*
	 * The post editor renders this block through REST. That HTML needs the edit attributes.
	 */
	function is_calendar_block_editor_request(){
		if(!defined('REST_REQUEST') || !REST_REQUEST || !is_user_logged_in()){
			return false;
		}
		
		$route = '';
		if(isset($GLOBALS['wp']->query_vars['rest_route']) && $GLOBALS['wp']->query_vars['rest_route'] !== ''){
			$route = (string)$GLOBALS['wp']->query_vars['rest_route'];
		}else if(isset($_SERVER['REQUEST_URI'])){
			$request_uri = sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']));
			$path = (string)wp_parse_url($request_uri, PHP_URL_PATH);
			$rest_path = untrailingslashit((string)wp_parse_url(rest_url(), PHP_URL_PATH));
			if($rest_path !== '' && ($path === $rest_path || str_starts_with($path, $rest_path.'/'))){
				$route = substr($path, strlen($rest_path));
			}else{
				$route = $path;
			}
		}
		
		$route = untrailingslashit('/'.ltrim($route, '/'));
		
		return '/wp/v2/block-renderer/really-simple-calendar/calendar' === $route;
	}
	
	function add_event_attrs($attrs, $event_key){
		if(!$this->can_edit_preview()){
			return $attrs;
		}
		
		$calendar_id = event_store::current_calendar_id();
		$resolved = $this->resolve_event_store($event_key, $calendar_id);
		if(is_wp_error($resolved) || $this->is_event_locked($resolved['store_object'], $event_key) || $this->is_event_hidden($resolved['store_object'], $event_key)){
			return $attrs;
		}
		
		$attrs .= ' data-rsc-ve-key="'.esc_attr($event_key).'"';
		$attrs .= ' data-rsc-ve-calendar="'.esc_attr((string)$calendar_id).'"';
		
		return $attrs;
	}
	
	function enqueue_block_editor_scripts(){
		if(smjp_rsc_is_widgets_editor() || !smjp_rsc_current_user_can('edit', 've')){
			return;
		}
		
		wp_enqueue_media();
	}
	
	/*
	 * The block editor canvas is an iframe, so preview scripts have to load there.
	 */
	function enqueue_block_canvas_scripts(){
		if(!is_admin()){
			return;
		}
		
		smjp_rsc_enqueue_calendar_assets();
		
		if(smjp_rsc_is_widgets_editor() || !smjp_rsc_current_user_can('edit', 've')){
			return;
		}
		
		$this->enqueue_editor_assets();
	}
	
	private function enqueue_editor_assets(){
		wp_enqueue_media();
		wp_enqueue_style('dashicons');
		wp_enqueue_style('buttons');
		wp_enqueue_style('rsc-ve-admin', SMJP_RSC_VE_URL.'assets/visual-editor.css', array('dashicons', 'buttons'), SMJP_RSC_VERSION);
		wp_enqueue_script('rsc-ve-admin', SMJP_RSC_VE_URL.'assets/visual-editor.js', array('jquery'), SMJP_RSC_VERSION, true);
		wp_localize_script(
			'rsc-ve-admin',
			'SMJP_RSC_VE',
			array(
				'ajaxUrl' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('smjp_rsc_ve'),
				'save' => esc_html__('Save', 'really-simple-calendar'),
				'saving' => esc_html__('Saving…', 'really-simple-calendar'),
				'saved' => esc_html__('Saved.', 'really-simple-calendar'),
				'failed' => esc_html__('The display name could not be saved.', 'really-simple-calendar'),
				'timeEndBeforeStart' => \sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message('end_before_start'),
				'chooseImage' => esc_html__('Select image', 'really-simple-calendar'),
				'chooseImageTitle' => esc_html__('Select an image', 'really-simple-calendar'),
			)
		);
	}
	
	function get_event_editor(){
		$event = $this->read_event_request();
		if(is_wp_error($event)){
			wp_send_json_error($event->get_error_message());
		}
		
		wp_send_json_success($this->render_editor($event));
	}
	
	function save_event_label(){
		$event = $this->read_event_request();
		if(is_wp_error($event)){
			wp_send_json_error($event->get_error_message());
		}
		
		$raw = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in read_event_request().
		if(isset($_POST['label']) && is_string($_POST['label'])){
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce is checked in read_event_request(). smjp_rsc_sanitize_image_label() rebuilds one safe img tag.
			$posted = wp_unslash($_POST['label']);
			if(function_exists('smjp_rsc_cl_is_pair_label_json') && smjp_rsc_cl_is_pair_label_json($posted)){
				$raw = $posted;
			}else{
				$raw = smjp_rsc_sanitize_image_label($posted);
				if($raw === ''){
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in read_event_request().
					$raw = sanitize_textarea_field($posted);
				}
			}
		}
		$label = $this->sanitize_label($raw, $event);
		if(is_wp_error($label)){
			wp_send_json_error($label->get_error_message());
		}
		
		/*
		 * The lock and hidden checks in read_event_request() used this request's cache.
		 * Reload so a lock or hide saved by another request is seen before writing.
		 */
		$fresh = $this->reload_writable_event($event);
		if(is_wp_error($fresh)){
			wp_send_json_error($fresh->get_error_message());
		}
		
		$writer = ('calendar' === $event['store'])
			? event_writer::for_calendar($event['calendar_id'])
			: new event_writer(event_store::global_store());
		
		$split = $this->wants_repeat_split();
		if($split){
			$result = $this->split_repeating_event($fresh, $label, $writer);
			if(is_wp_error($result)){
				wp_send_json_error($result->get_error_message());
			}
			
			wp_send_json_success($result);
		}
		
		$writer->save_field(SMJP_RS_CALENDAR.'_event_label', array($event['key'] => $label), false);
		
		wp_send_json_success(array(
			'label' => $label,
			'html' => $this->render_label_html($label, $event['key'], $event['calendar_id']),
			'inputName' => SMJP_RS_CALENDAR.'_event_label['.$event['key'].']',
		));
	}
	
	private function read_event_request(){
		if(!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'smjp_rsc_ve')){
			return new \WP_Error('nonce', esc_html__('Invalid nonce. Loading the calendar failed. error code E3', 'really-simple-calendar'));
		}
		
		if(!$this->can_save_from_block_editor()){
			return new \WP_Error('cap', esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
		}
		
		$key = isset($_POST['event_key']) ? sanitize_text_field(wp_unslash($_POST['event_key'])) : '';
		if($key === '' || !preg_match('/^\d+$/', $key)){
			return new \WP_Error('key', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
		}
		
		$calendar_id = isset($_POST['calendar_id']) ? absint($_POST['calendar_id']) : 0;
		if($calendar_id){
			if(get_post_type($calendar_id) !== SMJP_RS_CALENDAR || !current_user_can('edit_post', $calendar_id)){
				return new \WP_Error('calendar', esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
			}
		}
		
		$resolved = $this->resolve_event_store($key, $calendar_id);
		if(is_wp_error($resolved)){
			return $resolved;
		}
		
		if(!$this->can_edit_event_store($resolved['store'], $calendar_id)){
			return new \WP_Error('cap', esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
		}
		
		if($this->is_event_locked($resolved['store_object'], $key)){
			return new \WP_Error('lock', esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
		}
		
		if($this->is_event_hidden($resolved['store_object'], $key)){
			return new \WP_Error('hidden', esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
		}
		
		$labels = $resolved['store_object']->get_field(SMJP_RS_CALENDAR.'_event_label');
		$label = (is_array($labels) && isset($labels[$key])) ? (string)$labels[$key] : '';
		
		$resolved['key'] = $key;
		$resolved['calendar_id'] = $calendar_id;
		$resolved['label'] = $label;
		
		return $resolved;
	}
	
	/*
	 * A locked event stays locked in the Visual Editor, including for the user who locked it.
	 */
	private function is_event_locked($store, $key){
		$locks = $store->get_field(SMJP_RS_CALENDAR.'_event_lock');
		
		return is_array($locks) && !empty($locks[$key]);
	}
	
	/*
	 * Event settings store calendar visibility in smjp_rs_calendar_event_visible.
	 * The control is the rsc-col-visible button, not a checkbox.
	 * Value 0 hides the event from the calendar. Unset or any other value shows it.
	 */
	private function is_event_hidden($store, $key){
		$visibles = $store->get_field(SMJP_RS_CALENDAR.'_event_visible');
		
		return is_array($visibles) && isset($visibles[$key]) && (string)$visibles[$key] === '0';
	}
	
	/*
	 * Drop the request cache and refuse the write when the event is gone, locked, or hidden.
	 * reload() clears the store cache only. WordPress can still return the
	 * post meta values loaded earlier in this request, so clear that cache too.
	 * clean_post_cache() returns without clearing meta when the post is already
	 * gone, so delete the post_meta cache by ID first.
	 */
	private function reload_writable_event($event){
		$posts = $event['store_object']->load();
		if(isset($posts['posts'][$event['key']])){
			$post_id = (int)$posts['posts'][$event['key']];
			wp_cache_delete($post_id, 'post_meta');
			clean_post_cache($post_id);
		}
		
		$event['store_object']->reload();
		
		$posts = $event['store_object']->load();
		if(!isset($posts['posts'][$event['key']])){
			return new \WP_Error('missing', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
		}
		
		if($this->is_event_locked($event['store_object'], $event['key'])){
			return new \WP_Error('lock', esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
		}
		
		if($this->is_event_hidden($event['store_object'], $event['key'])){
			return new \WP_Error('hidden', esc_html__('Sorry, you are not allowed to access this page.', 'really-simple-calendar'));
		}
		
		return $event;
	}
	
	private function wants_repeat_split(){
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in read_event_request().
		if(!isset($_POST['split']) || !is_string($_POST['split'])){
			return false;
		}
		
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in read_event_request().
		return '1' === sanitize_text_field(wp_unslash($_POST['split']));
	}
	
	/*
	 * Repeating weekday events, and period events that cover more than one day,
	 * share one display name. Visual Editor can split one occurrence instead.
	 */
	private function is_repeating_event($store, $key){
		$domain = $this->event_domain($store, $key);
		
		if($domain->has_repeat()){
			return true;
		}
		
		if($domain->last === ''){
			return false;
		}
		
		return $domain->date === '' || $domain->last !== $domain->date;
	}
	
	private function event_domain($store, $key){
		$domain = new domain_event();
		$domain->key = $key;
		
		$dates = $store->get_field(SMJP_RS_CALENDAR.'_event_date');
		$lasts = $store->get_field(SMJP_RS_CALENDAR.'_event_last');
		$repeats = $store->get_field(SMJP_RS_CALENDAR.'_event_repeat');
		$excludes = $store->get_field(SMJP_RS_CALENDAR.'_event_exclude');
		
		$domain->date = (is_array($dates) && isset($dates[$key])) ? (string)$dates[$key] : '';
		$domain->last = (is_array($lasts) && isset($lasts[$key])) ? (string)$lasts[$key] : '';
		$domain->repeats = (is_array($repeats) && isset($repeats[$key]) && is_array($repeats[$key])) ? $repeats[$key] : array();
		$domain->excludes = (is_array($excludes) && isset($excludes[$key]) && is_array($excludes[$key])) ? $excludes[$key] : array();
		
		return $domain;
	}
	
	private function requested_occurrence_time(){
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked in read_event_request().
		return isset($_POST['event_time']) ? absint($_POST['event_time']) : 0;
	}
	
	private function occurrence_matches_repeat($store, $key, $time_id){
		$day = wp_date('Y-m-d', $time_id);
		$domain = $this->event_domain($store, $key);
		if(!$domain->occurs_on($day)){
			return false;
		}
		
		if($domain->has_repeat()){
			$weekday = (string) (int) wp_date('w', $time_id);
			foreach($domain->repeats as $repeat_day){
				if((string)$repeat_day === $weekday){
					return true;
				}
			}
			
			return false;
		}
		
		return true;
	}
	
	/*
	 * Only one split of the same event runs at a time, so two requests
	 * cannot split the same day or work from outdated excluded dates.
	 */
	private function split_repeating_event($event, $label, $writer){
		$posts = $event['store_object']->load();
		if(!isset($posts['posts'][$event['key']])){
			return new \WP_Error('missing', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
		}
		
		$lock = SMJP_RSC_.'ve_split_lock_'.(int)$posts['posts'][$event['key']];
		$token = $this->acquire_split_lock($lock);
		if($token === ''){
			return new \WP_Error('busy', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
		}
		
		try{
			$fresh = $this->reload_writable_event($event);
			if(is_wp_error($fresh)){
				return $fresh;
			}
			
			return $this->split_locked_event($fresh, $label, $writer);
		}finally{
			$this->release_split_lock($lock, $token);
		}
	}
	
	private function acquire_split_lock($lock){
		global $wpdb;
		
		$token = time().':'.wp_generate_password(12, false);
		$deadline = microtime(true) + 5;
		
		do{
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- An atomic insert is needed for the lock.
			$inserted = $wpdb->query($wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')",
				$lock,
				$token
			));
			if($inserted){
				return $token;
			}
			
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The lock must be read without the options cache.
			$current = (string)$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $lock));
			if($current !== '' && (int)$current < time() - 60){
				$this->release_split_lock($lock, $current);
				continue;
			}
			
			usleep(100000);
		}while(microtime(true) < $deadline);
		
		return '';
	}
	
	private function release_split_lock($lock, $token){
		global $wpdb;
		
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Only the holder of this token may release the lock.
		$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $lock, $token));
	}
	
	private function split_locked_event($event, $label, $writer){
		if(!$this->is_repeating_event($event['store_object'], $event['key'])){
			return new \WP_Error('repeat', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
		}
		
		$time_id = $this->requested_occurrence_time();
		$day = $time_id ? wp_date('Y-m-d', $time_id) : '';
		if($day === '' || !event_fields::is_date($day) || !$this->occurrence_matches_repeat($event['store_object'], $event['key'], $time_id)){
			return new \WP_Error('date', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
		}
		
		$new_key = $this->new_event_key($event['store_object']);
		$fields = $this->split_event_fields($event['store_object'], $event['key'], $label, $day);
		if(!$writer->create_event($new_key, $fields)){
			return new \WP_Error('create', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
		}
		
		if(!$writer->add_exclude_date($event['key'], $day)){
			$writer->delete_event($new_key);
			
			return new \WP_Error('exclude', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
		}
		
		return array(
			'split' => true,
			'store' => $event['store'],
			'key' => $new_key,
			'label' => $label,
			'html' => $this->render_label_html($label, $new_key, $event['calendar_id']),
			'eventHtml' => $this->render_split_event_html($new_key, $label, $event['calendar_id'], $event['store_object']),
			'inputName' => SMJP_RS_CALENDAR.'_event_label['.$new_key.']',
		);
	}
	
	private function new_event_key($store){
		$posts = $store->load();
		$key = (string) (int) round(microtime(true) * 1000);
		
		while(isset($posts['posts'][$key])){
			$key = (string) ((int) $key + 1);
		}
		
		return $key;
	}
	
	private function split_event_fields($store, $from_key, $label, $day){
		$fields = array(
			SMJP_RS_CALENDAR.'_event_label' => $label,
			SMJP_RS_CALENDAR.'_event_date' => $day,
			SMJP_RS_CALENDAR.'_event_last' => '',
			SMJP_RS_CALENDAR.'_event_repeat' => array(),
			SMJP_RS_CALENDAR.'_event_exclude' => array(),
		);
		
		foreach(array(
			SMJP_RS_CALENDAR.'_event_visible',
			SMJP_RS_CALENDAR.'_event_class',
			SMJP_RS_CALENDAR.'_event_text_color',
			SMJP_RS_CALENDAR.'_event_bg_color',
			SMJP_RS_CALENDAR.'_event_custom_label_selected',
		) as $field){
			$values = $store->get_field($field);
			if(is_array($values) && array_key_exists($from_key, $values)){
				$fields[$field] = $values[$from_key];
			}
		}
		
		return $fields;
	}
	
	private function render_split_event_html($key, $label, $calendar_id, $store){
		$classes = $store->get_field(SMJP_RS_CALENDAR.'_event_class');
		$class = (is_array($classes) && !empty($classes[$key])) ? (string)$classes[$key] : '';
		
		$style = '';
		if($class === ''){
			$text_colors = $store->get_field(SMJP_RS_CALENDAR.'_event_text_color');
			$bg_colors = $store->get_field(SMJP_RS_CALENDAR.'_event_bg_color');
			$text_color = (is_array($text_colors) && !empty($text_colors[$key])) ? sanitize_hex_color($text_colors[$key]) : '';
			$bg_color = (is_array($bg_colors) && !empty($bg_colors[$key])) ? sanitize_hex_color($bg_colors[$key]) : '';
			$styles = array();
			if($text_color){
				$styles[] = 'color:'.$text_color;
			}
			if($bg_color){
				$styles[] = 'background-color:'.$bg_color;
			}
			if($styles){
				$style = implode(';', $styles).';';
			}
		}
		
		$html = $this->render_label_html($label, $key, $calendar_id);
		$title = smjp_rsc_get_event_label_title($label, $key);
		$attrs = ' data-rsc-ve-key="'.esc_attr($key).'" data-rsc-ve-calendar="'.esc_attr((string)$calendar_id).'"';
		
		ob_start();
		?>
		<span class="rsc-calendar-event-wrapper rsc-calendar-event-<?php echo esc_attr($key); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes are escaped above. ?>><span class="rsc-calendar-event <?php echo esc_attr($class); ?>" title="<?php echo esc_attr($title); ?>"<?php echo $style !== '' ? ' style="'.esc_attr($style).'"' : ''; ?>><span class="rsc-calendar-event-title"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_label_html() returns sanitized markup. ?></span><span class="rsc-triangle"></span></span></span>
		<?php
		return ob_get_clean();
	}
	
	private function resolve_event_store($key, $calendar_id){
		if($calendar_id){
			$calendar_store = event_store::calendar_store($calendar_id);
			$calendar_posts = $calendar_store->load();
			if(isset($calendar_posts['posts'][$key])){
				return array(
					'store' => 'calendar',
					'store_object' => $calendar_store,
				);
			}
		}
		
		$global_store = event_store::global_store();
		$global_posts = $global_store->load();
		if(isset($global_posts['posts'][$key])){
			return array(
				'store' => 'global',
				'store_object' => $global_store,
			);
		}
		
		return new \WP_Error('missing', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
	}
	
	/*
	 * VE edit only opens the editor. Saving or reading a label also needs
	 * the capability of the store that actually holds the event.
	 */
	private function can_edit_event_store($store, $calendar_id){
		if('calendar' === $store){
			if(!defined('SMJP_RSC_MC') || !smjp_rsc_current_user_can('edit', 'mc')){
				return false;
			}
			
			return $calendar_id && current_user_can('edit_post', $calendar_id);
		}
		
		return smjp_rsc_current_user_can('edit');
	}
	
	private function sanitize_label($raw, $event){
		$custom = $this->get_custom_label_field($event);
		if($custom){
			return $custom['field']->sanitize_ve_label($raw, $custom['choice']);
		}
		
		$image_label = smjp_rsc_sanitize_image_label($raw);
		if($image_label !== ''){
			return $image_label;
		}
		
		$label = sanitize_text_field(is_string($raw) ? $raw : '');
		if(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::is_blank_label($label)){
			return new \WP_Error('empty', esc_html(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message('empty_label')));
		}
		
		return $label;
	}
	
	private function render_editor($event){
		$custom = $this->get_custom_label_field($event);
		if($custom){
			$input = $custom['field']->get_ve_field($event['key'], $event['label'], $custom['choice']);
		}else{
			$label = $event['label'];
			$selected = $event['store_object']->get_field(SMJP_RS_CALENDAR.'_event_custom_label_selected');
			$cl_id = (is_array($selected) && isset($selected[$event['key']])) ? (string)$selected[$event['key']] : '';
			if($cl_id !== '' && $cl_id !== 'simple' && in_array(smjp_rsc_custom_label_type($cl_id), array('', 'image'), true)){
				$image_label = smjp_rsc_attachment_image_label($label);
				if($image_label !== ''){
					$label = $image_label;
				}
			}
			$input = '<input type="text" class="rsc-ve-input" value="'.esc_attr($label).'">';
		}
		
		$repeating = $this->is_repeating_event($event['store_object'], $event['key']);
		
		ob_start();
		?>
		<span class="rsc-ve-editor wp-core-ui"<?php echo $repeating ? ' data-rsc-ve-repeating="1"' : ''; ?>>
			<?php echo $input; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Field methods return escaped editor markup. ?>
			<button type="button" class="button button-primary rsc-ve-save"><?php esc_html_e('Save', 'really-simple-calendar'); ?></button>
			<?php if($repeating): ?>
			<span class="rsc-ve-repeat-confirm" hidden>
				<span class="rsc-ve-repeat-confirm-text"><?php esc_html_e('Where should this change be applied?', 'really-simple-calendar'); ?></span>
				<button type="button" class="button button-primary rsc-ve-split"><?php esc_html_e('This event only', 'really-simple-calendar'); ?></button>
				<button type="button" class="button rsc-ve-save-all"><?php esc_html_e('All events', 'really-simple-calendar'); ?></button>
			</span>
			<?php endif; ?>
			<span class="rsc-ve-status" aria-live="polite"></span>
		</span>
		<?php
		return ob_get_clean();
	}
	
	/*
	 * Custom Label field for this event, or null when the plain label is used.
	 */
	private function get_custom_label_field($event){
		if(!defined('SMJP_RSC_CL_DIR') || !function_exists('smjp_rsc_cl_is_allowed_field_type')){
			return null;
		}
		
		/*
		 * Field classes load on this hook. Reuse the registered instance:
		 * the image field adds its render filters in the constructor.
		 */
		do_action('smjp_rsc_before_get_calendar', array());
		
		$custom = null;
		$selected = $event['store_object']->get_field(SMJP_RS_CALENDAR.'_event_custom_label_selected');
		$cl_id = (is_array($selected) && isset($selected[$event['key']])) ? (string)$selected[$event['key']] : '';
		
		if($cl_id !== '' && $cl_id !== 'simple'){
			$types = get_option(SMJP_RS_CALENDAR.'_custom_label_type');
			$cl_type = (is_array($types) && isset($types[$cl_id])) ? (string)$types[$cl_id] : '';
			if($cl_type !== '' && smjp_rsc_cl_is_allowed_field_type($cl_type)){
				$field = $this->loaded_custom_label_field($cl_type);
				if($field){
					$choices = get_option(SMJP_RS_CALENDAR.'_custom_label_choices');
					$choice = (is_array($choices) && isset($choices[$cl_id])) ? (string)$choices[$cl_id] : '';
					if($cl_type === 'pair' && function_exists('smjp_rsc_cl_pair_config')){
						$choice = wp_json_encode(smjp_rsc_cl_pair_config($cl_id));
					}
					$custom = array(
						'field' => $field,
						'choice' => $choice,
					);
				}
			}
		}
		
		do_action('smjp_rsc_after_get_calendar', array());
		
		return $custom;
	}
	
	private function loaded_custom_label_field($cl_type){
		global $smjp_rsc_cl;
		if(!isset($smjp_rsc_cl) || !is_array($smjp_rsc_cl->field_types)){
			return null;
		}
		
		foreach($smjp_rsc_cl->field_types as $field){
			if(is_object($field) && method_exists($field, 'get_type') && $field->get_type() === $cl_type){
				return $field;
			}
		}
		
		return null;
	}
	
	private function render_label_html($label, $key, $calendar_id){
		$args = array();
		if($calendar_id){
			$args['id'] = (int)$calendar_id;
		}
		
		/*
		 * Custom Label loads its field renderers while a calendar is built.
		 * Ajax save does not build a calendar, so the image filter would
		 * otherwise leave the attachment ID as the display name.
		 */
		do_action('smjp_rsc_before_get_calendar', $args);
		
		$previous = null;
		$switched = false;
		if($calendar_id){
			global $post;
			$current_id = (isset($post) && $post instanceof \WP_Post) ? (int)$post->ID : 0;
			if($current_id !== (int)$calendar_id){
				$previous = isset($post) ? $post : null;
				$calendar = get_post($calendar_id);
				if($calendar && $calendar->post_type === SMJP_RS_CALENDAR){
					$post = $calendar;
					setup_postdata($post);
					$switched = true;
				}
			}
		}
		
		$value = nl2br($label);
		$value = apply_filters('smjp_rsc_render_event_label', $value, $key);
		$image_html = smjp_rsc_image_label_html_if_unresolved($value, $label, $key);
		if($image_html !== ''){
			$value = $image_html;
		}else{
			$time_text = smjp_rsc_time_label_text_if_unresolved($value, $label);
			if($time_text !== ''){
				$value = $time_text;
			}else{
				$pair_html = smjp_rsc_pair_label_html_if_unresolved($value, $label, $key);
				if($pair_html !== ''){
					$value = $pair_html;
				}
			}
		}
		
		$allowed = wp_kses_allowed_html('post');
		$allowed['img'] = array(
			'src' => true,
			'alt' => true,
			'title' => true,
			'id' => true,
			'class' => true,
		);
		$html = wp_kses($value, $allowed);
		
		if($switched){
			global $post;
			$post = $previous;
			if($post instanceof \WP_Post){
				setup_postdata($post);
			}else{
				wp_reset_postdata();
			}
		}
		
		do_action('smjp_rsc_after_get_calendar', $args);
		
		return $html;
	}
}

endif;
