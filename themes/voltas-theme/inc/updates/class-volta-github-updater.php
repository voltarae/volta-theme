<?php
/**
 * Theme updates from GitHub releases.
 *
 * Any installed theme whose style.css has a header like
 *
 *     Update URI: https://github.com/OWNER/REPO
 *
 * is checked against the latest published release of that repository. The release must
 * carry a zip asset named after the theme folder (voltas-theme.zip, bearcreek-cpa.zip, ...);
 * the GitHub Action in this repository builds and attaches it automatically.
 *
 * Private repositories: add a fine-grained, read-only token to wp-config.php:
 *
 *     define( 'VOLTA_GITHUB_TOKEN', 'github_pat_...' );
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * GitHub release updater.
 */
final class Volta_GitHub_Updater {

	/** Seconds a release lookup is cached. */
	const CACHE_TTL = 30 * MINUTE_IN_SECONDS;

	/** Seconds a failed lookup is cached, so GitHub's rate limit isn't hammered. */
	const ERROR_TTL = 5 * MINUTE_IN_SECONDS;

	/**
	 * Hook in.
	 */
	public static function init() {
		// Added straight into WordPress's update data, so it works even when the host
		// can't reach WordPress.org (core skips Update URI themes if that request fails).
		add_filter( 'site_transient_update_themes', array( __CLASS__, 'inject_updates' ) );
		add_filter( 'upgrader_pre_download', array( __CLASS__, 'pre_download' ), 10, 4 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_source_dir' ), 10, 4 );
	}

	/**
	 * Owner and repository from an Update URI.
	 *
	 * @param string $uri Update URI header value.
	 * @return array{owner:string,repo:string}|null
	 */
	public static function parse_repo( $uri ) {
		$parts = wp_parse_url( trim( (string) $uri ) );
		if ( empty( $parts['host'] ) || 'github.com' !== strtolower( $parts['host'] ) || empty( $parts['path'] ) ) {
			return null;
		}
		$segments = array_values( array_filter( explode( '/', $parts['path'] ) ) );
		if ( count( $segments ) < 2 ) {
			return null;
		}
		$owner = preg_replace( '/[^A-Za-z0-9_.-]/', '', $segments[0] );
		$repo  = preg_replace( '/[^A-Za-z0-9_.-]/', '', preg_replace( '/\.git$/', '', $segments[1] ) );
		if ( '' === $owner || '' === $repo ) {
			return null;
		}
		return array(
			'owner' => $owner,
			'repo'  => $repo,
		);
	}

	/**
	 * Installed themes that update from GitHub, keyed by folder name (stylesheet).
	 *
	 * @return array<string,array{theme:WP_Theme,owner:string,repo:string,name:string,version:string}>
	 */
	public static function managed_themes() {
		$managed = array();
		foreach ( wp_get_themes() as $stylesheet => $theme ) {
			$repo = self::parse_repo( $theme->get( 'UpdateURI' ) );
			if ( ! $repo ) {
				continue;
			}
			$managed[ $stylesheet ] = array(
				'theme'   => $theme,
				'owner'   => $repo['owner'],
				'repo'    => $repo['repo'],
				'name'    => $theme->get( 'Name' ),
				'version' => (string) $theme->get( 'Version' ),
			);
		}
		return $managed;
	}

	/**
	 * Is this theme updated by this class?
	 *
	 * @param string $stylesheet Theme folder name.
	 * @return bool
	 */
	public static function is_managed( $stylesheet ) {
		$managed = self::managed_themes();
		return isset( $managed[ $stylesheet ] );
	}

	/**
	 * Optional access token for private repositories.
	 *
	 * @return string
	 */
	private static function token() {
		return defined( 'VOLTA_GITHUB_TOKEN' ) ? (string) VOLTA_GITHUB_TOKEN : '';
	}

	/**
	 * Headers for GitHub API requests. A generic User-Agent keeps the site's address out of them.
	 *
	 * @param string $accept Accept header.
	 * @return array<string,string>
	 */
	private static function headers( $accept = 'application/vnd.github+json' ) {
		$headers = array(
			'Accept'               => $accept,
			'User-Agent'           => 'VoltasTheme-Updater',
			'X-GitHub-Api-Version' => '2022-11-28',
		);
		if ( self::token() ) {
			$headers['Authorization'] = 'Bearer ' . self::token();
		}
		return $headers;
	}

	/**
	 * Latest published release of a repository (cached).
	 *
	 * @param string $owner Repository owner.
	 * @param string $repo  Repository name.
	 * @param bool   $force      Skip the cache.
	 * @param bool   $cache_only Never call GitHub, only use the cache.
	 * @return array<string,mixed> Release data, or array( 'error' => message ).
	 */
	public static function latest_release( $owner, $repo, $force = false, $cache_only = false ) {
		$key = 'volta_gh_' . md5( strtolower( $owner . '/' . $repo ) );
		if ( ! $force ) {
			$cached = get_site_transient( $key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
			if ( $cache_only ) {
				return array( 'error' => 'not-cached' );
			}
		}

		$response = wp_remote_get(
			sprintf( 'https://api.github.com/repos/%s/%s/releases/latest', rawurlencode( $owner ), rawurlencode( $repo ) ),
			array(
				'timeout' => 15,
				'headers' => self::headers(),
			)
		);

		if ( is_wp_error( $response ) ) {
			$result = array( 'error' => $response->get_error_message() );
			set_site_transient( $key, $result, self::ERROR_TTL );
			return $result;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $data ) || empty( $data['tag_name'] ) ) {
			if ( 404 === $code ) {
				$message = self::token()
					? __( 'No published release found, or the token cannot read this repository.', 'voltas-theme' )
					: __( 'No published release found. If the repository is private, add VOLTA_GITHUB_TOKEN to wp-config.php.', 'voltas-theme' );
			} elseif ( 403 === $code || 429 === $code ) {
				$message = __( 'GitHub rate limit reached. Try again in a few minutes.', 'voltas-theme' );
			} else {
				/* translators: %d: HTTP status code. */
				$message = sprintf( __( 'GitHub answered with HTTP %d.', 'voltas-theme' ), $code );
			}
			$result = array( 'error' => $message );
			set_site_transient( $key, $result, self::ERROR_TTL );
			return $result;
		}

		$assets = array();
		if ( ! empty( $data['assets'] ) && is_array( $data['assets'] ) ) {
			foreach ( $data['assets'] as $asset ) {
				if ( empty( $asset['name'] ) ) {
					continue;
				}
				$assets[ (string) $asset['name'] ] = array(
					'api'      => isset( $asset['url'] ) ? (string) $asset['url'] : '',
					'download' => isset( $asset['browser_download_url'] ) ? (string) $asset['browser_download_url'] : '',
				);
			}
		}

		$result = array(
			'version'   => ltrim( (string) $data['tag_name'], 'vV' ),
			'tag'       => (string) $data['tag_name'],
			'name'      => isset( $data['name'] ) ? (string) $data['name'] : '',
			'notes'     => isset( $data['body'] ) ? (string) $data['body'] : '',
			'url'       => isset( $data['html_url'] ) ? (string) $data['html_url'] : '',
			'published' => isset( $data['published_at'] ) ? (string) $data['published_at'] : '',
			'assets'    => $assets,
		);
		set_site_transient( $key, $result, self::CACHE_TTL );
		return $result;
	}

	/**
	 * Release info for one installed theme, including whether an update is available.
	 *
	 * @param string $stylesheet Theme folder name.
	 * @param bool   $force      Skip the cache.
	 * @param bool   $cache_only Never call GitHub, only use the cache.
	 * @return array<string,mixed>|null
	 */
	public static function release_for( $stylesheet, $force = false, $cache_only = false ) {
		$managed = self::managed_themes();
		if ( ! isset( $managed[ $stylesheet ] ) ) {
			return null;
		}
		$m       = $managed[ $stylesheet ];
		$release = self::latest_release( $m['owner'], $m['repo'], $force, $cache_only );
		if ( isset( $release['error'] ) ) {
			return $release;
		}
		$release['package'] = self::package_url( $stylesheet, $release );
		if ( ! $release['package'] ) {
			/* translators: %s: zip file name. */
			$release['error'] = sprintf( __( 'The latest release has no %s attached yet.', 'voltas-theme' ), $stylesheet . '.zip' );
		}
		$release['installed']        = $m['version'];
		$release['update_available'] = empty( $release['error'] ) && version_compare( $release['version'], $m['version'], '>' );
		return $release;
	}

	/**
	 * Download URL for a theme's zip in a release.
	 *
	 * @param string              $stylesheet Theme folder name.
	 * @param array<string,mixed> $release    Release data.
	 * @return string
	 */
	private static function package_url( $stylesheet, $release ) {
		$name = $stylesheet . '.zip';
		if ( empty( $release['assets'][ $name ] ) ) {
			return '';
		}
		$asset = $release['assets'][ $name ];
		// Private repositories need the API URL (downloaded with the token in pre_download()).
		return self::token() ? $asset['api'] : $asset['download'];
	}

	/**
	 * Add available GitHub updates to WordPress's theme update data.
	 *
	 * Only admin screens and cron may call GitHub; everything else uses the cache.
	 *
	 * @param mixed $transient Value of the update_themes site transient.
	 * @return mixed
	 */
	public static function inject_updates( $transient ) {
		if ( ! is_object( $transient ) ) {
			$transient = (object) array(
				'last_checked' => time(),
				'checked'      => array(),
				'response'     => array(),
				'no_update'    => array(),
				'translations' => array(),
			);
		}
		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		$cache_only = ! ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) );

		foreach ( array_keys( self::managed_themes() ) as $stylesheet ) {
			$release = self::release_for( $stylesheet, false, $cache_only );
			if ( ! $release || ! empty( $release['error'] ) ) {
				continue;
			}
			$item = array(
				'theme'        => $stylesheet,
				'new_version'  => $release['version'],
				'url'          => $release['url'],
				'package'      => $release['package'],
				'requires'     => '',
				'requires_php' => '',
				'autoupdate'   => false,
			);
			if ( $release['update_available'] ) {
				$transient->response[ $stylesheet ] = $item;
				unset( $transient->no_update[ $stylesheet ] );
			} else {
				unset( $transient->response[ $stylesheet ] );
				if ( isset( $transient->no_update ) && is_array( $transient->no_update ) ) {
					$transient->no_update[ $stylesheet ] = $item;
				}
			}
		}
		return $transient;
	}

	/**
	 * Private repositories: download the release asset with the token.
	 *
	 * GitHub answers the API asset URL with a redirect to signed storage that must be
	 * fetched without the Authorization header, so the redirect is followed by hand.
	 *
	 * @param false|string|WP_Error $reply      Earlier result.
	 * @param string                $package    Package URL.
	 * @param WP_Upgrader           $upgrader   Upgrader.
	 * @param array                 $hook_extra Extra args.
	 * @return false|string|WP_Error Path to the downloaded file.
	 */
	public static function pre_download( $reply, $package, $upgrader, $hook_extra = array() ) {
		if ( false !== $reply || ! self::token() || ! is_string( $package ) || 0 !== strpos( $package, 'https://api.github.com/repos/' ) ) {
			return $reply;
		}
		$response = wp_remote_get(
			$package,
			array(
				'timeout'     => 30,
				'redirection' => 0,
				'headers'     => self::headers( 'application/octet-stream' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$location = wp_remote_retrieve_header( $response, 'location' );
		if ( ! $location ) {
			return new WP_Error( 'volta_download', __( 'GitHub did not return a download link for the release asset.', 'voltas-theme' ) );
		}
		if ( is_array( $location ) ) {
			$location = end( $location );
		}
		if ( $upgrader && isset( $upgrader->skin ) ) {
			$upgrader->skin->feedback( 'downloading_package', 'GitHub' );
		}
		return download_url( $location, 300 );
	}

	/**
	 * Make sure the unzipped folder carries the theme's folder name, even if the zip
	 * used another name (for example GitHub's own "Source code" zip).
	 *
	 * @param string      $source        Unzipped source folder.
	 * @param string      $remote_source Parent temp folder.
	 * @param WP_Upgrader $upgrader      Upgrader.
	 * @param array       $hook_extra    Extra args.
	 * @return string|WP_Error
	 */
	public static function fix_source_dir( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;
		if ( empty( $hook_extra['theme'] ) || is_wp_error( $source ) || ! self::is_managed( $hook_extra['theme'] ) ) {
			return $source;
		}
		$slug = $hook_extra['theme'];
		if ( basename( untrailingslashit( $source ) ) === $slug ) {
			return $source;
		}
		$target = trailingslashit( $remote_source ) . $slug . '/';
		if ( $wp_filesystem && $wp_filesystem->move( $source, $target, true ) ) {
			return $target;
		}
		return new WP_Error( 'volta_rename', __( 'Could not rename the downloaded theme folder.', 'voltas-theme' ) );
	}

	/**
	 * Forget cached releases and ask WordPress to check for theme updates now.
	 */
	public static function refresh() {
		foreach ( self::managed_themes() as $m ) {
			delete_site_transient( 'volta_gh_' . md5( strtolower( $m['owner'] . '/' . $m['repo'] ) ) );
		}
		delete_site_transient( 'update_themes' );
		wp_update_themes();
		// Warm the cache for every managed theme even if the WordPress.org check failed.
		foreach ( array_keys( self::managed_themes() ) as $stylesheet ) {
			self::release_for( $stylesheet );
		}
	}
}
