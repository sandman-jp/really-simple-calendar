<?php
/**
 * Display-name checks in SaveEvents::validate_labels().
 */

use sandmanjp\ReallySimpleCalendar\Application\SaveEvents;

class Test_Save_Events extends RSC_UnitTestCase {

	public function test_blank_label_helper() {
		$this->assertTrue( SaveEvents::is_blank_label( '' ) );
		$this->assertTrue( SaveEvents::is_blank_label( '   ' ) );
		$this->assertTrue( SaveEvents::is_blank_label( "\u{3000}" ) );
		$this->assertTrue( SaveEvents::is_blank_label( "\u{00A0}" ) );
		$this->assertTrue( SaveEvents::is_blank_label( array( 'Meeting' ) ) );
		$this->assertFalse( SaveEvents::is_blank_label( 'Meeting' ) );
		$this->assertFalse( SaveEvents::is_blank_label( '  Meet  ' ) );
	}

	public function test_valid_labels_are_returned() {
		$data = $this->event_form(
			array(
				'8001' => array(
					'number' => '1',
					'label'  => 'Morning yoga',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertSame( $data, $result );
	}

	public function test_blank_display_name_is_rejected() {
		$data = $this->event_form(
			array(
				'8001' => array(
					'number' => '1',
					'label'  => '   ',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertWPError( $result );
		$this->assertSame( SaveEvents::EMPTY_LABEL, $result->get_error_code() );
	}

	public function test_unused_starter_row_is_dropped() {
		$data = $this->event_form(
			array(
				'8001' => array(
					'number' => '1',
					'label'  => 'Kept',
				),
				'8002' => array(
					'number' => '',
					'label'  => '',
					'date'   => '',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertIsArray( $result );
		$this->assertArrayHasKey( '8001', $result[ $this->field( 'number' ) ] );
		$this->assertArrayNotHasKey( '8002', $result[ $this->field( 'number' ) ] );
		$this->assertArrayNotHasKey( '8002', $result[ $this->field( 'label' ) ] );
	}

	public function test_started_empty_number_row_is_kept_as_an_event() {
		$data = $this->event_form(
			array(
				'8003' => array(
					'number' => '',
					'label'  => 'New row',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertIsArray( $result );
		$this->assertSame( '1', $result[ $this->field( 'number' ) ]['8003'] );
	}

	public function test_saved_locked_event_skips_blank_label() {
		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '9001' => '1' ) );
		$writer->save_field( $this->field( 'label' ), array( '9001' => 'Locked event' ) );
		$writer->save_field( $this->field( 'lock' ), array( '9001' => '1' ) );
		$this->reset_event_stores();

		$data = $this->event_form(
			array(
				'9001' => array(
					'number' => '1',
					'label'  => '',
					'lock'   => '1',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertIsArray( $result );
	}

	public function test_unlocked_saved_event_requires_a_label() {
		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '9001' => '1' ) );
		$writer->save_field( $this->field( 'label' ), array( '9001' => 'Locked event' ) );
		$writer->save_field( $this->field( 'lock' ), array( '9001' => '1' ) );
		$this->reset_event_stores();

		$data = $this->event_form(
			array(
				'9001' => array(
					'number' => '1',
					'label'  => '',
					'lock'   => '0',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertWPError( $result );
		$this->assertSame( SaveEvents::EMPTY_LABEL, $result->get_error_code() );
	}

	public function test_non_digit_keys_are_ignored() {
		$data = $this->event_form(
			array(
				'abc' => array(
					'number' => '1',
					'label'  => '',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertIsArray( $result );
	}

	public function test_calendar_common_event_rows_are_skipped() {
		$this->load_multi_calendar();

		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '9101' => '1' ) );
		$writer->save_field( $this->field( 'label' ), array( '9101' => 'Common event' ) );
		$this->reset_event_stores();

		$calendar_id = self::factory()->post->create(
			array(
				'post_type'   => SMJP_RS_CALENDAR,
				'post_status' => 'publish',
			)
		);

		$data = $this->event_form(
			array(
				'9101' => array(
					'number' => '1',
					'label'  => '',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data, $calendar_id );

		$this->assertIsArray( $result );
	}

	public function test_image_custom_label_requires_an_image() {
		$this->load_custom_label();
		update_option( SMJP_RS_CALENDAR . '_custom_label_type', array( '12' => 'image' ) );

		$data = $this->event_form(
			array(
				'9201' => array(
					'number'                 => '1',
					'label'                  => '',
					'custom_label_selected'  => '12',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertWPError( $result );
		$this->assertSame( SaveEvents::EMPTY_IMAGE, $result->get_error_code() );
	}

	public function test_time_custom_label_rejects_an_end_before_the_start() {
		$this->load_custom_label();
		update_option( SMJP_RS_CALENDAR . '_custom_label_type', array( '13' => 'time' ) );

		$data = $this->event_form(
			array(
				'9202' => array(
					'number'                => '1',
					'label'                 => '{"time_start":"10:00","time_end":"09:00"}',
					'custom_label_selected' => '13',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertWPError( $result );
		$this->assertSame( SaveEvents::END_BEFORE_START, $result->get_error_code() );
	}

	public function test_pair_whose_first_child_is_a_time_field() {
		$this->enable_pair_label(
			'14',
			array(
				'first'  => array(
					'type'    => 'time',
					'choices' => '',
				),
				'second' => array(
					'type'    => 'textfield',
					'choices' => '',
				),
			)
		);

		$data = $this->event_form(
			array(
				'9203' => array(
					'number'                => '1',
					'label'                 => array(
						'pair_first'  => array(
							'time_start' => '09:00',
							'time_end'   => '10:00',
						),
						'pair_second' => 'Hall',
					),
					'custom_label_selected' => '14',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertIsArray( $result );
	}

	public function test_pair_whose_second_child_is_a_time_field() {
		$this->enable_pair_label(
			'15',
			array(
				'first'  => array(
					'type'    => 'textfield',
					'choices' => '',
				),
				'second' => array(
					'type'    => 'time',
					'choices' => '',
				),
			)
		);

		$data = $this->event_form(
			array(
				'9204' => array(
					'number'                => '1',
					'label'                 => array(
						'pair_first'  => 'Hall',
						'pair_second' => array(
							'time_start' => '09:00',
							'time_end'   => '10:00',
						),
					),
					'custom_label_selected' => '15',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertIsArray( $result );
	}

	public function test_nested_pair_containing_a_time_field() {
		$this->enable_pair_label(
			'16',
			array(
				'first'  => array(
					'type'   => 'pair',
					'first'  => array(
						'type'    => 'time',
						'choices' => '',
					),
					'second' => array(
						'type'    => 'textfield',
						'choices' => '',
					),
				),
				'second' => array(
					'type'    => 'textfield',
					'choices' => '',
				),
			)
		);

		$data = $this->event_form(
			array(
				'9205' => array(
					'number'                => '1',
					'label'                 => array(
						'pair_first'  => array(
							'pair_first'  => array(
								'time_start' => '09:00',
								'time_end'   => '10:00',
							),
							'pair_second' => 'Room A',
						),
						'pair_second' => 'Hall',
					),
					'custom_label_selected' => '16',
				),
			)
		);

		$result = SaveEvents::validate_labels( $data );

		$this->assertIsArray( $result );
	}

	public function test_nested_time_field_rejects_an_end_before_the_start_including_overnight() {
		$this->enable_pair_label(
			'16',
			array(
				'first'  => array(
					'type'   => 'pair',
					'first'  => array(
						'type'    => 'time',
						'choices' => '',
					),
					'second' => array(
						'type'    => 'textfield',
						'choices' => '',
					),
				),
				'second' => array(
					'type'    => 'textfield',
					'choices' => '',
				),
			)
		);

		$same_day = $this->event_form(
			array(
				'9206' => array(
					'number'                => '1',
					'label'                 => array(
						'pair_first'  => array(
							'pair_first'  => array(
								'time_start' => '10:00',
								'time_end'   => '09:00',
							),
							'pair_second' => 'Room A',
						),
						'pair_second' => 'Hall',
					),
					'custom_label_selected' => '16',
				),
			)
		);
		$overnight = $this->event_form(
			array(
				'9207' => array(
					'number'                => '1',
					'label'                 => array(
						'pair_first'  => array(
							'pair_first'  => array(
								'time_start' => '22:00',
								'time_end'   => '06:00',
							),
							'pair_second' => 'Room A',
						),
						'pair_second' => 'Hall',
					),
					'custom_label_selected' => '16',
				),
			)
		);

		$same_day_result  = SaveEvents::validate_labels( $same_day );
		$overnight_result = SaveEvents::validate_labels( $overnight );

		$this->assertWPError( $same_day_result );
		$this->assertSame( SaveEvents::END_BEFORE_START, $same_day_result->get_error_code() );
		$this->assertWPError( $overnight_result );
		$this->assertSame( SaveEvents::END_BEFORE_START, $overnight_result->get_error_code() );
	}

	public function test_time_field_same_start_and_end_succeeds() {
		$result = $this->validate_time_label( '9208', '09:00', '09:00' );

		$this->assertIsArray( $result );
	}

	public function test_time_field_empty_end_succeeds() {
		$result = $this->validate_time_label( '9209', '09:00', '' );

		$this->assertIsArray( $result );
	}

	public function test_time_field_later_end_succeeds() {
		$result = $this->validate_time_label( '9210', '09:00', '10:00' );

		$this->assertIsArray( $result );
	}

	public function test_time_field_overnight_range_fails() {
		$result = $this->validate_time_label( '9211', '22:00', '06:00' );

		$this->assertWPError( $result );
		$this->assertSame( SaveEvents::END_BEFORE_START, $result->get_error_code() );
	}

	public function test_time_field_empty_start_fails() {
		$result = $this->validate_time_label( '9212', '', '10:00' );

		$this->assertWPError( $result );
		$this->assertSame( SaveEvents::EMPTY_LABEL, $result->get_error_code() );
	}

	/**
	 * @param string $key
	 * @param string $start
	 * @param string $end
	 * @return array|\WP_Error
	 */
	private function validate_time_label( $key, $start, $end ) {
		$this->load_custom_label();
		update_option( SMJP_RS_CALENDAR . '_custom_label_type', array( '13' => 'time' ) );

		$data = $this->event_form(
			array(
				$key => array(
					'number'                => '1',
					'label'                 => array(
						'time_start' => $start,
						'time_end'   => $end,
					),
					'custom_label_selected' => '13',
				),
			)
		);

		return SaveEvents::validate_labels( $data );
	}

	/**
	 * @param string $cl_id
	 * @param array  $config
	 */
	private function enable_pair_label( $cl_id, $config ) {
		$this->load_custom_label();
		update_option( SMJP_RS_CALENDAR . '_custom_label_type', array( $cl_id => 'pair' ) );
		update_option( SMJP_RS_CALENDAR . '_custom_label_pair', array( $cl_id => $config ) );
	}

	private function load_custom_label() {
		if ( ! defined( 'SMJP_RSC_CL_DIR' ) ) {
			require_once SMJP_RSC_DIR . '/extensions/custom-label/custom-label.php';
		}
	}

	private function load_multi_calendar() {
		if ( ! post_type_exists( SMJP_RS_CALENDAR ) ) {
			register_post_type( SMJP_RS_CALENDAR, array( 'public' => false ) );
		}
		if ( ! post_type_exists( SMJP_RSC_EVENT ) ) {
			register_post_type(
				SMJP_RSC_EVENT,
				array(
					'public'       => false,
					'hierarchical' => false,
				)
			);
		}
	}

	/**
	 * @param array<string, array<string, mixed>> $rows
	 * @return array<string, array<string, mixed>>
	 */
	private function event_form( $rows ) {
		$data = array(
			$this->field( 'number' )                => array(),
			$this->field( 'label' )                 => array(),
			$this->field( 'date' )                  => array(),
			$this->field( 'lock' )                  => array(),
			$this->field( 'custom_label_selected' ) => array(),
		);

		foreach ( $rows as $key => $row ) {
			foreach ( $row as $name => $value ) {
				$data[ $this->field( $name ) ][ $key ] = $value;
			}
		}

		return $data;
	}
}
