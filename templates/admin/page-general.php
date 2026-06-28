<?php if(!defined('ABSPATH'))exit; ?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr'; ?>">
<h1 class="saa-page-title">⚙️ <?php esc_html_e('الإعدادات العامة','smart-ai-assistant');?></h1>
<form method="post" action="">
<?php wp_nonce_field('saa_save_settings'); ?>
<input type="hidden" name="saa_settings_submit" value="1">
<div class="saa-card">
  <div class="saa-card-head"><h2><?php esc_html_e('إعدادات المساعد','smart-ai-assistant');?></h2></div>
  <div class="saa-card-body">
    <div class="saa-field-row">
      <label><?php esc_html_e('اسم المساعد','smart-ai-assistant');?></label>
      <input type="text" name="saa_settings[assistant_name]" value="<?php echo esc_attr($settings['assistant_name']??'');?>" class="saa-input">
    </div>
    <div class="saa-field-row">
      <label><?php esc_html_e('تفعيل الويدجت','smart-ai-assistant');?></label>
      <label class="saa-toggle"><input type="checkbox" name="saa_settings[widget_enabled]" value="1" <?php checked($settings['widget_enabled']??true);?>><span class="saa-toggle-slider"></span></label>
    </div>
    <div class="saa-field-row">
      <label><?php esc_html_e('موضع الويدجت','smart-ai-assistant');?></label>
      <select name="saa_settings[widget_position]" class="saa-input">
        <option value="right" <?php selected($settings['widget_position']??'right','right');?>><?php esc_html_e('يمين','smart-ai-assistant');?></option>
        <option value="left"  <?php selected($settings['widget_position']??'right','left');?>><?php esc_html_e('يسار','smart-ai-assistant');?></option>
      </select>
    </div>
    <div class="saa-field-row">
      <label><?php esc_html_e('الوضع الداكن','smart-ai-assistant');?></label>
      <label class="saa-toggle"><input type="checkbox" name="saa_settings[enable_dark_mode]" value="1" <?php checked($settings['enable_dark_mode']??true);?>><span class="saa-toggle-slider"></span></label>
    </div>
    <div class="saa-field-row">
      <label><?php esc_html_e('الأسئلة المقترحة','smart-ai-assistant');?><br><small><?php esc_html_e('سؤال في كل سطر','smart-ai-assistant');?></small></label>
      <textarea name="saa_settings[suggested_questions]" class="saa-input saa-textarea" rows="5"><?php echo esc_textarea($settings['suggested_questions']??'');?></textarea>
    </div>
    <div class="saa-field-row">
      <label><?php esc_html_e('رقم WhatsApp','smart-ai-assistant');?></label>
      <input type="text" name="saa_settings[whatsapp_number]" value="<?php echo esc_attr($settings['whatsapp_number']??'');?>" class="saa-input" placeholder="+966500000000">
    </div>
    <div class="saa-field-row">
      <label><?php esc_html_e('رابط خرائط Google','smart-ai-assistant');?></label>
      <input type="url" name="saa_settings[google_maps_url]" value="<?php echo esc_attr($settings['google_maps_url']??'');?>" class="saa-input" placeholder="https://maps.google.com/...">
    </div>
    <div class="saa-field-row">
      <label><?php esc_html_e('روابط التواصل الاجتماعي','smart-ai-assistant');?><br><small><?php esc_html_e('رابط في كل سطر','smart-ai-assistant');?></small></label>
      <textarea name="saa_settings[social_links]" class="saa-input saa-textarea" rows="4"><?php echo esc_textarea($settings['social_links']??'');?></textarea>
    </div>
  </div>
</div>
<button type="submit" class="saa-btn saa-btn-primary">💾 <?php esc_html_e('حفظ الإعدادات','smart-ai-assistant');?></button>
</form></div>
