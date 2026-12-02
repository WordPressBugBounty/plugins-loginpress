<?php
/**
 * Helpers for Pro option detection: which option names a plugin's code uses, which names must
 * never be sent, and removal of personal data from values.
 *
 * The logger takes the product's options from wp_options (name contains the product keyword) and
 * sends as Pro the ones used in the Pro plugin's code that are not in the core settings list.
 *
 * @package wpbrigade_sdk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPBRIGADE_SDK_Pro_Option_Discovery', false ) ) {

	/**
	 * Static helpers for Pro option detection.
	 */
	final class WPBRIGADE_SDK_Pro_Option_Discovery {

		/**
		 * Bump when the scan changes, so cached results are rebuilt.
		 */
		const SCHEMA_VERSION = 3;

		/**
		 * Valid option names (product_settings.option is varchar(100), minus the "pro:" prefix).
		 */
		const NAME_PATTERN = '/^[A-Za-z0-9_.:-]{1,96}$/';

		/**
		 * WordPress option functions whose first argument is the option name, plus register_setting().
		 */
		const FUNCTION_PATTERN = '/^(?:(?:get|add|update|delete)_(?:site_)?option|register_setting)$/i';

		/**
		 * Option names never sent: credentials, licences, caches and stored data.
		 */
		const EXCLUDED_NAME_PATTERN = '/licen[cs]e|oauth|token|secret|password|_keys?$|_access$|client_?id|transient|cache|_data$|_logs?$|lockout/i';

		/**
		 * Placeholder for removed values.
		 */
		const REDACTED_VALUE = '[redacted]';

		/**
		 * Scan limits: largest file read, and total time.
		 */
		const MAX_FILE_BYTES = 524288;
		const TIME_BUDGET    = 2.0;

		/**
		 * Option names used with a literal name in the PHP files under the given folders.
		 * Skips vendor, node_modules, tests, languages and VCS folders.
		 *
		 * @param string[] $paths Plugin folders or files.
		 * @return array<string, true> Option name => true.
		 */
		public static function scan( array $paths ) {
			$names = array();
			if ( ! function_exists( 'token_get_all' ) ) {
				return $names;
			}

			$started = microtime( true );
			foreach ( self::php_files( $paths ) as $file ) {
				if ( microtime( true ) - $started > self::TIME_BUDGET ) {
					break;
				}
				$size = @filesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Unreadable files are skipped.
				if ( false === $size || $size > self::MAX_FILE_BYTES ) {
					continue;
				}
				$code = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
				// Tokenizing costs memory: skip files that cannot contain a call.
				if ( false !== stripos( $code, '_option' ) || false !== stripos( $code, 'register_setting' ) ) {
					$names += self::scan_code( $code );
				}
			}
			ksort( $names, SORT_STRING );

			return $names;
		}

		/**
		 * Option names used with a literal name in one PHP source string. Method calls
		 * ($settings->get_option()), names built at runtime, comments and strings are ignored.
		 *
		 * @param string $code PHP source.
		 * @return array<string, true>
		 */
		public static function scan_code( $code ) {
			try {
				$all = token_get_all( (string) $code );
			} catch ( Throwable $e ) {
				return array();
			}

			$tokens = array();
			foreach ( $all as $token ) {
				if ( ! is_array( $token ) || ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
					$tokens[] = $token;
				}
			}

			$names = array();
			foreach ( $tokens as $i => $token ) {
				$is_name = is_array( $token ) && ( T_STRING === $token[0] || ( defined( 'T_NAME_FULLY_QUALIFIED' ) && constant( 'T_NAME_FULLY_QUALIFIED' ) === $token[0] ) );
				if ( ! $is_name ) {
					continue;
				}
				$function = ltrim( $token[1], '\\' );
				$previous = $tokens[ $i - 1 ] ?? null;
				$prev_id  = is_array( $previous ) ? $previous[0] : $previous;
				$method   = in_array( $prev_id, array( T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW ), true )
					|| ( defined( 'T_NULLSAFE_OBJECT_OPERATOR' ) && constant( 'T_NULLSAFE_OBJECT_OPERATOR' ) === $prev_id );
				if ( $method || 1 !== preg_match( self::FUNCTION_PATTERN, $function ) || ( $tokens[ $i + 1 ] ?? null ) !== '(' ) {
					continue;
				}

				// register_setting( 'group', 'name' ): the name is the second argument.
				$at = $i + 2;
				if ( 0 === strcasecmp( $function, 'register_setting' ) ) {
					if ( ( $tokens[ $i + 3 ] ?? null ) !== ',' ) {
						continue;
					}
					$at = $i + 4;
				}
				$argument = $tokens[ $at ] ?? null;
				$next     = $tokens[ $at + 1 ] ?? null;
				if ( is_array( $argument ) && T_CONSTANT_ENCAPSED_STRING === $argument[0] && ( ',' === $next || ')' === $next ) ) {
					$name = substr( $argument[1], 1, -1 );
					if ( 1 === preg_match( self::NAME_PATTERN, $name ) ) {
						$names[ $name ] = true;
					}
				}
			}

			return $names;
		}

		/**
		 * Whether an option name must not be sent.
		 *
		 * @param string                   $name           Option name.
		 * @param array<int|string, mixed> $extra_patterns Extra glob patterns from module['pro']['exclude'] (* = any text); non-strings ignored.
		 * @return bool
		 */
		public static function is_excluded_name( $name, array $extra_patterns = array() ) {
			$name = (string) $name;
			if ( 1 !== preg_match( self::NAME_PATTERN, $name ) || 1 === preg_match( self::EXCLUDED_NAME_PATTERN, $name ) ) {
				return true;
			}
			foreach ( $extra_patterns as $glob ) {
				if ( is_string( $glob ) && 1 === preg_match( '/^' . str_replace( '\*', '.*', preg_quote( $glob, '/' ) ) . '$/i', $name ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Remove personal data from an option value: e-mail and IP addresses (also inside text),
		 * arrays keyed by them, visitor records (nested arrays with an "ip" or "user_agent" key,
		 * e.g. access logs) and hidden login slugs become "[redacted]".
		 *
		 * @param mixed $value Option value.
		 * @param int   $depth Nesting depth.
		 * @return mixed
		 */
		public static function scrub_personal_data( $value, $depth = 0 ) {
			if ( is_object( $value ) ) {
				$value = get_object_vars( $value );
			}
			if ( is_string( $value ) ) {
				return self::scrub_string( $value );
			}
			if ( ! is_array( $value ) ) {
				return $value;
			}
			if ( $depth >= 8 ) {
				return self::REDACTED_VALUE;
			}

			$scrubbed = array();
			foreach ( $value as $key => $item ) {
				if ( is_string( $key ) && ( self::is_address( $key ) || ( $depth > 0 && 1 === preg_match( '/^(?:ip|ip_address|user_ip|client_ip|remote_addr|user_agent)$/i', $key ) ) ) ) {
					return self::REDACTED_VALUE;
				}
				$scrubbed[ $key ] = is_string( $key ) && false !== stripos( $key, 'login_slug' ) && '' !== $item && null !== $item
					? self::REDACTED_VALUE
					: self::scrub_personal_data( $item, $depth + 1 );
			}

			return $scrubbed;
		}

		/**
		 * PHP files under the given paths, sorted. Does not follow symlinked folders.
		 *
		 * @param string[] $paths Folders or files.
		 * @return string[]
		 */
		private static function php_files( array $paths ) {
			$files = array();
			foreach ( $paths as $path ) {
				if ( is_file( $path ) ) {
					$files[] = $path;
					continue;
				}
				if ( ! is_dir( $path ) ) {
					continue;
				}
				try {
					$filter = new RecursiveCallbackFilterIterator(
						new RecursiveDirectoryIterator( $path, FilesystemIterator::SKIP_DOTS ),
						static function ( $file ) {
							/** @var SplFileInfo $file */
							if ( ! $file->isDir() ) {
								return 'php' === strtolower( $file->getExtension() );
							}
							return ! $file->isLink() && $file->isReadable()
								&& ! in_array( strtolower( $file->getFilename() ), array( 'vendor', 'node_modules', 'tests', 'languages', '.git' ), true );
						}
					);
					foreach ( new RecursiveIteratorIterator( $filter, RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD ) as $file ) {
						/** @var SplFileInfo $file */
						$files[] = $file->getPathname();
					}
				} catch ( Exception $e ) {
					continue; // Unreadable folder.
				}
			}
			sort( $files, SORT_STRING );

			return $files;
		}

		/**
		 * Replace e-mail and IP addresses in text. Linear-time patterns; IPs are confirmed with
		 * filter_var(), so times and version numbers are kept.
		 *
		 * @param string $value Text.
		 * @return string
		 */
		private static function scrub_string( $value ) {
			if ( self::is_address( $value ) ) {
				return self::REDACTED_VALUE;
			}
			if ( false !== strpos( $value, '@' ) ) {
				$value = (string) preg_replace( '/(?<![\w.%+-])[\w.%+-]++@[A-Za-z0-9-]++(?:\.[A-Za-z0-9-]++)++/', self::REDACTED_VALUE, $value );
			}
			$ip = static function ( $found ) {
				return false !== filter_var( $found[0], FILTER_VALIDATE_IP ) ? self::REDACTED_VALUE : $found[0];
			};

			return (string) preg_replace_callback(
				array( '/(?<![0-9.])(?:\d{1,3}+\.){3}+\d{1,3}+(?![0-9.])/', '/(?<![0-9A-Fa-f:])(?:[0-9A-Fa-f]{0,4}+:){2,7}+[0-9A-Fa-f]{0,4}+(?![0-9A-Fa-f:])/' ),
				$ip,
				$value
			);
		}

		/**
		 * Whether a string is an e-mail or IP address.
		 *
		 * @param string $value Value.
		 * @return bool
		 */
		private static function is_address( $value ) {
			$value = trim( $value );

			return '' !== $value && ( false !== filter_var( $value, FILTER_VALIDATE_EMAIL ) || false !== filter_var( $value, FILTER_VALIDATE_IP ) );
		}
	}
}
