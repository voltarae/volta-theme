<?php
/**
 * Copyright line and footer menu.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="v-footer-bottom">
	<div class="v-footer-bottom__inner">
		<p style="margin:0">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( volta_copyright_name() ); ?></a></p>
		<?php
		volta_credit();
		if ( has_nav_menu( 'footer-menu' ) ) {
			wp_nav_menu(
				array(
					'theme_location'       => 'footer-menu',
					'menu_class'           => 'v-footer-menu',
					'container'            => 'nav',
					'container_class'      => 'v-footer-nav',
					'container_aria_label' => __( 'Footer', 'voltas-theme' ),
					'depth'                => 1,
					'fallback_cb'          => false,
				)
			);
		}
		?>
	</div>
</div>
