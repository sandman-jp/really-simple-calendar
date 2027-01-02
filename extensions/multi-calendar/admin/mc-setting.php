<?php
namespace sandmanjp\ReallySimpleCalendar\multi_calendar\Admin;
use sandmanjp\ReallySimpleCalendar as smjp_rsc;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\multi_calendar\Admin\mc_setting')):
	
class mc_setting extends smjp_rsc\Admin\setting{
	
	private $_is_rsc_post = false;
	private $_publish_relocated = false;
	
	private $_panels = array();
	private $_panel_classes;
	
	private $_settings = array();
	private $_post_data = array();
	private $_label_error = '';
	
	public $panel = null;
	
	public $is_style_lock = false;
	
	function __construct(){
		
		if(!is_admin()){
			return ;
		}
		$this->_panel_classes = SMJP_RSC()->get_panels();
		
		
		add_action('current_screen', array($this, 'init'));
		add_action('add_meta_boxes', array($this, 'remove_side_publish_box'), 10, 1);
		add_action('edit_form_after_title', array($this, 'render_publish_box'));
		add_action('edit_form_after_editor', array($this, 'settings'));
		add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'), 11);
		add_action('admin_footer', array($this, 'in_footer_scripts'), 20);
		
		add_action('save_post', array($this, 'save_calendar'), 10, 3);
		
		add_filter('smjp_rsc_get_panel_fields', array($this, 'add_view_common_events_field'));
		add_filter('smjp_rsc_option_fields', array($this, 'add_view_common_events_field'));
	}
	
	/*
	 * The Publish box sits in the side column and overlaps the calendar preview.
	 * Remove it there so the same box can be printed under the title.
	 */
	function remove_side_publish_box($post_type){
		if($post_type != SMJP_RS_CALENDAR){
			return;
		}
		
		remove_meta_box('submitdiv', SMJP_RS_CALENDAR, 'side');
		$this->_publish_relocated = true;
	}
	
	function render_publish_box($post){
		if(!$this->_publish_relocated || !$post || $post->post_type != SMJP_RS_CALENDAR){
			return;
		}
		
		if(!function_exists('post_submit_meta_box')){
			require_once ABSPATH.'wp-admin/includes/meta-boxes.php';
		}
		?>
		<div id="submitdiv" class="postbox">
			<div class="postbox-header">
				<h2 class="hndle"><?php echo esc_html__('Publish', 'really-simple-calendar'); ?></h2>
			</div>
			<div class="inside">
				<?php post_submit_meta_box($post); ?>
			</div>
		</div>
		<?php
	}
	
	function init(){
		$screen = get_current_screen();
		
		if($screen->id != SMJP_RS_CALENDAR || $screen->base != 'post'){
			return;
		}
		$this->_is_rsc_post = true;
		
		//get manage panels
		$this->_panel_classes = apply_filters('smjp_rsc_get_multi_post_panel', $this->_panel_classes);
		
		//switch setting class
		add_filter('smjp_rsc_get_admin_setting', array($this, 'get_setting'));
		add_filter('smjp_rsc_is_disabled', array($this, 'is_disabled'), 10, 2);
		add_action('smjp_rsc_before_event_search_actions', array($this, 'event_search_actions'));
		add_filter('smjp_rsc_locked_fields', array($this, 'locked_fields'));
		add_action('smjp_rsc_get_default_shortcode', array($this, 'get_default_shortcode'));
		add_action('post_submitbox_minor_actions', array($this, 'add_published_save_draft_button'));
	
		//style
		add_filter('smjp_rsc_get_panel_fields', array($this, 'add_post_style_field'));
		add_filter('smjp_rsc_option_fields', array($this, 'add_post_style_field'));
		add_filter('smjp_rsc_before_style_text', array($this, 'locking_main_style_text'));
		add_action('smjp_rsc_before_style_textarea', array($this, 'echo_main_style_label'));
		add_action('smjp_rsc_after_style_text', array($this, 'append_style_text'));
		
		add_action('smjp_rsc_after_view_settings_fields', array($this, 'echo_view_common_events_field'));
	}
	
	function admin_enqueue_scripts(){
		
		if(!$this->_is_rsc_post){
			return;
		}
		wp_enqueue_style('rsc-mc-admin', SMJP_RSC_MC_URL.'/assets/rsc-mc.css', array(SMJP_RSC_.'admin'), SMJP_RSC_VERSION);
		wp_enqueue_script(
			'rsc-mc-admin',
			SMJP_RSC_MC_URL.'/assets/rsc-mc.js',
			array('jquery', SMJP_RSC_.'admin', SMJP_RSC_.'admin-event'),
			SMJP_RSC_VERSION,
			array(
				'strategy' => 'defer',
				'in_footer' => true,
			)
		);
	}
	
	function in_footer_scripts(){
		if(!$this->_is_rsc_post){
			return;
		}
		//先に出力
		wp_print_footer_scripts();
		
		$output = 'SMJP_RSC.SMJP_RSC_GET_CALENDAR_BY_SHORTCODE = "smjp_rsc_mc_get_calendar_by_shortcode"';
		wp_print_inline_script_tag( $output, array(
			'id' => 'smjp_rsc_mc_shortcode_ajax', 
		));
		
	
	}
	
	function get_setting($setting){
		return $this;
	}
	
	function is_disabled($is_disabled, $name){
		
		if($is_disabled){
			return $is_disabled;
		}
		
		if(strpos($name, SMJP_RS_CALENDAR.'_event_lock') !== false && $name != SMJP_RS_CALENDAR.'_event_lock[x]'){
			preg_match("/.+?\[(\d+)\]/", $name, $m);
			$defaults = get_option(SMJP_RS_CALENDAR.'_event_number');
			return isset($defaults[$m[1]]);
		}
		
		//get lock signup_nonce_fields()
		$panels = SMJP_RSC_ADMIN()->get_panels();
		$lock_fields = array();
		
		foreach($panels as $panel){
			$lock_fields = array_merge($lock_fields, $panel->get_lock_fields());
		}
		
		if(in_array($name, $lock_fields)){
			$is_disabled = get_option($name);
		}
		
		
		return $is_disabled;
	}
	
	function settings($post){
		if(get_post_type() != SMJP_RS_CALENDAR){
			return;
		}
		$panels = apply_filters('smjp_rsc_get_setting_panels', $this->_panel_classes);
		foreach($panels as $panel){
			$this->add_setting_panel($panel);
		}
		
		?>
		<?php wp_nonce_field(SMJP_RSC_MC, SMJP_RSC_.'save_settings_nonce'); ?>
		<?php wp_nonce_field(SMJP_RSC_.'multi', SMJP_RSC_.'preview_settings_nonce', false); ?>
		<input type="hidden" id="<?php echo esc_attr(SMJP_RSC_); ?>setting" name="<?php echo esc_attr(SMJP_RSC_); ?>setting" value="multi">
		
		<div class="wrap">
		
		<div class="rsc-general-setting">
		
		<?php
		$options = array();
		// $panel = null;
		$panel_name = 'view';
		
		//get panels
		if(empty($this->panels)){
			echo '<section><div class="error"><p>Can\'t to find any panels.</p></div></section>';
			exit;
		}
		?>
		
		<?php 
		if(smjp_rsc_current_user_can('manage', 'mc')):
			include_once SMJP_RSC_MC_DIR.'/admin/part-settings.php';
		?>
		<p class="submit"><button class="button rsc-reload-button"><?php esc_html_e('Reload preview', 'really-simple-calendar'); ?></button></p>
		
		<?php endif; ?>
		
		<?php
		$this->panel = $this->get_panel($panel_name);
		?>
		
		<!-- shortcode -->
		<?php 
		if(smjp_rsc_current_user_can('edit', 'mc')){
			include_once SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/shortcode.php'; 
		}
		?>
		
		<?php 
		if($this->panel->use_preview){
			add_meta_box('smjp_rsc_mc_preview', esc_html__('Preview', 'really-simple-calendar'), array($this, 'add_preview'), null, 'normal');
		}; ?>
		
		</div>
		</div>
		<?php
	}
	
	function add_preview(){
	?>
		
	<!-- preview -->
	<div class="rsc-preview">
		<div id="rsc-calendar-message"></div>
		<section id="rsc-calendar-wrap">
			<?php smjp_rsc_get_calendar(); ?>
		</section>
	</div>
	<?php 
	}
	
	/*
	 * Published calendars hide the status editor, so keep a Save Draft button
	 * that WordPress omits once the calendar is published.
	 */
	function add_published_save_draft_button($post){
		if(!$post || SMJP_RS_CALENDAR !== $post->post_type){
			return;
		}
		
		if(!in_array($post->post_status, array('publish', 'future', 'private'), true)){
			return;
		}
		?>
		<div class="smjp-rsc-mc-save-draft">
			<input type="submit" name="saveasdraft" id="save-post" value="<?php echo esc_attr__('Save Draft', 'really-simple-calendar'); ?>" class="button" />
			<span class="spinner"></span>
		</div>
		<?php
	}
	
	function event_search_actions(){
		?>
		<label><input id="rsc-hide-general-events" type="checkbox" checked="checked"> <?php esc_html_e('Hide general events.', 'really-simple-calendar'); ?></label>
		<?php
	}
	
	function locked_fields($locked){
		
		$calendar_id = get_the_ID();
		
		if($calendar_id && is_array($locked)){
			foreach($locked as $k=>$v){
				if(empty($v)){
					$locked[$k] = smjp_rsc_get_post_option($calendar_id, $k);
				}
			}
		}
		
		return $locked;
	}
	
	function get_default_shortcode($val){
		
		return '[rsc id="'.get_the_ID().'"]';
	}
	
	function save_calendar($post_id, $post_obj, $is_update){
		global $post;
		
		if($post_obj->post_type != SMJP_RS_CALENDAR){
			//don't touch the global $post for other post types (e.g. event posts).
			return;
		}
		
		if((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)){
			return;
		}
		
		$previous_post = !empty($post) ? $post : null;
		
		$post = $post_obj;
		setup_postdata($post);
		
		if(smjp_rsc_current_user_can('manage', 'mc') && $post->post_type == SMJP_RS_CALENDAR){
			
			
			$post_settings = false;
			//$post_id = get_the_ID();
			//save settings
			if($post_id){
				$post_content = json_decode($post->post_content, true);
				
				if(!empty($post_content) && is_array($post_content) && isset($post_content['data']) && is_array($post_content['data'])){
					
					$this->_post_data = array();
					$post_settings = $post_content['data'];
					$settings = $this->get_settings();
					
					foreach($post_settings as $ps){
						if(!is_array($ps) || empty($ps['name']) || !is_string($ps['name'])){
							continue;
						}
						
						$key = $ps['name'];
						$val = isset($ps['value']) ? $ps['value'] : '';
						if(!is_scalar($val)){
							continue;
						}
						
						if(preg_match('/^('.SMJP_RS_CALENDAR.'_event_.+)?\[(\d+)\](?:\[(?:pair_first|pair_second|time_start|time_end)\])*(\[\])?$/', $key, $m)){
							//イベントの場合
							$k = $m[1];
							$val = smjp_rsc_sanitize_value($k, $val);
							smjp_rsc_store_posted_event_value($this->_post_data, $k, $m[2], $key, $val, isset($m[3]));
						}else{
							//イベント以外
							$this->_post_data[$key] = smjp_rsc_sanitize_value($key, $val);
						}
						
					}
					
					$common_key = SMJP_RS_CALENDAR.'_view_common_events';
					$common_lock = SMJP_RS_CALENDAR.'_view_common_events_lock';
					$common_locked = get_option($common_lock);
					if($common_locked){
						unset($this->_post_data[$common_key]);
					}else if(isset($this->_post_data[$common_key])){
						$this->_post_data[$common_key] = smjp_rsc_sanitize_view_common_events($this->_post_data[$common_key]);
					}
					// 項目が送られていないときは今の値を残す。未設定は表示。
					
					$number_field = SMJP_RS_CALENDAR.'_event_number';
					$has_event_list = smjp_rsc_take_list_submitted($this->_post_data, 'event', $number_field);
					if(!$has_event_list){
						// Without the event list (for example, a removed event panel), saved events stay.
						$this->_post_data = smjp_rsc_without_event_fields($this->_post_data);
					}else if(!isset($this->_post_data[$number_field]) || !is_array($this->_post_data[$number_field])){
						// Deleting every event row posts no event_number fields.
						$this->_post_data[$number_field] = array();
					}
					
					$valid = smjp_rsc\Application\SaveEvents::validate_labels($this->_post_data, $post_id);
					if(is_wp_error($valid)){
						$this->_label_error = $valid->get_error_code();
						add_filter('redirect_post_location', array($this, 'append_label_error'));
					}else{
						$this->_post_data = $has_event_list ? $valid : smjp_rsc_without_event_fields($valid);
						
						// The panel fields are not loaded while saving. The event panel needs
						// the saved events to put locked rows back.
						$saved_events = smjp_rsc\Persistence\Event\event_store::calendar_store($post_id)->load();
						$settings = array_merge($settings, $saved_events['fields']);
						$panels = SMJP_RSC_ADMIN()->get_panels();
						foreach($panels as $p){
							$p->save($settings, $this->_post_data);
						}
					}
				}
				
			}
			
		}
		
		$this->store_rendered_calendar_html($post_id);
		
		$post = $previous_post;
		if($previous_post instanceof \WP_Post){
			setup_postdata($previous_post);
		}
	}
	
	/*
	 * Carry a rejected display name to the edit screen after the post is saved.
	 */
	function append_label_error($location){
		return add_query_arg('rsc_saved', $this->_label_error, $location);
	}
	
	/*
	 * After settings are saved, keep the public calendar HTML in post_content.
	 * The edit form still posts the settings JSON in post_content; that JSON is read above.
	 * save_post is removed for this update so writing the HTML does not save again.
	 */
	function store_rendered_calendar_html($post_id){
		$post_id = (int)$post_id;
		$calendar = get_post($post_id);
		
		if(!$calendar || $calendar->post_type != SMJP_RS_CALENDAR){
			return;
		}
		
		if(in_array($calendar->post_status, array('trash', 'auto-draft'), true)){
			return;
		}
		
		\sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store::calendar_store($post_id)->reload();
		\sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store::global_store()->reload();
		
		$html = SMJP_RSC()->get_calendar(array('id' => $post_id));
		if(!is_string($html) || $html === ''){
			return;
		}
		
		remove_action('save_post', array($this, 'save_calendar'), 10);
		wp_update_post(
			wp_slash(
				array(
					'ID' => $post_id,
					'post_content' => $html,
				)
			)
		);
		add_action('save_post', array($this, 'save_calendar'), 10, 3);
		clean_post_cache($post_id);
	}
	
	function add_post_style_field($fields){
		$fields = array_diff($fields, array(SMJP_RS_CALENDAR.'_style'));
		$fields[] = SMJP_RS_CALENDAR.'_style_post';
		return $fields;
	}
	
	/*
	 * The common-events show/hide radios belong to View Settings on a calendar post.
	 */
	function add_view_common_events_field($fields){
		if(in_array(SMJP_RS_CALENDAR.'_align', $fields, true) && !in_array(SMJP_RS_CALENDAR.'_view_common_events', $fields, true)){
			$fields[] = SMJP_RS_CALENDAR.'_view_common_events';
		}
		
		return $fields;
	}
	
	function echo_view_common_events_field($settings){
		$calendar_view_common_events = isset($settings[SMJP_RS_CALENDAR.'_view_common_events'])
			? $settings[SMJP_RS_CALENDAR.'_view_common_events']
			: '';
		$show_common_events = smjp_rsc_view_common_events_enabled($calendar_view_common_events);
		$is_locked_view_common_events = !empty($settings[SMJP_RS_CALENDAR.'_view_common_events_lock']);
		$view_common_events_value = $show_common_events ? '1' : '0';
		?>
		<tr>
			<th scope="row">
				<?php smjp_rsc_param_lock(SMJP_RS_CALENDAR.'_view_common_events_lock', $is_locked_view_common_events); ?>
				
				<label for="calendar-view-common-events"><?php esc_html_e('Show common events', 'really-simple-calendar'); ?></label>
			</th>
			<td>
				<fieldset>
					<?php if($is_locked_view_common_events): ?>
					<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_view_common_events" value="<?php echo esc_attr($view_common_events_value); ?>" <?php disabled($is_locked_view_common_events); ?>>
					<?php endif; ?>
					<p>
						<label>
							<input type="radio" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_view_common_events" id="calendar-view-common-events" value="1" <?php checked($show_common_events); ?> <?php disabled($is_locked_view_common_events); ?>> <?php esc_html_e('Show', 'really-simple-calendar'); ?>
						</label>
					</p>
					<p>
						<label>
							<input type="radio" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_view_common_events" id="calendar-view-common-events-hide" value="0" <?php checked($show_common_events, false); ?> <?php disabled($is_locked_view_common_events); ?>> <?php esc_html_e('Hide', 'really-simple-calendar'); ?>
						</label>
					</p>
				</fieldset>
			</td>
		</tr>
		<?php
	}
	
	function locking_main_style_text($is_locked_style){
		$this->is_style_lock = $is_locked_style;
		return 1;
	}
	function echo_main_style_label(){
		?>
		<label class="rsc-calendar-style-caption" for="rsc-calendar-style"><?php esc_html_e('General Settings', 'really-simple-calendar'); ?></label>
		<?php
	}
	function append_style_text($settings){
		$lock_mode = 0;
		$is_locked_style = $this->is_style_lock;
		include SMJP_RSC_MC_DIR.'/admin/part-style.php';
	}
}

endif;