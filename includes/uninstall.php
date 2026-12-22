<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Ask whether plugin data should be deleted, then delete it only after OK.
 * Returning lets WordPress continue deleting the plugin files.
 */
function smjp_rsc_uninstall(){
	
	$decision = smjp_rsc_uninstall_decision();
	if(null === $decision){
		
		// The plugins screen deletes through admin-ajax.php with action=delete-plugin.
		// WordPress has already asked whether to delete the plugin and its data.
		if(smjp_rsc_uninstall_is_ajax_delete()){
			smjp_rsc_delete_plugin_data();
			return;
		}
		
		// WP-CLI and other non-browser uninstalls cannot show the alert.
		// Keep the data and let the plugin files be removed.
		// WordPress verifies the plugin-deletion nonce before uninstall.php runs.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if(!is_admin() || !isset($_REQUEST['action']) || 'delete-selected' !== $_REQUEST['action']){
			return;
		}
		smjp_rsc_uninstall_confirm();
	}
	
	if($decision){
		smjp_rsc_delete_plugin_data();
	}
}

/*
 * true: delete data. false: keep data. null: not confirmed yet.
 */
function smjp_rsc_uninstall_decision(){
	
	if(!isset($_REQUEST['smjp_rsc_uninstall_data'], $_REQUEST['smjp_rsc_uninstall_nonce'])){
		return null;
	}
	
	$nonce = sanitize_text_field(wp_unslash($_REQUEST['smjp_rsc_uninstall_nonce']));
	if(!wp_verify_nonce($nonce, 'smjp_rsc_uninstall')){
		return null;
	}
	
	$decision = sanitize_text_field(wp_unslash($_REQUEST['smjp_rsc_uninstall_data']));
	if('1' === $decision){
		return true;
	}
	if('0' === $decision){
		return false;
	}
	
	return null;
}

/*
 * Plugins list Delete / bulk Delete. WordPress confirms first, then calls uninstall.php over AJAX.
 */
function smjp_rsc_uninstall_is_ajax_delete(){
	
	if(!function_exists('wp_doing_ajax') || !wp_doing_ajax()){
		return false;
	}
	
	// WordPress verifies the plugin-deletion nonce before uninstall.php runs.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return isset($_REQUEST['action']) && 'delete-plugin' === $_REQUEST['action'];
}

function smjp_rsc_uninstall_confirm(){
	
	if(!current_user_can('delete_plugins')){
		exit;
	}
	
	$locale = determine_locale();
	$mofile = dirname(__DIR__).'/lang/really-simple-calendar-'.$locale.'.mo';
	if(is_readable($mofile)){
		load_textdomain('really-simple-calendar', $mofile);
	}
	
	$message = __('Delete all Really Simple Calendar data from the database? OK deletes the data. Cancel keeps the data and continues uninstalling.', 'really-simple-calendar');
	$fields = smjp_rsc_uninstall_delete_fields();
	$nonce = wp_create_nonce('smjp_rsc_uninstall');
	
	nocache_headers();
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<title><?php esc_html_e('Really Simple Calendar', 'really-simple-calendar'); ?></title>
</head>
<body>
	<form id="smjp-rsc-uninstall-form" method="post" action="<?php echo esc_url(admin_url('plugins.php')); ?>">
		<?php foreach($fields as $name=>$value): ?>
			<?php if(is_array($value)): ?>
				<?php foreach($value as $item): ?>
					<input type="hidden" name="<?php echo esc_attr($name); ?>[]" value="<?php echo esc_attr($item); ?>">
				<?php endforeach; ?>
			<?php else: ?>
				<input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
			<?php endif; ?>
		<?php endforeach; ?>
		<input type="hidden" name="smjp_rsc_uninstall_nonce" value="<?php echo esc_attr($nonce); ?>">
		<input type="hidden" id="smjp-rsc-uninstall-data" name="smjp_rsc_uninstall_data" value="">
		<p><?php echo esc_html($message); ?></p>
		<p>
			<button type="button" id="smjp-rsc-uninstall-delete"><?php esc_html_e('Delete data', 'really-simple-calendar'); ?></button>
			<button type="button" id="smjp-rsc-uninstall-keep"><?php esc_html_e('Keep data', 'really-simple-calendar'); ?></button>
		</p>
	</form>
	<script>
	(function(){
		var message = <?php echo wp_json_encode($message); ?>;
		var form = document.getElementById('smjp-rsc-uninstall-form');
		var field = document.getElementById('smjp-rsc-uninstall-data');
		function submitDecision(deleteData){
			field.value = deleteData ? '1' : '0';
			form.submit();
		}
		document.getElementById('smjp-rsc-uninstall-delete').addEventListener('click', function(){
			submitDecision(true);
		});
		document.getElementById('smjp-rsc-uninstall-keep').addEventListener('click', function(){
			submitDecision(false);
		});
		submitDecision(window.confirm(message));
	})();
	</script>
</body>
</html>
	<?php
	exit;
}

/*
 * Fields required to resume the WordPress plugin deletion.
 */
function smjp_rsc_uninstall_delete_fields(){
	
	$fields = array(
		'action' => 'delete-selected',
		'verify-delete' => '1',
	);
	
	// These fields are copied back into the WordPress delete form after the data decision.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if(isset($_REQUEST['_wpnonce'])){
		$fields['_wpnonce'] = sanitize_text_field(wp_unslash($_REQUEST['_wpnonce']));
	}
	if(isset($_REQUEST['_wp_http_referer'])){
		$fields['_wp_http_referer'] = sanitize_text_field(wp_unslash($_REQUEST['_wp_http_referer']));
	}
	
	$checked = array();
	if(isset($_REQUEST['checked'])){
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized below.
		$raw_checked = (array) wp_unslash($_REQUEST['checked']);
		$checked = array_map('sanitize_text_field', $raw_checked);
	}
	// phpcs:enable
	$fields['checked'] = $checked;
	
	return $fields;
}

function smjp_rsc_delete_plugin_data(){
	
	if(is_multisite()){
		$site_ids = get_sites(array(
			'fields' => 'ids',
			'number' => 0,
		));
		foreach($site_ids as $site_id){
			switch_to_blog((int)$site_id);
			smjp_rsc_delete_site_plugin_data();
			restore_current_blog();
		}
		return;
	}
	
	smjp_rsc_delete_site_plugin_data();
}

function smjp_rsc_delete_site_plugin_data(){
	global $wpdb;
	
	// Uninstall removes every post of the plugin's post types, whatever its status.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$post_ids = $wpdb->get_col($wpdb->prepare(
		"SELECT ID FROM {$wpdb->posts} WHERE post_type IN (%s, %s, %s)",
		'smjp_rs_calendar',
		'smjp_rs_event',
		'smjp_rs_global_event'
	));
	
	foreach($post_ids as $post_id){
		wp_delete_post((int)$post_id, true);
	}
	
	$option_like = $wpdb->esc_like('smjp_rs_calendar').'%';
	$rsc_like = $wpdb->esc_like('smjp_rsc_').'%';
	// Options and transients are removed by prefix, including non-autoloaded ones.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query($wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name = %s",
		$option_like,
		$rsc_like,
		$wpdb->esc_like('_transient_smjp_rs_calendar').'%',
		$wpdb->esc_like('_transient_timeout_smjp_rs_calendar').'%',
		$wpdb->esc_like('_transient_smjp_rsc_').'%',
		$wpdb->esc_like('_transient_timeout_smjp_rsc_').'%',
		'widget_smjp_rs_calendar'
	));
	
	$meta_like = $wpdb->esc_like('smjp_rs_calendar').'%';
	// Uninstall has to remove leftover meta keys. There is no WordPress API for a prefix delete.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query($wpdb->prepare(
		"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
		$meta_like
	));
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query($wpdb->prepare(
		"DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
		$meta_like
	));
	
	smjp_rsc_remove_plugin_widgets();
}

function smjp_rsc_remove_plugin_widgets(){
	
	$sidebars = get_option('sidebars_widgets');
	if(!is_array($sidebars)){
		return;
	}
	
	$changed = false;
	foreach($sidebars as $sidebar=>$widgets){
		if(!is_array($widgets)){
			continue;
		}
		$kept = array();
		foreach($widgets as $widget_id){
			if(is_string($widget_id) && strpos($widget_id, 'smjp_rs_calendar') === 0){
				$changed = true;
				continue;
			}
			$kept[] = $widget_id;
		}
		$sidebars[$sidebar] = $kept;
	}
	
	if($changed){
		update_option('sidebars_widgets', $sidebars);
	}
}
