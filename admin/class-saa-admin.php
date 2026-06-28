<?php
/**
 * Admin area controller — full Arabic/RTL interface.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SAA_Admin
 */
final class SAA_Admin {

	/** Ordered submenu pages. @var array<string, string> */
	private array $pages;

	public function __construct() {
		$this->pages = array(
			'dashboard'      => __( 'لوحة التحكم',    'smart-ai-assistant' ),
			'general'        => __( 'الإعدادات العامة', 'smart-ai-assistant' ),
			'branding'       => __( 'الهوية البصرية',  'smart-ai-assistant' ),
			'openai'         => __( 'إعدادات OpenAI',  'smart-ai-assistant' ),
			'direct-answers' => __( 'الإجابات المباشرة','smart-ai-assistant' ),
			'knowledge'      => __( 'قاعدة المعرفة',   'smart-ai-assistant' ),
			'rag-index'      => __( 'فهرس RAG',         'smart-ai-assistant' ),
			'conversations'  => __( 'المحادثات',        'smart-ai-assistant' ),
			'analytics'      => __( 'الإحصائيات',      'smart-ai-assistant' ),
			'logs'           => __( 'السجلات',          'smart-ai-assistant' ),
			'security'       => __( 'الأمان',           'smart-ai-assistant' ),
			'import-export'  => __( 'استيراد / تصدير', 'smart-ai-assistant' ),
		);
	}

	public function register(): void {
		add_action( 'admin_menu',            array( $this, 'register_menu' ) );
		add_action( 'admin_init',            array( $this, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_saa_reindex',     array( $this, 'handle_reindex' ) );
		add_action( 'admin_post_saa_clear_cache', array( $this, 'handle_clear_cache' ) );
		add_action( 'admin_post_saa_export',      array( $this, 'handle_export' ) );
		add_action( 'admin_post_saa_import',      array( $this, 'handle_import' ) );
	}

	public function register_menu(): void {
		$name = (string) SAA_Settings::get( 'assistant_name', __( 'AI Assistant', 'smart-ai-assistant' ) );

		add_menu_page(
			$name,
			$name,
			'manage_options',
			'saa-dashboard',
			array( $this, 'render_page' ),
			'dashicons-format-chat',
			58
		);

		foreach ( $this->pages as $slug => $title ) {
			add_submenu_page(
				'saa-dashboard',
				$title,
				$title,
				'manage_options',
				'saa-' . $slug,
				array( $this, 'render_page' )
			);
		}
	}

	public function enqueue_assets( string $hook ): void {
		if ( false === strpos( $hook, 'saa-' ) && 'toplevel_page_saa-dashboard' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_media();
		wp_enqueue_style(  'saa-admin', SAA_URL . 'assets/css/admin.css', array( 'wp-color-picker' ), SAA_VERSION );
		wp_enqueue_script( 'saa-admin', SAA_URL . 'assets/js/admin.js',   array( 'jquery', 'wp-color-picker' ), SAA_VERSION, true );

		wp_localize_script( 'saa-admin', 'saaAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'saa_admin_nonce' ),
			'i18n'    => array(
				'confirmDelete' => __( 'هل أنت متأكد من الحذف؟', 'smart-ai-assistant' ),
				'saving'        => __( 'جارٍ الحفظ…', 'smart-ai-assistant' ),
				'saved'         => __( 'تم الحفظ!', 'smart-ai-assistant' ),
				'error'         => __( 'حدث خطأ.', 'smart-ai-assistant' ),
				'testing'       => __( 'جارٍ الاختبار…', 'smart-ai-assistant' ),
				'indexing'      => __( 'جارٍ الفهرسة…', 'smart-ai-assistant' ),
				'clearing'      => __( 'جارٍ المسح…', 'smart-ai-assistant' ),
				'selectImage'   => __( 'اختر صورة', 'smart-ai-assistant' ),
				'useImage'      => __( 'استخدام هذه الصورة', 'smart-ai-assistant' ),
			),
		) );
	}

	public function handle_save(): void {
		if ( empty( $_POST['saa_settings_submit'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'غير مصرح.', 'smart-ai-assistant' ) );
		}
		check_admin_referer( 'saa_save_settings' );

		$input = isset( $_POST['saa_settings'] ) && is_array( $_POST['saa_settings'] )
			? wp_unslash( $_POST['saa_settings'] )
			: array();

		SAA_Settings::save( $input );

		wp_safe_redirect( add_query_arg( 'saa_saved', '1', wp_get_referer() ?: admin_url( 'admin.php?page=saa-dashboard' ) ) );
		exit;
	}

	public function handle_reindex(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}
		check_admin_referer( 'saa_reindex' );
		$count = ( new SAA_Content_Indexer() )->index_all();
		wp_safe_redirect( add_query_arg( array( 'saa_indexed' => $count ), admin_url( 'admin.php?page=saa-rag-index' ) ) );
		exit;
	}

	public function handle_clear_cache(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}
		check_admin_referer( 'saa_clear_cache' );
		( new SAA_Cache() )->clear();
		wp_safe_redirect( add_query_arg( 'saa_cache_cleared', '1', admin_url( 'admin.php?page=saa-rag-index' ) ) );
		exit;
	}

	public function handle_export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}
		check_admin_referer( 'saa_export' );
		$data = SAA_Settings::all();
		unset( $data['openai_api_key'] );
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=saa-export-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	public function handle_import(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}
		check_admin_referer( 'saa_import' );

		$tmp = isset( $_FILES['saa_import_file']['tmp_name'] ) ? (string) $_FILES['saa_import_file']['tmp_name'] : '';
		if ( '' !== $tmp && is_uploaded_file( $tmp ) ) {
			$contents = file_get_contents( $tmp );
			$data     = json_decode( false !== $contents ? $contents : '', true );
			if ( is_array( $data ) ) {
				SAA_Settings::save( $data );
			}
		}

		wp_safe_redirect( admin_url( 'admin.php?page=saa-import-export&saa_imported=1' ) );
		exit;
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$page     = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'saa-dashboard';
		$section  = str_replace( 'saa-', '', $page );
		$settings = SAA_Settings::all();
		$metrics  = SAA_Analytics::summary();

		// Show saved notice.
		if ( ! empty( $_GET['saa_saved'] ) ) {
			add_action( 'admin_notices', function () {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'تم حفظ الإعدادات بنجاح.', 'smart-ai-assistant' ) . '</p></div>';
			} );
		}

		$template = SAA_PATH . 'templates/admin/page-' . sanitize_file_name( $section ) . '.php';
		$fallback  = SAA_PATH . 'templates/admin/page-dashboard.php';

		include file_exists( $template ) ? $template : $fallback;
	}
}
