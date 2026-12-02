<?php
/**
 * @package Caputchin\WP
 */

namespace Caputchin\WP\Integrations;

use Caputchin\WP\Assets;
use Caputchin\WP\Options;
use Caputchin\WP\Verify\ErrorMessages;
use Caputchin\WP\Verify\Verifier;
use Caputchin\WP\Verify\VerifyResult;
use Caputchin\WP\Widget\WidgetMarkup;

defined( 'ABSPATH' ) || exit;

/**
 * Shared behavior for every form adapter: reading the token, verifying it, and
 * rendering the widget. Subclasses wire the host-specific render and validation
 * hooks.
 */
abstract class AbstractIntegration implements IntegrationInterface {

	/**
	 * Whether this surface is enabled in the plugin settings.
	 */
	protected function enabled(): bool {
		return Options::is_integration_enabled( static::id() );
	}

	/**
	 * The token the widget injected into the submitted form.
	 *
	 * The token is not trusted here; it is proven only by the server-side
	 * verification call. The surrounding form carries its own nonce, so no extra
	 * nonce check applies to this field.
	 */
	protected function token_from_request(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- token is validated server-side via siteverify; the host form supplies its own nonce.
		if ( ! isset( $_POST['caputchin-token'] ) ) {
			return '';
		}
		// The token is a compact base64url string, which sanitize_text_field
		// leaves intact. If the token format ever includes a character this
		// strips, revisit this so a valid token cannot be silently mangled.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
		return sanitize_text_field( wp_unslash( $_POST['caputchin-token'] ) );
	}

	/**
	 * The token from form data a host plugin parsed itself.
	 *
	 * For hosts that do not post their fields as top-level $_POST keys (Fluent
	 * Forms sends them url-encoded inside one field) and hand the parsed fields
	 * to their validation hook instead.
	 *
	 * @param mixed $fields The host's parsed form data, keyed by field name.
	 */
	protected function token_from_fields( $fields ): string {
		if ( ! is_array( $fields ) || ! isset( $fields['caputchin-token'] ) || ! is_string( $fields['caputchin-token'] ) ) {
			return '';
		}
		return sanitize_text_field( $fields['caputchin-token'] );
	}

	/**
	 * Verify the submitted token. Fail-closed by construction (see Verifier).
	 */
	protected function verify_request(): VerifyResult {
		return $this->verify_token( $this->token_from_request() );
	}

	/**
	 * Verify a token the adapter read itself. Fail-closed by construction.
	 *
	 * @param string $token The submitted token, possibly empty.
	 */
	protected function verify_token( string $token ): VerifyResult {
		$verifier = new Verifier( Options::secret() );
		return $verifier->verify( $token );
	}

	/**
	 * Markup for the widget inside a form.
	 *
	 * Pass null (the default) to use the trigger configured in settings. An
	 * adapter passes an explicit trigger only to override that where the
	 * configured value would clash with the host plugin's own submit handling
	 * (for example an AJAX form plugin).
	 *
	 * @param string|null $trigger Explicit trigger override, or null for the
	 *                             configured default.
	 */
	protected function widget_field( ?string $trigger = null ): string {
		Assets::enqueue();
		$overrides = array();
		if ( null !== $trigger ) {
			$overrides['trigger'] = $trigger;
		}
		return WidgetMarkup::render( $overrides );
	}

	protected function error_message( VerifyResult $result ): string {
		return ErrorMessages::for_result( $result );
	}
}
