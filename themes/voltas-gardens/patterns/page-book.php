<?php
/**
 * Title: Page: Book
 * Slug: voltas-gardens/page-book
 * Categories: voltas-gardens
 * Viewport Width: 1280
 * Description: The booking form for talks, walks, garden design and anything else.
 *
 * @package VoltasGardens
 */

defined( 'ABSPATH' ) || exit;

$vg_form = '[form_keeper name="Booking" fields="What can I help with?*:radio(Talk or walk|Garden design|Plants or products|Something else), Your name*, +Email*:email, Group or organization, +City or area*, Date you have in mind:date, +How many people?:select(Under 20|20 to 50|50 to 150|Over 150), Tell me a little more:textarea" button="Send" subject="New request from gardens.voltarae.com" success="Thanks! Your note is on its way to Volta."]';

echo vg_page_top( __( 'get in touch', 'voltas-gardens' ), __( 'Book a talk or plan a garden', 'voltas-gardens' ), esc_html__( "Fill this in and I'll get back to you. You can also email info@voltarae.com.", 'voltas-gardens' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
echo vg_section( vg_group( vg_shortcode( $vg_form ), array( 'className' => 'is-style-card vg-form-card', 'layout' => array( 'type' => 'default' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
