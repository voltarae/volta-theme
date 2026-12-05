<?php
/**
 * Fireside Law — child theme of Volta's Theme.
 *
 * Change behaviour with the parent's filters rather than copying its files.
 * See the parent theme's README for every hook.
 *
 * @package FiresideLaw
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact details for the top bar and footer. These are the defaults; the site owner
 * can change them in Appearance > Customize > Site details & layout.
 */
add_filter(
	'volta_business_defaults',
	function ( $defaults ) {
		return array_merge(
			$defaults,
			array(
				'phone' => '',
				'email' => '',
				'address_line1' => '',
				'address_line2' => '',
				'topbar_city' => '',
			)
		);
	}
);

/**
 * Layout defaults.
 */
add_filter(
	'volta_layout_defaults',
	function ( $defaults ) {
		$defaults['header_layout'] = 'inline';
		return $defaults;
	}
);

/**
 * Framework features.
 */
add_filter(
	'volta_features',
	function ( $features ) {
		$features['divi-cleanup'] = true;
		return $features;
	}
);
