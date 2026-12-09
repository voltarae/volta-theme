<?php
/**
 * Colour schemes.
 *
 * The six palette slugs (primary, secondary, accent, surface, base, contrast) come from
 * theme.json: the parent's, then the child theme's. A scheme picked in the setup wizard is
 * saved in the volta_palette option and laid over both, so a site owner can change colours
 * without touching a file. Every scheme below passes WCAG AA for the pairs the theme uses
 * (white on primary and accent, body text on base and surface).
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * The palette slugs and their names.
 *
 * @return array<string,string>
 */
function volta_palette_slugs() {
	return array(
		'primary'   => __( 'Primary', 'voltas-theme' ),
		'secondary' => __( 'Secondary', 'voltas-theme' ),
		'accent'    => __( 'Accent', 'voltas-theme' ),
		'surface'   => __( 'Surface', 'voltas-theme' ),
		'base'      => __( 'Background', 'voltas-theme' ),
		'contrast'  => __( 'Text', 'voltas-theme' ),
	);
}

/**
 * Ready-made colour schemes. Add your own with the volta_color_schemes filter.
 *
 * @return array<string,array{name:string,colors:array<string,string>}>
 */
function volta_color_schemes() {
	$scheme = function ( $name, $colors ) {
		return array(
			'name'   => $name,
			'colors' => array_combine( array_keys( volta_palette_slugs() ), $colors ),
		);
	};
	return (array) apply_filters(
		'volta_color_schemes',
		array(
			'navy'       => $scheme( __( 'Navy and stone', 'voltas-theme' ), array( '#1F3A5F', '#8A9BB0', '#4A5A6E', '#F2F0EB', '#FFFFFF', '#1C232B' ) ),
			'ink'        => $scheme( __( 'Ink and paper', 'voltas-theme' ), array( '#161616', '#9A9A9A', '#3D3D3D', '#F4F1EA', '#FFFFFF', '#161616' ) ),
			'teal'       => $scheme( __( 'Deep teal', 'voltas-theme' ), array( '#0E5560', '#7FB8BF', '#2D5C63', '#EDF5F5', '#FFFFFF', '#13262A' ) ),
			'forest'     => $scheme( __( 'Forest', 'voltas-theme' ), array( '#1F4D3A', '#8FB5A0', '#35594A', '#EEF3EE', '#FFFFFF', '#17221C' ) ),
			'terracotta' => $scheme( __( 'Terracotta', 'voltas-theme' ), array( '#8A3A22', '#D9A48F', '#5C4033', '#F7EFE8', '#FFFFFF', '#2A1D17' ) ),
			'plum'       => $scheme( __( 'Plum', 'voltas-theme' ), array( '#4B2A5C', '#B49BC8', '#634873', '#F4EFF6', '#FFFFFF', '#231A28' ) ),
		)
	);
}

/**
 * The colours from the theme files (parent theme.json, then the child's), before any saved scheme.
 *
 * @return array<string,string> slug => hex.
 */
function volta_file_palette() {
	$out = array();
	foreach ( array_unique( array( get_template_directory(), get_stylesheet_directory() ) ) as $dir ) {
		$json = is_readable( $dir . '/theme.json' ) ? wp_json_file_decode( $dir . '/theme.json', array( 'associative' => true ) ) : null;
		if ( empty( $json['settings']['color']['palette'] ) ) {
			continue;
		}
		foreach ( (array) $json['settings']['color']['palette'] as $entry ) {
			if ( isset( $entry['slug'], $entry['color'] ) ) {
				$out[ $entry['slug'] ] = strtoupper( $entry['color'] );
			}
		}
	}
	return $out;
}

/**
 * The saved colours (from the setup wizard), or an empty array to use the theme files.
 *
 * @return array<string,string>
 */
function volta_saved_palette() {
	$saved = get_option( 'volta_palette', array() );
	if ( ! is_array( $saved ) ) {
		return array();
	}
	$out = array();
	foreach ( array_keys( volta_palette_slugs() ) as $slug ) {
		if ( ! empty( $saved[ $slug ] ) && sanitize_hex_color( $saved[ $slug ] ) ) {
			$out[ $slug ] = strtoupper( $saved[ $slug ] );
		}
	}
	return count( $out ) === count( volta_palette_slugs() ) ? $out : array();
}

/**
 * The colours in use now.
 *
 * @return array<string,string>
 */
function volta_current_palette() {
	$saved = volta_saved_palette();
	return $saved ? $saved : volta_file_palette();
}

/**
 * Lay the saved colours over theme.json (parent + child). Site Editor styles still win.
 *
 * @param WP_Theme_JSON_Data $theme_json Theme data.
 * @return WP_Theme_JSON_Data
 */
function volta_apply_saved_palette( $theme_json ) {
	$saved = volta_saved_palette();
	if ( ! $saved ) {
		return $theme_json;
	}
	$names   = volta_palette_slugs();
	$palette = array();
	foreach ( $saved as $slug => $hex ) {
		$palette[] = array(
			'slug'  => $slug,
			'name'  => $names[ $slug ],
			'color' => $hex,
		);
	}
	return $theme_json->update_with(
		array(
			'version'  => 3,
			'settings' => array( 'color' => array( 'palette' => $palette ) ),
		)
	);
}
add_filter( 'wp_theme_json_data_theme', 'volta_apply_saved_palette' );

/**
 * WCAG contrast ratio of two hex colours.
 *
 * @param string $a Hex colour.
 * @param string $b Hex colour.
 * @return float
 */
function volta_contrast_ratio( $a, $b ) {
	$lum = function ( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$rgb = array();
		foreach ( array( 0, 2, 4 ) as $i ) {
			$c     = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$rgb[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
	};
	$la = $lum( $a );
	$lb = $lum( $b );
	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * Plain-words warnings for colour pairs the theme uses that fall under WCAG AA (4.5:1).
 *
 * @param array<string,string> $c Palette.
 * @return string[]
 */
function volta_palette_warnings( $c ) {
	$pairs = array(
		array( 'base', 'primary', __( 'Light text on the primary colour (buttons, dark sections, the footer)', 'voltas-theme' ) ),
		array( 'base', 'accent', __( 'Light text on the accent colour', 'voltas-theme' ) ),
		array( 'contrast', 'base', __( 'Body text on the page background', 'voltas-theme' ) ),
		array( 'contrast', 'surface', __( 'Body text on light sections', 'voltas-theme' ) ),
		array( 'primary', 'base', __( 'Links and headings on the page background', 'voltas-theme' ) ),
		array( 'primary', 'surface', __( 'Buttons on dark sections (primary text on the surface colour)', 'voltas-theme' ) ),
	);
	$out = array();
	foreach ( $pairs as $pair ) {
		if ( empty( $c[ $pair[0] ] ) || empty( $c[ $pair[1] ] ) ) {
			continue;
		}
		$ratio = volta_contrast_ratio( $c[ $pair[0] ], $c[ $pair[1] ] );
		if ( $ratio < 4.5 ) {
			/* translators: 1: where the colours meet, 2: contrast ratio such as 3.2. */
			$out[] = sprintf( __( '%1$s is hard to read (contrast %2$s:1; it needs at least 4.5:1).', 'voltas-theme' ), $pair[2], number_format_i18n( $ratio, 1 ) );
		}
	}
	return $out;
}

/**
 * A colour scheme to pick: a small picture of a page in those colours, with its name.
 * Used by the setup wizard and the child theme maker.
 *
 * @param string               $value  Radio value.
 * @param string               $label  Name.
 * @param array<string,string> $c      Palette.
 * @param string               $chosen The chosen value.
 */
function volta_scheme_tile( $value, $label, $c, $chosen ) {
	$c  = array_merge( array_fill_keys( array_keys( volta_palette_slugs() ), '#FFFFFF' ), (array) $c );
	$id = 'vw-scheme-' . sanitize_html_class( $value );
	?>
	<div class="vw-tile">
		<input type="radio" class="vw-tile__input" name="scheme" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $value, $chosen ); ?>>
		<label for="<?php echo esc_attr( $id ); ?>" class="vw-tile__label">
			<span class="vw-mini" aria-hidden="true" style="<?php echo esc_attr( sprintf( '--p:%s;--s:%s;--a:%s;--su:%s;--b:%s;--c:%s', $c['primary'], $c['secondary'], $c['accent'], $c['surface'], $c['base'], $c['contrast'] ) ); ?>">
				<span class="vw-mini__bar"></span>
				<span class="vw-mini__hero"><span class="vw-mini__h"></span><span class="vw-mini__btn"></span></span>
				<span class="vw-mini__body"><span></span><span></span><span></span></span>
				<span class="vw-mini__foot"></span>
			</span>
			<span class="vw-tile__name"><?php echo esc_html( $label ); ?></span>
		</label>
	</div>
	<?php
}
