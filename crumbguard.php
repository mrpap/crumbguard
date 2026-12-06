<?php
/**
 * Plugin Name:       Crumbguard – Correct Cookie Consent
 * Description:       Self-contained cookie consent for WordPress: local scan, real cookie declaration, configurable banner and real blocking of scripts and embeds until consent.
 * Version:           1.0.1
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            Antonios Papadopoulos
 * Author URI:        https://github.com/mrpap
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       crumbguard
 * Domain Path:       /languages
 * Update URI:        https://github.com/mrpap/crumbguard
 *
 * @package Crumbguard
 */

use Crumbguard\Autoloader;
use Crumbguard\Installer;
use Crumbguard\Plugin;

defined( 'ABSPATH' ) || exit;

define( 'CRUMBGUARD_VERSION', '1.0.1' );
define( 'CRUMBGUARD_FILE', __FILE__ );
define( 'CRUMBGUARD_PATH', plugin_dir_path( __FILE__ ) );
define( 'CRUMBGUARD_URL', plugin_dir_url( __FILE__ ) );
define( 'CRUMBGUARD_UPDATE_REPO', 'https://github.com/mrpap/crumbguard/' );

if ( file_exists( CRUMBGUARD_PATH . 'vendor/autoload.php' ) ) {
	require_once CRUMBGUARD_PATH . 'vendor/autoload.php';
}

require_once CRUMBGUARD_PATH . 'includes/class-autoloader.php';
Autoloader::register();

register_activation_hook( CRUMBGUARD_FILE, array( Installer::class, 'activate' ) );
register_deactivation_hook( CRUMBGUARD_FILE, array( Installer::class, 'deactivate' ) );
add_action( 'plugins_loaded', array( Plugin::instance(), 'boot' ) );
