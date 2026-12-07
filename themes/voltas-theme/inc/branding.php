<?php
/**
 * Branding: the log-in page, the Dashboard, the admin footer and the copyright line.
 *
 * Settings live in the volta_branding option and are edited under Appearance > Volta's Theme >
 * Branding (or in the setup wizard). A child theme sets its own starting values with one filter:
 *
 *   add_filter( 'volta_branding_defaults', function ( $b ) {
 *       $b['support_name']  = 'Your Agency';
 *       $b['support_email'] = 'help@example.com';
 *       return $b;
 *   } );
 *
 * Turn the whole feature off with $features['branding'] = false.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Branding.
 */
final class Volta_Branding {

	const OPTION = 'volta_branding';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_volta_save_branding', array( __CLASS__, 'handle' ) );
		if ( ! volta_feature( 'branding' ) ) {
			return;
		}
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_styles' ) );
		add_filter( 'login_headerurl', array( __CLASS__, 'login_url' ) );
		add_filter( 'login_headertext', array( __CLASS__, 'login_text' ) );
		add_filter( 'login_message', array( __CLASS__, 'login_message' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 999 );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'admin_footer' ) );
	}

	/**
	 * Defaults. Child themes change them with the volta_branding_defaults filter.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return (array) apply_filters(
			'volta_branding_defaults',
			array(
				'login_brand'     => true,  // Logo and colours on the log-in page.
				'login_logo'      => 0,     // Attachment ID; 0 uses the Site Logo.
				'login_message'   => '',    // A line above the log-in form.
				'hide_wp_logo'    => true,  // The WordPress menu in the admin bar.
				'tidy_dashboard'  => true,  // Hide WordPress Events and News and the welcome panel.
				'admin_footer'    => '',    // Admin footer text; blank keeps WordPress's. {site} {year}.
				'support_name'    => '',    // Who looks after the site (shown on the Dashboard).
				'support_email'   => '',
				'support_phone'   => '',
				'support_url'     => '',
				'support_message' => '',
			)
		);
	}

	/**
	 * One setting, or all of them.
	 *
	 * @param string $key Setting key, or '' for all.
	 * @return mixed
	 */
	public static function get( $key = '' ) {
		$saved = get_option( self::OPTION, array() );
		$all   = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		if ( '' === $key ) {
			return $all;
		}
		return isset( $all[ $key ] ) ? $all[ $key ] : '';
	}

	/**
	 * Replace {site}, {year} and {name} in a line of text.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function tokens( $text ) {
		return strtr(
			(string) $text,
			array(
				'{site}' => get_bloginfo( 'name' ),
				'{year}' => wp_date( 'Y' ),
				'{name}' => function_exists( 'volta_copyright_name' ) ? volta_copyright_name() : get_bloginfo( 'name' ),
			)
		);
	}

	/**
	 * The log-in logo URL and size: the chosen image, else the Site Logo.
	 *
	 * @return array{0:string,1:int,2:int}|null
	 */
	private static function login_logo() {
		$id = (int) self::get( 'login_logo' );
		$id = $id ? $id : (int) get_theme_mod( 'custom_logo' );
		$img = $id ? wp_get_attachment_image_src( $id, 'medium' ) : false;
		return $img ? array( $img[0], (int) $img[1], (int) $img[2] ) : null;
	}

	/**
	 * The log-in page in the site's logo and colours.
	 */
	public static function login_styles() {
		if ( ! self::get( 'login_brand' ) ) {
			return;
		}
		$c    = function_exists( 'volta_current_palette' ) ? volta_current_palette() : array();
		$c    = array_merge(
			array(
				'primary'  => '#1F3A5F',
				'surface'  => '#F2F0EB',
				'base'     => '#FFFFFF',
				'contrast' => '#1C232B',
			),
			$c
		);
		$css  = 'body.login{background:' . $c['surface'] . ';color:' . $c['contrast'] . ';}';
		$css .= '.login form{background:' . $c['base'] . ';border:1px solid rgba(0,0,0,.12);box-shadow:none;border-radius:6px;}';
		$css .= '.login label{color:' . $c['contrast'] . ';font-size:15px;}';
		$css .= '.login input[type=text],.login input[type=password],.login input[type=email]{min-height:44px;font-size:17px;}';
		$css .= '.login .button-primary{background:' . $c['primary'] . ';border-color:' . $c['primary'] . ';color:' . $c['base'] . ';min-height:44px;padding:0 20px;font-size:15px;}';
		$css .= '.login .button-primary:hover,.login .button-primary:focus{background:' . $c['contrast'] . ';border-color:' . $c['contrast'] . ';color:' . $c['base'] . ';}';
		$css .= '.login a,.login #nav a,.login #backtoblog a{color:' . $c['primary'] . ';text-decoration:underline;}';
		$css .= '.login a:focus,.login input:focus,.login .button:focus,.login button:focus{outline:3px solid ' . $c['primary'] . ';outline-offset:2px;box-shadow:0 0 0 5px ' . $c['base'] . ';}';
		$css .= '.login .wp-pwd .button.wp-hide-pw .dashicons{color:' . $c['primary'] . ';}';
		$css .= '.login .volta-login-message{background:' . $c['base'] . ';border-left:4px solid ' . $c['primary'] . ';padding:12px;margin:0 0 16px;font-size:15px;}';

		$logo = self::login_logo();
		if ( $logo ) {
			$w    = min( 320, max( 84, $logo[1] ) );
			$h    = $logo[1] ? (int) round( $w * $logo[2] / $logo[1] ) : 84;
			$h    = min( 160, max( 40, $h ) );
			$css .= '.login h1 a{background-image:url("' . esc_url( $logo[0] ) . '");background-size:contain;background-position:center;width:' . $w . 'px;height:' . $h . 'px;max-width:100%;}';
		} else {
			// No logo: show the site's name as text instead of the WordPress logo.
			$css .= '.login h1 a{background:none;text-indent:0;width:auto;height:auto;font-size:28px;font-weight:700;line-height:1.2;color:' . $c['primary'] . ';text-decoration:none;}';
		}
		wp_register_style( 'volta-login', false, array(), VOLTA_THEME_VERSION );
		wp_enqueue_style( 'volta-login' );
		wp_add_inline_style( 'volta-login', wp_strip_all_tags( $css ) );
	}

	/**
	 * The log-in logo goes to this site, not WordPress.org.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function login_url( $url ) {
		return self::get( 'login_brand' ) ? home_url( '/' ) : $url;
	}

	/**
	 * The log-in logo's name is this site's.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function login_text( $text ) {
		return self::get( 'login_brand' ) ? get_bloginfo( 'name' ) : $text;
	}

	/**
	 * A line above the log-in form.
	 *
	 * @param string $message Existing messages.
	 * @return string
	 */
	public static function login_message( $message ) {
		$line = trim( (string) self::get( 'login_message' ) );
		if ( '' === $line ) {
			return $message;
		}
		return '<p class="volta-login-message">' . esc_html( self::tokens( $line ) ) . '</p>' . $message;
	}

	/**
	 * Hide the WordPress menu in the admin bar.
	 *
	 * @param WP_Admin_Bar $bar Admin bar.
	 */
	public static function admin_bar( $bar ) {
		if ( self::get( 'hide_wp_logo' ) ) {
			$bar->remove_node( 'wp-logo' );
		}
	}

	/**
	 * Dashboard: hide WordPress's news, add "Help with your site".
	 */
	public static function dashboard() {
		if ( self::get( 'tidy_dashboard' ) ) {
			remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
			remove_action( 'welcome_panel', 'wp_welcome_panel' );
		}
		if ( self::get( 'support_name' ) || self::get( 'support_email' ) || self::get( 'support_phone' ) || self::get( 'support_url' ) ) {
			wp_add_dashboard_widget( 'volta_support', __( 'Help with your site', 'voltas-theme' ), array( __CLASS__, 'support_widget' ), null, null, 'normal', 'high' );
		}
	}

	/**
	 * The "Help with your site" box.
	 */
	public static function support_widget() {
		$name  = (string) self::get( 'support_name' );
		$email = (string) self::get( 'support_email' );
		$phone = (string) self::get( 'support_phone' );
		$url   = (string) self::get( 'support_url' );
		$note  = (string) self::get( 'support_message' );
		echo '<p>';
		if ( $name ) {
			/* translators: %s: name of the person or company that looks after the site. */
			printf( esc_html__( 'This site is looked after by %s.', 'voltas-theme' ), '<strong>' . esc_html( $name ) . '</strong>' );
			echo ' ';
		}
		echo esc_html( $note ? $note : __( 'Get in touch for changes, problems or questions.', 'voltas-theme' ) );
		echo '</p><ul>';
		if ( $email ) {
			printf( '<li>%s <a href="%s">%s</a></li>', esc_html__( 'Email:', 'voltas-theme' ), esc_url( 'mailto:' . $email ), esc_html( $email ) );
		}
		if ( $phone ) {
			printf( '<li>%s <a href="%s">%s</a></li>', esc_html__( 'Phone:', 'voltas-theme' ), esc_url( volta_tel_url( $phone ) ), esc_html( $phone ) );
		}
		if ( $url ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $url ) ) ) );
		}
		echo '</ul>';
		if ( volta_feature( 'client-guide' ) ) {
			printf( '<p><a href="%s">%s</a></p>', esc_url( admin_url( 'index.php?page=volta-editing-guide' ) ), esc_html__( 'Read the guide to editing your site', 'voltas-theme' ) );
		}
	}

	/**
	 * Admin footer text.
	 *
	 * @param string $text WordPress's text.
	 * @return string
	 */
	public static function admin_footer( $text ) {
		$line = trim( (string) self::get( 'admin_footer' ) );
		return '' === $line ? $text : '<span id="footer-thankyou">' . esc_html( self::tokens( $line ) ) . '</span>';
	}

	/**
	 * Keys that are switches.
	 *
	 * @return string[]
	 */
	private static function switches() {
		return array( 'login_brand', 'hide_wp_logo', 'tidy_dashboard' );
	}

	/**
	 * Save from a posted form (used by this tab and the setup wizard). Nonce checked by the caller.
	 *
	 * @param array $post Unslashed $_POST.
	 */
	public static function save( $post ) {
		$out = self::get();
		foreach ( self::switches() as $key ) {
			$out[ $key ] = ! empty( $post[ $key ] );
		}
		$out['login_logo'] = isset( $post['login_logo'] ) ? absint( $post['login_logo'] ) : 0;
		foreach ( array( 'login_message', 'admin_footer', 'support_name', 'support_phone', 'support_message' ) as $key ) {
			$out[ $key ] = isset( $post[ $key ] ) ? sanitize_text_field( $post[ $key ] ) : '';
		}
		$out['support_email'] = isset( $post['support_email'] ) ? sanitize_email( $post['support_email'] ) : '';
		$out['support_url']   = isset( $post['support_url'] ) ? esc_url_raw( $post['support_url'] ) : '';
		update_option( self::OPTION, $out, false );

		if ( isset( $post['copyright_text'] ) ) {
			set_theme_mod( 'volta_copyright_text', sanitize_text_field( $post['copyright_text'] ) );
		}
		if ( isset( $post['copyright_name'] ) ) {
			set_theme_mod( 'volta_copyright_name', sanitize_text_field( $post['copyright_name'] ) );
		}
		set_theme_mod( 'volta_show_credit', ! empty( $post['show_credit'] ) );
	}

	/**
	 * Branding tab handler.
	 */
	public static function handle() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change the theme settings.', 'voltas-theme' ) );
		}
		check_admin_referer( 'volta_save_branding' );
		self::save( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is sanitized in save().
		wp_safe_redirect( add_query_arg( 'saved', '1', Volta_Admin::url( 'branding' ) ) );
		exit;
	}

	/**
	 * The fields, shared by the Branding tab and the setup wizard.
	 */
	public static function fields() {
		$b    = self::get();
		$logo = (int) $b['login_logo'];
		$src  = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : '';
		?>
		<h2><?php esc_html_e( 'Log-in page', 'voltas-theme' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Look', 'voltas-theme' ); ?></th>
				<td><label><input type="checkbox" name="login_brand" value="1" <?php checked( $b['login_brand'] ); ?>> <?php esc_html_e( 'Use the site\'s logo and colours on the log-in page, instead of WordPress\'s', 'voltas-theme' ); ?></label></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Logo', 'voltas-theme' ); ?></th>
				<td class="volta-media">
					<input type="hidden" name="login_logo" value="<?php echo esc_attr( (string) $logo ); ?>" class="volta-media__id">
					<img src="<?php echo esc_url( (string) $src ); ?>" alt="" class="volta-media__preview" <?php echo $src ? '' : 'hidden'; ?>>
					<p>
						<button type="button" class="vw-button volta-media__pick"><?php esc_html_e( 'Choose a logo for the log-in page', 'voltas-theme' ); ?></button>
						<button type="button" class="vw-skip volta-media__clear" <?php echo $logo ? '' : 'hidden'; ?>><?php esc_html_e( 'Use the Site Logo instead', 'voltas-theme' ); ?></button>
					</p>
					<p class="description"><?php esc_html_e( 'Leave it empty to use the Site Logo. With no logo at all, the site\'s name is shown.', 'voltas-theme' ); ?></p>
				</td></tr>
			<tr><th scope="row"><label for="vb-login-message"><?php esc_html_e( 'Message above the form', 'voltas-theme' ); ?></label></th>
				<td><input id="vb-login-message" name="login_message" class="large-text" value="<?php echo esc_attr( $b['login_message'] ); ?>"><p class="description"><?php esc_html_e( 'Optional, for example "Staff log-in for {site}".', 'voltas-theme' ); ?></p></td></tr>
		</table>

		<h2><?php esc_html_e( 'Dashboard', 'voltas-theme' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><?php esc_html_e( 'Tidy up', 'voltas-theme' ); ?></th>
				<td>
					<label><input type="checkbox" name="hide_wp_logo" value="1" <?php checked( $b['hide_wp_logo'] ); ?>> <?php esc_html_e( 'Hide the WordPress menu in the top bar', 'voltas-theme' ); ?></label><br>
					<label><input type="checkbox" name="tidy_dashboard" value="1" <?php checked( $b['tidy_dashboard'] ); ?>> <?php esc_html_e( 'Hide WordPress Events and News and the welcome panel', 'voltas-theme' ); ?></label>
				</td></tr>
			<tr><th scope="row"><label for="vb-admin-footer"><?php esc_html_e( 'Footer text in the Dashboard', 'voltas-theme' ); ?></label></th>
				<td><input id="vb-admin-footer" name="admin_footer" class="large-text" value="<?php echo esc_attr( $b['admin_footer'] ); ?>"><p class="description"><?php esc_html_e( 'Replaces "Thank you for creating with WordPress". Leave blank to keep it. {site} and {year} are filled in.', 'voltas-theme' ); ?></p></td></tr>
		</table>

		<h2><?php esc_html_e( 'Who looks after this site', 'voltas-theme' ); ?></h2>
		<p><?php esc_html_e( 'Shown in a "Help with your site" box on the Dashboard, so the people editing the site know who to ask. Leave it all blank to hide the box.', 'voltas-theme' ); ?></p>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="vb-sname"><?php esc_html_e( 'Name or company', 'voltas-theme' ); ?></label></th><td><input id="vb-sname" name="support_name" class="regular-text" value="<?php echo esc_attr( $b['support_name'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="vb-semail"><?php esc_html_e( 'Email', 'voltas-theme' ); ?></label></th><td><input id="vb-semail" name="support_email" type="email" class="regular-text" value="<?php echo esc_attr( $b['support_email'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="vb-sphone"><?php esc_html_e( 'Phone', 'voltas-theme' ); ?></label></th><td><input id="vb-sphone" name="support_phone" class="regular-text" value="<?php echo esc_attr( $b['support_phone'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="vb-surl"><?php esc_html_e( 'Website', 'voltas-theme' ); ?></label></th><td><input id="vb-surl" name="support_url" type="url" class="regular-text" value="<?php echo esc_attr( $b['support_url'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="vb-smsg"><?php esc_html_e( 'Note', 'voltas-theme' ); ?></label></th><td><input id="vb-smsg" name="support_message" class="large-text" value="<?php echo esc_attr( $b['support_message'] ); ?>" placeholder="<?php esc_attr_e( 'Get in touch for changes, problems or questions.', 'voltas-theme' ); ?>"></td></tr>
		</table>

		<h2><?php esc_html_e( 'Footer of the site', 'voltas-theme' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="vb-ctext"><?php esc_html_e( 'Copyright line', 'voltas-theme' ); ?></label></th>
				<td><input id="vb-ctext" name="copyright_text" class="large-text" value="<?php echo esc_attr( (string) volta_option( 'copyright_text' ) ); ?>"><p class="description"><?php esc_html_e( '{year} is this year and {name} is the copyright name below, linked to the home page.', 'voltas-theme' ); ?></p></td></tr>
			<tr><th scope="row"><label for="vb-cname"><?php esc_html_e( 'Copyright name', 'voltas-theme' ); ?></label></th>
				<td><input id="vb-cname" name="copyright_name" class="regular-text" value="<?php echo esc_attr( (string) volta_option( 'copyright_name' ) ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><p class="description"><?php esc_html_e( 'Leave blank to use the site title.', 'voltas-theme' ); ?></p></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Credit', 'voltas-theme' ); ?></th>
				<td><label><input type="checkbox" name="show_credit" value="1" <?php checked( (bool) volta_option( 'show_credit' ) ); ?>> <?php esc_html_e( 'Show "Website by Volta Rae" in the footer', 'voltas-theme' ); ?></label></td></tr>
		</table>
		<?php
	}

	/**
	 * Branding tab.
	 */
	public static function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Branding saved.', 'voltas-theme' ) . '</p></div>';
		}
		if ( ! volta_feature( 'branding' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Branding is turned off by this site\'s child theme, so these settings are saved but not used.', 'voltas-theme' ) . '</p></div>';
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="volta-card vw-form">
			<input type="hidden" name="action" value="volta_save_branding">
			<?php wp_nonce_field( 'volta_save_branding' ); ?>
			<p><?php esc_html_e( 'Put the site\'s own name and look on the log-in page and the Dashboard, and say who to ask for help.', 'voltas-theme' ); ?>
				<a href="<?php echo esc_url( wp_login_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the log-in page', 'voltas-theme' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'voltas-theme' ); ?></span></a></p>
			<?php self::fields(); ?>
			<p class="vw-actions"><button class="vw-button vw-button--primary"><?php esc_html_e( 'Save branding', 'voltas-theme' ); ?></button></p>
		</form>
		<?php
	}
}
