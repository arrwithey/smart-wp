<?php
/**
 * Knowledge Base — Custom Post Types Registration.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SAA_Knowledge_Base
 *
 * Registers three custom post types:
 *  - saa_faq       : FAQ (auto-indexed into RAG).
 *  - saa_knowledge : General knowledge items (auto-indexed into RAG).
 */
final class SAA_Knowledge_Base {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_types' ) );
		add_action( 'init', array( $this, 'register_taxonomy' ) );
	}

	/**
	 * Register post types.
	 *
	 * @return void
	 */
	public function register_post_types(): void {

		// ── FAQ ────────────────────────────────────────────────────────
		register_post_type(
			'saa_faq',
			array(
				'labels'        => array(
					'name'               => __( 'الأسئلة الشائعة', 'smart-ai-assistant' ),
					'singular_name'      => __( 'سؤال شائع', 'smart-ai-assistant' ),
					'add_new_item'       => __( 'إضافة سؤال جديد', 'smart-ai-assistant' ),
					'edit_item'          => __( 'تعديل السؤال', 'smart-ai-assistant' ),
					'search_items'       => __( 'بحث في الأسئلة', 'smart-ai-assistant' ),
					'not_found'          => __( 'لا توجد أسئلة.', 'smart-ai-assistant' ),
					'not_found_in_trash' => __( 'لا توجد أسئلة في سلة المهملات.', 'smart-ai-assistant' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_menu'  => 'saa-dashboard',
				'supports'      => array( 'title', 'editor', 'excerpt', 'revisions' ),
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-format-chat',
				'rewrite'       => false,
			)
		);

		// ── Knowledge Items ────────────────────────────────────────────
		register_post_type(
			'saa_knowledge',
			array(
				'labels'        => array(
					'name'               => __( 'قاعدة المعرفة', 'smart-ai-assistant' ),
					'singular_name'      => __( 'عنصر معرفي', 'smart-ai-assistant' ),
					'add_new_item'       => __( 'إضافة عنصر معرفي', 'smart-ai-assistant' ),
					'edit_item'          => __( 'تعديل العنصر', 'smart-ai-assistant' ),
					'search_items'       => __( 'بحث في المعرفة', 'smart-ai-assistant' ),
					'not_found'          => __( 'لا توجد عناصر.', 'smart-ai-assistant' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_menu'  => 'saa-dashboard',
				'supports'      => array( 'title', 'editor', 'excerpt', 'custom-fields', 'revisions' ),
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-book-alt',
				'rewrite'       => false,
			)
		);
	}

	/**
	 * Register knowledge category taxonomy.
	 *
	 * @return void
	 */
	public function register_taxonomy(): void {
		register_taxonomy(
			'saa_kb_category',
			array( 'saa_faq', 'saa_knowledge' ),
			array(
				'labels'       => array(
					'name'              => __( 'تصنيفات المعرفة', 'smart-ai-assistant' ),
					'singular_name'     => __( 'تصنيف', 'smart-ai-assistant' ),
					'add_new_item'      => __( 'إضافة تصنيف', 'smart-ai-assistant' ),
				),
				'hierarchical' => true,
				'show_ui'      => true,
				'show_in_rest' => true,
				'show_in_menu' => true,
				'rewrite'      => false,
			)
		);
	}
}
