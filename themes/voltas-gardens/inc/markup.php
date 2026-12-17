<?php
/**
 * Small helpers that write block markup for the patterns in /patterns, so every pattern
 * saves blocks the same way the block editor does.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block comment attributes as JSON, or '' when there are none.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function vg_attrs( array $attrs ) {
	return $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '';
}

/**
 * Join class names.
 *
 * @param string ...$classes Classes.
 * @return string
 */
function vg_class( ...$classes ) {
	return esc_attr( trim( implode( ' ', array_filter( $classes ) ) ) );
}

/**
 * Paragraph.
 *
 * @param string $html  Inner HTML (already escaped).
 * @param string $class Extra class.
 * @return string
 */
function vg_p( $html, $class = '' ) {
	$a = $class ? array( 'className' => $class ) : array();
	$c = $class ? ' class="' . vg_class( $class ) . '"' : '';
	return "<!-- wp:paragraph" . vg_attrs( $a ) . " -->\n<p{$c}>{$html}</p>\n<!-- /wp:paragraph -->\n";
}

/**
 * Heading.
 *
 * @param string $html  Inner HTML (already escaped).
 * @param int    $level 1 to 6.
 * @param string $class Extra class.
 * @return string
 */
function vg_h( $html, $level = 2, $class = '' ) {
	$a = array();
	if ( 2 !== $level ) {
		$a['level'] = $level;
	}
	if ( $class ) {
		$a['className'] = $class;
	}
	return "<!-- wp:heading" . vg_attrs( $a ) . " -->\n<h{$level} class=\"" . vg_class( 'wp-block-heading', $class ) . "\">{$html}</h{$level}>\n<!-- /wp:heading -->\n";
}

/**
 * List.
 *
 * @param string[] $items   Item HTML (already escaped).
 * @param bool     $ordered Numbered list.
 * @param string   $class   Extra class.
 * @return string
 */
function vg_list( array $items, $ordered = false, $class = '' ) {
	$a = array();
	if ( $ordered ) {
		$a['ordered'] = true;
	}
	if ( $class ) {
		$a['className'] = $class;
	}
	$tag = $ordered ? 'ol' : 'ul';
	$out = "<!-- wp:list" . vg_attrs( $a ) . " -->\n<{$tag} class=\"" . vg_class( 'wp-block-list', $class ) . "\">";
	foreach ( $items as $item ) {
		$out .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->";
	}
	return $out . "</{$tag}>\n<!-- /wp:list -->\n";
}

/**
 * A row of buttons.
 *
 * @param array $buttons Each: array( label, url, style ) where style is '', 'gold' or 'quiet'.
 * @return string
 */
function vg_buttons( array $buttons ) {
	$out = "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">";
	foreach ( $buttons as $b ) {
		$style = isset( $b[2] ) && $b[2] ? 'is-style-' . $b[2] : '';
		$a     = $style ? array( 'className' => $style ) : array();
		$out  .= "<!-- wp:button" . vg_attrs( $a ) . " -->\n<div class=\"" . vg_class( 'wp-block-button', $style ) . "\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . esc_url( $b[1] ) . "\">" . esc_html( $b[0] ) . "</a></div>\n<!-- /wp:button -->";
	}
	return $out . "</div>\n<!-- /wp:buttons -->\n";
}

/**
 * Image.
 *
 * @param string $src   Address.
 * @param string $alt   Alt text ('' for a decorative picture).
 * @param string $class Extra class.
 * @param string $link  Optional link.
 * @param int    $width Optional display width in pixels.
 * @return string
 */
function vg_image( $src, $alt = '', $class = '', $link = '', $width = 0 ) {
	$a = array( 'sizeSlug' => 'full', 'linkDestination' => $link ? 'custom' : 'none' );
	if ( $width ) {
		$a['width'] = $width . 'px';
	}
	if ( $class ) {
		$a['className'] = $class;
	}
	$style = $width ? ' style="width:' . (int) $width . 'px"' : '';
	$img   = '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '"' . $style . '/>';
	if ( $link ) {
		$img = '<a href="' . esc_url( $link ) . '">' . $img . '</a>';
	}
	$fig = vg_class( 'wp-block-image', 'size-full', $width ? 'is-resized' : '', $class );
	return "<!-- wp:image" . vg_attrs( $a ) . " -->\n<figure class=\"{$fig}\">{$img}</figure>\n<!-- /wp:image -->\n";
}

/**
 * Group (wrapper) block.
 *
 * @param string $inner  Inner block markup.
 * @param array  $attrs  Block attributes (className, align, tagName, layout…).
 * @return string
 */
function vg_group( $inner, array $attrs = array() ) {
	$attrs += array( 'layout' => array( 'type' => 'constrained' ) );
	$tag    = isset( $attrs['tagName'] ) ? $attrs['tagName'] : 'div';
	$align  = isset( $attrs['align'] ) ? 'align' . $attrs['align'] : '';
	$class  = vg_class( 'wp-block-group', $align, isset( $attrs['className'] ) ? $attrs['className'] : '' );
	$id     = isset( $attrs['anchor'] ) ? ' id="' . esc_attr( $attrs['anchor'] ) . '"' : '';
	return "<!-- wp:group" . vg_attrs( $attrs ) . " -->\n<{$tag}{$id} class=\"{$class}\">{$inner}</{$tag}>\n<!-- /wp:group -->\n";
}

/**
 * Columns.
 *
 * @param array  $columns Each: array( inner markup, column className ).
 * @param string $class   Extra class on the row.
 * @param bool   $center  Line columns up in the middle.
 * @return string
 */
function vg_columns( array $columns, $class = '', $center = false ) {
	$a = array( 'align' => 'wide' );
	if ( $center ) {
		$a['verticalAlignment'] = 'center';
	}
	if ( $class ) {
		$a['className'] = $class;
	}
	$out = "<!-- wp:columns" . vg_attrs( $a ) . " -->\n<div class=\"" . vg_class( 'wp-block-columns', 'alignwide', $center ? 'are-vertically-aligned-center' : '', $class ) . "\">";
	foreach ( $columns as $col ) {
		$ca = array();
		if ( $center ) {
			$ca['verticalAlignment'] = 'center';
		}
		if ( ! empty( $col[1] ) ) {
			$ca['className'] = $col[1];
		}
		$out .= "<!-- wp:column" . vg_attrs( $ca ) . " -->\n<div class=\"" . vg_class( 'wp-block-column', $center ? 'is-vertically-aligned-center' : '', isset( $col[1] ) ? $col[1] : '' ) . "\">{$col[0]}</div>\n<!-- /wp:column -->";
	}
	return $out . "</div>\n<!-- /wp:columns -->\n";
}

/**
 * Shortcode block.
 *
 * @param string $code The shortcode.
 * @return string
 */
function vg_shortcode( $code ) {
	return "<!-- wp:shortcode -->\n{$code}\n<!-- /wp:shortcode -->\n";
}

/**
 * A section of a page: full width, with the page's normal side padding.
 *
 * @param string $inner Inner markup.
 * @param string $class Extra class.
 * @return string
 */
function vg_section( $inner, $class = '' ) {
	return vg_group(
		$inner,
		array(
			'tagName'   => 'section',
			'align'     => 'full',
			'className' => trim( 'vg-section ' . $class ),
			'layout'    => array( 'type' => 'constrained', 'contentSize' => '1200px' ),
		)
	);
}

/**
 * The top of an inner page: a stitched tag line, the title and a short intro.
 *
 * @param string $tag   Tag line.
 * @param string $title Page heading.
 * @param string $intro Intro text (HTML, escaped).
 * @return string
 */
function vg_page_top( $tag, $title, $intro = '' ) {
	$inner = vg_p( esc_html( $tag ), 'vg-tag' ) . vg_h( esc_html( $title ), 1 ) . ( $intro ? vg_p( $intro ) : '' );
	return vg_section( $inner, 'vg-page-top' );
}

/**
 * A grid of stitched cards that wraps on its own on phones.
 *
 * @param string[] $cards Each card's inner markup.
 * @param string   $class Extra class on each card.
 * @return string
 */
function vg_card_grid( array $cards, $class = '' ) {
	$inner = '';
	foreach ( $cards as $card ) {
		$inner .= vg_group( $card, array( 'className' => trim( 'is-style-card ' . $class ), 'layout' => array( 'type' => 'default' ) ) );
	}
	return vg_group( $inner, array( 'className' => 'vg-grid', 'layout' => array( 'type' => 'grid', 'minimumColumnWidth' => '18rem' ) ) );
}
