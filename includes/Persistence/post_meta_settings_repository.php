<?php
namespace sandmanjp\ReallySimpleCalendar\Persistence;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if(!class_exists('sandmanjp\ReallySimpleCalendar\Persistence\post_meta_settings_repository')):

class post_meta_settings_repository implements SettingsRepository {
	
	private $_post_id;
	
	function __construct($post_id){
		$this->_post_id = (int)$post_id;
	}
	
	public function get($key, $default=false){
		if(!metadata_exists('post', $this->_post_id, $key)){
			return $default;
		}
		return get_post_meta($this->_post_id, $key, true);
	}
	
	public function update($key, $value){
		return (bool)update_post_meta($this->_post_id, $key, $value);
	}
	
	function get_post_id(){
		return $this->_post_id;
	}
}

endif;
