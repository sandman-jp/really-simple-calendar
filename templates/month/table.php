<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a function scope; variables are not globals.
?>
<?php
// The month table is rendered after the day loop has already advanced to the next day.
$caption_time = smjp_rsc_add_days((int)$time_id, -1);
?>
<table class="rsc-calendar rsc-calendar-monthly month-<?php echo esc_attr(wp_date('m', $caption_time)); ?> <?php echo esc_attr($table_class); ?>" data-datetime="<?php echo (int)esc_attr($time_id); ?>">
	
		<caption><?php echo esc_html($monthname); ?><span class="cfc-caption-year"><?php echo esc_html(wp_date('Y', $caption_time)); ?></span></caption>
		
		<thead>
			<?php echo wp_kses_post($th); ?>
		</thead>
		

		<tr><?php 
		$allowed = wp_kses_allowed_html('post');
		$allowed['time'] = array('datetime' => true);
		echo wp_kses(implode('</tr><tr>', $td), $allowed); 
		?></tr>

</table>