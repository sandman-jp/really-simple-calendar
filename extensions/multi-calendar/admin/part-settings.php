<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a function scope; variables are not globals.
?>

<?php

$panel = '';
$open_panel = smjp_rsc_default_setting_panel(get_the_ID());
//get panels
foreach($this->panels as $p){
	$this->fields = array_merge($this->fields, $p->get_fields());
	$this->lock_fields = array_merge($this->lock_fields, $p->get_lock_fields());
	
	if($panel_name == $p->get_name()){
		$panel = $p;
	}
}

//load default settings
$settings = $this->get_settings();
$settings = smjp_rsc_merge_params($settings, $this->lock_fields);

$settings[SMJP_RS_CALENDAR.'_style'] = get_option(SMJP_RS_CALENDAR.'_style');

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display of the save result after redirect.
$rsc_saved = isset($_GET['rsc_saved']) ? sanitize_text_field(wp_unslash($_GET['rsc_saved'])) : '';
$rsc_label_error = \sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message($rsc_saved);
if($rsc_label_error !== ''){
	echo '<div class="error"><p>'.esc_html($rsc_label_error).'</p></div>';
}
?>
<?php do_action('smjp_rsc_before_view_panel'); ?>

<nav class="nav-tab-wrapper">
	<?php 
	$admin_url = get_admin_url();
	$i = 0;
	foreach($this->panels as $p):
		$active = '';
		if($p->get_name() == $open_panel){
			$active = 'nav-tab-active';
		}
	?>
	<a href="#<?php echo esc_attr($p->get_name()); ?>-settings" class="nav-tab <?php echo esc_attr($active); ?>">
		<?php echo esc_html($p->get_label()); ?><?php if(!empty($p->get_info())): ?><span class="dashicons dashicons-editor-help" title="<?php echo esc_attr($p->get_info()); ?>"></span><?php endif; ?>
	</a>
	<?php
		$i++;
	endforeach;
	?>
</nav>

<?php foreach($this->panels as $p): ?>

	<section id="<?php echo esc_attr($p->get_name()); ?>-settings" class="rsc-setting-panel<?php echo $p->get_name() == $open_panel ? ' rsc-panel-open' : ''; ?>">
	<?php $p->echo($settings); ?>
	</section>
	
<?php endforeach; ?>

<hr>
