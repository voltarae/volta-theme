<?php
/**
 * Single post.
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
				<div class="v-entry-meta"><?php volta_posted_on(); ?></div>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="entry-content" style="padding-bottom:0"><figure class="alignwide"><?php the_post_thumbnail( 'large' ); ?></figure></div>
			<?php endif; ?>
			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div>
		</article>
		<div class="v-post-list" style="padding-top:0">
			<?php
			the_post_navigation(
				array(
					'prev_text' => '&larr; %title',
					'next_text' => '%title &rarr;',
				)
			);
			?>
		</div>
		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</main>
<?php
get_footer();
