<?php
/**
 * Creating, updating, pruning, and missing keys in event_writer.
 */

class Test_Event_Writer extends RSC_UnitTestCase {

	public function test_save_number_creates_event_posts() {
		$writer = $this->global_writer();

		$changed = $writer->save_field(
			$this->field( 'number' ),
			array(
				'1001' => '1',
				'1002' => '1',
			)
		);

		$this->assertTrue( $changed );

		$store = $this->reload_global_store();
		$posts = $store->load();

		$this->assertCount( 2, $posts['posts'] );
		$this->assertArrayHasKey( '1001', $posts['posts'] );
		$this->assertArrayHasKey( '1002', $posts['posts'] );
		$this->assertSame( '1', $store->get_field( $this->field( 'number' ) )['1001'] );
		$this->assertSame( SMJP_RSC_GLOBAL_EVENT, get_post_type( $posts['posts']['1001'] ) );
		$this->assertSame( '1001', get_post_meta( $posts['posts']['1001'], '_smjp_rs_event_key', true ) );
	}

	public function test_save_number_does_not_recreate_existing_keys() {
		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '1001' => '1' ) );
		$first_id = $this->reload_global_store()->load()['posts']['1001'];

		$changed = $this->global_writer()->save_field( $this->field( 'number' ), array( '1001' => '1' ) );

		$this->assertFalse( $changed );
		$this->assertSame( $first_id, $this->reload_global_store()->load()['posts']['1001'] );
	}

	public function test_create_event_stores_every_field() {
		$created = $this->global_writer()->create_event(
			'2001',
			array(
				$this->field( 'label' )  => 'Created event',
				$this->field( 'date' )   => '2027-03-01',
				$this->field( 'last' )   => '2027-03-03',
				$this->field( 'repeat' ) => array( '1', '3' ),
				$this->field( 'class' )  => 'meeting',
			)
		);

		$this->assertTrue( $created );

		$store = $this->reload_global_store();
		$this->assertSame( 'Created event', $store->get_field( $this->field( 'label' ) )['2001'] );
		$this->assertSame( '2027-03-01', $store->get_field( $this->field( 'date' ) )['2001'] );
		$this->assertSame( '2027-03-03', $store->get_field( $this->field( 'last' ) )['2001'] );
		$this->assertSame( array( '1', '3' ), $store->get_field( $this->field( 'repeat' ) )['2001'] );
		$this->assertSame( 'meeting', $store->get_field( $this->field( 'class' ) )['2001'] );

		$post_id = $store->load()['posts']['2001'];
		$this->assertSame( 'Created event', get_post_field( 'post_title', $post_id ) );
	}

	public function test_create_event_rejects_an_existing_key() {
		$this->global_writer()->save_field( $this->field( 'number' ), array( '2001' => '1' ) );

		$this->assertFalse(
			$this->global_writer()->create_event(
				'2001',
				array( $this->field( 'label' ) => 'Duplicate' )
			)
		);
	}

	public function test_update_writes_normalized_values() {
		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '3001' => '1' ) );

		$this->assertTrue( $writer->save_field( $this->field( 'label' ), array( '3001' => 'Updated' ) ) );
		$this->assertTrue( $writer->save_field( $this->field( 'date' ), array( '3001' => 'not-a-date' ) ) );
		$this->assertTrue(
			$writer->save_field(
				$this->field( 'repeat' ),
				array( '3001' => array( '4', '4', '9', '1' ) )
			)
		);
		$this->assertTrue(
			$writer->save_field(
				$this->field( 'exclude' ),
				array( '3001' => array( '2027-04-02', 'bad', '2027-04-01', '2027-04-02' ) )
			)
		);

		$store = $this->reload_global_store();
		$this->assertSame( 'Updated', $store->get_field( $this->field( 'label' ) )['3001'] );
		$this->assertSame( '', $store->get_field( $this->field( 'date' ) )['3001'] );
		$this->assertSame( array( '1', '4' ), $store->get_field( $this->field( 'repeat' ) )['3001'] );
		$this->assertSame( array( '2027-04-01', '2027-04-02' ), $store->get_field( $this->field( 'exclude' ) )['3001'] );
		$this->assertSame( 'Updated', get_post_field( 'post_title', $store->load()['posts']['3001'] ) );
	}

	public function test_update_moves_an_end_date_that_is_before_the_start() {
		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '3002' => '1' ) );
		$writer->save_field( $this->field( 'date' ), array( '3002' => '2027-05-10' ) );
		$writer->save_field( $this->field( 'last' ), array( '3002' => '2027-05-08' ) );

		$store = $this->reload_global_store();
		$this->assertSame( '2027-05-10', $store->get_field( $this->field( 'last' ) )['3002'] );
	}

	public function test_update_keeps_an_empty_end_date() {
		$writer = $this->global_writer();
		$writer->save_field( $this->field( 'number' ), array( '3003' => '1' ) );
		$writer->save_field( $this->field( 'date' ), array( '3003' => '2027-05-10' ) );
		$writer->save_field( $this->field( 'last' ), array( '3003' => '' ) );

		$store = $this->reload_global_store();
		$this->assertSame( '', $store->get_field( $this->field( 'last' ) )['3003'] );
	}

	public function test_prune_deletes_events_missing_from_the_number_map() {
		$writer = $this->global_writer();
		$writer->save_field(
			$this->field( 'number' ),
			array(
				'4001' => '1',
				'4002' => '1',
			)
		);
		$writer->save_field(
			$this->field( 'label' ),
			array(
				'4001' => 'Keep',
				'4002' => 'Gone',
			)
		);
		$gone_id = $this->reload_global_store()->load()['posts']['4002'];

		$changed = $this->global_writer()->save_field( $this->field( 'number' ), array( '4001' => '1' ) );

		$this->assertTrue( $changed );

		$store = $this->reload_global_store();
		$posts = $store->load()['posts'];
		$this->assertArrayHasKey( '4001', $posts );
		$this->assertArrayNotHasKey( '4002', $posts );
		$this->assertSame( 'Keep', $store->get_field( $this->field( 'label' ) )['4001'] );
		$this->assertNull( get_post( $gone_id ) );
	}

	public function test_prune_deletes_every_event_when_the_number_map_is_empty() {
		$writer = $this->global_writer();
		$writer->save_field(
			$this->field( 'number' ),
			array(
				'4101' => '1',
				'4102' => '1',
			)
		);
		$first_id = $this->reload_global_store()->load()['posts']['4101'];
		$second_id = $this->reload_global_store()->load()['posts']['4102'];

		$changed = $this->global_writer()->save_field( $this->field( 'number' ), array() );

		$this->assertTrue( $changed );
		$this->assertSame( array(), $this->reload_global_store()->load()['posts'] );
		$this->assertNull( get_post( $first_id ) );
		$this->assertNull( get_post( $second_id ) );
	}

	public function test_save_number_without_prune_keeps_missing_keys() {
		$writer = $this->global_writer();
		$writer->save_field(
			$this->field( 'number' ),
			array(
				'4001' => '1',
				'4002' => '1',
			)
		);

		$changed = $this->global_writer()->save_field(
			$this->field( 'number' ),
			array( '4003' => '1' ),
			false
		);

		$this->assertTrue( $changed );

		$posts = $this->reload_global_store()->load()['posts'];
		$this->assertArrayHasKey( '4001', $posts );
		$this->assertArrayHasKey( '4002', $posts );
		$this->assertArrayHasKey( '4003', $posts );
	}

	public function test_missing_keys_on_other_fields_leave_existing_values() {
		$writer = $this->global_writer();
		$writer->save_field(
			$this->field( 'number' ),
			array(
				'5001' => '1',
				'5002' => '1',
			)
		);
		$writer->save_field(
			$this->field( 'label' ),
			array(
				'5001' => 'First',
				'5002' => 'Second',
			)
		);
		$writer->save_field(
			$this->field( 'date' ),
			array(
				'5001' => '2027-06-01',
				'5002' => '2027-06-02',
			)
		);

		$changed = $this->global_writer()->save_field( $this->field( 'label' ), array( '5001' => 'First updated' ) );

		$this->assertTrue( $changed );

		$store = $this->reload_global_store();
		$this->assertSame( 'First updated', $store->get_field( $this->field( 'label' ) )['5001'] );
		$this->assertSame( 'Second', $store->get_field( $this->field( 'label' ) )['5002'] );
		$this->assertSame( '2027-06-02', $store->get_field( $this->field( 'date' ) )['5002'] );
		$this->assertCount( 2, $store->load()['posts'] );
	}

	public function test_missing_post_keys_are_not_created_by_non_number_fields() {
		$changed = $this->global_writer()->save_field( $this->field( 'label' ), array( '6001' => 'No post yet' ) );

		$this->assertFalse( $changed );
		$this->assertSame( array(), $this->reload_global_store()->load()['posts'] );
	}

	public function test_unknown_field_is_rejected() {
		$this->assertFalse( $this->global_writer()->save_field( 'smjp_rs_calendar_view_type', array( '7001' => 'month' ) ) );
	}
}
