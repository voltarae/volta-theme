<?php
/**
 * Helpers used by the templates. Every value is escaped at the point of output.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * A tel: URL from a human-formatted phone number.
 *
 * @param string $phone Phone number as displayed.
 * @return string Unescaped URL; pass through esc_url() on output.
 */
function volta_tel_url( $phone ) {
	$digits = preg_replace( '/[^0-9+]/', '', (string) $phone );
	return $digits ? 'tel:' . $digits : '';
}

/**
 * The full one-line address.
 *
 * @return string
 */
function volta_address_one_line() {
	return trim( implode( ', ', array_filter( array( (string) volta_option( 'address_line1' ), (string) volta_option( 'address_line2' ) ) ) ) );
}

/**
 * A Google Maps directions link for the address (a plain link, nothing loads until clicked).
 *
 * @return string Unescaped URL.
 */
function volta_directions_url() {
	$address = volta_address_one_line();
	if ( '' === $address ) {
		return '';
	}
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $address );
}

/**
 * Inline SVG icons (no icon font, no external requests). Add more with the volta_icons filter.
 *
 * @param string $name Icon name: mail, phone, pin, clock, arrow.
 */
function volta_icon( $name ) {
	$paths = (array) apply_filters(
		'volta_icons',
		array(
			'mail'  => 'M2 4h20a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Zm1 2.4V18h18V6.4l-9 6.3-9-6.3ZM4.5 6l7.5 5.2L19.5 6h-15Z',
			'phone' => 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1L6.6 10.8Z',
			'pin'   => 'M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z',
			'clock' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16Zm.5-13H11v6l5.2 3.2.8-1.3-4.5-2.7V7Z',
			'arrow' => 'M12 4l-1.4 1.4 5.6 5.6H4v2h12.2l-5.6 5.6L12 20l8-8-8-8Z',
		)
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return;
	}
	printf(
		'<svg class="v-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="%s"/></svg>',
		esc_attr( $paths[ $name ] )
	);
}

/**
 * Name used in the footer copyright line.
 *
 * @return string
 */
function volta_copyright_name() {
	$name = (string) volta_option( 'copyright_name' );
	return '' !== $name ? $name : get_bloginfo( 'name' );
}

/**
 * The footer copyright line: the copyright_text setting with {year} and a linked {name}.
 */
function volta_copyright_line() {
	$text = (string) volta_option( 'copyright_text' );
	$text = '' !== trim( $text ) ? $text : '&copy; {year} {name}';
	$text = str_replace( array( '&copy;', '(c)', '(C)' ), "\u{00A9}", $text );
	$link = '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( volta_copyright_name() ) . '</a>';
	$out  = esc_html( str_replace( array( '{year}', '{site}' ), array( wp_date( 'Y' ), get_bloginfo( 'name' ) ), $text ) );
	echo false !== strpos( $out, '{name}' ) ? str_replace( '{name}', $link, $out ) : $out . ' ' . $link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
}

/**
 * Published date for posts.
 */
function volta_posted_on() {
	printf(
		'<time class="entry-date published" datetime="%1$s">%2$s</time>',
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() )
	);
}

/**
 * Breadcrumbs from the site's SEO plugin, when it has them turned on.
 *
 * The theme adds no breadcrumbs or schema of its own, so it never doubles up with
 * Yoast SEO, Rank Math, SEOPress or All in One SEO. Skipped on the front page.
 * Child themes can replace the output with the volta_breadcrumbs filter.
 */
function volta_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	$html = '';
	ob_start();
	if ( function_exists( 'yoast_breadcrumb' ) ) {
		yoast_breadcrumb( '', '' );
	} elseif ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
		rank_math_the_breadcrumbs();
	} elseif ( function_exists( 'seopress_display_breadcrumbs' ) ) {
		seopress_display_breadcrumbs();
	} elseif ( function_exists( 'aioseo_breadcrumbs' ) ) {
		aioseo_breadcrumbs();
	}
	$html = trim( (string) ob_get_clean() );
	$html = (string) apply_filters( 'volta_breadcrumbs', $html );
	if ( '' === $html ) {
		return;
	}
	// Plugins vary: some print their own <nav>, some only links. Give it a landmark either way.
	if ( false === stripos( $html, '<nav' ) ) {
		$html = '<nav class="v-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'voltas-theme' ) . '">' . $html . '</nav>';
	} else {
		$html = '<div class="v-breadcrumbs">' . $html . '</div>';
	}
	echo wp_kses_post( $html );
}

/**
 * Optional credit in the footer: "Website by Volta Rae".
 *
 * On by default; switch it off in Customizer > Site details & layout > Header & footer,
 * or change the wording/link with the volta_credit filter (return '' to remove it).
 */
function volta_credit() {
	if ( ! volta_option( 'show_credit' ) ) {
		return;
	}
	$html = sprintf(
		/* translators: %s: designer name linked to their website. */
		esc_html__( 'Website by %s', 'voltas-theme' ),
		'<a href="https://voltarae.com/">Volta Rae</a>'
	);
	$html = (string) apply_filters( 'volta_credit', $html );
	if ( '' !== $html ) {
		echo '<p class="v-credit">' . wp_kses_post( $html ) . '</p>';
	}
}
