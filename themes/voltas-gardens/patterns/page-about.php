<?php
/**
 * Title: Page: About
 * Slug: voltas-gardens/page-about
 * Categories: voltas-gardens
 * Viewport Width: 1280
 * Description: About Volta, a spot for a talk photo, and spots for quotes from past hosts.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

$vg_bio  = vg_p( esc_html__( "I've lived in Wrightwood, up in the San Gabriel Mountains, since 1989. I know its plant communities, its pollinators and the stories people have told about these plants for a very long time.", 'voltas-gardens' ) );
$vg_bio .= vg_p( esc_html__( "I'm a Certified California Native Plant Landscaper (CCNPL), a botanical illustrator, and the owner of Flannel Bush Gardens, a native plant nursery I started in 2023. I studied plant science and landscape design at Mt. SAC.", 'voltas-gardens' ) );
$vg_bio .= vg_p( esc_html__( "I'm also a film student, and I make short films about native plants, gardens and the people protecting wild places.", 'voltas-gardens' ) );
$vg_bio .= vg_buttons(
	array(
		array( __( 'Book a talk', 'voltas-gardens' ), home_url( '/book/' ), '' ),
		array( __( 'Follow on Instagram', 'voltas-gardens' ), 'https://www.instagram.com/voltaraelovasco/', 'quiet' ),
	)
);
$vg_photo = vg_image( voltas_gardens_asset( 'images/photo-spot.svg' ), __( 'Volta Rae giving a native plant talk', 'voltas-gardens' ), 'vg-photo' );

echo vg_page_top( __( 'about', 'voltas-gardens' ), __( 'About Volta Rae', 'voltas-gardens' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_columns( array( array( $vg_bio, '' ), array( $vg_photo, '' ) ), 'vg-split' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_part_host_quotes(); // phpcs:ignore WordPress.Security.EscapeOutput
