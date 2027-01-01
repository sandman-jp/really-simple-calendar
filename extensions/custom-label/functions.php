<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

function smjp_rsc_cl_add_field($field_type){
	global $smjp_rsc_cl;
	
	if($field_type instanceof sandmanjp\ReallySimpleCalendar\custom_label\field){
		$smjp_rsc_cl->field_types[] = $field_type;
	}
}

function smjp_rsc_cl_allowed_field_types(){
	$files = glob(SMJP_RSC_CL_DIR.'/fields/*.php');
	if(!is_array($files)){
		return array();
	}
	
	return array_map(function($f){
		return basename($f, '.php');
	}, $files);
}

function smjp_rsc_cl_is_allowed_field_type($type){
	return is_string($type) && preg_match('/^[a-z_]+$/', $type) && in_array($type, smjp_rsc_cl_allowed_field_types(), true);
}

/*
 * A custom label is shown unless its saved visible flag is 0.
 * A missing flag keeps labels that were saved before this setting existed.
 */
function smjp_rsc_cl_is_hidden($cl_id){
	static $visibles = null;

	if(null === $visibles){
		$visibles = get_option(SMJP_RS_CALENDAR.'_custom_label_visible');
		if(!is_array($visibles)){
			$visibles = array();
		}
	}

	return isset($visibles[$cl_id]) && (string)$visibles[$cl_id] === '0';
}

/*
 * Keep a clock time as HH:MM. Seconds from the browser are dropped.
 */
function smjp_rsc_cl_sanitize_time($time){
	$time = sanitize_text_field(is_string($time) ? $time : '');
	if(!preg_match('/^(\d{2}):(\d{2})(?::\d{2})?$/', $time, $m)){
		return '';
	}
	
	$hour = (int)$m[1];
	$minute = (int)$m[2];
	if($hour > 23 || $minute > 59){
		return '';
	}
	
	return $m[1].':'.$m[2];
}

/*
 * Display name of a time custom label: "{start} ~ {end}".
 * A missing end time keeps the start time alone.
 */
function smjp_rsc_cl_format_time_label($start, $end){
	$start = smjp_rsc_cl_sanitize_time($start);
	$end = smjp_rsc_cl_sanitize_time($end);
	
	if($start === ''){
		return '';
	}
	if($end === ''){
		return $start;
	}
	
	return $start.' ~ '.$end;
}

/*
 * Store a time label as JSON of the start/end pair.
 * An empty start stores nothing, so the display-name check can reject it.
 */
function smjp_rsc_cl_encode_time_label($start, $end){
	$start = smjp_rsc_cl_sanitize_time($start);
	$end = smjp_rsc_cl_sanitize_time($end);
	
	if($start === ''){
		return '';
	}
	
	return wp_json_encode(array(
		'time_start' => $start,
		'time_end' => $end,
	));
}

/*
 * Error code for a time label, or '' when the range can be saved.
 * An empty start is empty_label. An empty end is allowed.
 * An end earlier than the start is end_before_start. Equal times are allowed.
 * Overnight ranges such as 22:00 ~ 06:00 are rejected.
 *
 * @return string
 */
function smjp_rsc_cl_time_label_error($label){
	$parts = smjp_rsc_cl_parse_time_label($label);
	
	if($parts['time_start'] === ''){
		return 'empty_label';
	}
	if($parts['time_end'] !== '' && $parts['time_end'] < $parts['time_start']){
		return 'end_before_start';
	}
	
	return '';
}

/*
 * Read a stored time label, posted start/end pair, or the older
 * "{start} ~ {end}" display string.
 *
 * @return array{time_start:string, time_end:string}
 */
function smjp_rsc_cl_parse_time_label($label){
	$empty = array(
		'time_start' => '',
		'time_end' => '',
	);
	
	if(is_array($label)){
		if(isset($label['time_start']) || isset($label['time_end'])){
			return array(
				'time_start' => smjp_rsc_cl_sanitize_time(isset($label['time_start']) ? $label['time_start'] : ''),
				'time_end' => smjp_rsc_cl_sanitize_time(isset($label['time_end']) ? $label['time_end'] : ''),
			);
		}
		
		$values = array_values($label);
		return array(
			'time_start' => smjp_rsc_cl_sanitize_time(isset($values[0]) ? $values[0] : ''),
			'time_end' => smjp_rsc_cl_sanitize_time(isset($values[1]) ? $values[1] : ''),
		);
	}
	
	if(!is_string($label) || $label === ''){
		return $empty;
	}
	
	$label = trim(wp_unslash($label));
	$decoded = json_decode($label, true);
	if(is_array($decoded)){
		return smjp_rsc_cl_parse_time_label($decoded);
	}
	
	if(preg_match('/^(\d{2}:\d{2}(?::\d{2})?)\s*~\s*(\d{2}:\d{2}(?::\d{2})?)$/', $label, $m)){
		return array(
			'time_start' => smjp_rsc_cl_sanitize_time($m[1]),
			'time_end' => smjp_rsc_cl_sanitize_time($m[2]),
		);
	}
	
	$start = smjp_rsc_cl_sanitize_time($label);
	if($start === ''){
		return $empty;
	}
	
	return array(
		'time_start' => $start,
		'time_end' => '',
	);
}

/*
 * True when the value is a stored time JSON object or list.
 */
function smjp_rsc_cl_is_time_label_json($label){
	if(!is_string($label)){
		return false;
	}
	
	$label = trim($label);
	if($label === '' || ($label[0] !== '{' && $label[0] !== '[')){
		return false;
	}
	
	$decoded = json_decode($label, true);
	if(!is_array($decoded)){
		return false;
	}
	
	return isset($decoded['time_start']) || isset($decoded['time_end']) || array_key_exists(0, $decoded);
}

/*
 * Calendar text for a stored time label. Null when the value is not a time label.
 *
 * @return string|null
 */
function smjp_rsc_cl_display_time_label($label){
	if(is_array($label) || smjp_rsc_cl_is_time_label_json($label)){
		$parts = smjp_rsc_cl_parse_time_label($label);
		return smjp_rsc_cl_format_time_label($parts['time_start'], $parts['time_end']);
	}
	
	return null;
}

/*
 * Event labels are stored as one string. A time field posts start and end,
 * and the saved value is JSON of that pair.
 */
function smjp_rsc_cl_normalize_label_value($label){
	if(is_array($label) && (isset($label['pair_first']) || isset($label['pair_second']))){
		return smjp_rsc_cl_encode_pair_label($label);
	}
	
	if(is_array($label) && (isset($label['time_start']) || isset($label['time_end']))){
		$parts = smjp_rsc_cl_parse_time_label($label);
		return smjp_rsc_cl_encode_time_label($parts['time_start'], $parts['time_end']);
	}
	
	if(is_array($label)){
		return '';
	}
	
	if(!is_scalar($label)){
		return '';
	}
	
	$label = (string)$label;
	if(smjp_rsc_cl_is_pair_label_json($label)){
		return smjp_rsc_cl_encode_pair_label(smjp_rsc_cl_parse_pair_label($label));
	}
	if(smjp_rsc_cl_is_time_label_json($label)){
		$parts = smjp_rsc_cl_parse_time_label($label);
		return smjp_rsc_cl_encode_time_label($parts['time_start'], $parts['time_end']);
	}
	
	return $label;
}

/*
 * Pair custom labels nest at most this many pair levels, counting the top pair.
 */
function smjp_rsc_cl_pair_max_depth(){
	return 3;
}

/*
 * Saved child settings of a pair custom label.
 *
 * @return array{first:array, second:array}
 */
function smjp_rsc_cl_pair_config($cl_id){
	$pairs = get_option(SMJP_RS_CALENDAR.'_custom_label_pair');
	$raw = (is_array($pairs) && isset($pairs[$cl_id])) ? $pairs[$cl_id] : array();
	
	return smjp_rsc_cl_sanitize_pair_config($raw, 1);
}

/*
 * Keep a posted pair definition. A pair at the depth cap cannot contain another pair.
 *
 * @return array{first:array, second:array}
 */
function smjp_rsc_cl_sanitize_pair_config($raw, $depth=1){
	$raw = is_array($raw) ? $raw : array();
	
	return array(
		'first' => smjp_rsc_cl_sanitize_pair_child(isset($raw['first']) ? $raw['first'] : array(), $depth),
		'second' => smjp_rsc_cl_sanitize_pair_child(isset($raw['second']) ? $raw['second'] : array(), $depth),
	);
}

/*
 * @return array{type:string, choices:string, first?:array, second?:array}
 */
function smjp_rsc_cl_sanitize_pair_child($raw, $depth){
	$raw = is_array($raw) ? $raw : array();
	$type = isset($raw['type']) ? sanitize_key((string)$raw['type']) : 'textfield';
	if(!smjp_rsc_cl_is_allowed_field_type($type)){
		$type = 'textfield';
	}
	
	$max = smjp_rsc_cl_pair_max_depth();
	if($type === 'pair' && $depth >= $max){
		$type = 'textfield';
	}
	
	$child = array(
		'type' => $type,
		'choices' => isset($raw['choices']) ? sanitize_textarea_field((string)$raw['choices']) : '',
	);
	
	if($type === 'pair'){
		$nested = smjp_rsc_cl_sanitize_pair_config($raw, $depth + 1);
		$child['first'] = $nested['first'];
		$child['second'] = $nested['second'];
	}
	
	return $child;
}

/*
 * True when a pair definition, or one of its nested pairs, has a textarea child.
 */
function smjp_rsc_cl_pair_config_has_textarea($config){
	$config = is_array($config) ? $config : array();
	foreach(array('first', 'second') as $side){
		if(empty($config[$side]) || !is_array($config[$side])){
			continue;
		}
		$type = isset($config[$side]['type']) ? (string)$config[$side]['type'] : '';
		if($type === 'textarea'){
			return true;
		}
		if($type === 'pair' && smjp_rsc_cl_pair_config_has_textarea($config[$side])){
			return true;
		}
	}
	
	return false;
}

/*
 * True when the value is a stored pair JSON object.
 */
function smjp_rsc_cl_is_pair_label_json($label){
	if(!is_string($label)){
		return false;
	}
	
	$label = trim($label);
	if($label === '' || $label[0] !== '{'){
		return false;
	}
	
	$decoded = json_decode($label, true);
	
	return is_array($decoded) && (isset($decoded['pair_first']) || isset($decoded['pair_second']));
}

/*
 * Read a stored pair label or a posted first/second tree.
 *
 * @return array{pair_first:mixed, pair_second:mixed}
 */
function smjp_rsc_cl_parse_pair_label($label){
	$empty = array(
		'pair_first' => '',
		'pair_second' => '',
	);
	
	if(is_array($label)){
		return array(
			'pair_first' => isset($label['pair_first']) ? $label['pair_first'] : '',
			'pair_second' => isset($label['pair_second']) ? $label['pair_second'] : '',
		);
	}
	
	if(!is_string($label) || $label === ''){
		return $empty;
	}
	
	$label = trim($label);
	$decoded = json_decode($label, true);
	if(!is_array($decoded)){
		$decoded = json_decode(trim(wp_unslash($label)), true);
	}
	if(is_array($decoded) && (isset($decoded['pair_first']) || isset($decoded['pair_second']))){
		return smjp_rsc_cl_parse_pair_label($decoded);
	}
	
	return $empty;
}

/*
 * Sanitize one stored or posted child value by its shape.
 *
 * @return string|array
 */
function smjp_rsc_cl_sanitize_pair_value($value){
	if(is_array($value) && (isset($value['pair_first']) || isset($value['pair_second']))){
		$parts = smjp_rsc_cl_parse_pair_label($value);
		return array(
			'pair_first' => smjp_rsc_cl_sanitize_pair_value($parts['pair_first']),
			'pair_second' => smjp_rsc_cl_sanitize_pair_value($parts['pair_second']),
		);
	}
	
	if(is_array($value) && (isset($value['time_start']) || isset($value['time_end']))){
		$parts = smjp_rsc_cl_parse_time_label($value);
		return array(
			'time_start' => $parts['time_start'],
			'time_end' => $parts['time_end'],
		);
	}
	
	if(!is_scalar($value)){
		return '';
	}
	
	$value = (string)$value;
	if(smjp_rsc_cl_is_pair_label_json($value)){
		return smjp_rsc_cl_sanitize_pair_value(smjp_rsc_cl_parse_pair_label($value));
	}
	if(smjp_rsc_cl_is_time_label_json($value)){
		$parts = smjp_rsc_cl_parse_time_label($value);
		return array(
			'time_start' => $parts['time_start'],
			'time_end' => $parts['time_end'],
		);
	}
	
	$image = smjp_rsc_sanitize_image_label($value);
	if($image !== ''){
		return $image;
	}
	
	$legacy = smjp_rsc_attachment_image_label($value);
	if($legacy !== ''){
		return $legacy;
	}
	
	return sanitize_textarea_field($value);
}

/*
 * Store a pair label as JSON of the two child values.
 * Empty children stay in the JSON so validation can reject them.
 */
function smjp_rsc_cl_encode_pair_label($label){
	$parts = smjp_rsc_cl_parse_pair_label($label);
	
	return wp_json_encode(array(
		'pair_first' => smjp_rsc_cl_sanitize_pair_value($parts['pair_first']),
		'pair_second' => smjp_rsc_cl_sanitize_pair_value($parts['pair_second']),
	));
}

/*
 * Display HTML of one child value.
 */
function smjp_rsc_cl_display_pair_child($value, $config, $as_html=true){
	$config = is_array($config) ? $config : array();
	$type = isset($config['type']) ? (string)$config['type'] : '';
	
	if($type === 'pair' || (is_array($value) && (isset($value['pair_first']) || isset($value['pair_second']))) || smjp_rsc_cl_is_pair_label_json(is_string($value) ? $value : '')){
		$nested = ($type === 'pair') ? $config : array(
			'first' => array('type' => ''),
			'second' => array('type' => ''),
		);
		return smjp_rsc_cl_format_pair_label($value, $nested, $as_html);
	}
	
	if($type === 'time' || (is_array($value) && (isset($value['time_start']) || isset($value['time_end']))) || smjp_rsc_cl_is_time_label_json(is_string($value) ? $value : '')){
		$parts = smjp_rsc_cl_parse_time_label($value);
		$text = smjp_rsc_cl_format_time_label($parts['time_start'], $parts['time_end']);
		return $as_html ? esc_html($text) : $text;
	}
	
	$raw = is_scalar($value) ? (string)$value : '';
	$image = smjp_rsc_sanitize_image_label($raw);
	if($image === ''){
		$image = smjp_rsc_attachment_image_label($raw);
	}
	if($type === 'image' || $image !== ''){
		if($image === ''){
			return '';
		}
		if(!$as_html){
			$parsed = smjp_rsc_parse_image_label($image);
			return (null !== $parsed) ? $parsed['alt'] : '';
		}
		return '<div class="rsc-event-custom-label-image">'.$image.'</div>';
	}
	
	return $as_html ? esc_html($raw) : $raw;
}

/*
 * True when this child should be treated as an image on the calendar.
 */
function smjp_rsc_cl_pair_child_is_image($value, $config){
	$config = is_array($config) ? $config : array();
	$type = isset($config['type']) ? (string)$config['type'] : '';
	if($type === 'image'){
		return true;
	}
	
	$raw = is_scalar($value) ? (string)$value : '';
	return smjp_rsc_sanitize_image_label($raw) !== '' || smjp_rsc_attachment_image_label($raw) !== '';
}

/*
 * Format two children as one display name.
 * "{first} ({second})", except an image second child is not wrapped.
 */
function smjp_rsc_cl_format_pair_label($label, $config, $as_html=true){
	$parts = smjp_rsc_cl_parse_pair_label($label);
	$config = is_array($config) ? $config : array();
	$first_config = isset($config['first']) && is_array($config['first']) ? $config['first'] : array();
	$second_config = isset($config['second']) && is_array($config['second']) ? $config['second'] : array();
	
	$first = smjp_rsc_cl_display_pair_child($parts['pair_first'], $first_config, $as_html);
	$second = smjp_rsc_cl_display_pair_child($parts['pair_second'], $second_config, $as_html);
	
	if($first === '' && $second === ''){
		return '';
	}
	if($second === ''){
		return $first;
	}
	if($first === ''){
		return smjp_rsc_cl_pair_child_is_image($parts['pair_second'], $second_config) ? $second : '('.$second.')';
	}
	
	if(smjp_rsc_cl_pair_child_is_image($parts['pair_second'], $second_config)){
		return $first.' '.$second;
	}
	
	return $first.' ('.$second.')';
}

/*
 * Calendar HTML for a stored pair label. Null when the value is not a pair label.
 *
 * @return string|null
 */
function smjp_rsc_cl_display_pair_label($label, $event_key){
	if(!is_array($label) && !smjp_rsc_cl_is_pair_label_json(is_string($label) ? $label : '')){
		return null;
	}
	
	$cl_id = smjp_rsc_event_custom_label_id($event_key);
	if($cl_id === '' || $cl_id === 'simple' || smjp_rsc_custom_label_type($cl_id) !== 'pair'){
		if(!smjp_rsc_cl_is_pair_label_json(is_string($label) ? wp_strip_all_tags((string)$label) : '') && !is_array($label)){
			return null;
		}
	}
	
	if($cl_id !== '' && $cl_id !== 'simple' && smjp_rsc_cl_is_hidden($cl_id)){
		return '';
	}
	
	$config = ($cl_id !== '' && $cl_id !== 'simple') ? smjp_rsc_cl_pair_config($cl_id) : array();
	$html = smjp_rsc_cl_format_pair_label($label, $config, true);
	
	return $html !== '' ? $html : null;
}

/*
 * Empty-child error for a pair label, or '' when both children are filled.
 *
 * @return string Error code: empty_label, empty_image, or end_before_start.
 */
function smjp_rsc_cl_pair_label_error($label, $config){
	$parts = smjp_rsc_cl_parse_pair_label($label);
	$config = is_array($config) ? $config : smjp_rsc_cl_sanitize_pair_config(array(), 1);
	
	foreach(array('first' => 'pair_first', 'second' => 'pair_second') as $side=>$key){
		$child = isset($config[$side]) && is_array($config[$side]) ? $config[$side] : array('type' => 'textfield');
		$error = smjp_rsc_cl_pair_child_error($parts[$key], $child);
		if($error !== ''){
			return $error;
		}
	}
	
	return '';
}

function smjp_rsc_cl_pair_child_error($value, $config){
	$config = is_array($config) ? $config : array();
	$type = isset($config['type']) ? (string)$config['type'] : 'textfield';
	
	if($type === 'pair'){
		return smjp_rsc_cl_pair_label_error($value, $config);
	}
	
	if($type === 'image'){
		$raw = is_scalar($value) ? (string)$value : '';
		if(!smjp_rsc_parse_image_label($raw) && !smjp_rsc_label_attachment_image_id($raw)){
			return 'empty_image';
		}
		return '';
	}
	
	if($type === 'time'){
		return smjp_rsc_cl_time_label_error($value);
	}
	
	if($type === 'select' || $type === 'radio'){
		$raw = is_scalar($value) ? sanitize_text_field((string)$value) : '';
		$choices = isset($config['choices']) ? (string)$config['choices'] : '';
		$allowed = array();
		if($choices !== ''){
			foreach(preg_split("/\r\n|\n|\r/", $choices) as $line){
				if($line === ''){
					continue;
				}
				$bits = explode(' : ', $line);
				$choice_value = isset($bits[1]) ? sanitize_text_field(trim($bits[1])) : sanitize_text_field(trim($bits[0]));
				if($choice_value !== ''){
					$allowed[$choice_value] = true;
				}
			}
		}
		if($raw === '' || empty($allowed) || !isset($allowed[$raw])){
			return 'empty_label';
		}
		return '';
	}
	
	$raw = is_scalar($value) ? (string)$value : '';
	if($type === 'email'){
		$raw = sanitize_email($raw);
	}
	
	return \sandmanjp\ReallySimpleCalendar\Application\SaveEvents::is_blank_label($raw) ? 'empty_label' : '';
}

/*
 * Load a custom label field class once.
 *
 * @return object|null
 */
function smjp_rsc_cl_field_instance($type){
	if(!smjp_rsc_cl_is_allowed_field_type($type)){
		return null;
	}
	
	require_once SMJP_RSC_CL_DIR.'/fields/'.$type.'.php';
	$classname = 'sandmanjp\\ReallySimpleCalendar\\custom_label\\field\\'.$type;
	if(!class_exists($classname)){
		return null;
	}
	
	return new $classname();
}