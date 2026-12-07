<?php
/**
 * Volta's Theme: bootstrap.
 *
 * This is a parent theme. Build each site as a child theme (Appearance > Volta's Theme >
 * New child theme writes one for you). A child theme's functions.php runs before this
 * file, so filters it adds (volta_features, volta_business_defaults, ...) are in place
 * by the time the framework reads them.
 *
 * @package VoltasTheme
 */

defined( 'ABSPATH' ) || exit;

define( 'VOLTA_THEME_VERSION', (string) wp_get_theme( get_template() )->get( 'Version' ) );
define( 'VOLTA_THEME_DIR', get_template_directory() );
define( 'VOLTA_THEME_URI', get_template_directory_uri() );

// Framework.
require_once VOLTA_THEME_DIR . '/inc/framework.php';
require_once VOLTA_THEME_DIR . '/inc/colors.php';
require_once VOLTA_THEME_DIR . '/inc/style-options.php';
require_once VOLTA_THEME_DIR . '/inc/setup.php';
require_once VOLTA_THEME_DIR . '/inc/template-tags.php';
require_once VOLTA_THEME_DIR . '/inc/customizer.php';
require_once VOLTA_THEME_DIR . '/inc/block-styles.php';
require_once VOLTA_THEME_DIR . '/inc/blocks.php';
require_once VOLTA_THEME_DIR . '/inc/builder-cleanup.php';
require_once VOLTA_THEME_DIR . '/inc/branding.php';
require_once VOLTA_THEME_DIR . '/inc/calling-card.php';

// Updates from GitHub, safe-update workflow, admin screens.
require_once VOLTA_THEME_DIR . '/inc/updates/class-volta-github-updater.php';
require_once VOLTA_THEME_DIR . '/inc/updates/class-volta-guard-installer.php';
require_once VOLTA_THEME_DIR . '/inc/updates/class-volta-updraft.php';
require_once VOLTA_THEME_DIR . '/inc/updates/class-volta-safe-update.php';
require_once VOLTA_THEME_DIR . '/inc/admin/class-volta-admin.php';
require_once VOLTA_THEME_DIR . '/inc/admin/class-volta-child-generator.php';
require_once VOLTA_THEME_DIR . '/inc/admin/class-volta-help.php';
require_once VOLTA_THEME_DIR . '/inc/admin/class-volta-setup-wizard.php';

Volta_GitHub_Updater::init();
Volta_Guard_Installer::init();
Volta_Safe_Update::init();
Volta_Admin::init();
Volta_Child_Generator::init();
Volta_Setup_Wizard::init();
Volta_Branding::init();
add_action( 'after_setup_theme', array( 'Volta_Help', 'init' ), 20 );
