<?php
/**
 * Plugin Name:       Partner Directory
 * Plugin URI:        https://github.com/example/partner-directory
 * Description:       Manage and display a directory of partner organizations with a Gutenberg block and REST API.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Partner Directory
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       partner-directory
 *
 * @package PartnerDirectory
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PARTNER_DIRECTORY_VERSION', '1.0.0' );
define( 'PARTNER_DIRECTORY_PATH', plugin_dir_path( __FILE__ ) );
define( 'PARTNER_DIRECTORY_URL', plugin_dir_url( __FILE__ ) );

require_once PARTNER_DIRECTORY_PATH . 'includes/class-partner-directory.php';

/**
 * Returns the main plugin instance.
 */
function partner_directory(): Partner_Directory {
	static $instance = null;

	if ( null === $instance ) {
		$instance = new Partner_Directory();
	}

	return $instance;
}

partner_directory()->init();

register_activation_hook( __FILE__, array( partner_directory(), 'activate' ) );
register_deactivation_hook( __FILE__, array( partner_directory(), 'deactivate' ) );
