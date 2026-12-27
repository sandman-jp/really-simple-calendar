<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a function scope; variables are not globals.
global $wp_locale;
?>
<?php
/*
 * Following vars need not be sanitized.
 * $n : number
 * $sanitized_attr : sanitized attribute of disabled;
 */
?>

<div class="rsc-event-middle">
<div class="rsc-event-unit">
	<div class="rsc-event-class rsc-event-inputs">
		<label><?php esc_html_e('Class', 'really-simple-calendar'); ?><span class="dashicons dashicons-editor-help" title="<?php esc_html_e('If this field is empty, the calendar will use text color and bg color.', 'really-simple-calendar'); ?>"></span> : </label>
		<input type="text" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_class[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($classes[$n]); ?>" class="short-text rsc-event-class rsc-event-class-name" placeholder="my-class" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	</div>
</div>

<div class="rsc-event-unit">
<div class="rsc-event-date rsc-event-inputs">
	<label><?php esc_html_e('Period', 'really-simple-calendar'); ?> : </label>
	<div class="rsc-event-inputs-nowrap">
		<input type="date" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_date[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($dates[$n]); ?>" class="text rsc-calendar-event-date" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
		<span style="padding: 0 10px;display: flex;align-items: center;"> ~ </span>
		<?php $lasts[$n] = empty($lasts[$n]) ? '' : $lasts[$n]; ?>
		<input type="date" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_last[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($lasts[$n]); ?>" class="text rsc-calendar-event-last" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
	</div>
	</div>
</div>

</div>

<?php
$rsc_color_restricted = ! empty( $classes[ $n ] );
$rsc_repeat_restricted = empty( $lasts[ $n ] );
?>
<div class="rsc-event-lower rsc-event-lower-collapsible">
<div class="rsc-event-unit rsc-event-unit-color<?php echo $rsc_color_restricted ? ' rsc-event-input-restricted' : ''; ?>">
	<?php $text_colors[$n] = empty($text_colors[$n]) ? '#ffffff' : $text_colors[$n]; ?>
	<div class="rsc-event-text-color rsc-event-inputs-nowrap">
		<label><?php esc_html_e('Text', 'really-simple-calendar'); ?> : </label>
		<input type="color" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_text_color[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($text_colors[$n]); ?>" <?php if ( ! empty( $sanitized_attr ) ) { smjp_rsc_echo_lock_attr( $sanitized_attr ); } else { disabled( $rsc_color_restricted ); } ?>>
	</div>
	
	<?php $bg_colors[$n] = empty($bg_colors[$n]) ? '#999999' : $bg_colors[$n]; ?>
	<div class="rsc-event-bg-color rsc-event-inputs-nowrap">
		<label><?php esc_html_e('BG', 'really-simple-calendar'); ?> : </label>
		<input type="color" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_bg_color[<?php echo esc_attr($n); ?>]" value="<?php echo esc_attr($bg_colors[$n]); ?>" <?php if ( ! empty( $sanitized_attr ) ) { smjp_rsc_echo_lock_attr( $sanitized_attr ); } else { disabled( $rsc_color_restricted ); } ?>>
	</div>
</div>

<div class="rsc-event-unit rsc-event-unit-repeat<?php echo $rsc_repeat_restricted ? ' rsc-event-input-restricted' : ''; ?>">
	<?php 
	$repeats[$n] = empty($repeats[$n]) ? array() : $repeats[$n]; 
	$repeats[$n] = !is_array($repeats[$n]) ? array($repeats[$n]) : $repeats[$n];
	?>
	<div class="rsc-event-repeat rsc-event-inputs">
		<label><?php esc_html_e('Repeat', 'really-simple-calendar'); ?> : </label>
		<?php /* Keep the empty repeat item enabled on editable rows so clearing Last can save no weekdays. */ ?>
		<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_repeat[<?php echo esc_attr($n); ?>][]" value="" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
		
		<?php for($h=0; $h<7; $h++): ?>
		<label class="rsc-event-repeat-label"><input type="checkbox" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_repeat[<?php echo esc_attr($n); ?>][]" value="<?php echo esc_attr($h); ?>" <?php checked(in_array((string)$h, $repeats[$n], true)); ?> <?php if ( ! empty( $sanitized_attr ) ) { smjp_rsc_echo_lock_attr( $sanitized_attr ); } else { disabled( $rsc_repeat_restricted ); } ?>><?php 
							$wd = $wp_locale->get_weekday_abbrev($wp_locale->get_weekday($h));
							echo esc_html($wd); 
						 ?></label>

		<?php endfor; ?>
	</div>
	
	<div class="rsc-event-exclude rsc-event-inputs">
		<div class="rsc-event-inputs">
			<label><?php esc_html_e('Exclude', 'really-simple-calendar'); ?> : </label>
			<?php /* Keep the empty exclude item enabled on editable rows so clearing Last can save no exclude dates. */ ?>
			<input type="hidden" name="<?php echo esc_attr(SMJP_RS_CALENDAR); ?>_event_exclude[<?php echo esc_attr($n); ?>][]" value="" <?php smjp_rsc_echo_lock_attr( $sanitized_attr ); ?>>
			<input type="date" class="rsc-event-exclude-date" data-time="<?php echo esc_attr($n); ?>" <?php if ( ! empty( $sanitized_attr ) ) { smjp_rsc_echo_lock_attr( $sanitized_attr ); } else { disabled( $rsc_repeat_restricted ); } ?>>
		</div>
		
		<div class="rsc-event-exclude-list" <?php if ( ! empty( $sanitized_attr ) ) { smjp_rsc_echo_lock_attr( $sanitized_attr ); } else { disabled( $rsc_repeat_restricted ); } ?>>
			
		</div>
		
	</div>
	
</div>
</div>
<div class="rsc-event-lower-toggle">
<a href="#" class="rsc-event-lower-toggle-button" role="button" aria-expanded="false" aria-label="<?php esc_attr_e('Open', 'really-simple-calendar'); ?>" title="<?php esc_attr_e('Open', 'really-simple-calendar'); ?>" data-open-label="<?php esc_attr_e('Open', 'really-simple-calendar'); ?>" data-close-label="<?php esc_attr_e('Close', 'really-simple-calendar'); ?>">
	<span class="dashicons dashicons-arrow-down-alt2"></span>
</a>
</div>
