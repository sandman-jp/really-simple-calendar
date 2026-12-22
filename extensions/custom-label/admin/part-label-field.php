<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a function scope; variables are not globals.
?>
<div class="rsc-event-unit">
	<div class="rsc-event-custom-label rsc-event-inputs">
		<label for="rsc-custom-label-select"><?php esc_html_e('Field Type', 'really-simple-calendar'); ?> : </label>
		
		<select 
			id="rsc-custom-label-select" 
			data-id="<?php echo esc_attr($n); ?>"
			name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_custom_label_selected[<?php echo esc_attr($n); ?>]" 
			class="rsc-event-custom-label-select"
			<?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
			<option value="simple"><?php esc_html_e('Default Text', 'really-simple-calendar'); ?></option>
			
			<?php foreach($nums as $k=>$v):
				if(!isset($names[$k])){
					continue;
				}
				// Hidden labels stay listed only when this event already uses them.
				if(smjp_rsc_cl_is_hidden($k) && (string)$cl_type !== (string)$k){
					continue;
				}
			?>
				<option <?php selected( wp_unslash($cl_type), $k); ?> value="<?php echo esc_attr($k); ?>"><?php echo esc_html($names[$k]); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
</div>
