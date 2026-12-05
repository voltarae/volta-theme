<?php
/**
 * Default page template: page title, then the content.
 *
 * Choose "Full width, no title" under Page Attributes / Template for pages that
 * start with their own hero or header section.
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
			<header class="v-entry-header">
				<?php volta_breadcrumbs(); ?>
				<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
			</header>
			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</main>
<?php
get_footer();
