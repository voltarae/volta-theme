<?php
/**
 * Contact bar above the header.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

$volta_phone = (string) volta_option( 'phone' );
$volta_email = (string) volta_option( 'email' );
$volta_city  = (string) volta_option( 'topbar_city' );

if ( ! volta_option( 'show_topbar' ) || ! ( $volta_phone || $volta_email || $volta_city ) ) {
	return;
}
?>
<aside class="v-topbar" aria-label="<?php esc_attr_e( 'Contact details', 'voltas-theme' ); ?>">
	<div class="v-topbar__inner">
		<?php if ( $volta_email && is_email( $volta_email ) ) : ?>
			<a href="<?php echo esc_url( 'mailto:' . antispambot( $volta_email ) ); ?>"><?php volta_icon( 'mail' ); ?><?php echo esc_html( antispambot( $volta_email ) ); ?></a>
		<?php endif; ?>
		<?php if ( $volta_phone ) : ?>
			<a href="<?php echo esc_url( volta_tel_url( $volta_phone ) ); ?>"><?php volta_icon( 'phone' ); ?><?php echo esc_html( $volta_phone ); ?></a>
		<?php endif; ?>
		<?php if ( $volta_city ) : ?>
			<span><?php volta_icon( 'pin' ); ?><?php echo esc_html( $volta_city ); ?></span>
		<?php endif; ?>
		<?php do_action( 'volta_topbar_end' ); ?>
	</div>
</aside>
