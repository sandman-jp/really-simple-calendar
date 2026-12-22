<?php
namespace sandmanjp\ReallySimpleCalendar\Application;

use sandmanjp\ReallySimpleCalendar\Persistence\settings;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Application\SaveSettings')):

class SaveSettings {
	
	/**
	 * Save one non-event setting key.
	 *
	 * @param string $key
	 * @param mixed  $value
	 * @return bool
	 */
	function execute($key, $value){
		
		if(event_fields::is_field($key)){
			return (new SaveEvents())->execute($key, $value);
		}
		
		return settings::update($key, $value);
	}
}

endif;
