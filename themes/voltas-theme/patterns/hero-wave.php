<?php
/**
 * Title: Hero with a wave
 * Slug: voltas-theme/hero-wave
 * Categories: volta
 * Description: A brand-colour welcome with a wave along its bottom edge.
 * Viewport Width: 1280
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","backgroundColor":"primary","textColor":"surface","className":"v-div-bottom-wave","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","left":"var:preset|spacing|40","right":"var:preset|spacing|40"}}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull v-div-bottom-wave has-surface-color has-primary-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-right:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)"><!-- wp:heading {"textAlign":"center","level":1,"textColor":"surface","fontSize":"xx-large"} -->
<h1 class="wp-block-heading has-text-align-center has-surface-color has-text-color has-xx-large-font-size"><?php esc_html_e( 'Headline for this page', 'voltas-theme' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","textColor":"surface","fontSize":"medium"} -->
<p class="has-text-align-center has-surface-color has-text-color has-medium-font-size"><?php esc_html_e( 'A short supporting sentence that says who this is for and why it matters.', 'voltas-theme' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"surface","textColor":"primary"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-primary-color has-surface-background-color has-text-color has-background wp-element-button" href="#"><?php esc_html_e( 'Get in touch', 'voltas-theme' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->
