<?php
/**
 * Logo or site title.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="v-brand">
	<?php if ( has_custom_logo() ) : ?>
		<?php the_custom_logo(); /* Core output: always links to this site's home page. */ ?>
		<?php if ( is_front_page() ) : ?>
			<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
		<?php endif; ?>
	<?php else : ?>
		<?php $volta_title_tag = is_front_page() ? 'h1' : 'p'; ?>
		<<?php echo tag_escape( $volta_title_tag ); ?> class="v-brand__title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></<?php echo tag_escape( $volta_title_tag ); ?>>
		<?php if ( get_bloginfo( 'description' ) ) : ?>
			<p class="v-brand__tagline"><?php bloginfo( 'description' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</div>
