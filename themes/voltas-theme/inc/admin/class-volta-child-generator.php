<?php
/**
 * Appearance > Volta's Theme > New child theme.
 *
 * Writes a ready-to-use child theme (style.css, functions.php, theme.json, README.md,
 * screenshot.png) either straight into wp-content/themes or as a zip download to put
 * in its own GitHub repository.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Child theme generator.
 */
final class Volta_Child_Generator {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_volta_generate_child', array( __CLASS__, 'handle' ) );
	}

	/**
	 * Palette fields: name and the parent's default colour.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	private static function palette_fields() {
		$navy = volta_color_schemes();
		$navy = isset( $navy['navy'] ) ? $navy['navy']['colors'] : array();
		$out  = array();
		foreach ( volta_palette_slugs() as $slug => $name ) {
			$out[ $slug ] = array( $name, isset( $navy[ $slug ] ) ? $navy[ $slug ] : '#FFFFFF' );
		}
		return $out;
	}

	/**
	 * The form.
	 */
	public static function render() {
		$error = isset( $_GET['volta_error'] ) ? sanitize_text_field( wp_unslash( $_GET['volta_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$made  = isset( $_GET['volta_made'] ) ? sanitize_file_name( wp_unslash( $_GET['volta_made'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<?php if ( $error ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
		<?php endif; ?>
		<?php if ( $made && wp_get_theme( $made )->exists() ) : ?>
			<div class="notice notice-success"><p>
				<?php
				/* translators: %s: theme name. */
				printf( esc_html__( '%s was created.', 'voltas-theme' ), '<strong>' . esc_html( wp_get_theme( $made )->get( 'Name' ) ) . '</strong>' );
				?>
				<a href="<?php echo esc_url( admin_url( 'themes.php?theme=' . rawurlencode( $made ) ) ); ?>"><?php esc_html_e( 'Preview and activate it under Appearance > Themes.', 'voltas-theme' ); ?></a>
			</p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="volta-card">
			<input type="hidden" name="action" value="volta_generate_child">
			<?php wp_nonce_field( 'volta_generate_child' ); ?>
			<h2><?php esc_html_e( 'Theme', 'voltas-theme' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="vg-name"><?php esc_html_e( 'Theme name', 'voltas-theme' ); ?></label></th>
					<td><input id="vg-name" name="name" class="regular-text" required placeholder="<?php esc_attr_e( 'Client Name', 'voltas-theme' ); ?>"></td></tr>
				<tr><th><label for="vg-slug"><?php esc_html_e( 'Folder name', 'voltas-theme' ); ?></label></th>
					<td><input id="vg-slug" name="slug" class="regular-text" pattern="[a-z0-9-]+" placeholder="client-name"><p class="description"><?php esc_html_e( 'Lowercase letters, numbers and hyphens. Leave blank to make it from the name.', 'voltas-theme' ); ?></p></td></tr>
				<tr><th><label for="vg-desc"><?php esc_html_e( 'Description', 'voltas-theme' ); ?></label></th>
					<td><input id="vg-desc" name="description" class="large-text"></td></tr>
				<tr><th><label for="vg-repo"><?php esc_html_e( 'GitHub repository for this theme (optional)', 'voltas-theme' ); ?></label></th>
					<td><input id="vg-repo" name="repo" class="regular-text" placeholder="owner/repo" pattern="[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+"><p class="description"><?php esc_html_e( 'Fill this in if the child theme gets its own repository and releases, so it updates the same way as the parent. Leave blank to never update it from anywhere.', 'voltas-theme' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Header layout', 'voltas-theme' ); ?></th>
					<td>
						<label><input type="radio" name="header_layout" value="centered" checked> <?php esc_html_e( 'Logo centred above the menu', 'voltas-theme' ); ?></label><br>
						<label><input type="radio" name="header_layout" value="inline"> <?php esc_html_e( 'Logo left, menu right', 'voltas-theme' ); ?></label>
					</td></tr>
				<tr><th><?php esc_html_e( 'Headings font', 'voltas-theme' ); ?></th>
					<td>
						<label><input type="radio" name="heading_font" value="body" checked> <?php esc_html_e( 'System sans-serif', 'voltas-theme' ); ?></label><br>
						<label><input type="radio" name="heading_font" value="serif"> <?php esc_html_e( 'System serif', 'voltas-theme' ); ?></label>
					</td></tr>
				<tr><th><?php esc_html_e( 'Options', 'voltas-theme' ); ?></th>
					<td><label><input type="checkbox" name="builder_cleanup" value="1"> <?php esc_html_e( 'Moving off a page builder: hide its leftover shortcodes and list pages that still need rebuilding', 'voltas-theme' ); ?></label></td></tr>
			</table>

			<fieldset class="volta-schemes">
				<legend><h2><?php esc_html_e( 'Colours', 'voltas-theme' ); ?></h2></legend>
				<p><?php esc_html_e( 'Start from a ready-made scheme, then change any colour. They are written into the new theme\'s theme.json.', 'voltas-theme' ); ?></p>
				<?php foreach ( volta_color_schemes() as $key => $scheme ) : ?>
					<label class="volta-scheme">
						<input type="radio" name="scheme" value="<?php echo esc_attr( $key ); ?>" <?php checked( 'navy', $key ); ?>>
						<span class="volta-scheme__name"><?php echo esc_html( $scheme['name'] ); ?></span>
						<span class="volta-swatches" aria-hidden="true">
							<?php foreach ( $scheme['colors'] as $hex ) : ?>
								<span style="background:<?php echo esc_attr( $hex ); ?>"></span>
							<?php endforeach; ?>
						</span>
					</label>
				<?php endforeach; ?>
				<label class="volta-scheme">
					<input type="radio" name="scheme" value="custom">
					<span class="volta-scheme__name"><?php esc_html_e( 'My own colours', 'voltas-theme' ); ?></span>
				</label>
				<div class="volta-gen-grid volta-custom-colors">
					<?php foreach ( self::palette_fields() as $slug => $field ) : ?>
						<div>
							<label for="vs-c-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $field[0] ); ?></label>
							<input type="color" id="vs-c-<?php echo esc_attr( $slug ); ?>" name="color[<?php echo esc_attr( $slug ); ?>]" value="<?php echo esc_attr( strtolower( $field[1] ) ); ?>">
						</div>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<h2><?php esc_html_e( 'Who looks after the site', 'voltas-theme' ); ?></h2>
			<p><?php esc_html_e( 'Shown on the site\'s Dashboard in a "Help with your site" box. Leave blank to hide it.', 'voltas-theme' ); ?></p>
			<table class="form-table" role="presentation">
				<tr><th><label for="vg-sname"><?php esc_html_e( 'Name or company', 'voltas-theme' ); ?></label></th><td><input id="vg-sname" name="support_name" class="regular-text" value="<?php echo esc_attr( wp_get_current_user()->display_name ); ?>"></td></tr>
				<tr><th><label for="vg-semail"><?php esc_html_e( 'Email', 'voltas-theme' ); ?></label></th><td><input id="vg-semail" name="support_email" type="email" class="regular-text" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>"></td></tr>
				<tr><th><label for="vg-surl"><?php esc_html_e( 'Website', 'voltas-theme' ); ?></label></th><td><input id="vg-surl" name="support_url" type="url" class="regular-text"></td></tr>
			</table>

			<h2><?php esc_html_e( 'Contact details (shown in the top bar and footer)', 'voltas-theme' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="vg-phone"><?php esc_html_e( 'Phone', 'voltas-theme' ); ?></label></th><td><input id="vg-phone" name="phone" class="regular-text"></td></tr>
				<tr><th><label for="vg-email"><?php esc_html_e( 'Email', 'voltas-theme' ); ?></label></th><td><input id="vg-email" name="email" type="email" class="regular-text"></td></tr>
				<tr><th><label for="vg-a1"><?php esc_html_e( 'Address line 1', 'voltas-theme' ); ?></label></th><td><input id="vg-a1" name="address_line1" class="regular-text"></td></tr>
				<tr><th><label for="vg-a2"><?php esc_html_e( 'Address line 2', 'voltas-theme' ); ?></label></th><td><input id="vg-a2" name="address_line2" class="regular-text"></td></tr>
				<tr><th><label for="vg-city"><?php esc_html_e( 'Short location for the top bar', 'voltas-theme' ); ?></label></th><td><input id="vg-city" name="topbar_city" class="regular-text"></td></tr>
			</table>

			<p>
				<button class="button button-primary" name="mode" value="install"><?php esc_html_e( 'Create on this site', 'voltas-theme' ); ?></button>
				<button class="button" name="mode" value="zip"><?php esc_html_e( 'Download as zip', 'voltas-theme' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Back to the form with an error.
	 *
	 * @param string $message Error.
	 */
	private static function fail( $message ) {
		wp_safe_redirect( add_query_arg( 'volta_error', rawurlencode( $message ), Volta_Admin::url( 'child' ) ) );
		exit;
	}

	/**
	 * Form handler.
	 */
	public static function handle() {
		if ( ! current_user_can( 'install_themes' ) || ! volta_feature( 'child-generator' ) ) {
			wp_die( esc_html__( 'You are not allowed to add themes.', 'voltas-theme' ) );
		}
		check_admin_referer( 'volta_generate_child' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		$slug = $slug ? $slug : sanitize_title( $name );
		if ( '' === $name || '' === $slug ) {
			self::fail( __( 'Give the theme a name.', 'voltas-theme' ) );
		}
		if ( get_template() === $slug ) {
			self::fail( __( 'That folder name belongs to the parent theme.', 'voltas-theme' ) );
		}

		$colors = array();
		foreach ( self::palette_fields() as $key => $field ) {
			$value          = isset( $_POST['color'][ $key ] ) ? sanitize_hex_color( wp_unslash( $_POST['color'][ $key ] ) ) : '';
			$colors[ $key ] = strtoupper( $value ? $value : $field[1] );
		}

		$repo = isset( $_POST['repo'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['repo'] ) ) ) : '';
		if ( $repo && ! preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) ) {
			self::fail( __( 'The repository should look like owner/repo.', 'voltas-theme' ) );
		}

		$args = array(
			'name'          => $name,
			'slug'          => $slug,
			'description'   => isset( $_POST['description'] ) ? sanitize_text_field( wp_unslash( $_POST['description'] ) ) : '',
			'author'        => wp_get_current_user()->display_name,
			'repo'          => $repo,
			'header_layout' => isset( $_POST['header_layout'] ) && 'inline' === $_POST['header_layout'] ? 'inline' : 'centered',
			'heading_font'  => isset( $_POST['heading_font'] ) && 'serif' === $_POST['heading_font'] ? 'serif' : 'body',
			'builder_cleanup' => ! empty( $_POST['builder_cleanup'] ),
			'colors'        => $colors,
			'contact'       => array(),
		);
		foreach ( array( 'phone', 'address_line1', 'address_line2', 'topbar_city' ) as $key ) {
			$args['contact'][ $key ] = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		}
		$args['contact']['email'] = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$args['support']          = array(
			'support_name'  => isset( $_POST['support_name'] ) ? sanitize_text_field( wp_unslash( $_POST['support_name'] ) ) : '',
			'support_email' => isset( $_POST['support_email'] ) ? sanitize_email( wp_unslash( $_POST['support_email'] ) ) : '',
			'support_url'   => isset( $_POST['support_url'] ) ? esc_url_raw( wp_unslash( $_POST['support_url'] ) ) : '',
		);
		$mode                     = isset( $_POST['mode'] ) && 'zip' === $_POST['mode'] ? 'zip' : 'install';
		// phpcs:enable

		$files = self::build( $args );

		if ( 'zip' === $mode ) {
			self::send_zip( $slug, $files );
		}

		$dir = get_theme_root() . '/' . $slug;
		if ( file_exists( $dir ) ) {
			self::fail( __( 'A theme with that folder name already exists on this site.', 'voltas-theme' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( 'direct' !== get_filesystem_method( array(), get_theme_root() ) || ! wp_mkdir_p( $dir ) ) {
			self::fail( __( 'WordPress cannot write to the themes folder here. Use "Download as zip" and upload it instead.', 'voltas-theme' ) );
		}
		foreach ( $files as $path => $contents ) {
			wp_mkdir_p( dirname( $dir . '/' . $path ) );
			file_put_contents( $dir . '/' . $path, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		wp_clean_themes_cache();
		wp_safe_redirect( add_query_arg( 'volta_made', $slug, Volta_Admin::url( 'child' ) ) );
		exit;
	}

	/**
	 * Stream a zip of the files.
	 *
	 * @param string $slug  Folder name.
	 * @param array  $files Relative path => contents.
	 */
	private static function send_zip( $slug, $files ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			self::fail( __( 'This server cannot make zip files. Use "Create on this site" instead.', 'voltas-theme' ) );
		}
		$tmp = wp_tempnam( $slug . '.zip' );
		$zip = new ZipArchive();
		$zip->open( $tmp, ZipArchive::OVERWRITE );
		foreach ( $files as $path => $contents ) {
			$zip->addFromString( $slug . '/' . $path, $contents );
		}
		$zip->close();
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $slug . '.zip"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		wp_delete_file( $tmp );
		exit;
	}

	/**
	 * Escape a value for a single-quoted PHP string.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function php_str( $value ) {
		return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), (string) $value ) . "'";
	}

	/**
	 * Build the child theme's files.
	 *
	 * @param array $a Arguments.
	 * @return array<string,string> Relative path => contents.
	 */
	public static function build( $a ) {
		$parent  = get_template();
		$package = str_replace( ' ', '', ucwords( str_replace( '-', ' ', $a['slug'] ) ) );
		$header  = array();
		foreach ( array( 'name', 'description', 'author' ) as $key ) {
			$header[ $key ] = str_replace( array( '*/', "\n", "\r" ), '', (string) $a[ $key ] );
		}
		$update  = $a['repo'] ? 'https://github.com/' . $a['repo'] : 'false';

		$style = "/*\n"
			. 'Theme Name:        ' . $header['name'] . "\n"
			. 'Description:       ' . ( $header['description'] ? $header['description'] : 'Child theme of Volta\'s Theme.' ) . "\n"
			. 'Author:            ' . $header['author'] . "\n"
			. "Template:          {$parent}\n"
			. "Version:           1.0.0\n"
			. "Requires at least: 6.6\n"
			. "Requires PHP:      7.4\n"
			. "License:           GNU General Public License v2 or later\n"
			. "License URI:       https://www.gnu.org/licenses/gpl-2.0.html\n"
			. 'Text Domain:       ' . $a['slug'] . "\n"
			. "Update URI:        {$update}\n"
			. "*/\n\n"
			. "/*\n * Site-specific styles. Loads after Volta's Theme, so anything here wins.\n *\n"
			. " * Colours come from theme.json. Component tokens you can override:\n"
			. " *   --v-topbar-bg, --v-topbar-text, --v-header-bg, --v-header-text,\n"
			. " *   --v-menu-text, --v-menu-hover, --v-menu-transform, --v-menu-spacing,\n"
			. " *   --v-footer-bg, --v-footer-text, --v-footer-bottom-bg, --v-footer-bottom-text,\n"
			. " *   --v-logo-max, --v-radius, --v-gutter\n */\n"
			. ":root {\n\t/* --v-header-bg: var(--v-base); */\n}\n";

		$features = $a['builder_cleanup'] ? "\t\t\$features['builder-cleanup'] = true;\n" : "\t\t// \$features['builder-cleanup'] = true; // Moving a site off a page builder.\n";
		$contact  = '';
		foreach ( $a['contact'] as $key => $value ) {
			$contact .= "\t\t\t\t" . self::php_str( $key ) . ' => ' . self::php_str( $value ) . ",\n";
		}
		$support = '';
		foreach ( isset( $a['support'] ) ? (array) $a['support'] : array() as $key => $value ) {
			if ( '' !== (string) $value ) {
				$support .= "\t\t\$branding[" . self::php_str( $key ) . '] = ' . self::php_str( $value ) . ";\n";
			}
		}
		$functions = "<?php\n/**\n * " . $header['name'] . " — child theme of Volta's Theme.\n *\n"
			. " * Change behaviour with the parent's filters rather than copying its files.\n"
			. " * See the parent theme's README for every hook.\n *\n * @package {$package}\n */\n\n"
			. "defined( 'ABSPATH' ) || exit;\n\n"
			. "/**\n * Contact details for the top bar and footer. These are the defaults; the site owner\n * can change them in Appearance > Customize > Site details & layout.\n */\n"
			. "add_filter(\n\t'volta_business_defaults',\n\tfunction ( \$defaults ) {\n\t\treturn array_merge(\n\t\t\t\$defaults,\n\t\t\tarray(\n{$contact}\t\t\t)\n\t\t);\n\t}\n);\n\n"
			. "/**\n * Layout defaults.\n */\n"
			. "add_filter(\n\t'volta_layout_defaults',\n\tfunction ( \$defaults ) {\n\t\t\$defaults['header_layout'] = " . self::php_str( $a['header_layout'] ) . ";\n\t\treturn \$defaults;\n\t}\n);\n\n"
			. "/**\n * Branding: the log-in page, the Dashboard and who to ask for help. The site owner can\n * change these under Appearance > Volta's Theme > Branding.\n */\n"
			. "add_filter(\n\t'volta_branding_defaults',\n\tfunction ( \$branding ) {\n{$support}\t\t// \$branding['admin_footer'] = 'Website for {site}';\n\t\treturn \$branding;\n\t}\n);\n\n"
			. "/**\n * Framework features.\n */\n"
			. "add_filter(\n\t'volta_features',\n\tfunction ( \$features ) {\n{$features}\t\treturn \$features;\n\t}\n);\n";

		$palette = array();
		foreach ( self::palette_fields() as $key => $field ) {
			$palette[] = array(
				'slug'  => $key,
				'name'  => $field[0],
				'color' => $a['colors'][ $key ],
			);
		}
		$json = array(
			'$schema'  => 'https://schemas.wp.org/wp/6.6/theme.json',
			'version'  => 3,
			'settings' => array(
				'color' => array( 'palette' => $palette ),
			),
		);
		if ( 'serif' === $a['heading_font'] ) {
			$json['styles'] = array(
				'elements' => array(
					'heading' => array(
						'typography' => array( 'fontFamily' => 'var(--wp--preset--font-family--serif)' ),
					),
				),
			);
		}

		$readme = '# ' . $header['name'] . "\n\nChild theme of [Volta's Theme](https://github.com/voltarae/volta-theme).\n\n"
			. "| File | What it's for |\n|---|---|\n"
			. "| `theme.json` | Colour palette (keep the six slugs; change the colours) and any type or spacing overrides |\n"
			. "| `style.css` | Theme header and site-specific CSS (override `--v-*` tokens here) |\n"
			. "| `functions.php` | Contact details, layout defaults and feature switches |\n"
			. "| `template-parts/` | (optional) copy a file from the parent's `template-parts/` here to change it |\n"
			. "| `patterns/` | (optional) site-specific block patterns |\n\n"
			. ( $a['repo'] ? "Updates: publish a GitHub release on `{$a['repo']}` with a higher version tag. The release Action attaches `{$a['slug']}.zip`.\n" : "Updates: this theme never updates itself (`Update URI: false`). The parent theme updates from GitHub.\n" );

		$files = array(
			'style.css'     => $style,
			'functions.php' => $functions,
			'theme.json'    => wp_json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n",
			'README.md'     => $readme,
		);
		$shot = self::screenshot( $header['name'], $a['colors'] );
		if ( $shot ) {
			$files['screenshot.png'] = $shot;
		}
		if ( $a['repo'] ) {
			$workflow = VOLTA_THEME_DIR . '/inc/admin/release-workflow.yml';
			if ( is_readable( $workflow ) ) {
				$files['.github/workflows/release.yml'] = (string) file_get_contents( $workflow ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$files['.distignore']                   = ".git\n.github\n.distignore\n.gitignore\nbuild\nREADME.md\n";
			}
		}
		return $files;
	}

	/**
	 * A simple screenshot: the palette with the theme name.
	 *
	 * @param string $name   Theme name.
	 * @param array  $colors Palette.
	 * @return string PNG bytes, or '' without GD.
	 */
	private static function screenshot( $name, $colors ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return '';
		}
		$w   = 1200;
		$h   = 900;
		$img = imagecreatetruecolor( $w, $h );
		$c   = array();
		foreach ( $colors as $key => $hex ) {
			$rgb       = sscanf( $hex, '#%02x%02x%02x' );
			$c[ $key ] = imagecolorallocate( $img, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2] );
		}
		imagefilledrectangle( $img, 0, 0, $w, $h, $c['base'] );
		imagefilledrectangle( $img, 0, 0, $w, 60, $c['primary'] );
		imagefilledrectangle( $img, 0, 60, $w, 220, $c['surface'] );
		imagefilledrectangle( $img, 0, 220, $w, 560, $c['primary'] );
		imagefilledrectangle( $img, 0, 560, $w, 760, $c['base'] );
		imagefilledrectangle( $img, 0, 760, $w, 860, $c['accent'] );
		imagefilledrectangle( $img, 0, 860, $w, $h, $c['primary'] );
		foreach ( array( 'secondary', 'accent', 'surface' ) as $i => $key ) {
			imagefilledrectangle( $img, 120 + $i * 340, 600, 400 + $i * 340, 720, $c[ $key ] );
		}

		// Theme name, scaled up from GD's built-in font.
		$text  = substr( preg_replace( '/[^\x20-\x7E]/', '', $name ), 0, 36 );
		$font  = 5;
		$tw    = imagefontwidth( $font ) * strlen( $text );
		$th    = imagefontheight( $font );
		$small = imagecreatetruecolor( max( 1, $tw ), $th );
		imagefilledrectangle( $small, 0, 0, $tw, $th, imagecolorallocate( $small, 255, 0, 255 ) );
		imagecolortransparent( $small, imagecolorallocate( $small, 255, 0, 255 ) );
		$rgb = sscanf( $colors['surface'], '#%02x%02x%02x' );
		imagestring( $small, $font, 0, 0, $text, imagecolorallocate( $small, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2] ) );
		$scale = min( 5, (int) floor( 1000 / max( 1, $tw ) ) );
		imagecopyresized( $img, $small, (int) ( ( $w - $tw * $scale ) / 2 ), (int) ( 390 - $th * $scale / 2 ), 0, 0, $tw * $scale, $th * $scale, $tw, $th );
		imagedestroy( $small );

		ob_start();
		imagepng( $img );
		imagedestroy( $img );
		return (string) ob_get_clean();
	}
}
