<?php
/**
 * Plugin Name:       CodConfirmChat Arabic Direction Inspector
 * Description:       Finds the Arabic and right-to-left defects on your own site's pages: text that reorders, numbers in the wrong digits, Latin words inside Arabic sentences, and containers forced left to right.
 * Version:           1.0.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Mo Abdo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       codconfirmchat-arabic-direction-inspector
 *
 * @package Codconfirmchat_RTL_Doctor
 */

defined( 'ABSPATH' ) || exit;

define( 'CODRTLDOC_VERSION', '1.0.1' );
define( 'CODRTLDOC_FILE', __FILE__ );
define( 'CODRTLDOC_PATH', plugin_dir_path( __FILE__ ) );
define( 'CODRTLDOC_URL', plugin_dir_url( __FILE__ ) );

require_once CODRTLDOC_PATH . 'includes/class-codrtldoc-scanner.php';
require_once CODRTLDOC_PATH . 'includes/class-codrtldoc-scan.php';
require_once CODRTLDOC_PATH . 'includes/class-codrtldoc-admin.php';

/**
 * Start the plugin.
 *
 * @return void
 */
function codrtldoc_bootstrap() {
	if ( is_admin() ) {
		new Codrtldoc_Admin();
	}
}
add_action( 'plugins_loaded', 'codrtldoc_bootstrap', 11 );
