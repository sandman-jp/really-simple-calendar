<?php
namespace sandmanjp\ReallySimpleCalendar\Admin\Panel;

use sandmanjp\ReallySimpleCalendar\Domain\event as domain_event;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Admin\Panel\event')):
	
class event extends panel{
	
	public $name = 'event';
	
	public $fields = array(
		SMJP_RS_CALENDAR.'_event_number',
		SMJP_RS_CALENDAR.'_event_visible',
		SMJP_RS_CALENDAR.'_event_label',
		SMJP_RS_CALENDAR.'_event_repeat',
		SMJP_RS_CALENDAR.'_event_date',
		SMJP_RS_CALENDAR.'_event_last',
		SMJP_RS_CALENDAR.'_event_exclude',
		SMJP_RS_CALENDAR.'_event_class',
		SMJP_RS_CALENDAR.'_event_text_color',
		SMJP_RS_CALENDAR.'_event_bg_color',
	);
	
	public $lock_fields = array(
		SMJP_RS_CALENDAR.'_event_lock',
	);
	
	
	function get_label(){
		return esc_html__('Event Settings', 'really-simple-calendar');
	}
	
	/*
	 * Default search_from: the first day of the current month.
	 */
	static function default_search_from(){
		return wp_date('Y-m-01');
	}
	
	static function sanitize_search_date($date){
		$date = is_string($date) ? sanitize_text_field($date) : '';
		if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)){
			return '';
		}
		$parts = explode('-', $date);
		if(!checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])){
			return '';
		}
		return $date;
	}
	
	static function sanitize_search_order($order){
		$order = is_string($order) ? sanitize_text_field($order) : '';
		return in_array($order, array('asc', 'desc'), true) ? $order : '';
	}
	
	/*
	 * Build visibility map (event key => 1 visible / 0 hidden stash), ordered for display.
	 */
	function get_filtered_num($settings, $search_from, $search_to, $search_order){
		
		$num = !empty($settings[SMJP_RS_CALENDAR.'_event_number']) && is_array($settings[SMJP_RS_CALENDAR.'_event_number'])
			? $settings[SMJP_RS_CALENDAR.'_event_number']
			: array();
		$dates = !empty($settings[SMJP_RS_CALENDAR.'_event_date']) && is_array($settings[SMJP_RS_CALENDAR.'_event_date'])
			? $settings[SMJP_RS_CALENDAR.'_event_date']
			: array();
		$lasts = !empty($settings[SMJP_RS_CALENDAR.'_event_last']) && is_array($settings[SMJP_RS_CALENDAR.'_event_last'])
			? $settings[SMJP_RS_CALENDAR.'_event_last']
			: array();
		$repeats = !empty($settings[SMJP_RS_CALENDAR.'_event_repeat']) && is_array($settings[SMJP_RS_CALENDAR.'_event_repeat'])
			? $settings[SMJP_RS_CALENDAR.'_event_repeat']
			: array();
		
		$keys = array_keys($num);
		$visible = array();
		$hidden = array();
		
		foreach($keys as $k){
			$domain = new domain_event();
			$domain->key = $k;
			$domain->date = isset($dates[$k]) ? (string)$dates[$k] : '';
			$domain->last = isset($lasts[$k]) ? (string)$lasts[$k] : '';
			$domain->repeats = isset($repeats[$k]) && is_array($repeats[$k]) ? $repeats[$k] : array();
			
			if($domain->overlaps_period($search_from, $search_to)){
				$visible[] = $k;
			}else{
				$hidden[] = $k;
			}
		}
		
		if($search_order === 'asc' || $search_order === 'desc'){
			usort($visible, function($a, $b) use ($dates, $search_order){
				$da = isset($dates[$a]) ? (string)$dates[$a] : '';
				$db = isset($dates[$b]) ? (string)$dates[$b] : '';
				if($da === $db){
					return 0;
				}
				if($search_order === 'asc'){
					return $da < $db ? -1 : 1;
				}
				return $da > $db ? -1 : 1;
			});
		}
		
		$filtered = array();
		foreach(array_merge($visible, $hidden) as $k){
			$filtered[$k] = in_array($k, $visible, true) ? 1 : 0;
		}
		
		return $filtered;
	}
	
	/*
	 * HTML of the event rows (visible + hidden stash).
	 * @return array{html:string,excludes:array,images:array,times:array}
	 */
	function render_event_rows($settings, $search_from, $search_to, $search_order){
		
		$now = time();
		$default_zero = array($now => '0');
		$default_empty = array($now => '');
		
		$is_event_locked = !empty($settings[SMJP_RS_CALENDAR.'_'.$this->name.'_lock']) ? $settings[SMJP_RS_CALENDAR.'_'.$this->name.'_lock'] : $default_zero;
		$labels = !empty($settings[SMJP_RS_CALENDAR.'_event_label']) ? $settings[SMJP_RS_CALENDAR.'_event_label'] : $default_empty;
		$visibles = !empty($settings[SMJP_RS_CALENDAR.'_event_visible']) && is_array($settings[SMJP_RS_CALENDAR.'_event_visible'])
			? $settings[SMJP_RS_CALENDAR.'_event_visible']
			: array();
		$classes = !empty($settings[SMJP_RS_CALENDAR.'_event_class']) ? $settings[SMJP_RS_CALENDAR.'_event_class'] : $default_empty;
		$dates = !empty($settings[SMJP_RS_CALENDAR.'_event_date']) ? $settings[SMJP_RS_CALENDAR.'_event_date'] : $default_empty;
		$lasts = !empty($settings[SMJP_RS_CALENDAR.'_event_last']) ? $settings[SMJP_RS_CALENDAR.'_event_last'] : $default_empty;
		$repeats = !empty($settings[SMJP_RS_CALENDAR.'_event_repeat']) ? $settings[SMJP_RS_CALENDAR.'_event_repeat'] : array($now => array());
		$excludes = !empty($settings[SMJP_RS_CALENDAR.'_event_exclude']) ? $settings[SMJP_RS_CALENDAR.'_event_exclude'] : array($now => array());
		$text_colors = !empty($settings[SMJP_RS_CALENDAR.'_event_text_color']) ? $settings[SMJP_RS_CALENDAR.'_event_text_color'] : array($now => '#ffffff');
		$bg_colors = !empty($settings[SMJP_RS_CALENDAR.'_event_bg_color']) ? $settings[SMJP_RS_CALENDAR.'_event_bg_color'] : array($now => '#999999');
		
		$num = $this->get_filtered_num($settings, $search_from, $search_to, $search_order);
		$is_placeholder = false;
		if(empty($num)){
			// placeholder row when there is no event yet.
			$num = array($now => 1);
			$is_placeholder = true;
		}
		
		$exclude_map = array();
		$hidden_images = array();
		$hidden_times = array();
		$customs = defined('SMJP_RSC_CL_DIR') ? smjp_rsc_event_custom_label_selected() : array();
		$customs = is_array($customs) ? $customs : array();
		ob_start();
		$i = 0;
		foreach($num as $n=>$v){
			if(empty($v) && isset($customs[$n])){
				$hidden_type = smjp_rsc_custom_label_type((string)$customs[$n]);
				if($hidden_type === 'image'){
					$hidden_images[] = (string)$n;
				}elseif($hidden_type === 'time'){
					$hidden_times[] = (string)$n;
				}
			}
			if(!empty($v) && !empty($excludes[$n]) && is_array($excludes[$n])){
				$exclude_map[(string)$n] = array_values($excludes[$n]);
			}
			include SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/event.php';
			$i++;
		}
		
		return array(
			'html' => ob_get_clean(),
			'excludes' => $exclude_map,
			'images' => $hidden_images,
			'times' => $hidden_times,
		);
	}
	
	/*
	 * Pair child types, keyed by custom label id. Used to read a hidden pair row.
	 *
	 * @return array
	 */
	function pair_label_types(){
		$map = array();
		if(!defined('SMJP_RSC_CL_DIR') || !function_exists('smjp_rsc_cl_pair_config')){
			return $map;
		}
		
		$types = get_option(SMJP_RS_CALENDAR.'_custom_label_type');
		if(!is_array($types)){
			return $map;
		}
		
		foreach($types as $cl_id=>$type){
			if((string)$type !== 'pair'){
				continue;
			}
			$map[(string)$cl_id] = $this->pair_type_tree(smjp_rsc_cl_pair_config((string)$cl_id));
		}
		
		return $map;
	}
	
	/*
	 * Child types of one pair definition, without choices.
	 *
	 * @return array{first:array,second:array}
	 */
	function pair_type_tree($config){
		$config = is_array($config) ? $config : array();
		$tree = array();
		
		foreach(array('first', 'second') as $side){
			$child = isset($config[$side]) && is_array($config[$side]) ? $config[$side] : array();
			$type = isset($child['type']) ? (string)$child['type'] : 'textfield';
			$node = array('type' => $type);
			if($type === 'pair'){
				$nested = $this->pair_type_tree($child);
				$node['first'] = $nested['first'];
				$node['second'] = $nested['second'];
			}
			$tree[$side] = $node;
		}
		
		return $tree;
	}
	
	function update($key, $post_data){
		
		if(is_array($post_data)){
			
			if(!isset($this->settings[$key]) || !is_array($this->settings[$key])){
				$this->settings[$key] = array();
			}
			
			//for array like events.
			foreach($this->locked as $k=>$v){
				
				if(!empty($v)){
					foreach($v as $kk=>$vv){
						//if locked.
						if($vv && isset($this->settings[$key][$kk])){
							//変更しない
							$post_data[$kk] = $this->settings[$key][$kk];
						}
					}
				}
				
			};
			
			foreach($post_data as $k=>$v){
				$this->settings[$key][$k] = $v; 
			}
			
			foreach($this->settings[$key] as $k=>$v){
				
				if(!isset($post_data[$k])){
					unset($this->settings[$key][$k]);
				}
			}
			//save array
			$this->updated[$key] = smjp_rsc_update_option($key, $this->settings[$key]);
			$lock_key = SMJP_RS_CALENDAR.'_'.$this->name.'_lock';
			$this->updated[$lock_key] = smjp_rsc_update_option($lock_key, isset($this->settings[$lock_key]) ? $this->settings[$lock_key] : array());
			
		}else{
			//for single value.
			if(!isset($this->locked[$key.'_lock']) || (isset($this->locked[$key.'_lock']) && !$this->locked[$key.'_lock'])){
				$this->settings[$key] = $post_data;
				$this->updated[$key] = smjp_rsc_update_option($key, $post_data);
			}
			
		}
		
		return $this->settings;
	}
	
	private function _get_list_navi($search_from, $search_to, $search_order){
		ob_start();
		?>
		<div class="tablenav top rsc-event-search">
			<div class="alignright actions">
				<?php do_action('smjp_rsc_before_event_search_actions'); ?>
				
				<label for="rsc-search-from"><?php esc_html_e('Period', 'really-simple-calendar'); ?> : </label>
				<input type="date" id="rsc-search-from" name="search_from" value="<?php echo esc_attr($search_from); ?>">
				
				<span>~</span>
				
				<input type="date" id="rsc-search-to" name="search_to" value="<?php echo esc_attr($search_to); ?>">
				<label for="rsc-search-order"><?php esc_html_e('Order', 'really-simple-calendar'); ?> : </label>
				
				<select id="rsc-search-order" name="search_order">
					<option value="" <?php selected($search_order, ''); ?>><?php esc_html_e('Saving', 'really-simple-calendar'); ?></option>
					<option value="asc" <?php selected($search_order, 'asc'); ?>><?php esc_html_e('Ascending', 'really-simple-calendar'); ?></option>
					<option value="desc" <?php selected($search_order, 'desc'); ?>><?php esc_html_e('Descending', 'really-simple-calendar'); ?></option>
				</select>
				<button type="button" name="filter_action" class="button rsc-event-filter-button"><?php esc_html_e('Filter', 'really-simple-calendar'); ?></button>
				<?php do_action('smjp_rsc_after_event_search_actions'); ?>
			</div>
			<br class="clear">
		</div>
		<?php 
		$event_search = ob_get_clean();
		$event_search = apply_filters('smjp_rsc_get_event_search', $event_search);
		return $event_search;
		
	}
	
	private function _set_item_template(){
		
		$num = array('x' => '1');
		$is_event_locked = array('x' => '0');
		$labels = array('x' => '');
		$visibles = array('x' => '1');
		$classes = array('x' => '');
		$dates = array('x' => '');
		$lasts = array('x' => '');
		$repeats = array('x' => array());
		$excludes = array('x' => array());
		$text_colors = array('x' => '#ffffff');
		$bg_colors = array('x' => '#999999');
		
		$n = 'x';
		$i = 'x';
		$is_placeholder = false;
		
		ob_start();
		include SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/event.php';
		$template = ob_get_clean();
		
		wp_add_inline_script(SMJP_RSC_.'admin-event', $template, 'after');
		
		add_filter('script_loader_tag', array($this, 'replace_script_attributes'));
	}
	
	function replace_script_attributes($tag){
		
		$tag = str_replace(
			'id="smjp_rsc_admin-event-js-after"', 
			'id="event-column-template" type="text/html"', 
			$tag
		);
		
		return $tag;
	}
	
	function echo($settings){
		$this->_set_item_template();
		
		$search_from = self::default_search_from();
		$search_to = '';
		$search_order = '';
		
		$nonce = '';
		if(isset($_REQUEST[SMJP_RSC_.'save_settings_nonce'])){
			$nonce = sanitize_text_field(wp_unslash($_REQUEST[SMJP_RSC_.'save_settings_nonce']));
		}
		$nonce_ok = $nonce !== '' && (
			wp_verify_nonce($nonce, SMJP_RSC_.'event')
			|| (defined('SMJP_RSC_MC') && wp_verify_nonce($nonce, SMJP_RSC_MC))
		);
		
		if($nonce_ok && (isset($_REQUEST['search_from']) || isset($_REQUEST['search_to']) || isset($_REQUEST['search_order']))){
			$search_from = self::sanitize_search_date(
				isset($_REQUEST['search_from']) ? sanitize_text_field(wp_unslash($_REQUEST['search_from'])) : ''
			);
			$search_to = self::sanitize_search_date(
				isset($_REQUEST['search_to']) ? sanitize_text_field(wp_unslash($_REQUEST['search_to'])) : ''
			);
			$search_order = self::sanitize_search_order(
				isset($_REQUEST['search_order']) ? sanitize_text_field(wp_unslash($_REQUEST['search_order'])) : ''
			);
			if($search_from === '' && $search_to === '' && $search_order === ''){
				$search_from = self::default_search_from();
			}
		}
		
		$rows = $this->render_event_rows($settings, $search_from, $search_to, $search_order);
		
		ob_start();
		?>
			var rsc_event_exclude_list = <?php echo wp_json_encode($rows['excludes']); ?>;
			SMJP_RSC.hiddenImageEvents = <?php echo wp_json_encode($rows['images']); ?>;
			SMJP_RSC.hiddenTimeEvents = <?php echo wp_json_encode($rows['times']); ?>;
			SMJP_RSC.customLabelPairTypes = <?php echo wp_json_encode($this->pair_label_types()); ?>;
		<?php
		$event_js = ob_get_clean();
		wp_add_inline_script(SMJP_RSC_.'admin', $event_js, 'after');
		
		$allowed = wp_kses_allowed_html('post');
		$allowed = array_merge($allowed, array(
			'input' => array(
				'type' => true,
				'name' => true,
				'value' => true,
				'class' => true,
				'id' => true,
				'disabled' => true,
				'readonly' => true,
				'checked' => true,
			),
			'button' => array(
				'type' => true,
				'name' => true,
				'value' => true,
				'class' => true,
				'id' => true,
				'disabled' => true,
			),
			'select' => array(
				'name' => true,
				'value' => true,
				'class' => true,
				'id' => true,
				'disabled' => true,
				'readonly' => true,
			),
			'option' => array(
				'value' => true,
				'disabled' => true,
				'readonly' => true,
				'selected' => true,
			),
			'label' => array(
				'id' => true,
				'for' => true,
				'class' => true,
			),
		));
		
		//top navigation
		$list_navi = $this->_get_list_navi($search_from, $search_to, $search_order);
		echo wp_kses($list_navi, $allowed); //remove script and style tags
		?>
<?php // Marks that this form carries the event list, so posting no rows means every row was deleted. ?>
<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_list_submitted" value="event">
<div class="rsc-table-list-wrapper">
	<table class="form-table rsc-table rsc-table-list widefat striped">
		<thead>
			<tr>
				<td colspan="4" class="">
						
				</td>
			</tr>
		</thead>
		<tbody class="rsc-table-body">
			<?php echo $rows['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- row template escapes its own fields. ?>
		</tbody>
		<tfoot>
			<tr>
				<td colspan="4">
				<button class="rsc-add-button button"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Event', 'really-simple-calendar'); ?></button>
				</td>
			</tr>
		</tfoot>
	</table>
</div>
	
<?php
	}
}

endif;