<?php
/**
 * LoginPress Customizer Validation Functions.
 *
 * Customizer: Sanitization Callbacks.
 *
 * This file demonstrates how to define sanitization callback functions for various data types.
 *
 * @package LoginPress
 * @since 1.1.16
 * @version 6.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkbox sanitization callback example.
 *
 * Sanitization callback for 'checkbox' type controls. This callback sanitizes `$checked`
 * as a boolean value, either TRUE or FALSE.
 *
 * @version 7.0.0
 * @param bool $checked Whether the checkbox is checked.
 * @return bool Whether the checkbox is checked.
 */
function loginpress_sanitize_checkbox( $checked ) {
	if ( is_array( $checked ) ) {
		$checked = function_exists( 'loginpress_pro_customization_string' )
			? loginpress_pro_customization_string( $checked )
			: (string) reset( $checked );
	}
	if ( is_string( $checked ) ) {
		$checked = in_array( strtolower( $checked ), array( '1', 'true', 'on', 'yes' ), true );
	}
	// Boolean check.
	return true === $checked;
}

/**
 * Sanitize Customizer text fields; coerces mistaken array values first.
 *
 * @since 7.0.0
 *
 * @param mixed $value Raw value.
 * @return string
 */
function loginpress_sanitize_customizer_text_field( $value ) {
	if ( is_array( $value ) ) {
		$value = function_exists( 'loginpress_pro_customization_string' )
			? loginpress_pro_customization_string( $value )
			: (string) reset( $value );
	}
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	return sanitize_text_field( (string) $value );
}

/**
 * Select sanitization callback example.
 *
 * - Sanitization: select
 * - Control: select, radio
 *
 * Sanitization callback for 'select' and 'radio' type controls. This callback sanitizes `$input`
 * as a slug, and then validates `$input` against the choices defined for the control.
 *
 * @since 1.1.16
 * @version 7.0.0
 * @see sanitize_key()               https://developer.wordpress.org/reference/functions/sanitize_key/
 * @see $wp_customize->get_control() https://developer.wordpress.org/reference/classes/wp_customize_manager/get_control/
 * @param string               $input   Slug to sanitize.
 * @param WP_Customize_Setting $setting Setting instance.
 * @return string Sanitized slug if it is a valid choice; otherwise, the setting default.
 */
function loginpress_sanitize_select( $input, $setting ) {

	if ( is_array( $input ) ) {
		$input = function_exists( 'loginpress_pro_customization_string' )
			? loginpress_pro_customization_string( $input )
			: (string) reset( $input );
	}

	// Ensure input is a slug.
	$input = sanitize_key( $input );

	// Get list of choices from the control associated with the setting.
	$control = $setting->manager->get_control( $setting->id );
	$choices = $control ? $control->choices : array();

	// If the input is a valid key, return it; otherwise, return the default.
	return array_key_exists( $input, $choices ) ? $input : $setting->default;
}

/**
 * Image sanitization callback example.
 *
 * Checks the image's file extension and mime type against a whitelist. If they're allowed,
 * send back the filename, otherwise, return the setting default.
 *
 * - Sanitization: image file extension
 * - Control: text, WP_Customize_Image_Control
 *
 * @since 1.1.17
 * @version 7.0.0
 * @see wp_check_filetype() https://developer.wordpress.org/reference/functions/wp_check_filetype/
 * @param string               $image   Image filename.
 * @param WP_Customize_Setting $setting Setting instance.
 * @return string The image filename if the extension is allowed; otherwise, the setting default.
 */
function loginpress_sanitize_image( $image, $setting ) {

	/**
	 * Array of valid image file types.
	 *
	 * The array includes image mime types that are included in wp_get_mime_types()
	 */
	$mimes = array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'gif'          => 'image/gif',
		'png'          => 'image/png',
		'bmp'          => 'image/bmp',
		'tif|tiff'     => 'image/tiff',
		'ico'          => 'image/x-icon',
	);

	// Allowed svg mime type in version 1.2.2.
	$allowed_mime = get_allowed_mime_types();

	/**
	 * Filter the list of mime types that are allowed for uploads.
	 *
	 * @since 1.6.1
	 */
	$extra_mimes = array(
		'svg'  => 'image/svg+xml', // Allowed svg mime type in version 1.2.2.
		'webp' => 'image/webp',   // Allowed webp mime type in version 1.6.1.
	);

	foreach ( $extra_mimes as $key => $value ) {
		$mime_check = isset( $allowed_mime[ $key ] ) ? true : false;
		if ( $mime_check ) {
			$allow_mime = array( $key => $value );
			$mimes      = array_merge( $mimes, $allow_mime );
		}
	}

	/**
	 * Return an array with file extension and mime_type.
	 *
	 * @since 3.0.0
	 * @version 3.0.3
	 */
	if ( ! empty( $image ) ) {

		// Return an array with file extension and mime_type.
		$file = wp_check_filetype( $image, $mimes );

		// If $image has a valid mime_type, return it; otherwise, return the default.
		return $file['ext'] ? $image : loginpress_image_content_type( $image, $mimes, $setting );
	}

	return $setting->default;
}

/**
 * Resolve the Content-Type header of a remote image.
 *
 * Uses a short, SSRF-safe HEAD request so a slow host cannot block the Customizer save.
 *
 * @since 7.0.0
 * @param string $image Image URL.
 * @return string|array|false Content-Type value when present.
 */
function loginpress_image_header_content_type( $image ) {
	$response = wp_safe_remote_head(
		$image,
		array(
			'timeout'     => 5,
			'redirection' => 3,
		)
	);

	$content_type = wp_remote_retrieve_header( $response, 'content-type' );

	return empty( $content_type ) ? false : $content_type;
}

/**
 * Whether a Content-Type value matches an allowed mime list.
 *
 * @since 7.0.0
 * @param string|array          $content_type Header value.
 * @param array<string, string> $mimes        Allowed mime types.
 * @return bool
 */
function loginpress_image_content_type_is_allowed( $content_type, $mimes ) {
	if ( is_array( $content_type ) ) {
		foreach ( $content_type as $type ) {
			if ( $type && in_array( $type, $mimes, true ) ) {
				return true;
			}
		}
		return false;
	}

	return in_array( $content_type, $mimes, true );
}

/**
 * If CDN is being used get sanitization option.
 *
 * @version 7.0.0
 * @param string                $image The image URL.
 * @param array<string, string> $mimes The mime type allowed.
 * @param object                $setting The settings object.
 * @return mixed The images based on content type.
 */
function loginpress_image_content_type( $image, $mimes, $setting ) {
	$content_type = loginpress_image_header_content_type( $image );
	$file_type    = false;

	if ( $content_type ) {
		$file_type = loginpress_image_content_type_is_allowed( $content_type, $mimes );
	}

	if ( $file_type ) {
		return $image;
	}

	return isset( $setting->default ) ? $setting->default : '';
}

/**
 * Sanitize a comma-separated list of image URLs.
 *
 * @since 7.0.0
 * @param mixed                $images  Raw comma-separated URLs.
 * @param WP_Customize_Setting $setting Setting instance.
 * @return string
 */
function loginpress_sanitize_image_list( $images, $setting ) {
	if ( ! is_string( $images ) || '' === trim( $images ) ) {
		return isset( $setting->default ) ? $setting->default : '';
	}

	$parts = array_filter( array_map( 'trim', explode( ',', $images ) ) );
	$clean = array();
	foreach ( $parts as $part ) {
		$sanitized = loginpress_sanitize_image( $part, $setting );
		if ( is_string( $sanitized ) && '' !== $sanitized ) {
			$clean[] = $sanitized;
		}
	}

	return implode( ',', $clean );
}

/**
 * Parse a CSS shorthand spacing string (or array) into control values.
 *
 * @since 7.0.0
 * @param mixed $value CSS shorthand, array, or empty.
 * @return array{top: float|int, right: float|int, bottom: float|int, left: float|int, unit: string, lock: int}
 */
function loginpress_parse_css_spacing( $value ) {
	$defaults = array(
		'top'    => 0,
		'right'  => 0,
		'bottom' => 0,
		'left'   => 0,
		'unit'   => 'px',
		'lock'   => 0,
	);

	if ( is_array( $value ) ) {
		return array_merge( $defaults, $value );
	}

	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return $defaults;
	}

	if ( ! preg_match_all( '/(-?\d+(?:\.\d+)?)(px|%|em|rem)?/', $value, $matches, PREG_SET_ORDER ) ) {
		return $defaults;
	}

	$nums = array();
	$unit = 'px';
	foreach ( $matches as $match ) {
		$nums[] = $match[1];
		if ( ! empty( $match[2] ) ) {
			$unit = $match[2];
		}
	}

	$count  = count( $nums );
	$top    = $nums[0];
	$right  = $count > 1 ? $nums[1] : $top;
	$bottom = $count > 2 ? $nums[2] : $top;
	$left   = $count > 3 ? $nums[3] : $right;

	return array(
		'top'    => $top,
		'right'  => $right,
		'bottom' => $bottom,
		'left'   => $left,
		'unit'   => $unit,
		'lock'   => 0,
	);
}
