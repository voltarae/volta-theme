<?php
/**
 * Plugin Name: Volta Update Guard
 * Description: Installed and kept up to date by Volta's Theme. Saves a copy of a theme before it updates, checks the site afterwards, and puts the old copy back if the update broke the site. It loads before themes, so it still works when a theme update causes a fatal error.
 * Version:     1.0.0
 * Author:      Volta Rae
 * License:     GPL-2.0-or-later
 *
 * Safe to leave in place if Volta's Theme is removed: without a watch window or a
 * request from the Safe Update screen it does nothing.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'VOLTA_GUARD_VERSION' ) ) {
	return;
}
define( 'VOLTA_GUARD_VERSION', '1.0.0' );

/* -------------------------------------------------------------------------
 * Snapshots and restore
 * ---------------------------------------------------------------------- */

/**
 * Folder that holds theme snapshots.
 *
 * @return string
 */
function volta_guard_dir() {
	return WP_CONTENT_DIR . '/volta-rollback';
}

/**
 * Create the snapshot folder and block web access to it.
 *
 * @return bool
 */
function volta_guard_prepare_dir() {
	$dir = volta_guard_dir();
	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return false;
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "# Theme snapshots for rollback. Not for the web.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
	return is_writable( $dir );
}

/**
 * A safe theme folder name, or '' if it isn't one.
 *
 * @param string $slug Theme folder name.
 * @return string
 */
function volta_guard_clean_slug( $slug ) {
	$slug = (string) $slug;
	return ( preg_match( '/^[A-Za-z0-9._-]+$/', $slug ) && false === strpos( $slug, '..' ) ) ? $slug : '';
}

/**
 * Absolute path of an installed theme folder.
 *
 * @param string $slug Theme folder name.
 * @return string
 */
function volta_guard_theme_path( $slug ) {
	return untrailingslashit( get_theme_root( $slug ) ) . '/' . $slug;
}

/**
 * Copy a folder recursively.
 *
 * @param string $src Source folder.
 * @param string $dst Destination folder (created).
 * @return bool
 */
function volta_guard_rcopy( $src, $dst ) {
	if ( ! is_dir( $src ) || ( ! is_dir( $dst ) && ! wp_mkdir_p( $dst ) ) ) {
		return false;
	}
	$items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);
	foreach ( $items as $item ) {
		$target = $dst . '/' . substr( $item->getPathname(), strlen( $src ) + 1 );
		if ( $item->isLink() ) {
			continue;
		}
		if ( $item->isDir() ) {
			if ( ! is_dir( $target ) && ! mkdir( $target, 0755, true ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
				return false;
			}
		} elseif ( ! copy( $item->getPathname(), $target ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Delete a folder recursively.
 *
 * @param string $dir Folder.
 * @return bool
 */
function volta_guard_rdelete( $dir ) {
	if ( ! file_exists( $dir ) && ! is_link( $dir ) ) {
		return true;
	}
	if ( is_file( $dir ) || is_link( $dir ) ) {
		return unlink( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
	}
	$items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $items as $item ) {
		if ( $item->isDir() && ! $item->isLink() ) {
			rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		} else {
			unlink( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
		}
	}
	return rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}

/**
 * Save a copy of a theme as it is now.
 *
 * @param string $slug Theme folder name.
 * @return true|WP_Error
 */
function volta_guard_snapshot( $slug ) {
	$slug = volta_guard_clean_slug( $slug );
	$src  = $slug ? volta_guard_theme_path( $slug ) : '';
	if ( ! $slug || ! is_dir( $src ) ) {
		return new WP_Error( 'volta_guard_snapshot', 'Theme folder not found.' );
	}
	if ( ! volta_guard_prepare_dir() ) {
		return new WP_Error( 'volta_guard_snapshot', 'Cannot write to wp-content/volta-rollback.' );
	}
	$dst = volta_guard_dir() . '/' . $slug;
	$tmp = $dst . '.tmp';
	volta_guard_rdelete( $tmp );
	if ( ! volta_guard_rcopy( $src, $tmp ) ) {
		volta_guard_rdelete( $tmp );
		return new WP_Error( 'volta_guard_snapshot', 'Copying the theme failed (disk space or permissions).' );
	}
	volta_guard_rdelete( $dst );
	if ( ! rename( $tmp, $dst ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		return new WP_Error( 'volta_guard_snapshot', 'Could not finish the theme copy.' );
	}
	$headers = get_file_data( $src . '/style.css', array( 'Version' => 'Version' ) );
	file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		volta_guard_dir() . '/' . $slug . '.json',
		wp_json_encode(
			array(
				'slug'    => $slug,
				'version' => $headers['Version'],
				'time'    => time(),
			)
		)
	);
	return true;
}

/**
 * Snapshot details for a theme.
 *
 * @param string $slug Theme folder name.
 * @return array{slug:string,version:string,time:int}|null
 */
function volta_guard_snapshot_info( $slug ) {
	$slug = volta_guard_clean_slug( $slug );
	$file = volta_guard_dir() . '/' . $slug . '.json';
	if ( ! $slug || ! is_dir( volta_guard_dir() . '/' . $slug ) || ! is_readable( $file ) ) {
		return null;
	}
	$info = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	return is_array( $info ) ? $info : null;
}

/**
 * Put a theme back from its snapshot. The broken copy is kept as <slug>.failed for inspection.
 *
 * @param string $slug Theme folder name.
 * @return true|WP_Error
 */
function volta_guard_restore( $slug ) {
	$slug = volta_guard_clean_slug( $slug );
	$snap = volta_guard_dir() . '/' . $slug;
	if ( ! $slug || ! is_dir( $snap ) ) {
		return new WP_Error( 'volta_guard_restore', 'No saved copy of this theme to restore.' );
	}
	$live   = volta_guard_theme_path( $slug );
	$failed = volta_guard_dir() . '/' . $slug . '.failed';

	volta_guard_rdelete( $failed );
	if ( is_dir( $live ) && ! rename( $live, $failed ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		volta_guard_rcopy( $live, $failed );
		volta_guard_rdelete( $live );
	}
	if ( ! volta_guard_rcopy( $snap, $live ) ) {
		return new WP_Error( 'volta_guard_restore', 'Copying the saved theme back failed. The saved copy is still in wp-content/volta-rollback/' . $slug . '.' );
	}

	// Make PHP pick up the restored files straight away.
	if ( function_exists( 'opcache_invalidate' ) ) {
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $live, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			if ( 'php' === strtolower( $file->getExtension() ) ) {
				@opcache_invalidate( $file->getPathname(), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
	}
	if ( function_exists( 'wp_clean_themes_cache' ) ) {
		wp_clean_themes_cache();
	}
	delete_site_transient( 'update_themes' );
	return true;
}

/* -------------------------------------------------------------------------
 * Watch window: automatic rollback on a fatal error right after an update
 * ---------------------------------------------------------------------- */

/**
 * Start watching themes that were just updated.
 *
 * @param string[] $slugs   Theme folder names.
 * @param int      $seconds How long to watch.
 * @param string   $source  What started the watch.
 */
function volta_guard_watch( $slugs, $seconds = 900, $source = 'update' ) {
	$slugs = array_values( array_filter( array_map( 'volta_guard_clean_slug', (array) $slugs ) ) );
	$watch = get_option( 'volta_guard_watch' );
	if ( is_array( $watch ) && ! empty( $watch['slugs'] ) && $watch['until'] > time() ) {
		$slugs = array_values( array_unique( array_merge( $watch['slugs'], $slugs ) ) );
	}
	update_option(
		'volta_guard_watch',
		array(
			'slugs'  => $slugs,
			'until'  => time() + (int) $seconds,
			'source' => $source,
		),
		true
	);
}

/**
 * Stop watching.
 */
function volta_guard_unwatch() {
	delete_option( 'volta_guard_watch' );
}

/**
 * The active watch, or null.
 *
 * @return array{slugs:string[],until:int,source:string}|null
 */
function volta_guard_active_watch() {
	$watch = get_option( 'volta_guard_watch' );
	if ( ! is_array( $watch ) || empty( $watch['slugs'] ) ) {
		return null;
	}
	if ( (int) $watch['until'] < time() ) {
		volta_guard_unwatch();
		return null;
	}
	return $watch;
}

/**
 * If a fatal error came from a watched theme, restore the watched themes.
 *
 * @param array|null $error Result of error_get_last().
 * @return bool True if a rollback ran.
 */
function volta_guard_handle_fatal( $error ) {
	static $done = false;
	if ( $done || ! is_array( $error ) || empty( $error['file'] ) ) {
		return false;
	}
	if ( ! in_array( (int) $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ), true ) ) {
		return false;
	}
	$watch = volta_guard_active_watch();
	if ( ! $watch ) {
		return false;
	}
	$file = wp_normalize_path( $error['file'] );
	$hit  = false;
	foreach ( $watch['slugs'] as $slug ) {
		if ( 0 === strpos( $file, wp_normalize_path( volta_guard_theme_path( $slug ) ) . '/' ) ) {
			$hit = true;
			break;
		}
	}
	if ( ! $hit ) {
		return false;
	}

	// One request restores; others wait for it.
	$lock = get_option( 'volta_guard_restoring' );
	if ( $lock && (int) $lock > time() - 120 ) {
		return false;
	}
	delete_option( 'volta_guard_restoring' );
	if ( ! add_option( 'volta_guard_restoring', time(), '', false ) ) {
		return false;
	}
	$done = true;

	$restored = array();
	foreach ( $watch['slugs'] as $slug ) {
		if ( volta_guard_snapshot_info( $slug ) && true === volta_guard_restore( $slug ) ) {
			$restored[] = $slug;
		}
	}
	volta_guard_unwatch();
	volta_guard_log(
		array(
			'event'    => 'auto-rollback',
			'restored' => $restored,
			'error'    => wp_strip_all_tags( (string) $error['message'] ) . ' in ' . basename( $file ) . ':' . (int) $error['line'],
		)
	);
	update_option(
		'volta_guard_notice',
		array(
			'time'     => time(),
			'restored' => $restored,
			'error'    => wp_strip_all_tags( (string) $error['message'] ),
		),
		false
	);
	delete_option( 'volta_guard_restoring' );
	return ! empty( $restored );
}

/**
 * Inside WordPress's own fatal error handler (it ends the request, so this runs first).
 *
 * @param string $message Error page message.
 * @param array  $error   The PHP error.
 * @return string
 */
function volta_guard_on_wp_fatal( $message, $error ) {
	if ( volta_guard_handle_fatal( $error ) ) {
		$message .= '<p><strong>The last theme update caused this error and has been rolled back automatically. Reload the page.</strong></p>';
	}
	return $message;
}

/**
 * Fallback when WordPress's fatal error handler is turned off.
 */
function volta_guard_on_shutdown() {
	volta_guard_handle_fatal( error_get_last() );
}

if ( volta_guard_active_watch() ) {
	add_filter( 'wp_php_error_message', 'volta_guard_on_wp_fatal', 1, 2 );
	register_shutdown_function( 'volta_guard_on_shutdown' );
}

/* -------------------------------------------------------------------------
 * Health check
 * ---------------------------------------------------------------------- */

/**
 * The PHP error log WordPress writes to, if there is one we can read.
 *
 * @return string
 */
function volta_guard_error_log_path() {
	$path = '';
	if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
		$path = is_string( WP_DEBUG_LOG ) && ! in_array( strtolower( WP_DEBUG_LOG ), array( '1', 'true' ), true ) ? WP_DEBUG_LOG : WP_CONTENT_DIR . '/debug.log';
	} elseif ( ini_get( 'error_log' ) ) {
		$path = (string) ini_get( 'error_log' );
	}
	return ( $path && is_file( $path ) && is_readable( $path ) ) ? $path : '';
}

/**
 * Pages to test: home, a few real pages, a missing page, and the dashboard.
 *
 * @return array<string,array{url:string,type:string}>
 */
function volta_guard_check_targets() {
	$targets = array(
		'home' => array(
			'label' => 'Home page',
			'url'   => home_url( '/' ),
			'type'  => 'front',
		),
	);
	$front = (int) get_option( 'page_on_front' );
	$pages = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'publish',
			'numberposts'      => 3,
			'orderby'          => 'menu_order title',
			'order'            => 'ASC',
			'exclude'          => $front ? array( $front ) : array(),
			'has_password'     => false,
			'suppress_filters' => true,
		)
	);
	foreach ( $pages as $page ) {
		$targets[ 'page-' . $page->ID ] = array(
			'label' => 'Page: ' . wp_strip_all_tags( get_the_title( $page ) ),
			'url'   => get_permalink( $page ),
			'type'  => 'front',
		);
	}
	$posts = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'numberposts'      => 1,
			'has_password'     => false,
			'suppress_filters' => true,
		)
	);
	if ( $posts ) {
		$targets[ 'post-' . $posts[0]->ID ] = array(
			'label' => 'Latest post',
			'url'   => get_permalink( $posts[0] ),
			'type'  => 'front',
		);
	}
	$targets['missing'] = array(
		'label' => 'Missing page (404 template)',
		'url'   => home_url( '/volta-health-check-missing-page/' ),
		'type'  => 'missing',
	);
	$targets['admin'] = array(
		'label' => 'Dashboard',
		'url'   => admin_url( 'index.php' ),
		'type'  => 'admin',
	);
	return apply_filters( 'volta_guard_check_targets', $targets );
}

/**
 * Load each target over HTTP and look for errors.
 *
 * @param array|null $log_from Error log position from an earlier check: array( 'path' => ..., 'size' => ... ).
 * @return array<string,mixed>
 */
function volta_guard_health_check( $log_from = null ) {
	$results = array();
	$markers = array(
		'There has been a critical error',
		'<b>Fatal error</b>',
		'<b>Parse error</b>',
		'PHP Fatal error',
		'Uncaught Error:',
		'Uncaught TypeError',
		'Uncaught Exception',
		'Error establishing a database connection',
	);
	$cookies = array();
	foreach ( $_COOKIE as $name => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_string( $value ) && preg_match( '/^wordpress_/', (string) $name ) ) {
			$cookies[ $name ] = wp_unslash( $value );
		}
	}

	foreach ( volta_guard_check_targets() as $key => $target ) {
		$args = array(
			'timeout'     => 30,
			'redirection' => 3,
			'sslverify'   => (bool) apply_filters( 'https_local_ssl_verify', false ),
			'headers'     => array( 'Cache-Control' => 'no-cache' ),
		);
		if ( 'admin' === $target['type'] ) {
			$args['cookies'] = $cookies;
		}
		$url      = add_query_arg( 'volta-health', time() . wp_rand( 100, 999 ), $target['url'] );
		$start    = microtime( true );
		$response = wp_remote_get( $url, $args );
		$time     = round( microtime( true ) - $start, 2 );
		$problem  = '';
		$code     = 0;
		$skipped  = false;

		if ( is_wp_error( $response ) ) {
			$problem = 'Request failed: ' . $response->get_error_message();
		} else {
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = (string) wp_remote_retrieve_body( $response );
			foreach ( $markers as $marker ) {
				if ( false !== stripos( $body, $marker ) ) {
					$problem = 'Error on page: "' . $marker . '"';
					break;
				}
			}
			if ( ! $problem ) {
				if ( $code >= 500 ) {
					$problem = 'Server error (HTTP ' . $code . ')';
				} elseif ( 'front' === $target['type'] && 200 !== $code ) {
					$problem = 'Unexpected HTTP ' . $code;
				} elseif ( 'missing' === $target['type'] && 404 !== $code ) {
					$problem = 'Expected a 404 page, got HTTP ' . $code;
				} elseif ( 'admin' !== $target['type'] && false === stripos( $body, '</html>' ) ) {
					$problem = 'Page stopped part-way (no closing </html>)';
				} elseif ( 'admin' === $target['type'] && false === strpos( $body, 'id="adminmenu"' ) ) {
					// Not logged in over loopback (some hosts strip cookies): can't judge, don't fail.
					$skipped = true;
				}
			}
		}

		$results[ $key ] = array(
			'label'   => $target['label'],
			'url'     => $target['url'],
			'code'    => $code,
			'time'    => $time,
			'ok'      => '' === $problem,
			'skipped' => $skipped,
			'problem' => $problem,
		);
	}

	// New fatal errors in the PHP error log since $log_from.
	$log_path   = volta_guard_error_log_path();
	$log_size   = $log_path ? (int) filesize( $log_path ) : 0;
	$log_errors = array();
	if ( $log_path && is_array( $log_from ) && $log_from['path'] === $log_path && $log_size > (int) $log_from['size'] ) {
		$handle = fopen( $log_path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( $handle ) {
			$start = max( (int) $log_from['size'], $log_size - 262144 );
			fseek( $handle, $start );
			$chunk = (string) fread( $handle, $log_size - $start ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			foreach ( preg_split( '/\R/', $chunk ) as $line ) {
				if ( preg_match( '/PHP (Fatal|Parse) error/i', $line ) ) {
					$log_errors[] = substr( trim( $line ), 0, 400 );
				}
			}
			$log_errors = array_slice( array_unique( $log_errors ), 0, 10 );
		}
	}

	return array(
		'time'       => time(),
		'results'    => $results,
		'log'        => array(
			'path' => $log_path,
			'size' => $log_size,
		),
		'log_errors' => $log_errors,
	);
}

/**
 * Compare a check after the update with the one before it.
 *
 * A page only counts against the update if it worked before and fails now, so problems
 * the site already had don't trigger a rollback.
 *
 * @param array      $after  Check after the update.
 * @param array|null $before Check before the update.
 * @return array{passed:bool,regressions:string[],existing:string[]}
 */
function volta_guard_compare( $after, $before ) {
	$regressions = array();
	$existing    = array();
	foreach ( $after['results'] as $key => $result ) {
		if ( $result['ok'] ) {
			continue;
		}
		$was_ok = ! $before || ! isset( $before['results'][ $key ] ) || $before['results'][ $key ]['ok'];
		$line   = $result['label'] . ': ' . $result['problem'];
		if ( $was_ok ) {
			$regressions[] = $line;
		} else {
			$existing[] = $line;
		}
	}
	foreach ( $after['log_errors'] as $line ) {
		$regressions[] = 'Error log: ' . $line;
	}
	return array(
		'passed'      => empty( $regressions ),
		'regressions' => $regressions,
		'existing'    => $existing,
	);
}

/* -------------------------------------------------------------------------
 * Log and AJAX endpoints (run before the theme loads)
 * ---------------------------------------------------------------------- */

/**
 * Keep a short history of guard events.
 *
 * @param array $entry Event details.
 */
function volta_guard_log( $entry ) {
	$log = get_option( 'volta_guard_log', array() );
	$log = is_array( $log ) ? $log : array();
	array_unshift( $log, array_merge( array( 'time' => time() ), $entry ) );
	update_option( 'volta_guard_log', array_slice( $log, 0, 30 ), false );
}

/**
 * Handle the Safe Update screen's check and rollback requests before the theme loads,
 * so they still work if the new theme version has a fatal error.
 */
function volta_guard_ajax_router() {
	if ( ! wp_doing_ajax() || empty( $_REQUEST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$action = sanitize_key( wp_unslash( $_REQUEST['action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! in_array( $action, array( 'volta_guard_check', 'volta_guard_rollback' ), true ) ) {
		return;
	}
	if ( ! check_ajax_referer( 'volta_safe_update', 'nonce', false ) || ! current_user_can( 'update_themes' ) ) {
		wp_send_json_error( array( 'message' => 'Your session expired. Reload the page.' ), 403 );
	}

	$run = get_option( 'volta_safe_update_run' );
	if ( ! is_array( $run ) || empty( $run['id'] ) ) {
		wp_send_json_error( array( 'message' => 'No update is in progress.' ), 400 );
	}

	if ( 'volta_guard_check' === $action ) {
		$before  = isset( $run['baseline'] ) ? $run['baseline'] : null;
		$after   = volta_guard_health_check( $before ? $before['log'] : null );
		$verdict = volta_guard_compare( $after, $before );

		$run['check']   = $after;
		$run['verdict'] = $verdict;
		update_option( 'volta_safe_update_run', $run, false );
		if ( $verdict['passed'] ) {
			volta_guard_unwatch();
		}
		wp_send_json_success(
			array(
				'passed'      => $verdict['passed'],
				'regressions' => $verdict['regressions'],
				'existing'    => $verdict['existing'],
				'results'     => array_values( $after['results'] ),
			)
		);
	}

	// Rollback.
	$restored = array();
	$errors   = array();
	foreach ( (array) $run['themes'] as $slug ) {
		$result = volta_guard_restore( $slug );
		if ( true === $result ) {
			$restored[] = $slug;
		} else {
			$errors[] = $slug . ': ' . $result->get_error_message();
		}
	}
	volta_guard_unwatch();
	volta_guard_log(
		array(
			'event'    => 'rollback',
			'restored' => $restored,
			'errors'   => $errors,
		)
	);
	$run['rolled_back'] = $restored;
	update_option( 'volta_safe_update_run', $run, false );

	if ( $errors ) {
		wp_send_json_error( array( 'message' => implode( ' ', $errors ) ), 500 );
	}
	// Confirm the site works again on the old version.
	$after = volta_guard_health_check();
	wp_send_json_success(
		array(
			'restored' => $restored,
			'passed'   => volta_guard_compare( $after, isset( $run['baseline'] ) ? $run['baseline'] : null )['passed'],
			'results'  => array_values( $after['results'] ),
		)
	);
}
add_action( 'setup_theme', 'volta_guard_ajax_router', 0 );

/**
 * After an automatic rollback, tell administrators once.
 */
function volta_guard_admin_notice() {
	$notice = get_option( 'volta_guard_notice' );
	// Not during a Safe Update health check: the notice quotes the error and would read as a new one.
	if ( ! is_array( $notice ) || ! current_user_can( 'update_themes' ) || isset( $_GET['volta-health'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	delete_option( 'volta_guard_notice' );
	printf(
		'<div class="notice notice-error"><p><strong>%s</strong> %s</p><p><code>%s</code></p></div>',
		esc_html__( 'A theme update was rolled back automatically.', 'voltas-theme' ),
		esc_html(
			sprintf(
				/* translators: %s: theme folder names. */
				__( 'The site hit a fatal error right after updating, so the previous version of %s was put back.', 'voltas-theme' ),
				implode( ', ', (array) $notice['restored'] )
			)
		),
		esc_html( (string) $notice['error'] )
	);
}
add_action( 'admin_notices', 'volta_guard_admin_notice' );
