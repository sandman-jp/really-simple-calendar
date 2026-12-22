<?php
/*
 * Settings storage.
 * Non-event options and postmeta. Event fields use Persistence\Event instead.
 */
namespace sandmanjp\ReallySimpleCalendar\Persistence;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface SettingsRepository {
	
	/**
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public function get($key, $default=false);
	
	/**
	 * @param string $key
	 * @param mixed  $value
	 * @return bool
	 */
	public function update($key, $value);
}
