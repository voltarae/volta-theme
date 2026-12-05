<?php
/**
 * Safety net for content still saved with Divi shortcodes.
 *
 * Opt-in framework feature (volta_features: divi-cleanup).
 *
 * Once Divi is gone, [et_pb_*] shortcodes would print as raw text. Until each page is
 * converted, this strips the shortcode tags and keeps the text inside them, and lists
 * the pages that still need converting on the Dashboard.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Strip leftover Divi shortcode tags from rendered content.
 *
 * @param string $content Post content.
 * @return string
 */
function volta_strip_divi_shortcodes( $content ) {
	if ( false === strpos( $content, '[et_pb_' ) && false === strpos( $content, '[/et_pb_' ) ) {
		return $content;
	}
	// If the Divi Builder plugin is active, leave its shortcodes alone.
	if ( shortcode_exists( 'et_pb_section' ) ) {
		return $content;
	}
	return preg_replace( '/\[\/?et_pb_[a-z0-9_]*(?:\s[^\]]*)?\]/i', '', $content );
}


/**
 * Dashboard notice listing pages and posts that still contain Divi shortcodes.
 */
function volta_divi_leftovers_notice() {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'edit-page', 'themes' ), true ) ) {
		return;
	}

	global $wpdb;
	$like = '%' . $wpdb->esc_like( '[et_pb_' ) . '%';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only, small result set.
	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_type IN ('page','post') AND post_status IN ('publish','draft','pending','private','future') ORDER BY post_title LIMIT 50",
			$like
		)
	);
	if ( empty( $ids ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'These pages still contain Divi layout code and need converting:', 'voltas-theme' ) . '</strong></p><ul style="list-style:disc;margin-left:2em">';
	foreach ( $ids as $id ) {
		$link = get_edit_post_link( (int) $id );
		printf(
			'<li><a href="%1$s">%2$s</a></li>',
			esc_url( $link ? $link : '' ),
			esc_html( get_the_title( (int) $id ) ? get_the_title( (int) $id ) : __( '(no title)', 'voltas-theme' ) )
		);
	}
	echo '</ul></div>';
}

/**
 * Hook the Divi clean-up only for sites that turn the feature on
 * (child theme: $features['divi-cleanup'] = true).
 */
function volta_divi_cleanup_init() {
	if ( ! volta_feature( 'divi-cleanup' ) ) {
		return;
	}
	add_filter( 'the_content', 'volta_strip_divi_shortcodes', 5 );
	add_action( 'admin_notices', 'volta_divi_leftovers_notice' );
}
add_action( 'after_setup_theme', 'volta_divi_cleanup_init' );
