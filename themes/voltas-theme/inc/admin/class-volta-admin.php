<?php
/**
 * Appearance > Volta's Theme: Updates, New child theme, Guide.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
final class Volta_Admin {

	const SLUG = 'voltas-theme';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_volta_check_updates', array( __CLASS__, 'check_updates' ) );
		add_action( 'admin_notices', array( __CLASS__, 'updates_notice' ) );
	}

	/**
	 * URL of a tab.
	 *
	 * @param string $tab Tab.
	 * @return string
	 */
	public static function url( $tab = 'updates' ) {
		return add_query_arg(
			array(
				'page' => self::SLUG,
				'tab'  => $tab,
			),
			admin_url( 'themes.php' )
		);
	}

	/**
	 * Managed themes with an update ready (cache only, no remote calls).
	 *
	 * @return string[]
	 */
	private static function pending_updates() {
		$pending = array();
		foreach ( array_keys( Volta_GitHub_Updater::managed_themes() ) as $slug ) {
			$release = Volta_GitHub_Updater::release_for( $slug, false, true );
			if ( ! empty( $release['update_available'] ) ) {
				$pending[] = $slug;
			}
		}
		return $pending;
	}

	/**
	 * Menu item under Appearance, with a bubble when updates are waiting.
	 */
	public static function menu() {
		$count = current_user_can( 'update_themes' ) ? count( self::pending_updates() ) : 0;
		$label = __( "Volta's Theme", 'voltas-theme' );
		if ( $count ) {
			$label .= ' <span class="update-plugins count-' . $count . '"><span class="plugin-count">' . $count . '</span></span>';
		}
		add_theme_page( __( "Volta's Theme", 'voltas-theme' ), $label, 'edit_theme_options', self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Scripts and styles for the screen.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function assets( $hook ) {
		if ( 'appearance_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'volta-admin', VOLTA_THEME_URI . '/assets/css/admin.css', array(), VOLTA_THEME_VERSION );
		$c = volta_current_palette();
		if ( ! empty( $c['primary'] ) && ! empty( $c['base'] ) && ! empty( $c['surface'] ) ) {
			// The screens wear the site's own colours.
			wp_add_inline_style( 'volta-admin', sprintf( '.volta-admin{--vw-accent:%s;--vw-accent-text:%s;--vw-soft:%s}', $c['primary'], $c['base'], $c['surface'] ) );
		}
		wp_enqueue_media();
		wp_enqueue_script( 'volta-admin-setup', VOLTA_THEME_URI . '/assets/js/admin-setup.js', array( 'jquery' ), VOLTA_THEME_VERSION, true );
		wp_localize_script(
			'volta-admin-setup',
			'voltaSetup',
			array(
				'pick'    => __( 'Choose a logo', 'voltas-theme' ),
				'use'     => __( 'Use this image', 'voltas-theme' ),
				'schemes' => array_map(
					function ( $scheme ) {
						return $scheme['colors'];
					},
					volta_color_schemes()
				),
				'theme'   => volta_file_palette(),
			)
		);
		wp_enqueue_script( 'volta-safe-update', VOLTA_THEME_URI . '/assets/js/safe-update.js', array(), VOLTA_THEME_VERSION, true );
		wp_localize_script(
			'volta-safe-update',
			'voltaSafeUpdate',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( Volta_Safe_Update::NONCE ),
				'i18n'    => array(
					'start'          => __( 'Checking everything is ready', 'voltas-theme' ),
					'backupBefore'   => __( 'Backing up with UpdraftPlus', 'voltas-theme' ),
					'baseline'       => __( 'Checking the site before updating', 'voltas-theme' ),
					'update'         => __( 'Installing the update', 'voltas-theme' ),
					'check'          => __( 'Checking the site for errors', 'voltas-theme' ),
					'rollback'       => __( 'Rolling back to the previous version', 'voltas-theme' ),
					'backupAfter'    => __( 'Backing up the updated site', 'voltas-theme' ),
					'finish'         => __( 'Done', 'voltas-theme' ),
					'skipped'        => __( 'Skipped', 'voltas-theme' ),
					'confirm'        => __( 'Run Safe Update now? Keep this tab open until it finishes.', 'voltas-theme' ),
					'confirmForce'   => __( 'Start anyway?', 'voltas-theme' ),
					'keepWaiting'    => __( 'Keep waiting', 'voltas-theme' ),
					'manualBackup'   => __( 'I made a backup myself, continue', 'voltas-theme' ),
					'continueAnyway' => __( 'Continue without this backup', 'voltas-theme' ),
					'cancel'         => __( 'Cancel the update', 'voltas-theme' ),
					'success'        => __( 'Update finished. The site passed every check and both backups are done.', 'voltas-theme' ),
					'successNoBkp'   => __( 'Update finished and the site passed every check.', 'voltas-theme' ),
					'rolledBack'     => __( 'The update caused errors, so the previous version was put back. Nothing else changed.', 'voltas-theme' ),
					'failed'         => __( 'The update stopped.', 'voltas-theme' ),
					'cancelled'      => __( 'Update cancelled. Nothing was changed.', 'voltas-theme' ),
					'leave'          => __( 'An update is running. Leaving now can leave it half done.', 'voltas-theme' ),
					'pickOne'        => __( 'Tick at least one theme to update.', 'voltas-theme' ),
					'existing'       => __( 'Already failing before the update (not caused by it):', 'voltas-theme' ),
					'newErrors'      => __( 'New errors after the update:', 'voltas-theme' ),
					'networkError'   => __( 'The server did not answer properly.', 'voltas-theme' ),
				),
			)
		);
	}

	/**
	 * "Check for updates now".
	 */
	public static function check_updates() {
		if ( ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'You are not allowed to update themes.', 'voltas-theme' ) );
		}
		check_admin_referer( 'volta_check_updates' );
		Volta_GitHub_Updater::refresh();
		wp_safe_redirect( add_query_arg( 'checked', '1', self::url( 'updates' ) ) );
		exit;
	}

	/**
	 * Point the Themes and Updates screens at Safe Update.
	 */
	public static function updates_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'themes', 'update-core' ), true ) || ! current_user_can( 'update_themes' ) ) {
			return;
		}
		$pending = self::pending_updates();
		if ( ! $pending ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s <a href="%s"><strong>%s</strong></a></p></div>',
			esc_html__( 'Theme updates from GitHub are ready. Safe Update backs up with UpdraftPlus, installs, checks the site for errors, rolls back if anything broke, then backs up again.', 'voltas-theme' ),
			esc_url( self::url( 'updates' ) ),
			esc_html__( 'Open Safe Update', 'voltas-theme' )
		);
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		$tabs = array();
		if ( Volta_Setup_Wizard::allowed() ) {
			$tabs['setup'] = __( 'Set up', 'voltas-theme' );
		}
		$tabs['branding'] = __( 'Branding', 'voltas-theme' );
		$tabs['updates']  = __( 'Updates', 'voltas-theme' );
		if ( volta_feature( 'child-generator' ) && current_user_can( 'install_themes' ) ) {
			$tabs['child'] = __( 'New child theme', 'voltas-theme' );
		}
		$tabs['guide'] = __( 'Guide', 'voltas-theme' );

		$first = isset( $tabs['setup'] ) && ! Volta_Setup_Wizard::finished() ? 'setup' : 'updates';
		$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $first; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab   = isset( $tabs[ $tab ] ) ? $tab : $first;
		?>
		<div class="wrap volta-admin">
			<h1><?php esc_html_e( "Volta's Theme", 'voltas-theme' ); ?> <span class="volta-version"><?php echo esc_html( VOLTA_THEME_VERSION ); ?></span></h1>
			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( self::url( $key ) ); ?>" class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			if ( 'setup' === $tab ) {
				Volta_Setup_Wizard::render();
			} elseif ( 'branding' === $tab ) {
				Volta_Branding::render();
			} elseif ( 'child' === $tab ) {
				Volta_Child_Generator::render();
			} elseif ( 'guide' === $tab ) {
				self::render_guide();
			} else {
				self::render_updates();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Updates tab.
	 */
	private static function render_updates() {
		$can     = current_user_can( 'update_themes' );
		$managed = Volta_GitHub_Updater::managed_themes();
		$updraft = Volta_Updraft::available();
		$last    = $updraft ? Volta_Updraft::last_backup() : null;
		$guard   = Volta_Guard_Installer::is_active();
		$any     = false;
		?>
		<?php if ( isset( $_GET['checked'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Checked GitHub for new releases.', 'voltas-theme' ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $guard ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'The update guard is not installed yet (it is added to wp-content/mu-plugins on the first admin visit). If this message stays, check that WordPress can write to wp-content.', 'voltas-theme' ); ?></p></div>
		<?php endif; ?>

		<div class="volta-card">
			<h2><?php esc_html_e( 'Themes that update from GitHub', 'voltas-theme' ); ?></h2>
			<?php if ( ! $managed ) : ?>
				<p><?php esc_html_e( 'No installed theme has a GitHub "Update URI" header.', 'voltas-theme' ); ?></p>
			<?php else : ?>
				<table class="widefat striped volta-themes">
					<thead><tr>
						<th class="check-column"><span class="screen-reader-text"><?php esc_html_e( 'Update', 'voltas-theme' ); ?></span></th>
						<th><?php esc_html_e( 'Theme', 'voltas-theme' ); ?></th>
						<th><?php esc_html_e( 'Installed', 'voltas-theme' ); ?></th>
						<th><?php esc_html_e( 'Latest release', 'voltas-theme' ); ?></th>
						<th><?php esc_html_e( 'Status', 'voltas-theme' ); ?></th>
					</tr></thead>
					<tbody>
					<?php
					foreach ( $managed as $slug => $m ) :
						$release = Volta_GitHub_Updater::release_for( $slug );
						$has     = ! empty( $release['update_available'] );
						$any     = $any || $has;
						$active  = get_stylesheet() === $slug || get_template() === $slug;
						?>
						<tr>
							<th class="check-column"><?php if ( $has ) : ?><input type="checkbox" name="volta_themes[]" value="<?php echo esc_attr( $slug ); ?>" checked aria-label="<?php echo esc_attr( $m['name'] ); ?>"><?php endif; ?></th>
							<td><strong><?php echo esc_html( $m['name'] ); ?></strong><?php echo $active ? ' <span class="volta-pill">' . esc_html__( 'active', 'voltas-theme' ) . '</span>' : ''; ?><br><code><?php echo esc_html( $m['owner'] . '/' . $m['repo'] ); ?></code></td>
							<td><?php echo esc_html( $m['version'] ); ?></td>
							<td>
								<?php if ( ! empty( $release['version'] ) ) : ?>
									<a href="<?php echo esc_url( $release['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $release['version'] ); ?></a>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty( $release['error'] ) ) : ?>
									<span class="volta-status volta-status--warn"><?php echo esc_html( $release['error'] ); ?></span>
								<?php elseif ( $has ) : ?>
									<span class="volta-status volta-status--update"><?php esc_html_e( 'Update available', 'voltas-theme' ); ?></span>
								<?php else : ?>
									<span class="volta-status volta-status--ok"><?php esc_html_e( 'Up to date', 'voltas-theme' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
						<?php if ( $has && '' !== trim( (string) $release['notes'] ) ) : ?>
							<tr class="volta-notes-row"><td></td><td colspan="4"><details><summary><?php esc_html_e( "What's new", 'voltas-theme' ); ?></summary><div class="volta-notes"><?php echo esc_html( $release['notes'] ); ?></div></details></td></tr>
						<?php endif; ?>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="volta-inline-form">
				<input type="hidden" name="action" value="volta_check_updates">
				<?php wp_nonce_field( 'volta_check_updates' ); ?>
				<?php if ( $can ) : ?>
					<button class="button"><?php esc_html_e( 'Check for updates now', 'voltas-theme' ); ?></button>
				<?php endif; ?>
			</form>
		</div>

		<?php if ( $can && $any ) : ?>
			<div class="volta-card" id="volta-safe-update">
				<h2><?php esc_html_e( 'Safe Update', 'voltas-theme' ); ?></h2>
				<ol class="volta-plan">
					<li><?php esc_html_e( 'Full backup with UpdraftPlus (database, themes, plugins, uploads)', 'voltas-theme' ); ?></li>
					<li><?php esc_html_e( 'Check the home page, a few pages, the 404 page and the Dashboard', 'voltas-theme' ); ?></li>
					<li><?php esc_html_e( 'Save a rollback copy of the theme and install the update', 'voltas-theme' ); ?></li>
					<li><?php esc_html_e( 'Check the same pages again, plus the PHP error log', 'voltas-theme' ); ?></li>
					<li><?php esc_html_e( 'If anything new broke: put the previous version back automatically', 'voltas-theme' ); ?></li>
					<li><?php esc_html_e( 'Full backup of the updated site', 'voltas-theme' ); ?></li>
				</ol>
				<p>
					<label>
						<input type="checkbox" id="volta-backup" <?php checked( $updraft ); ?> <?php disabled( ! $updraft ); ?>>
						<?php esc_html_e( 'Back up with UpdraftPlus before and after', 'voltas-theme' ); ?>
					</label>
					<?php if ( ! $updraft ) : ?>
						<br><span class="description"><?php esc_html_e( 'UpdraftPlus is not active, so backups are off. The rollback copy and error checks still run.', 'voltas-theme' ); ?></span>
					<?php elseif ( $last ) : ?>
						<br><span class="description">
							<?php
							/* translators: %s: time ago. */
							printf( esc_html__( 'Last UpdraftPlus backup: %s ago.', 'voltas-theme' ), esc_html( human_time_diff( $last['time'] ) ) );
							?>
						</span>
					<?php endif; ?>
				</p>
				<p><button type="button" class="button button-primary button-hero" id="volta-run"><?php esc_html_e( 'Run Safe Update', 'voltas-theme' ); ?></button></p>
				<div id="volta-progress" class="volta-progress" hidden aria-live="polite"></div>
			</div>
		<?php endif; ?>

		<?php self::render_history(); ?>
		<?php
	}

	/**
	 * Past runs and automatic rollbacks.
	 */
	private static function render_history() {
		$log   = get_option( Volta_Safe_Update::LOG_OPTION, array() );
		$guard = get_option( 'volta_guard_log', array() );
		if ( ! $log && ! $guard ) {
			return;
		}
		$labels = array(
			'done'        => __( 'Updated', 'voltas-theme' ),
			'rolled-back' => __( 'Rolled back', 'voltas-theme' ),
			'failed'      => __( 'Stopped', 'voltas-theme' ),
			'cancelled'   => __( 'Cancelled', 'voltas-theme' ),
		);
		?>
		<div class="volta-card">
			<h2><?php esc_html_e( 'History', 'voltas-theme' ); ?></h2>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'When', 'voltas-theme' ); ?></th><th><?php esc_html_e( 'What', 'voltas-theme' ); ?></th><th><?php esc_html_e( 'Result', 'voltas-theme' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( (array) $log as $entry ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) ); ?></td>
						<td>
							<?php echo esc_html( $entry['summary'] ); ?>
							<?php if ( ! empty( $entry['notes'] ) ) : ?>
								<details><summary><?php esc_html_e( 'Steps', 'voltas-theme' ); ?></summary><ul class="volta-steps-log">
									<?php foreach ( $entry['notes'] as $note ) : ?>
										<li><?php echo esc_html( wp_date( 'H:i:s', (int) $note[0] ) . '  ' . $note[1] ); ?></li>
									<?php endforeach; ?>
								</ul></details>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( isset( $labels[ $entry['status'] ] ) ? $labels[ $entry['status'] ] : $entry['status'] ); ?><?php echo $entry['detail'] ? '<br><span class="description">' . esc_html( $entry['detail'] ) . '</span>' : ''; ?></td>
					</tr>
				<?php endforeach; ?>
				<?php foreach ( (array) $guard as $entry ) : ?>
					<?php
					if ( 'auto-rollback' !== $entry['event'] ) {
						continue;
					}
					?>
					<tr>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $entry['time'] ) ); ?></td>
						<td><?php echo esc_html( implode( ', ', (array) $entry['restored'] ) ); ?></td>
						<td><?php esc_html_e( 'Rolled back automatically after a fatal error', 'voltas-theme' ); ?><br><span class="description"><?php echo esc_html( $entry['error'] ); ?></span></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Guide tab.
	 */
	private static function render_guide() {
		?>
		<div class="volta-card volta-guide">
			<h2><?php esc_html_e( 'How updates reach your sites', 'voltas-theme' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Change the theme in its GitHub repository and push.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'On GitHub, open Releases > Draft a new release, create a tag with a higher version (for example v1.2.0), write what changed, and publish.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'The repository\'s GitHub Action builds the theme zip with that version and attaches it to the release (about a minute).', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Each site sees the update within 30 minutes (or press "Check for updates now"), and you run Safe Update there.', 'voltas-theme' ); ?></li>
			</ol>
			<h2><?php esc_html_e( 'Building a new site', 'voltas-theme' ); ?></h2>
			<ul>
				<li><?php esc_html_e( 'Install this theme, then use "New child theme" to create the site\'s own theme with its colours and contact details.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Colours: the child theme.json palette (primary, secondary, accent, surface, base, contrast). Every pattern and component follows them.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Header, footer and spacing details: override the --v-* tokens in the child style.css.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Bigger changes: copy one file from template-parts/ into the child theme, or use the volta_* hooks listed in the README.', 'voltas-theme' ); ?></li>
			</ul>
			<h2><?php esc_html_e( 'Design tools in the editor', 'voltas-theme' ); ?></h2>
			<ul>
				<li><?php esc_html_e( 'Slider block: accessible carousel for images, covers or whole sections. Autoplay is off by default and never runs for visitors who ask for reduced motion.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Lightbox: turn on "Enlarge images on click" on any Image or Gallery block.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Responsive panel on layout blocks: hide per screen size, stack columns on tablets, reverse the order when stacked.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Section shapes on Group and Cover blocks: waves, curves, arches, slants, arrows and zigzags along the top or bottom edge.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Page templates: Full width, no title; Full width, with title; Blank canvas (no header or footer).', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Section styles on Group and Columns (plain, light, dark, brand colour) and patterns under Patterns > Site sections.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Forms from Gravity Forms, WPForms, Contact Form 7, Fluent Forms, Formidable and Ninja Forms pick up the theme\'s accessible field styles.', 'voltas-theme' ); ?></li>
				<li><?php esc_html_e( 'Site editors get Dashboard > Editing your site, a plain-words guide.', 'voltas-theme' ); ?></li>
			</ul>
			<h2><?php esc_html_e( 'Private repository', 'voltas-theme' ); ?></h2>
			<p><?php esc_html_e( 'Add a read-only fine-grained GitHub token to wp-config.php:', 'voltas-theme' ); ?> <code>define( 'VOLTA_GITHUB_TOKEN', 'github_pat_…' );</code></p>
			<p class="volta-credit-line">
				<?php
				printf(
					/* translators: %s: Volta Rae and her email address, linked. */
					esc_html__( 'Volta\'s Theme is made by %s: accessible, lightweight WordPress sites. Get in touch for a site of your own.', 'voltas-theme' ),
					wp_kses_post( volta_author_links() )
				);
				?>
			</p>
		</div>
		<?php
	}
}
