<?php
/**
 * Appearance > Volta's Gardens: one button adds the starter pages, the main menu and the
 * home page setting. It never changes or removes a page that is already there.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

/**
 * The starter pages: slug, title, pattern, search description, menu label.
 *
 * @return array<int,array{0:string,1:string,2:string,3:string,4:string}>
 */
function voltas_gardens_starter_pages() {
	return array(
		array( 'home', __( 'Home', 'voltas-gardens' ), 'page-home', __( 'Volta Rae gives native plant talks and guided walks in Southern California and plans native gardens from Wrightwood in the San Gabriel Mountains.', 'voltas-gardens' ), '' ),
		array( 'talks', __( 'Talks & tours', 'voltas-gardens' ), 'page-talks', __( 'Native plant talks, guided walks and hands-on workshops for garden clubs, libraries, schools and businesses in Southern California, from Wrightwood naturalist Volta Rae.', 'voltas-gardens' ), __( 'Talks & tours', 'voltas-gardens' ) ),
		array( 'garden-design', __( 'Garden design', 'voltas-gardens' ), 'page-garden-design', __( 'Native garden consults and planting plans for homes in the San Gabriel Mountains and valleys: fire-safe, pollinator-friendly gardens planned by a Certified California Native Plant Landscaper.', 'voltas-gardens' ), __( 'Garden design', 'voltas-gardens' ) ),
		array( 'plants', __( 'Plants & products', 'voltas-gardens' ), 'page-plants', __( 'Native plant card decks, plants grown in Wrightwood and garden goods from Flannel Bush Gardens.', 'voltas-gardens' ), __( 'Plants & products', 'voltas-gardens' ) ),
		array( 'about', __( 'About Volta', 'voltas-gardens' ), 'page-about', __( 'Volta Rae is a Certified California Native Plant Landscaper, botanical illustrator and native plant speaker who has lived in Wrightwood since 1989.', 'voltas-gardens' ), __( 'About', 'voltas-gardens' ) ),
		array( 'book', __( 'Book a talk or plan a garden', 'voltas-gardens' ), 'page-book', __( 'Ask Volta Rae about a native plant talk, a guided walk or a garden design consult.', 'voltas-gardens' ), __( 'Book', 'voltas-gardens' ) ),
	);
}

/**
 * Add the menu item.
 */
function voltas_gardens_admin_menu() {
	add_theme_page(
		__( "Volta's Gardens", 'voltas-gardens' ),
		__( "Volta's Gardens", 'voltas-gardens' ),
		'edit_theme_options',
		'voltas-gardens',
		'voltas_gardens_admin_screen'
	);
}
add_action( 'admin_menu', 'voltas_gardens_admin_menu' );

/**
 * Create the pages that are missing. Safe to run more than once.
 *
 * @return array{created:string[],kept:string[]} Page titles.
 */
function voltas_gardens_add_starter_pages() {
	$done     = array(
		'created' => array(),
		'kept'    => array(),
	);
	$registry = WP_Block_Patterns_Registry::get_instance();
	$ids      = array();

	// The words under the site name. Only filled in when the site has none of its own yet.
	$tagline = (string) get_option( 'blogdescription' );
	if ( '' === trim( $tagline ) || 'Just another WordPress site' === $tagline ) {
		update_option( 'blogdescription', __( 'grow with what lives here', 'voltas-gardens' ) );
	}

	foreach ( voltas_gardens_starter_pages() as $p ) {
		$existing = get_page_by_path( $p[0], OBJECT, 'page' );
		if ( $existing ) {
			$ids[ $p[0] ]    = (int) $existing->ID;
			$done['kept'][] = get_the_title( $existing );
			continue;
		}
		$pattern = $registry->get_registered( 'voltas-gardens/' . $p[2] );
		$id      = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $p[0],
				'post_title'   => $p[1],
				'post_excerpt' => $p[3],
				'post_content' => $pattern ? $pattern['content'] : '',
				'page_template' => 'page-templates/full-width.php',
				'comment_status' => 'closed',
				'ping_status'  => 'closed',
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			$ids[ $p[0] ]       = (int) $id;
			$done['created'][] = $p[1];
		}
	}

	// The home page shows the Home page, not the latest posts.
	if ( ! empty( $ids['home'] ) && 'page' !== get_option( 'show_on_front' ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}

	// A main menu, only when none is set yet.
	$locations = get_nav_menu_locations();
	if ( empty( $locations['primary-menu'] ) ) {
		$menu_id = wp_create_nav_menu( __( 'Main menu', 'voltas-gardens' ) );
		if ( ! is_wp_error( $menu_id ) ) {
			foreach ( voltas_gardens_starter_pages() as $p ) {
				if ( '' === $p[4] || empty( $ids[ $p[0] ] ) ) {
					continue;
				}
				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-title'     => $p[4],
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $ids[ $p[0] ],
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
					)
				);
			}
			$locations['primary-menu'] = $menu_id;
			set_theme_mod( 'nav_menu_locations', $locations );
		}
	}
	return $done;
}

/**
 * The screen.
 */
function voltas_gardens_admin_screen() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$result = null;
	if ( isset( $_POST['vg_add_pages'] ) && check_admin_referer( 'vg_add_pages' ) ) {
		$result = voltas_gardens_add_starter_pages();
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( "Volta's Gardens", 'voltas-gardens' ); ?></h1>
		<?php if ( $result ) : ?>
			<div class="notice notice-success"><p>
				<?php
				if ( $result['created'] ) {
					/* translators: %s: list of page titles. */
					printf( esc_html__( 'Added: %s.', 'voltas-gardens' ), esc_html( implode( ', ', $result['created'] ) ) );
				}
				if ( $result['kept'] ) {
					echo ' ';
					/* translators: %s: list of page titles. */
					printf( esc_html__( 'Already there, left as they were: %s.', 'voltas-gardens' ), esc_html( implode( ', ', $result['kept'] ) ) );
				}
				?>
			</p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Add the starter pages: Home, Talks & tours, Garden design, Plants & products, About Volta and Book. Each one is a normal page you can change in the editor. Pages that already exist are left alone.', 'voltas-gardens' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'vg_add_pages' ); ?>
			<p><button class="button button-primary" name="vg_add_pages" value="1"><?php esc_html_e( 'Add the starter pages', 'voltas-gardens' ); ?></button></p>
		</form>
		<h2><?php esc_html_e( 'Two more things to set', 'voltas-gardens' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Email sign-up: paste your Kit form address in Appearance > Customize > Email sign-up.', 'voltas-gardens' ); ?></li>
			<li><?php esc_html_e( 'Booking form: turn on the Form Keeper plugin. Requests arrive under Form entries and by email.', 'voltas-gardens' ); ?></li>
		</ol>
	</div>
	<?php
}
