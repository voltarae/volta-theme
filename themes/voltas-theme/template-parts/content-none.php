<?php
/**
 * Nothing found.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="no-results">
	<h2><?php esc_html_e( 'Nothing found', 'voltas-theme' ); ?></h2>
	<p><?php esc_html_e( 'Try a different search.', 'voltas-theme' ); ?></p>
	<?php get_search_form(); ?>
</section>
