<?php
/**
 * Site style: page widths, boxed layout and button shape.
 *
 * Set in Appearance > Customize > Site details & layout > Site style (and in the setup's
 * "Look" step). Widths and buttons are laid over theme.json, so the editor shows the same
 * thing as the site. A child theme sets its own starting values with volta_layout_defaults.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Button shapes: label and corner radius.
 *
 * @return array<string,array{0:string,1:string}>
 */
function volta_button_shapes() {
	return array(
		''        => array( __( 'As the theme sets it', 'voltas-theme' ), '' ),
		'square'  => array( __( 'Square corners', 'voltas-theme' ), '0' ),
		'rounded' => array( __( 'Rounded corners', 'voltas-theme' ), '8px' ),
		'pill'    => array( __( 'Pill', 'voltas-theme' ), '999px' ),
	);
}

/**
 * A width setting in pixels, within limits, or 0 to keep the theme's.
 *
 * @param mixed $value Raw value.
 * @param int   $min   Smallest.
 * @param int   $max   Largest.
 * @return int
 */
function volta_width_value( $value, $min, $max ) {
	$value = absint( $value );
	return $value ? max( $min, min( $max, $value ) ) : 0;
}

/**
 * Lay the style settings over theme.json.
 *
 * @param WP_Theme_JSON_Data $theme_json Theme data.
 * @return WP_Theme_JSON_Data
 */
function volta_apply_style_options( $theme_json ) {
	$data    = array( 'version' => 3 );
	$content = volta_width_value( volta_option( 'content_width' ), 560, 1000 );
	$wide    = volta_width_value( volta_option( 'site_width' ), 900, 1800 );
	if ( $content ) {
		$data['settings']['layout']['contentSize'] = $content . 'px';
	}
	if ( $wide ) {
		$data['settings']['layout']['wideSize'] = max( $wide, $content ) . 'px';
	}
	$shapes = volta_button_shapes();
	$shape  = (string) volta_option( 'button_shape' );
	if ( '' !== $shape && isset( $shapes[ $shape ] ) ) {
		$data['styles']['elements']['button']['border']['radius'] = $shapes[ $shape ][1];
	}
	$case = (string) volta_option( 'button_case' );
	if ( 'normal' === $case ) {
		$data['styles']['elements']['button']['typography']['textTransform'] = 'none';
		$data['styles']['elements']['button']['typography']['letterSpacing'] = '0.01em';
	}
	return count( $data ) > 1 ? $theme_json->update_with( $data ) : $theme_json;
}
add_filter( 'wp_theme_json_data_theme', 'volta_apply_style_options', 11 );

/**
 * Body classes for the boxed layout.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function volta_style_body_classes( $classes ) {
	if ( 'boxed' === volta_option( 'site_layout' ) ) {
		$classes[] = 'v-boxed';
	}
	return $classes;
}
add_filter( 'body_class', 'volta_style_body_classes' );

/**
 * Customizer: Site style.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function volta_style_customize( $wp_customize ) {
	$wp_customize->add_section(
		'volta_style',
		array(
			'title'       => __( 'Site style', 'voltas-theme' ),
			'description' => __( 'Page widths, a boxed layout and the shape of buttons. Leave a width empty to keep the theme\'s.', 'voltas-theme' ),
			'panel'       => 'volta',
		)
	);
	$defaults = volta_layout_defaults();
	$add      = function ( $key, $args, $sanitize ) use ( $wp_customize, $defaults ) {
		$wp_customize->add_setting(
			'volta_' . $key,
			array(
				'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
				'sanitize_callback' => $sanitize,
				'capability'        => 'edit_theme_options',
			)
		);
		$wp_customize->add_control( 'volta_' . $key, array_merge( array( 'section' => 'volta_style' ), $args ) );
	};
	$add(
		'site_width',
		array(
			'label'       => __( 'Site width (pixels)', 'voltas-theme' ),
			'description' => __( 'The widest sections, header and footer. Usually 1100 to 1400.', 'voltas-theme' ),
			'type'        => 'number',
			'input_attrs' => array(
				'min'         => 900,
				'max'         => 1800,
				'step'        => 10,
				'placeholder' => '1200',
			),
		),
		'volta_sanitize_width'
	);
	$add(
		'content_width',
		array(
			'label'       => __( 'Text width (pixels)', 'voltas-theme' ),
			'description' => __( 'Paragraphs read best at 650 to 800.', 'voltas-theme' ),
			'type'        => 'number',
			'input_attrs' => array(
				'min'         => 560,
				'max'         => 1000,
				'step'        => 10,
				'placeholder' => '760',
			),
		),
		'volta_sanitize_width'
	);
	$add(
		'site_layout',
		array(
			'label'   => __( 'Layout', 'voltas-theme' ),
			'type'    => 'radio',
			'choices' => array(
				'wide'  => __( 'Wide: sections run to the edges of the screen', 'voltas-theme' ),
				'boxed' => __( 'Boxed: the site sits in a box on a coloured background', 'voltas-theme' ),
			),
		),
		'volta_sanitize_site_layout'
	);
	$shapes = array();
	foreach ( volta_button_shapes() as $key => $shape ) {
		$shapes[ $key ] = $shape[0];
	}
	$add(
		'button_shape',
		array(
			'label'   => __( 'Buttons', 'voltas-theme' ),
			'type'    => 'select',
			'choices' => $shapes,
		),
		'volta_sanitize_button_shape'
	);
	$add(
		'button_case',
		array(
			'label'   => __( 'Button text', 'voltas-theme' ),
			'type'    => 'select',
			'choices' => array(
				''       => __( 'CAPITALS (the theme\'s look)', 'voltas-theme' ),
				'normal' => __( 'Normal case', 'voltas-theme' ),
			),
		),
		'volta_sanitize_button_case'
	);
}
add_action( 'customize_register', 'volta_style_customize', 20 );

/**
 * Sanitize a width.
 *
 * @param mixed $value Raw.
 * @return string
 */
function volta_sanitize_width( $value ) {
	$value = absint( $value );
	return $value ? (string) $value : '';
}

/**
 * Sanitize the layout.
 *
 * @param string $value Raw.
 * @return string
 */
function volta_sanitize_site_layout( $value ) {
	return 'boxed' === $value ? 'boxed' : 'wide';
}

/**
 * Sanitize the button shape.
 *
 * @param string $value Raw.
 * @return string
 */
function volta_sanitize_button_shape( $value ) {
	return array_key_exists( (string) $value, volta_button_shapes() ) ? (string) $value : '';
}

/**
 * Sanitize the button case.
 *
 * @param string $value Raw.
 * @return string
 */
function volta_sanitize_button_case( $value ) {
	return 'normal' === $value ? 'normal' : '';
}
