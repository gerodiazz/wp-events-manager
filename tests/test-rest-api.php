<?php
/**
 * Tests: REST API – events endpoint and RSVP endpoint.
 *
 * @package WP_Events_Manager
 */

use WPEM\RSVP;

class Test_REST_API extends WP_Test_REST_TestCase {

	private \WP_REST_Server $server;
	private int $event_id;
	private int $admin_id;

	public function set_up(): void {
		parent::set_up();

		RSVP::create_table();
		global $wp_rest_server;
		$this->server = $wp_rest_server = new \WP_REST_Server();
		do_action( 'rest_api_init' );

		$this->admin_id = self::factory()->user->create( [ 'role' => 'administrator' ] );

		$this->event_id = self::factory()->post->create( [
			'post_type'   => 'event',
			'post_status' => 'publish',
			'post_title'  => 'Test Event',
		] );

		update_post_meta( $this->event_id, '_wpem_start_date', '2099-12-31' );
		update_post_meta( $this->event_id, '_wpem_venue',      'Test Venue' );
	}

	public function tear_down(): void {
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}wpem_rsvps" );
		wp_delete_post( $this->event_id, true );
		parent::tear_down();
	}

	// ── GET /wpem/v1/events ────
	// ───

	public function test_events_endpoint_is_accessible(): void {
		$request  = new \WP_REST_Request( 'GET', '/wpem/v1/events' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
	}

	public function test_events_endpoint_returns_published_events(): void {
		$request  = new \WP_REST_Request( 'GET', '/wpem/v1/events' );
		$response = $this->server->dispatch( $request );
		$data     = $response->get_data();

		$ids = array_column( $data, 'id' );
		$this->assertContains( $this->event_id, $ids );
	}

	public function test_events_response_contains_expected_fields(): void {
		$request  = new \WP_REST_Request( 'GET', '/wpem/v1/events' );
		$response = $this->server->dispatch( $request );
		$data     = $response->get_data();

		$event = current( array_filter( $data, fn( $e ) => $e['id'] === $this->event_id ) );

		$this->assertArrayHasKey( 'start_date',  $event );
		$this->assertArrayHasKey( 'venue',       $event );
		$this->assertArrayHasKey( 'rsvp_count',  $event );
		$this->assertSame( 'Test Venue', $event['venue'] );
	}

	public function test_draft_events_are_not_returned(): void {
		$draft_id = self::factory()->post->create( [
			'post_type'   => 'event',
			'post_status' => 'draft',
		] );

		$request  = new \WP_REST_Request( 'GET', '/wpem/v1/events' );
		$response = $this->server->dispatch( $request );
		$data     = $response->get_data();

		$ids = array_column( $data, 'id' );
		$this->assertNotContains( $draft_id, $ids );

		wp_delete_post( $draft_id, true );
	}

	public function test_per_page_param_is_respected(): void {
		// Create 3 events mass
		for ( $i = 0; $i < 3; $i++ ) {
			self::factory()->post->create( [ 'post_type' => 'event', 'post_status' => 'publish' ] );
		}

		$request = new \WP_REST_Request( 'GET', '/wpem/v1/events' );
		$request->set_param( 'per_page', 2 );
		$response = $this->server->dispatch( $request );

		$this->assertCount( 2, $response->get_data() );
	}

	// ── POST /wpem/v1/events/{id}/rsvp ──────────────────────────

	public function test_can_submit_rsvp_via_rest(): void {
		$request = new \WP_REST_Request( 'POST', "/wpem/v1/events/{$this->event_id}/rsvp" );
		$request->set_param( 'name',  'Jane' );
		$request->set_param( 'email', 'jane@example.com' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 201, $response->get_status() );
		$this->assertSame( 'confirmed', $response->get_data()['status'] );
	}

	public function test_duplicate_rsvp_returns_409(): void {
		RSVP::insert( [
			'event_id' => $this->event_id,
			'user_id'  => 0,
			'name'     => 'Jane',
			'email'    => 'jane@example.com',
			'status'   => 'confirmed',
		] );

		$request = new \WP_REST_Request( 'POST', "/wpem/v1/events/{$this->event_id}/rsvp" );
		$request->set_param( 'name',  'Jane' );
		$request->set_param( 'email', 'jane@example.com' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 409, $response->get_status() );
	}

	public function test_rsvp_to_nonexistent_event_returns_404(): void {
		$request = new \WP_REST_Request( 'POST', '/wpem/v1/events/999999/rsvp' );
		$request->set_param( 'name',  'Nobody' );
		$request->set_param( 'email', 'nobody@example.com' );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 404, $response->get_status() );
	}

	// ── GET /wpem/v1/events/{id}/rsvps (admin only) ───────────────────────

	public function test_rsvp_list_requires_admin(): void {
		wp_set_current_user( 0 ); // sin auth
		$request  = new \WP_REST_Request( 'GET', "/wpem/v1/events/{$this->event_id}/rsvps" );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 403, $response->get_status() );
	}

	public function test_admin_can_retrieve_rsvp_list(): void {
		wp_set_current_user( $this->admin_id );

		RSVP::insert( [
			'event_id' => $this->event_id,
			'user_id'  => 0,
			'name'     => 'Test',
			'email'    => 'test@example.com',
			'status'   => 'confirmed',
		] );

		$request  = new \WP_REST_Request( 'GET', "/wpem/v1/events/{$this->event_id}/rsvps" );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertCount( 1, $response->get_data() );
	}
}
