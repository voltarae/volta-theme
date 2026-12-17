<?php
/**
 * Volta's Gardens: Volta Rae's native plant talks and garden design site.
 *
 * A child theme of Volta's Theme. It changes the parent with its filters, adds the
 * stitched flannel look (style.css), the page patterns in /patterns, and:
 * - inc/pages.php   Appearance > Volta's Gardens: one button adds the starter pages and menu.
 * - inc/signup.php  The email sign-up box, sent to a Kit form.
 * - inc/seo.php     Page descriptions, "who I am" details for search engines, and keeping
 *                   thin archive pages out of search results.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

define( 'VOLTAS_GARDENS_VERSION', '0.1.0' );

require_once get_stylesheet_directory() . '/inc/markup.php';
require_once get_stylesheet_directory() . '/inc/parts.php';
require_once get_stylesheet_directory() . '/inc/pages.php';
require_once get_stylesheet_directory() . '/inc/signup.php';
require_once get_stylesheet_directory() . '/inc/seo.php';

/**
 * Starting contact details. Changed later in Appearance > Customize.
 */
add_filter(
	'volta_business_defaults',
	function ( $defaults ) {
		$defaults['email']          = 'info@voltarae.com';
		$defaults['address_line1']  = 'Wrightwood, California';
		$defaults['address_line2']  = '';
		$defaults['show_topbar']    = false;
		$defaults['copyright_name'] = 'Volta Rae';
		return $defaults;
	}
);

add_filter(
	'volta_layout_defaults',
	function ( $defaults ) {
		$defaults['header_layout'] = 'inline';
		$defaults['button_shape']  = 'rounded';
		$defaults['button_case']   = 'normal';
		$defaults['show_credit']   = false;
		return $defaults;
	}
);

add_filter(
	'volta_features',
	function ( $features ) {
		$features['topbar']         = false;
		$features['footer-contact'] = true;
		$features['dividers']       = false;
		$features['patterns']       = false; // Only the Volta's Gardens patterns, so the list stays short.
		return $features;
	}
);

add_filter(
	'volta_branding_defaults',
	function ( $branding ) {
		$branding['support_name']  = 'Volta Rae';
		$branding['support_email'] = 'info@voltarae.com';
		return $branding;
	}
);

/**
 * Fabric, label and button styles in the block editor's Styles panel.
 */
function voltas_gardens_block_styles() {
	$styles = array(
		array( 'core/group', 'label', __( 'Sewn label', 'voltas-gardens' ) ),
		array( 'core/group', 'card', __( 'Stitched card', 'voltas-gardens' ) ),
		array( 'core/group', 'heritage', __( 'Heritage flannel (teal)', 'voltas-gardens' ) ),
		array( 'core/group', 'campfire', __( 'Campfire check (rust)', 'voltas-gardens' ) ),
		array( 'core/group', 'rose-gingham', __( 'Rose gingham', 'voltas-gardens' ) ),
		array( 'core/group', 'sunny-gingham', __( 'Yellow gingham', 'voltas-gardens' ) ),
		array( 'core/group', 'night', __( 'Night flannel (charcoal)', 'voltas-gardens' ) ),
		array( 'core/button', 'gold', __( 'Gold', 'voltas-gardens' ) ),
		array( 'core/button', 'quiet', __( 'Quiet', 'voltas-gardens' ) ),
	);
	foreach ( $styles as $style ) {
		register_block_style(
			$style[0],
			array(
				'name'  => $style[1],
				'label' => $style[2],
			)
		);
	}
	register_block_pattern_category( 'voltas-gardens', array( 'label' => __( "Volta's Gardens", 'voltas-gardens' ) ) );
}
add_action( 'init', 'voltas_gardens_block_styles' );

/**
 * The same stitches in the editor, so pages look there the way they do on the site.
 */
function voltas_gardens_editor_styles() {
	add_editor_style( 'style.css' );
	add_post_type_support( 'page', 'excerpt' ); // The excerpt becomes the page's search description.
}
add_action( 'after_setup_theme', 'voltas_gardens_editor_styles', 20 );

/**
 * A booking form note while Form Keeper is switched off, so a raw [form_keeper] code
 * never shows on the page.
 */
function voltas_gardens_form_fallback() {
	if ( shortcode_exists( 'form_keeper' ) ) {
		return;
	}
	add_shortcode(
		'form_keeper',
		function () {
			$email = (string) volta_option( 'email' );
			$out   = '<div class="is-style-label vg-form-missing">';
			if ( current_user_can( 'activate_plugins' ) ) {
				$out .= '<p><strong>' . esc_html__( 'Turn on the Form Keeper plugin to show this form.', 'voltas-gardens' ) . '</strong> ' . esc_html__( 'Only people signed in to the site see this note.', 'voltas-gardens' ) . '</p>';
			}
			if ( is_email( $email ) ) {
				/* translators: %s: email address link. */
				$out .= '<p>' . sprintf( esc_html__( 'Email %s and I\'ll get back to you.', 'voltas-gardens' ), '<a href="' . esc_url( 'mailto:' . antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>' ) . '</p>';
			}
			return $out . '</div>';
		}
	);
}
add_action( 'init', 'voltas_gardens_form_fallback', 99 );

/**
 * Theme file URL for patterns.
 *
 * @param string $path Path inside the theme folder.
 * @return string
 */
function voltas_gardens_asset( $path ) {
	return esc_url( get_theme_file_uri( 'assets/' . ltrim( $path, '/' ) ) );
}

/**
 * Links shown in the footer's "Elsewhere" column. Change them with this filter.
 *
 * @return array<int,array{0:string,1:string}> Label and address.
 */
function voltas_gardens_elsewhere_links() {
	return (array) apply_filters(
		'voltas_gardens_elsewhere_links',
		array(
			array( __( 'Flannel Bush Gardens nursery', 'voltas-gardens' ), 'https://flannelbushgardens.com/' ),
			array( __( 'Native Plant Arcade', 'voltas-gardens' ), 'https://arcade.voltarae.com/plants/' ),
			array( __( 'Instagram', 'voltas-gardens' ), 'https://www.instagram.com/voltaraelovasco/' ),
			array( 'voltarae.com', 'https://voltarae.com/' ),
		)
	);
}
