<?php
/**
 * Dashboard > Editing your site: a plain-words guide for the people who run the site day to day.
 *
 * Shown to anyone who can edit posts. A child theme can add its own notes with the
 * volta_help_sections filter, or switch the page off with the "client-guide" feature.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Client guide screen and dashboard card.
 */
final class Volta_Help {

	const SLUG = 'volta-editing-guide';

	/**
	 * Hook in.
	 */
	public static function init() {
		if ( ! volta_feature( 'client-guide' ) ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard_card' ) );
		add_action(
			'admin_enqueue_scripts',
			function ( $hook ) {
				if ( 'dashboard_page_' . self::SLUG === $hook ) {
					wp_enqueue_style( 'volta-admin', VOLTA_THEME_URI . '/assets/css/admin.css', array(), VOLTA_THEME_VERSION );
				}
			}
		);
	}

	/**
	 * Dashboard > Editing your site.
	 */
	public static function menu() {
		add_dashboard_page(
			__( 'Editing your site', 'voltas-theme' ),
			__( 'Editing your site', 'voltas-theme' ),
			'edit_posts',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * A small card on the Dashboard that points to the guide.
	 */
	public static function dashboard_card() {
		wp_add_dashboard_widget(
			'volta_help',
			__( 'Editing your site', 'voltas-theme' ),
			function () {
				echo '<p>' . esc_html__( 'How to change text and photos, add a page, use the slider, gallery and sections, and keep the site accessible.', 'voltas-theme' ) . '</p>';
				printf( '<p><a class="button button-primary" href="%s">%s</a></p>', esc_url( admin_url( 'index.php?page=' . self::SLUG ) ), esc_html__( 'Open the guide', 'voltas-theme' ) );
			}
		);
	}

	/**
	 * Guide sections: [ heading, [ item, item, ... ] ].
	 *
	 * @return array<int,array{0:string,1:string[]}>
	 */
	public static function sections() {
		$sections = array(
			array(
				__( 'Change text or a photo', 'voltas-theme' ),
				array(
					__( 'Go to Pages, hover over the page and choose Edit. Click the text and type; click a photo and choose Replace.', 'voltas-theme' ),
					__( 'Press Save (top right). Your changes are live straight away. Revisions in the right-hand panel lets you go back to an earlier version.', 'voltas-theme' ),
				),
			),
			array(
				__( 'Add a new page', 'voltas-theme' ),
				array(
					__( 'Pages > Add New. Press the + button (top left), open Patterns > Site sections, and pick ready-made sections: hero, services, testimonials, FAQ, pricing, gallery and more.', 'voltas-theme' ),
					__( 'To put it in the menu: Appearance > Menus, tick the page and press Add to Menu, then Save Menu.', 'voltas-theme' ),
				),
			),
			array(
				__( 'Sections, columns and phones', 'voltas-theme' ),
				array(
					__( 'Select a Group and open Styles in the right-hand panel: Section light, dark or brand colour gives it the site\'s colours and spacing in one click.', 'voltas-theme' ),
					__( 'The Responsive panel can hide a block on phones, tablets or desktops, and choose when columns go under each other. Use Preview (top right) > Mobile to check.', 'voltas-theme' ),
				),
			),
			array(
				__( 'Slider, gallery and FAQ', 'voltas-theme' ),
				array(
					__( 'Slider: give it a name for screen readers in its settings (for example "Client testimonials"). Each slide can hold anything: a photo, a cover with text, a quote.', 'voltas-theme' ),
					__( 'Gallery: turn on "Enlarge images on click" in its Lightbox panel. Visitors can then open each photo full size and move through them with the arrow keys.', 'voltas-theme' ),
					__( 'FAQ: use the Details block, one per question. It opens and closes for everyone, keyboard and screen reader users included.', 'voltas-theme' ),
				),
			),
			array(
				__( 'Keep it accessible', 'voltas-theme' ),
				array(
					__( 'Every photo that tells something needs Alternative text: one sentence saying what it shows. Purely decorative photos can have it left empty.', 'voltas-theme' ),
					__( 'Use headings in order (Heading 2 for sections, Heading 3 inside them), not bold text, so people can jump around the page.', 'voltas-theme' ),
					__( 'Link text should say where it goes ("See our services"), not "click here". Videos need captions.', 'voltas-theme' ),
					__( 'Use the site\'s colours from the palette; they were chosen to be readable together.', 'voltas-theme' ),
				),
			),
			array(
				__( 'Contact details and footer', 'voltas-theme' ),
				array(
					__( 'Appearance > Customize > Site details & layout holds the phone, email, address and footer options shown on every page.', 'voltas-theme' ),
				),
			),
			array(
				__( 'Updates and backups', 'voltas-theme' ),
				array(
					__( 'Your web designer looks after theme updates, which back the site up first. If something looks wrong after a change, get in touch rather than undoing things by hand.', 'voltas-theme' ),
				),
			),
		);
		return (array) apply_filters( 'volta_help_sections', $sections );
	}

	/**
	 * Render the guide.
	 */
	public static function render() {
		?>
		<div class="wrap volta-admin volta-help">
			<h1><?php esc_html_e( 'Editing your site', 'voltas-theme' ); ?></h1>
			<div class="volta-card">
				<?php foreach ( self::sections() as $section ) : ?>
					<h2><?php echo esc_html( $section[0] ); ?></h2>
					<ul>
						<?php foreach ( (array) $section[1] as $item ) : ?>
							<li><?php echo esc_html( $item ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>
				<p class="volta-credit-line">
					<?php
					printf(
						/* translators: %s: Volta Rae, linked to voltarae.com. */
						esc_html__( 'Need a hand, a new page or a new feature? This site is built on Volta\'s Theme by %s.', 'voltas-theme' ),
						'<a href="https://voltarae.com/" target="_blank" rel="noopener">Volta Rae<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'voltas-theme' ) . '</span></a>'
					);
					?>
				</p>
			</div>
		</div>
		<?php
	}
}
