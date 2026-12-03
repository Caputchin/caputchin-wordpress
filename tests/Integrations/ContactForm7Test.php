<?php
/**
 * @package Caputchin\WP
 */

namespace Caputchin\WP\Tests\Integrations;

use Brain\Monkey;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Caputchin\WP\Integrations\ContactForm7;
use PHPUnit\Framework\TestCase;

/**
 * Contact Form 7 keeps the form on the page after a submit, and each token
 * works once, so the adapter flags the submit response when it checked the
 * token and adds one script per page that then resets the widget (CAP-679).
 */
final class ContactForm7Test extends TestCase {

	private const SECRET = 'cpt_sec_test';

	/**
	 * Inline scripts added by the adapter: [handle, script, position].
	 *
	 * @var array<int,array{0:string,1:string,2:string}>
	 */
	private $inline = array();

	/**
	 * The token sent to siteverify by the last stubbed request, or null.
	 *
	 * @var string|null
	 */
	private $sent_token;

	/**
	 * @param string $sitekey The stored site key ('' = not configured).
	 * @param string $verdict The siteverify response body.
	 */
	private function stub_wordpress( string $sitekey = 'cpt_pub_test', string $verdict = '{"success":true}' ): void {
		Functions\when( 'get_option' )->justReturn(
			array(
				'sitekey'      => $sitekey,
				'secret'       => self::SECRET,
				'integrations' => array( 'cf7' => true ),
			)
		);
		Functions\when( 'esc_attr' )->returnArg( 1 );
		Functions\when( 'wp_script_is' )->justReturn( true );
		Functions\when( 'wp_style_is' )->justReturn( true );
		Functions\when( 'wp_enqueue_script' )->justReturn( null );
		Functions\when( 'wp_enqueue_style' )->justReturn( null );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		Functions\when( 'wp_add_inline_script' )->alias(
			function ( $handle, $script, $position ) {
				$this->inline[] = array( $handle, $script, $position );
				return true;
			}
		);
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( '__' )->returnArg();
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( $verdict );
		Functions\when( 'wp_remote_post' )->alias(
			function ( $url, $args ) use ( $verdict ) {
				$this->sent_token = json_decode( $args['body'], true )['response'];
				return array( 'body' => $verdict );
			}
		);
	}

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$_POST            = array();
		$this->inline     = array();
		$this->sent_token = null;
	}

	protected function tearDown(): void {
		$_POST = array();
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_hooks_append_the_widget_and_check_in_the_spam_filter(): void {
		$this->stub_wordpress();
		$adapter = new ContactForm7();
		Filters\expectAdded( 'wpcf7_form_elements' )->once()->with( array( $adapter, 'append_widget' ) );
		Filters\expectAdded( 'wpcf7_spam' )->once()->with( array( $adapter, 'check' ), 10, 2 );
		Filters\expectAdded( 'wpcf7_feedback_response' )->once()->with( array( $adapter, 'flag_reset' ) );
		$adapter->hooks();
		$this->assertSame( 10, has_filter( 'wpcf7_spam', array( $adapter, 'check' ) ) );
	}

	public function test_widget_uses_the_auto_trigger(): void {
		$this->stub_wordpress();
		$html = ( new ContactForm7() )->append_widget( '<p>fields</p>' );
		$this->assertSame( '<p>fields</p><caputchin-widget sitekey="cpt_pub_test"></caputchin-widget>', $html );
	}

	public function test_reset_script_is_added_once_for_several_forms_on_a_page(): void {
		$this->stub_wordpress();
		$adapter = new ContactForm7();
		$adapter->append_widget( '<p>form one</p>' );
		$adapter->append_widget( '<p>form two</p>' );

		$this->assertCount( 1, $this->inline );
		list( $handle, $script, $position ) = $this->inline[0];
		$this->assertSame( 'caputchin-widget', $handle );
		$this->assertSame( 'after', $position );
		$this->assertStringContainsString( 'document.addEventListener("wpcf7submit"', $script );
		$this->assertStringContainsString( 'r["caputchin_reset"]', $script );
		$this->assertStringContainsString( 'e.target.querySelector("caputchin-widget")', $script );
		$this->assertStringContainsString( 'typeof w.reset==="function"', $script );
	}

	public function test_response_is_flagged_only_when_the_token_was_checked(): void {
		$this->stub_wordpress();
		$adapter = new ContactForm7();
		$this->assertSame( array( 'status' => 'validation_failed' ), $adapter->flag_reset( array( 'status' => 'validation_failed' ) ) );

		$adapter->check( true );
		$this->assertArrayNotHasKey( 'caputchin_reset', $adapter->flag_reset( array( 'status' => 'spam' ) ) );

		$_POST = array( 'caputchin-token' => 'tok.valid' );
		$adapter->check( false );
		$this->assertSame(
			array(
				'status'          => 'mail_sent',
				'caputchin_reset' => true,
			),
			$adapter->flag_reset( array( 'status' => 'mail_sent' ) )
		);
	}

	public function test_missing_token_also_flags_a_reset(): void {
		$this->stub_wordpress();
		$adapter = new ContactForm7();
		$this->assertTrue( $adapter->check( false ) );
		$this->assertTrue( $adapter->flag_reset( array() )['caputchin_reset'] );
	}

	public function test_no_reset_script_without_a_site_key(): void {
		$this->stub_wordpress( '' );
		$html = ( new ContactForm7() )->append_widget( '<p>fields</p>' );
		$this->assertSame( '<p>fields</p>', $html );
		$this->assertCount( 0, $this->inline );
	}

	public function test_valid_token_is_not_spam(): void {
		$this->stub_wordpress();
		$_POST = array( 'caputchin-token' => 'tok.valid' );
		$this->assertFalse( ( new ContactForm7() )->check( false ) );
		$this->assertSame( 'tok.valid', $this->sent_token );
	}

	public function test_expired_token_is_spam(): void {
		$this->stub_wordpress( 'cpt_pub_test', '{"success":false,"error-codes":["timeout-or-duplicate"]}' );
		$_POST = array( 'caputchin-token' => 'tok.expired' );
		$this->assertTrue( ( new ContactForm7() )->check( false ) );
	}

	public function test_missing_token_is_spam_without_calling_siteverify(): void {
		$this->stub_wordpress();
		$this->assertTrue( ( new ContactForm7() )->check( false ) );
		$this->assertNull( $this->sent_token );
	}

	public function test_already_spam_stays_spam(): void {
		$this->stub_wordpress();
		$_POST = array( 'caputchin-token' => 'tok.valid' );
		$this->assertTrue( ( new ContactForm7() )->check( true ) );
		$this->assertNull( $this->sent_token );
	}
}
