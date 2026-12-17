<?php
/**
 * Title: Page: Home
 * Slug: voltas-gardens/page-home
 * Categories: voltas-gardens
 * Viewport Width: 1280
 * Description: The home page: welcome, the three sections, the arcade row, a hello and the email sign-up.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

$vg_intro  = vg_p( esc_html__( 'Native plant talks, walks and garden design by Volta Rae', 'voltas-gardens' ), 'vg-tag' );
$vg_intro .= vg_h( esc_html__( 'Native plant talks, walks and gardens from the San Gabriel Mountains', 'voltas-gardens' ), 1 );
$vg_intro .= vg_p( esc_html__( "I'm Volta Rae, a Certified California Native Plant Landscaper and botanical illustrator in Wrightwood. I give talks and guided walks about the plants that live here, and I help people plan gardens full of them.", 'voltas-gardens' ) );
$vg_intro .= vg_buttons(
	array(
		array( __( 'Book a talk', 'voltas-gardens' ), home_url( '/book/' ), '' ),
		array( __( 'Plan a garden', 'voltas-gardens' ), home_url( '/garden-design/' ), 'gold' ),
	)
);
$vg_scene = vg_image( voltas_gardens_asset( 'images/wrightwood-scene.svg' ), __( 'Sewn picture of the San Gabriel Mountains with wildflowers in front', 'voltas-gardens' ), 'vg-scene' );

$vg_hello  = vg_h( esc_html__( "Hi, I'm Volta", 'voltas-gardens' ) );
$vg_hello .= vg_p( esc_html__( "I've lived in Wrightwood since 1989, and the San Gabriel Mountains are my classroom. I trained as a Certified California Native Plant Landscaper and run Flannel Bush Gardens, my native plant nursery.", 'voltas-gardens' ) );
$vg_hello .= vg_p( esc_html__( 'My talks mix plant stories, my own illustrations and hands-on plant cards, so a library crowd and a garden club both leave ready to plant.', 'voltas-gardens' ) );
$vg_hello .= vg_buttons( array( array( __( 'More about me', 'voltas-gardens' ), home_url( '/about/' ), 'quiet' ) ) );

echo vg_section( vg_columns( array( array( $vg_intro, '' ), array( $vg_scene, '' ) ), 'vg-hero', true ), 'vg-hero-section' ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_part_section_cards(); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_part_arcade(); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_columns( array( array( $vg_hello, '' ), array( vg_part_signup_card(), '' ) ), 'vg-split' ), 'vg-hello' ); // phpcs:ignore WordPress.Security.EscapeOutput
