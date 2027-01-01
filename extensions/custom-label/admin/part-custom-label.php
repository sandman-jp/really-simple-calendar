<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a function scope; variables are not globals.
if(!isset($is_custom_label_locked[$n])){
	$is_custom_label_locked[$n] = 0;
}
if(!isset($visibles) || !is_array($visibles)){
	$visibles = array();
}
if(!isset($pairs) || !is_array($pairs)){
	$pairs = array();
}
if(!function_exists('smjp_rsc_cl_echo_pair_settings')){
	function smjp_rsc_cl_echo_pair_settings($n, $config, $depth, $name_prefix, $field_types, $sanitized_attr){
		$config = function_exists('smjp_rsc_cl_sanitize_pair_config') ? smjp_rsc_cl_sanitize_pair_config($config, $depth) : array('first' => array('type' => 'textfield', 'choices' => ''), 'second' => array('type' => 'textfield', 'choices' => ''));
		$max = function_exists('smjp_rsc_cl_pair_max_depth') ? smjp_rsc_cl_pair_max_depth() : 3;
		foreach(array('first' => __('①', 'really-simple-calendar'), 'second' => __('②', 'really-simple-calendar')) as $side=>$label){
			$child = isset($config[$side]) && is_array($config[$side]) ? $config[$side] : array('type' => 'textfield', 'choices' => '');
			$child_type = isset($child['type']) ? (string)$child['type'] : 'textfield';
			$child_choices = isset($child['choices']) ? (string)$child['choices'] : '';
			$child_name = $name_prefix.'['.$side.']';
			?>
			<div class="rsc-custom-label-pair-child" data-pair-depth="<?php echo esc_attr($depth); ?>">
				<div class="rsc-event-inputs">
					<label><?php echo esc_html($label); ?> : </label>
					<select name="<?php echo esc_attr($child_name); ?>[type]" class="rsc-custom-label-pair-type" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
						<?php foreach($field_types as $fl):
							if($fl->get_type() === 'pair' && $depth >= $max){
								continue;
							}
						?>
						<option value="<?php echo esc_attr($fl->get_type()); ?>" <?php selected($child_type, $fl->get_type()); ?> <?php echo $fl->has_choice() ? esc_attr('data-has-choice="true"') : ''; ?>><?php echo esc_html($fl->get_name()); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="rsc-custom-label-pair-choices rsc-event-inputs">
					<label><?php esc_html_e('Choices', 'really-simple-calendar'); ?> : </label>
					<textarea name="<?php echo esc_attr($child_name); ?>[choices]" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><?php echo esc_textarea($child_choices); ?></textarea>
				</div>
				<div class="rsc-custom-label-pair-nested">
					<?php
					if($depth < $max){
						smjp_rsc_cl_echo_pair_settings($n, $child_type === 'pair' ? $child : array(), $depth + 1, $child_name, $field_types, $sanitized_attr);
					}
					?>
				</div>
			</div>
			<?php
		}
	}
}
$lock_name = SMJP_RS_CALENDAR.'_custom_label_lock['.$n.']';
$isnt_x = !($n=='x');

ob_start();
smjp_rsc_disabled($is_custom_label_locked[$n], $isnt_x, $lock_name);
$sanitized_attr = ob_get_clean();

?>
<tr data-time="<?php echo esc_attr($n); ?>">
	<td><input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_custom_label_number[<?php echo esc_attr($n); ?>]" value="1"><span class="rsc-col-index"><?php echo esc_html($i); ?></span></td>
	<td>
		<?php smjp_rsc_param_lock(SMJP_RS_CALENDAR.'_custom_label_lock['.$n.']', $is_custom_label_locked[$n]); ?>
	</td>
	
	<td>
		
		<?php do_action('smjp_rsc_pre_custom_label_column', $n); ?>
		
		<div class="rsc-event-upper">
			<?php do_action('smjp_rsc_pre_custom_label_name'); ?>
			<div class="rsc-event-label rsc-event-inputs">
				<label><?php esc_html_e('Name', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_attr_e('This is a name for select on event\'s panel.', 'really-simple-calendar'); ?>"></span> : </label>
				<input type="text" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_custom_label_name[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr(isset($names[$n]) ? $names[$n] : ''); ?>" class="large-text" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?> required>
			</div>
			<?php do_action('smjp_rsc_after_custom_label_name'); ?>
		</div>
		
		<div class="rsc-event-lower">
			<div class="rsc-event-unit">
				<div class="rsc-custom-label-field-selector rsc-event-inputs">
					<label for="rsc-custom-label-selector"><?php esc_html_e('Type', 'really-simple-calendar'); ?> : </label>
					<select id="rsc-custom-label-select" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_custom_label_type[<?php echo esc_attr($n); ?>]" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
						<?php 
						$field_types = $this->get_field_types();
						// var_dump($field_types);
						foreach($field_types as $fl):
						?>
						<option 
							value="<?php echo esc_attr($fl->get_type()); ?>" 
							<?php selected(isset($types[$n]) ? $types[$n] : '', $fl->get_type()); ?>
							<?php echo $fl->has_choice() ? esc_attr('data-has-choice="true"') : ''; ?>
							><?php echo esc_html($fl->get_name()); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
			
			<div class="rsc-event-unit">
				<div class="rsc-custom-label-choices rsc-event-inputs">
					<label><?php esc_html_e('Choices', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('Enter each choice as either "value" or "label : value" on a new line.', 'really-simple-calendar'); ?>"></span> : </label>
					<textarea id="rsc-custom-label-field-value" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_custom_label_choices[<?php echo esc_attr($n); ?>]" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><?php echo esc_textarea(isset($choices[$n]) ? $choices[$n] : ''); ?></textarea>
				</div>
			</div>
			
			<div class="rsc-event-unit">
				<div class="rsc-custom-label-pair rsc-event-inputs">
					<?php
					$pair_config = isset($pairs[$n]) ? $pairs[$n] : array();
					smjp_rsc_cl_echo_pair_settings($n, $pair_config, 1, SMJP_RS_CALENDAR.'_custom_label_pair['.$n.']', $this->get_field_types(), $sanitized_attr);
					?>
				</div>
			</div>
			
			<div class="rsc-event-unit">
				
			</div>
			<div class="rsc-event-unit">
				
			</div>
		</div>
		
		<?php do_action('smjp_rsc_after_custom_label_column', $n); ?>
	</td>
	<td>
		<?php
		$is_custom_label_visible = !isset($visibles[$n]) || (string)$visibles[$n] !== '0';
		$visible_value = $is_custom_label_visible ? '1' : '0';
		$visible_label = $is_custom_label_visible
			? esc_html__('Hide custom label', 'really-simple-calendar')
			: esc_html__('Show custom label', 'really-simple-calendar');
		?>
		<div class="rsc-event-action">
			<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_custom_label_visible[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($visible_value); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
			<button type="button" class="rsc-col-visible" title="<?php echo esc_attr($visible_label); ?>" aria-label="<?php echo esc_attr($visible_label); ?>" aria-pressed="<?php echo $is_custom_label_visible ? 'true' : 'false'; ?>" data-show-label="<?php echo esc_attr__('Show custom label', 'really-simple-calendar'); ?>" data-hide-label="<?php echo esc_attr__('Hide custom label', 'really-simple-calendar'); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><span class="dashicons <?php echo $is_custom_label_visible ? 'dashicons-visibility' : 'dashicons-hidden'; ?>"></span></button>
		</div>

		<div class="rsc-event-action">
			<button class="rsc-col-copy" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><span class="dashicons dashicons-admin-page"></span></button>
		</div>
		
		<div class="rsc-event-action">
			<button class="rsc-col-delete" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><span class="dashicons dashicons-dismiss"></span></button>
		</div>
	</td>
			
</tr>

<?php
unset($num[$n]);
unset($is_custom_label_locked[$n]);
unset($names[$n]);
unset($visibles[$n]);
unset($types[$n]);
unset($choices[$n]);
unset($pairs[$n]);
?>