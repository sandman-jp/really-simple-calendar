<?php
namespace sandmanjp\ReallySimpleCalendar\Persistence;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Persistence\option_settings_repository')):

class option_settings_repository implements SettingsRepository {
	
	public function get($key, $default=false){
		return get_option($key, $default);
	}
	
	public function update($key, $value){
		return update_option($key, $value);
	}
}

endif;
