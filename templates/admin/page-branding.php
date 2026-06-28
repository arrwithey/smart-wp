<?php if(!defined('ABSPATH'))exit; ?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr'; ?>">
<h1 class="saa-page-title">🎨 <?php esc_html_e('الهوية البصرية','smart-ai-assistant');?></h1>
<form method="post" action="">
<?php wp_nonce_field('saa_save_settings'); ?><input type="hidden" name="saa_settings_submit" value="1">
<div class="saa-card"><div class="saa-card-head"><h2><?php esc_html_e('الألوان','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <div class="saa-field-row"><label><?php esc_html_e('اللون الرئيسي','smart-ai-assistant');?></label><input type="text" name="saa_settings[brand_primary]" value="<?php echo esc_attr($settings['brand_primary']??'#2563eb');?>" class="saa-color-picker"></div>
  <div class="saa-field-row"><label><?php esc_html_e('اللون الثانوي','smart-ai-assistant');?></label><input type="text" name="saa_settings[brand_secondary]" value="<?php echo esc_attr($settings['brand_secondary']??'#10b981');?>" class="saa-color-picker"></div>
</div></div>
<div class="saa-card"><div class="saa-card-head"><h2><?php esc_html_e('الشعار والصور','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <div class="saa-field-row">
    <label><?php esc_html_e('شعار المساعد','smart-ai-assistant');?></label>
    <div class="saa-image-upload">
      <div class="saa-img-preview" id="logo-preview"><?php if(!empty($settings['assistant_logo'])):?><img src="<?php echo esc_url($settings['assistant_logo']);?>" alt=""></div><?php endif; ?>
      <input type="url" name="saa_settings[assistant_logo]" id="logo-url" value="<?php echo esc_attr($settings['assistant_logo']??'');?>" class="saa-input">
      <button type="button" class="saa-btn saa-btn-outline saa-pick-image" data-target="#logo-url" data-preview="#logo-preview"><?php esc_html_e('رفع شعار','smart-ai-assistant');?></button>
    </div>
  </div>
  <div class="saa-field-row">
    <label><?php esc_html_e('صورة المساعد (Avatar)','smart-ai-assistant');?></label>
    <div class="saa-image-upload">
      <div class="saa-img-preview" id="avatar-preview"><?php if(!empty($settings['assistant_avatar'])):?><img src="<?php echo esc_url($settings['assistant_avatar']);?>" alt=""></div><?php endif; ?>
      <input type="url" name="saa_settings[assistant_avatar]" id="avatar-url" value="<?php echo esc_attr($settings['assistant_avatar']??'');?>" class="saa-input">
      <button type="button" class="saa-btn saa-btn-outline saa-pick-image" data-target="#avatar-url" data-preview="#avatar-preview"><?php esc_html_e('رفع صورة','smart-ai-assistant');?></button>
    </div>
  </div>
</div></div>
<button type="submit" class="saa-btn saa-btn-primary">💾 <?php esc_html_e('حفظ','smart-ai-assistant');?></button>
</form></div>
