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
		$cl_id = smjp_rsc_event_custom_label_id($n);
		if($cl_id === '' || $cl_id === 'simple'){
			return '';
		}

		$is_tag = smjp_rsc_parse_image_label($label_value) !== null;
		if(!$is_tag && !smjp_rsc_label_attachment_image_id($label_value)){
			return '';
		}

		$cl_type = smjp_rsc_custom_label_type($cl_id);
		if($cl_type === 'image'){
			return $cl_id;
		}

		/*
		 * Export keeps the event, but uninstall deletes custom label definitions.
		 * A restored image event still has its image as the display name.
		 */
		if($cl_type === ''){
			return $cl_id;
		}

		return '';
	}

	/*
	 * Preview URL of the image saved in a display name.
	 */
	private function preview_url($label_value){
		$id = smjp_rsc_image_label_attachment_id($label_value);
		if($id){
			$url = wp_get_attachment_image_url($id, 'thumbnail');
			if($url){
				return $url;
			}
		}

		$image = smjp_rsc_parse_image_label($label_value);
		return null !== $image ? $image['src'] : '';
	}
	
	function get_field($n, $label_value = '', $cl_choice = '', $sanitized_attr = '', $input_name = ''){
		$legacy = smjp_rsc_attachment_image_label($label_value);
		if($legacy !== ''){
			$label_value = $legacy;
		}
		$label_url = $this->preview_url($label_value);
		$input_name = $input_name !== '' ? $input_name : SMJP_RS_CALENDAR.'_event_label['.$n.']';
		$image_id = 'rsc-event-custom-label-image-'.preg_replace('/[^a-zA-Z0-9_-]/', '-', $input_name);
		ob_start();
		?>
		<label><?php esc_html_e('Label', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('This is the name which will appear on pages.', 'really-simple-calendar'); ?>"></span> : </label>
		
		<input 
			type="hidden" 
			name="<?php echo esc_attr($input_name); ?>" 
			value="<?php echo esc_attr($label_value); ?>"
			<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>
			>
		
		<figure class="rsc-event-custom-label-image-wrap <?php if($label_url !== ''):?>has-image<?php endif; ?>">
			<img id="<?php echo esc_attr($image_id); ?>" <?php if($label_url !== ''):?>src="<?php echo esc_url($label_url); ?>" <?php endif; ?> alt="" class="rsc-event-custom-label-image" />
			<button 
				data-event-id="<?php echo esc_attr($n); ?>" 
				data-input-name="<?php echo esc_attr($input_name); ?>"
				class="rsc-event-custom-label-image-remove"
				<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>
				><span class="dashicons dashicons-dismiss"></span></button>
		</figure>
		<button class="rsc-event-custom-label-image-button button" data-event-id="<?php echo esc_attr($n); ?>" data-input-name="<?php echo esc_attr($input_name); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>画像を選択</button>
			
		
		<?php
		return ob_get_clean();
	}
	
	function get_ve_field($n, $label_value = '', $cl_choice = ''){
		$id = smjp_rsc_image_label_attachment_id($label_value);
		$image = $id ? wp_get_attachment_image_url($id, 'thumbnail') : '';
		$value = $id ? smjp_rsc_attachment_image_label($id) : '';
		
		ob_start();
		?>
		<span class="rsc-ve-image<?php echo $image ? ' has-image' : ''; ?>">
			<img class="rsc-ve-image-preview" src="<?php echo $image ? esc_url($image) : ''; ?>" alt="">
			<button type="button" class="rsc-ve-image-remove" aria-label="<?php esc_attr_e('Remove image', 'really-simple-calendar'); ?>"><span class="dashicons dashicons-dismiss"></span></button>
			<input type="hidden" class="rsc-ve-input" value="<?php echo esc_attr($value); ?>">
		</span>
		<button type="button" class="button rsc-ve-image-button"><?php esc_html_e('Select image', 'really-simple-calendar'); ?></button>
		<?php
		return ob_get_clean();
	}
	
	function sanitize_ve_label($raw, $cl_choice = ''){
		$raw = is_string($raw) ? $raw : '';
		if(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::is_blank_label($raw) || $raw === '0'){
			return new \WP_Error('empty_image', esc_html(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message('empty_image')));
		}
		$id = smjp_rsc_image_label_attachment_id($raw);
		if(!$id || !current_user_can('read_post', $id)){
			return $this->ve_save_error();
		}
		
		$label = smjp_rsc_attachment_image_label($id);
		if($label === ''){
			return $this->ve_save_error();
		}
		
		return $label;
	}
	
	function render_field($label_value, $n){
		$cl_id = $this->image_label_id($label_value, $n);
		if('' === $cl_id){
			return $label_value;
		}

		// A hidden image label should not print the image on the calendar.
		if(smjp_rsc_cl_is_hidden($cl_id)){
			return '';
		}

		$image_label = smjp_rsc_sanitize_image_label($label_value);
		if($image_label !== ''){
			return '<div class="rsc-event-custom-label-image">'.$image_label.'</div>';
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