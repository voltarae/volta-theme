<?php
/**
 * Theme blocks and block extras: Slider, lightbox for Image/Gallery, responsive controls.
 *
 * No build step: the editor script is plain JavaScript using the wp.* globals. Every saved
 * setting is a class name or data attribute, so content stays readable without the theme.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register script/style handles and the blocks that use them.
 */
function volta_register_blocks() {
	wp_register_script(
		'volta-editor-blocks',
		VOLTA_THEME_URI . '/assets/js/editor/blocks.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-hooks', 'wp-compose', 'wp-i18n', 'wp-data' ),
		VOLTA_THEME_VERSION,
		true
	);
	wp_set_script_translations( 'volta-editor-blocks', 'voltas-theme', VOLTA_THEME_DIR . '/languages' );

	wp_register_style( 'volta-slider', VOLTA_THEME_URI . '/assets/css/slider.css', array(), VOLTA_THEME_VERSION );
	wp_register_script(
		'volta-slider',
		VOLTA_THEME_URI . '/assets/js/slider.js',
		array(),
		VOLTA_THEME_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'volta-slider',
		'voltaSlider',
		array(
			'of'    => __( 'of', 'voltas-theme' ),
			'prev'  => __( 'Previous slide', 'voltas-theme' ),
			'next'  => __( 'Next slide', 'voltas-theme' ),
			'goTo'  => __( 'Go to slide', 'voltas-theme' ),
			'stop'  => __( 'Stop slide show', 'voltas-theme' ),
			'start' => __( 'Start slide show', 'voltas-theme' ),
		)
	);

	wp_register_style( 'volta-lightbox', VOLTA_THEME_URI . '/assets/css/lightbox.css', array(), VOLTA_THEME_VERSION );
	wp_register_script(
		'volta-lightbox',
		VOLTA_THEME_URI . '/assets/js/lightbox.js',
		array(),
		VOLTA_THEME_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'volta-lightbox',
		'voltaLightbox',
		array(
			'viewer'  => __( 'Image viewer', 'voltas-theme' ),
			'prev'    => __( 'Previous image', 'voltas-theme' ),
			'next'    => __( 'Next image', 'voltas-theme' ),
			'close'   => __( 'Close', 'voltas-theme' ),
			'image'   => __( 'Image', 'voltas-theme' ),
			'of'      => __( 'of', 'voltas-theme' ),
			'enlarge' => __( 'Enlarge image', 'voltas-theme' ),
		)
	);

	register_block_type( VOLTA_THEME_DIR . '/blocks/slider' );
	register_block_type( VOLTA_THEME_DIR . '/blocks/slide' );
}
add_action( 'init', 'volta_register_blocks' );

/**
 * The editor extras (responsive panel, lightbox switch) apply to core blocks too,
 * so load the editor script on every block editor screen, not only when a slider is used.
 */
function volta_editor_assets() {
	wp_enqueue_script( 'volta-editor-blocks' );
	wp_localize_script( 'volta-editor-blocks', 'voltaEditor', array( 'dividers' => volta_feature( 'dividers' ) ) );
}
add_action( 'enqueue_block_editor_assets', 'volta_editor_assets' );

/**
 * Load the lightbox only on pages that use it.
 *
 * @param string $content Rendered block.
 * @param array  $block   Parsed block.
 * @return string
 */
function volta_maybe_enqueue_lightbox( $content, $block ) {
	if ( is_admin() || empty( $block['attrs']['className'] ) ) {
		return $content;
	}
	if ( false !== strpos( ' ' . $block['attrs']['className'] . ' ', ' v-lightbox ' ) ) {
		wp_enqueue_style( 'volta-lightbox' );
		wp_enqueue_script( 'volta-lightbox' );
	}
	return $content;
}
add_filter( 'render_block_core/image', 'volta_maybe_enqueue_lightbox', 10, 2 );
add_filter( 'render_block_core/gallery', 'volta_maybe_enqueue_lightbox', 10, 2 );
