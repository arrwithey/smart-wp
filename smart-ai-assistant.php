<?php
/**
 * Plugin Name: Smart AI Assistant
 * Plugin URI:  https://example.com/smart-ai-assistant
 * Description: مساعد ذكاء اصطناعي احترافي بنظام RAG وقاعدة معرفة وإجابات مباشرة وواجهة عربية كاملة.
 * Version:     2.0.0
 * Author:      Smart AI Assistant
 * Author URI:  https://example.com
 * Text Domain: smart-ai-assistant
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 8.2
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SAA_VERSION',  '2.0.0' );
define( 'SAA_FILE',     __FILE__ );
define( 'SAA_PATH',     plugin_dir_path( __FILE__ ) );
define( 'SAA_URL',      plugin_dir_url( __FILE__ ) );
define( 'SAA_BASENAME', plugin_basename( __FILE__ ) );

require_once SAA_PATH . 'includes/class-saa-autoloader.php';
SAA_Autoloader::register();

register_activation_hook( __FILE__, array( 'SAA_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SAA_Deactivator', 'deactivate' ) );

add_action( 'plugins_loaded', function (): void {
	SAA_Plugin::instance()->run();
} );
