<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName -- Procedural helpers file; no class inside.
/**
 * LoginPress Error Logger
 *
 * The single error logger for LoginPress Free and Pro. Each feature writes JSON
 * lines to its own `{feature}-{random key}.php` file under uploads. Every file
 * starts with `<?php exit; ?>`, so requesting it over HTTP prints nothing on any
 * web server; the viewer reads the files from disk only.
 *
 * phpcs:disable WordPress.WP.AlternativeFunctions -- Log files need fopen/flock streams, which WP_Filesystem does not offer.
 *
 * @package LoginPress
 * @since 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'LOGINPRESS_ERROR_LOG_HEADER' ) ) {
	/**
	 * First line of every log file. Stops PHP from printing the file when it is requested directly.
	 *
	 * @since 7.0.0
	 */
	define( 'LOGINPRESS_ERROR_LOG_HEADER', '<?php exit; ?>' );
}

if ( ! function_exists( 'loginpress_get_error_log_limits' ) ) {
	/**
	 * Size limits applied by the logger.
	 *
	 * @since 7.0.0
	 * @return array{message: int, context: int, bytes: int, lines: int, throttle: int}
	 */
	function loginpress_get_error_log_limits() {
		/**
		 * Filters the error logger limits.
		 *
		 * @since 7.0.0
		 * @param array $limits message (chars), context (JSON chars), bytes (per file, enforced on write),
		 *                      lines (per file, enforced by the daily cleanup), throttle (seconds).
		 */
		$limits = apply_filters(
			'loginpress_error_log_limits',
			array(
				'message'  => 1000,
				'context'  => 2000,
				'bytes'    => MB_IN_BYTES,
				'lines'    => 2000,
				'throttle' => MINUTE_IN_SECONDS,
			)
		);

		return array_map( 'absint', (array) $limits );
	}
}

if ( ! function_exists( 'loginpress_get_error_logs_directory' ) ) {
	/**
	 * Get the error logs directory path.
	 *
	 * When created, the directory gets an index.php (no listing) and an Apache
	 * deny rule, and leftover `*.log` files from pre-release builds are removed.
	 *
	 * @param bool $create_dir Whether to create the directory if missing.
	 * @return string
	 * @since 7.0.0
	 */
	function loginpress_get_error_logs_directory( $create_dir = false ) {
		static $initialised = false;

		$upload_dir = wp_upload_dir( null, false );
		if ( ! empty( $upload_dir['error'] ) || empty( $upload_dir['basedir'] ) ) {
			return '';
		}

		$error_logs_directory = trailingslashit( $upload_dir['basedir'] ) . 'loginpress/logs/errors';
		if ( ! $create_dir || $initialised ) {
			return $error_logs_directory;
		}

		if ( ! is_dir( $error_logs_directory ) && ! wp_mkdir_p( $error_logs_directory ) ) {
			return '';
		}

		$htaccess_file = trailingslashit( $error_logs_directory ) . '.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			file_put_contents( $htaccess_file, 'deny from all' . PHP_EOL, LOCK_EX );
		}
		$index_file = trailingslashit( $error_logs_directory ) . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			file_put_contents( $index_file, '<?php // Silence is golden.' . PHP_EOL, LOCK_EX );
		}

		// Plain-text logs from pre-release builds were readable over HTTP on nginx.
		$old_log_files = glob( trailingslashit( $error_logs_directory ) . '*.log' );
		foreach ( false === $old_log_files ? array() : $old_log_files as $old_log_file ) {
			wp_delete_file( $old_log_file );
		}

		$initialised = true;

		return $error_logs_directory;
	}
}

if ( ! function_exists( 'loginpress_get_error_log_file_suffix' ) ) {
	/**
	 * Random per-site suffix for log file names.
	 *
	 * @since 7.0.0
	 * @return string
	 */
	function loginpress_get_error_log_file_suffix() {
		$suffix = get_option( 'loginpress_error_log_key', '' );
		if ( is_string( $suffix ) && 1 === preg_match( '/^[a-z0-9]{20,64}$/', $suffix ) ) {
			return $suffix;
		}

		$suffix = strtolower( wp_generate_password( 32, false, false ) );
		update_option( 'loginpress_error_log_key', $suffix, false );

		return $suffix;
	}
}

if ( ! function_exists( 'loginpress_get_error_log_feature_name' ) ) {
	/**
	 * Sanitized feature slug, used for both the file name and the stored entry.
	 *
	 * @since 7.0.0
	 * @param string $feature Feature identifier.
	 * @return string
	 */
	function loginpress_get_error_log_feature_name( $feature ) {
		$feature_name = sanitize_key( (string) $feature );
		return '' === $feature_name ? 'general' : $feature_name;
	}
}

if ( ! function_exists( 'loginpress_get_error_log_levels' ) ) {
	/**
	 * Allowed log levels.
	 *
	 * @since 7.0.0
	 * @return array<int, string>
	 */
	function loginpress_get_error_log_levels() {
		return array( 'error', 'warning', 'info' );
	}
}

if ( ! function_exists( 'loginpress_get_error_log_file_path' ) ) {
	/**
	 * Get a feature-specific error log file path.
	 *
	 * @since 7.0.0
	 * @param string $feature Feature identifier.
	 * @param bool   $create_dir Whether to create the parent directory.
	 * @return string
	 */
	function loginpress_get_error_log_file_path( $feature, $create_dir = false ) {
		$error_logs_directory = loginpress_get_error_logs_directory( $create_dir );
		if ( empty( $error_logs_directory ) ) {
			return '';
		}

		return trailingslashit( $error_logs_directory ) . loginpress_get_error_log_feature_name( $feature ) . '-' . loginpress_get_error_log_file_suffix() . '.php';
	}
}

if ( ! function_exists( 'loginpress_get_error_log_file_list' ) ) {
	/**
	 * All log files, keyed by path, with the feature slug taken from the file name.
	 *
	 * @since 7.0.0
	 * @return array<string, string> File path => feature slug.
	 */
	function loginpress_get_error_log_file_list() {
		$error_logs_directory = loginpress_get_error_logs_directory( false );
		if ( empty( $error_logs_directory ) || ! is_dir( $error_logs_directory ) ) {
			return array();
		}

		$log_files = glob( trailingslashit( $error_logs_directory ) . '*.php' );
		$file_list = array();
		foreach ( false === $log_files ? array() : $log_files as $log_file ) {
			if ( 1 === preg_match( '/^([a-z0-9_-]+)-[a-z0-9]{20,64}\.php$/', basename( $log_file ), $matches ) ) {
				$file_list[ $log_file ] = $matches[1];
			}
		}

		return $file_list;
	}
}

if ( ! function_exists( 'loginpress_split_error_log_contents' ) ) {
	/**
	 * Split raw log file contents into entry lines, dropping the PHP exit header.
	 *
	 * @since 7.0.0
	 * @param string $contents Raw file contents.
	 * @return array<int, string>
	 */
	function loginpress_split_error_log_contents( $contents ) {
		$log_lines = preg_split( '/\r\n|\n|\r/', (string) $contents, -1, PREG_SPLIT_NO_EMPTY );
		if ( empty( $log_lines ) ) {
			return array();
		}

		if ( 0 === strpos( $log_lines[0], '<?php' ) ) {
			array_shift( $log_lines );
		}

		return $log_lines;
	}
}

if ( ! function_exists( 'loginpress_read_error_log_lines' ) ) {
	/**
	 * Read the newest entry lines of a log file, capped in bytes so a huge file can't exhaust memory.
	 *
	 * @since 7.0.0
	 * @param string $log_file Absolute path to the log file.
	 * @return array<int, string>
	 */
	function loginpress_read_error_log_lines( $log_file ) {
		$limits    = loginpress_get_error_log_limits();
		$max_bytes = $limits['bytes'];
		$file_size = is_file( $log_file ) ? filesize( $log_file ) : false;
		if ( empty( $file_size ) ) {
			return array();
		}

		$handle = fopen( $log_file, 'rb' );
		if ( false === $handle ) {
			return array();
		}

		$is_partial = $max_bytes > 0 && $file_size > $max_bytes;
		if ( $is_partial ) {
			fseek( $handle, -$max_bytes, SEEK_END );
		}
		$contents = stream_get_contents( $handle );
		fclose( $handle );

		$log_lines = loginpress_split_error_log_contents( false === $contents ? '' : $contents );
		if ( $is_partial ) {
			// The first line is usually cut in half by the byte offset.
			array_shift( $log_lines );
		}

		return $log_lines;
	}
}

if ( ! function_exists( 'loginpress_rewrite_error_log_file' ) ) {
	/**
	 * Replace the contents of a log file through a handle the caller has locked.
	 *
	 * @since 7.0.0
	 * @param resource           $handle    Open, exclusively locked file handle.
	 * @param array<int, string> $log_lines Entry lines to keep.
	 * @return void
	 */
	function loginpress_rewrite_error_log_file( $handle, $log_lines ) {
		ftruncate( $handle, 0 );
		rewind( $handle );
		$contents = LOGINPRESS_ERROR_LOG_HEADER . PHP_EOL;
		if ( ! empty( $log_lines ) ) {
			$contents .= implode( PHP_EOL, $log_lines ) . PHP_EOL;
		}
		fwrite( $handle, $contents );
		fflush( $handle );
	}
}

if ( ! function_exists( 'loginpress_cap_error_log_lines' ) ) {
	/**
	 * Keep only the newest entries allowed by the line cap.
	 *
	 * @since 7.0.0
	 * @param array<int, string> $log_lines Entry lines, oldest first.
	 * @return array<int, string>
	 */
	function loginpress_cap_error_log_lines( $log_lines ) {
		$limits = loginpress_get_error_log_limits();
		return $limits['lines'] > 0 ? array_slice( $log_lines, -$limits['lines'] ) : $log_lines;
	}
}

if ( ! function_exists( 'loginpress_append_error_log_line' ) ) {
	/**
	 * Append one entry under an exclusive lock, adding the header to a new file.
	 *
	 * Normal writes never read the file. Only once it passes the byte cap is it cut
	 * back to the newest entries in the last three quarters of the cap, so the next
	 * trim is a long way off. The line cap is applied by the daily cleanup.
	 *
	 * @since 7.0.0
	 * @param string $log_file Absolute path to the log file.
	 * @param string $log_line Encoded entry.
	 * @return bool
	 */
	function loginpress_append_error_log_line( $log_file, $log_line ) {
		$handle = fopen( $log_file, 'c+b' );
		if ( false === $handle ) {
			return false;
		}
		if ( ! flock( $handle, LOCK_EX ) ) {
			fclose( $handle );
			return false;
		}

		$stat    = fstat( $handle );
		$size    = isset( $stat['size'] ) ? (int) $stat['size'] : 0;
		$payload = ( 0 === $size ? LOGINPRESS_ERROR_LOG_HEADER . PHP_EOL : '' ) . $log_line . PHP_EOL;
		fseek( $handle, 0, SEEK_END );
		$written = fwrite( $handle, $payload );
		$size   += strlen( $payload );

		$limits = loginpress_get_error_log_limits();
		if ( false !== $written && $limits['bytes'] > 0 && $size > $limits['bytes'] ) {
			fseek( $handle, 0 - (int) floor( $limits['bytes'] * 0.75 ), SEEK_END );
			$kept = loginpress_split_error_log_contents( (string) stream_get_contents( $handle ) );
			// The first line is usually cut in half by the byte offset.
			array_shift( $kept );
			loginpress_rewrite_error_log_file( $handle, loginpress_cap_error_log_lines( $kept ) );
		}

		flock( $handle, LOCK_UN );
		fclose( $handle );

		return false !== $written;
	}
}

if ( ! function_exists( 'loginpress_log_get_correlation_id' ) ) {
	/**
	 * Reference ID for the current request, stored with every entry it logs.
	 *
	 * @since 7.0.0
	 * @return string
	 */
	function loginpress_log_get_correlation_id() {
		static $correlation_id = null;
		if ( null === $correlation_id ) {
			$correlation_id = wp_generate_password( 12, false, false );
		}

		return $correlation_id;
	}
}

if ( ! function_exists( 'loginpress_log_base_context' ) ) {
	/**
	 * Default log context: blog ID, user ID, client IP and request path (no query string).
	 *
	 * @since 7.0.0
	 * @param array<string, mixed> $extra Extra context, merged over the defaults.
	 * @return array<string, mixed>
	 */
	function loginpress_log_base_context( $extra = array() ) {
		$context = array( 'blog_id' => get_current_blog_id() );

		$user_id = get_current_user_id();
		if ( $user_id ) {
			$context['user_id'] = $user_id;
		}

		if ( function_exists( 'loginpress_get_trusted_client_ip' ) ) {
			$context['ip'] = loginpress_get_trusted_client_ip();
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$context['ip'] = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		if ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
			$request_path = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
			if ( is_string( $request_path ) && '' !== $request_path ) {
				$context['request'] = $request_path;
			}
		}

		return array_merge( $context, is_array( $extra ) ? $extra : array() );
	}
}

if ( ! function_exists( 'loginpress_mask_email' ) ) {
	/**
	 * Mask an email address for logs (e.g. j***@example.com).
	 *
	 * @since 7.0.0
	 * @param string $email Email address.
	 * @return string
	 */
	function loginpress_mask_email( $email ) {
		$email = sanitize_email( (string) $email );
		if ( ! is_email( $email ) ) {
			return '[invalid-email]';
		}

		$parts = explode( '@', $email, 2 );
		$local = $parts[0];
		$mask  = strlen( $local ) > 1 ? substr( $local, 0, 1 ) . '***' : '***';

		return $mask . '@' . $parts[1];
	}
}

if ( ! function_exists( 'loginpress_get_error_log_retention_periods' ) ) {
	/**
	 * Retention period keys mapped to days.
	 *
	 * @since 7.0.0
	 * @return array<string, int>
	 */
	function loginpress_get_error_log_retention_periods() {
		return array(
			'daily'   => 1,
			'weekly'  => 7,
			'monthly' => 30,
			'yearly'  => 365,
		);
	}
}

if ( ! function_exists( 'loginpress_sanitize_error_log_retention_period' ) ) {
	/**
	 * Sanitize a retention period to an allowed key (default weekly).
	 *
	 * @since 7.0.0
	 * @param mixed $retention_period Raw value.
	 * @return string
	 */
	function loginpress_sanitize_error_log_retention_period( $retention_period ) {
		$retention_period = is_string( $retention_period ) ? sanitize_key( $retention_period ) : '';
		return array_key_exists( $retention_period, loginpress_get_error_log_retention_periods() ) ? $retention_period : 'weekly';
	}
}

if ( ! function_exists( 'loginpress_get_error_log_retention_period' ) ) {
	/**
	 * Get configured retention period key.
	 *
	 * @return string
	 * @since 7.0.0
	 */
	function loginpress_get_error_log_retention_period() {
		$settings = get_option( 'loginpress_setting', array() );
		return loginpress_sanitize_error_log_retention_period( isset( $settings['error_log_retention_period'] ) ? $settings['error_log_retention_period'] : '' );
	}
}

if ( ! function_exists( 'loginpress_schedule_error_log_cleanup' ) ) {
	/**
	 * Schedule the daily log cleanup if it isn't scheduled yet.
	 *
	 * Runs on activation; loginpress_log_error() calls it too, for sites that
	 * got the plugin by update and never ran the activation hook.
	 *
	 * @since 7.0.0
	 * @return void
	 */
	function loginpress_schedule_error_log_cleanup() {
		if ( ! wp_next_scheduled( 'loginpress_cleanup_error_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'loginpress_cleanup_error_logs' );
		}
	}
}

if ( ! function_exists( 'loginpress_is_error_log_throttled' ) ) {
	/**
	 * Whether an entry repeats one logged within the throttle window; marks it as logged if not.
	 *
	 * Variable text (emails, IPs, hex IDs, numbers) is normalised out of the key, so
	 * "Login failed for 1.2.3.4" and "Login failed for 5.6.7.8" count as one entry.
	 * Uses the persistent object cache when there is one (atomic, no database row),
	 * otherwise a transient.
	 *
	 * @since 7.0.0
	 * @param string $feature Sanitized feature slug.
	 * @param string $code    Sanitized error code.
	 * @param string $message Sanitized message.
	 * @param int    $seconds Throttle window; 0 disables throttling.
	 * @return bool
	 */
	function loginpress_is_error_log_throttled( $feature, $code, $message, $seconds ) {
		if ( $seconds <= 0 ) {
			return false;
		}

		$pattern = preg_replace(
			array(
				'/\S+@\S+/',                                    // Emails (masked ones too).
				'/\b\d{1,3}(?:\.\d{1,3}){3}\b/',                // IPv4.
				'/\b[0-9a-f]{0,4}(?::[0-9a-f]{0,4}){2,7}\b/i',  // IPv6.
				'/\b(?:0x[0-9a-f]+|[0-9a-f]*\d[0-9a-f]*)\b/i', // Hex values and IDs.
				'/\d+/',                                        // Any digits left.
			),
			array( '{email}', '{ip}', '{ip}', '{id}', '#' ),
			$message
		);

		$throttle_key = 'loginpress_log_' . md5( $feature . '|' . $code . '|' . $pattern );

		if ( wp_using_ext_object_cache() ) {
			return ! wp_cache_add( $throttle_key, 1, 'loginpress_error_log', $seconds );
		}

		if ( get_transient( $throttle_key ) ) {
			return true;
		}
		set_transient( $throttle_key, 1, $seconds );

		return false;
	}
}

if ( ! function_exists( 'loginpress_log_error' ) ) {
	/**
	 * Log an error.
	 *
	 * Free loads before Pro, so this is the loginpress_log_error() Pro calls too.
	 * Repeats of an entry (same feature, code and message, ignoring numbers, IDs,
	 * emails and IPs in the message) are dropped for 60 seconds.
	 *
	 * @param string               $feature Feature slug (e.g. 'captcha', 'social-login', 'admin-js'); stored via sanitize_key().
	 * @param string               $message Error message (max 1000 characters).
	 * @param array<string, mixed> $args    Optional. 'code' (string), 'level' ('error'|'warning'|'info') and 'context' (array).
	 * @return string Log reference ID (one per request).
	 * @since 7.0.0
	 */
	function loginpress_log_error( $feature, $message, $args = array() ) {
		$reference = loginpress_log_get_correlation_id();
		$limits    = loginpress_get_error_log_limits();
		$args      = is_array( $args ) ? $args : array();
		$feature   = loginpress_get_error_log_feature_name( $feature );
		$message   = is_string( $message ) ? $message : (string) wp_json_encode( $message );
		$message   = mb_substr( sanitize_text_field( $message ), 0, $limits['message'] );
		$code      = isset( $args['code'] ) ? sanitize_key( (string) $args['code'] ) : '';
		$level     = isset( $args['level'] ) ? sanitize_key( (string) $args['level'] ) : 'error';
		if ( '' === $message ) {
			return $reference;
		}
		if ( ! in_array( $level, loginpress_get_error_log_levels(), true ) ) {
			$level = 'error';
		}

		if ( loginpress_is_error_log_throttled( $feature, $code, $message, $limits['throttle'] ) ) {
			return $reference;
		}

		$log_file = loginpress_get_error_log_file_path( $feature, true );
		if ( empty( $log_file ) ) {
			return $reference;
		}

		$context = loginpress_log_base_context( isset( $args['context'] ) && is_array( $args['context'] ) ? $args['context'] : array() );
		$encoded = wp_json_encode( $context );
		if ( false === $encoded || strlen( $encoded ) > $limits['context'] ) {
			$context = array( 'truncated' => substr( (string) $encoded, 0, $limits['context'] ) );
		}

		$log_entry = wp_json_encode(
			array(
				'timestamp' => gmdate( 'c' ),
				'time'      => microtime( true ),
				'feature'   => $feature,
				'level'     => $level,
				'code'      => $code,
				'message'   => $message,
				'ref'       => $reference,
				'context'   => $context,
			)
		);
		if ( false === $log_entry ) {
			return $reference;
		}

		loginpress_append_error_log_line( $log_file, $log_entry );
		loginpress_schedule_error_log_cleanup();

		return $reference;
	}
}

if ( ! function_exists( 'loginpress_parse_error_log_line' ) ) {
	/**
	 * Parse a single log line.
	 *
	 * @param string $log_line Log line value.
	 * @return array<string, mixed>|null
	 * @since 7.0.0
	 */
	function loginpress_parse_error_log_line( $log_line ) {
		$decoded = json_decode( trim( $log_line ), true );
		if ( ! is_array( $decoded ) || empty( $decoded['message'] ) || empty( $decoded['timestamp'] ) ) {
			return null;
		}

		$timestamp = sanitize_text_field( (string) $decoded['timestamp'] );
		$time      = isset( $decoded['time'] ) && is_numeric( $decoded['time'] ) ? (float) $decoded['time'] : (float) strtotime( $timestamp );
		$level     = isset( $decoded['level'] ) ? sanitize_key( (string) $decoded['level'] ) : '';

		return array(
			'timestamp' => $timestamp,
			'time'      => $time,
			'feature'   => loginpress_get_error_log_feature_name( isset( $decoded['feature'] ) ? $decoded['feature'] : '' ),
			'level'     => in_array( $level, loginpress_get_error_log_levels(), true ) ? $level : 'error',
			'code'      => isset( $decoded['code'] ) ? sanitize_key( (string) $decoded['code'] ) : '',
			'message'   => sanitize_text_field( (string) $decoded['message'] ),
			'ref'       => isset( $decoded['ref'] ) ? (string) preg_replace( '/[^A-Za-z0-9]/', '', (string) $decoded['ref'] ) : '',
			'context'   => isset( $decoded['context'] ) && is_array( $decoded['context'] ) ? $decoded['context'] : array(),
		);
	}
}

if ( ! function_exists( 'loginpress_query_error_logs' ) ) {
	/**
	 * Read every log file once and return one page of matching entries, newest first,
	 * with the matching total, the overall total and the features that have entries.
	 *
	 * @since 7.0.0
	 * @param array<string, mixed> $args feature, level, search, limit (0 = all), offset.
	 * @return array{logs: array<int, array<string, mixed>>, total: int, overall_total: int, features: array<int, string>}
	 */
	function loginpress_query_error_logs( $args = array() ) {
		$args    = wp_parse_args(
			$args,
			array(
				'feature' => '',
				'level'   => '',
				'search'  => '',
				'limit'   => 100,
				'offset'  => 0,
			)
		);
		$feature = sanitize_key( (string) $args['feature'] );
		$level   = sanitize_key( (string) $args['level'] );
		$search  = trim( sanitize_text_field( (string) $args['search'] ) );

		$matches       = array();
		$features      = array();
		$overall_total = 0;
		$sequence      = 0;

		foreach ( loginpress_get_error_log_file_list() as $log_file => $file_feature ) {
			$log_lines = loginpress_read_error_log_lines( $log_file );
			if ( empty( $log_lines ) ) {
				continue;
			}

			$overall_total            += count( $log_lines );
			$features[ $file_feature ] = true;
			if ( '' !== $feature && $feature !== $file_feature ) {
				continue;
			}

			foreach ( $log_lines as $log_line ) {
				$entry = loginpress_parse_error_log_line( $log_line );
				if ( null === $entry || ( '' !== $level && $level !== $entry['level'] ) ) {
					continue;
				}
				if ( '' !== $search && false === stripos( $entry['message'] . ' ' . $entry['code'] . ' ' . $entry['ref'] . ' ' . $entry['feature'], $search ) ) {
					continue;
				}

				$entry['seq'] = $sequence++;
				$matches[]    = $entry;
			}
		}

		// Newest first; entries logged in the same microsecond keep their file order.
		usort(
			$matches,
			static function ( $left, $right ) {
				if ( $left['time'] === $right['time'] ) {
					return $right['seq'] <=> $left['seq'];
				}
				return $right['time'] <=> $left['time'];
			}
		);

		$limit  = absint( $args['limit'] );
		$offset = absint( $args['offset'] );
		$page   = 0 === $limit ? array_slice( $matches, $offset ) : array_slice( $matches, $offset, $limit );
		foreach ( $page as $index => $entry ) {
			unset( $page[ $index ]['seq'] );
		}

		$features = array_keys( $features );
		sort( $features );

		return array(
			'logs'          => array_values( $page ),
			'total'         => count( $matches ),
			'overall_total' => $overall_total,
			'features'      => $features,
		);
	}
}

if ( ! function_exists( 'loginpress_get_error_logs' ) ) {
	/**
	 * Get error log entries, newest first.
	 *
	 * @since 7.0.0
	 * @param array<string, mixed> $args See loginpress_query_error_logs().
	 * @return array<int, array<string, mixed>>
	 */
	function loginpress_get_error_logs( $args = array() ) {
		$result = loginpress_query_error_logs( $args );
		return $result['logs'];
	}
}

if ( ! function_exists( 'loginpress_delete_all_error_logs' ) ) {
	/**
	 * Delete error log files.
	 *
	 * @since 7.0.0
	 * @param string $feature Optional feature slug; empty deletes every feature's log.
	 * @return bool
	 */
	function loginpress_delete_all_error_logs( $feature = '' ) {
		$feature     = sanitize_key( (string) $feature );
		$all_deleted = true;

		foreach ( loginpress_get_error_log_file_list() as $log_file => $file_feature ) {
			if ( '' !== $feature && $feature !== $file_feature ) {
				continue;
			}
			wp_delete_file( $log_file );
			if ( file_exists( $log_file ) ) {
				$all_deleted = false;
			}
		}

		return $all_deleted;
	}
}

if ( ! function_exists( 'loginpress_cleanup_single_error_log_file' ) ) {
	/**
	 * Remove expired entries, and the oldest entries over the line cap, from one log
	 * file, holding an exclusive lock for the whole read-filter-write cycle so entries
	 * logged meanwhile aren't lost.
	 *
	 * @since 7.0.0
	 * @param string $log_file         Absolute path to the log file.
	 * @param float  $cutoff_timestamp Unix timestamp cutoff.
	 * @return int Number of entries removed.
	 */
	function loginpress_cleanup_single_error_log_file( $log_file, $cutoff_timestamp ) {
		$handle = fopen( $log_file, 'c+b' );
		if ( false === $handle ) {
			return 0;
		}
		if ( ! flock( $handle, LOCK_EX ) ) {
			fclose( $handle );
			return 0;
		}

		$log_lines = loginpress_split_error_log_contents( (string) stream_get_contents( $handle ) );
		$remaining = array();
		foreach ( $log_lines as $log_line ) {
			$entry = loginpress_parse_error_log_line( $log_line );
			if ( null !== $entry && $entry['time'] >= $cutoff_timestamp ) {
				$remaining[] = $log_line;
			}
		}
		$remaining = loginpress_cap_error_log_lines( $remaining );

		$deleted_count = count( $log_lines ) - count( $remaining );
		if ( $deleted_count > 0 ) {
			// Keep the (header-only) file rather than unlinking it while another request may be waiting on the lock.
			loginpress_rewrite_error_log_file( $handle, $remaining );
		}

		flock( $handle, LOCK_UN );
		fclose( $handle );

		return $deleted_count;
	}
}

if ( ! function_exists( 'loginpress_cleanup_old_error_logs' ) ) {
	/**
	 * Cleanup logs older than the retention period (daily cron).
	 *
	 * @since 7.0.0
	 * @return int Number of entries deleted.
	 */
	function loginpress_cleanup_old_error_logs() {
		$periods          = loginpress_get_error_log_retention_periods();
		$cutoff_timestamp = microtime( true ) - ( DAY_IN_SECONDS * $periods[ loginpress_get_error_log_retention_period() ] );
		$deleted_count    = 0;

		foreach ( array_keys( loginpress_get_error_log_file_list() ) as $log_file ) {
			$deleted_count += loginpress_cleanup_single_error_log_file( $log_file, $cutoff_timestamp );
		}

		return $deleted_count;
	}
}

if ( ! function_exists( 'loginpress_delete_error_logs_directory' ) ) {
	/**
	 * Remove the logs directory and everything in it (uninstall).
	 *
	 * @since 7.0.0
	 * @return void
	 */
	function loginpress_delete_error_logs_directory() {
		$error_logs_directory = loginpress_get_error_logs_directory( false );
		if ( empty( $error_logs_directory ) || ! is_dir( $error_logs_directory ) ) {
			return;
		}

		$files   = glob( trailingslashit( $error_logs_directory ) . '*' );
		$files   = false === $files ? array() : $files;
		$files[] = trailingslashit( $error_logs_directory ) . '.htaccess';
		foreach ( $files as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}

		// Remove errors/, then logs/ and loginpress/ if nothing else lives there.
		$directory = $error_logs_directory;
		for ( $depth = 0; $depth < 3; $depth++ ) {
			if ( ! @rmdir( $directory ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A non-empty parent is expected.
				break;
			}
			$directory = dirname( $directory );
		}
	}
}

if ( ! function_exists( 'loginpress_log_password_reset_mail_failure' ) ) {
	/**
	 * Log a failed password reset email (wp_mail_failed during the lost-password flow).
	 *
	 * @since 7.0.0
	 * @param WP_Error $error The wp_mail error.
	 * @return void
	 */
	function loginpress_log_password_reset_mail_failure( $error ) {
		if ( ! did_action( 'retrieve_password' ) || ! is_wp_error( $error ) ) {
			return;
		}

		$data    = $error->get_error_data();
		$to      = is_array( $data ) && ! empty( $data['to'] ) ? (array) $data['to'] : array();
		$context = array( 'to' => array_map( 'loginpress_mask_email', $to ) );

		loginpress_log_error(
			'email',
			/* translators: %s: Mailer error message. */
			sprintf( __( 'Password reset email could not be sent: %s', 'loginpress' ), $error->get_error_message() ),
			array(
				'code'    => 'password_reset_mail_failed',
				'context' => $context,
			)
		);
	}
}

if ( ! function_exists( 'loginpress_add_privacy_policy_content' ) ) {
	/**
	 * Suggest privacy policy text (Settings > Privacy > Policy Guide) for the data LoginPress stores.
	 *
	 * @since 7.0.0
	 * @return void
	 */
	function loginpress_add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<h2>' . esc_html__( 'Error logs', 'loginpress' ) . '</h2>';
		$content .= '<p class="privacy-policy-tutorial">' . esc_html__( 'LoginPress (and LoginPress Pro, if active) records errors from its features, for example a password reset email that could not be sent or a failed captcha or social login check, so site administrators can troubleshoot them.', 'loginpress' ) . '</p>';
		$content .= '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'loginpress' ) . ' </strong>' . esc_html__( 'When an error occurs while you log in, register or reset your password, we log it together with your IP address, your user ID (if you are logged in) and the address of the page you requested. The logs are stored as protected files in this site\'s uploads folder, are only visible to site administrators, and are deleted automatically after the retention period set by the site administrator (one week by default). Administrators can delete them at any time.', 'loginpress' ) . '</p>';
		$content .= '<h2>' . esc_html__( 'Login and registration add-ons', 'loginpress' ) . '</h2>';
		$content .= '<p class="privacy-policy-tutorial">' . esc_html__( 'If you use LoginPress Pro, some of its add-ons store more data while they are enabled, for example the IP addresses and usernames of failed login attempts (Limit Login Attempts) and the link between a user account and a social login profile (Social Login). If you require visitors to accept your privacy policy on the registration form, their acceptance is saved in their user profile. Describe the add-ons you use in your policy.', 'loginpress' ) . '</p>';

		wp_add_privacy_policy_content( 'LoginPress', wp_kses_post( $content ) );
	}
}

add_action( 'loginpress_cleanup_error_logs', 'loginpress_cleanup_old_error_logs' );
add_action( 'wp_mail_failed', 'loginpress_log_password_reset_mail_failure' );
add_action( 'admin_init', 'loginpress_add_privacy_policy_content' );
