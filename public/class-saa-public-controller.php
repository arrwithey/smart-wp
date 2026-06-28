<?php
/**
 * Frontend controller — assets & widget.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SAA_Public_Controller
 */
final class SAA_Public_Controller {

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer',          array( $this, 'render_widget' ) );
	}

	public function enqueue_assets(): void {
		if ( ! $this->should_show() ) {
			return;
		}

		wp_enqueue_style(
			'saa-public',
			SAA_URL . 'assets/css/public.css',
			array(),
			SAA_VERSION
		);

		// Dynamic CSS variables.
		$s = SAA_Settings::all();
		wp_add_inline_style( 'saa-public', sprintf(
			':root{--saa-primary:%s;--saa-secondary:%s;}',
			sanitize_hex_color( $s['brand_primary'] )   ?: '#2563eb',
			sanitize_hex_color( $s['brand_secondary'] ) ?: '#10b981'
		) );

		wp_enqueue_script(
			'saa-public',
			SAA_URL . 'assets/js/public.js',
			array(),
			SAA_VERSION,
			true
		);

		$suggested = array_values( array_filter(
			array_map( 'trim', explode( "\n", (string) SAA_Settings::get( 'suggested_questions', '' ) ) )
		) );

		wp_localize_script( 'saa-public', 'saaChat', array(
			'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
			'nonce'             => wp_create_nonce( SAA_Security::NONCE_ACTION ),
			'isRtl'             => is_rtl(),
			'assistantName'     => (string) SAA_Settings::get( 'assistant_name' ),
			'welcomeMsg'        => sprintf(
				__( 'مرحباً! أنا %s. كيف يمكنني مساعدتك؟', 'smart-ai-assistant' ),
				SAA_Settings::get( 'assistant_name' )
			),
			'suggestedQuestions' => $suggested,
			'i18n' => array(
				'placeholder'   => __( 'اكتب سؤالك هنا…', 'smart-ai-assistant' ),
				'send'          => __( 'إرسال', 'smart-ai-assistant' ),
				'typing'        => __( 'يكتب…', 'smart-ai-assistant' ),
				'error'         => __( 'عذراً، حدث خطأ. الرجاء المحاولة مرة أخرى.', 'smart-ai-assistant' ),
				'sources'       => __( 'المصادر:', 'smart-ai-assistant' ),
				'directBadge'   => __( '⚡ إجابة مباشرة', 'smart-ai-assistant' ),
				'newChat'       => __( 'محادثة جديدة', 'smart-ai-assistant' ),
				'close'         => __( 'إغلاق', 'smart-ai-assistant' ),
				'rateGood'      => __( 'مفيد 👍', 'smart-ai-assistant' ),
				'rateBad'       => __( 'غير مفيد 👎', 'smart-ai-assistant' ),
				'copy'          => __( 'نسخ', 'smart-ai-assistant' ),
				'copied'        => __( 'تم النسخ!', 'smart-ai-assistant' ),
			),
		) );
	}

	public function render_widget(): void {
		if ( ! $this->should_show() ) {
			return;
		}

		$settings = SAA_Settings::all();
		include SAA_PATH . 'templates/chat-widget.php';
	}

	private function should_show(): bool {
		return ! is_admin() && (bool) SAA_Settings::get( 'widget_enabled', true );
	}
}
