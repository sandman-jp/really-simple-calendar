<?php
namespace sandmanjp\ReallySimpleCalendar\Admin\Panel;
use sandmanjp\ReallySimpleCalendar as smjp_rsc;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Admin\Panel\custom_label')):
	
class custom_label extends event{
	
	public $name = 'custom_label';
	public $is_update = false;
	public $use_preview = false;
	
	private $_panel_classes;
	
	public $fields = array(
		SMJP_RS_CALENDAR.'_custom_label_number',
		SMJP_RS_CALENDAR.'_custom_label_visible',
		SMJP_RS_CALENDAR.'_custom_label_name',
		SMJP_RS_CALENDAR.'_custom_label_type',
		SMJP_RS_CALENDAR.'_custom_label_choices',
		SMJP_RS_CALENDAR.'_custom_label_pair',
	);
	
	public $lock_fields = array(
		SMJP_RS_CALENDAR.'_custom_label_lock',
	);
	
	public $field_types = array();
	
	function __construct(){
		
		if(!is_admin()){
			return ;
		}
		
		$this->_panel_classes = SMJP_RSC()->get_panels();
		add_filter('smjp_rsc_get_setting_textfields', array($this, 'admin_add_textfield'));
		
		add_filter('smjp_rsc_capability_section', array($this, 'add_capability_section'));
	}
	
	function get_field_types(){
		return apply_filters('smjp_rsc_cl_get_field_types', $this->field_types);
	}
	
	function get_label(){
		return esc_html__('Custom Label', 'really-simple-calendar');
	}
	
	private function _set_item_template(){
		
		$num = array('x' => '1');
		$is_custom_label_locked = array('x' => '0');
		$names = array('x' => '');
		$visibles = array('x' => '1');
		$types = array('x' => '');
		$choices = array('x' => '');
		$pairs = array('x' => array());
		
		$n = 'x';
		$i = 'x';
		
		ob_start();
		include SMJP_RSC_CL_DIR.'/admin/part-custom-label.php';
		$template = ob_get_clean();
		
		wp_add_inline_script(SMJP_RSC_.'admin-event', $template, 'after');
		
		add_filter('script_loader_tag', array($this, 'replace_script_attributes'));
	}
	
	function echo($settings){
		$this->_set_item_template();
		
		$class = $this->name;
			
		$now = time();
		
		$default_zero = array($now => '0');
		$default_empty = array($now => '');
		
		$num = !empty($settings[SMJP_RS_CALENDAR.'_custom_label_number']) ? $settings[SMJP_RS_CALENDAR.'_custom_label_number'] : $default_zero;
		$is_custom_label_locked = !empty($settings[SMJP_RS_CALENDAR.'_custom_label_lock']) ? $settings[SMJP_RS_CALENDAR.'_custom_label_lock'] : $default_zero;
		
		$names = !empty($settings[SMJP_RS_CALENDAR.'_custom_label_name']) ? $settings[SMJP_RS_CALENDAR.'_custom_label_name'] : $default_empty;
		$visibles = !empty($settings[SMJP_RS_CALENDAR.'_custom_label_visible']) && is_array($settings[SMJP_RS_CALENDAR.'_custom_label_visible'])
			? $settings[SMJP_RS_CALENDAR.'_custom_label_visible']
			: array();
		$types = !empty($settings[SMJP_RS_CALENDAR.'_custom_label_type']) ? $settings[SMJP_RS_CALENDAR.'_custom_label_type'] : $default_empty;
		$choices = !empty($settings[SMJP_RS_CALENDAR.'_custom_label_choices']) ? $settings[SMJP_RS_CALENDAR.'_custom_label_choices'] : $default_empty;
		$pairs = !empty($settings[SMJP_RS_CALENDAR.'_custom_label_pair']) && is_array($settings[SMJP_RS_CALENDAR.'_custom_label_pair'])
			? $settings[SMJP_RS_CALENDAR.'_custom_label_pair']
			: array();
		
		$delete_messages = array();
		if(!empty($settings[SMJP_RS_CALENDAR.'_custom_label_number']) && is_array($num)){
			$usage = $this->get_usage_counts();
			foreach(array_keys($num) as $cl_id){
				if(empty($usage[$cl_id])){
					continue;
				}
				$delete_messages[(string)$cl_id] = sprintf(
					/* translators: %s: number of events that use the custom label. */
					__('Events using this custom label: %s. If you delete it, those events may no longer display correctly. To keep the label and stop offering it for other events, hide it with the eye icon instead. Delete this custom label?', 'really-simple-calendar'),
					number_format_i18n($usage[$cl_id])
				);
			}
		}
		wp_add_inline_script('rsc-cl-admin', 'SMJP_RSC.customLabelDeleteMessages = '.wp_json_encode((object)$delete_messages).';', 'before');
		
		?>
		
		<?php // Marks that this form carries the custom label list, so posting no rows means every row was deleted. ?>
		<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_list_submitted" value="custom_label">
		<div class="rsc-table-list-wrapper">
		<table class="form-table rsc-table rsc-table-list widefat striped">
			<thead>
				<tr>
					<td colspan="4" class="rsc-list-action">
							<div class="actions alignright"></div>
					</td>
				</tr>
			</thead>
			<tbody class="rsc-table-body">
				<?php 
				$i = 0;
				foreach($num as $n=>$v){
					include SMJP_RSC_CL_DIR.'/admin/part-custom-label.php';
					$i++;
				};
				?>
			</tbody>
			<tfoot>
				<tr>
					<td colspan="4">
					<button class="rsc-add-button button"><?php esc_html_e('Add Custom label', 'really-simple-calendar'); ?></button>
					</td>
				</tr>
			</tfoot>
		</table>
		</div>
		
	<?php
	}
	
	/*
	 * Number of common and Multi Calendar events that use each custom label.
	 *
	 * @return array<string, int> custom label id => event count.
	 */
	function get_usage_counts(){
		global $wpdb;
		
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One grouped count on the settings screen avoids loading every event.
		$rows = $wpdb->get_results($wpdb->prepare(
			"SELECT m.meta_value AS cl_id, COUNT(DISTINCT p.ID) AS total
			FROM {$wpdb->postmeta} m
			INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
			WHERE m.meta_key = %s AND p.post_type IN (%s, %s) AND p.post_status NOT IN ('trash', 'auto-draft')
			GROUP BY m.meta_value",
			SMJP_RS_CALENDAR.'_event_custom_label_selected',
			SMJP_RSC_GLOBAL_EVENT,
			SMJP_RSC_EVENT
		));
		
		$counts = array();
		foreach((array)$rows as $row){
			$counts[(string)$row->cl_id] = (int)$row->total;
		}
		
		return $counts;
	}
	
	function admin_add_textfield($is_textarea){
		$is_textarea[] = SMJP_RS_CALENDAR.'_custom_label_choices';
		$is_textarea[] = SMJP_RS_CALENDAR.'_custom_label_pair';
		return $is_textarea;
	}
	
	function save($settings, $post_data){
		$key = SMJP_RS_CALENDAR.'_custom_label_pair';
		if(isset($post_data[$key]) && is_array($post_data[$key]) && function_exists('smjp_rsc_cl_sanitize_pair_config')){
			foreach($post_data[$key] as $cl_id=>$config){
				$post_data[$key][$cl_id] = smjp_rsc_cl_sanitize_pair_config($config, 1);
			}
		}
		
		return parent::save($settings, $post_data);
	}
	
	
	function add_capability_section($caps){
		$caps = $caps + array('cl'=>'Custom Label');
		return $caps;
	}
}

endif;