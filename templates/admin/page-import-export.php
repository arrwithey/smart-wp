<?php if(!defined('ABSPATH'))exit;?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr';?>">
<h1 class="saa-page-title">↕️ <?php esc_html_e('استيراد / تصدير','smart-ai-assistant');?></h1>
<div class="saa-grid-2col">
<div class="saa-card"><div class="saa-card-head"><h2>⬇️ <?php esc_html_e('تصدير','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <p style="font-size:13px;color:#555;margin-bottom:16px;"><?php esc_html_e('يتم تصدير جميع الإعدادات (بدون مفتاح API).','smart-ai-assistant');?></p>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php'));?>">
    <?php wp_nonce_field('saa_export');?>
    <input type="hidden" name="action" value="saa_export">
    <button type="submit" class="saa-btn saa-btn-primary">📦 <?php esc_html_e('تصدير الإعدادات','smart-ai-assistant');?></button>
  </form>
</div></div>
<div class="saa-card"><div class="saa-card-head"><h2>⬆️ <?php esc_html_e('استيراد','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <?php if(!empty($_GET['saa_imported'])):?><div class="saa-alert saa-alert-ok">✓ <?php esc_html_e('تم الاستيراد بنجاح.','smart-ai-assistant');?></div><?php endif;?>
  <div class="saa-alert" style="border-color:#f59e0b;background:#fffbeb;">⚠️ <?php esc_html_e('سيؤدي الاستيراد إلى استبدال الإعدادات الحالية.','smart-ai-assistant');?></div>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php'));?>" enctype="multipart/form-data">
    <?php wp_nonce_field('saa_import');?>
    <input type="hidden" name="action" value="saa_import">
    <input type="file" name="saa_import_file" accept=".json" class="saa-input" style="margin-bottom:10px;">
    <button type="submit" class="saa-btn saa-btn-primary">⬆️ <?php esc_html_e('استيراد','smart-ai-assistant');?></button>
  </form>
</div></div>
</div></div>
