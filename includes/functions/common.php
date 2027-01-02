<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

function SMJP_RSC(){
	global $smjp_rsc;
	
	if(!$smjp_rsc){
		$smjp_rsc = new ReallySimpleCalendar;
	}
	
	return $smjp_rsc;
}

function SMJP_RSC_ADMIN(){
	global $smjp_rsc;
	
	if(is_admin()){
		if(!$smjp_rsc){
			$smjp_rsc = SMJP_RSC();
		}
		return $smjp_rsc->get_admin();
	}
	return null;
}

/*
 * Bundled extensions that may be enabled from Configuration.
 * The loader, the settings checkboxes, and save sanitizing all use this list.
 */
function smjp_rsc_get_allowed_extensions(){
	return array(
		'multi-calendar' => 'Multi Calendar',
		'custom-label' => 'Custom Label',
		'visual-editor' => 'Visual Editor',
	);
}

/*
 * Translated label for one allowed extension.
 * The strings are literals so Plugin Check can see them.
 */
function smjp_rsc_get_extension_label($slug){
	if($slug === 'multi-calendar'){
		return __('Multi Calendar', 'really-simple-calendar');
	}
	if($slug === 'custom-label'){
		return __('Custom Label', 'really-simple-calendar');
	}
	if($slug === 'visual-editor'){
		return __('Visual Editor', 'really-simple-calendar');
	}
	
	$extensions = smjp_rsc_get_allowed_extensions();
	return isset($extensions[$slug]) ? $extensions[$slug] : '';
}

/*
 * Capability-table section key for one allowed extension.
 */
function smjp_rsc_get_extension_capability_section($slug){
	$map = array(
		'multi-calendar' => 'mc',
		'custom-label' => 'cl',
		'visual-editor' => 've',
	);
	
	return isset($map[$slug]) ? $map[$slug] : '';
}

/*
 * Capability sections for the Configuration panel and for saving.
 * Allowed extensions stay listed even while they are disabled, so a checkbox
 * can show or hide the matching row before the next save.
 */
function smjp_rsc_get_capability_sections(){
	$sections = array(
		'rsc' => 'Really Simple Calendar',
	);
	
	foreach(smjp_rsc_get_allowed_extensions() as $slug=>$label){
		$section = smjp_rsc_get_extension_capability_section($slug);
		if($section !== ''){
			$sections[$section] = $label;
		}
	}
	
	return apply_filters('smjp_rsc_capability_section', $sections);
}

/*
 * Keep only known extension keys. Unknown keys from POST or the database are dropped.
 */
function smjp_rsc_sanitize_extensions($extensions){
	
	$clean = array();
	if(!is_array($extensions)){
		$extensions = array();
	}
	
	foreach(smjp_rsc_get_allowed_extensions() as $slug=>$label){
		$clean[$slug] = (!empty($extensions[$slug]) && (string)$extensions[$slug] === '1') ? '1' : '';
	}
	
	return $clean;
}

function smjp_rsc_get_default_capabilities(){
	return array(
		'rsc' => array(
			'editor' => 'manage',
			'author' => 'edit',
			'contributor' => 'read',
			'subscriber' => 'read',
		),
		'mc' => array(
			'editor' => 'manage',
			'author' => 'edit',
			'contributor' => 'read',
			'subscriber' => 'read',
		),
		'cl' => array(
			'editor' => 'manage',
			'author' => 'manage',
		),
		// Visual Editor follows post editing: subscribers cannot edit posts.
		've' => array(
			'editor' => 'manage',
			'author' => 'edit',
			'contributor' => 'edit',
		),
	);
}

/*
 * Capability choices shown for one role in one section.
 * Full is omitted. An empty list means that role has no setting in the section.
 */
function smjp_rsc_get_capability_choices($section, $role){
	$choices = array();
	
	if($section === 'cl'){
		if(in_array($role, array('author', 'editor'), true)){
			$choices = array('manage');
		}
	}else if($section === 've'){
		// Match WordPress post editing: subscribers cannot edit posts.
		if($role === 'subscriber'){
			$choices = array();
		}else if($role === 'contributor'){
			$choices = array('read', 'edit');
		}else{
			$choices = array('read', 'edit', 'manage');
		}
	}else if($role === 'subscriber'){
		$choices = array('read');
	}else if($role === 'contributor'){
		$choices = array('read', 'edit');
	}else{
		// Editor, author, and custom roles.
		$choices = array('read', 'edit', 'manage');
	}
	
	return apply_filters('smjp_rsc_get_capability_choices', $choices, $section, $role);
}

function smjp_rsc_capability_rank($cap){
	$rank = array(
		'read' => 1,
		'edit' => 2,
		'manage' => 3,
		'full' => 4,
	);
	
	return isset($rank[$cap]) ? $rank[$cap] : 0;
}

/*
 * Custom Label choices cannot be stronger than that role's Really Simple Calendar capability.
 */
function smjp_rsc_get_capability_choices_for_role($section, $role, $rsc_cap){
	$choices = smjp_rsc_get_capability_choices($section, $role);
	if($section !== 'cl'){
		return $choices;
	}
	
	$ceiling = smjp_rsc_capability_rank($rsc_cap);
	$limited = array();
	foreach($choices as $choice){
		if(smjp_rsc_capability_rank($choice) <= $ceiling){
			$limited[] = $choice;
		}
	}
	
	return $limited;
}

/*
 * Keep a saved capability inside the choices allowed for that role and section.
 * Full falls back to the strongest remaining choice.
 */
function smjp_rsc_clamp_capability($cap, $section, $role){
	$choices = smjp_rsc_get_capability_choices($section, $role);
	if(empty($choices) || !is_string($cap) || $cap === ''){
		return '';
	}
	
	if(in_array($cap, $choices, true)){
		return $cap;
	}
	
	$rank = array('read' => 1, 'edit' => 2, 'manage' => 3, 'full' => 4);
	$cap_rank = isset($rank[$cap]) ? $rank[$cap] : 0;
	$best = '';
	$best_rank = 0;
	
	foreach($choices as $choice){
		$choice_rank = isset($rank[$choice]) ? $rank[$choice] : 0;
		if($choice_rank <= $cap_rank && $choice_rank >= $best_rank){
			$best = $choice;
			$best_rank = $choice_rank;
		}
	}
	
	if($best !== ''){
		return $best;
	}
	
	// Saved value is weaker than every remaining choice, so use the weakest allowed choice.
	$weakest = $choices[0];
	$weakest_rank = isset($rank[$weakest]) ? $rank[$weakest] : 0;
	foreach($choices as $choice){
		$choice_rank = isset($rank[$choice]) ? $rank[$choice] : 0;
		if($choice_rank < $weakest_rank){
			$weakest = $choice;
			$weakest_rank = $choice_rank;
		}
	}
	
	return $weakest;
}

/*
 * Keep only known sections, roles, and choices from a posted capability array.
 */
function smjp_rsc_sanitize_capabilities($capabilities){
	$clean = array();
	if(!is_array($capabilities)){
		return $clean;
	}
	
	$sections = smjp_rsc_get_capability_sections();
	$roles = wp_roles()->get_names();
	
	foreach($sections as $section=>$label){
		if(empty($capabilities[$section]) || !is_array($capabilities[$section])){
			continue;
		}
		
		foreach($roles as $role=>$role_name){
			if($role === 'administrator' || !isset($capabilities[$section][$role])){
				continue;
			}
			
			$posted = sanitize_text_field($capabilities[$section][$role]);
			$cap = smjp_rsc_clamp_capability($posted, $section, $role);
			if($cap !== ''){
				$clean[$section][$role] = $cap;
			}else if(($section === 'cl' || $section === 've') && $posted === ''){
				$rsc_cap = isset($clean['rsc'][$role]) ? $clean['rsc'][$role] : '';
				if($section === 've' || !empty(smjp_rsc_get_capability_choices_for_role('cl', $role, $rsc_cap))){
					// Keep an explicit "none" so it does not fall back to the default.
					$clean[$section][$role] = '';
				}
			}
		}
	}
	
	if(!empty($clean['cl']) && is_array($clean['cl'])){
		foreach($clean['cl'] as $role=>$cap){
			$rsc_cap = isset($clean['rsc'][$role]) ? $clean['rsc'][$role] : '';
			$allowed = smjp_rsc_get_capability_choices_for_role('cl', $role, $rsc_cap);
			if($cap !== '' && !in_array($cap, $allowed, true)){
				unset($clean['cl'][$role]);
			}
		}
		if(empty($clean['cl'])){
			unset($clean['cl']);
		}
	}
	
	return $clean;
}

/*
 * Capability for one role in one section.
 * A saved section value wins. Otherwise the role default is used,
 * including for extension sections that have not been saved yet.
 */
function smjp_rsc_get_role_capability($caps, $section, $role){
	$cap = '';
	
	if(is_array($caps) && isset($caps[$section][$role]) && is_string($caps[$section][$role]) && ($caps[$section][$role] !== '' || $section === 'cl' || $section === 've')){
		// An empty Custom Label or Visual Editor value is an explicit "none" and must not use the default.
		$cap = $caps[$section][$role];
	}else if(is_array($caps) && isset($caps[$role]) && is_string($caps[$role]) && $caps[$role] !== ''){
		// Older saves stored role => capability without a section.
		$cap = $caps[$role];
	}else{
		$defaults = smjp_rsc_get_default_capabilities();
		if(isset($defaults[$section][$role])){
			$cap = $defaults[$section][$role];
		}else if(isset($defaults[$role]) && is_string($defaults[$role])){
			$cap = $defaults[$role];
		}
	}
	
	$cap = smjp_rsc_clamp_capability($cap, $section, $role);
	if($section !== 'cl' || $cap === ''){
		return $cap;
	}
	
	$rsc_cap = smjp_rsc_get_role_capability($caps, 'rsc', $role);
	$allowed = smjp_rsc_get_capability_choices_for_role('cl', $role, $rsc_cap);
	if(in_array($cap, $allowed, true)){
		return $cap;
	}
	
	return '';
}

/*
 * Accept only one [rsc] shortcode for the admin preview Ajax.
 * A loose prefix check would also run any other shortcode in the same string.
 */
function smjp_rsc_is_calendar_shortcode($code){
	$code = trim((string)$code);
	if($code === ''){
		return false;
	}
	
	return (bool)preg_match('/^'.get_shortcode_regex(array('rsc')).'$/s', $code);
}

function smjp_rsc_current_user_can($cap, $section='rsc'){
	
	$user_roles = (array)wp_get_current_user()->roles;
	// On a single site, is_super_admin() is true for users who can delete users,
	// not for every logged-in user. Limit the shortcut to administrators and,
	// on multisite, network super admins.
	if(in_array('administrator', $user_roles, true) || (is_multisite() && is_super_admin())){
		return true;
	}
	
	$caps = get_option(SMJP_RS_CALENDAR.'_capability', smjp_rsc_get_default_capabilities());
	$capabilities = array(
		'full' => array('full', 'manage', 'edit', 'read'),
		'manage' => array('manage', 'edit', 'read'),
		'edit' => array('edit', 'read'),
		'read' => array('read'),
	);
	
	//a user who has several roles gets the strongest one.
	foreach($user_roles as $user_role){
		$role = smjp_rsc_get_role_capability($caps, $section, $user_role);
		if($role === ''){
			continue;
		}
		
		if(isset($capabilities[$role]) && in_array($cap, $capabilities[$role], true)){
			return true;
		}
	}
	
	
	return false;
}

//admin screens which use the calendar's scripts and styles.
function smjp_rsc_is_plugin_screen(){
	$screen = function_exists('get_current_screen') ? get_current_screen() : null;
	if(empty($screen)){
		return false;
	}
	
	$is_plugin_screen = strpos($screen->id, SMJP_RSC_GENERAL_SETTINGS_PAGE) !== false
		|| (defined('SMJP_RS_CALENDAR') && $screen->post_type === SMJP_RS_CALENDAR)
		|| in_array($screen->id, array('widgets', 'customize'), true);
	
	return (bool)apply_filters('smjp_rsc_is_plugin_screen', $is_plugin_screen, $screen);
}

/*
 * Widgets and Customizer screens, including REST calls that those editors make.
 */
function smjp_rsc_is_widgets_editor(){
	$screen = function_exists('get_current_screen') ? get_current_screen() : null;
	if(!empty($screen) && in_array($screen->id, array('widgets', 'customize'), true)){
		return true;
	}
	
	$referer = wp_get_referer();
	if(!$referer){
		return false;
	}
	
	$path = (string)wp_parse_url($referer, PHP_URL_PATH);
	
	return (bool)preg_match('#/(widgets|customize)\.php$#', $path);
}

function smjp_rsc_get_basename($key){
	return preg_replace('/^('.SMJP_RS_CALENDAR.'_[a-z]+)?_*.*/', '$1', $key);
}

/*
 * View Settings radios: show or hide common (global) events on the public calendar.
 * Saved as "1" or "0".
 */
function smjp_rsc_sanitize_view_common_events($val){
	if($val === true || $val === 1 || $val === '1' || $val === 'on'){
		return '1';
	}
	
	return '0';
}

/*
 * Unset keeps the previous behavior: show common events.
 */
function smjp_rsc_view_common_events_enabled($val){
	if($val === false || $val === null || $val === ''){
		return true;
	}
	
	return smjp_rsc_sanitize_view_common_events($val) === '1';
}

/*
 * period_last accepts a non-negative integer only.
 */
function smjp_rsc_sanitize_period_last($val){
	
	if($val === '' || $val === false || $val === null){
		return '';
	}
	
	if(is_int($val) && $val >= 0){
		return (string)$val;
	}
	
	if(is_string($val) && preg_match('/^\d+$/', $val)){
		return (string)(int)$val;
	}
	
	return '';
}

function smjp_rsc_sanitize_value($key, $val, $parent=null){
	$textarea = array(SMJP_RS_CALENDAR.'_style');
	$textarea = apply_filters('smjp_rsc_get_setting_textfields', $textarea);
	
	// Sanitize the extensions array as a whole so unknown keys are dropped.
	// Recursing first would keep those keys and only clean their values.
	if(is_null($parent) && $key === SMJP_RS_CALENDAR.'_extensions'){
		return smjp_rsc_sanitize_extensions($val);
	}
	
	if(is_null($parent) && $key === SMJP_RS_CALENDAR.'_capability'){
		return smjp_rsc_sanitize_capabilities($val);
	}
	
	if(!is_null($parent)){
		$key = $parent;
	}
	
	// Image events keep one img tag, even after Custom Label is gone.
	if(!is_array($val) && smjp_rsc_is_event_label_key($key)){
		$image_label = smjp_rsc_sanitize_image_label($val);
		if($image_label !== ''){
			return $image_label;
		}
	}
	
	// Time and pair custom labels post nested values, and are stored as JSON.
	if(is_array($val) && smjp_rsc_is_event_label_key($key) && (isset($val['time_start']) || isset($val['time_end']) || isset($val['pair_first']) || isset($val['pair_second'])) && function_exists('smjp_rsc_cl_normalize_label_value')){
		return smjp_rsc_cl_normalize_label_value($val);
	}
	
	if(!is_array($val) && smjp_rsc_is_event_label_key($key) && function_exists('smjp_rsc_cl_is_pair_label_json') && smjp_rsc_cl_is_pair_label_json($val)){
		return smjp_rsc_cl_normalize_label_value($val);
	}
	
	if(is_array($val)){
		foreach($val as $k=>$v){
			$val[$k] = smjp_rsc_sanitize_value($k, $v, $key);
		}
	}else if(in_array($key, $textarea)){
		$val = sanitize_textarea_field($val);
	}else if($key === SMJP_RS_CALENDAR.'_period_last'){
		$val = smjp_rsc_sanitize_period_last($val);
	}else if($key === SMJP_RS_CALENDAR.'_view_common_events'){
		$val = smjp_rsc_sanitize_view_common_events($val);
	}else{
		$val = sanitize_text_field($val);
	}
	
	return $val;
}

/*
 * Read preview form data from the Ajax request.
 * Large event lists are posted as JSON so the request stays under max_input_vars.
 * Each field is sanitized by the caller with smjp_rsc_sanitize_value().
 *
 * @return array<int, array<string, mixed>>|null
 */
function smjp_rsc_read_preview_post_data(){
	$nonce = isset($_POST['_nonce_name']) ? sanitize_text_field(wp_unslash($_POST['_nonce_name'])) : '';
	$panel = isset($_POST['_panel_name']) ? sanitize_text_field(wp_unslash($_POST['_panel_name'])) : '';
	
	if($nonce === '' || $panel === '' || !wp_verify_nonce($nonce, SMJP_RSC_.$panel)){
		return null;
	}
	
	if(!isset($_POST[SMJP_RSC_.'data'])){
		return null;
	}
	
	// JSON cannot go through sanitize_text_field. Each decoded field is sanitized later.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$raw = wp_unslash($_POST[SMJP_RSC_.'data']);
	
	if(is_string($raw)){
		$decoded = json_decode($raw, true);
		return is_array($decoded) ? $decoded : null;
	}
	
	if(is_array($raw)){
		return $raw;
	}
	
	return null;
}

/*
 * Whether a form posted its list of rows, and remove the marker from the data.
 * Deleting every row posts no number fields, so only a marked form means an empty list.
 *
 * @param array  $data         Sanitized form data.
 * @param string $list         'event' or 'custom_label'.
 * @param string $number_field Field that holds one entry per row.
 * @return bool
 */
function smjp_rsc_take_list_submitted(&$data, $list, $number_field){
	$marker = SMJP_RS_CALENDAR.'_list_submitted';
	$marked = isset($data[$marker]) && $data[$marker] === $list;
	unset($data[$marker]);
	
	return $marked || (isset($data[$number_field]) && is_array($data[$number_field]));
}

/*
 * Drop event fields from form data that did not carry the event list,
 * so saved events stay as they are.
 */
function smjp_rsc_without_event_fields($data){
	return array_diff_key($data, array_flip(sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields::get_fields()));
}

/*
 * Get a value saved for a post.
 * The event fields of a calendar are saved in the child posts of the calendar.
 */
function smjp_rsc_get_post_option($post_id, $key){
	return sandmanjp\ReallySimpleCalendar\Persistence\settings::get_for_post($post_id, $key);
}

function smjp_rsc_update_option($key, $data){
	return (new sandmanjp\ReallySimpleCalendar\Application\SaveSettings())->execute($key, $data);
}

/*
 * Prefer the plugin's own translation files over an older language pack.
 */
function smjp_rsc_plugin_mofile($mofile, $domain){
	if($domain !== 'really-simple-calendar'){
		return $mofile;
	}
	
	$locale = determine_locale();
	$plugin_mo = SMJP_RSC_DIR_LANG.'/really-simple-calendar-'.$locale.'.mo';
	if(is_readable($plugin_mo)){
		return $plugin_mo;
	}
	
	return $mofile;
}
add_filter('load_textdomain_mofile', 'smjp_rsc_plugin_mofile', 10, 2);

function smjp_rsc_get_option($key){
	return sandmanjp\ReallySimpleCalendar\Persistence\settings::get($key);
}

/*
 * Choices for the "previous" start offset on View Settings.
 * Keys are the stored previous_from values (negative). Filterable.
 */
function smjp_rsc_get_previous_from_choices(){
	
	$choices = array(
		-1 => '1',
		-2 => '2',
		-3 => '3',
	);
	
	$choices = apply_filters('smjp_rsc_previous_from_choices', $choices);
	if(!is_array($choices) || empty($choices)){
		$choices = array(
			-1 => '1',
		);
	}
	
	$normalized = array();
	foreach($choices as $value=>$label){
		$normalized[(int)$value] = (string)$label;
	}
	
	return $normalized;
}

/*
 * Panel opened when the settings screen has no rsc query.
 * Until the first save, View Settings stays open. After that, the first panel.
 */
function smjp_rsc_default_setting_panel($post_id=0){
	
	$panels = SMJP_RSC()->get_panels();
	$first = !empty($panels[0]) ? $panels[0] : 'event';
	
	if($post_id){
		$post = get_post($post_id);
		if($post && $post->post_status === 'auto-draft'){
			return 'view';
		}
		return $first;
	}
	
	if(get_option(SMJP_RS_CALENDAR.'_type', null) === null){
		return 'view';
	}
	
	return $first;
}

/*
 * Custom label selections for the event list.
 * Global selections come from get_option(); a calendar being rendered is merged in.
 */
function smjp_rsc_event_custom_label_selected(){
	
	$selected = get_option(SMJP_RS_CALENDAR.'_event_custom_label_selected');
	if(!is_array($selected)){
		$selected = array();
	}
	
	$user_selected = smjp_rsc_get_option(SMJP_RS_CALENDAR.'_event_custom_label_selected');
	if(is_array($user_selected)){
		$selected += $user_selected;
	}
	
	return $selected;
}

/*
 * Custom label chosen for one event. Empty when the event uses the default text.
 * Global selections come from get_option(); a calendar being rendered is merged in.
 */
function smjp_rsc_event_custom_label_id($event_key){
	
	$selected = smjp_rsc_event_custom_label_selected();
	
	if(!isset($selected[$event_key])){
		return '';
	}
	
	return (string)$selected[$event_key];
}

/*
 * Saved type of a custom label. Empty when the definition is missing.
 */
function smjp_rsc_custom_label_type($cl_id){
	
	if($cl_id === '' || $cl_id === 'simple'){
		return '';
	}
	
	$types = get_option(SMJP_RS_CALENDAR.'_custom_label_type');
	if(!is_array($types) || !isset($types[$cl_id])){
		return '';
	}
	
	return (string)$types[$cl_id];
}

/*
 * Attachment ID when the label is a positive integer that is an image.
 */
function smjp_rsc_label_attachment_image_id($label){
	
	if(!is_scalar($label)){
		return 0;
	}
	
	$label = (string)$label;
	if(!preg_match('/^[1-9][0-9]*$/', $label)){
		return 0;
	}
	
	$id = (int)$label;
	if(!wp_attachment_is_image($id)){
		return 0;
	}
	
	return $id;
}

function smjp_rsc_image_label_html($attachment_id){
	
	$attachment_id = (int)$attachment_id;
	if($attachment_id <= 0){
		return '';
	}
	
	$image = wp_get_attachment_image($attachment_id, 'full');
	if($image === ''){
		return '';
	}
	
	return '<div class="rsc-event-custom-label-image">'.$image.'</div>';
}

/*
 * An image custom label stores the attachment ID as the display name.
 * After plugin data is deleted, the custom label definition is gone, but the
 * event still has the selected label and the attachment ID.
 */
function smjp_rsc_event_label_is_image($label, $event_key){
	
	if(!smjp_rsc_label_attachment_image_id($label)){
		return false;
	}
	
	$cl_id = smjp_rsc_event_custom_label_id($event_key);
	if($cl_id === '' || $cl_id === 'simple'){
		return false;
	}
	
	$cl_type = smjp_rsc_custom_label_type($cl_id);
	return ($cl_type === '' || $cl_type === 'image');
}

/*
 * If rendering left the stored attachment ID unchanged, draw the image.
 * A filter that already replaced the label, including a hidden image, is kept.
 */
function smjp_rsc_image_label_html_if_unresolved($rendered, $label, $event_key){
	
	if(!is_string($rendered) || !is_scalar($label)){
		return '';
	}
	
	$label = (string)$label;
	if($rendered !== $label && $rendered !== nl2br($label)){
		return '';
	}
	
	$image_label = smjp_rsc_sanitize_image_label($label);
	if($image_label !== ''){
		return '<div class="rsc-event-custom-label-image">'.$image_label.'</div>';
	}
	
	if(!smjp_rsc_event_label_is_image($label, $event_key)){
		return '';
	}
	
	return smjp_rsc_image_label_html(smjp_rsc_label_attachment_image_id($label));
}

/*
 * True for the event label field, with or without the event key suffix
 * that the preview requests send (smjp_rs_calendar_event_label[123]).
 */
function smjp_rsc_is_event_label_key($key){
	
	if(!is_string($key)){
		return false;
	}
	
	$field = SMJP_RS_CALENDAR.'_event_label';
	return $key === $field || preg_match('/^'.preg_quote($field, '/').'\[(\d+|x)\](?:\[(?:pair_first|pair_second|time_start|time_end)\])*$/', $key) === 1;
}

/*
 * Store one posted event input. Time custom labels use a nested start/end pair.
 */
function smjp_rsc_store_posted_event_value(&$fields, $field, $event_key, $input_name, $value, $is_list=false){
	
	if(!isset($fields[$field]) || !is_array($fields[$field])){
		$fields[$field] = array();
	}
	
	if(preg_match('/^\Q'.SMJP_RS_CALENDAR.'_event_label\E\[(?:\d+|x)\]((?:\[(?:pair_first|pair_second|time_start|time_end)\])+)$/', (string)$input_name, $m)){
		preg_match_all('/\[(pair_first|pair_second|time_start|time_end)\]/', $m[1], $keys);
		$path = $keys[1];
		if(!isset($fields[$field][$event_key]) || !is_array($fields[$field][$event_key])){
			$fields[$field][$event_key] = array();
		}
		$cursor = &$fields[$field][$event_key];
		$last = count($path) - 1;
		foreach($path as $i=>$part){
			if($i === $last){
				$cursor[$part] = $value;
				break;
			}
			if(!isset($cursor[$part]) || !is_array($cursor[$part])){
				$cursor[$part] = array();
			}
			$cursor = &$cursor[$part];
		}
		unset($cursor);
		return;
	}
	
	if(preg_match('/\[(time_start|time_end)\]$/', (string)$input_name, $m)){
		if(!isset($fields[$field][$event_key]) || !is_array($fields[$field][$event_key])){
			$fields[$field][$event_key] = array(
				'time_start' => '',
				'time_end' => '',
			);
		}
		$fields[$field][$event_key][$m[1]] = $value;
		return;
	}
	
	if($is_list){
		if(!isset($fields[$field][$event_key]) || !is_array($fields[$field][$event_key])){
			$fields[$field][$event_key] = array();
		}
		$fields[$field][$event_key][] = $value;
		return;
	}
	
	$fields[$field][$event_key] = $value;
}

/*
 * Read a display name that is exactly one img tag.
 *
 * @return array{src:string, alt:string, id:int}|null
 */
function smjp_rsc_parse_image_label($label){
	
	if(!is_string($label)){
		return null;
	}
	
	$label = trim($label);
	if(!preg_match('/^<img\s[^<>]*>$/i', $label)){
		return null;
	}
	
	$tags = new WP_HTML_Tag_Processor($label);
	if(!$tags->next_tag('img')){
		return null;
	}
	
	$src = $tags->get_attribute('src');
	$src = is_string($src) ? esc_url_raw(trim($src), array('http', 'https')) : '';
	if($src === '' || !preg_match('#^https?://#i', $src) || !wp_parse_url($src, PHP_URL_HOST)){
		return null;
	}
	
	$alt = $tags->get_attribute('alt');
	$alt = is_string($alt) ? sanitize_text_field($alt) : '';
	
	$class = $tags->get_attribute('class');
	$id = (is_string($class) && preg_match('/(?:^|\s)wp-image-([1-9][0-9]*)(?:\s|$)/', $class, $m)) ? (int)$m[1] : 0;
	
	return array(
		'src' => $src,
		'alt' => $alt,
		'id' => $id,
	);
}

/*
 * Build the img tag stored as an image event's display name.
 */
function smjp_rsc_build_image_label($src, $alt='', $attachment_id=0){
	
	$src = esc_url_raw((string)$src, array('http', 'https'));
	if($src === ''){
		return '';
	}
	
	$class = ((int)$attachment_id > 0) ? ' class="wp-image-'.(int)$attachment_id.'"' : '';
	
	return '<img src="'.esc_url($src).'" alt="'.esc_attr(sanitize_text_field((string)$alt)).'"'.$class.'>';
}

/*
 * Clean img tag for a display name, or '' when the value is not one img tag.
 */
function smjp_rsc_sanitize_image_label($label){
	
	$image = smjp_rsc_parse_image_label($label);
	if(null === $image){
		return '';
	}
	
	return smjp_rsc_build_image_label($image['src'], $image['alt'], $image['id']);
}

/*
 * img tag for a media library image.
 */
function smjp_rsc_attachment_image_label($attachment_id){
	
	$attachment_id = smjp_rsc_label_attachment_image_id($attachment_id);
	if(!$attachment_id){
		return '';
	}
	
	$src = wp_get_attachment_image_url($attachment_id, 'full');
	if(!$src){
		return '';
	}
	
	$alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
	
	return smjp_rsc_build_image_label($src, is_string($alt) ? $alt : '', $attachment_id);
}

/*
 * Media library ID of an image display name. Accepts the img tag and the
 * plain attachment ID that older versions saved.
 */
function smjp_rsc_image_label_attachment_id($label){
	
	$image = smjp_rsc_parse_image_label($label);
	if(null === $image){
		return smjp_rsc_label_attachment_image_id($label);
	}
	
	$id = $image['id'] ? smjp_rsc_label_attachment_image_id($image['id']) : 0;
	if(!$id){
		$id = smjp_rsc_label_attachment_image_id(attachment_url_to_postid($image['src']));
	}
	
	return $id;
}

/*
 * Replace an older attachment ID with its img tag while the event still
 * points to its image custom label, so the next save keeps the image.
 */
function smjp_rsc_upgrade_image_label($label, $event_key){
	
	if(!smjp_rsc_event_label_is_image($label, $event_key)){
		return $label;
	}
	
	$image_label = smjp_rsc_attachment_image_label($label);
	
	return $image_label !== '' ? $image_label : $label;
}

/*
 * Tooltip text of an event. An img tag uses its alt text.
 */
function smjp_rsc_get_event_label_title($label, $event_key){
	
	$title = apply_filters('smjp_rsc_event_label_title', $label, $event_key);
	if($title === $label){
		$image = smjp_rsc_parse_image_label($label);
		if(null !== $image){
			return $image['alt'];
		}
		
		$time_text = smjp_rsc_time_label_text_if_unresolved($label, $label);
		if($time_text !== ''){
			return $time_text;
		}
		
		$pair_text = smjp_rsc_pair_label_text_if_unresolved($label, $label, $event_key);
		if($pair_text !== ''){
			return wp_strip_all_tags($pair_text);
		}
	}
	
	return $title;
}

/*
 * If rendering left a stored time JSON value unchanged, show "{start} ~ {end}".
 */
function smjp_rsc_time_label_text_if_unresolved($rendered, $label){
	
	if(!is_string($rendered) || !is_string($label) || !function_exists('smjp_rsc_cl_display_time_label')){
		return '';
	}
	
	if($rendered !== $label && $rendered !== nl2br($label)){
		return '';
	}
	
	$display = smjp_rsc_cl_display_time_label($label);
	
	return null !== $display ? $display : '';
}

/*
 * If rendering left a stored pair JSON value unchanged, show the pair display.
 */
function smjp_rsc_pair_label_html_if_unresolved($rendered, $label, $event_key){
	
	if(!is_string($rendered) || !is_string($label) || !function_exists('smjp_rsc_cl_display_pair_label')){
		return '';
	}
	
	if($rendered !== $label && $rendered !== nl2br($label)){
		return '';
	}
	
	$display = smjp_rsc_cl_display_pair_label($label, $event_key);
	
	return null !== $display ? $display : '';
}

function smjp_rsc_pair_label_text_if_unresolved($rendered, $label, $event_key){
	$html = smjp_rsc_pair_label_html_if_unresolved($rendered, $label, $event_key);
	
	return $html !== '' ? $html : '';
}
