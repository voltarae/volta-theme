<?php
/**
 * Search engines: a description for each page, who Volta is, and no thin archive pages.
 *
 * Steps aside when Yoast SEO, Rank Math or All in One SEO is active, since those do the same.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is an SEO plugin already doing this?
 *
 * @return bool
 */
function voltas_gardens_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

/**
 * Tag, author, date, search and attachment pages say "don't list me". They have little
 * to read, they attract crawlers, and they compete with the real pages.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function voltas_gardens_robots( $robots ) {
	if ( voltas_gardens_seo_plugin_active() ) {
		return $robots;
	}
	if ( is_tag() || is_author() || is_date() || is_search() || is_attachment() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'voltas_gardens_robots' );

/**
 * The page's description: its excerpt if it has one, or the start of its text.
 */
function voltas_gardens_meta_description() {
	if ( voltas_gardens_seo_plugin_active() || ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	$text = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) );
	$text = trim( preg_replace( '/\s+/', ' ', $text ) );
	if ( '' === $text ) {
		return;
	}
	if ( mb_strlen( $text ) > 160 ) {
		$text = rtrim( mb_substr( $text, 0, 157 ), " ,.;:" ) . '…';
	}
	echo '<meta name="description" content="' . esc_attr( $text ) . '">' . "\n";
}
add_action( 'wp_head', 'voltas_gardens_meta_description', 2 );

/**
 * Who Volta is, on the home page, in the form search engines read (schema.org Person).
 * Only facts Volta has stated. Change them with the voltas_gardens_person filter.
 */
function voltas_gardens_person_schema() {
	if ( ! is_front_page() ) {
		return;
	}
	$person = (array) apply_filters(
		'voltas_gardens_person',
		array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Person',
			'name'          => 'Volta Rae',
			'url'           => home_url( '/' ),
			'jobTitle'      => 'Native plant speaker and garden designer',
			'description'   => 'Native plant talks, guided walks and garden design from Wrightwood in the San Gabriel Mountains of Southern California.',
			'email'         => 'mailto:info@voltarae.com',
			'address'       => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => 'Wrightwood',
				'addressRegion'   => 'CA',
				'addressCountry'  => 'US',
			),
			'knowsAbout'    => array( 'California native plants', 'San Gabriel Mountains', 'Native garden design', 'Pollinator gardens', 'Fire-safe gardens', 'Botanical illustration' ),
			'hasCredential' => array(
				'@type' => 'EducationalOccupationalCredential',
				'name'  => 'Certified California Native Plant Landscaper (CCNPL)',
			),
			'worksFor'      => array(
				'@type' => 'Organization',
				'name'  => 'Flannel Bush Gardens',
				'url'   => 'https://flannelbushgardens.com/',
			),
			'sameAs'        => array( 'https://www.instagram.com/voltaraelovasco/', 'https://voltarae.com/' ),
		)
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $person, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}
add_action( 'wp_head', 'voltas_gardens_person_schema', 20 );

/**
 * Turn off XML-RPC, a favourite door for login bots. Left on when Jetpack is active,
 * because Jetpack uses it. Keep it on with: add_filter( 'voltas_gardens_block_xmlrpc', '__return_false' );
 */
if ( apply_filters( 'voltas_gardens_block_xmlrpc', true ) && ! class_exists( 'Jetpack' ) ) {
	add_filter( 'xmlrpc_enabled', '__return_false' );
}
