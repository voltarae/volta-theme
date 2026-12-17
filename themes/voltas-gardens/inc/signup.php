<?php
/**
 * The email sign-up box, sent to a Kit form (kit.com, formerly ConvertKit).
 *
 * Put [gardens_signup] (or the "Email sign-up" pattern) on any page. Paste the form's
 * address from Kit into Appearance > Customize > Email sign-up. Until there is one,
 * visitors see nothing and signed-in editors see a note saying what to paste.
 *
 * The form posts straight to Kit with no script, so it works with page caching. Kit
 * shows its own thank-you page (or the one set on the form in Kit) and sends any
 * confirmation email.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings in Appearance > Customize > Email sign-up.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function voltas_gardens_signup_customizer( $wp_customize ) {
	$wp_customize->add_section(
		'vg_signup',
		array(
			'title'       => __( 'Email sign-up', 'voltas-gardens' ),
			'description' => __( 'In Kit, open your form, choose Publish, then HTML, and copy the address after action=" (it looks like https://app.kit.com/forms/1234567/subscriptions). Paste it here.', 'voltas-gardens' ),
			'priority'    => 160,
		)
	);
	$wp_customize->add_setting(
		'vg_kit_action',
		array(
			'default'           => '',
			'sanitize_callback' => 'voltas_gardens_clean_kit_action',
		)
	);
	$wp_customize->add_control(
		'vg_kit_action',
		array(
			'section' => 'vg_signup',
			'label'   => __( 'Kit form address', 'voltas-gardens' ),
			'type'    => 'url',
		)
	);
	$wp_customize->add_setting(
		'vg_signup_button',
		array(
			'default'           => __( 'Join the list', 'voltas-gardens' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'vg_signup_button',
		array(
			'section' => 'vg_signup',
			'label'   => __( 'Button words', 'voltas-gardens' ),
			'type'    => 'text',
		)
	);
}
add_action( 'customize_register', 'voltas_gardens_signup_customizer' );

/**
 * Keep only a real Kit form address.
 *
 * @param string $value What was pasted.
 * @return string The address, or '' if it isn't a Kit form address.
 */
function voltas_gardens_clean_kit_action( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '#^https://app\.(kit|convertkit)\.com/forms/(\d+)/subscriptions/?$#', $value ) ) {
		return esc_url_raw( $value );
	}
	if ( preg_match( '#^\d{4,}$#', $value ) ) { // Just the form number.
		return 'https://app.kit.com/forms/' . $value . '/subscriptions';
	}
	return '';
}

/**
 * [gardens_signup] — the sign-up form.
 *
 * @return string HTML.
 */
function voltas_gardens_signup_shortcode() {
	static $count = 0;
	$action = voltas_gardens_clean_kit_action( (string) get_theme_mod( 'vg_kit_action', '' ) );

	if ( '' === $action ) {
		if ( current_user_can( 'edit_theme_options' ) ) {
			return '<p class="vg-signup-missing"><strong>' . esc_html__( 'The sign-up box needs your Kit form.', 'voltas-gardens' ) . '</strong> '
				. esc_html__( 'Paste its address in Appearance > Customize > Email sign-up. Only people signed in to the site see this note.', 'voltas-gardens' ) . '</p>';
		}
		return '';
	}

	++$count;
	$id     = 'vg-signup-email-' . $count;
	$button = (string) get_theme_mod( 'vg_signup_button', __( 'Join the list', 'voltas-gardens' ) );

	return '<form class="vg-signup" action="' . esc_url( $action ) . '" method="post">'
		. '<label for="' . esc_attr( $id ) . '">' . esc_html__( 'Email', 'voltas-gardens' ) . '</label>'
		. '<input id="' . esc_attr( $id ) . '" type="email" name="email_address" autocomplete="email" required>'
		. '<div class="wp-block-button"><button class="wp-block-button__link wp-element-button" type="submit">' . esc_html( $button ) . '</button></div>'
		. '</form>';
}
add_shortcode( 'gardens_signup', 'voltas_gardens_signup_shortcode' );
