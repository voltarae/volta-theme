<?php
/**
 * Template Name: Blank canvas (no header or footer)
 * Template Post Type: page, post
 *
 * Only the page's own content, edge to edge: for landing pages, coming-soon pages and
 * campaigns. Build the whole page in the editor, including a way back to the site.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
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
<?php do_action( 'volta_before_body_end' ); ?>
<?php wp_footer(); ?>
</body>
</html>
