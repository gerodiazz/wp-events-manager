<?php
/**
 * Tests: Post Types and Taxonomies registration.
 *
 * @package WP_Events_Manager
 */

class Test_Post_Types extends WP_UnitTestCase {

	// ──registration ───────────────────────────────────────────────────

	public function test_event_post_type_is_registered(): void {
		$this->assertTrue( post_type_exists( 'event' ) );
	}

	public function test_event_post_type_is_public(): void {
		$pto = get_post_type_object( 'event' );
		$this->assertTrue( $pto->public );
	}

	public function test_event_post_type_has_archive(): void {
		$pto = get_post_type_object( 'event' );
		$this->assertTrue( (bool) $pto->has_archive );
	}

	public function test_event_post_type_is_in_rest(): void {
		$pto = get_post_type_object( 'event' );
		$this->assertTrue( $pto->show_in_rest );
	}

	public function test_event_post_type_supports_expected_features(): void {
		$supports = get_all_post_type_supports( 'event' );
		foreach ( [ 'title', 'editor', 'thumbnail', 'excerpt' ] as $feature ) {
			$this->assertArrayHasKey( $feature, $supports, "CPT should support '{$feature}'" );
		}
	}

	// ── taxonomy ──────────────────────────────────────────────

	public function test_event_type_taxonomy_is_registered(): void {
		$this->assertTrue( taxonomy_exists( 'event_type' ) );

	}

	public function test_event_location_taxonomy_is_registered(): void {
		$this->assertTrue( taxonomy_exists( 'event_location' ) );
	}

	public function test_event_type_is_hierarchical(): void {
		$tax = get_taxonomy( 'event_type' );
		$this->assertTrue( $tax->hierarchical );
		
	}

	public function test_event_location_is_not_hierarchical(): void {
		$tax = get_taxonomy( 'event_location' );
		$this->assertFalse( $tax->hierarchical );
	}

	public function test_event_type_is_associated_with_event_cpt(): void {
		$this->assertContains( 'event', get_taxonomy( 'event_type' )->object_type );
	}

	public function test_event_location_is_associated_with_event_cpt(): void {
		$this->assertContains( 'event', get_taxonomy( 'event_location' )->object_type );
	}

	public function test_taxonomies_are_in_rest(): void {
		$this->assertTrue( get_taxonomy( 'event_type' )->show_in_rest );
		$this->assertTrue( get_taxonomy( 'event_location' )->show_in_rest );
	}
}
