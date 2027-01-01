<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label\field;
use sandmanjp\ReallySimpleCalendar\custom_label as smjp_rsc_cl;
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label\field\select')):
	
class select extends smjp_rsc_cl\field {
	
	public $name;
	public $type;
	
	public $has_choice = true;
	
	function __construct(){
		$this->name = esc_html__('Dropdown', 'really-simple-calendar');
		$this->type = 'select';
	}
	
	function get_field($n, $label_value = '', $cl_choice = '', $sanitized_attr = '', $input_name = ''){
		$input_name = $input_name !== '' ? $input_name : SMJP_RS_CALENDAR.'_event_label['.$n.']';
		ob_start();
		?>
		<label><?php esc_html_e('Label', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('This is the name which will appear on pages.', 'really-simple-calendar'); ?>"></span> : </label>
		<?php 
		if(!empty($cl_choice)):
		?>
		<select 
			name="<?php echo esc_attr($input_name); ?>"
			<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>
			required>
		<?php
			$cl_choice = explode(PHP_EOL, $cl_choice);
			foreach($cl_choice as $choice):
				$choice = explode(' : ', $choice);
				$k = $choice[0];
				$v = isset($choice[1]) ? $choice[1] : $choice[0];
		?>
			<option
				value="<?php echo esc_attr(trim($v)); ?>" 
				<?php selected($label_value, trim($v)); ?>
				> <?php echo esc_html($k); ?>
		<?php 
			endforeach;
		?>
		</select>
		<?php
			endif;
		return ob_get_clean();
	}
	
	function get_ve_field($n, $label_value = '', $cl_choice = ''){
		$html = '<select class="rsc-ve-input">';
		foreach($this->ve_choices($cl_choice) as $value=>$text){
			$html .= '<option value="'.esc_attr($value).'" '.selected($label_value, $value, false).'>'.esc_html($text).'</option>';
		}
		$html .= '</select>';
		
		return $html;
	}
	
	function sanitize_ve_label($raw, $cl_choice = ''){
		return $this->sanitize_ve_choice($raw, $cl_choice);
	}
	
	function render_field($label_value, $n){
		
	}
}

smjp_rsc_cl_add_field(new select);
endif;