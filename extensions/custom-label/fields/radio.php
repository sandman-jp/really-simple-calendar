<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label\field;
use sandmanjp\ReallySimpleCalendar\custom_label as smjp_rsc_cl;
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label\field\radio')):
	
class radio extends smjp_rsc_cl\field {
	
	public $name;
	public $type;
	
	public $has_choice = true;
	
	function __construct(){
		$this->name = esc_html__('Radio Button', 'really-simple-calendar');
		$this->type = 'radio';
	}
	
	function get_field($n, $label_value = '', $cl_choice = '', $sanitized_attr = '', $input_name = ''){
		$input_name = $input_name !== '' ? $input_name : SMJP_RS_CALENDAR.'_event_label['.$n.']';
		ob_start();
		?>
		<label><?php esc_html_e('Label', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('This is the name which will appear on pages.', 'really-simple-calendar'); ?>"></span> : </label>
		<?php 
		
		if(!empty($cl_choice)):
			$cl_choice = explode(PHP_EOL, $cl_choice);
			foreach($cl_choice as $choice):
				$choice = explode(' : ', $choice);
				$k = $choice[0];
				$v = isset($choice[1]) ? $choice[1] : $choice[0];
		?>
			<label class="rsc-event-repeat-label">
				<input type="radio" 
					name="<?php echo esc_attr($input_name); ?>" 
					value="<?php echo esc_attr(trim($v)); ?>" 
					<?php checked($label_value, trim($v)); ?>
					<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>
					required> <?php echo esc_html($k); ?>
			</label>
		<?php 
			endforeach;
		endif;
		return ob_get_clean();
	}
	
	function get_ve_field($n, $label_value = '', $cl_choice = ''){
		$html = '<span class="rsc-ve-radios">';
		foreach($this->ve_choices($cl_choice) as $value=>$text){
			$html .= '<label><input type="radio" class="rsc-ve-input" name="rsc-ve-label-'.esc_attr($n).'" value="'.esc_attr($value).'" '.checked($label_value, $value, false).'> '.esc_html($text).'</label>';
		}
		$html .= '</span>';
		
		return $html;
	}
	
	function sanitize_ve_label($raw, $cl_choice = ''){
		return $this->sanitize_ve_choice($raw, $cl_choice);
	}
	
	function render_field($label_value, $n){
		
	}
}

smjp_rsc_cl_add_field(new radio);
endif;