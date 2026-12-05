<?php
/**
 * Framework switches and shared settings.
 *
 * Child themes change behaviour with filters instead of copying parent files:
 *
 *   add_filter( 'volta_features', function ( $features ) {
 *       $features['builder-cleanup'] = true;
 *       return $features;
 *   } );
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Feature switches and their defaults.
 *
 * - topbar:          contact bar above the header (can also be hidden in the Customizer).
 * - footer-contact:  contact section at the top of the footer.
 * - builder-cleanup: moving off a page builder: hide its leftover shortcodes and list pages to rebuild.
 * - patterns:        the framework's block patterns.
 * - child-generator: the "New child theme" screen.
 * - client-guide:    Dashboard > Editing your site, a plain-words guide for the site's editors.
 *
 * @return array<string,bool>
 */
function volta_features() {
	return (array) apply_filters(
		'volta_features',
		array(
			'topbar'          => true,
			'footer-contact'  => true,
			'builder-cleanup' => false,
			'patterns'        => true,
			'child-generator' => true,
			'client-guide'    => true,
		)
	);
}

/**
 * Is a framework feature on?
 *
 * @param string $name Feature name.
 * @return bool
 */
function volta_feature( $name ) {
	$features = volta_features();
	return ! empty( $features[ $name ] );
}

/**
 * Default business details. Child themes supply the client's real details with the
 * volta_business_defaults filter; the site owner can then change them in the Customizer.
 *
 * @return array<string,string|bool>
 */
function volta_business_defaults() {
	return (array) apply_filters(
		'volta_business_defaults',
		array(
			'phone'          => '',
			'email'          => '',
			'address_line1'  => '',
			'address_line2'  => '',
			'topbar_city'    => '',
			'show_topbar'    => true,
			'footer_heading' => __( 'Get in touch', 'voltas-theme' ),
			'show_map'       => false,
			'copyright_name' => '',
		)
	);
}

/**
 * Default layout options.
 *
 * @return array<string,string|bool>
 */
function volta_layout_defaults() {
	return (array) apply_filters(
		'volta_layout_defaults',
		array(
			'header_layout' => 'centered', // centered | inline.
			'sticky_header' => false,
			'show_credit'   => true,  // "Website by Volta Rae" in the footer.
		)
	);
}

/**
 * Read a theme option (stored as a theme mod with the volta_ prefix) with its default.
 *
 * @param string $key Option key without the prefix.
 * @return mixed
 */
function volta_option( $key ) {
	$defaults = array_merge( volta_business_defaults(), volta_layout_defaults() );
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( 'volta_' . $key, $default );
}

/**
 * Back-compat name used by the templates.
 *
 * @param string $key Business detail key.
 * @return mixed
 */
function volta_contact( $key ) {
	return volta_option( $key );
}
