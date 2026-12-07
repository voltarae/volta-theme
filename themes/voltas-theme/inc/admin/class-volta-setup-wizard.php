<?php
/**
 * Appearance > Volta's Theme > Set up: a step-by-step setup for a new site.
 *
 * Each step is a plain form that saves and moves on, so it works without JavaScript and
 * every step can be skipped or come back to later. Nothing is deleted: sample content goes
 * to the Trash, and pages that already exist are reused, never copied.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard.
 */
final class Volta_Setup_Wizard {

	const OPTION = 'volta_setup';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_volta_setup', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_volta_setup_dismiss', array( __CLASS__, 'dismiss' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * The steps, in order.
	 *
	 * @return array<string,string>
	 */
	public static function steps() {
		return array(
			'site'      => __( 'Your site', 'voltas-theme' ),
			'look'      => __( 'Logo and colours', 'voltas-theme' ),
			'contact'   => __( 'Contact details', 'voltas-theme' ),
			'pages'     => __( 'Pages and menus', 'voltas-theme' ),
			'wordpress' => __( 'WordPress settings', 'voltas-theme' ),
			'branding'  => __( 'Branding', 'voltas-theme' ),
			'done'      => __( 'Done', 'voltas-theme' ),
		);
	}

	/**
	 * Progress: which steps were saved, and whether the welcome notice was dismissed.
	 *
	 * @return array{done:string[],dismissed:bool}
	 */
	private static function state() {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		return array(
			'done'      => isset( $s['done'] ) ? (array) $s['done'] : array(),
			'dismissed' => ! empty( $s['dismissed'] ),
		);
	}

	/**
	 * Save progress.
	 *
	 * @param array $state State.
	 */
	private static function save_state( $state ) {
		update_option( self::OPTION, $state, false );
	}

	/**
	 * Has the setup been finished?
	 *
	 * @return bool
	 */
	public static function finished() {
		return in_array( 'done', self::state()['done'], true );
	}

	/**
	 * Can this person run the setup?
	 *
	 * @return bool
	 */
	public static function allowed() {
		return volta_feature( 'setup-wizard' ) && current_user_can( 'manage_options' ) && current_user_can( 'edit_theme_options' );
	}

	/**
	 * URL of a step.
	 *
	 * @param string $step Step.
	 * @return string
	 */
	public static function url( $step = 'site' ) {
		return add_query_arg( 'step', $step, Volta_Admin::url( 'setup' ) );
	}

	/**
	 * The step after this one.
	 *
	 * @param string $step Step.
	 * @return string
	 */
	private static function next( $step ) {
		$keys = array_keys( self::steps() );
		$i    = array_search( $step, $keys, true );
		return false === $i || ! isset( $keys[ $i + 1 ] ) ? 'done' : $keys[ $i + 1 ];
	}

	/**
	 * The step before this one.
	 *
	 * @param string $step Step.
	 * @return string
	 */
	private static function prev( $step ) {
		$keys = array_keys( self::steps() );
		$i    = array_search( $step, $keys, true );
		return $i ? $keys[ $i - 1 ] : '';
	}

	/**
	 * Welcome notice until the setup is finished or dismissed.
	 */
	public static function notice() {
		if ( ! self::allowed() ) {
			return;
		}
		$state = self::state();
		if ( $state['dismissed'] || in_array( 'done', $state['done'], true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && 'appearance_page_' . Volta_Admin::SLUG === $screen->id ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=volta_setup_dismiss' ), 'volta_setup_dismiss' );
		?>
		<div class="notice notice-info volta-welcome">
			<p><strong><?php esc_html_e( 'Welcome to Volta\'s Theme.', 'voltas-theme' ); ?></strong>
				<?php esc_html_e( 'Set up your site in a few short steps: name, logo, colours, contact details, starter pages and menus. Every step can be skipped and changed later.', 'voltas-theme' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::url( 'site' ) ); ?>"><?php esc_html_e( 'Start the setup', 'voltas-theme' ); ?></a>
				<a class="button-link" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Not now (it stays under Appearance > Volta\'s Theme > Set up)', 'voltas-theme' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * "Not now".
	 */
	public static function dismiss() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'voltas-theme' ) );
		}
		check_admin_referer( 'volta_setup_dismiss' );
		$state              = self::state();
		$state['dismissed'] = true;
		self::save_state( $state );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/* -----------------------------------------------------------------
	 * Screen
	 * -------------------------------------------------------------- */

	/**
	 * The Set up tab.
	 */
	public static function render() {
		if ( ! self::allowed() ) {
			echo '<p>' . esc_html__( 'Only administrators can run the setup.', 'voltas-theme' ) . '</p>';
			return;
		}
		$steps = self::steps();
		$step  = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$state = self::state();
		if ( ! isset( $steps[ $step ] ) ) {
			$step = 'site';
			foreach ( array_keys( $steps ) as $key ) {
				if ( ! in_array( $key, $state['done'], true ) ) {
					$step = $key;
					break;
				}
			}
		}
		$keys = array_keys( $steps );
		$num  = array_search( $step, $keys, true ) + 1;
		?>
		<div class="volta-setup">
			<ol class="volta-setup__steps">
				<?php foreach ( $steps as $key => $label ) : ?>
					<?php
					$class = $key === $step ? 'is-current' : ( in_array( $key, $state['done'], true ) ? 'is-done' : '' );
					?>
					<li class="<?php echo esc_attr( $class ); ?>">
						<a href="<?php echo esc_url( self::url( $key ) ); ?>" <?php echo $key === $step ? 'aria-current="step"' : ''; ?>>
							<?php echo esc_html( $label ); ?>
							<?php if ( 'is-done' === $class ) : ?>
								<span class="screen-reader-text"><?php esc_html_e( '(done)', 'voltas-theme' ); ?></span>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>

			<?php self::messages(); ?>

			<?php if ( 'done' === $step ) : ?>
				<div class="volta-card">
					<?php self::render_done(); ?>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="volta-card">
					<input type="hidden" name="action" value="volta_setup">
					<input type="hidden" name="step" value="<?php echo esc_attr( $step ); ?>">
					<?php wp_nonce_field( 'volta_setup_' . $step ); ?>
					<h2>
						<?php
						/* translators: 1: step number, 2: number of steps, 3: step name. */
						printf( esc_html__( 'Step %1$d of %2$d: %3$s', 'voltas-theme' ), (int) $num, count( $steps ) - 1, esc_html( $steps[ $step ] ) );
						?>
					</h2>
					<?php call_user_func( array( __CLASS__, 'render_' . $step ) ); ?>
					<p class="volta-setup__actions">
						<button class="button button-primary button-hero" name="go" value="save"><?php esc_html_e( 'Save and continue', 'voltas-theme' ); ?></button>
						<?php if ( self::prev( $step ) ) : ?>
							<a class="button button-hero" href="<?php echo esc_url( self::url( self::prev( $step ) ) ); ?>"><?php esc_html_e( 'Back', 'voltas-theme' ); ?></a>
						<?php endif; ?>
						<a class="button-link" href="<?php echo esc_url( self::url( self::next( $step ) ) ); ?>"><?php esc_html_e( 'Skip this step', 'voltas-theme' ); ?></a>
					</p>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Messages carried over from the last save.
	 */
	private static function messages() {
		$notes = get_transient( 'volta_setup_notes_' . get_current_user_id() );
		if ( ! $notes ) {
			return;
		}
		delete_transient( 'volta_setup_notes_' . get_current_user_id() );
		foreach ( (array) $notes as $note ) {
			printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $note[0] ), esc_html( $note[1] ) );
		}
	}

	/**
	 * Step 1: site title, tagline, time zone.
	 */
	private static function render_site() {
		$tz   = get_option( 'timezone_string' );
		$gmt  = (float) get_option( 'gmt_offset' );
		$zone = $tz ? $tz : ( $gmt ? 'UTC' . ( $gmt > 0 ? '+' : '' ) . $gmt : 'UTC' );
		$tag  = (string) get_option( 'blogdescription' );
		?>
		<p><?php esc_html_e( 'The basics people see in search results and browser tabs.', 'voltas-theme' ); ?></p>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="vs-title"><?php esc_html_e( 'Site name', 'voltas-theme' ); ?></label></th>
				<td><input id="vs-title" name="blogname" class="regular-text" required value="<?php echo esc_attr( get_option( 'blogname' ) ); ?>"><p class="description"><?php esc_html_e( 'Your business or project name.', 'voltas-theme' ); ?></p></td></tr>
			<tr><th scope="row"><label for="vs-tagline"><?php esc_html_e( 'Tagline', 'voltas-theme' ); ?></label></th>
				<td><input id="vs-tagline" name="blogdescription" class="large-text" value="<?php echo esc_attr( self::is_default_tagline( $tag ) ? '' : $tag ); ?>"><p class="description"><?php esc_html_e( 'A short line about what you do, for example "Tax and bookkeeping for small businesses in Denver". Leave it blank if you don\'t want one.', 'voltas-theme' ); ?></p></td></tr>
			<tr><th scope="row"><label for="vs-tz"><?php esc_html_e( 'Time zone', 'voltas-theme' ); ?></label></th>
				<td><select id="vs-tz" name="timezone_string"><?php echo wp_timezone_choice( $zone, get_user_locale() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress core markup. ?></select><p class="description"><?php esc_html_e( 'Pick the city nearest you, so posts and forms show the right time.', 'voltas-theme' ); ?></p></td></tr>
		</table>
		<?php
	}

	/**
	 * WordPress's own placeholder tagline, in any language.
	 *
	 * @param string $tag Tagline.
	 * @return bool
	 */
	private static function is_default_tagline( $tag ) {
		return in_array( $tag, array( 'Just another WordPress site', __( 'Just another WordPress site' ) ), true ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- WordPress's own string.
	}

	/**
	 * Step 2: logo, colours, header layout.
	 */
	private static function render_look() {
		$logo    = (int) get_theme_mod( 'custom_logo' );
		$src     = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : '';
		$saved   = volta_saved_palette();
		$current = volta_current_palette();
		$chosen  = 'theme';
		foreach ( volta_color_schemes() as $key => $scheme ) {
			if ( $saved && array_map( 'strtoupper', $scheme['colors'] ) === $saved ) {
				$chosen = $key;
			}
		}
		if ( $saved && 'theme' === $chosen ) {
			$chosen = 'custom';
		}
		?>
		<h3><?php esc_html_e( 'Logo', 'voltas-theme' ); ?></h3>
		<div class="volta-media">
			<input type="hidden" name="custom_logo" value="<?php echo esc_attr( (string) $logo ); ?>" class="volta-media__id">
			<img src="<?php echo esc_url( (string) $src ); ?>" alt="" class="volta-media__preview" <?php echo $src ? '' : 'hidden'; ?>>
			<p>
				<button type="button" class="button volta-media__pick"><?php esc_html_e( 'Choose or upload a logo', 'voltas-theme' ); ?></button>
				<button type="button" class="button-link volta-media__clear" <?php echo $logo ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove the logo', 'voltas-theme' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( 'A PNG or SVG with a see-through background works best, at least 300 pixels wide. With no logo, the site name is shown as text.', 'voltas-theme' ); ?></p>
		</div>

		<fieldset class="volta-schemes">
			<legend><h3><?php esc_html_e( 'Colours', 'voltas-theme' ); ?></h3></legend>
			<p><?php esc_html_e( 'Every ready-made scheme is checked for readable contrast. You can fine-tune any colour later.', 'voltas-theme' ); ?></p>
			<label class="volta-scheme">
				<input type="radio" name="scheme" value="theme" <?php checked( 'theme', $chosen ); ?>>
				<span class="volta-scheme__name"><?php esc_html_e( 'The theme\'s own colours', 'voltas-theme' ); ?></span>
				<?php self::swatches( volta_file_palette() ); ?>
			</label>
			<?php foreach ( volta_color_schemes() as $key => $scheme ) : ?>
				<label class="volta-scheme">
					<input type="radio" name="scheme" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $chosen ); ?>>
					<span class="volta-scheme__name"><?php echo esc_html( $scheme['name'] ); ?></span>
					<?php self::swatches( $scheme['colors'] ); ?>
				</label>
			<?php endforeach; ?>
			<label class="volta-scheme">
				<input type="radio" name="scheme" value="custom" <?php checked( 'custom', $chosen ); ?>>
				<span class="volta-scheme__name"><?php esc_html_e( 'My own colours', 'voltas-theme' ); ?></span>
			</label>
			<div class="volta-gen-grid volta-custom-colors">
				<?php foreach ( volta_palette_slugs() as $slug => $name ) : ?>
					<div>
						<label for="vs-c-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></label>
						<input type="color" id="vs-c-<?php echo esc_attr( $slug ); ?>" name="color[<?php echo esc_attr( $slug ); ?>]" value="<?php echo esc_attr( strtolower( isset( $current[ $slug ] ) ? $current[ $slug ] : '#ffffff' ) ); ?>">
					</div>
				<?php endforeach; ?>
			</div>
			<p class="description"><?php esc_html_e( 'Your own colours are used when "My own colours" is picked. Keep the primary and accent dark, and the base and surface light.', 'voltas-theme' ); ?></p>
		</fieldset>

		<h3><?php esc_html_e( 'Header', 'voltas-theme' ); ?></h3>
		<p>
			<label><input type="radio" name="header_layout" value="centered" <?php checked( 'centered', volta_option( 'header_layout' ) ); ?>> <?php esc_html_e( 'Logo centred above the menu', 'voltas-theme' ); ?></label><br>
			<label><input type="radio" name="header_layout" value="inline" <?php checked( 'inline', volta_option( 'header_layout' ) ); ?>> <?php esc_html_e( 'Logo on the left, menu on the right', 'voltas-theme' ); ?></label>
		</p>
		<?php
	}

	/**
	 * A row of colour swatches.
	 *
	 * @param array<string,string> $colors Palette.
	 */
	private static function swatches( $colors ) {
		echo '<span class="volta-swatches" aria-hidden="true">';
		foreach ( array_keys( volta_palette_slugs() ) as $slug ) {
			if ( ! empty( $colors[ $slug ] ) ) {
				printf( '<span style="background:%s"></span>', esc_attr( $colors[ $slug ] ) );
			}
		}
		echo '</span>';
	}

	/**
	 * Step 3: contact details.
	 */
	private static function render_contact() {
		$fields = array(
			'phone'         => array( __( 'Phone', 'voltas-theme' ), 'tel' ),
			'email'         => array( __( 'Email', 'voltas-theme' ), 'email' ),
			'address_line1' => array( __( 'Street address', 'voltas-theme' ), 'text' ),
			'address_line2' => array( __( 'City, state and postcode', 'voltas-theme' ), 'text' ),
			'topbar_city'   => array( __( 'Short location for the top bar (for example "Denver, CO")', 'voltas-theme' ), 'text' ),
		);
		?>
		<p><?php esc_html_e( 'Shown in the bar above the header and in the footer of every page. Leave out anything you don\'t want public.', 'voltas-theme' ); ?></p>
		<table class="form-table" role="presentation">
			<?php foreach ( $fields as $key => $field ) : ?>
				<tr><th scope="row"><label for="vs-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
					<td><input id="vs-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $field[1] ); ?>" class="regular-text" value="<?php echo esc_attr( (string) volta_option( $key ) ); ?>"></td></tr>
			<?php endforeach; ?>
			<tr><th scope="row"><?php esc_html_e( 'Top bar', 'voltas-theme' ); ?></th>
				<td><label><input type="checkbox" name="show_topbar" value="1" <?php checked( (bool) volta_option( 'show_topbar' ) ); ?>> <?php esc_html_e( 'Show the contact bar above the header', 'voltas-theme' ); ?></label></td></tr>
		</table>
		<?php
	}

	/**
	 * Starter pages, built from the theme's patterns.
	 *
	 * @return array<string,array{title:string,patterns:string[],template:string,about:string}>
	 */
	private static function starter_pages() {
		return (array) apply_filters(
			'volta_starter_pages',
			array(
				'home'          => array(
					'title'    => __( 'Home', 'voltas-theme' ),
					'patterns' => array( 'hero-wave', 'features', 'image-and-text', 'testimonials', 'call-to-action' ),
					'template' => 'page-templates/full-width.php',
					'about'    => __( 'Your front page: a welcome, what you offer, a story, kind words and a call to action.', 'voltas-theme' ),
				),
				'about'         => array(
					'title'    => __( 'About', 'voltas-theme' ),
					'patterns' => array( 'page-header', 'image-and-text', 'team' ),
					'template' => 'page-templates/full-width.php',
					'about'    => __( 'Who you are, and the people behind it.', 'voltas-theme' ),
				),
				'services'      => array(
					'title'    => __( 'Services', 'voltas-theme' ),
					'patterns' => array( 'page-header', 'services-grid', 'faq', 'call-to-action' ),
					'template' => 'page-templates/full-width.php',
					'about'    => __( 'What you do, with common questions.', 'voltas-theme' ),
				),
				'contact'       => array(
					'title'    => __( 'Contact', 'voltas-theme' ),
					'patterns' => array(),
					'template' => '',
					'about'    => __( 'Your contact details, with a place for a form.', 'voltas-theme' ),
				),
				'news'          => array(
					'title'    => __( 'News', 'voltas-theme' ),
					'patterns' => array(),
					'template' => '',
					'about'    => __( 'Where your blog posts are listed.', 'voltas-theme' ),
				),
				'accessibility' => array(
					'title'    => __( 'Accessibility', 'voltas-theme' ),
					'patterns' => array( 'accessibility-statement' ),
					'template' => '',
					'about'    => __( 'An accessibility statement to fill in. Linked from the footer.', 'voltas-theme' ),
				),
			)
		);
	}

	/**
	 * A page that already has this slug.
	 *
	 * @param string $slug Page slug.
	 * @return WP_Post|null
	 */
	private static function existing_page( $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		return $page && 'trash' !== $page->post_status ? $page : null;
	}

	/**
	 * Step 4: pages and menus.
	 */
	private static function render_pages() {
		?>
		<p><?php esc_html_e( 'Starter pages with sample sections from the theme. Replace the sample words and pictures with your own; the layout is ready.', 'voltas-theme' ); ?></p>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Pages to make', 'voltas-theme' ); ?></legend>
			<?php foreach ( self::starter_pages() as $slug => $page ) : ?>
				<?php $have = self::existing_page( $slug ); ?>
				<p class="volta-page-choice">
					<label>
						<input type="checkbox" name="pages[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( ! $have ); ?> <?php disabled( (bool) $have ); ?>>
						<strong><?php echo esc_html( $page['title'] ); ?></strong>
					</label>
					<span class="description">
						<?php echo esc_html( $page['about'] ); ?>
						<?php if ( $have ) : ?>
							<?php
							/* translators: %s: link to the existing page. */
							printf( esc_html__( 'You already have this page (%s), so it is kept as it is.', 'voltas-theme' ), '<a href="' . esc_url( (string) get_edit_post_link( $have ) ) . '">' . esc_html( get_the_title( $have ) ) . '</a>' );
							?>
						<?php endif; ?>
					</span>
				</p>
			<?php endforeach; ?>
		</fieldset>
		<h3><?php esc_html_e( 'Publishing', 'voltas-theme' ); ?></h3>
		<p>
			<label><input type="radio" name="status" value="publish" checked> <?php esc_html_e( 'Publish them now, so the site has pages and menus straight away', 'voltas-theme' ); ?></label><br>
			<label><input type="radio" name="status" value="draft"> <?php esc_html_e( 'Save them as drafts to finish first (menus are made once they\'re published)', 'voltas-theme' ); ?></label>
		</p>
		<h3><?php esc_html_e( 'Menus and front page', 'voltas-theme' ); ?></h3>
		<p>
			<label><input type="checkbox" name="menus" value="1" checked> <?php esc_html_e( 'Make the main menu and the footer menu from these pages', 'voltas-theme' ); ?></label><br>
			<label><input type="checkbox" name="front" value="1" checked> <?php esc_html_e( 'Use Home as the front page and News for blog posts', 'voltas-theme' ); ?></label>
		</p>
		<?php
	}

	/**
	 * Step 5: WordPress's own settings.
	 */
	private static function render_wordpress() {
		$structure = (string) get_option( 'permalink_structure' );
		$hello     = self::sample_post();
		$sample    = self::sample_page();
		?>
		<p><?php esc_html_e( 'WordPress starts with a few settings and samples most sites change. Untick anything you want to keep.', 'voltas-theme' ); ?></p>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Web addresses', 'voltas-theme' ); ?></th>
				<td><label><input type="checkbox" name="permalinks" value="1" <?php checked( '/%postname%/' !== $structure ); ?>> <?php esc_html_e( 'Use readable addresses, like example.com/about/ instead of example.com/?p=12', 'voltas-theme' ); ?></label>
					<?php if ( '/%postname%/' === $structure ) : ?>
						<p class="description"><?php esc_html_e( 'Already done.', 'voltas-theme' ); ?></p>
					<?php elseif ( '' !== $structure ) : ?>
						<p class="description"><?php esc_html_e( 'This site already uses its own address pattern. Changing it can break links people have saved, so only tick this on a new site.', 'voltas-theme' ); ?></p>
					<?php endif; ?>
				</td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Samples', 'voltas-theme' ); ?></th>
				<td>
					<?php if ( $hello || $sample ) : ?>
						<label><input type="checkbox" name="samples" value="1" checked> <?php esc_html_e( 'Move WordPress\'s "Hello world!" post and "Sample Page" to the Trash', 'voltas-theme' ); ?></label>
						<p class="description"><?php esc_html_e( 'Only if they haven\'t been edited. You can bring them back from the Trash for 30 days.', 'voltas-theme' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'No unchanged samples left.', 'voltas-theme' ); ?></p>
					<?php endif; ?>
				</td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Comments', 'voltas-theme' ); ?></th>
				<td><label><input type="checkbox" name="comments_off" value="1" <?php checked( 'open' === get_option( 'default_comment_status' ) ); ?>> <?php esc_html_e( 'Turn comments off on new posts and pages (most business sites don\'t use them, and it stops comment spam)', 'voltas-theme' ); ?></label></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Search engines', 'voltas-theme' ); ?></th>
				<td>
					<label><input type="radio" name="blog_public" value="1" <?php checked( '1', (string) get_option( 'blog_public' ) ); ?>> <?php esc_html_e( 'Let Google and other search engines list the site', 'voltas-theme' ); ?></label><br>
					<label><input type="radio" name="blog_public" value="0" <?php checked( '0', (string) get_option( 'blog_public' ) ); ?>> <?php esc_html_e( 'Ask them not to, while I\'m still building it', 'voltas-theme' ); ?></label>
					<p class="description"><?php esc_html_e( 'Remember to switch this back when the site goes live (Settings > Reading).', 'voltas-theme' ); ?></p>
				</td></tr>
		</table>
		<?php
	}

	/**
	 * WordPress's sample post, if it is still unchanged.
	 *
	 * @return WP_Post|null
	 */
	private static function sample_post() {
		$post = get_post( 1 );
		return $post && 'post' === $post->post_type && 'publish' === $post->post_status && 'hello-world' === $post->post_name && $post->post_modified_gmt === $post->post_date_gmt ? $post : null;
	}

	/**
	 * WordPress's sample page, if it is still unchanged.
	 *
	 * @return WP_Post|null
	 */
	private static function sample_page() {
		$page = get_page_by_path( 'sample-page', OBJECT, 'page' );
		return $page && 'publish' === $page->post_status && $page->post_modified_gmt === $page->post_date_gmt ? $page : null;
	}

	/**
	 * Step 6: branding.
	 */
	private static function render_branding() {
		echo '<p>' . esc_html__( 'Put the site\'s own name and look on the log-in page and the Dashboard. These are also under Appearance > Volta\'s Theme > Branding.', 'voltas-theme' ) . '</p>';
		Volta_Branding::fields();
	}

	/**
	 * Last screen.
	 */
	private static function render_done() {
		$state = self::state();
		if ( ! in_array( 'done', $state['done'], true ) ) {
			$state['done'][] = 'done';
			self::save_state( $state );
		}
		$front = (int) get_option( 'page_on_front' );
		?>
		<h2><?php esc_html_e( 'Your site is set up', 'voltas-theme' ); ?></h2>
		<p><?php esc_html_e( 'Next, replace the sample words and pictures on each page with your own. Everything here can be changed again at any time.', 'voltas-theme' ); ?></p>
		<p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View your site', 'voltas-theme' ); ?></a>
			<?php if ( $front ) : ?>
				<a class="button button-hero" href="<?php echo esc_url( (string) get_edit_post_link( $front ) ); ?>"><?php esc_html_e( 'Edit the home page', 'voltas-theme' ); ?></a>
			<?php endif; ?>
		</p>
		<h3><?php esc_html_e( 'Where to find things', 'voltas-theme' ); ?></h3>
		<ul class="volta-guide">
			<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Pages', 'voltas-theme' ); ?></a>: <?php esc_html_e( 'edit any page; add sections from the + button, under Patterns > Site sections.', 'voltas-theme' ); ?></li>
			<li><a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Appearance > Menus', 'voltas-theme' ); ?></a>: <?php esc_html_e( 'add, remove or reorder menu items.', 'voltas-theme' ); ?></li>
			<li><a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'Appearance > Customize', 'voltas-theme' ); ?></a>: <?php esc_html_e( 'contact details, header and footer, with a live preview.', 'voltas-theme' ); ?></li>
			<li><a href="<?php echo esc_url( Volta_Admin::url( 'branding' ) ); ?>"><?php esc_html_e( 'Branding', 'voltas-theme' ); ?></a>: <?php esc_html_e( 'log-in page, Dashboard and copyright line.', 'voltas-theme' ); ?></li>
			<?php if ( volta_feature( 'client-guide' ) ) : ?>
				<li><a href="<?php echo esc_url( admin_url( 'index.php?page=volta-editing-guide' ) ); ?>"><?php esc_html_e( 'Dashboard > Editing your site', 'voltas-theme' ); ?></a>: <?php esc_html_e( 'a plain-words guide to editing pages, pictures and menus.', 'voltas-theme' ); ?></li>
			<?php endif; ?>
		</ul>
		<p><a href="<?php echo esc_url( self::url( 'site' ) ); ?>"><?php esc_html_e( 'Run the setup again', 'voltas-theme' ); ?></a></p>
		<?php
	}

	/* -----------------------------------------------------------------
	 * Saving
	 * -------------------------------------------------------------- */

	/**
	 * Save a step.
	 */
	public static function handle() {
		if ( ! self::allowed() ) {
			wp_die( esc_html__( 'Only administrators can run the setup.', 'voltas-theme' ) );
		}
		$step = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
		if ( ! isset( self::steps()[ $step ] ) || 'done' === $step ) {
			wp_safe_redirect( self::url() );
			exit;
		}
		check_admin_referer( 'volta_setup_' . $step );
		$post  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is sanitized where it is used.
		$notes = (array) call_user_func( array( __CLASS__, 'save_' . $step ), $post );

		$state = self::state();
		if ( ! in_array( $step, $state['done'], true ) ) {
			$state['done'][] = $step;
		}
		self::save_state( $state );

		$stay = false;
		foreach ( $notes as $note ) {
			$stay = $stay || 'warning' === $note[0];
		}
		if ( $notes ) {
			set_transient( 'volta_setup_notes_' . get_current_user_id(), $notes, 10 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( self::url( $stay ? $step : self::next( $step ) ) );
		exit;
	}

	/**
	 * Save step 1.
	 *
	 * @param array $p Posted values.
	 * @return array
	 */
	private static function save_site( $p ) {
		$name = isset( $p['blogname'] ) ? sanitize_text_field( $p['blogname'] ) : '';
		if ( '' !== $name ) {
			update_option( 'blogname', $name );
		}
		update_option( 'blogdescription', isset( $p['blogdescription'] ) ? sanitize_text_field( $p['blogdescription'] ) : '' );
		$tz = isset( $p['timezone_string'] ) ? sanitize_text_field( $p['timezone_string'] ) : '';
		if ( preg_match( '/^UTC([+-][0-9.]+)?$/', $tz, $m ) ) {
			update_option( 'timezone_string', '' );
			update_option( 'gmt_offset', isset( $m[1] ) ? (float) $m[1] : 0 );
		} elseif ( in_array( $tz, timezone_identifiers_list(), true ) ) {
			update_option( 'timezone_string', $tz );
			update_option( 'gmt_offset', 0 );
		}
		return array();
	}

	/**
	 * Save step 2.
	 *
	 * @param array $p Posted values.
	 * @return array
	 */
	private static function save_look( $p ) {
		$logo = isset( $p['custom_logo'] ) ? absint( $p['custom_logo'] ) : 0;
		if ( $logo && wp_attachment_is_image( $logo ) ) {
			set_theme_mod( 'custom_logo', $logo );
		} else {
			remove_theme_mod( 'custom_logo' );
		}
		if ( isset( $p['header_layout'] ) ) {
			set_theme_mod( 'volta_header_layout', 'inline' === $p['header_layout'] ? 'inline' : 'centered' );
		}

		$scheme  = isset( $p['scheme'] ) ? sanitize_key( $p['scheme'] ) : 'theme';
		$schemes = volta_color_schemes();
		$palette = array();
		if ( isset( $schemes[ $scheme ] ) ) {
			$palette = $schemes[ $scheme ]['colors'];
		} elseif ( 'custom' === $scheme ) {
			foreach ( array_keys( volta_palette_slugs() ) as $slug ) {
				$hex              = isset( $p['color'][ $slug ] ) ? sanitize_hex_color( $p['color'][ $slug ] ) : '';
				$palette[ $slug ] = $hex ? strtoupper( $hex ) : '';
			}
			$palette = in_array( '', $palette, true ) ? array() : $palette;
		}
		if ( $palette ) {
			update_option( 'volta_palette', array_map( 'strtoupper', $palette ) );
		} else {
			delete_option( 'volta_palette' );
		}
		if ( class_exists( 'WP_Theme_JSON_Resolver' ) ) {
			WP_Theme_JSON_Resolver::clean_cached_data();
		}

		$notes = array();
		foreach ( volta_palette_warnings( volta_current_palette() ) as $warning ) {
			$notes[] = array( 'warning', $warning );
		}
		if ( $notes ) {
			$notes[] = array( 'info', __( 'Your colours are saved. Pick darker or lighter colours so everyone can read the site, or use "Skip this step" to keep them.', 'voltas-theme' ) );
		}
		return $notes;
	}

	/**
	 * Save step 3.
	 *
	 * @param array $p Posted values.
	 * @return array
	 */
	private static function save_contact( $p ) {
		foreach ( array( 'phone', 'address_line1', 'address_line2', 'topbar_city' ) as $key ) {
			set_theme_mod( 'volta_' . $key, isset( $p[ $key ] ) ? sanitize_text_field( $p[ $key ] ) : '' );
		}
		set_theme_mod( 'volta_email', isset( $p['email'] ) ? sanitize_email( $p['email'] ) : '' );
		set_theme_mod( 'volta_show_topbar', ! empty( $p['show_topbar'] ) );
		return array();
	}

	/**
	 * The block markup of one of the theme's patterns.
	 *
	 * @param string $name Pattern name without the theme prefix.
	 * @return string
	 */
	private static function pattern( $name ) {
		$registry = WP_Block_Patterns_Registry::get_instance();
		foreach ( array( 'voltas-theme/' . $name, get_stylesheet() . '/' . $name ) as $full ) {
			if ( $registry->is_registered( $full ) ) {
				$pattern = $registry->get_registered( $full );
				return isset( $pattern['content'] ) ? (string) $pattern['content'] : '';
			}
		}
		return '';
	}

	/**
	 * The Contact page's starting content.
	 *
	 * @return string
	 */
	private static function contact_content() {
		$lines = array();
		foreach ( array( 'phone', 'email', 'address_line1', 'address_line2' ) as $key ) {
			$value = trim( (string) volta_option( $key ) );
			if ( '' !== $value ) {
				$lines[] = esc_html( $value );
			}
		}
		$out  = "<!-- wp:paragraph -->\n<p>" . esc_html__( 'We\'d love to hear from you.', 'voltas-theme' ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		$out .= $lines ? "<!-- wp:paragraph -->\n<p>" . implode( '<br>', $lines ) . "</p>\n<!-- /wp:paragraph -->\n\n" : '';
		$out .= "<!-- wp:paragraph -->\n<p>" . esc_html__( '[Fill in: add your contact form here. In the editor, press + and search for your form plugin\'s block.]', 'voltas-theme' ) . "</p>\n<!-- /wp:paragraph -->\n";
		return $out;
	}

	/**
	 * Save step 4: make pages, menus, front page.
	 *
	 * @param array $p Posted values.
	 * @return array
	 */
	private static function save_pages( $p ) {
		$wanted = isset( $p['pages'] ) ? array_map( 'sanitize_key', (array) $p['pages'] ) : array();
		$status = isset( $p['status'] ) && 'draft' === $p['status'] ? 'draft' : 'publish';
		$pages  = self::starter_pages();
		$ids    = array();
		$made   = 0;
		foreach ( $pages as $slug => $page ) {
			$have = self::existing_page( $slug );
			if ( $have ) {
				$ids[ $slug ] = (int) $have->ID;
				continue;
			}
			if ( ! in_array( $slug, $wanted, true ) ) {
				continue;
			}
			$content = 'contact' === $slug ? self::contact_content() : implode( "\n\n", array_filter( array_map( array( __CLASS__, 'pattern' ), $page['patterns'] ) ) );
			// The page header's placeholder heading becomes the page's own title.
			$content = preg_replace( '#(<h1[^>]*>)Page title(</h1>)#', '$1' . esc_html( $page['title'] ) . '$2', $content, 1 );
			// Empty images in the patterns get the theme's placeholder pictures until real ones are added.
			$n       = 0;
			$content = preg_replace_callback(
				'#<img alt=""([^>]*?)\s*/>#',
				function ( $m ) use ( &$n ) {
					++$n;
					return '<img src="' . esc_url( VOLTA_THEME_URI . '/assets/images/placeholder-' . ( ( $n - 1 ) % 6 + 1 ) . '.svg' ) . '" alt=""' . $m[1] . '/>';
				},
				$content
			);
			if ( 'home' === $slug ) {
				$content = preg_replace( '#(<h1[^>]*>)Headline for this page(</h1>)#', '$1' . esc_html( get_bloginfo( 'name' ) ) . '$2', $content, 1 );
			}
			$id      = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => $status,
					'post_title'   => $page['title'],
					'post_name'    => $slug,
					'post_content' => $content,
					'menu_order'   => count( $ids ),
					'comment_status' => 'closed',
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			if ( $page['template'] ) {
				update_post_meta( $id, '_wp_page_template', $page['template'] );
			}
			$ids[ $slug ] = (int) $id;
			++$made;
		}

		$published = function ( $slug ) use ( $ids ) {
			return isset( $ids[ $slug ] ) && 'publish' === get_post_status( $ids[ $slug ] );
		};
		if ( ! empty( $p['front'] ) && $published( 'home' ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $ids['home'] );
			if ( $published( 'news' ) ) {
				update_option( 'page_for_posts', $ids['news'] );
			}
		}

		$notes = array();
		if ( ! empty( $p['menus'] ) ) {
			$main = array();
			foreach ( array( 'about', 'services', 'news', 'contact' ) as $slug ) {
				if ( $published( $slug ) ) {
					$main[] = $ids[ $slug ];
				}
			}
			$foot    = array();
			$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
			if ( $published( 'accessibility' ) ) {
				$foot[] = $ids['accessibility'];
			}
			if ( $privacy && 'publish' === get_post_status( $privacy ) ) {
				$foot[] = $privacy;
			}
			self::menu( 'primary-menu', __( 'Main menu', 'voltas-theme' ), $main );
			self::menu( 'footer-menu', __( 'Footer menu', 'voltas-theme' ), $foot );
			if ( $privacy && 'publish' !== get_post_status( $privacy ) ) {
				$notes[] = array( 'info', __( 'Your Privacy Policy page is still a draft. Once you\'ve filled it in and published it, add it to the footer menu under Appearance > Menus.', 'voltas-theme' ) );
			}
		}
		if ( $made ) {
			/* translators: %d: number of pages. */
			$notes[] = array( 'success', sprintf( _n( '%d page made.', '%d pages made.', $made, 'voltas-theme' ), $made ) );
		}
		return $notes;
	}

	/**
	 * Make a menu for a location, unless the location already has one.
	 *
	 * @param string $location Menu location.
	 * @param string $name     Menu name.
	 * @param int[]  $page_ids Pages, in order.
	 */
	private static function menu( $location, $name, $page_ids ) {
		$locations = get_nav_menu_locations();
		if ( ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
			return;
		}
		if ( ! $page_ids ) {
			return;
		}
		$menu = wp_get_nav_menu_object( $name );
		$id   = $menu ? (int) $menu->term_id : wp_create_nav_menu( $name );
		if ( is_wp_error( $id ) ) {
			return;
		}
		if ( ! $menu ) {
			foreach ( $page_ids as $page_id ) {
				wp_update_nav_menu_item(
					$id,
					0,
					array(
						'menu-item-object-id' => $page_id,
						'menu-item-object'    => 'page',
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
					)
				);
			}
		}
		$locations[ $location ] = $id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/**
	 * Save step 5.
	 *
	 * @param array $p Posted values.
	 * @return array
	 */
	private static function save_wordpress( $p ) {
		$notes = array();
		if ( ! empty( $p['permalinks'] ) && '/%postname%/' !== get_option( 'permalink_structure' ) ) {
			global $wp_rewrite;
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
			flush_rewrite_rules( false );
		}
		if ( ! empty( $p['samples'] ) ) {
			foreach ( array( self::sample_post(), self::sample_page() ) as $sample ) {
				if ( $sample ) {
					wp_trash_post( $sample->ID );
				}
			}
		}
		if ( ! empty( $p['comments_off'] ) ) {
			update_option( 'default_comment_status', 'closed' );
			update_option( 'default_ping_status', 'closed' );
		}
		if ( isset( $p['blog_public'] ) ) {
			update_option( 'blog_public', '0' === (string) $p['blog_public'] ? '0' : '1' );
		}
		return $notes;
	}

	/**
	 * Save step 6.
	 *
	 * @param array $p Posted values.
	 * @return array
	 */
	private static function save_branding( $p ) {
		Volta_Branding::save( $p );
		return array();
	}
}
