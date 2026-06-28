<?php if(!defined('ABSPATH'))exit;
$page=max(1,(int)($_GET['paged']??1));
$result=SAA_Direct_Answers::get_all($page,20);
$items=$result['items'];
$total=$result['total'];
$pages=ceil($total/20);
$edit_id=(int)($_GET['edit']??0);
$edit_entry=$edit_id>0?SAA_Direct_Answers::get_by_id($edit_id):null;
?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr';?>">
<h1 class="saa-page-title">⚡ <?php esc_html_e('الإجابات المباشرة','smart-ai-assistant');?>
  <a href="#saa-da-form" class="saa-btn saa-btn-primary" style="font-size:13px;padding:6px 14px;margin-right:12px;">+ <?php esc_html_e('إضافة إجابة','smart-ai-assistant');?></a>
</h1>

<div class="saa-alert saa-alert-info">
  💡 <?php esc_html_e('الإجابات المباشرة تُعاد فوراً دون استدعاء OpenAI — توفير في التكلفة وزيادة في السرعة.','smart-ai-assistant');?>
  <?php esc_html_e('يمكنك ضبط نسبة التطابق المطلوبة لكل إجابة.','smart-ai-assistant');?>
</div>

<!-- إعداد الإجابات المباشرة -->
<div class="saa-card" style="margin-bottom:20px;">
<div class="saa-card-head"><h2><?php esc_html_e('إعدادات عامة','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
<form method="post"><<?php wp_nonce_field('saa_save_settings');?><input type="hidden" name="saa_settings_submit" value="1">
<div class="saa-field-row">
  <label><?php esc_html_e('تفعيل الإجابات المباشرة','smart-ai-assistant');?></label>
  <label class="saa-toggle"><input type="checkbox" name="saa_settings[enable_direct_answers]" value="1" <?php checked($settings['enable_direct_answers']??true);?>><span class="saa-toggle-slider"></span></label>
</div>
<div class="saa-field-row">
  <label><?php esc_html_e('نسبة التطابق الافتراضية','smart-ai-assistant');?> (0–1)</label>
  <input type="number" name="saa_settings[direct_answer_threshold]" value="<?php echo esc_attr($settings['direct_answer_threshold']??0.40);?>" min="0.1" max="1" step="0.05" class="saa-input" style="max-width:100px;">
  <p class="saa-desc"><?php esc_html_e('الحد الأدنى من التشابه للتفعيل (مثال: 0.40 = 40%)','smart-ai-assistant');?></p>
</div>
<button type="submit" class="saa-btn saa-btn-outline">💾 <?php esc_html_e('حفظ','smart-ai-assistant');?></button>
</form>
</div></div>

<!-- نموذج الإضافة/التعديل -->
<div class="saa-card" id="saa-da-form">
<div class="saa-card-head"><h2><?php echo $edit_entry?esc_html__('تعديل إجابة','smart-ai-assistant'):esc_html__('إضافة إجابة مباشرة','smart-ai-assistant');?></h2></div>
<div class="saa-card-body">
<input type="hidden" id="da-id" value="<?php echo esc_attr($edit_entry?$edit_entry['id']:0);?>">
<div class="saa-field-row">
  <label><?php esc_html_e('السؤال المتوقع','smart-ai-assistant');?> <span class="required">*</span></label>
  <textarea id="da-question" class="saa-input saa-textarea" rows="2" placeholder="<?php esc_attr_e('مثال: كيف يمكنني التواصل معكم؟','smart-ai-assistant');?>"><?php echo esc_textarea($edit_entry?$edit_entry['question']:'');?></textarea>
</div>
<div class="saa-field-row">
  <label><?php esc_html_e('الإجابة المباشرة','smart-ai-assistant');?> <span class="required">*</span></label>
  <textarea id="da-answer" class="saa-input saa-textarea" rows="4" placeholder="<?php esc_attr_e('الإجابة التي ستُعرض فوراً…','smart-ai-assistant');?>"><?php echo esc_textarea($edit_entry?$edit_entry['answer']:'');?></textarea>
</div>
<div class="saa-field-row">
  <label><?php esc_html_e('كلمات مفتاحية','smart-ai-assistant');?></label>
  <input type="text" id="da-keywords" class="saa-input" value="<?php echo esc_attr($edit_entry?$edit_entry['keywords']:'');?>" placeholder="<?php esc_attr_e('تواصل, اتصال, هاتف (مفصولة بفاصلة)','smart-ai-assistant');?>">
  <p class="saa-desc"><?php esc_html_e('كلمات إذا وُجدت في سؤال المستخدم تُفعّل هذه الإجابة فوراً.','smart-ai-assistant');?></p>
</div>
<div style="display:flex;gap:20px;flex-wrap:wrap;">
<div class="saa-field-row" style="flex:1;">
  <label><?php esc_html_e('نسبة التطابق','smart-ai-assistant');?></label>
  <input type="number" id="da-threshold" class="saa-input" value="<?php echo esc_attr($edit_entry?$edit_entry['match_threshold']:0.40);?>" min="0.1" max="1" step="0.05" style="max-width:90px;">
</div>
<div class="saa-field-row" style="flex:1;">
  <label><?php esc_html_e('الترتيب','smart-ai-assistant');?></label>
  <input type="number" id="da-order" class="saa-input" value="<?php echo esc_attr($edit_entry?$edit_entry['sort_order']:0);?>" style="max-width:80px;">
</div>
<div class="saa-field-row" style="flex:1;">
  <label><?php esc_html_e('الحالة','smart-ai-assistant');?></label>
  <select id="da-status" class="saa-input">
    <option value="active" <?php selected($edit_entry?$edit_entry['status']:'active','active');?>><?php esc_html_e('مفعّل','smart-ai-assistant');?></option>
    <option value="inactive" <?php selected($edit_entry?$edit_entry['status']:'active','inactive');?>><?php esc_html_e('معطّل','smart-ai-assistant');?></option>
  </select>
</div>
</div>
<button id="saa-save-da" class="saa-btn saa-btn-primary">💾 <?php esc_html_e('حفظ الإجابة','smart-ai-assistant');?></button>
</div></div>

<!-- قائمة الإجابات -->
<div class="saa-card">
<div class="saa-card-head"><h2><?php printf(esc_html__('الإجابات المحفوظة (%d)','smart-ai-assistant'),$total);?></h2></div>
<div class="saa-card-body" style="padding:0;">
<table class="saa-table">
<thead><tr><th>#</th><th><?php esc_html_e('السؤال','smart-ai-assistant');?></th><th><?php esc_html_e('الكلمات المفتاحية','smart-ai-assistant');?></th><th><?php esc_html_e('التطابق','smart-ai-assistant');?></th><th><?php esc_html_e('الاستخدام','smart-ai-assistant');?></th><th><?php esc_html_e('الحالة','smart-ai-assistant');?></th><th><?php esc_html_e('إجراءات','smart-ai-assistant');?></th></tr></thead>
<tbody>
<?php if(empty($items)):?>
<tr><td colspan="7" style="text-align:center;padding:24px;color:#888;"><?php esc_html_e('لا توجد إجابات مباشرة. أضف الأولى!','smart-ai-assistant');?></td></tr>
<?php else:foreach($items as $item):?>
<tr>
<td><?php echo esc_html($item['id']);?></td>
<td>
  <strong><?php echo esc_html(mb_substr($item['question'],0,80));?></strong>
  <div style="font-size:11px;color:#888;margin-top:3px;"><?php echo esc_html(mb_substr(wp_strip_all_tags($item['answer']),0,60));?>…</div>
</td>
<td style="font-size:12px;color:#555;"><?php echo esc_html($item['keywords']?:'—');?></td>
<td><span class="saa-badge"><?php echo esc_html(number_format((float)$item['match_threshold']*100));?>%</span></td>
<td><strong><?php echo esc_html(number_format((int)$item['hit_count']));?></strong></td>
<td>
  <span class="saa-badge <?php echo $item['status']==='active'?'saa-badge-ok':'saa-badge-muted';?>">
    <?php echo $item['status']==='active'?esc_html__('مفعّل','smart-ai-assistant'):esc_html__('معطّل','smart-ai-assistant');?>
  </span>
</td>
<td style="display:flex;gap:4px;">
  <a href="?page=saa-direct-answers&edit=<?php echo esc_attr($item['id']);?>#saa-da-form" class="saa-btn saa-btn-ghost" style="padding:4px 8px;">✏️</a>
  <button class="saa-btn saa-btn-ghost saa-toggle-da" data-id="<?php echo esc_attr($item['id']);?>" style="padding:4px 8px;"><?php echo $item['status']==='active'?'⏸':'▶';?></button>
  <button class="saa-btn saa-btn-ghost saa-del-da" data-id="<?php echo esc_attr($item['id']);?>" style="padding:4px 8px;color:#dc2626;">🗑</button>
</td>
</tr>
<?php endforeach;endif;?>
</tbody></table>
</div>
<?php if($pages>1):?>
<div class="saa-card-footer"><?php for($i=1;$i<=$pages;$i++):?>
<a href="?page=saa-direct-answers&paged=<?php echo $i;?>" class="saa-btn <?php echo $i===$page?'saa-btn-primary':'saa-btn-ghost';?>" style="padding:5px 10px;"><?php echo $i;?></a>
<?php endfor;?></div><?php endif;?>
</div></div>
