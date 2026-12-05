<?php
/**
 * Installs and updates the Volta Update Guard must-use plugin, and snapshots themes
 * before every update (Safe Update or WordPress's own "Update now").
 *
 * The guard lives in wp-content/mu-plugins so it loads before any theme. That is what
 * lets it roll back an update that breaks the theme itself.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Guard installer.
 */
final class Volta_Guard_Installer {

	const FILE = 'volta-update-guard.php';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_filter( 'upgrader_pre_install', array( __CLASS__, 'before_theme_update' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'after_theme_update' ), 10, 2 );
	}

	/**
	 * Path of the bundled guard.
	 *
	 * @return string
	 */
	private static function source() {
		return VOLTA_THEME_DIR . '/inc/updates/guard/' . self::FILE;
	}

	/**
	 * Path of the installed guard.
	 *
	 * @return string
	 */
	public static function target() {
		return WPMU_PLUGIN_DIR . '/' . self::FILE;
	}

	/**
	 * Version in a guard file.
	 *
	 * @param string $file Path.
	 * @return string
	 */
	private static function version_of( $file ) {
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$data = get_file_data( $file, array( 'Version' => 'Version' ) );
		return (string) $data['Version'];
	}

	/**
	 * Is the guard installed and loaded?
	 *
	 * @return bool
	 */
	public static function is_active() {
		return function_exists( 'volta_guard_snapshot' );
	}

	/**
	 * Install the guard, or update it when the theme ships a newer one.
	 *
	 * @return true|WP_Error
	 */
	public static function ensure() {
		$source = self::source();
		$target = self::target();
		$have   = self::version_of( $target );
		$ship   = self::version_of( $source );
		if ( $have && version_compare( $have, $ship, '>=' ) ) {
			if ( ! self::is_active() ) {
				require_once $target;
			}
			return true;
		}
		if ( ! is_dir( WPMU_PLUGIN_DIR ) && ! wp_mkdir_p( WPMU_PLUGIN_DIR ) ) {
			return new WP_Error( 'volta_guard', __( 'Could not create wp-content/mu-plugins.', 'voltas-theme' ) );
		}
		$tmp = $target . '.tmp';
		if ( ! @copy( $source, $tmp ) || ! @rename( $tmp, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink
			return new WP_Error( 'volta_guard', __( 'Could not write wp-content/mu-plugins/volta-update-guard.php. Check folder permissions.', 'voltas-theme' ) );
		}
		if ( function_exists( 'opcache_invalidate' ) ) {
			@opcache_invalidate( $target, true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		if ( ! self::is_active() ) {
			require_once $target;
		}
		return true;
	}

	/**
	 * Install quietly on admin screens (only for people who can update themes).
	 */
	public static function maybe_install() {
		if ( wp_doing_ajax() || ! current_user_can( 'update_themes' ) ) {
			return;
		}
		$have = self::version_of( self::target() );
		if ( ! $have || version_compare( $have, self::version_of( self::source() ), '<' ) ) {
			self::ensure();
		}
	}

	/**
	 * Right before WordPress replaces a GitHub-managed theme, save a copy of it.
	 *
	 * @param bool|WP_Error $response   Install response so far.
	 * @param array         $hook_extra Extra args.
	 * @return bool|WP_Error
	 */
	public static function before_theme_update( $response, $hook_extra ) {
		if ( is_wp_error( $response ) || empty( $hook_extra['theme'] ) || ! Volta_GitHub_Updater::is_managed( $hook_extra['theme'] ) ) {
			return $response;
		}
		if ( true !== self::ensure() || ! self::is_active() ) {
			return $response; // No guard: the update still runs, as it would without this theme.
		}
		$slug   = $hook_extra['theme'];
		$result = volta_guard_snapshot( $slug );
		if ( is_wp_error( $result ) ) {
			return new WP_Error(
				'volta_snapshot_failed',
				/* translators: %s: reason. */
				sprintf( __( 'Update stopped: a rollback copy of the current theme could not be saved (%s).', 'voltas-theme' ), $result->get_error_message() )
			);
		}
		return $response;
	}

	/**
	 * After any update of a managed theme, watch for fatal errors for 15 minutes.
	 *
	 * @param WP_Upgrader $upgrader Upgrader.
	 * @param array       $options  Details.
	 */
	public static function after_theme_update( $upgrader, $options ) {
		if ( ! self::is_active() || empty( $options['type'] ) || 'theme' !== $options['type'] || empty( $options['action'] ) || 'update' !== $options['action'] ) {
			return;
		}
		$themes = array();
		if ( ! empty( $options['themes'] ) ) {
			$themes = (array) $options['themes'];
		} elseif ( ! empty( $options['theme'] ) ) {
			$themes = array( $options['theme'] );
		}
		$themes = array_filter( $themes, array( 'Volta_GitHub_Updater', 'is_managed' ) );
		$themes = array_filter( $themes, 'volta_guard_snapshot_info' );
		if ( $themes ) {
			volta_guard_watch( $themes, 15 * MINUTE_IN_SECONDS, Volta_Safe_Update::is_running() ? 'safe-update' : 'wordpress' );
		}
	}
}
