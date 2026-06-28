<?php if(!defined('ABSPATH'))exit;?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr';?>">
<h1 class="saa-page-title">🔑 <?php esc_html_e('إعدادات OpenAI','smart-ai-assistant');?></h1>
<form method="post"><<?php wp_nonce_field('saa_save_settings');?><input type="hidden" name="saa_settings_submit" value="1">
<div class="saa-card"><div class="saa-card-head"><h2><?php esc_html_e('مفتاح API','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <div class="saa-field-row">
    <label><?php esc_html_e('مفتاح OpenAI API','smart-ai-assistant');?></label>
    <div style="display:flex;gap:8px;align-items:center;">
      <input type="password" id="saa-api-key" name="saa_settings[openai_api_key]" value="<?php echo esc_attr($settings['openai_api_key']??'');?>" class="saa-input" placeholder="sk-...">
      <button type="button" class="saa-btn saa-btn-ghost" onclick="var f=document.getElementById('saa-api-key');f.type=f.type==='password'?'text':'password';">👁</button>
    </div>
    <p class="saa-desc"><?php esc_html_e('احصل على مفتاحك من platform.openai.com','smart-ai-assistant');?></p>
  </div>
  <div class="saa-field-row">
    <button type="button" id="saa-test-api" class="saa-btn saa-btn-primary">🔌 <?php esc_html_e('اختبار الاتصال','smart-ai-assistant');?></button>
    <span id="saa-api-result" style="margin-right:10px;"></span>
  </div>
  <div class="saa-field-row">
    <label><?php esc_html_e('نموذج الدردشة','smart-ai-assistant');?></label>
    <select name="saa_settings[chat_model]" class="saa-input">
      <?php foreach(['gpt-4o','gpt-4o-mini','gpt-4-turbo','gpt-3.5-turbo'] as $m):?>
      <option value="<?php echo esc_attr($m);?>" <?php selected($settings['chat_model']??'gpt-4o-mini',$m);?>><?php echo esc_html($m);?></option>
      <?php endforeach;?>
    </select>
  </div>
  <div class="saa-field-row">
    <label><?php esc_html_e('نموذج التضمين (Embedding)','smart-ai-assistant');?></label>
    <select name="saa_settings[embedding_model]" class="saa-input">
      <?php foreach(['text-embedding-3-small','text-embedding-3-large','text-embedding-ada-002'] as $m):?>
      <option value="<?php echo esc_attr($m);?>" <?php selected($settings['embedding_model']??'text-embedding-3-small',$m);?>><?php echo esc_html($m);?></option>
      <?php endforeach;?>
    </select>
  </div>
</div></div>
<div class="saa-card"><div class="saa-card-head"><h2><?php esc_html_e('معاملات النموذج','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
  <?php $fields=[
    ['max_tokens','Max Tokens',100,4096,50,700],
    ['temperature','Temperature',0,2,0.1,0.3],
    ['top_p','Top P',0,1,0.05,1],
    ['context_chunks','Context Chunks',1,12,1,6],
    ['rate_limit_per_min','Rate Limit / min',1,100,1,20],
  ];
  foreach($fields as [$key,$lbl,$min,$max,$step,$default]):?>
  <div class="saa-field-row">
    <label><?php echo esc_html($lbl);?></label>
    <div style="display:flex;align-items:center;gap:10px;">
      <input type="range" name="saa_settings[<?php echo esc_attr($key);?>]" min="<?php echo esc_attr($min);?>" max="<?php echo esc_attr($max);?>" step="<?php echo esc_attr($step);?>" value="<?php echo esc_attr($settings[$key]??$default);?>" style="width:220px;" oninput="this.nextElementSibling.textContent=this.value">
      <strong><?php echo esc_html($settings[$key]??$default);?></strong>
    </div>
  </div>
  <?php endforeach;?>
  <div class="saa-field-row">
    <label><?php esc_html_e('System Prompt','smart-ai-assistant');?></label>
    <textarea name="saa_settings[system_prompt]" class="saa-input saa-textarea" rows="7"><?php echo esc_textarea($settings['system_prompt']??'');?></textarea>
  </div>
</div></div>
<button type="submit" class="saa-btn saa-btn-primary">💾 <?php esc_html_e('حفظ','smart-ai-assistant');?></button>
</form></div>
