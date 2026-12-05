<?php
/**
 * Site header.
 *
 * Built from template parts so a child theme can replace one piece (for example
 * template-parts/header/branding.php) without copying the whole header.
 *
 * Hooks: volta_before_header, volta_header_inner_start, volta_header_inner_end, volta_after_header.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

$volta_header_class = 'v-header v-header--' . sanitize_html_class( (string) volta_option( 'header_layout' ), 'centered' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'voltas-theme' ); ?></a>

<?php
do_action( 'volta_before_header' );

if ( volta_feature( 'topbar' ) ) {
	get_template_part( 'template-parts/header/topbar' );
}
?>

<header class="<?php echo esc_attr( $volta_header_class ); ?>">
	<div class="v-header__inner">
		<?php
		do_action( 'volta_header_inner_start' );
		get_template_part( 'template-parts/header/branding' );
		get_template_part( 'template-parts/header/navigation' );
		do_action( 'volta_header_inner_end' );
		?>
	</div>
</header>
<?php
do_action( 'volta_after_header' );
