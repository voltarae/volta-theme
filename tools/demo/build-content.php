<?php
/**
 * Fills a throwaway WordPress with the demo site: Starla's Snack Shack.
 *
 * Run from the command line on a fresh install with Volta's Theme and the child theme:
 *   WP_ROOT=/path/to/wordpress php tools/demo/build-content.php http://127.0.0.1:8899
 * Then tools/demo/export.sh turns it into the static site in demo/.
 *
 * @package VoltasTheme
 */

// phpcs:ignoreFile -- a command-line build script, never loaded by the theme.

$_SERVER['HTTP_HOST'] = parse_url( $argv[1] ?? 'http://127.0.0.1:8899', PHP_URL_HOST ) . ':' . ( parse_url( $argv[1] ?? 'http://127.0.0.1:8899', PHP_URL_PORT ) ?: 80 );
require getenv( 'WP_ROOT' ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

switch_theme( 'voltas-theme-child' );
update_option( 'blogname', "Starla's Snack Shack" );
update_option( 'blogdescription', 'Snacks from the stars' );
update_option( 'volta_setup', array( 'done' => array( 'site', 'look', 'contact', 'pages', 'wordpress', 'branding', 'done' ), 'dismissed' => true ), false );
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
foreach ( array(
	'phone'         => '555-0142',
	'email'         => 'hello@example.com',
	'address_line1' => 'Dock 3, Orbit Lane',
	'address_line2' => 'Moon Base One',
	'topbar_city'   => 'Open every orbit, 8 till late',
	'show_topbar'   => true,
) as $k => $v ) {
	set_theme_mod( 'volta_' . $k, $v );
}
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'numberposts' => -1, 'post_status' => 'any' ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}

/* Pictures: Starla and the menu, with a short title (the lightbox button) and a long description (alt). */
$child = get_stylesheet_directory();
$up    = wp_upload_dir();
$media = array();
$pics  = array(
	'starla'            => array( 'Starla', 'Starla the star bot, a round teal pixel-art robot with a gold star antenna, big glowing eyes and a smile, waving one arm.', '' ),
	'starla-eat'        => array( 'Starla at snack time', 'Starla the teal pixel-art robot with her eyes squeezed shut in delight, holding a snack up to her open mouth.', '' ),
	'cosmo-cookie'      => array( 'Cosmo Cookie', 'A round golden cookie dotted with chocolate chips, with a twinkling white star of sugar in the middle.', 'Cosmo Cookie: golden, chewy, with a twinkle of star sugar. 3 credits.' ),
	'moon-cheese'       => array( 'Moon Cheese', 'A pale yellow wedge of cheese speckled with orange crater spots.', 'Moon Cheese: a wedge of crater-speckled cheddar. 4 credits.' ),
	'nebula-noodles'    => array( 'Nebula Noodles', 'A violet bowl of yellow noodles with pale blue steam rising in pixel puffs.', 'Nebula Noodles: hot, violet and slurpable. 6 credits.' ),
	'rocket-pop'        => array( 'Rocket Pop', 'An ice pop in three stripes, red, white and blue, on a stick.', 'Rocket Pop: three flavours, frozen for lift-off. 2 credits.' ),
	'pixel-pizza'       => array( 'Pixel Pizza', 'A triangle slice of pizza with an orange crust and square red pepperoni.', 'Pixel Pizza: square pepperoni on a crisp crust. 5 credits.' ),
	'quark-cracker'     => array( 'Quark Cracker', 'A square golden cracker with rows of little holes.', 'Quark Cracker: crunchy, salty, holes in perfect rows. 2 credits.' ),
	'hero-sandwich'     => array( 'Hero Sandwich', 'A tall sandwich stacked with lettuce, tomato and filling between two golden slices of bread.', 'Hero Sandwich: stacked tall enough for a long flight. 7 credits.' ),
	'countdown-cupcake' => array( 'Countdown Cupcake', 'A cupcake with swirls of pink frosting, a striped wrapper and one lit candle on top.', 'Countdown Cupcake: pink frosting and a candle for launch day. 4 credits.' ),
);
foreach ( $pics as $slug => $p ) {
	$dest = $up['path'] . '/' . $slug . '.svg';
	copy( $child . '/assets/images/' . $slug . '.svg', $dest );
	$id = wp_insert_attachment(
		array(
			'post_title'     => $p[0],
			'post_excerpt'   => $p[2],
			'post_mime_type' => 'image/svg+xml',
			'post_status'    => 'inherit',
			'guid'           => $up['url'] . '/' . $slug . '.svg',
		),
		$dest
	);
	update_post_meta( $id, '_wp_attachment_image_alt', $p[1] );
	update_post_meta( $id, '_wp_attachment_metadata', array( 'width' => 512, 'height' => 512, 'file' => ltrim( $up['subdir'] . '/' . $slug . '.svg', '/' ) ) );
	$media[ $slug ] = array( 'id' => $id, 'url' => $up['url'] . '/' . $slug . '.svg', 'title' => $p[0], 'alt' => $p[1], 'caption' => $p[2] );
}

$img = function ( $slug, $class = 'is-style-pixel', $caption = false ) use ( $media ) {
	$m   = $media[ $slug ];
	$cap = $caption && $m['caption'] ? '<figcaption class="wp-element-caption">' . esc_html( $m['caption'] ) . '</figcaption>' : '';
	return '<!-- wp:image {"id":' . $m['id'] . ',"sizeSlug":"full","linkDestination":"none","className":"' . $class . '"} -->'
		. '<figure class="wp-block-image size-full ' . $class . '"><img src="' . esc_url( $m['url'] ) . '" alt="' . esc_attr( $m['alt'] ) . '" class="wp-image-' . $m['id'] . '"/>' . $cap . '</figure><!-- /wp:image -->';
};
$h = function ( $text, $level = 2, $extra = '' ) {
	$attrs = 2 === $level ? '' : '{"level":' . $level . '}';
	return '<!-- wp:heading ' . $attrs . ' --><h' . $level . ' class="wp-block-heading' . $extra . '">' . $text . '</h' . $level . '><!-- /wp:heading -->';
};
$p = function ( $text, $class = '' ) {
	return '<!-- wp:paragraph' . ( $class ? ' {"className":"' . $class . '"}' : '' ) . ' --><p' . ( $class ? ' class="' . $class . '"' : '' ) . '>' . $text . '</p><!-- /wp:paragraph -->';
};
$buttons = function ( $list ) {
	$out = '<!-- wp:buttons --><div class="wp-block-buttons">';
	foreach ( $list as $b ) {
		$cls  = isset( $b[2] ) ? ' ' . $b[2] : '';
		$out .= '<!-- wp:button' . ( $cls ? ' {"className":"' . trim( $cls ) . '"}' : '' ) . ' --><div class="wp-block-button' . $cls . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $b[1] ) . '">' . $b[0] . '</a></div><!-- /wp:button -->';
	}
	return $out . '</div><!-- /wp:buttons -->';
};
$section = function ( $inner, $bg, $class = '', $text = '' ) {
	$tc = $text ? ',"textColor":"' . $text . '"' : '';
	$tt = $text ? ' has-' . $text . '-color has-text-color' : '';
	return '<!-- wp:group {"tagName":"section","align":"full","backgroundColor":"' . $bg . '"' . $tc . ',"className":"' . $class . '","layout":{"type":"constrained"}} -->'
		. '<section class="wp-block-group alignfull ' . $class . $tt . ' has-' . $bg . '-background-color has-background">' . $inner . '</section><!-- /wp:group -->';
};
$gallery = function ( $slugs, $cols ) use ( $img ) {
	$out = '<!-- wp:gallery {"columns":' . $cols . ',"linkTo":"none","align":"wide","className":"v-lightbox"} --><figure class="wp-block-gallery alignwide has-nested-images columns-' . $cols . ' v-lightbox">';
	foreach ( $slugs as $s ) {
		$out .= $img( $s, 'is-style-pixel', true );
	}
	return $out . '</figure><!-- /wp:gallery -->';
};
$columns = function ( $a, $b ) {
	return '<!-- wp:columns {"verticalAlignment":"center","align":"wide"} --><div class="wp-block-columns alignwide are-vertically-aligned-center">'
		. '<!-- wp:column {"verticalAlignment":"center"} --><div class="wp-block-column is-vertically-aligned-center">' . $a . '</div><!-- /wp:column -->'
		. '<!-- wp:column {"verticalAlignment":"center"} --><div class="wp-block-column is-vertically-aligned-center">' . $b . '</div><!-- /wp:column -->'
		. '</div><!-- /wp:columns -->';
};
$slide = function ( $bg, $title, $text ) {
	return '<!-- wp:voltas-theme/slide --><div class="wp-block-voltas-theme-slide v-slide">'
		. '<!-- wp:group {"backgroundColor":"' . $bg . '","textColor":"base","className":"v-pad-lg","layout":{"type":"constrained"}} --><div class="wp-block-group v-pad-lg has-base-color has-text-color has-' . $bg . '-background-color has-background">'
		. '<!-- wp:heading {"textAlign":"center"} --><h3 class="wp-block-heading has-text-align-center">' . $title . '</h3><!-- /wp:heading -->'
		. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . $text . '</p><!-- /wp:paragraph -->'
		. '</div><!-- /wp:group --></div><!-- /wp:voltas-theme/slide -->';
};
$slider = function ( $label, $slides ) {
	return '<!-- wp:voltas-theme/slider {"label":"' . $label . '","align":"wide"} --><section class="wp-block-voltas-theme-slider alignwide v-slider" aria-roledescription="carousel" aria-label="' . esc_attr( $label ) . '" data-per-view="1" data-dots="1" style="--v-per-view:1"><div class="v-slider__track" tabindex="0">'
		. implode( '', $slides ) . '</div></section><!-- /wp:voltas-theme/slider -->';
};
$quote = function ( $text, $who ) {
	return '<!-- wp:voltas-theme/slide --><div class="wp-block-voltas-theme-slide v-slide"><!-- wp:quote {"className":"v-quote"} --><blockquote class="wp-block-quote v-quote"><!-- wp:paragraph --><p>“' . $text . '”</p><!-- /wp:paragraph --><cite>' . $who . '</cite></blockquote><!-- /wp:quote --></div><!-- /wp:voltas-theme/slide -->';
};

$home = $section(
	$columns(
		$h( 'Snacks from the stars', 1 ) . $p( 'Starla runs the friendliest snack bar in orbit: cookies with a twinkle, noodles from a nebula and ice pops built for lift-off.', 'has-large-font-size' ) . $buttons( array( array( 'See the menu', home_url( '/menu/' ) ), array( 'Find the Shack', home_url( '/contact/' ), 'is-style-outline' ) ) ),
		$img( 'starla', 'is-style-pixel aligncenter v-hero-bot' )
	),
	'primary',
	'v-pad-lg v-div-bottom-wave v-div-c-bottom-surface',
	'base'
)
. $section(
	$h( "Today's specials", 2, ' has-text-align-center' ) . $p( 'Tap a snack to see it big. Each one is named from its picture\'s title, so a screen reader hears "Enlarge: Cosmo Cookie", not the whole description.', 'has-text-align-center' ) . $gallery( array( 'cosmo-cookie', 'nebula-noodles', 'rocket-pop', 'countdown-cupcake' ), 4 ),
	'surface',
	'v-pad-md'
)
. $section(
	$h( 'Deals this orbit', 2, ' has-text-align-center' ) . $slider(
		'Deals this orbit',
		array(
			$slide( 'primary', 'Two-for-Tuesday Rocket Pops', 'Buy one, get one for your co-pilot.' ),
			$slide( 'accent', 'Launch-day cupcakes', 'Order a dozen Countdown Cupcakes a day ahead and we light the candles for you.' ),
			$slide( 'contrast', 'Study snacks', 'Learning something new? Starla packs a snack box for every skill you light up.' ),
		)
	),
	'base',
	'v-pad-md'
)
. $section(
	$columns(
		$img( 'starla-eat', 'is-style-pixel aligncenter v-hero-bot' ),
		$h( 'Meet Starla' ) . $p( 'Starla is the star bot from <a href="https://voltarae.github.io/goal-galaxy/">Starmatic</a>, a free learning game. When she isn\'t guiding players through their sky of skills, she\'s here behind the counter.' ) . '<!-- wp:list {"className":"is-style-checklist"} --><ul class="wp-block-list is-style-checklist"><!-- wp:list-item --><li>Every snack made to order</li><!-- /wp:list-item --><!-- wp:list-item --><li>Gluten-free crackers and dairy-free pops</li><!-- /wp:list-item --><!-- wp:list-item --><li>Free refills on starlight lemonade</li><!-- /wp:list-item --></ul><!-- /wp:list -->'
	),
	'surface',
	'v-pad-md v-div-top-curve'
)
. $section(
	$h( 'Kind words from the crew', 2, ' has-text-align-center' ) . $slider(
		'Reviews',
		array(
			$quote( 'The Nebula Noodles got me through a twelve-hour shift on the night watch.', 'Pilot Juniper, cargo run 7' ),
			$quote( 'My kids learn a new word every visit. Starla quizzes them while the pizza bakes.', 'Ray, a regular since launch' ),
			$quote( 'Best Moon Cheese this side of the asteroid belt. I am not exaggerating.', 'Dr. Ortiz, crater survey team' ),
		)
	),
	'base',
	'v-pad-md'
)
. $section(
	$h( 'Hungry? Docking is free.', 2, ' has-text-align-center' ) . $p( 'Open every orbit, 8 till late. Order ahead for big crews.', 'has-text-align-center' ) . '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( home_url( '/contact/' ) ) . '">Order ahead</a></div><!-- /wp:button --></div><!-- /wp:buttons -->',
	'accent',
	'v-pad-lg v-div-top-zigzag v-div-c-top-base',
	'base'
);

$menu = $p( 'Every snack is drawn by hand, pixel by pixel, and made to order. Prices are in station credits. Tap any picture to see it big; use the arrow keys or swipe to look through the rest.', 'has-large-font-size' )
	. $gallery( array( 'cosmo-cookie', 'moon-cheese', 'nebula-noodles', 'rocket-pop', 'pixel-pizza', 'quark-cracker', 'hero-sandwich', 'countdown-cupcake' ), 4 )
	. $h( 'Allergies' ) . $p( 'Tell Starla at the counter. Every snack has its ingredients on a card, in large print and in braille.' );

$div = function ( $bg, $tc, $cls, $text, $note ) use ( $h, $p ) {
	$t  = $tc ? ' has-' . $tc . '-color has-text-color' : '';
	$tj = $tc ? ',"textColor":"' . $tc . '"' : '';
	return '<!-- wp:group {"align":"full","backgroundColor":"' . $bg . '"' . $tj . ',"className":"v-pad-md ' . $cls . '","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull v-pad-md ' . $cls . $t . ' has-' . $bg . '-background-color has-background">'
		. '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">' . $text . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center"><code>' . $note . '</code></p><!-- /wp:paragraph --></div><!-- /wp:group -->';
};
$shapes = $div( 'surface', '', 'v-div-top-arch v-div-bottom-wave v-div-c-bottom-primary', 'Arch on top, wave below', 'Top: Arch · Bottom: Wave in Primary' )
	. $div( 'primary', 'base', 'v-div-bottom-layers', 'Layered waves', 'Bottom: Layered waves' )
	. $div( 'base', '', 'v-div-bottom-curve v-div-c-bottom-accent', 'Curve', 'Bottom: Curve in Accent' )
	. $div( 'accent', 'base', 'v-div-bottom-slant v-div-c-bottom-surface v-div-flip', 'Slant, mirrored', 'Bottom: Slant in Surface, mirrored' )
	. $div( 'surface', '', 'v-div-bottom-zigzag v-div-c-bottom-primary v-div-sm', 'Zigzag, small', 'Bottom: Zigzag in Primary, small' )
	. $div( 'primary', 'base', 'v-div-bottom-triangle v-shadow-soft', 'Arrow', 'Bottom: Arrow' )
	. $div( 'base', '', 'v-inner-narrow', 'A narrow section', 'Section › Content width: Narrow' );

$about = $columns(
	$img( 'starla', 'is-style-pixel aligncenter' ),
	$p( 'Starla\'s Snack Shack is a pretend business: the example site for <a href="https://github.com/voltarae/volta-theme">Volta\'s Theme</a>, a free, accessibility-first WordPress theme by <a href="https://voltarae.com/">Volta Rae</a>.' )
	. $p( 'Everything on these pages is built with ordinary WordPress blocks and the theme\'s own extras: section shapes, the slider, the lightbox gallery, and colour schemes picked in the setup wizard. No page builder.' )
	. $buttons( array( array( 'Get the theme', 'https://github.com/voltarae/volta-theme/releases/latest' ) ) )
);

$contact = $p( 'Dock 3, Orbit Lane<br>Moon Base One<br>555-0142 · hello@example.com' ) . $p( 'Open every orbit, 8 till late. Order ahead for crews of ten or more and Starla will have it waiting at the airlock.' ) . $p( '<em>This is a demo site, so there\'s no form here. On a real site, add your form plugin\'s block.</em>' );

$access = $p( 'Starla\'s Snack Shack aims to meet WCAG 2.2 AA. The pages are checked with axe, keyboard only, and a screen reader. Every picture has a description; the gallery\'s buttons use each picture\'s short title; colours pass contrast checks; and motion is turned off for people who ask their device for less.' ) . $p( 'Found something hard to use? Volta\'s Theme is open source: <a href="https://github.com/voltarae/volta-theme/issues">tell us on GitHub</a>.' );

$pages = array(
	'home'          => array( 'Home', $home, 'page-templates/full-width.php' ),
	'menu'          => array( 'Menu', $menu, 'page-templates/full-width-title.php' ),
	'about'         => array( 'About', $about, '' ),
	'section-shapes' => array( 'Section shapes', $shapes, 'page-templates/full-width-title.php' ),
	'contact'       => array( 'Contact', $contact, '' ),
	'news'          => array( 'News', '', '' ),
	'accessibility' => array( 'Accessibility', $access, '' ),
);
$ids = array();
$n   = 0;
foreach ( $pages as $slug => $pg ) {
	$ids[ $slug ] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $pg[0], 'post_name' => $slug, 'post_content' => $pg[1], 'menu_order' => $n++, 'comment_status' => 'closed' ) );
	if ( $pg[2] ) {
		update_post_meta( $ids[ $slug ], '_wp_page_template', $pg[2] );
	}
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );
update_option( 'page_for_posts', $ids['news'] );
update_option( 'default_comment_status', 'closed' );
wp_insert_post(
	array(
		'post_status'    => 'publish',
		'post_title'     => 'Countdown Cupcakes are back',
		'post_name'      => 'countdown-cupcakes-are-back',
		'post_content'   => $p( 'Pink frosting, striped wrappers, and one candle each for launch day. Order a dozen a day ahead and we light them for you.' ) . $img( 'countdown-cupcake', 'is-style-pixel aligncenter' ),
		'comment_status' => 'closed',
		'post_date'      => '2026-12-01 09:00:00',
	)
);

foreach ( array( 'primary-menu' => array( 'Main menu', array( 'menu', 'about', 'section-shapes', 'news', 'contact' ) ), 'footer-menu' => array( 'Footer menu', array( 'accessibility' ) ) ) as $loc => $m ) {
	$menu_id = wp_create_nav_menu( $m[0] );
	foreach ( $m[1] as $slug ) {
		wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-object-id' => $ids[ $slug ], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
	}
	$locs         = get_theme_mod( 'nav_menu_locations', array() );
	$locs[ $loc ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locs );
}
Volta_Branding::save(
	array(
		'login_brand'     => 1,
		'hide_wp_logo'    => 1,
		'tidy_dashboard'  => 1,
		'login_message'   => 'Crew log-in for {site}',
		'admin_footer'    => 'Website for {site}',
		'support_name'    => 'Volta Rae',
		'support_email'   => 'info@voltarae.com',
		'support_url'     => 'https://voltarae.com/',
		'support_message' => 'Get in touch for changes, problems or questions.',
		'show_credit'     => 1,
	)
);
flush_rewrite_rules( false );
echo "Demo content ready.\n";
