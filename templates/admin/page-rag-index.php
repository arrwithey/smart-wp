<?php if(!defined('ABSPATH'))exit;
$indexed=isset($_GET['saa_indexed'])?(int)$_GET['saa_indexed']:-1;
$cleared=isset($_GET['saa_cache_cleared']);
global $wpdb;
$table=SAA_Database::table('chunks');
$total_chunks=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$table}");
$by_type=$wpdb->get_results("SELECT source_type,COUNT(*) c FROM {$table} GROUP BY source_type",ARRAY_A);
?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr';?>">
<h1 class="saa-page-title">📚 <?php esc_html_e('فهرس RAG','smart-ai-assistant');?></h1>
<?php if($indexed>=0):?><div class="saa-alert saa-alert-ok">✓ <?php printf(esc_html__('تم فهرسة %d عنصر.','smart-ai-assistant'),$indexed);?></div><?php endif;?>
<?php if($cleared):?><div class="saa-alert saa-alert-ok">✓ <?php esc_html_e('تم مسح الذاكرة المؤقتة.','smart-ai-assistant');?></div><?php endif;?>
<div class="saa-grid-2col">
<div class="saa-card"><div class="saa-card-head"><h2><?php esc_html_e('بدء الفهرسة','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <p style="font-size:13px;color:#555;margin-bottom:16px;"><?php esc_html_e('سيتم فهرسة جميع أنواع المحتوى المحددة في الإعدادات وتوليد التضمينات (Embeddings) لكل منها.','smart-ai-assistant');?></p>
  <button id="saa-reindex-btn" class="saa-btn saa-btn-primary" style="margin-bottom:10px;">⚡ <?php esc_html_e('فهرسة الآن (AJAX)','smart-ai-assistant');?></button>
  <div style="margin:8px 0 0;">— <?php esc_html_e('أو عبر النموذج:','smart-ai-assistant');?></div>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php'));?>" style="margin-top:8px;">
    <?php wp_nonce_field('saa_reindex');?>
    <input type="hidden" name="action" value="saa_reindex">
    <button type="submit" class="saa-btn saa-btn-outline">🔄 <?php esc_html_e('إعادة الفهرسة الكاملة','smart-ai-assistant');?></button>
  </form>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php'));?>" style="margin-top:8px;">
    <?php wp_nonce_field('saa_clear_cache');?>
    <input type="hidden" name="action" value="saa_clear_cache">
    <button type="submit" class="saa-btn saa-btn-outline" style="color:#dc2626;">🗑 <?php esc_html_e('مسح الذاكرة المؤقتة','smart-ai-assistant');?></button>
  </form>
  <div id="saa-reindex-result" style="margin-top:12px;"></div>
</div></div>
<div class="saa-card"><div class="saa-card-head"><h2><?php esc_html_e('إحصائيات الفهرس','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <div class="saa-stat-card saa-blue" style="margin-bottom:16px;"><div class="saa-stat-icon">📦</div><div class="saa-stat-info"><div class="saa-stat-value"><?php echo esc_html(number_format($total_chunks));?></div><div class="saa-stat-label"><?php esc_html_e('إجمالي القطع','smart-ai-assistant');?></div></div></div>
  <?php foreach((array)$by_type as $row):?>
  <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #f0f0f0;font-size:13px;">
    <span><?php echo esc_html($row['source_type']);?></span>
    <span class="saa-badge"><?php echo esc_html(number_format((int)$row['c']));?></span>
  </div><?php endforeach;?>
</div></div>
</div></div>
