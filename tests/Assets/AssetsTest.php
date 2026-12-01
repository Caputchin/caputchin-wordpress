<?php
/**
 * @package Caputchin\WP
 */

namespace Caputchin\WP\Tests\Assets;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Caputchin\WP\Assets;
use PHPUnit\Framework\TestCase;

/**
 * The loader registers the configured bundle URL, versioned by the plugin.
 */
final class AssetsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		if ( ! defined( 'CAPUTCHIN_VERSION' ) ) {
			define( 'CAPUTCHIN_VERSION', '9.9.9' );
		}
		if ( ! defined( 'CAPUTCHIN_URL' ) ) {
			define( 'CAPUTCHIN_URL', 'https://example.test/wp-content/plugins/caputchin/' );
		}
		if ( ! defined( 'CAPUTCHIN_WIDGET_SRC' ) ) {
			define( 'CAPUTCHIN_WIDGET_SRC', CAPUTCHIN_URL . 'assets/widget/widget.js' );
		}
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_registers_the_bundle_with_the_plugin_version(): void {
		Functions\when( 'wp_script_is' )->justReturn( false );
		Functions\when( 'wp_style_is' )->justReturn( true );
		Functions\when( 'wp_add_inline_script' )->justReturn( true );
		Functions\expect( 'wp_register_script' )
			->once()
			->with( 'caputchin-widget', CAPUTCHIN_WIDGET_SRC, array(), CAPUTCHIN_VERSION, true );

		Assets::register_assets();
		$this->addToAssertionCount( 1 );
	}

	public function test_turns_off_the_cap_credit_referral_before_the_bundle_runs(): void {
		Functions\when( 'wp_script_is' )->justReturn( false );
		Functions\when( 'wp_style_is' )->justReturn( true );
		Functions\when( 'wp_register_script' )->justReturn( true );
		Functions\expect( 'wp_add_inline_script' )
			->once()
			->with( 'caputchin-widget', 'window.CAP_DISABLE_WIDGET_REF = true;', 'before' );

		Assets::register_assets();
		$this->addToAssertionCount( 1 );
	}

	public function test_bundle_reads_the_referral_switch_on_its_credit_link(): void {
		// Guards a widget re-vendor: if Cap renames the switch, the inline
		// script above silently stops working.
		$bundle = (string) file_get_contents( __DIR__ . '/../../assets/widget/widget.js' );
		$this->assertStringContainsString( 'window.CAP_DISABLE_WIDGET_REF', $bundle );
	}

	public function test_defers_only_the_bundle_tag_not_the_inline_before_script(): void {
		// phpcs:disable WordPress.WP.EnqueuedResources.NonEnqueuedScript -- script_loader_tag fixtures, never output.
		$tag = "<script id=\"caputchin-widget-js-before\">\nwindow.CAP_DISABLE_WIDGET_REF = true;\n</script>\n"
			. "<script id=\"caputchin-widget-js\" src=\"https://example.test/widget.js\"></script>\n";

		$out = ( new Assets() )->add_defer( $tag, 'caputchin-widget' );

		$this->assertStringContainsString( '<script id="caputchin-widget-js-before">', $out );
		$this->assertStringContainsString( '<script defer id="caputchin-widget-js" src=', $out );
		$this->assertSame( $out, ( new Assets() )->add_defer( $out, 'caputchin-widget' ) );
		$this->assertSame( $tag, ( new Assets() )->add_defer( $tag, 'other-handle' ) );
	}

	public function test_leaves_a_tag_deferred_after_its_src_unchanged(): void {
		// WordPress 6.3+ writes src, then id, then defer.
		$tag = "<script src=\"https://example.test/widget.js\" id=\"caputchin-widget-js\" defer data-wp-strategy=\"defer\"></script>\n";

		$this->assertSame( $tag, ( new Assets() )->add_defer( $tag, 'caputchin-widget' ) );
	}

	public function test_defers_a_tag_whose_src_comes_first(): void {
		// WordPress writes src first when no type attribute precedes it.
		$tag = "<script id=\"caputchin-widget-js-before\">\nwindow.CAP_DISABLE_WIDGET_REF = true;\n</script>\n"
			. "<script src=\"https://example.test/widget.js\" id=\"caputchin-widget-js\"></script>\n";

		$out = ( new Assets() )->add_defer( $tag, 'caputchin-widget' );

		$this->assertStringContainsString( '<script id="caputchin-widget-js-before">', $out );
		$this->assertStringContainsString( '<script defer src="https://example.test/widget.js" id="caputchin-widget-js">', $out );
	}

	public function test_a_data_src_attribute_is_not_the_bundle_src(): void {
		$tag = "<script id=\"caputchin-widget-js-before\" data-src=\"x\">\nwindow.CAP_DISABLE_WIDGET_REF = true;\n</script>\n"
			. "<script id=\"caputchin-widget-js\" src=\"https://example.test/widget.js\"></script>\n";

		$out = ( new Assets() )->add_defer( $tag, 'caputchin-widget' );

		$this->assertStringContainsString( '<script id="caputchin-widget-js-before" data-src="x">', $out );
		$this->assertStringContainsString( '<script defer id="caputchin-widget-js" src=', $out );
		// phpcs:enable WordPress.WP.EnqueuedResources.NonEnqueuedScript
	}

	public function test_src_is_filterable(): void {
		Functions\when( 'apply_filters' )->alias(
			function ( $hook, $value ) {
				return 'caputchin_widget_src' === $hook ? 'https://self-hosted.test/widget.js' : $value;
			}
		);
		$this->assertSame( 'https://self-hosted.test/widget.js', Assets::src() );
	}
}
