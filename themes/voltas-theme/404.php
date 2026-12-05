<?php
/**
 * Not found.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="v-main" tabindex="-1">
	<div class="v-not-found">
		<h1><?php esc_html_e( 'We couldn’t find that page', 'voltas-theme' ); ?></h1>
		<p><?php esc_html_e( 'The page may have moved. Try the menu above, search below, or head back to the home page.', 'voltas-theme' ); ?></p>
		<?php get_search_form(); ?>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the home page', 'voltas-theme' ); ?></a></p>
	</div>
</main>
<?php
get_footer();
