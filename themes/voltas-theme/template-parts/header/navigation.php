<?php
/**
 * Main menu with a mobile toggle (assets/js/navigation.js).
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

if ( ! has_nav_menu( 'primary-menu' ) ) {
	return;
}
?>
<nav id="site-navigation" class="v-nav" aria-label="<?php esc_attr_e( 'Main', 'voltas-theme' ); ?>">
	<button class="v-nav__toggle" type="button" aria-controls="v-primary-menu" aria-expanded="false">
		<span class="v-nav__toggle-bars" aria-hidden="true"></span>
		<?php esc_html_e( 'Menu', 'voltas-theme' ); ?>
	</button>
	<?php
	wp_nav_menu(
		array(
			'theme_location' => 'primary-menu',
			'menu_id'        => 'v-primary-menu',
			'menu_class'     => 'v-menu',
			'container'      => false,
			'depth'          => 2,
			'fallback_cb'    => false,
		)
	);
	?>
</nav>
