<?php
/**
 * Calling Card: an optional contact card page at yoursite.com/card/ (or any address you pick).
 *
 * Off until the owner ticks "Show my Calling Card" under Appearance > Customize > Site details
 * & layout > Calling Card. The card shows a name, what you do, tap-to-call, tap-to-email,
 * Instagram, website, Add to Contacts, a QR code and a Share button. The phone number and
 * email are not in the page's source: the page asks this site for them after it loads, so
 * simple scraper bots never see them.
 *
 * Calling Card is by Volta Rae (https://voltarae.com/calling-card/).
 * Copyright (C) 2026 Volta Rae.
 *
 * This file and assets/js/calling-card.js are free software: you can redistribute them and/or
 * modify them under the terms of the GNU Affero General Public License as published by the
 * Free Software Foundation, either version 3 of the License, or (at your option) any later
 * version. They are distributed WITHOUT ANY WARRANTY; see <https://www.gnu.org/licenses/>.
 * The QR code library inside calling-card.js is by Kazuhiko Arase, under the MIT license.
 *
 * A child theme can switch the add-on off completely:
 *     add_filter( 'volta_features', function ( $f ) { $f['calling-card'] = false; return $f; } );
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

$volta_features = volta_features();
if ( empty( $volta_features['calling-card'] ) ) {
	return;
}
unset( $volta_features );

/**
 * One Calling Card setting, with its starting value.
 *
 * @param string $key Setting key without the volta_card_ prefix.
 * @return mixed
 */
function volta_card_option( $key ) {
	$defaults = array(
		'on'        => false,
		'slug'      => 'card',
		'name'      => get_bloginfo( 'name' ),
		'role'      => '',
		'company'   => '',
		'phone'     => volta_option( 'phone' ),
		'email'     => volta_option( 'email' ),
		'instagram' => '',
		'website'   => home_url( '/' ),
		'color'     => '#0d0d0d',
		'qr'        => 'none',
		'qr_emoji'  => '',
	);
	return get_theme_mod( 'volta_card_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * Sanitize the card's page address: lower-case words and dashes, never empty.
 *
 * @param string $value Raw value.
 * @return string
 */
function volta_card_sanitize_slug( $value ) {
	$value = sanitize_title( $value );
	return '' === $value ? 'card' : $value;
}

/**
 * Sanitize the Instagram handle, taking a pasted profile link too.
 *
 * @param string $value Raw value.
 * @return string
 */
function volta_card_sanitize_instagram( $value ) {
	$value = preg_replace( '~^(https?://)?(www\.)?instagram\.com/~i', '', trim( (string) $value ) );
	return preg_replace( '/[^A-Za-z0-9._]/', '', $value );
}

/**
 * Sanitize the QR code picture choice.
 *
 * @param string $value Raw value.
 * @return string none, bolt or emoji.
 */
function volta_card_sanitize_qr( $value ) {
	return in_array( $value, array( 'none', 'bolt', 'emoji' ), true ) ? $value : 'none';
}

/**
 * Sanitize the QR code's emoji: a few characters of plain text (the card keeps the first one).
 *
 * @param string $value Raw value.
 * @return string
 */
function volta_card_sanitize_emoji( $value ) {
	$value = trim( wp_strip_all_tags( (string) $value ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 8 ) : substr( $value, 0, 32 );
}

/**
 * What goes in the middle of the QR code, as the card script takes it: "bolt", an emoji, or "".
 *
 * @return string
 */
function volta_card_mark() {
	$qr = volta_card_option( 'qr' );
	if ( 'bolt' === $qr ) {
		return 'bolt';
	}
	return 'emoji' === $qr ? (string) volta_card_option( 'qr_emoji' ) : '';
}

/**
 * The card's own address.
 *
 * @return string
 */
function volta_card_url() {
	return home_url( '/' . volta_card_option( 'slug' ) . '/' );
}

/**
 * Customizer section "Calling Card" in the theme's panel.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function volta_card_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'volta_calling_card',
		array(
			'title'       => __( 'Calling Card', 'voltas-theme' ),
			'description' => __( 'A contact card page people can save to their phone. Your phone number and email are loaded after the page opens, so they are not in its source. If a page already uses the address you pick, your page wins.', 'voltas-theme' ),
			'panel'       => 'volta',
		)
	);

	$fields = array(
		'on'        => array( __( 'Show my Calling Card', 'voltas-theme' ), 'checkbox', 'volta_sanitize_checkbox' ),
		'slug'      => array( __( 'Page address (yoursite.com/card/)', 'voltas-theme' ), 'text', 'volta_card_sanitize_slug' ),
		'name'      => array( __( 'Name', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'role'      => array( __( 'What you do', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'company'   => array( __( 'Company', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'phone'     => array( __( 'Phone (leave empty to hide)', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'email'     => array( __( 'Email (leave empty to hide)', 'voltas-theme' ), 'email', 'sanitize_email' ),
		'instagram' => array( __( 'Instagram handle', 'voltas-theme' ), 'text', 'volta_card_sanitize_instagram' ),
		'website'   => array( __( 'Website', 'voltas-theme' ), 'url', 'esc_url_raw' ),
	);
	foreach ( $fields as $key => $field ) {
		$wp_customize->add_setting(
			'volta_card_' . $key,
			array(
				'default'           => volta_card_option( $key ),
				'sanitize_callback' => $field[2],
			)
		);
		$wp_customize->add_control(
			'volta_card_' . $key,
			array(
				'label'   => $field[0],
				'section' => 'volta_calling_card',
				'type'    => $field[1],
			)
		);
	}

	$wp_customize->add_setting(
		'volta_card_color',
		array(
			'default'           => '#0d0d0d',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'volta_card_color',
			array(
				'label'   => __( 'Button color', 'voltas-theme' ),
				'section' => 'volta_calling_card',
			)
		)
	);

	$wp_customize->add_setting(
		'volta_card_qr',
		array(
			'default'           => 'none',
			'sanitize_callback' => 'volta_card_sanitize_qr',
		)
	);
	$wp_customize->add_control(
		'volta_card_qr',
		array(
			'label'       => __( 'Picture in the QR code', 'voltas-theme' ),
			'description' => __( 'The code still scans with a picture in the middle.', 'voltas-theme' ),
			'section'     => 'volta_calling_card',
			'type'        => 'radio',
			'choices'     => array(
				'none'  => __( 'None', 'voltas-theme' ),
				'bolt'  => __( 'Lightning bolt', 'voltas-theme' ),
				'emoji' => __( 'An emoji (type it below)', 'voltas-theme' ),
			),
		)
	);
	$wp_customize->add_setting(
		'volta_card_qr_emoji',
		array(
			'default'           => '',
			'sanitize_callback' => 'volta_card_sanitize_emoji',
		)
	);
	$wp_customize->add_control(
		'volta_card_qr_emoji',
		array(
			'label'   => __( 'Emoji for the QR code', 'voltas-theme' ),
			'section' => 'volta_calling_card',
			'type'    => 'text',
		)
	);
}
add_action( 'customize_register', 'volta_card_customize_register', 20 );

/**
 * Whether this request is for the card's address.
 *
 * @return bool
 */
function volta_card_is_request() {
	if ( ! volta_card_option( 'on' ) || ! is_404() ) {
		return false;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
	$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) + 1 );
	}
	return volta_card_option( 'slug' ) === $path;
}

/**
 * Serve the card page.
 */
function volta_card_serve() {
	if ( ! volta_card_is_request() ) {
		return;
	}
	global $wp_query;
	$wp_query->is_404 = false;
	status_header( 200 );
	nocache_headers();

	wp_register_script( 'volta-calling-card', VOLTA_THEME_URI . '/assets/js/calling-card.js', array(), VOLTA_THEME_VERSION, true );

	$name = (string) volta_card_option( 'name' );
	$role = (string) volta_card_option( 'role' );
	$card = array(
		'name'      => $name,
		'role'      => $role,
		'company'   => (string) volta_card_option( 'company' ),
		'instagram' => (string) volta_card_option( 'instagram' ),
		'website'   => (string) volta_card_option( 'website' ),
		'color'     => (string) volta_card_option( 'color' ),
		'mark'      => volta_card_mark(),
		'page'      => volta_card_url(),
		// Filled in by the request below; null shows "loading…", an empty string hides the row.
		'phone'     => '' === (string) volta_card_option( 'phone' ) ? '' : null,
		'email'     => '' === (string) volta_card_option( 'email' ) ? '' : null,
	);
	$config = array(
		'card'  => $card,
		'api'   => rest_url( 'voltas-theme/v1/calling-card' ),
		'error' => __( 'Couldn’t load my number and email. Try again in a moment.', 'voltas-theme' ),
	);
	$title = '' !== $role ? $name . ' · ' . $role : $name;
	?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="format-detection" content="telephone=no">
<title><?php echo esc_html( $title ); ?></title>
<?php
/* translators: %s: the card owner's name. */
$volta_card_desc = sprintf( __( 'Contact card for %s', 'voltas-theme' ), $name );
?>
<meta name="description" content="<?php echo esc_attr( $volta_card_desc ); ?>">
<link rel="canonical" href="<?php echo esc_url( volta_card_url() ); ?>">
<?php
if ( has_site_icon() ) {
	wp_site_icon();
}
?>
<style>body{margin:0;background:#fff}main{padding:28px 20px 24px}</style>
</head>
<body>
<main id="card"><noscript><p><?php echo esc_html( $name ); ?></p></noscript></main>
	<?php
	wp_print_scripts( 'volta-calling-card' );
	wp_print_inline_script_tag(
		'(function(){var C=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ';' .
		'var c=CallingCard.render(document.getElementById("card"),C.card);' .
		'if(C.card.phone!==null&&C.card.email!==null)return;' .
		'fetch(C.api,{method:"POST",credentials:"same-origin",headers:{Accept:"application/json"}})' .
		'.then(function(r){if(!r.ok)throw 0;return r.json();})' .
		'.then(function(d){c.set({phone:d.phone||"",email:d.email||""});})' .
		'.catch(function(){c.error(C.error);});})();'
	);
	?>
</body>
</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'volta_card_serve', 1 );

/**
 * The rest of the visitor's network, so a rate limit catches a scraper moving between addresses.
 *
 * @return string
 */
function volta_card_network() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
		return implode( '.', array_slice( explode( '.', $ip ), 0, 3 ) );
	}
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		$full = bin2hex( (string) inet_pton( $ip ) );
		return substr( $full, 0, 16 );
	}
	return 'unknown';
}

/**
 * REST answer with the card's phone number and email, for the card page on this site only.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function volta_card_rest( $request ) {
	unset( $request );
	if ( ! volta_card_option( 'on' ) ) {
		return new WP_Error( 'volta_card_off', __( 'This site has no Calling Card.', 'voltas-theme' ), array( 'status' => 404 ) );
	}
	$origin = (string) get_http_origin();
	$home   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	if ( '' === $origin || strtolower( (string) wp_parse_url( $origin, PHP_URL_HOST ) ) !== strtolower( $home ) ) {
		return new WP_Error( 'volta_card_origin', __( 'Open the card page to see these details.', 'voltas-theme' ), array( 'status' => 403 ) );
	}
	$key   = 'volta_card_' . md5( volta_card_network() );
	$count = (int) get_transient( $key );
	/**
	 * How many times one network may load the card's number and email per hour.
	 *
	 * @param int $limit Default 30.
	 */
	if ( $count >= (int) apply_filters( 'volta_card_rate_limit', 30 ) ) {
		return new WP_Error( 'volta_card_busy', __( 'Too many requests. Try again later.', 'voltas-theme' ), array( 'status' => 429 ) );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$response = new WP_REST_Response(
		array(
			'phone' => (string) volta_card_option( 'phone' ),
			'email' => (string) volta_card_option( 'email' ),
		)
	);
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * Register the REST route.
 */
function volta_card_register_route() {
	register_rest_route(
		'voltas-theme/v1',
		'/calling-card',
		array(
			'methods'             => 'POST',
			'callback'            => 'volta_card_rest',
			// Public on purpose: the card is for anyone. The handler checks the origin and rate.
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'volta_card_register_route' );
