<?php
/**
 * Footer contact section with optional map.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

$volta_phone      = (string) volta_option( 'phone' );
$volta_email      = (string) volta_option( 'email' );
$volta_line1      = (string) volta_option( 'address_line1' );
$volta_line2      = (string) volta_option( 'address_line2' );
$volta_heading    = (string) volta_option( 'footer_heading' );
$volta_address    = volta_address_one_line();
$volta_show_map   = volta_option( 'show_map' ) && '' !== $volta_address;
$volta_directions = volta_directions_url();

if ( ! $volta_phone && ! $volta_email && ! $volta_address && ! has_action( 'volta_footer_contact_end' ) ) {
	return;
}
?>
<section class="v-footer-contact" aria-labelledby="v-footer-heading">
	<div class="v-footer-contact__inner<?php echo $volta_show_map ? ' has-map' : ''; ?>">
		<div>
			<h2 id="v-footer-heading"><?php echo esc_html( $volta_heading ); ?></h2>
			<ul class="v-contact-list">
				<?php if ( $volta_phone ) : ?>
					<li><?php volta_icon( 'phone' ); ?><a href="<?php echo esc_url( volta_tel_url( $volta_phone ) ); ?>"><?php echo esc_html( $volta_phone ); ?></a></li>
				<?php endif; ?>
				<?php if ( $volta_email && is_email( $volta_email ) ) : ?>
					<li><?php volta_icon( 'mail' ); ?><a href="<?php echo esc_url( 'mailto:' . antispambot( $volta_email ) ); ?>"><?php echo esc_html( antispambot( $volta_email ) ); ?></a></li>
				<?php endif; ?>
				<?php if ( $volta_address ) : ?>
					<li><?php volta_icon( 'pin' ); ?>
						<span>
							<?php echo esc_html( $volta_line1 ); ?>
							<?php if ( $volta_line2 ) : ?>
								<br><?php echo esc_html( $volta_line2 ); ?>
							<?php endif; ?>
							<?php if ( $volta_directions ) : ?>
								<br><a href="<?php echo esc_url( $volta_directions ); ?>" rel="noopener noreferrer" target="_blank"><?php esc_html_e( 'Get directions', 'voltas-theme' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'voltas-theme' ); ?></span></a>
							<?php endif; ?>
						</span>
					</li>
				<?php endif; ?>
			</ul>
			<?php do_action( 'volta_footer_contact_end' ); ?>
		</div>
		<?php if ( $volta_show_map ) : ?>
			<div class="v-map">
				<iframe
					title="<?php esc_attr_e( 'Map to our office', 'voltas-theme' ); ?>"
					src="<?php echo esc_url( 'https://www.google.com/maps?output=embed&q=' . rawurlencode( $volta_address ) ); ?>"
					loading="lazy"
					referrerpolicy="no-referrer-when-downgrade"
					height="360"></iframe>
			</div>
		<?php endif; ?>
	</div>
</section>
