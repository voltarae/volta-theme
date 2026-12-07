<?php
/**
 * Starla's Snack Shack: the example child theme for Volta's Theme.
 *
 * Everything here is optional. Each block changes one thing with a filter from Volta's Theme,
 * so you never copy the parent's files and its updates keep working. Most site owners never
 * need to touch this file: the same settings are in Appearance > Volta's Theme > Set up.
 *
 * @package VoltasThemeChild
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact details for the top bar and footer. These are only the starting values;
 * the site owner changes them in the setup or in Appearance > Customize.
 */
add_filter(
	'volta_business_defaults',
	function ( $defaults ) {
		// $defaults['phone']         = '555-0100';
		// $defaults['email']         = 'hello@example.com';
		// $defaults['address_line1'] = 'Dock 3, Orbit Lane';
		// $defaults['address_line2'] = 'Moon Base One';
		// $defaults['copyright_text'] = '&copy; {year} {name}. All rights reserved.';
		return $defaults;
	}
);

/**
 * Branding: the log-in page, the Dashboard, and who to ask for help.
 * Changed later under Appearance > Volta's Theme > Branding.
 */
add_filter(
	'volta_branding_defaults',
	function ( $branding ) {
		// $branding['support_name']  = 'Your name or company';
		// $branding['support_email'] = 'help@example.com';
		// $branding['admin_footer']  = 'Website for {site}';
		return $branding;
	}
);

/**
 * Layout: 'centered' puts the logo above the menu, 'inline' puts it on the left.
 */
add_filter(
	'volta_layout_defaults',
	function ( $defaults ) {
		$defaults['header_layout'] = 'inline';
		$defaults['button_shape']  = 'square'; // square | rounded | pill.
		$defaults['button_case']   = 'normal'; // Buttons in sentence case, not capitals.
		// $defaults['sticky_header'] = true;
		// $defaults['show_credit']   = false; // "Website by Volta Rae" in the footer.
		return $defaults;
	}
);

/**
 * Turn parts of Volta's Theme on or off.
 */
add_filter(
	'volta_features',
	function ( $features ) {
		// $features['topbar']   = false; // The contact bar above the header.
		// $features['dividers'] = false; // Section shapes on Group and Cover blocks.
		return $features;
	}
);
