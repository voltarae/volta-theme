<?php
/**
 * Starts UpdraftPlus backups and reports when they finish.
 *
 * Uses the same scheduled event UpdraftPlus's own "Backup Now" button uses, so the
 * backup runs (and resumes, for big sites) in UpdraftPlus's normal background process
 * and lands in UpdraftPlus > Existing backups with your usual remote storage.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * UpdraftPlus bridge.
 */
final class Volta_Updraft {

	const EVENT = 'updraft_backupnow_backup_all';

	/**
	 * Is UpdraftPlus active?
	 *
	 * @return bool
	 */
	public static function available() {
		return class_exists( 'UpdraftPlus' ) || has_action( self::EVENT );
	}

	/**
	 * Read an UpdraftPlus setting (site option on multisite).
	 *
	 * @param string $name Option name.
	 * @return mixed
	 */
	private static function option( $name ) {
		if ( class_exists( 'UpdraftPlus_Options' ) && method_exists( 'UpdraftPlus_Options', 'get_updraft_option' ) ) {
			return UpdraftPlus_Options::get_updraft_option( $name );
		}
		return is_multisite() ? get_site_option( $name ) : get_option( $name );
	}

	/**
	 * The last finished backup UpdraftPlus recorded.
	 *
	 * @return array{time:int,success:bool,nonce:string,errors:array}|null
	 */
	public static function last_backup() {
		$last = self::option( 'updraft_last_backup' );
		if ( ! is_array( $last ) || empty( $last['backup_time'] ) ) {
			return null;
		}
		return array(
			'time'    => (int) $last['backup_time'],
			'success' => ! empty( $last['success'] ),
			'nonce'   => isset( $last['backup_nonce'] ) ? (string) $last['backup_nonce'] : '',
			'errors'  => isset( $last['errors'] ) && is_array( $last['errors'] ) ? $last['errors'] : array(),
		);
	}

	/**
	 * Queue a full backup (database, plugins, themes, uploads, others).
	 *
	 * @param string $label Label shown in UpdraftPlus's backup list.
	 * @return array{nonce:string,started:int,args:array}
	 */
	public static function start( $label ) {
		$nonce = substr( md5( wp_generate_password( 20, false ) . microtime() ), 0, 12 );
		$args  = array(
			array(
				'nocloud'   => 0,
				'use_nonce' => $nonce,
				'label'     => $label,
			),
		);
		wp_schedule_single_event( time(), self::EVENT, $args );
		self::kick_cron();
		return array(
			'nonce'   => $nonce,
			'started' => time(),
			'args'    => $args,
		);
	}

	/**
	 * Ask WP-Cron to run now (non-blocking loopback request).
	 */
	public static function kick_cron() {
		if ( ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON ) {
			spawn_cron();
		}
	}

	/**
	 * Where a queued backup is up to.
	 *
	 * @param array $job Result of start().
	 * @return array{state:string,message:string}
	 *               state: queued | running | done | failed | stalled
	 */
	public static function status( $job ) {
		$last = self::last_backup();
		if ( $last && ( $last['nonce'] === $job['nonce'] || $last['time'] >= (int) $job['started'] ) ) {
			if ( $last['success'] ) {
				return array(
					'state'   => 'done',
					'message' => __( 'Backup finished.', 'voltas-theme' ),
				);
			}
			$first = $last['errors'] ? (string) reset( $last['errors'] ) : '';
			return array(
				'state'   => 'failed',
				/* translators: %s: error text from UpdraftPlus. */
				'message' => $first ? sprintf( __( 'UpdraftPlus reported a problem: %s', 'voltas-theme' ), wp_strip_all_tags( $first ) ) : __( 'UpdraftPlus reported that the backup did not finish.', 'voltas-theme' ),
			);
		}

		$jobdata = self::option( 'updraft_jobdata_' . $job['nonce'] );
		if ( empty( $jobdata ) ) {
			$jobdata = get_site_option( 'updraft_jobdata_' . $job['nonce'] );
		}
		if ( ! empty( $jobdata ) ) {
			$task = '';
			if ( is_array( $jobdata ) && ! empty( $jobdata['jobstatus'] ) ) {
				$task = (string) $jobdata['jobstatus'];
			}
			return array(
				'state'   => 'running',
				/* translators: %s: UpdraftPlus job stage. */
				'message' => $task ? sprintf( __( 'Backing up (%s)…', 'voltas-theme' ), $task ) : __( 'Backing up…', 'voltas-theme' ),
			);
		}

		if ( wp_next_scheduled( self::EVENT, $job['args'] ) ) {
			self::kick_cron();
			if ( time() - (int) $job['started'] > 3 * MINUTE_IN_SECONDS ) {
				return array(
					'state'   => 'stalled',
					'message' => __( 'The backup has not started after 3 minutes. WP-Cron may be disabled or blocked on this host.', 'voltas-theme' ),
				);
			}
			return array(
				'state'   => 'queued',
				'message' => __( 'Waiting for UpdraftPlus to start…', 'voltas-theme' ),
			);
		}

		// The event ran but no job data yet: starting up.
		return array(
			'state'   => 'running',
			'message' => __( 'Backing up…', 'voltas-theme' ),
		);
	}
}
