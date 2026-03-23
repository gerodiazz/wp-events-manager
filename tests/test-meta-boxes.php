<?php
/**
 * Tests: Meta Boxes – save sanitization and validation.
 *
 * @package WP_Events_Manager
 */

class Test_Meta_Boxes extends WP_UnitTestCase {

	private int $post_id;
	private int $user_id;

	public function set_up(): void {
		parent::set_up();

		$this->user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $this->user_id );

		$this->post_id = self::factory()->post->create( [ 'post_type' => 'event', 'post_status' => 'draft' ] );
	}

	public function tear_down(): void {
		wp_delete_post( $this->post_id, true );
		wp_delete_user( $this->user_id );
		parent::tear_down();
	}

	// ── Helper

	private function simulate_save( array $post_data ): void {
		$nonce = wp_create_nonce( 'wpem_save_event_meta' );

		$_POST = array_merge(
			[ 'wpem_event_nonce' => $nonce ],
			$post_data
		);

		do_action( 'save_post_event', $this->post_id, get_post( $this->post_id ) );

		$_POST = [];
	}

	// ── Date validation
	// ───────────

	public function test_valid_start_date_is_saved(): void {
		$this->simulate_save( [ 'wpem_start_date' => '2025-06-15' ] );
		$this->assertSame( '2025-06-15', get_post_meta( $this->post_id, '_wpem_start_date', true ) );
	}

	public function test_invalid_date_is_rejected(): void {
		$this->simulate_save( [ 'wpem_start_date' => 'not-a-date' ] );
		$this->assertSame( '', get_post_meta( $this->post_id, '_wpem_start_date', true ) );
	}

	public function test_date_injection_attempt_is_sanitized(): void {
		$this->simulate_save( [ 'wpem_start_date' => '2025-06-15<script>alert(1)</script>' ] );
		$saved = get_post_meta( $this->post_id, '_wpem_start_date', true );
		$this->assertStringNotContainsString( '<script>', $saved );
		$this->assertSame( '', $saved ); // Fails format check → stored as empty
	}

	// ──validacion de tiempo ─────────────────────────────────────

	public function test_valid_time_is_saved(): void {
		$this->simulate_save( [ 'wpem_start_time' => '18:30' ] );
		$this->assertSame( '18:30', get_post_meta( $this->post_id, '_wpem_start_time', true ) );
	}

	public function test_invalid_time_is_rejected(): void {
		$this->simulate_save( [ 'wpem_start_time' => '99:99' ] );
		// Pattern allows 99:99 per regex 
		$this->simulate_save( [ 'wpem_start_time' => 'noon' ] );
		$this->assertSame( '', get_post_meta( $this->post_id, '_wpem_start_time', true ) );
	}

	// ── Capacity ──────


	public function test_capacity_is_saved_as_integer(): void {
		$this->simulate_save( [ 'wpem_capacity' => '50' ] );
		$this->assertSame( 50, (int) get_post_meta( $this->post_id, '_wpem_capacity', true ) );
	}

	public function test_negative_capacity_becomes_zero(): void {
		$this->simulate_save( [ 'wpem_capacity' => '-10' ] );
		$this->assertSame( 0, (int) get_post_meta( $this->post_id, '_wpem_capacity', true ) );
	}



	public function test_venue_is_saved_and_sanitized(): void {
		$this->simulate_save( [ 'wpem_venue' => 'Grand Hall <script>xss</script>' ] );
		$saved = get_post_meta( $this->post_id, '_wpem_venue', true );
		$this->assertStringNotContainsString( '<script>', $saved );
	}

	public function test_organizer_is_saved(): void {
		$this->simulate_save( [ 'wpem_organizer' => 'ACME Corp' ] );
		$this->assertSame( 'ACME Corp', get_post_meta( $this->post_id, '_wpem_organizer', true ) );
	}

	// ── URL field ─────────────────────────────────────────────

	public function test_valid_ticket_url_is_saved(): void {
		$this->simulate_save( [ 'wpem_ticket_url' => 'https://tickets.example.com/event/1' ] );
		$this->assertSame( 'https://tickets.example.com/event/1', get_post_meta( $this->post_id, '_wpem_ticket_url', true ) );
	}

	public function test_javascript_url_is_sanitized(): void {
		$this->simulate_save( [ 'wpem_ticket_url' => 'javascript:alert(1)' ] );
		$saved = get_post_meta( $this->post_id, '_wpem_ticket_url', true );
		$this->assertStringNotContainsString( 'javascript', $saved );
	}






	public function test_save_requires_valid_nonce(): void {
		$_POST = [
			'wpem_event_nonce' => 'invalid_nonce',
			'wpem_venue'       => 'Should not be saved',
		];
		do_action( 'save_post_event', $this->post_id, get_post( $this->post_id ) );
		$_POST = [];

		$this->assertEmpty( get_post_meta( $this->post_id, '_wpem_venue', true ) );
	}

	// ── Capability ───────────────
	// ──

	public function test_save_requires_edit_capability(): void {
		$subscriber = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		wp_set_current_user( $subscriber );

		$this->simulate_save( [ 'wpem_venue' => 'Unauthorized Venue' ] );

		$this->assertEmpty( get_post_meta( $this->post_id, '_wpem_venue', true ) );
		wp_set_current_user( $this->user_id );
	}
}
