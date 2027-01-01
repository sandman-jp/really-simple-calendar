<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label\field;
use sandmanjp\ReallySimpleCalendar\custom_label as smjp_rsc_cl;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label\field\time')):
	
class time extends smjp_rsc_cl\field {
	
	public $name;
	public $type;
	
	public $has_choice = false;
	
	function __construct(){
		$this->name = esc_html__('Time Field', 'really-simple-calendar');
		$this->type = 'time';
		add_filter('smjp_rsc_render_event_label', array($this, 'render_field'), 10, 2);
		add_filter('smjp_rsc_event_label_title', array($this, 'render_title'), 10, 2);
	}
	
	function get_field($n, $label_value = [], $cl_choice = '', $sanitized_attr = '', $input_name = ''){
		
		$label_value = smjp_rsc_cl_parse_time_label($label_value);
		$input_name = $input_name !== '' ? $input_name : SMJP_RS_CALENDAR.'_event_label['.$n.']';
		ob_start();
		?>
		<label><?php esc_html_e('Label', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('This is the name which will appear on pages.', 'really-simple-calendar'); ?>"></span> : </label>
		
		<input 
			type="time" 
			name="<?php echo esc_attr($input_name); ?>[time_start]" 
			value="<?php echo esc_attr($label_value["time_start"]); ?>" 
			class="text short-text" 
			<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>
			required>
		<span class="rsc-range-delimiter"> ~ </span>
		<input 
			type="time" 
			name="<?php echo esc_attr($input_name); ?>[time_end]" 
			value="<?php echo esc_attr($label_value["time_end"]); ?>" 
			class="text short-text" 
			<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
		
		<?php
		return ob_get_clean();
	}
	
	function get_ve_field($n, $label_value = '', $cl_choice = ''){
		$parts = smjp_rsc_cl_parse_time_label($label_value);
		
		ob_start();
		?>
		<span class="rsc-ve-time">
			<input type="time" class="rsc-ve-input" data-rsc-time="start" value="<?php echo esc_attr($parts['time_start']); ?>">
			<span class="rsc-event-time-sep"> ~ </span>
			<input type="time" class="rsc-ve-input" data-rsc-time="end" value="<?php echo esc_attr($parts['time_end']); ?>">
		</span>
		<?php
		return ob_get_clean();
	}
	
	function sanitize_ve_label($raw, $cl_choice = ''){
		$parts = smjp_rsc_cl_parse_time_label(is_string($raw) ? $raw : '');
		$error = smjp_rsc_cl_time_label_error($parts);
		if($error === 'end_before_start'){
			return new \WP_Error('end_before_start', esc_html(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message('end_before_start')));
		}
		
		$label = smjp_rsc_cl_encode_time_label($parts['time_start'], $parts['time_end']);
		if($this->ve_is_blank($label)){
			return $this->ve_empty_error();
		}
		
		return $label;
	}
	
	function render_field($label_value, $n){
		$display = $this->display_label($label_value, $n);
		
		return null !== $display ? $display : $label_value;
	}
	
	function render_title($label, $n){
		$display = $this->display_label($label, $n);
		
		return null !== $display ? $display : $label;
	}
	
	/*
	 * Turn a stored time JSON value into "{start} ~ {end}".
	 * Older events that still have the display string are formatted the same way.
	 *
	 * @return string|null
	 */
	private function display_label($label_value, $n){
		$cl_id = smjp_rsc_event_custom_label_id($n);
		if($cl_id === '' || $cl_id === 'simple' || smjp_rsc_custom_label_type($cl_id) !== 'time'){
			return null;
		}
		
		if(!is_string($label_value) && !is_array($label_value)){
			return null;
		}
		
		$raw = is_string($label_value) ? wp_strip_all_tags($label_value) : $label_value;
		$parts = smjp_rsc_cl_parse_time_label($raw);
		$label = smjp_rsc_cl_format_time_label($parts['time_start'], $parts['time_end']);
		
		return $label !== '' ? $label : null;
	}
}

smjp_rsc_cl_add_field(new time);
endif;
