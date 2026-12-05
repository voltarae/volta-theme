<?php
/**
 * Fallback template: blog index, archives and anything without a more specific template.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="v-main" tabindex="-1">
	<?php if ( is_home() && ! is_front_page() ) : ?>
		<header class="v-archive-header"><h1 class="page-title"><?php single_post_title(); ?></h1></header>
	<?php elseif ( is_archive() ) : ?>
		<header class="v-archive-header">
			<?php volta_breadcrumbs(); ?>
			<?php the_archive_title( '<h1 class="page-title">', '</h1>' ); ?>
			<?php the_archive_description( '<div class="archive-description">', '</div>' ); ?>
		</header>
	<?php elseif ( is_search() ) : ?>
		<header class="v-archive-header">
			<h1 class="page-title">
				<?php
				/* translators: %s: search query. */
				printf( esc_html__( 'Search results for "%s"', 'voltas-theme' ), esc_html( get_search_query() ) );
				?>
			</h1>
		</header>
	<?php endif; ?>

	<div class="v-post-list">
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'summary' );
			endwhile;
			the_posts_pagination(
				array(
					'prev_text' => esc_html__( 'Newer', 'voltas-theme' ),
					'next_text' => esc_html__( 'Older', 'voltas-theme' ),
				)
			);
			?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
