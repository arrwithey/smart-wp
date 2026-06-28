<?php
/**
 * AJAX chat controller.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SAA_Ajax
 */
final class SAA_Ajax {

	public function register(): void {
		// Public chat.
		add_action( 'wp_ajax_saa_chat',        array( $this, 'chat' ) );
		add_action( 'wp_ajax_nopriv_saa_chat', array( $this, 'chat' ) );

		// Admin actions.
		add_action( 'wp_ajax_saa_save_direct_answer',   array( $this, 'save_direct_answer' ) );
		add_action( 'wp_ajax_saa_delete_direct_answer', array( $this, 'delete_direct_answer' ) );
		add_action( 'wp_ajax_saa_toggle_direct_answer', array( $this, 'toggle_direct_answer' ) );
		add_action( 'wp_ajax_saa_test_api',             array( $this, 'test_api' ) );
		add_action( 'wp_ajax_saa_reindex',              array( $this, 'reindex' ) );
		add_action( 'wp_ajax_saa_clear_cache',          array( $this, 'clear_cache' ) );
	}

	// =========================================================
	// Public: Chat
	// =========================================================

	public function chat(): void {
		SAA_Security::verify_ajax_nonce();

		if ( ! SAA_Security::passes_rate_limit() ) {
			wp_send_json_error( array( 'message' => __( 'تجاوزت الحد المسموح به. الرجاء الانتظار.', 'smart-ai-assistant' ) ), 429 );
		}

		$message    = isset( $_POST['message'] )   ? SAA_Security::sanitize_message( (string) wp_unslash( $_POST['message'] ) ) : '';
		$session_id = isset( $_POST['sessionId'] ) ? sanitize_text_field( wp_unslash( $_POST['sessionId'] ) ) : wp_generate_uuid4();

		if ( '' === $message ) {
			wp_send_json_error( array( 'message' => __( 'الرسالة فارغة.', 'smart-ai-assistant' ) ), 400 );
		}

		$repository      = new SAA_Conversation_Repository();
		$conversation_id = $repository->find_or_create( $session_id );
		$history         = $repository->recent_messages( $conversation_id );

		$repository->add_message( $conversation_id, 'user', $message );

		$result = ( new SAA_RAG_Engine() )->answer( $message, $history );

		if ( is_wp_error( $result ) ) {
			SAA_Logger::log( 'error', 'Chat failed.', array( 'error' => $result->get_error_message() ) );
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}

		$tokens    = (int) ( $result['usage']['total_tokens'] ?? 0 );
		$is_direct = (bool) ( $result['is_direct'] ?? false );

		$repository->add_message(
			$conversation_id, 'assistant',
			(string) $result['answer'],
			$tokens, 0,
			(int) $result['latency_ms'],
			$is_direct
		);

		wp_send_json_success( array(
			'answer'    => $result['answer'],
			'sources'   => $result['sources'],
			'isDirect'  => $is_direct,
			'sessionId' => $session_id,
		) );
	}

	// =========================================================
	// Admin: Direct Answers
	// =========================================================

	public function save_direct_answer(): void {
		$this->require_admin();
		check_ajax_referer( 'saa_admin_nonce', 'nonce' );

		$data = array(
			'id'              => (int) ( $_POST['id'] ?? 0 ),
			'question'        => sanitize_textarea_field( wp_unslash( $_POST['question'] ?? '' ) ),
			'answer'          => wp_kses_post( wp_unslash( $_POST['answer'] ?? '' ) ),
			'keywords'        => sanitize_text_field( wp_unslash( $_POST['keywords'] ?? '' ) ),
			'match_threshold' => (float) ( $_POST['match_threshold'] ?? 0.40 ),
			'status'          => sanitize_key( $_POST['status'] ?? 'active' ),
			'sort_order'      => (int) ( $_POST['sort_order'] ?? 0 ),
		);

		if ( empty( $data['question'] ) || empty( $data['answer'] ) ) {
			wp_send_json_error( array( 'message' => __( 'السؤال والجواب مطلوبان.', 'smart-ai-assistant' ) ) );
		}

		$id = SAA_Direct_Answers::save( $data );

		if ( false === $id ) {
			wp_send_json_error( array( 'message' => __( 'حدث خطأ أثناء الحفظ.', 'smart-ai-assistant' ) ) );
		}

		wp_send_json_success( array(
			'message' => __( 'تم الحفظ بنجاح.', 'smart-ai-assistant' ),
			'id'      => $id,
		) );
	}

	public function delete_direct_answer(): void {
		$this->require_admin();
		check_ajax_referer( 'saa_admin_nonce', 'nonce' );

		$id = (int) ( $_POST['id'] ?? 0 );
		if ( $id <= 0 || ! SAA_Direct_Answers::delete( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'فشل الحذف.', 'smart-ai-assistant' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'تم الحذف.', 'smart-ai-assistant' ) ) );
	}

	public function toggle_direct_answer(): void {
		$this->require_admin();
		check_ajax_referer( 'saa_admin_nonce', 'nonce' );

		$id     = (int) ( $_POST['id'] ?? 0 );
		$entry  = SAA_Direct_Answers::get_by_id( $id );
		if ( ! $entry ) {
			wp_send_json_error( array( 'message' => __( 'العنصر غير موجود.', 'smart-ai-assistant' ) ) );
		}

		$new_status = ( 'active' === $entry['status'] ) ? 'inactive' : 'active';
		SAA_Direct_Answers::save( array_merge( $entry, array( 'status' => $new_status ) ) );

		wp_send_json_success( array( 'status' => $new_status ) );
	}

	// =========================================================
	// Admin: API Test
	// =========================================================

	public function test_api(): void {
		$this->require_admin();
		check_ajax_referer( 'saa_admin_nonce', 'nonce' );

		$client   = new SAA_OpenAI_Client();
		$response = $client->chat( array(
			array( 'role' => 'user', 'content' => 'Reply with exactly: OK' ),
		) );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'الاتصال ناجح ✓', 'smart-ai-assistant' ) ) );
	}

	// =========================================================
	// Admin: Reindex
	// =========================================================

	public function reindex(): void {
		$this->require_admin();
		check_ajax_referer( 'saa_admin_nonce', 'nonce' );

		$count = ( new SAA_Content_Indexer() )->index_all();
		wp_send_json_success( array(
			'message' => sprintf( __( 'تم فهرسة %d عنصر.', 'smart-ai-assistant' ), $count ),
			'count'   => $count,
		) );
	}

	// =========================================================
	// Admin: Clear Cache
	// =========================================================

	public function clear_cache(): void {
		$this->require_admin();
		check_ajax_referer( 'saa_admin_nonce', 'nonce' );

		( new SAA_Cache() )->clear();
		wp_send_json_success( array( 'message' => __( 'تم مسح الذاكرة المؤقتة.', 'smart-ai-assistant' ) ) );
	}

	// =========================================================
	// Helpers
	// =========================================================

	private function require_admin(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'غير مصرح.', 'smart-ai-assistant' ) ), 403 );
		}
	}
}
