<?php
/**
 * Shared helpers for event save tests.
 */

use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_store;
use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_writer;

abstract class RSC_UnitTestCase extends WP_UnitTestCase {

	/**
	 * @var int
	 */
	protected $admin_id;

	public function set_up() {
		parent::set_up();

		$this->admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $this->admin_id );

		$this->reset_event_stores();
	}

	public function tear_down() {
		$this->delete_store_events( event_store::global_store() );
		$this->reset_event_stores();
		parent::tear_down();
	}

	protected function reset_event_stores() {
		event_store::flush();
	}

	protected function field( $name ) {
		return SMJP_RS_CALENDAR . '_event_' . $name;
	}

	protected function global_writer() {
		return new event_writer( event_store::global_store() );
	}

	protected function global_store() {
		return event_store::global_store();
	}

	protected function reload_global_store() {
		event_store::flush();
		return event_store::global_store();
	}

	protected function delete_store_events( $store ) {
		$writer = new event_writer( $store );
		$writer->delete_all();
	}
}
