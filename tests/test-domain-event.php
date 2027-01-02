<?php
/**
 * Period overlap rules of a domain event.
 */

use sandmanjp\ReallySimpleCalendar\Domain\event;

class Test_Domain_Event extends RSC_UnitTestCase {

	public function test_overlaps_period_treats_start_only_event_as_single_day() {
		$event       = new event();
		$event->date = '2027-01-15';

		$this->assertTrue( $event->overlaps_period( '2027-01-15', '2027-01-31' ) );
		$this->assertTrue( $event->overlaps_period( '2027-01-01', '2027-01-15' ) );
		$this->assertFalse( $event->overlaps_period( '2027-01-16', '2027-01-31' ) );
		$this->assertFalse( $event->overlaps_period( '2027-01-01', '2027-01-14' ) );
		$this->assertFalse( $event->overlaps_period( '2027-01-16', '' ) );
	}

	public function test_overlaps_period_for_repeating_event() {
		$event          = new event();
		$event->date    = '2027-01-15';
		$event->repeats = array( '0' ); // Sunday is a valid repeat day.

		// Without an end date the event continues indefinitely.
		$this->assertTrue( $event->overlaps_period( '2030-01-01', '2030-01-31' ) );
		$this->assertFalse( $event->overlaps_period( '2027-01-01', '2027-01-14' ) );

		$event->last = '2027-03-31';

		$this->assertTrue( $event->overlaps_period( '2027-02-01', '2027-02-28' ) );
		$this->assertTrue( $event->overlaps_period( '2027-03-31', '' ) );
		$this->assertFalse( $event->overlaps_period( '2027-04-01', '' ) );
	}
}
