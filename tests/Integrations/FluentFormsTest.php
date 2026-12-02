<?php
/**
 * @package Caputchin\WP
 */

namespace Caputchin\WP\Tests\Integrations;

use Brain\Monkey;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Caputchin\WP\Integrations\FluentForms;
use PHPUnit\Framework\TestCase;

/**
 * Fluent Forms posts its fields url-encoded inside $_POST['data'] and hands the
 * parsed, whitelisted fields to its validation filter, so the adapter must read
 * the token from there (CAP-647).
 */
final class FluentFormsTest extends TestCase {

	private const SECRET = 'cpt_sec_test';

	/**
	 * The token sent to siteverify by the last stubbed request, or null.
	 *
	 * @var string|null
	 */
	private $sent_token;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$_POST            = array();
		$this->sent_token = null;
		Functions\when( 'get_option' )->justReturn(
			array(
				'secret'       => self::SECRET,
				'integrations' => array( 'fluent_forms' => true ),
			)
		);
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"success":true}' );
		Functions\when( 'wp_remote_post' )->alias(
			function ( $url, $args ) {
				$this->sent_token = json_decode( $args['body'], true )['response'];
				return array( 'body' => '{"success":true}' );
			}
		);
	}

	protected function tearDown(): void {
		$_POST = array();
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_hooks_whitelist_the_token_and_read_the_parsed_form_data(): void {
		$adapter = new FluentForms();
		Filters\expectAdded( 'fluentform/white_listed_fields' )->once()->with( array( $adapter, 'allow_token_field' ) );
		// Two accepted args: without the parsed form data every submit fails closed (CAP-647).
		Filters\expectAdded( 'fluentform/validation_errors' )->once()->with( array( $adapter, 'validate' ), 10, 2 );
		Filters\expectAdded( 'fluentform/insert_response_data' )->once()->with( array( $adapter, 'drop_token_field' ) );
		$adapter->hooks();
		$this->assertSame( 10, has_filter( 'fluentform/validation_errors', array( $adapter, 'validate' ) ) );
	}

	public function test_token_in_parsed_form_data_passes_without_a_top_level_post_field(): void {
		// The request shape Fluent Forms sends: no top-level caputchin-token key.
		$_POST = array(
			'action'  => 'fluentform_submit',
			'form_id' => '3',
			'data'    => 'names%5Bfirst_name%5D=Ada&caputchin-token=tok.from.data',
		);

		$errors = ( new FluentForms() )->validate( array(), array( 'caputchin-token' => 'tok.from.data' ) );

		$this->assertSame( array(), $errors );
		$this->assertSame( 'tok.from.data', $this->sent_token );
	}

	public function test_missing_token_blocks_the_submission_without_a_network_call(): void {
		$errors = ( new FluentForms() )->validate( array(), array( 'email' => 'a@example.test' ) );

		$this->assertSame(
			array( 'caputchin-token' => array( 'Please complete the verification challenge before submitting.' ) ),
			$errors
		);
		$this->assertNull( $this->sent_token );
	}

	public function test_non_string_token_is_treated_as_missing(): void {
		$errors = ( new FluentForms() )->validate( array(), array( 'caputchin-token' => array( 'x' ) ) );

		$this->assertArrayHasKey( 'caputchin-token', $errors );
		$this->assertNull( $this->sent_token );
	}

	public function test_failed_verification_keeps_existing_errors(): void {
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"success":false,"error-codes":["timeout-or-duplicate"]}' );

		$errors = ( new FluentForms() )->validate(
			array( 'email' => array( 'Email is required' ) ),
			array( 'caputchin-token' => 'spent' )
		);

		$this->assertSame( array( 'Email is required' ), $errors['email'] );
		$this->assertSame(
			array( 'Your verification expired or was already used. Please try again.' ),
			$errors['caputchin-token']
		);
	}

	public function test_allow_token_field_adds_the_token_to_the_whitelist(): void {
		$fields = ( new FluentForms() )->allow_token_field( array( 'g-recaptcha-response' ) );

		$this->assertSame( array( 'g-recaptcha-response', 'caputchin-token' ), $fields );
	}

	public function test_drop_token_field_keeps_the_token_out_of_the_stored_entry(): void {
		$data = ( new FluentForms() )->drop_token_field(
			array(
				'email'           => 'a@example.test',
				'caputchin-token' => 'tok',
			)
		);

		$this->assertSame( array( 'email' => 'a@example.test' ), $data );
	}
}
