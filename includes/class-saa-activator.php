<?php
/**
 * Plugin activation.
 *
 * @package Smart_AI_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @final */
final class SAA_Activator {

	public static function activate(): void {
		SAA_Database::create_tables();
		SAA_Settings::add_defaults();
		self::seed_sample_direct_answers();
		flush_rewrite_rules();
	}

	/**
	 * Add sample Arabic/English direct answers on fresh install.
	 */
	private static function seed_sample_direct_answers(): void {
		global $wpdb;
		$table = SAA_Database::table( 'direct_answers' );
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );

		if ( $count > 0 ) {
			return; // Already seeded.
		}

		$is_arabic = SAA_Settings::is_arabic_locale();
		$now       = current_time( 'mysql' );

		$samples = $is_arabic
			? array(
				array( 'question' => 'كيف يمكنني التواصل معكم؟', 'answer' => 'يمكنك التواصل معنا عبر صفحة الاتصال في الموقع أو عبر البريد الإلكتروني أو الواتساب.', 'keywords' => 'تواصل,اتصال,تليفون,هاتف,ايميل,واتساب' ),
				array( 'question' => 'ما هي أوقات العمل؟', 'answer' => 'نعمل من الأحد إلى الخميس من الساعة 9 صباحاً حتى 5 مساءً.', 'keywords' => 'مواعيد,وقت,ساعات,عمل,دوام,يفتح,يغلق' ),
				array( 'question' => 'ما هي الخدمات التي تقدمونها؟', 'answer' => 'نقدم مجموعة متنوعة من الخدمات. يُرجى زيارة صفحة الخدمات للاطلاع على التفاصيل الكاملة.', 'keywords' => 'خدمات,ماذا تقدم,تقدمون' ),
			)
			: array(
				array( 'question' => 'How can I contact you?', 'answer' => 'You can reach us via the Contact page, email, or WhatsApp.', 'keywords' => 'contact,reach,email,phone,whatsapp,call' ),
				array( 'question' => 'What are your working hours?', 'answer' => 'We work Sunday to Thursday, 9 AM to 5 PM.', 'keywords' => 'hours,working,open,close,schedule,time' ),
				array( 'question' => 'What services do you offer?', 'answer' => 'We offer a range of professional services. Please visit our Services page for details.', 'keywords' => 'services,offer,provide,products' ),
			);

		foreach ( $samples as $i => $s ) {
			$wpdb->insert(
				$table,
				array(
					'question'        => $s['question'],
					'answer'          => $s['answer'],
					'keywords'        => $s['keywords'],
					'match_threshold' => 0.35,
					'hit_count'       => 0,
					'status'          => 'active',
					'sort_order'      => $i,
					'created_at'      => $now,
					'updated_at'      => $now,
				),
				array( '%s', '%s', '%s', '%f', '%d', '%s', '%d', '%s', '%s' )
			);
		}
	}
}
