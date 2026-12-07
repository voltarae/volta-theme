<?php
/**
 * Plugin Name: Volta demo export helpers
 * Description: Used only while tools/demo/export.sh makes the static demo: plain file names and no
 * WordPress-only links (REST, feeds, oEmbed, emoji, search), so the pages work on GitHub Pages.
 *
 * @package VoltasTheme
 */

// phpcs:ignoreFile -- build helper, never shipped in the theme.

foreach ( array( 'style_loader_src', 'script_loader_src' ) as $hook ) {
	add_filter( $hook, function ( $src ) { return remove_query_arg( 'ver', $src ); } );
}
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
add_filter( 'wp_speculation_rules_configuration', '__return_null' );
