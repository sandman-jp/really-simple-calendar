<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label\field')):
	
abstract class field {
	
	public $name;
	public $locale;
	public $type;
	
	public $has_choice = false;
	/*
	function add_field(){
		return $this->type;
	}
	*/
	function get_name(){
		return $this->name;
	}
	function get_type(){
		return $this->type;
	}
	
	function get_locale_name(){
		return $this->locale;
	}
	
	function has_choice(){
		return $this->has_choice;
	}
	
	/*
	 * Visual Editor input. Settings-screen markup stays in get_field().
	 * The value control uses class rsc-ve-input so the editor script can read it.
	 */
	function get_ve_field($n, $label_value = '', $cl_choice = ''){
		return '<input type="text" class="rsc-ve-input" value="'.esc_attr($label_value).'">';
	}
	
	/*
	 * Validate a Visual Editor value. Return the value to save, or WP_Error.
	 */
	function sanitize_ve_label($raw, $cl_choice = ''){
		$label = sanitize_text_field(is_string($raw) ? $raw : '');
		if($this->ve_is_blank($label)){
			return $this->ve_empty_error();
		}
		
		return $label;
	}
	
	protected function ve_save_error(){
		return new \WP_Error('label', esc_html__('The display name could not be saved.', 'really-simple-calendar'));
	}
	
	protected function ve_is_blank($label){
		return \sandmanjp\ReallySimpleCalendar\Application\SaveEvents::is_blank_label($label);
	}
	
	protected function ve_empty_error(){
		return new \WP_Error('empty_label', esc_html(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message('empty_label')));
	}
	
	/*
	 * Choice lines are "label" or "label : value".
	 */
	protected function ve_choices($cl_choice){
		$choices = array();
		if(!is_string($cl_choice) || $cl_choice === ''){
			return $choices;
		}
		
		foreach(preg_split("/\r\n|\n|\r/", $cl_choice) as $line){
			if($line === ''){
				continue;
			}
			$parts = explode(' : ', $line);
			$text = sanitize_text_field(trim($parts[0]));
			$value = isset($parts[1]) ? sanitize_text_field(trim($parts[1])) : $text;
			if($value === ''){
				continue;
			}
			$choices[$value] = $text;
		}
		
		return $choices;
	}
	
	protected function sanitize_ve_choice($raw, $cl_choice){
		$label = sanitize_text_field(is_string($raw) ? $raw : '');
		$choices = $this->ve_choices($cl_choice);
		if(!empty($choices) && $this->ve_is_blank($label)){
			return $this->ve_empty_error();
		}
		if($label === '' || empty($choices) || !isset($choices[$label])){
			return $this->ve_save_error();
		}
		
		return $label;
	}
	
	abstract protected function get_field($n, $label_value = '', $cl_choice = '');
	abstract protected function render_field($label_value, $n);
	
}

endif;