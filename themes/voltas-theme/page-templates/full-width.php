<?php
/**
 * Template Name: Full width, no title
 * Template Post Type: page
 *
 * For pages whose content starts with its own hero or header section
 * (Home, About, Services). Sections set to "Full width" run edge to edge.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="v-main" tabindex="-1">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
		</article>
		<?php
	endwhile;
	?>
</main>
<?php
get_footer();
