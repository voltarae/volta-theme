<?php
/**
 * Title: Page: Garden design
 * Slug: voltas-gardens/page-garden-design
 * Categories: voltas-gardens
 * Viewport Width: 1280
 * Description: Consults and planting plans, how it works, the design-only note, fees and a button to start.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

$vg_offers = array(
	array( __( 'Garden consult', 'voltas-gardens' ), __( 'I visit your yard, or we talk by video. You get a plant list made for your place and answers to your questions.', 'voltas-gardens' ) ),
	array( __( 'Home planting plan', 'voltas-gardens' ), __( 'A drawn plan that shows which plants go where in your yard, with care notes for each one.', 'voltas-gardens' ) ),
	array( __( 'Concept design', 'voltas-gardens' ), __( 'The look and layout of a new native garden: beds, paths and planting areas, ready to plant or to hand to an installer.', 'voltas-gardens' ) ),
);
$vg_cards = array();
foreach ( $vg_offers as $vg_o ) {
	$vg_cards[] = vg_h( esc_html( $vg_o[0] ), 3 ) . vg_p( esc_html( $vg_o[1] ) );
}
$vg_steps = array(
	'<strong>' . esc_html__( 'Tell me about your yard', 'voltas-gardens' ) . '</strong><br>' . esc_html__( 'Where it is, how much sun it gets and what you hope for.', 'voltas-gardens' ),
	'<strong>' . esc_html__( 'Meet in your garden', 'voltas-gardens' ) . '</strong><br>' . esc_html__( 'On site or by video, about 90 minutes.', 'voltas-gardens' ),
	'<strong>' . esc_html__( 'Get your plan', 'voltas-gardens' ) . '</strong><br>' . esc_html__( 'A plant list or drawn plan you can plant from.', 'voltas-gardens' ),
);
$vg_fees = array(
	esc_html__( 'Video consult', 'voltas-gardens' ) . ' <strong>' . esc_html__( 'from $95', 'voltas-gardens' ) . '</strong>',
	esc_html__( 'On-site consult, 90 minutes', 'voltas-gardens' ) . ' <strong>' . esc_html__( '$175 plus travel', 'voltas-gardens' ) . '</strong>',
	esc_html__( 'Home planting plan', 'voltas-gardens' ) . ' <strong>' . esc_html__( '$450–$1,200 by size', 'voltas-gardens' ) . '</strong>',
);
$vg_note     = vg_group( vg_p( esc_html__( "I design and advise; I don't install. When you're ready to plant, I can refer you to a licensed landscape contractor, or you can plant it yourself with my plan.", 'voltas-gardens' ) ), array( 'className' => 'is-style-label vg-note', 'layout' => array( 'type' => 'default' ) ) );
$vg_fee_card = vg_group( vg_h( esc_html__( 'Fees', 'voltas-gardens' ) ) . vg_list( $vg_fees, false, 'vg-fees' ), array( 'className' => 'is-style-card', 'layout' => array( 'type' => 'default' ) ) );
$vg_start    = vg_group( vg_h( esc_html__( 'Start with a consult', 'voltas-gardens' ) ) . vg_p( esc_html__( 'Send a few words about your yard and where it is.', 'voltas-gardens' ), 'vg-hint' ) . vg_buttons( array( array( __( 'Request a consult', 'voltas-gardens' ), home_url( '/book/' ), '' ) ) ), array( 'className' => 'is-style-card', 'layout' => array( 'type' => 'default' ) ) );

echo vg_page_top( __( 'garden design', 'voltas-gardens' ), __( 'Native garden design and planting plans', 'voltas-gardens' ), esc_html__( 'I help you choose plants that belong where you live, then show you where each one goes. Gardens planned for mountain winters, valley heat, fire safety and pollinators.', 'voltas-gardens' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_card_grid( $vg_cards, 'vg-offer' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_h( esc_html__( 'How it works', 'voltas-gardens' ) ) . vg_list( $vg_steps, true, 'vg-steps' ) . $vg_note ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_columns( array( array( $vg_fee_card, '' ), array( $vg_start, '' ) ), 'vg-split' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
