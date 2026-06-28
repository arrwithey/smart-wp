<?php if(!defined('ABSPATH'))exit;?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr';?>">
<h1 class="saa-page-title">📊 <?php esc_html_e('الإحصائيات','smart-ai-assistant');?></h1>
<div class="saa-stats-grid">
<?php $cards=[
  ['conversations',__('المحادثات','smart-ai-assistant'),'💬','blue'],
  ['messages',__('الرسائل','smart-ai-assistant'),'✉️','green'],
  ['openai_tokens',__('رموز OpenAI','smart-ai-assistant'),'🔢','purple'],
  ['direct_answers_served',__('إجابات مباشرة','smart-ai-assistant'),'⚡','orange'],
];
foreach($cards as [$k,$l,$ic,$cl]):?>
<div class="saa-stat-card saa-<?php echo esc_attr($cl);?>"><div class="saa-stat-icon"><?php echo esc_html($ic);?></div><div class="saa-stat-info"><div class="saa-stat-value"><?php echo esc_html(number_format((float)($metrics[$k]??0)));?></div><div class="saa-stat-label"><?php echo esc_html($l);?></div></div></div>
<?php endforeach;?>
</div>
</div>
