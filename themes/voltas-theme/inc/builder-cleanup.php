<?php
/**
 * Page builder clean-up: a safety net while moving a site off a page builder.
 *
 * Opt-in framework feature (volta_features: builder-cleanup).
 *
 * Once a page builder is removed, its shortcodes print as raw text. Until each page is
 * rebuilt with blocks, this strips the builder's shortcode tags (keeping the text inside
 * them) and lists the pages that still need rebuilding on the Dashboard.
 *
 * Shortcode prefixes are set with the volta_builder_shortcode_prefixes filter.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode prefixes left behind by common page builders.
 *
 * @return string[]
 */
function volta_builder_prefixes() {
	return array_values(
		array_filter(
			(array) apply_filters( 'volta_builder_shortcode_prefixes', array( 'et_pb_', 'fusion_', 'vc_', 'av_', 'cs_', 'mk_' ) ),
			function ( $prefix ) {
				return is_string( $prefix ) && preg_match( '/^[a-z0-9_]+$/i', $prefix );
			}
		)
	);
}

/**
 * Strip leftover builder shortcode tags from rendered content.
 *
 * @param string $content Post content.
 * @return string
 */
function volta_strip_builder_shortcodes( $content ) {
	foreach ( volta_builder_prefixes() as $prefix ) {
		if ( false === strpos( $content, '[' . $prefix ) && false === strpos( $content, '[/' . $prefix ) ) {
			continue;
		}
		// Leave shortcodes alone while the builder that owns them is still active.
		$probe = array( $prefix . 'section', $prefix . 'row', $prefix . 'builder_container', $prefix . 'column' );
		if ( array_filter( $probe, 'shortcode_exists' ) ) {
			continue;
		}
		$content = preg_replace( '/\[\/?' . preg_quote( $prefix, '/' ) . '[a-z0-9_]*(?:\s[^\]]*)?\]/i', '', $content );
	}
	return $content;
}

/**
 * Dashboard notice listing pages and posts that still contain builder shortcodes.
 */
function volta_builder_leftovers_notice() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'edit-page', 'themes' ), true ) ) {
		return;
	}

	global $wpdb;
	$ids = array();
	foreach ( volta_builder_prefixes() as $prefix ) {
		$like = '%' . $wpdb->esc_like( '[' . $prefix ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only, small result set.
		$ids = array_merge(
			$ids,
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_type IN ('page','post') AND post_status IN ('publish','draft','pending','private','future') ORDER BY post_title LIMIT 50",
					$like
				)
			)
		);
	}
	$ids = array_unique( array_map( 'intval', $ids ) );
	if ( empty( $ids ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'These pages still contain old page builder code and need rebuilding with blocks:', 'voltas-theme' ) . '</strong></p><ul style="list-style:disc;margin-left:2em">';
	foreach ( $ids as $id ) {
		$link = get_edit_post_link( $id );
		printf(
			'<li><a href="%1$s">%2$s</a></li>',
			esc_url( $link ? $link : '' ),
			esc_html( get_the_title( $id ) ? get_the_title( $id ) : __( '(no title)', 'voltas-theme' ) )
		);
	}
	echo '</ul></div>';
}

/**
 * Hook the clean-up only for sites that turn the feature on.
 */
function volta_builder_cleanup_init() {
	if ( ! volta_feature( 'builder-cleanup' ) ) {
		return;
	}
	add_filter( 'the_content', 'volta_strip_builder_shortcodes', 5 );
	add_action( 'admin_notices', 'volta_builder_leftovers_notice' );
}
add_action( 'after_setup_theme', 'volta_builder_cleanup_init' );
