<?php
/**
 * Title: Page: Plants & products
 * Slug: voltas-gardens/page-plants
 * Categories: voltas-gardens
 * Viewport Width: 1280
 * Description: Card decks, plants, tools and shirts, each linking to the Flannel Bush Gardens shop.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

$vg_shop  = 'https://flannelbushgardens.com/';
$vg_items = array(
	array( __( 'Native plant card decks', 'voltas-gardens' ), __( 'Illustrated decks of plants that grow near you.', 'voltas-gardens' ), __( 'Shop card decks', 'voltas-gardens' ), $vg_shop, '' ),
	array( __( 'Native plants', 'voltas-gardens' ), __( 'Plants grown in Wrightwood for mountain and valley gardens.', 'voltas-gardens' ), __( 'Shop plants', 'voltas-gardens' ), $vg_shop, 'quiet' ),
	array( __( 'Garden tools', 'voltas-gardens' ), __( 'Garden tools for planting and caring for native gardens.', 'voltas-gardens' ), __( 'See tools', 'voltas-gardens' ), $vg_shop, 'quiet' ),
	array( __( 'Shirts and aprons', 'voltas-gardens' ), __( 'Shirts and garden aprons. Coming soon.', 'voltas-gardens' ), __( 'Get notified', 'voltas-gardens' ), home_url( '/#plant-notes' ), 'quiet' ),
);
$vg_cards = array();
foreach ( $vg_items as $vg_i ) {
	$vg_cards[] = vg_h( esc_html( $vg_i[0] ), 3 ) . vg_p( esc_html( $vg_i[1] ) ) . vg_buttons( array( array( $vg_i[2], $vg_i[3], $vg_i[4] ) ) );
}
echo vg_page_top( __( 'plants & products', 'voltas-gardens' ), __( 'Native plant cards, plants and garden goods', 'voltas-gardens' ), esc_html__( "Everything is sold through Flannel Bush Gardens, my native plant nursery in Wrightwood, so there's one shop and one checkout.", 'voltas-gardens' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_card_grid( $vg_cards, 'vg-offer' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
