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
		
		?>
		
		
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