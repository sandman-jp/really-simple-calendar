<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
?>
<label><?php esc_html_e('Label', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('This is the name which will appear on pages.', 'really-simple-calendar'); ?>"></span> : </label>
<input type="text" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_label[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($label_value); ?>" class="large-text" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?> required>
