<?php
/**
 * Plugin bootstrap / orchestrator.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SAA_Plugin — Singleton.
 */
final class SAA_Plugin {

	/** @var SAA_Plugin|null */
	private static ?SAA_Plugin $instance = null;

	private function __construct() {}
	private function __clone() {}

	/** @return SAA_Plugin */
	public static function instance(): SAA_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Bootstrap all components.
	 *
	 * @return void
	 */
	public function run(): void {
		( new SAA_I18n() )->load();
		( new SAA_Knowledge_Base() )->register();
		( new SAA_Content_Indexer() )->register();
		( new SAA_Cache() )->register();

		if ( is_admin() ) {
			( new SAA_Admin() )->register();
		}

		( new SAA_Public_Controller() )->register();
		( new SAA_Ajax() )->register();

		// Plugin action links.
		add_filter( 'plugin_action_links_' . SAA_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Add quick links on plugins page.
	 *
	 * @param array<string> $links
	 * @return array<string>
	 */
	public function action_links( array $links ): array {
		$plugin_links = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=saa-dashboard' ) ) . '">' . esc_html__( 'لوحة التحكم', 'smart-ai-assistant' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=saa-general' ) ) . '">' . esc_html__( 'الإعدادات', 'smart-ai-assistant' ) . '</a>',
		);
		return array_merge( $plugin_links, $links );
	}
}
