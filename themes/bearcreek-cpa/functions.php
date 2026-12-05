<?php
/**
 * Bear Creek CPA — child theme of Volta's Theme.
 *
 * Site-specific settings only. Everything else (templates, updates, patterns, block
 * styles) comes from the parent and updates with it.
 *
 * @package BearCreekCPA
 */

defined( 'ABSPATH' ) || exit;

/*
 * Upgrading from the standalone v1 theme by uploading this one over it leaves WordPress
 * treating Bear Creek as its own parent. Point it at Volta's Theme so the parent's
 * templates load (from the next page view on).
 */
if ( get_option( 'stylesheet' ) === get_option( 'template' ) && 'bearcreek-cpa' === get_option( 'stylesheet' ) && wp_get_theme( 'voltas-theme' )->exists() ) {
	update_option( 'template', 'voltas-theme' );
	if ( function_exists( 'wp_clean_themes_cache' ) ) {
		wp_clean_themes_cache();
	}
}

/**
 * The firm's contact details (editable in Appearance > Customize > Site details & layout).
 */
add_filter(
	'volta_business_defaults',
	function ( $defaults ) {
		return array_merge(
			$defaults,
			array(
				'phone'          => '+1 (720) 743-5100',
				'email'          => 'team@bearcreekcpa.com',
				'address_line1'  => '6901 S Pierce St, Suite 350',
				'address_line2'  => 'Littleton, CO 80128',
				'topbar_city'    => 'Littleton, CO',
				'footer_heading' => __( 'Connect With Us', 'bearcreek-cpa' ),
			)
		);
	}
);

/**
 * Moving off Divi: hide leftover Divi shortcodes and list pages that still need converting.
 */
add_filter(
	'volta_features',
	function ( $features ) {
		$features['divi-cleanup'] = true;
		return $features;
	}
);

/**
 * Name the pattern category after the site.
 */
add_filter(
	'volta_pattern_category_label',
	function () {
		return __( 'Bear Creek CPA', 'bearcreek-cpa' );
	}
);

/**
 * One-time move of Customizer settings from the standalone v1 theme (bearcreek_*) to the
 * framework's names (volta_*). Same folder name, so the logo and menus carry over as is.
 */
function bearcreek_migrate_v1_settings() {
	if ( get_theme_mod( 'bearcreek_migrated_v2' ) ) {
		return;
	}
	$keys = array( 'phone', 'email', 'address_line1', 'address_line2', 'topbar_city', 'footer_heading', 'copyright_name', 'show_topbar', 'show_map' );
	foreach ( $keys as $key ) {
		$old = get_theme_mod( 'bearcreek_' . $key, null );
		if ( null !== $old && null === get_theme_mod( 'volta_' . $key, null ) ) {
			set_theme_mod( 'volta_' . $key, $old );
		}
	}
	set_theme_mod( 'bearcreek_migrated_v2', 1 );
}
add_action( 'after_setup_theme', 'bearcreek_migrate_v1_settings', 20 );
