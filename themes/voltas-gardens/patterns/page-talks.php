<?php
/**
 * Title: Page: Talks & tours
 * Slug: voltas-gardens/page-talks
 * Categories: voltas-gardens
 * Viewport Width: 1280
 * Description: Talks, walks and workshops, the fees, and a button to ask about a date.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

$vg_talks = array(
	array( __( 'Fire-safe native gardens', 'voltas-gardens' ), __( 'Which native plants help a yard through fire season, how to space them, and how to keep a garden green without a big water bill.', 'voltas-gardens' ), __( 'For HOAs, fire safe councils and homeowners', 'voltas-gardens' ) ),
	array( __( 'Plants of the San Gabriel Mountains', 'voltas-gardens' ), __( 'The plants of our mountains and canyons, the pollinators that need them, and the stories people have told about them.', 'voltas-gardens' ), __( 'For libraries, clubs and schools', 'voltas-gardens' ) ),
	array( __( 'Planting for pollinators', 'voltas-gardens' ), __( 'How to bring native bees, butterflies and hummingbirds home, with a plant list for your area.', 'voltas-gardens' ), __( 'For garden clubs, schools and businesses', 'voltas-gardens' ) ),
	array( __( 'Guided walks in Wrightwood', 'voltas-gardens' ), __( 'Easy walks to meet wildflowers and shrubs where they grow, in spring and summer.', 'voltas-gardens' ), __( 'For small groups and families', 'voltas-gardens' ) ),
	array( __( 'Hands-on workshops', 'voltas-gardens' ), __( 'Make a plant card, start seeds or sketch a native plant, with all the supplies.', 'voltas-gardens' ), __( 'For classrooms, teams and events', 'voltas-gardens' ) ),
);
$vg_cards = array();
foreach ( $vg_talks as $vg_t ) {
	$vg_cards[] = vg_h( esc_html( $vg_t[0] ), 3 ) . vg_p( esc_html( $vg_t[1] ) ) . vg_p( esc_html( $vg_t[2] ), 'vg-who' );
}
$vg_fees = array(
	esc_html__( 'Garden clubs and community groups', 'voltas-gardens' ) . ' <strong>' . esc_html__( 'from $150', 'voltas-gardens' ) . '</strong>',
	esc_html__( 'Libraries and schools', 'voltas-gardens' ) . ' <strong>' . esc_html__( 'from $250', 'voltas-gardens' ) . '</strong>',
	esc_html__( 'Botanic gardens, water districts, HOAs', 'voltas-gardens' ) . ' <strong>' . esc_html__( 'from $400', 'voltas-gardens' ) . '</strong>',
	esc_html__( 'Businesses, conferences and keynotes', 'voltas-gardens' ) . ' <strong>' . esc_html__( 'from $1,000', 'voltas-gardens' ) . '</strong>',
	esc_html__( 'Workshops and walks', 'voltas-gardens' ) . ' <strong>' . esc_html__( '$45–$75 a person', 'voltas-gardens' ) . '</strong>',
);
$vg_fee_card = vg_group( vg_h( esc_html__( 'Fees', 'voltas-gardens' ) ) . vg_list( $vg_fees, false, 'vg-fees' ) . vg_p( esc_html__( 'Ask about school and nonprofit rates.', 'voltas-gardens' ), 'vg-hint' ), array( 'className' => 'is-style-card', 'layout' => array( 'type' => 'default' ) ) );
$vg_ask      = vg_group( vg_h( esc_html__( 'Ask about a date', 'voltas-gardens' ) ) . vg_p( esc_html__( 'Tell me about your group, the date you have in mind and where you meet.', 'voltas-gardens' ), 'vg-hint' ) . vg_buttons( array( array( __( 'Book a talk', 'voltas-gardens' ), home_url( '/book/' ), '' ) ) ), array( 'className' => 'is-style-card', 'layout' => array( 'type' => 'default' ) ) );

echo vg_page_top( __( 'talks & tours', 'voltas-gardens' ), __( 'Native plant talks and guided walks in Southern California', 'voltas-gardens' ), esc_html__( 'Lively, picture-rich talks about the plants of the San Gabriel Mountains and the valleys below, for any group that wants to grow with what lives here. Every talk ends with a table of plant cards and plants.', 'voltas-gardens' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_card_grid( $vg_cards, 'vg-offer' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_columns( array( array( $vg_fee_card, '' ), array( $vg_ask, '' ) ), 'vg-split' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
