<?php if(!defined('ABSPATH'))exit; ?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr'; ?>">
<h1 class="saa-page-title">📊 <?php esc_html_e('لوحة التحكم','smart-ai-assistant');?></h1>
<div class="saa-stats-grid">
  <?php
  $cards=[
    ['icon'=>'💬','label'=>__('المحادثات','smart-ai-assistant'),'key'=>'conversations','color'=>'blue'],
    ['icon'=>'✉️','label'=>__('الرسائل','smart-ai-assistant'),'key'=>'messages','color'=>'green'],
    ['icon'=>'🔢','label'=>__('الرموز المستخدمة','smart-ai-assistant'),'key'=>'openai_tokens','color'=>'purple'],
    ['icon'=>'⚡','label'=>__('الإجابات المباشرة','smart-ai-assistant'),'key'=>'direct_answers_served','color'=>'orange'],
  ];
  foreach($cards as $c): ?>
  <div class="saa-stat-card saa-<?php echo esc_attr($c['color']);?>">
    <div class="saa-stat-icon"><?php echo esc_html($c['icon']);?></div>
    <div class="saa-stat-info">
      <div class="saa-stat-value"><?php echo esc_html(number_format((float)($metrics[$c['key']]??0)));?></div>
      <div class="saa-stat-label"><?php echo esc_html($c['label']);?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<div class="saa-grid-2col">
  <div class="saa-card">
    <div class="saa-card-head"><h2><?php esc_html_e('إجراءات سريعة','smart-ai-assistant');?></h2></div>
    <div class="saa-card-body">
      <a href="<?php echo esc_url(admin_url('admin.php?page=saa-general'));?>" class="saa-btn saa-btn-outline">⚙️ <?php esc_html_e('الإعدادات','smart-ai-assistant');?></a>
      <a href="<?php echo esc_url(admin_url('admin.php?page=saa-direct-answers'));?>" class="saa-btn saa-btn-outline">⚡ <?php esc_html_e('الإجابات المباشرة','smart-ai-assistant');?></a>
      <a href="<?php echo esc_url(admin_url('admin.php?page=saa-rag-index'));?>" class="saa-btn saa-btn-outline">📚 <?php esc_html_e('فهرس RAG','smart-ai-assistant');?></a>
      <a href="<?php echo esc_url(admin_url('admin.php?page=saa-openai'));?>" class="saa-btn saa-btn-primary" id="saa-test-api-btn">🔌 <?php esc_html_e('اختبار OpenAI','smart-ai-assistant');?></a>
    </div>
  </div>
  <div class="saa-card">
    <div class="saa-card-head"><h2><?php esc_html_e('حالة الإضافة','smart-ai-assistant');?></h2></div>
    <div class="saa-card-body">
      <table class="saa-info-table">
        <tr><td><?php esc_html_e('الإصدار','smart-ai-assistant');?></td><td><strong><?php echo esc_html(SAA_VERSION);?></strong></td></tr>
        <tr><td>PHP</td><td><strong><?php echo esc_html(PHP_VERSION);?></strong></td></tr>
        <tr><td>WordPress</td><td><strong><?php echo esc_html(get_bloginfo('version'));?></strong></td></tr>
        <tr><td><?php esc_html_e('مفتاح OpenAI','smart-ai-assistant');?></td><td><?php $key=SAA_Settings::get('openai_api_key','');echo $key?'<span class="saa-badge saa-badge-ok">✓ '.esc_html__('مُضاف','smart-ai-assistant').'</span>':'<span class="saa-badge saa-badge-err">✗ '.esc_html__('مفقود','smart-ai-assistant').'</span>';?></td></tr>
        <tr><td><?php esc_html_e('النموذج','smart-ai-assistant');?></td><td><strong><?php echo esc_html(SAA_Settings::get('chat_model',''));?></strong></td></tr>
        <tr><td><?php esc_html_e('الإجابات المباشرة','smart-ai-assistant');?></td><td><?php echo SAA_Settings::get('enable_direct_answers')?'<span class="saa-badge saa-badge-ok">'.esc_html__('مفعّلة','smart-ai-assistant').'</span>':'<span class="saa-badge saa-badge-err">'.esc_html__('معطّلة','smart-ai-assistant').'</span>';?></td></tr>
      </table>
    </div>
  </div>
</div>
</div>
