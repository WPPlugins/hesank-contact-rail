<?php
/**
 * Plugin Name:       Hesank Contact Rail
 * Plugin URI:        https://github.com/ginger6001/hc-side-rail
 * Description:       A vertical side rail that gathers every contact entrance (live chat, quote, WhatsApp, email, WeChat) into one column. Standalone by design: it never modifies the live chat plugin, it only opens it through its public #chatdesk link.
 * Version:           0.3.0
 * Requires at least: 5.8
 * Requires PHP:      7.2
 * Author:            Hesank
 * Author URI:        https://www.hesank.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       hesank-contact-rail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HECORA_VERSION', '0.3.0' );
define( 'HECORA_FILE', __FILE__ );
define( 'HECORA_PATH', plugin_dir_path( __FILE__ ) );
define( 'HECORA_URL', plugin_dir_url( __FILE__ ) );

require_once HECORA_PATH . 'includes/class-hecora-rail.php';

add_action( 'plugins_loaded', array( 'HECORA_Rail', 'init' ) );
