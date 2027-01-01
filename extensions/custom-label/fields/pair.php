<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label\field;
use sandmanjp\ReallySimpleCalendar\custom_label as smjp_rsc_cl;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label\field\pair')):
	
class pair extends smjp_rsc_cl\field {
	
	public $name;
	public $type;
	
	public $has_choice = false;
	
	function __construct(){
		$this->name = esc_html__('Pair Field', 'really-simple-calendar');
		$this->type = 'pair';
		add_filter('smjp_rsc_render_event_label', array($this, 'render_field'), 10, 2);
		add_filter('smjp_rsc_event_label_title', array($this, 'render_title'), 10, 2);
	}
	
	function get_field($n, $label_value = '', $cl_choice = '', $sanitized_attr = '', $input_name = '', $depth = 1){
		$config = $this->config_from_choice($cl_choice, $n);
		$parts = smjp_rsc_cl_parse_pair_label($label_value);
		$base = $input_name !== '' ? $input_name : SMJP_RS_CALENDAR.'_event_label['.$n.']';
		
		ob_start();
		?>
		<label><?php esc_html_e('Label', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('This is the name which will appear on pages.', 'really-simple-calendar'); ?>"></span> : </label>
		<div class="rsc-event-pair">
			<?php
			echo $this->child_field_html($n, $parts['pair_first'], $config['first'], $sanitized_attr, $base.'[pair_first]', $depth, 'first'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Child field methods return escaped markup.
			echo $this->child_field_html($n, $parts['pair_second'], $config['second'], $sanitized_attr, $base.'[pair_second]', $depth, 'second'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Child field methods return escaped markup.
			?>
		</div>
		<?php
		return ob_get_clean();
	}
	
	function get_ve_field($n, $label_value = '', $cl_choice = '', $depth = 1){
		$config = $this->config_from_choice($cl_choice, $n);
		$parts = smjp_rsc_cl_parse_pair_label($label_value);
		
		ob_start();
		?>
		<span class="rsc-ve-pair" data-rsc-pair="1">
			<?php
			echo $this->child_ve_html($n.'-first', $parts['pair_first'], $config['first'], $depth, 'first'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Child field methods return escaped markup.
			echo $this->child_ve_html($n.'-second', $parts['pair_second'], $config['second'], $depth, 'second'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Child field methods return escaped markup.
			?>
		</span>
		<?php
		return ob_get_clean();
	}
	
	function sanitize_ve_label($raw, $cl_choice = ''){
		$config = $this->config_from_choice($cl_choice, '');
		$label = smjp_rsc_cl_encode_pair_label(is_string($raw) ? $raw : '');
		$error = smjp_rsc_cl_pair_label_error($label, $config);
		if($error === 'empty_image'){
			return new \WP_Error('empty_image', esc_html(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message('empty_image')));
		}
		if($error === 'end_before_start'){
			return new \WP_Error('end_before_start', esc_html(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message('end_before_start')));
		}
		if($error !== ''){
			return $this->ve_empty_error();
		}
		
		return $label;
	}
	
	function render_field($label_value, $n){
		$display = $this->display_label($label_value, $n, true);
		
		return null !== $display ? $display : $label_value;
	}
	
	function render_title($label, $n){
		$display = $this->display_label($label, $n, false);
		
		return null !== $display ? $display : $label;
	}
	
	private function display_label($label_value, $n, $as_html){
		$cl_id = smjp_rsc_event_custom_label_id($n);
		if($cl_id === '' || $cl_id === 'simple' || smjp_rsc_custom_label_type($cl_id) !== 'pair'){
			return null;
		}
		
		if(smjp_rsc_cl_is_hidden($cl_id)){
			return '';
		}
		
		if(!is_string($label_value) && !is_array($label_value)){
			return null;
		}
		
		$raw = $label_value;
		
		$config = smjp_rsc_cl_pair_config($cl_id);
		$display = smjp_rsc_cl_format_pair_label($raw, $config, $as_html);
		
		return $display !== '' ? $display : null;
	}
	
	private function config_from_choice($cl_choice, $n){
		if(is_string($cl_choice) && $cl_choice !== ''){
			$decoded = json_decode($cl_choice, true);
			if(is_array($decoded) && (isset($decoded['first']) || isset($decoded['second']))){
				return smjp_rsc_cl_sanitize_pair_config($decoded, 1);
			}
		}
		
		if($n !== ''){
			$cl_id = smjp_rsc_event_custom_label_id($n);
			if($cl_id !== '' && $cl_id !== 'simple'){
				return smjp_rsc_cl_pair_config($cl_id);
			}
		}
		
		return smjp_rsc_cl_sanitize_pair_config(array(), 1);
	}
	
	private function child_field_html($n, $value, $config, $sanitized_attr, $input_name, $depth, $side){
		$config = is_array($config) ? $config : array('type' => 'textfield', 'choices' => '');
		$type = isset($config['type']) ? (string)$config['type'] : 'textfield';
		$choices = isset($config['choices']) ? (string)$config['choices'] : '';
		$side_label = $side === 'second' ? esc_html__('②', 'really-simple-calendar') : esc_html__('①', 'really-simple-calendar');
		
		$html = '<div class="rsc-event-pair-child" data-rsc-pair-side="'.esc_attr($side).'">';
		$html .= '<span class="rsc-event-pair-child-label">'.$side_label.'</span>';
		
		if($type === 'pair' && $depth < smjp_rsc_cl_pair_max_depth()){
			$nested = new pair();
			$html .= $nested->get_field($n, $value, wp_json_encode($config), $sanitized_attr, $input_name, $depth + 1);
			$html .= '</div>';
			return $html;
		}
		
		$field = smjp_rsc_cl_field_instance($type === 'pair' ? 'textfield' : $type);
		if(!$field){
			$field = smjp_rsc_cl_field_instance('textfield');
		}
		
		if($type === 'time'){
			$value = smjp_rsc_cl_parse_time_label($value);
		}
		
		$html .= $field->get_field($n, $value, $choices, $sanitized_attr, $input_name);
		$html .= '</div>';
		
		return $html;
	}
	
	private function child_ve_html($n, $value, $config, $depth, $side){
		$config = is_array($config) ? $config : array('type' => 'textfield', 'choices' => '');
		$type = isset($config['type']) ? (string)$config['type'] : 'textfield';
		$choices = isset($config['choices']) ? (string)$config['choices'] : '';
		
		$html = '<span class="rsc-ve-pair-child" data-rsc-pair-side="'.esc_attr($side).'" data-rsc-pair-type="'.esc_attr($type).'">';
		
		if($type === 'pair' && $depth < smjp_rsc_cl_pair_max_depth()){
			$nested = new pair();
			$html .= $nested->get_ve_field($n, $value, wp_json_encode($config), $depth + 1);
			$html .= '</span>';
			return $html;
		}
		
		$field = smjp_rsc_cl_field_instance($type === 'pair' ? 'textfield' : $type);
		if(!$field){
			$field = smjp_rsc_cl_field_instance('textfield');
		}
		
		if($type === 'time'){
			$parts = smjp_rsc_cl_parse_time_label($value);
			$value = wp_json_encode($parts);
		}else if($type === 'pair'){
			$value = is_scalar($value) ? (string)$value : '';
		}
		
		$html .= $field->get_ve_field($n, is_scalar($value) ? (string)$value : '', $choices);
		$html .= '</span>';
		
		return $html;
	}
}

smjp_rsc_cl_add_field(new pair);
endif;
