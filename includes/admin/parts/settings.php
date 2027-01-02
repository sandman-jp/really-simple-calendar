<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included from a function scope; variables are not globals.
?>

<?php


if(!empty($this->_error_message)){
	echo '<section><div class="error"><p>'.esc_html($this->_error_message).'</p></div></section>';
	return;
}

$rsc_saved = '';
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display of the save result after redirect.
if(isset($_GET['rsc_saved'])){
	$rsc_saved = sanitize_text_field(wp_unslash($_GET['rsc_saved']));
}else if(!empty($panel->updated)){
	$is_updated = false;
	foreach($panel->updated as $k=>$v){
		if($v){
			$is_updated = true;
			break;
		}
	}
	$rsc_saved = $is_updated ? '1' : '0';
}
// phpcs:enable

if($rsc_saved === '1'){
	add_action('smjp_rsc_before_view_panel', function(){
		echo '<div class="updated"><p>';
		esc_html_e('Parameters are saved.', 'really-simple-calendar');
		echo '</p></div>';
	});
}else if($rsc_saved === 'truncated'){
	add_action('smjp_rsc_before_view_panel', function(){
		echo '<div class="error"><p>';
		esc_html_e('The event list was too large to save. Reload the page and try again.', 'really-simple-calendar');
		echo '</p></div>';
	});
}else if($rsc_saved === 'invalid'){
	add_action('smjp_rsc_before_view_panel', function(){
		echo '<div class="error"><p>';
		esc_html_e('The event data could not be read. Reload the page and try again.', 'really-simple-calendar');
		echo '</p></div>';
	});
}else if(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message($rsc_saved) !== ''){
	add_action('smjp_rsc_before_view_panel', function() use ($rsc_saved){
		echo '<div class="error"><p>';
		echo esc_html(\sandmanjp\ReallySimpleCalendar\Application\SaveEvents::label_error_message($rsc_saved));
		echo '</p></div>';
	});
}else if($rsc_saved === '0' || $rsc_saved === 'missing_list'){
	add_action('smjp_rsc_before_view_panel', function(){
		echo '<div class="error"><p>';
		esc_html_e('Parameters were not saved.', 'really-simple-calendar');
		echo '</p></div>';
	});
}
?>
<?php do_action('smjp_rsc_before_view_panel'); ?>

<nav class="nav-tab-wrapper">
	<?php 
	$smjp_rsc_admin_url = get_admin_url();
	foreach($this->panels as $smjp_rsc_p):
		$smjp_rsc_active = '';
		if($smjp_rsc_p == $panel){
			$smjp_rsc_active = 'nav-tab-active';
		}
		$smjp_rsc_target_url = $smjp_rsc_admin_url.'admin.php?page='.SMJP_RSC_GENERAL_SETTINGS_PAGE.'&rsc='.$smjp_rsc_p->get_name();
	?>
	<a 
		href="<?php echo esc_url($smjp_rsc_target_url); ?>" 
		class="nav-tab <?php echo esc_attr($smjp_rsc_active); ?>"
		>
		<?php echo esc_html($smjp_rsc_p->get_label()); ?><?php if(!empty($smjp_rsc_p->get_info())): ?><span class="dashicons dashicons-editor-help" title="<?php echo esc_attr($smjp_rsc_p->get_info()); ?>"></span><?php endif; ?>
	</a>
	<?php
	endforeach;
	?>
</nav>

<section id="<?php echo esc_attr($panel->get_name()); ?>-settings" class="rsc-setting-panel">
<?php include SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/header.php'; ?>
<?php $panel->echo($settings); ?>
<?php include SMJP_RSC_ADMIN_DIR_INCLUDE_PARTS.'/panel/footer.php'; ?>
</section>
<hr>
