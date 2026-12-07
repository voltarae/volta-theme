<?php
/**
 * Theme supports, menus and assets.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme supports, menus and editor styles.
 */
function volta_setup() {
	load_theme_textdomain( 'voltas-theme', VOLTA_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'               => 300,
			'width'                => 300,
			'flex-height'          => true,
			'flex-width'           => true,
			'unlink-homepage-logo' => false,
		)
	);

	// Common location slug, so menu assignments often carry over when switching themes.
	register_nav_menus(
		array(
			'primary-menu' => __( 'Primary menu (header)', 'voltas-theme' ),
			'footer-menu'  => __( 'Footer menu (bottom bar)', 'voltas-theme' ),
		)
	);

	// Paths are relative to the parent theme; WordPress looks in the child theme first.
	$editor_styles = array( 'assets/css/editor-style.css', 'assets/css/blocks.css' );
	if ( volta_feature( 'dividers' ) ) {
		$editor_styles[] = 'assets/css/dividers.css';
	}
	add_editor_style( $editor_styles );
}
add_action( 'after_setup_theme', 'volta_setup' );

/**
 * Version string for a theme's assets.
 *
 * @param bool $child True for the child theme's version.
 * @return string
 */
function volta_asset_version( $child = false ) {
	return $child ? (string) wp_get_theme()->get( 'Version' ) : VOLTA_THEME_VERSION;
}

/**
 * Front-end assets. Everything is local to the theme: no CDNs, fonts or third-party scripts.
 */
function volta_enqueue_assets() {
	wp_enqueue_style( 'volta-main', VOLTA_THEME_URI . '/assets/css/main.css', array(), VOLTA_THEME_VERSION );
	wp_enqueue_style( 'volta-blocks', VOLTA_THEME_URI . '/assets/css/blocks.css', array( 'volta-main' ), VOLTA_THEME_VERSION );
	wp_enqueue_style( 'volta-forms', VOLTA_THEME_URI . '/assets/css/forms.css', array( 'volta-main' ), VOLTA_THEME_VERSION );
	if ( volta_feature( 'dividers' ) ) {
		wp_enqueue_style( 'volta-dividers', VOLTA_THEME_URI . '/assets/css/dividers.css', array( 'volta-blocks' ), VOLTA_THEME_VERSION );
	}

	// A child theme's style.css loads last, so it can override anything above.
	if ( is_child_theme() ) {
		wp_enqueue_style( 'volta-child', get_stylesheet_uri(), array( 'volta-main', 'volta-blocks', 'volta-forms' ), volta_asset_version( true ) );
	}

	wp_enqueue_script(
		'volta-navigation',
		VOLTA_THEME_URI . '/assets/js/navigation.js',
		array(),
		VOLTA_THEME_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'volta_enqueue_assets' );

/**
 * Body classes for templates and layout options.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function volta_body_classes( $classes ) {
	if ( is_page_template( array( 'page-templates/full-width.php', 'page-templates/full-width-title.php', 'page-templates/blank-canvas.php' ) ) ) {
		$classes[] = 'v-template-full';
	}
	if ( is_page_template( 'page-templates/blank-canvas.php' ) ) {
		$classes[] = 'v-template-blank';
	}
	if ( volta_option( 'sticky_header' ) ) {
		$classes[] = 'v-sticky-header';
	}
	return $classes;
}
add_filter( 'body_class', 'volta_body_classes' );

/**
 * Plain "…" for excerpts.
 *
 * @return string
 */
function volta_excerpt_more() {
	return '&hellip;';
}
add_filter( 'excerpt_more', 'volta_excerpt_more' );
