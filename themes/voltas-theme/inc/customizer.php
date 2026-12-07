<?php
/**
 * Customizer: business details and layout options under one "Volta's Theme" panel.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sanitize a checkbox value.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function volta_sanitize_checkbox( $value ) {
	return (bool) $value;
}

/**
 * Sanitize the header layout choice.
 *
 * @param string $value Raw value.
 * @return string
 */
function volta_sanitize_header_layout( $value ) {
	return in_array( $value, array( 'centered', 'inline' ), true ) ? $value : 'centered';
}

/**
 * Register settings and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function volta_customize_register( $wp_customize ) {
	$business = volta_business_defaults();
	$layout   = volta_layout_defaults();

	$wp_customize->add_panel(
		'volta',
		array(
			'title'    => __( 'Site details & layout', 'voltas-theme' ),
			'priority' => 30,
		)
	);
	$wp_customize->add_section(
		'volta_business',
		array(
			'title'       => __( 'Contact details', 'voltas-theme' ),
			'description' => __( 'Shown in the top bar and the footer on every page.', 'voltas-theme' ),
			'panel'       => 'volta',
		)
	);
	$wp_customize->add_section(
		'volta_layout',
		array(
			'title' => __( 'Header & footer', 'voltas-theme' ),
			'panel' => 'volta',
		)
	);

	$fields = array(
		'phone'          => array( 'volta_business', __( 'Phone', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'email'          => array( 'volta_business', __( 'Email', 'voltas-theme' ), 'email', 'sanitize_email' ),
		'address_line1'  => array( 'volta_business', __( 'Address line 1', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'address_line2'  => array( 'volta_business', __( 'Address line 2', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'topbar_city'    => array( 'volta_business', __( 'Short location for the top bar', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'footer_heading' => array( 'volta_business', __( 'Footer heading', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'copyright_name' => array( 'volta_business', __( 'Copyright name (blank uses the site title)', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'copyright_text' => array( 'volta_business', __( 'Copyright line ({year} and {name} are filled in)', 'voltas-theme' ), 'text', 'sanitize_text_field' ),
		'show_topbar'    => array( 'volta_layout', __( 'Show the contact bar above the header', 'voltas-theme' ), 'checkbox', 'volta_sanitize_checkbox' ),
		'sticky_header'  => array( 'volta_layout', __( 'Keep the header at the top while scrolling', 'voltas-theme' ), 'checkbox', 'volta_sanitize_checkbox' ),
		'show_credit'    => array( 'volta_layout', __( 'Show "Website by Volta Rae" in the footer', 'voltas-theme' ), 'checkbox', 'volta_sanitize_checkbox' ),
		'show_map'       => array( 'volta_layout', __( 'Show an embedded Google map in the footer (loads content from Google; review your cookie notice first)', 'voltas-theme' ), 'checkbox', 'volta_sanitize_checkbox' ),
	);

	foreach ( $fields as $key => $field ) {
		$default = isset( $business[ $key ] ) ? $business[ $key ] : ( isset( $layout[ $key ] ) ? $layout[ $key ] : '' );
		$wp_customize->add_setting(
			'volta_' . $key,
			array(
				'default'           => $default,
				'sanitize_callback' => $field[3],
				'capability'        => 'edit_theme_options',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			'volta_' . $key,
			array(
				'label'   => $field[1],
				'section' => $field[0],
				'type'    => $field[2],
			)
		);
	}

	$wp_customize->add_setting(
		'volta_header_layout',
		array(
			'default'           => $layout['header_layout'],
			'sanitize_callback' => 'volta_sanitize_header_layout',
			'capability'        => 'edit_theme_options',
		)
	);
	$wp_customize->add_control(
		'volta_header_layout',
		array(
			'label'    => __( 'Header layout', 'voltas-theme' ),
			'section'  => 'volta_layout',
			'type'     => 'radio',
			'priority' => 1,
			'choices'  => array(
				'centered' => __( 'Logo centred above the menu', 'voltas-theme' ),
				'inline'   => __( 'Logo left, menu right', 'voltas-theme' ),
			),
		)
	);
}
add_action( 'customize_register', 'volta_customize_register' );
