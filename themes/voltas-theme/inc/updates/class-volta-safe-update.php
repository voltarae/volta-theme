<?php
/**
 * Safe Update: the server side of Appearance > Volta's Theme > Updates.
 *
 * The browser walks through these steps one request at a time (assets/js/safe-update.js):
 *
 *   1. start          check permissions, file access, the guard, and that an update exists
 *   2. backup before  UpdraftPlus full backup, polled until finished
 *   3. baseline       load the site's pages and record how they look before the update
 *   4. update         install the new version(s) from GitHub (a rollback copy is saved first)
 *   5. check          load the same pages again (handled by the guard, see below)
 *   6. rollback       only if the check found new errors (handled by the guard)
 *   7. backup after   UpdraftPlus full backup of the updated site
 *   8. finish         write the log entry
 *
 * Steps 5 and 6 are answered by the Volta Update Guard mu-plugin before the theme loads,
 * so they work even if the new version can't load at all.
 *
 * Keep the action names and fields stable: during an update the page that started it
 * (old version's script) talks to the new version's handlers.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Safe Update steps.
 */
// phpcs:disable WordPress.Security.NonceVerification.Missing -- every AJAX handler starts with self::guard_request(), which checks the nonce and capability.
final class Volta_Safe_Update {

	const RUN_OPTION = 'volta_safe_update_run';
	const LOG_OPTION = 'volta_safe_update_log';
	const NONCE      = 'volta_safe_update';

	/**
	 * Hook in.
	 */
	public static function init() {
		foreach ( array( 'start', 'backup', 'backup_status', 'baseline', 'update', 'finish' ) as $step ) {
			add_action( 'wp_ajax_volta_su_' . $step, array( __CLASS__, 'ajax_' . $step ) );
		}
	}

	/**
	 * The current or last run.
	 *
	 * @return array|null
	 */
	public static function run() {
		$run = get_option( self::RUN_OPTION );
		return is_array( $run ) && ! empty( $run['id'] ) ? $run : null;
	}

	/**
	 * Is an update in progress (started in the last 3 hours and not finished)?
	 *
	 * @return bool
	 */
	public static function is_running() {
		$run = self::run();
		return $run && 'running' === $run['status'] && (int) $run['started'] > time() - 3 * HOUR_IN_SECONDS;
	}

	/**
	 * Save the run.
	 *
	 * @param array $run Run data.
	 */
	private static function save( $run ) {
		update_option( self::RUN_OPTION, $run, false );
	}

	/**
	 * Add a line to the run's step log.
	 *
	 * @param array  $run     Run data (by reference).
	 * @param string $message Message.
	 */
	private static function note( &$run, $message ) {
		$run['notes'][] = array( time(), $message );
	}

	/**
	 * Common checks for every step.
	 *
	 * @param bool $need_run Require a running update.
	 * @return array|null The run.
	 */
	private static function guard_request( $need_run = true ) {
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) || ! current_user_can( 'update_themes' ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired. Reload the page.', 'voltas-theme' ) ), 403 );
		}
		if ( ! $need_run ) {
			return null;
		}
		$run = self::run();
		$id  = isset( $_POST['run'] ) ? sanitize_key( wp_unslash( $_POST['run'] ) ) : '';
		if ( ! $run || $run['id'] !== $id ) {
			wp_send_json_error( array( 'message' => __( 'This update is no longer active. Reload the page.', 'voltas-theme' ) ), 409 );
		}
		return $run;
	}

	/**
	 * Load the WordPress admin includes the upgrader needs.
	 */
	private static function load_admin_includes() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	}

	/**
	 * Step 1: start.
	 */
	public static function ajax_start() {
		self::guard_request( false );
		self::load_admin_includes();

		$requested = isset( $_POST['themes'] ) ? array_map( 'sanitize_file_name', (array) wp_unslash( $_POST['themes'] ) ) : array();
		$backup    = ! empty( $_POST['backup'] );
		$force     = ! empty( $_POST['force'] );

		if ( self::is_running() && ! $force ) {
			$run = self::run();
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %s: time. */
						__( 'Another update started at %s and has not finished. Start anyway only if that one was abandoned.', 'voltas-theme' ),
						wp_date( get_option( 'time_format' ), (int) $run['started'] )
					),
					'busy'    => true,
				),
				409
			);
		}

		if ( 'direct' !== get_filesystem_method( array(), get_theme_root() ) ) {
			wp_send_json_error( array( 'message' => __( 'WordPress cannot write to the themes folder directly on this host (it would ask for FTP details). One-click updates need direct file access: ask the host to fix file ownership, or set FS_METHOD to "direct" in wp-config.php if they confirm it is safe.', 'voltas-theme' ) ), 400 );
		}

		$guard = Volta_Guard_Installer::ensure();
		if ( is_wp_error( $guard ) || ! Volta_Guard_Installer::is_active() ) {
			wp_send_json_error( array( 'message' => is_wp_error( $guard ) ? $guard->get_error_message() : __( 'The update guard could not be loaded.', 'voltas-theme' ) ), 400 );
		}

		if ( $backup && ! Volta_Updraft::available() ) {
			wp_send_json_error( array( 'message' => __( 'UpdraftPlus is not active. Activate it, or untick the backup option.', 'voltas-theme' ) ), 400 );
		}

		Volta_GitHub_Updater::refresh();

		// Parent theme first, then child themes.
		$managed = Volta_GitHub_Updater::managed_themes();
		$themes  = array();
		$from    = array();
		$to      = array();
		$names   = array();
		foreach ( $managed as $slug => $m ) {
			if ( ! in_array( $slug, $requested, true ) ) {
				continue;
			}
			$release = Volta_GitHub_Updater::release_for( $slug );
			if ( empty( $release['update_available'] ) ) {
				continue;
			}
			$themes[ $slug ] = $m['theme']->get_template() === $slug ? 0 : 1;
			$from[ $slug ]   = $m['version'];
			$to[ $slug ]     = $release['version'];
			$names[ $slug ]  = $m['name'];
		}
		asort( $themes );
		$themes = array_keys( $themes );

		if ( ! $themes ) {
			wp_send_json_error( array( 'message' => __( 'No updates to install. Use "Check for updates" to refresh.', 'voltas-theme' ) ), 400 );
		}

		$summary = array();
		foreach ( $themes as $slug ) {
			$summary[] = sprintf( '%s %s → %s', $names[ $slug ], $from[ $slug ], $to[ $slug ] );
		}

		$run = array(
			'id'      => strtolower( wp_generate_password( 12, false ) ),
			'user'    => get_current_user_id(),
			'started' => time(),
			'status'  => 'running',
			'themes'  => $themes,
			'names'   => $names,
			'from'    => $from,
			'to'      => $to,
			'summary' => implode( ', ', $summary ),
			'backup'  => $backup,
			'jobs'    => array(),
			'notes'   => array(),
		);
		self::note( $run, 'Started: ' . $run['summary'] );
		self::save( $run );

		wp_send_json_success(
			array(
				'run'     => $run['id'],
				'summary' => $run['summary'],
				'backup'  => $backup,
			)
		);
	}

	/**
	 * Step 2 / 7: start an UpdraftPlus backup.
	 */
	public static function ajax_backup() {
		$run   = self::guard_request();
		$phase = isset( $_POST['phase'] ) && 'after' === $_POST['phase'] ? 'after' : 'before';
		if ( empty( $run['backup'] ) ) {
			wp_send_json_success( array( 'skipped' => true ) );
		}
		if ( ! Volta_Updraft::available() ) {
			wp_send_json_error( array( 'message' => __( 'UpdraftPlus is not active.', 'voltas-theme' ) ), 400 );
		}
		$label = ( 'before' === $phase ? 'Before update: ' : 'After update: ' ) . $run['summary'];
		$job   = Volta_Updraft::start( $label );

		$run['jobs'][ $phase ] = $job;
		self::note( $run, 'UpdraftPlus backup queued (' . $phase . ').' );
		self::save( $run );
		wp_send_json_success( array( 'nonce' => $job['nonce'] ) );
	}

	/**
	 * Step 2 / 7: poll the backup.
	 */
	public static function ajax_backup_status() {
		$run   = self::guard_request();
		$phase = isset( $_POST['phase'] ) && 'after' === $_POST['phase'] ? 'after' : 'before';
		if ( empty( $run['jobs'][ $phase ] ) ) {
			wp_send_json_error( array( 'message' => __( 'No backup was started.', 'voltas-theme' ) ), 400 );
		}

		// "I made a backup myself" / "Continue anyway" from the screen.
		if ( ! empty( $_POST['override'] ) ) {
			$why = 'failed' === $_POST['override'] ? 'continued after a failed backup' : 'continued with a manual backup';
			self::note( $run, 'Backup (' . $phase . '): ' . $why . '.' );
			$run['jobs'][ $phase ]['override'] = $why;
			self::save( $run );
			wp_send_json_success(
				array(
					'state'   => 'done',
					'message' => $why,
				)
			);
		}

		$status = Volta_Updraft::status( $run['jobs'][ $phase ] );
		if ( in_array( $status['state'], array( 'done', 'failed' ), true ) && empty( $run['jobs'][ $phase ]['state'] ) ) {
			$run['jobs'][ $phase ]['state'] = $status['state'];
			self::note( $run, 'Backup (' . $phase . '): ' . $status['message'] );
			self::save( $run );
		}
		wp_send_json_success( $status );
	}

	/**
	 * Step 3: health check before the update.
	 */
	public static function ajax_baseline() {
		$run = self::guard_request();
		if ( ! function_exists( 'volta_guard_health_check' ) ) {
			wp_send_json_error( array( 'message' => __( 'The update guard is not loaded.', 'voltas-theme' ) ), 500 );
		}
		$baseline        = volta_guard_health_check();
		$run['baseline'] = $baseline;
		$failing         = array();
		foreach ( $baseline['results'] as $result ) {
			if ( ! $result['ok'] ) {
				$failing[] = $result['label'] . ': ' . $result['problem'];
			}
		}
		self::note( $run, 'Pre-update check: ' . ( $failing ? count( $failing ) . ' page(s) already failing.' : 'all pages OK.' ) );
		self::save( $run );
		wp_send_json_success(
			array(
				'failing' => $failing,
				'results' => array_values( $baseline['results'] ),
			)
		);
	}

	/**
	 * Step 4: install the update(s).
	 */
	public static function ajax_update() {
		$run = self::guard_request();
		self::load_admin_includes();

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		WP_Filesystem();

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Theme_Upgrader( $skin );
		$errors   = array();
		$updated  = array();

		foreach ( $run['themes'] as $slug ) {
			$result = $upgrader->upgrade( $slug );
			wp_clean_themes_cache();
			$headers = get_file_data( get_theme_root( $slug ) . '/' . $slug . '/style.css', array( 'Version' => 'Version' ) );

			if ( is_wp_error( $result ) ) {
				$errors[] = $run['names'][ $slug ] . ': ' . $result->get_error_message();
			} elseif ( $skin->get_errors()->has_errors() ) {
				$errors[] = $run['names'][ $slug ] . ': ' . $skin->get_error_messages();
			} elseif ( ! $result ) {
				$errors[] = $run['names'][ $slug ] . ': ' . __( 'WordPress did not install the update (it may already be up to date).', 'voltas-theme' );
			} elseif ( version_compare( (string) $headers['Version'], (string) $run['to'][ $slug ], '!=' ) ) {
				/* translators: 1: theme, 2: expected version, 3: installed version. */
				$errors[] = sprintf( __( '%1$s: expected version %2$s but found %3$s after installing.', 'voltas-theme' ), $run['names'][ $slug ], $run['to'][ $slug ], $headers['Version'] );
			} else {
				$updated[] = $slug;
			}
			if ( $errors ) {
				break;
			}
		}

		$run['updated'] = $updated;
		self::note( $run, $errors ? 'Install failed: ' . implode( ' ', $errors ) : 'Installed: ' . implode( ', ', $updated ) );
		self::save( $run );

		if ( $errors ) {
			wp_send_json_error(
				array(
					'message'  => implode( ' ', $errors ),
					'rollback' => ! empty( $updated ) || self::any_snapshot( $run['themes'] ),
				),
				500
			);
		}
		wp_send_json_success( array( 'updated' => $updated ) );
	}

	/**
	 * Is there a rollback copy for any of these themes taken during this run?
	 *
	 * @param string[] $themes Theme folder names.
	 * @return bool
	 */
	private static function any_snapshot( $themes ) {
		$run = self::run();
		foreach ( $themes as $slug ) {
			$info = function_exists( 'volta_guard_snapshot_info' ) ? volta_guard_snapshot_info( $slug ) : null;
			if ( $info && $run && (int) $info['time'] >= (int) $run['started'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Step 8: finish and log.
	 */
	public static function ajax_finish() {
		$run     = self::guard_request();
		$allowed = array( 'done', 'rolled-back', 'failed', 'cancelled' );
		$status  = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'done';
		$status  = in_array( $status, $allowed, true ) ? $status : 'failed';
		$detail  = isset( $_POST['detail'] ) ? sanitize_textarea_field( wp_unslash( $_POST['detail'] ) ) : '';

		if ( 'done' === $status && function_exists( 'volta_guard_unwatch' ) ) {
			volta_guard_unwatch();
		}

		$run['status']   = $status;
		$run['finished'] = time();
		self::note( $run, 'Finished: ' . $status . ( $detail ? ' — ' . $detail : '' ) );
		self::save( $run );

		$log = get_option( self::LOG_OPTION, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'user'    => get_current_user_id(),
				'summary' => $run['summary'],
				'status'  => $status,
				'detail'  => $detail,
				'backup'  => ! empty( $run['backup'] ),
				'notes'   => $run['notes'],
			)
		);
		update_option( self::LOG_OPTION, array_slice( $log, 0, 20 ), false );

		delete_site_transient( 'update_themes' );
		wp_send_json_success( array( 'status' => $status ) );
	}
}
