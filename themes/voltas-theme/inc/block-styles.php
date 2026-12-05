<?php
/**
 * Block style variations and the pattern category.
 *
 * CSS for these lives in assets/css/blocks.css. Patterns in /patterns are registered by
 * WordPress automatically (parent and child theme folders both).
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register block styles and the pattern category.
 */
function volta_register_block_styles() {
	$styles = (array) apply_filters(
		'volta_block_styles',
		array(
			array( 'core/list', 'checklist', __( 'Check marks', 'voltas-theme' ) ),
			array( 'core/image', 'offset-shadow', __( 'Offset shadow', 'voltas-theme' ) ),
			array( 'core/group', 'feature', __( 'Feature (left rule)', 'voltas-theme' ) ),
			array( 'core/group', 'notch', __( 'Arrow notch on top', 'voltas-theme' ) ),
			array( 'core/group', 'section-plain', __( 'Section: plain', 'voltas-theme' ) ),
			array( 'core/group', 'section-light', __( 'Section: light', 'voltas-theme' ) ),
			array( 'core/group', 'section-dark', __( 'Section: dark', 'voltas-theme' ) ),
			array( 'core/group', 'section-brand', __( 'Section: brand colour', 'voltas-theme' ) ),
			array( 'core/columns', 'section-light', __( 'Section: light', 'voltas-theme' ) ),
			array( 'core/columns', 'section-dark', __( 'Section: dark', 'voltas-theme' ) ),
		)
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

	register_block_pattern_category(
		'volta',
		array( 'label' => (string) apply_filters( 'volta_pattern_category_label', __( 'Site sections', 'voltas-theme' ) ) )
	);
}
add_action( 'init', 'volta_register_block_styles' );

/**
 * Let a child theme switch the framework's patterns off.
 */
function volta_maybe_unregister_patterns() {
	if ( volta_feature( 'patterns' ) || ! class_exists( 'WP_Block_Patterns_Registry' ) ) {
		return;
	}
	foreach ( WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $pattern ) {
		if ( 0 === strpos( $pattern['name'], 'voltas-theme/' ) ) {
			unregister_block_pattern( $pattern['name'] );
		}
	}
}
add_action( 'init', 'volta_maybe_unregister_patterns', 20 );
