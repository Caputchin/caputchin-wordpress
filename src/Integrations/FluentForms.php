<?php
/**
 * @package Caputchin\WP
 */

namespace Caputchin\WP\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Protects Fluent Forms forms.
 *
 * The widget renders before the submit button and verification runs in the
 * validation filter, where a returned error blocks the submission (fail-closed).
 * Fluent Forms submits over AJAX and runs its own submit handler, so the widget
 * uses the auto trigger and the token it injects rides along in the AJAX payload.
 *
 * That payload carries the form fields url-encoded inside $_POST['data'], not as
 * top-level $_POST keys. Fluent Forms parses them and keeps only the form's own
 * fields plus its whitelist, then passes the result to the validation filter. So
 * the token field is whitelisted, read from that parsed data, and dropped again
 * before the entry is stored.
 */
final class FluentForms extends AbstractIntegration {

	public static function id(): string {
		return 'fluent_forms';
	}

	public static function is_active(): bool {
		return defined( 'FLUENTFORM' );
	}

	public function hooks(): void {
		if ( ! $this->enabled() ) {
			return;
		}
		add_action( 'fluentform/render_item_submit_button', array( $this, 'field' ), 10, 2 );
		add_filter( 'fluentform/white_listed_fields', array( $this, 'allow_token_field' ) );
		add_filter( 'fluentform/validation_errors', array( $this, 'validate' ), 10, 2 );
		add_filter( 'fluentform/insert_response_data', array( $this, 'drop_token_field' ) );
	}

	/**
	 * @param array<string,mixed> $submit_button The submit-button settings (unused).
	 * @param object|null         $form          The form (unused).
	 */
	public function field( $submit_button = array(), $form = null ): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WidgetMarkup escapes every attribute value; tag and attribute names are static.
		echo $this->widget_field( 'auto' );
	}

	/**
	 * Keep the token in the parsed form data Fluent Forms validates.
	 *
	 * @param array<int,string> $fields Field names Fluent Forms accepts beyond the form's inputs.
	 * @return array<int,string>
	 */
	public function allow_token_field( $fields ) {
		if ( ! is_array( $fields ) ) {
			$fields = array();
		}
		$fields[] = 'caputchin-token';
		return $fields;
	}

	/**
	 * @param array<string,mixed> $errors    Field validation errors keyed by field name.
	 * @param array<string,mixed> $form_data The submitted fields Fluent Forms parsed from the request.
	 * @return array<string,mixed>
	 */
	public function validate( $errors, $form_data = array() ) {
		if ( ! is_array( $errors ) ) {
			$errors = array();
		}
		$result = $this->verify_token( $this->token_from_fields( $form_data ) );
		if ( ! $result->ok() ) {
			$errors['caputchin-token'] = array( $this->error_message( $result ) );
		}
		return $errors;
	}

	/**
	 * Keep the spent, single-use token out of the stored entry.
	 *
	 * @param array<string,mixed> $form_data The fields about to be saved as the entry.
	 * @return array<string,mixed>
	 */
	public function drop_token_field( $form_data ) {
		if ( is_array( $form_data ) ) {
			unset( $form_data['caputchin-token'] );
		}
		return $form_data;
	}
}
