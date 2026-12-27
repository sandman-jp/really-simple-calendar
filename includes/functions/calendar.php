<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

//get calendar
function smjp_rsc_get_calendar($atts=array()){
	return SMJP_RSC()->render_calendar($atts);
}

//get calendar params
function smjp_rsc_get_calendar_view(){
	return SMJP_RSC()->get_calendar_view();
}

//get start week
function smjp_rsc_get_start_week($time, $start=0){
	$start = (int)$start;
	if($start < 0 || $start > 6){
		$start = 0;
	}
	
	$w = (int)wp_date('w', $time) - $start;
	
	if($w < 0){
		$w = 7 + $w;
	}
	
	return $w;
}

//move a day timestamp by $days in the site timezone (a day is not always 86400 seconds under DST).
function smjp_rsc_add_days($time, $days=1){
	$date = new DateTime('@'.(int)$time);
	$date->setTimezone(wp_timezone());
	$date->setTime(0, 0);
	$days = (int)$days;
	if($days !== 0){
		$date->modify(($days > 0 ? '+' : '').$days.' day');
	}
	return (int)$date->format('U');
}

/*
 * Enqueue the calendar stylesheet, and the front-end script unless $script is false.
 * $script may also be the wp_enqueue_script() $args array.
 */
function smjp_rsc_enqueue_calendar_assets($script=true){
	wp_enqueue_style(SMJP_RSC_.'css', SMJP_RSC_ASSETS_URL.'/rsc.css', array(), SMJP_RSC_VERSION);
	if($script){
		$args = is_array($script) ? $script : true;
		wp_enqueue_script(SMJP_RSC_.'js', SMJP_RSC_ASSETS_URL.'/rsc.js', array('jquery'), SMJP_RSC_VERSION, $args);
	}
}

function smjp_rsc_get_style($style=false){
	if(!$style){
		$style = get_option(SMJP_RS_CALENDAR.'_style', smjp_rsc_get_default_style());
	}
	
	$style = apply_filters('smjp_rsc_get_stylesheet', $style);
	
	$style = smjp_rsc_sanitize_css($style);
	
	// Scope the rules to the calendar so they never leak into the theme.
	return $style === '' ? '' : '@scope (.rsc-calendar-wrap) {'.PHP_EOL.$style.PHP_EOL.'}';
}

/*
 * CSS-safe text for a style element.
 * Unlike esc_textarea(), keeps ">" and quotes so child selectors and strings work.
 */
function smjp_rsc_sanitize_css($css){
	$css = wp_strip_all_tags((string)$css);
	$css = str_replace('<', '', $css);
	
	return trim($css);
}

function smjp_rsc_get_default_style(){
	
	$content = file_get_contents(SMJP_RSC_ADMIN_DIR_INCLUDES.'/panels/style-default.txt');
	
	return smjp_rsc_sanitize_css($content);
}
