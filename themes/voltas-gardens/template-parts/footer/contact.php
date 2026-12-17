<?php
/**
 * Footer: about, the main menu, links elsewhere and contact, under a blanket stitch.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

$vg_email = (string) volta_option( 'email' );
$vg_place = volta_address_one_line();
?>
<section class="vg-footer" aria-label="<?php esc_attr_e( 'Site footer', 'voltas-gardens' ); ?>">
	<div>
		<h2><?php bloginfo( 'name' ); ?></h2>
		<?php
		/* The tagline is a short motto, so the footer says plainly what Volta does. */
		$vg_about = (string) apply_filters( 'voltas_gardens_footer_about', __( 'Native plant talks, walks and garden design by Volta Rae', 'voltas-gardens' ) );
		if ( '' !== $vg_about ) :
			?>
			<p><?php echo esc_html( $vg_about ); ?><?php echo $vg_place ? ', ' . esc_html( $vg_place ) . '.' : ''; ?></p>
		<?php endif; ?>
	</div>
	<?php if ( has_nav_menu( 'primary-menu' ) ) : ?>
		<div>
			<h2><?php esc_html_e( 'Explore', 'voltas-gardens' ); ?></h2>
			<?php
			wp_nav_menu(
				array(
					'theme_location'       => 'primary-menu',
					'container'            => 'nav',
					'container_aria_label' => __( 'Footer', 'voltas-gardens' ),
					'depth'                => 1,
					'fallback_cb'          => false,
				)
			);
			?>
		</div>
	<?php endif; ?>
	<div>
		<h2><?php esc_html_e( 'Elsewhere', 'voltas-gardens' ); ?></h2>
		<ul>
			<?php foreach ( voltas_gardens_elsewhere_links() as $vg_link ) : ?>
				<li><a href="<?php echo esc_url( $vg_link[1] ); ?>"><?php echo esc_html( $vg_link[0] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<div>
		<h2><?php esc_html_e( 'Contact', 'voltas-gardens' ); ?></h2>
		<?php if ( is_email( $vg_email ) ) : ?>
			<p><a href="<?php echo esc_url( 'mailto:' . antispambot( $vg_email ) ); ?>"><?php echo esc_html( antispambot( $vg_email ) ); ?></a></p>
		<?php endif; ?>
		<p><a href="<?php echo esc_url( apply_filters( 'voltas_gardens_pay_url', 'https://voltarae.com/pay/' ) ); ?>"><?php esc_html_e( 'Pay an invoice', 'voltas-gardens' ); ?></a></p>
		<?php do_action( 'volta_footer_contact_end' ); ?>
	</div>
</section>
