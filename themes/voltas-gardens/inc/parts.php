<?php
/**
 * Sections used by more than one pattern.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

/**
 * The three sewn cards: talks, garden design, plants and products.
 *
 * @return string Block markup.
 */
function vg_part_section_cards() {
	$cards = array(
		array( 'talks', 'campfire', __( 'Talks & tours', 'voltas-gardens' ), __( 'Native plant talks, hands-on workshops and guided walks.', 'voltas-gardens' ), array( __( 'Garden clubs, libraries and schools', 'voltas-gardens' ), __( 'Botanic gardens and water districts', 'voltas-gardens' ), __( 'Wrightwood wildflower walks', 'voltas-gardens' ) ), __( 'See talks', 'voltas-gardens' ), '/talks/' ),
		array( 'design', 'heritage', __( 'Garden design', 'voltas-gardens' ), __( 'Consults and planting plans for native gardens.', 'voltas-gardens' ), array( __( 'On-site or video consults', 'voltas-gardens' ), __( 'Home planting plans', 'voltas-gardens' ), __( 'Fire-safe and pollinator gardens', 'voltas-gardens' ) ), __( 'Plan a garden', 'voltas-gardens' ), '/garden-design/' ),
		array( 'plants', 'rose-gingham', __( 'Plants & products', 'voltas-gardens' ), __( 'Plant cards, native plants and garden goods.', 'voltas-gardens' ), array( __( 'Native plant card decks', 'voltas-gardens' ), __( 'Plants grown in Wrightwood', 'voltas-gardens' ), __( 'Garden tools, shirts and aprons', 'voltas-gardens' ) ), __( 'Shop goods', 'voltas-gardens' ), '/plants/' ),
	);
	$cols = array();
	foreach ( $cards as $i => $c ) {
		$band  = vg_group( '', array( 'className' => 'vg-band is-style-' . $c[1], 'layout' => array( 'type' => 'default' ) ) );
		$body  = vg_image( voltas_gardens_asset( 'images/patch-' . $c[0] . '.svg' ), '', 'vg-patch', '', 84 );
		$body .= vg_h( esc_html( $c[2] ) );
		$body .= vg_p( esc_html( $c[3] ) );
		$body .= vg_list( array_map( 'esc_html', $c[4] ) );
		$body .= vg_buttons( array( array( $c[5], home_url( $c[6] ), 0 === $i ? '' : 'quiet' ) ) );
		$cols[] = array( $band . vg_group( $body, array( 'className' => 'vg-card__body', 'layout' => array( 'type' => 'default' ) ) ), 'vg-card' );
	}
	return vg_section( vg_columns( $cols, 'vg-cards' ), 'vg-cards-section' );
}

/**
 * The full-width row for the Native Plant Arcade.
 *
 * @return string Block markup.
 */
function vg_part_arcade() {
	$url   = 'https://arcade.voltarae.com/plants/';
	$games = array(
		array( 'bloom-time', __( 'What Blooms Next?', 'voltas-gardens' ), __( 'Bloom order', 'voltas-gardens' ) ),
		array( 'guess-the-guests', __( 'Guess the Guests!', 'voltas-gardens' ), __( 'Who visits?', 'voltas-gardens' ) ),
		array( 'pollinator-maze', __( 'Pollinator Maze', 'voltas-gardens' ), __( 'Guide the bee', 'voltas-gardens' ) ),
		array( 'name-that-plant', __( 'Name That Plant', 'voltas-gardens' ), __( 'Photo quiz', 'voltas-gardens' ) ),
	);
	$tiles = '';
	foreach ( $games as $g ) {
		$tile   = vg_image( voltas_gardens_asset( 'images/' . $g[0] . '.svg' ), '', '', '', 72 );
		$tile  .= vg_p( '<a href="' . esc_url( $url ) . '">' . esc_html( $g[1] ) . '</a>', 'vg-game__name' );
		$tile  .= vg_p( esc_html( $g[2] ), 'vg-game__what' );
		$tiles .= vg_group( $tile, array( 'className' => 'vg-game is-style-label', 'layout' => array( 'type' => 'default' ) ) );
	}
	$label  = vg_h( esc_html__( 'Play the Native Plant Arcade', 'voltas-gardens' ) );
	$label .= vg_p( esc_html__( 'Free plant and pollinator games for kids, classrooms and grown-ups. Learn bloom times, plant names and who visits which flower.', 'voltas-gardens' ) );
	$label .= vg_buttons( array( array( __( 'Play free', 'voltas-gardens' ), $url, 'gold' ) ) );

	$row = vg_columns(
		array(
			array( vg_group( $label, array( 'className' => 'is-style-label', 'layout' => array( 'type' => 'default' ) ) ), '' ),
			array( vg_group( $tiles, array( 'className' => 'vg-games', 'layout' => array( 'type' => 'default' ) ) ), '' ),
		),
		'vg-arcade__row',
		true
	);
	return vg_section( $row, 'vg-arcade is-style-night' );
}

/**
 * The email sign-up card.
 *
 * @return string Block markup.
 */
function vg_part_signup_card() {
	$inner  = vg_h( esc_html__( 'Plant notes by email', 'voltas-gardens' ) );
	$inner .= vg_p( esc_html__( "New talk dates, Wrightwood walks and what's blooming.", 'voltas-gardens' ), 'vg-hint' );
	$inner .= vg_shortcode( '[gardens_signup]' );
	return vg_group( $inner, array( 'className' => 'is-style-card vg-signup-card', 'anchor' => 'plant-notes', 'layout' => array( 'type' => 'default' ) ) );
}

/**
 * Three spots for quotes from past hosts. Volta fills them in with real words.
 *
 * @return string Block markup.
 */
function vg_part_host_quotes() {
	$quotes = '';
	for ( $i = 0; $i < 3; $i++ ) {
		$q       = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">" . vg_p( esc_html__( 'A short quote from a past host goes here.', 'voltas-gardens' ) ) . '<cite>' . esc_html__( 'Host name, organization', 'voltas-gardens' ) . "</cite></blockquote>\n<!-- /wp:quote -->\n";
		$quotes .= vg_group( $q, array( 'className' => 'is-style-label', 'layout' => array( 'type' => 'default' ) ) );
	}
	$grid = vg_group( $quotes, array( 'className' => 'vg-quotes', 'layout' => array( 'type' => 'grid', 'minimumColumnWidth' => '17rem' ) ) );
	return vg_section( vg_h( esc_html__( 'What hosts say', 'voltas-gardens' ) ) . $grid, 'vg-hosts' );
}
