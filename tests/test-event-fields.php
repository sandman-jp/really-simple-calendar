<?php
/**
 * Normalization of event field values.
 */

use sandmanjp\ReallySimpleCalendar\Persistence\Event\event_fields;

class Test_Event_Fields extends RSC_UnitTestCase {

	public function test_field_lists() {
		$fields = event_fields::get_fields();

		$this->assertContains( $this->field( 'number' ), $fields );
		$this->assertContains( $this->field( 'label' ), $fields );
		$this->assertContains( $this->field( 'date' ), $fields );
		$this->assertContains( $this->field( 'last' ), $fields );
		$this->assertContains( $this->field( 'repeat' ), $fields );
		$this->assertContains( $this->field( 'exclude' ), $fields );
		$this->assertTrue( event_fields::is_field( $this->field( 'label' ) ) );
		$this->assertFalse( event_fields::is_field( 'smjp_rs_calendar_view_type' ) );
		$this->assertTrue( event_fields::is_array_field( $this->field( 'repeat' ) ) );
		$this->assertTrue( event_fields::is_array_field( $this->field( 'exclude' ) ) );
		$this->assertFalse( event_fields::is_array_field( $this->field( 'label' ) ) );
	}

	public function test_normalize_scalar_keeps_scalars_and_drops_the_rest() {
		$this->assertSame( 'Meeting', event_fields::normalize_scalar( 'Meeting' ) );
		$this->assertSame( '1', event_fields::normalize_scalar( 1 ) );
		$this->assertSame( '', event_fields::normalize_scalar( array( 'Meeting' ) ) );
		$this->assertSame( '', event_fields::normalize_scalar( null ) );
		$this->assertSame( '', event_fields::normalize_scalar( new stdClass() ) );
	}

	public function test_is_date_accepts_only_real_ymd_dates() {
		$this->assertTrue( event_fields::is_date( '2027-01-01' ) );
		$this->assertTrue( event_fields::is_date( '2028-02-29' ) );
		$this->assertFalse( event_fields::is_date( '2027-02-29' ) );
		$this->assertFalse( event_fields::is_date( '2027-13-01' ) );
		$this->assertFalse( event_fields::is_date( '2027-1-01' ) );
		$this->assertFalse( event_fields::is_date( '2027/01/01' ) );
		$this->assertFalse( event_fields::is_date( '' ) );
		$this->assertFalse( event_fields::is_date( 20270101 ) );
	}

	public function test_normalize_value_clears_invalid_dates() {
		$this->assertSame( '2027-01-15', event_fields::normalize_value( $this->field( 'date' ), '2027-01-15' ) );
		$this->assertSame( '', event_fields::normalize_value( $this->field( 'date' ), '15-01-2027' ) );
		$this->assertSame( '', event_fields::normalize_value( $this->field( 'last' ), '2027-02-30' ) );
		$this->assertSame( 'Hall', event_fields::normalize_value( $this->field( 'label' ), 'Hall' ) );
		$this->assertSame( '', event_fields::normalize_value( $this->field( 'label' ), array( 'Hall' ) ) );
	}

	public function test_normalize_array_keeps_non_empty_scalars() {
		$this->assertSame( array( '1', '3' ), event_fields::normalize_array( array( '1', '', '3', null, array( 'x' ) ) ) );
		$this->assertSame( array( 'mon' ), event_fields::normalize_array( 'mon' ) );
		$this->assertSame( array(), event_fields::normalize_array( '' ) );
		$this->assertSame( array(), event_fields::normalize_array( array() ) );
	}

	public function test_normalize_list_for_repeat_keeps_unique_weekdays() {
		$this->assertSame(
			array( '0', '1', '5' ),
			event_fields::normalize_list( $this->field( 'repeat' ), array( '5', '1', '1', '8', '0', '', 'mon' ) )
		);
		$this->assertSame( array(), event_fields::normalize_list( $this->field( 'repeat' ), '' ) );
		$this->assertSame( array( '2' ), event_fields::normalize_list( $this->field( 'repeat' ), '2' ) );
	}

	public function test_normalize_list_for_exclude_keeps_unique_sorted_dates() {
		$this->assertSame(
			array( '2027-01-01', '2027-01-08' ),
			event_fields::normalize_list(
				$this->field( 'exclude' ),
				array( '2027-01-08', '2027-01-01', '2027-01-08', '2027-02-30', 'not-a-date', '' )
			)
		);
	}
}
