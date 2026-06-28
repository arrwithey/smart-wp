<?php
/**
 * Chat Widget Template
 * @package Smart_AI_Assistant
 * @var array<string,mixed> $settings
 */
if(!defined('ABSPATH'))exit;
$dir  = is_rtl()?'rtl':'ltr';
$pos  = (string)($settings['widget_position']??'right');
$logo = (string)($settings['assistant_logo']??'');
$avy  = (string)($settings['assistant_avatar']??'');
$name = (string)($settings['assistant_name']??__('المساعد','smart-ai-assistant'));
?>
<div class="saa-widget saa-<?php echo esc_attr($pos);?>" dir="<?php echo esc_attr($dir);?>" data-theme="<?php echo esc_attr($settings['default_theme']??'light');?>">
  <button class="saa-toggle" type="button" aria-label="<?php echo esc_attr($name);?>">
    <?php if($logo):?><img src="<?php echo esc_url($logo);?>" alt="" style="width:30px;height:30px;border-radius:50%;object-fit:cover;"><?php else:?>💬<?php endif;?>
  </button>
  <section class="saa-window" hidden aria-live="polite" role="dialog" aria-label="<?php echo esc_attr($name);?>">
    <header class="saa-header">
      <div class="saa-brand">
        <?php if($avy):?><img src="<?php echo esc_url($avy);?>" alt=""><?php elseif($logo):?><img src="<?php echo esc_url($logo);?>" alt=""><?php endif;?>
        <div><strong><?php echo esc_html($name);?></strong><small>● <?php esc_html_e('متاح الآن','smart-ai-assistant');?></small></div>
      </div>
      <button class="saa-close" type="button" aria-label="<?php esc_attr_e('إغلاق','smart-ai-assistant');?>">×</button>
    </header>
    <div class="saa-messages" role="log"></div>
    <div class="saa-suggestions"></div>
    <form class="saa-form">
      <textarea rows="1" maxlength="4000" placeholder="<?php esc_attr_e('اكتب سؤالك…','smart-ai-assistant');?>"></textarea>
      <button type="submit" aria-label="<?php esc_attr_e('إرسال','smart-ai-assistant');?>">➤</button>
    </form>
  </section>
</div>
