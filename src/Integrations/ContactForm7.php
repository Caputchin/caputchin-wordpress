<?php
/**
 * @package Caputchin\WP
 */

namespace Caputchin\WP\Integrations;

use Caputchin\WP\Assets;

defined( 'ABSPATH' ) || exit;

/**
 * Protects Contact Form 7 forms.
 *
 * The widget is appended to the form markup and verification runs in the spam
 * check, which Contact Form 7 treats as a failed submission (fail-closed). The
 * form submits over AJAX, so the widget uses its default trigger and the token
 * it injects rides along in the AJAX payload.
 *
 * The form stays on the page after a submit, but each token works once, so
 * when this request checked the token, the submit response carries a flag and
 * a small script asks the widget for a new token (CAP-679). The widget itself
 * renews a token before it expires.
 */
final class ContactForm7 extends AbstractIntegration {

	/** Key added to Contact Form 7's submit response when the token was checked. */
	public const RESET_FLAG = 'caputchin_reset';

	/**
	 * Whether this request ran the token check (the token is spent, or was
	 * missing or refused), so the widget needs a new one.
	 *
	 * @var bool
	 */
	private $token_checked = false;

	/** @var bool */
	private $reset_script_added = false;

	public static function id(): string {
		return 'cf7';
	}

	public static function is_active(): bool {
		return defined( 'WPCF7_VERSION' );
	}

	public function hooks(): void {
		if ( ! $this->enabled() ) {
			return;
		}
		add_filter( 'wpcf7_form_elements', array( $this, 'append_widget' ) );
		add_filter( 'wpcf7_spam', array( $this, 'check' ), 10, 2 );
		add_filter( 'wpcf7_feedback_response', array( $this, 'flag_reset' ) );
	}

	/**
	 * @param string $elements The rendered form inner HTML.
	 */
	public function append_widget( $elements ): string {
		// Force 'auto': Contact Form 7 submits over AJAX and runs its own submit
		// handler, so a form-submit trigger would clash with it.
		$field = $this->widget_field( 'auto' );
		if ( '' !== $field ) {
			$this->add_reset_script();
		}
		return (string) $elements . $field;
	}

	/**
	 * Once per page: after a submit whose response carries the reset flag,
	 * reset that form's widget so the next submit carries a fresh token.
	 * Contact Form 7 fires `wpcf7submit` on the form with the REST response in
	 * `detail.apiResponse`. The `reset` check keeps a widget bundle without that
	 * method harmless.
	 */
	private function add_reset_script(): void {
		if ( $this->reset_script_added ) {
			return;
		}
		$this->reset_script_added = true;
		$script                   = sprintf(
			'document.addEventListener("wpcf7submit",function(e){var r=e.detail&&e.detail.apiResponse;if(!r||!r[%s])return;var w=e.target.querySelector("caputchin-widget");if(w&&typeof w.reset==="function")w.reset();});',
			wp_json_encode( self::RESET_FLAG )
		);
		wp_add_inline_script( Assets::SCRIPT_HANDLE, $script, 'after' );
	}

	/**
	 * Flag Contact Form 7's submit response when this request checked the
	 * token. Keyed on the check itself rather than on the submit status, since
	 * statuses set after the spam check vary (uploads, other plugins' aborts).
	 *
	 * @param mixed $response The REST response array.
	 * @return mixed
	 */
	public function flag_reset( $response ) {
		if ( $this->token_checked && is_array( $response ) ) {
			$response[ self::RESET_FLAG ] = true;
		}
		return $response;
	}

	/**
	 * @param bool  $spam       Whether the submission is already flagged as spam.
	 * @param mixed $submission The Contact Form 7 submission (unused).
	 */
	public function check( $spam, $submission = null ): bool {
		if ( $spam ) {
			return true;
		}
		$this->token_checked = true;
		return ! $this->verify_request()->ok();
	}
}
