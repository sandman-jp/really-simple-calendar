<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label\field;
use sandmanjp\ReallySimpleCalendar\custom_label as smjp_rsc_cl;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label\field\textarea')):
	
class textarea extends smjp_rsc_cl\field {
	
	public $name;
	public $type;
	
	public $has_choice = false;
	
	function __construct(){
		$this->name = esc_html__('Text Area', 'really-simple-calendar');
		$this->type = 'textarea';
	}
	
	function get_field($n, $label_value = '', $cl_choice = '', $sanitized_attr = '', $input_name = ''){
		$input_name = $input_name !== '' ? $input_name : SMJP_RS_CALENDAR.'_event_label['.$n.']';
		ob_start();
		?>
		<label><?php esc_html_e('Label', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('This is the name which will appear on pages.', 'really-simple-calendar'); ?>"></span> : </label>
		
		<textarea 
			name="<?php echo esc_attr($input_name); ?>"
			class="text large-text" 
			<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>
			required><?php echo esc_attr($label_value); ?></textarea>
		
		<?php
		return ob_get_clean();
	}
	
	function get_ve_field($n, $label_value = '', $cl_choice = ''){
		return '<textarea class="rsc-ve-input" rows="3">'.esc_textarea($label_value).'</textarea>';
	}
	
	function sanitize_ve_label($raw, $cl_choice = ''){
		$label = sanitize_textarea_field(is_string($raw) ? $raw : '');
		if($this->ve_is_blank($label)){
			return $this->ve_empty_error();
		}
		
		return $label;
	}
	
	function render_field($label_value, $n){
		
	}
}

smjp_rsc_cl_add_field(new textarea);
endif;