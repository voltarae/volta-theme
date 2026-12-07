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
 * - branding:        the site's logo and colours on the log-in page, a tidier Dashboard, admin footer text.
 * - setup-wizard:    Appearance > Volta's Theme > Set up, a step-by-step setup for new sites.
 * - dividers:        shaped section dividers (waves, curves, slants) on Group and Cover blocks.
 * - calling-card:    an optional contact card page (off until ticked in Customize > Calling Card).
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
			'branding'        => true,
			'setup-wizard'    => true,
			'dividers'        => true,
			'calling-card'    => true,
		)
	);
}

/**
 * Who makes Volta's Theme: used in the credit lines and as the generator's starting support contact.
 *
 * @return array{name:string,url:string,email:string}
 */
function volta_author() {
	return array(
		'name'  => 'Volta Rae',
		'url'   => 'https://voltarae.com/',
		'email' => 'info@voltarae.com',
	);
}

/**
 * "Volta Rae (info@voltarae.com)", both linked, for credit lines in the admin.
 *
 * @return string HTML.
 */
function volta_author_links() {
	$a = volta_author();
	return '<a href="' . esc_url( $a['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $a['name'] ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'voltas-theme' ) . '</span></a>'
		. ' (<a href="' . esc_url( 'mailto:' . $a['email'] ) . '">' . esc_html( $a['email'] ) . '</a>)';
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
			/* translators: {year} and {name} are filled in; keep them as they are. */
			'copyright_text' => __( '&copy; {year} {name}', 'voltas-theme' ),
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
			'site_width'    => '',    // Pixels; blank keeps theme.json's wideSize.
			'content_width' => '',    // Pixels; blank keeps theme.json's contentSize.
			'site_layout'   => 'wide', // wide | boxed.
			'button_shape'  => '',    // '' | square | rounded | pill.
			'button_case'   => '',    // '' (capitals) | normal.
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
