<?php
namespace sandmanjp\ReallySimpleCalendar\custom_label\field;
use sandmanjp\ReallySimpleCalendar\custom_label as smjp_rsc_cl;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\custom_label\field\image')):
	
class image extends smjp_rsc_cl\field {
	
	public $name;
	public $type;
	
	public $has_choice = false;
	
	function __construct(){
		$this->name = esc_html__('Image File', 'really-simple-calendar');
		$this->type = 'image';
		add_filter('smjp_rsc_render_event_label', array($this, 'render_field'), 10, 2);
		add_filter('smjp_rsc_event_label_title', array($this, 'render_title'), 10, 2);
	}

	/*
	 * Custom label id when this event uses an image label. Empty otherwise.
	 */
	function image_label_id($label_value, $n){
		$selected = get_option(SMJP_RS_CALENDAR.'_event_custom_label_selected');
		if(!is_array($selected)){
			$selected = array();
		}
		$user_selected = smjp_rsc_get_option(SMJP_RS_CALENDAR.'_event_custom_label_selected');
		if(is_array($user_selected)){
			$selected += $user_selected;
		}

		if(!isset($selected[$n])){
			return '';
		}
		$cl_id = $selected[$n];

		$types = get_option(SMJP_RS_CALENDAR.'_custom_label_type');
		if(!is_array($types)){
			$types = array();
		}
		$cl_type = isset($types[$cl_id]) ? $types[$cl_id] : '';

		if(empty($cl_type) || $cl_type != 'image' || $label_value != (int)$label_value){
			return '';
		}

		return $cl_id;
	}
	
	function get_field($n, $label_value = '', $cl_choice = '', $sanitized_attr = ''){
		ob_start();
		?>
		<label><?php esc_html_e('Label', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('This is the name which will appear on pages.', 'really-simple-calendar'); ?>"></span> : </label>
		
		<input 
			type="hidden" 
			name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_label[<?php echo esc_attr($n); ?>]" 
			value="<?php echo esc_attr($label_value); ?>"
			<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>
			>
		
		<?php $label_url = wp_get_attachment_image_src($label_value); ?>
		<figure class="rsc-event-custom-label-image-wrap <?php if(!empty($label_url)):?>has-image<?php endif; ?>">
			<img id="rsc-event-custom-label-image-<?php echo esc_attr($n); ?>" <?php if(!empty($label_url)):?>src="<?php echo esc_url($label_url[0]); ?>" <?php endif; ?> alt="" class="rsc-event-custom-label-image" />
			<button 
				data-event-id="<?php echo esc_attr($n); ?>" 
				class="rsc-event-custom-label-image-remove"
				<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>
				><span class="dashicons dashicons-dismiss"></span></button>
		</figure>
		<button class="rsc-event-custom-label-image-button button" data-event-id="<?php echo esc_attr($n); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>画像を選択</button>
			
		
		<?php
		return ob_get_clean();
	}
	
	function get_ve_field($n, $label_value = '', $cl_choice = ''){
		$image = $label_value !== '' ? wp_get_attachment_image_src((int)$label_value, 'thumbnail') : false;
		
		ob_start();
		?>
		<span class="rsc-ve-image<?php echo $image ? ' has-image' : ''; ?>">
			<img class="rsc-ve-image-preview" src="<?php echo $image ? esc_url($image[0]) : ''; ?>" alt="">
			<button type="button" class="rsc-ve-image-remove" aria-label="<?php esc_attr_e('Remove image', 'really-simple-calendar'); ?>"><span class="dashicons dashicons-dismiss"></span></button>
			<input type="hidden" class="rsc-ve-input" value="<?php echo esc_attr($label_value); ?>">
		</span>
		<button type="button" class="button rsc-ve-image-button"><?php esc_html_e('Select image', 'really-simple-calendar'); ?></button>
		<?php
		return ob_get_clean();
	}
	
	function sanitize_ve_label($raw, $cl_choice = ''){
		$label = (string)absint(is_string($raw) ? $raw : '');
		if($label === '0'){
			return '';
		}
		if(!wp_attachment_is_image((int)$label) || !current_user_can('read_post', (int)$label)){
			return $this->ve_save_error();
		}
		
		return $label;
	}
	
	function render_field($label_value, $n){
		$cl_id = $this->image_label_id($label_value, $n);
		if('' === $cl_id){
			return $label_value;
		}

		// A hidden image label should not print the attachment ID on the calendar.
		if(smjp_rsc_cl_is_hidden($cl_id)){
			return '';
		}

		$label = '<div class="rsc-event-custom-label-image">'.wp_get_attachment_image($label_value, 'full').'</div>';

		return $label;
	}

	function render_title($label, $n){
		$cl_id = $this->image_label_id($label, $n);
		if('' !== $cl_id && smjp_rsc_cl_is_hidden($cl_id)){
			return '';
		}

		return $label;
	}
}

smjp_rsc_cl_add_field(new image);
endif;