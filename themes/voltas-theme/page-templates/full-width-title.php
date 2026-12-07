<?php
/**
 * Template Name: Full width, with title
 * Template Post Type: page, post
 *
 * The page title at the top, then sections that run edge to edge. Sections set to "Full width", and top-level Group and Cover
 * blocks with a background colour, run edge to edge; their text stays a readable width.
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
			<header class="v-entry-header v-entry-header--wide">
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
	endwhile;
	?>
</main>
<?php
get_footer();
