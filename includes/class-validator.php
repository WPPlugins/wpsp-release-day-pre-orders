<?php
/**
 * Input validation and sanitization.
 *
 * @package WPSPReleaseDayPreOrders
 * @since   1.0.0
 */

declare(strict_types=1);

namespace WPSPReleaseDayPreOrders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizes settings input and turns a submitted release date into a timestamp.
 *
 * @since 1.0.0
 */
class Validator {

	/**
	 * Sanitizes the settings array as submitted by the settings form.
	 *
	 * @since  1.0.0
	 * @param  mixed $input Raw input.
	 * @return array<string, mixed> Sanitized settings.
	 */
	public static function sanitize_settings( $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$defaults = Config::get_defaults();

		$button_text = sanitize_text_field( $input['button_text'] ?? '' );
		$notice_text = sanitize_text_field( $input['notice_text'] ?? '' );

		return array(
			'button_text'       => '' !== $button_text ? $button_text : $defaults['button_text'],
			'notice_text'       => '' !== $notice_text ? $notice_text : $defaults['notice_text'],
			'block_mixed_carts' => ! empty( $input['block_mixed_carts'] ),
		);
	}

	/**
	 * Converts a submitted YYYY-MM-DD date into the UTC timestamp of midnight
	 * on that day in the site's timezone.
	 *
	 * @since  1.0.0
	 * @param  string $date Raw date string from a date input.
	 * @return int          The timestamp, or 0 if the date is missing or invalid.
	 */
	public static function date_to_timestamp( string $date ): int {
		$date = sanitize_text_field( $date );

		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return 0;
		}

		$parsed = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( false === $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
			return 0;
		}

		return $parsed->getTimestamp();
	}
}
