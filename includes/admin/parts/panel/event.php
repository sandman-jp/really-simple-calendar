<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a function scope; variables are not globals.
?>
<?php 

if(!isset($is_event_locked[$n])){
	$is_event_locked[$n] = 0;
}
if(isset($labels[$n])){
	$labels[$n] = smjp_rsc_upgrade_image_label($labels[$n], $n);
}
$lock_name = SMJP_RS_CALENDAR.'_event_lock['.$n.']';
$isnt_x = !($n=='x');

ob_start();
smjp_rsc_disabled($is_event_locked[$n], $isnt_x, $lock_name);
$sanitized_attr = ob_get_clean();

?>
<tr data-time="<?php echo esc_attr($n); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<?php if($num[$n]): ?>
	<td><input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_number[<?php echo esc_attr($n); ?>]" value="<?php echo !empty($is_placeholder) ? '' : '1'; ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><span class="rsc-col-index"><?php echo esc_html($i); ?></span></td>
	<td>
		<?php 
		if($isnt_x){
			smjp_rsc_param_lock($lock_name, $is_event_locked[$n]); 
		}else{
			smjp_rsc_param_lock(SMJP_RS_CALENDAR.'_event_lock[x]', false); 
		}
		?>
	</td>
	
	<td>
		
		<?php do_action('smjp_rsc_pre_event_column'); ?>
		
		<div class="rsc-event-upper">
			<div class="rsc-event-label rsc-event-inputs">
			
			<?php
			do_action('smjp_rsc_pre_event_label', $n, $sanitized_attr);
			$label_value = isset($labels[$n]) ? $labels[$n] : '';
			ob_start(); 
			include SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/event-label-field.php';
			$label_field = ob_get_clean(); 
			?>
			
				<?php 
				$label_field = apply_filters('smjp_rsc_after_event_label', $label_field, $n, $label_value, $sanitized_attr); 
				
				$allowed = wp_kses_allowed_html('post');
				$allowed = array_merge($allowed, array(
					'input' => array(
						'type' => true,
						'name' => true,
						'value' => true,
						'class' => true,
						'id' => true,
						'disabled' => true,
						'readonly' => true,
						'checked' => true,
					),
					'button' => array(
						'name' => true,
						'readonly' => true,
						'class' => true,
						'id' => true,
						'disabled' => true,
					),
					'select' => array(
						'name' => true,
						'value' => true,
						'class' => true,
						'id' => true,
						'disabled' => true,
						'readonly' => true,
					),
					'option' => array(
						'value' => true,
						'disabled' => true,
						'readonly' => true,
						'selected' => true,
					),
					'label' => array(
						'id' => true,
						'for' => true,
						'class' => true,
					),
				));
				$allowed = apply_filters('smjp_rsc_event_label_kses', $allowed);
				?>
				
				<div id="rsc-event-label-field-<?php echo esc_attr($n); ?>" class="rsc-event-unit">
					<?php echo wp_kses($label_field, $allowed); ?>
				</div>
				
			</div>
			
		</div>
		
		<?php 
		$event_field_flag = get_option(SMJP_RS_CALENDAR.'_event_fields', 'simple');
		include SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/event-'.$event_field_flag.'.php';
		?>
		
		
		<?php do_action('smjp_rsc_after_event_column', $n, $sanitized_attr); ?>
	</td>
	<td>
		<?php
		$is_event_visible = !isset($visibles[$n]) || (string)$visibles[$n] !== '0';
		$visible_value = $is_event_visible ? '1' : '0';
		$visible_label = $is_event_visible
			? esc_html__('Hide from calendar', 'really-simple-calendar')
			: esc_html__('Show on calendar', 'really-simple-calendar');
		?>
		<div class="rsc-event-action">
			<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_visible[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($visible_value); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
			<button type="button" class="rsc-col-visible" title="<?php echo esc_attr($visible_label); ?>" aria-label="<?php echo esc_attr($visible_label); ?>" aria-pressed="<?php echo $is_event_visible ? 'true' : 'false'; ?>" data-show-label="<?php echo esc_attr__('Show on calendar', 'really-simple-calendar'); ?>" data-hide-label="<?php echo esc_attr__('Hide from calendar', 'really-simple-calendar'); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><span class="dashicons <?php echo $is_event_visible ? 'dashicons-visibility' : 'dashicons-hidden'; ?>"></span></button>
		</div>
		
		<div class="rsc-event-action">
			<button class="rsc-col-copy" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><span class="dashicons dashicons-admin-page"></span></button>
		</div>
		
		<div class="rsc-event-action">
			<button class="rsc-col-delete" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>><span class="dashicons dashicons-dismiss"></span></button>
		</div>
	</td>
	<?php else: ?>
	
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_number[<?php echo esc_attr($n); ?>]" value="1" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_lock[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($is_event_locked[$n]); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_visible[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr(!isset($visibles[$n]) || (string)$visibles[$n] !== '0' ? '1' : '0'); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_label[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($labels[$n]); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_class[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($classes[$n]); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_text_color[<?php echo esc_attr($n); ?>]" value="<?php echo sanitize_hex_color($text_colors[$n]); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_bg_color[<?php echo esc_attr($n); ?>]" value="<?php echo sanitize_hex_color($bg_colors[$n]); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_date[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($dates[$n]); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_last[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($lasts[$n]); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<?php 
	if(!empty($repeats[$n])):
		foreach($repeats[$n] as $rep): 
	?>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_repeat[<?php echo esc_attr($n); ?>][]" value="<?php echo esc_attr($rep); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<?php 
		endforeach; 
	endif;
	?>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_exclude[<?php echo esc_attr($n); ?>][]" value="" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<?php 
	if(!empty($excludes[$n])):
		foreach($excludes[$n] as $ex): 
	?>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_exclude[<?php echo esc_attr($n); ?>][]" value="<?php echo esc_attr($ex); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<?php 
		endforeach; 
	endif;
	if(defined('SMJP_RSC_CL_DIR') && isset($customs) && is_array($customs) && array_key_exists($n, $customs)):
	?>
	<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_custom_label_selected[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr((string)$customs[$n]); ?>" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	<?php
	endif;
	?>
	
	
	<?php endif; ?>
</tr>

<?php
unset($num[$n]);
unset($is_event_locked[$n]);
unset($labels[$n]);
unset($visibles[$n]);
unset($classes[$n]);
unset($dates[$n]);
unset($lasts[$n]);
unset($repeats[$n]);
unset($excludes[$n]);
unset($text_colors[$n]);
unset($bg_colors[$n]);
?>