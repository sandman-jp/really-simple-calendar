<?php
/**
 * Empty event lists on save and on the event settings preview.
 */

class Test_Empty_Event_List extends RSC_UnitTestCase {

	public function test_event_preview_uses_an_empty_posted_list() {
		$this->save_sample_event( 'Preview kept', '2027-01-15' );

		$saved = SMJP_RSC()->get_calendar( $this->january_view() );
		$this->assertStringContainsString( 'Preview kept', $saved );

		$preview = SMJP_RSC()->get_calendar(
			$this->january_view(
				array(
					'preview_event_list' => 1,
					$this->field( 'number' ) => array(),
					$this->field( 'label' ) => array(),
					$this->field( 'date' ) => array(),
				)
			)
		);

		$this->assertStringNotContainsString( 'Preview kept', $preview );
	}

	public function test_calendar_without_posted_events_keeps_the_saved_list() {
		$this->save_sample_event( 'Saved event', '2027-01-16' );

		$html = SMJP_RSC()->get_calendar( $this->january_view( array( 'has_style' => 1 ) ) );

		$this->assertStringContainsString( 'Saved event', $html );
	}

	public function test_event_preview_keeps_unposted_repeat_days_of_a_remaining_row() {
		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '8001' => '1' ) );
		$writer->save_field( $this->field( 'label' ), array( '8001' => 'Monday only' ) );
		$writer->save_field( $this->field( 'date' ), array( '8001' => '2027-01-04' ) );
		$writer->save_field( $this->field( 'last' ), array( '8001' => '2027-01-31' ) );
		$writer->save_field( $this->field( 'repeat' ), array( '8001' => array( '1' ) ) );

		$preview = SMJP_RSC()->get_calendar(
			$this->january_view(
				array(
					'preview_event_list' => 1,
					$this->field( 'number' ) => array( '8001' => '1' ),
					$this->field( 'label' ) => array( '8001' => 'Monday only' ),
					$this->field( 'date' ) => array( '8001' => '2027-01-04' ),
					$this->field( 'last' ) => array( '8001' => '2027-01-31' ),
					$this->field( 'repeat' ) => array(),
				)
			)
		);

		$this->assertSame( 4, substr_count( $preview, 'rsc-calendar-event-8001' ) );
	}

	public function test_settings_user_can_save_an_empty_event_list() {
		$this->save_sample_event( 'Delete me', '2027-01-17' );
		$this->global_writer()->save_field( $this->field( 'lock' ), array( '8001' => '0' ) );
		$this->assertSame( array( '8001' => '0' ), get_option( $this->field( 'lock' ) ) );

		$editor_id = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor_id );
		$this->assertTrue( smjp_rsc_current_user_can( 'manage' ) );
		$this->assertFalse( smjp_rsc_current_user_can( 'full' ) );

		$panel = new sandmanjp\ReallySimpleCalendar\Admin\Panel\event();
		$settings = array(
			$this->field( 'number' ) => array( '8001' => '1' ),
			$this->field( 'label' ) => array( '8001' => 'Delete me' ),
			$this->field( 'date' ) => array( '8001' => '2027-01-17' ),
			$this->field( 'lock' ) => array( '8001' => '0' ),
		);

		$panel->save(
			$settings,
			array(
				$this->field( 'number' ) => array(),
			)
		);

		$store = $this->reload_global_store();
		$this->assertSame( array(), $store->get_field( $this->field( 'number' ) ) );
		$this->assertSame( array(), $store->load()['posts'] );
	}

	public function test_settings_user_keeps_locked_events_when_other_rows_are_deleted() {
		$writer = $this->global_writer();
		$writer->save_field(
			$this->field( 'number' ),
			array(
				'8002' => '1',
				'8003' => '1',
			)
		);
		$writer->save_field(
			$this->field( 'label' ),
			array(
				'8002' => 'Locked row',
				'8003' => 'Open row',
			)
		);
		$writer->save_field(
			$this->field( 'date' ),
			array(
				'8002' => '2027-01-18',
				'8003' => '2027-01-19',
			)
		);
		$writer->save_field(
			$this->field( 'lock' ),
			array(
				'8002' => '1',
				'8003' => '0',
			)
		);
		$this->assertSame(
			array(
				'8002' => '1',
				'8003' => '0',
			),
			get_option( $this->field( 'lock' ) )
		);

		$editor_id = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor_id );

		$panel = new sandmanjp\ReallySimpleCalendar\Admin\Panel\event();
		$settings = array(
			$this->field( 'number' ) => array(
				'8002' => '1',
				'8003' => '1',
			),
			$this->field( 'label' ) => array(
				'8002' => 'Locked row',
				'8003' => 'Open row',
			),
			$this->field( 'date' ) => array(
				'8002' => '2027-01-18',
				'8003' => '2027-01-19',
			),
			$this->field( 'lock' ) => array(
				'8002' => '1',
				'8003' => '0',
			),
		);

		$panel->save(
			$settings,
			array(
				$this->field( 'number' ) => array( '8002' => '1' ),
				$this->field( 'label' ) => array( '8002' => 'Locked row' ),
				$this->field( 'date' ) => array( '8002' => '2027-01-18' ),
			)
		);

		$store = $this->reload_global_store();
		$numbers = $store->get_field( $this->field( 'number' ) );
		$this->assertArrayHasKey( '8002', $numbers );
		$this->assertArrayNotHasKey( '8003', $numbers );
		$this->assertSame( 'Locked row', $store->get_field( $this->field( 'label' ) )['8002'] );
	}

	private function save_sample_event( $label, $date ) {
		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '8001' => '1' ) );
		$writer->save_field( $this->field( 'label' ), array( '8001' => $label ) );
		$writer->save_field( $this->field( 'date' ), array( '8001' => $date ) );
	}

	private function january_view( $args = array() ) {
		return array_merge(
			array(
				SMJP_RS_CALENDAR . '_type' => 'month',
				SMJP_RS_CALENDAR . '_from' => 'date',
				SMJP_RS_CALENDAR . '_from_date' => '2027-01-01',
				SMJP_RS_CALENDAR . '_period' => 'date',
				SMJP_RS_CALENDAR . '_period_date' => '2027-01-31',
			),
			$args
		);
	}
}
