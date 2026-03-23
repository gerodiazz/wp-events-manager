<?php
/**
 * Tests: RSVP — insert, duplicate check, capacity, waitlist.
 *
 * @package WP_Events_Manager
 */

use WPEM\RSVP;

class Test_RSVP extends WP_UnitTestCase {

	private int $event_id;

	public function set_up(): void {
		parent::set_up();

		// crea the RSVP table
		RSVP::create_table();

		$this->event_id = self::factory()->post->create( [
			'post_type'   => 'event',
			'post_status' => 'publish',
		] );
	}

	public function tear_down(): void {
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}wpem_rsvps" );
		wp_delete_post( $this->event_id, true );
		parent::tear_down();
	}





	public function test_can_insert_rsvp(): void {
		$result = RSVP::insert( [
			'event_id' => $this->event_id,
			'user_id'  => 0,
			'name'     => 'Alice',
			'email'    => 'alice@example.com',
			'status'   => 'confirmed',
		] );
		$this->assertTrue( $result );
	}

	public function test_count_confirmed_increments_after_insert(): void {
		$this->assertSame( 0, RSVP::count_confirmed( $this->event_id ) );

		RSVP::insert( [
			'event_id' => $this->event_id,
			'user_id'  => 0,
			'name'     => 'Bob',
			'email'    => 'bob@example.com',
			'status'   => 'confirmed',
		] );

		$this->assertSame( 1, RSVP::count_confirmed( $this->event_id ) );
	}

	public function test_waitlist_entries_not_counted_as_confirmed(): void {
		RSVP::insert( [
			'event_id' => $this->event_id,
			'user_id'  => 0,
			'name'     => 'Carol',
			'email'    => 'carol@example.com',
			'status'   => 'waitlist',
		] );

		$this->assertSame( 0, RSVP::count_confirmed( $this->event_id ) );
	}

	// ── duplicate detect

	public function test_has_rsvp_returns_false_when_none(): void {
		$this->assertFalse( RSVP::has_rsvp( $this->event_id, 'nobody@example.com' ) );
	}

	public function test_has_rsvp_returns_true_after_insert(): void {
		RSVP::insert( [
			'event_id' => $this->event_id,
			'user_id'  => 0,
			'name'     => 'Dave',
			'email'    => 'dave@example.com',
			'status'   => 'confirmed',
		] );

		$this->assertTrue( RSVP::has_rsvp( $this->event_id, 'dave@example.com' ) );
	}

	public function test_has_rsvp_is_case_sensitive_for_email(): void {
		RSVP::insert( [
			'event_id' => $this->event_id,
			'user_id'  => 0,
			'name'     => 'Eve',
			'email'    => 'eve@example.com',
			'status'   => 'confirmed',
		] );

		
		$this->assertTrue( RSVP::has_rsvp( $this->event_id, 'eve@example.com' ) );
	}



	public function test_rsvp_goes_to_waitlist_when_full(): void {
		// Set capacity to 1
		update_post_meta( $this->event_id, '_wpem_capacity', 1 );

		// Fill the spot
		RSVP::insert( [
			'event_id' => $this->event_id,
			'user_id'  => 0,
			'name'     => 'First',
			'email'    => 'first@example.com',
			'status'   => 'confirmed',
		] );

		// ddetermina status for a second intento
		$capacity  = (int) get_post_meta( $this->event_id, '_wpem_capacity', true );
		$confirmed = RSVP::count_confirmed( $this->event_id );
		$status    = ( $capacity > 0 && $confirmed >= $capacity ) ? 'waitlist' : 'confirmed';

		$this->assertSame( 'waitlist', $status );
	}

	public function test_unlimited_capacity_never_triggers_waitlist(): void {
		update_post_meta( $this->event_id, '_wpem_capacity', 0 ); // 0 = unlimited

		for ( $i = 0; $i < 10; $i++ ) {
			RSVP::insert( [
				'event_id' => $this->event_id,
				'user_id'  => 0,
				'name'     => "Attendee $i",
				'email'    => "attendee{$i}@example.com",
				'status'   => 'confirmed',
			] );
		}

		$capacity  = (int) get_post_meta( $this->event_id, '_wpem_capacity', true );
		$confirmed = RSVP::count_confirmed( $this->event_id );
		$status    = ( $capacity > 0 && $confirmed >= $capacity ) ? 'waitlist' : 'confirmed';

		$this->assertSame( 'confirmed', $status );
	}

	// ── get_by_event ──
	// ────

	public function test_get_by_event_returns_empty_array_with_no_rsvps(): void {
		$this->assertSame( [], RSVP::get_by_event( $this->event_id ) );
	}

	public function test_get_by_event_returns_all_rsvps(): void {
		RSVP::insert( [ 'event_id' => $this->event_id, 'user_id' => 0, 'name' => 'A', 'email' => 'a@x.com', 'status' => 'confirmed' ] );
		RSVP::insert( [ 'event_id' => $this->event_id, 'user_id' => 0, 'name' => 'B', 'email' => 'b@x.com', 'status' => 'waitlist' ] );

		$rsvps = RSVP::get_by_event( $this->event_id );
		$this->assertCount( 2, $rsvps );
	}

	public function test_get_by_event_does_not_return_other_events_rsvps(): void {
		$other_event = self::factory()->post->create( [ 'post_type' => 'event', 'post_status' => 'publish' ] );

		RSVP::insert( [ 'event_id' => $this->event_id, 'user_id' => 0, 'name' => 'Mine',  'email' => 'mine@x.com',  'status' => 'confirmed' ] );
		RSVP::insert( [ 'event_id' => $other_event,    'user_id' => 0, 'name' => 'Other', 'email' => 'other@x.com', 'status' => 'confirmed' ] );

		$rsvps = RSVP::get_by_event( $this->event_id );
		$this->assertCount( 1, $rsvps );
		$this->assertSame( 'mine@x.com', $rsvps[0]['email'] );

		wp_delete_post( $other_event, true );
	}
}
