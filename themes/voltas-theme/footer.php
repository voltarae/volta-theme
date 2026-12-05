<?php
/**
 * Site footer.
 *
 * Hooks: volta_before_footer, volta_after_footer (inside <footer>), volta_before_body_end.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;
?>

<footer class="v-footer">
	<?php
	do_action( 'volta_before_footer' );
	if ( volta_feature( 'footer-contact' ) ) {
		get_template_part( 'template-parts/footer/contact' );
	}
	get_template_part( 'template-parts/footer/bottom' );
	do_action( 'volta_after_footer' );
	?>
</footer>

<?php do_action( 'volta_before_body_end' ); ?>
<?php wp_footer(); ?>
</body>
</html>
