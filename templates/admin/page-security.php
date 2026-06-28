<?php if(!defined('ABSPATH'))exit;?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr';?>">
<h1 class="saa-page-title">🔒 <?php esc_html_e('الأمان','smart-ai-assistant');?></h1>
<form method="post"><<?php wp_nonce_field('saa_save_settings');?><input type="hidden" name="saa_settings_submit" value="1">
<div class="saa-card"><div class="saa-card-head"><h2><?php esc_html_e('تحديد معدل الطلبات','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <div class="saa-field-row"><label><?php esc_html_e('الحد الأقصى للطلبات / الدقيقة','smart-ai-assistant');?></label><input type="number" name="saa_settings[rate_limit_per_min]" value="<?php echo esc_attr($settings['rate_limit_per_min']??20);?>" class="saa-input" style="max-width:100px;" min="1" max="200"></div>
</div></div>
<button type="submit" class="saa-btn saa-btn-primary">💾 <?php esc_html_e('حفظ','smart-ai-assistant');?></button>
</form></div>
