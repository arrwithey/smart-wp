<?php if(!defined('ABSPATH'))exit;
global $wpdb;
$table=SAA_Database::table('logs');
$level=sanitize_key($_GET['level']??'');
$page=max(1,(int)($_GET['paged']??1));
$per=50;$offset=($page-1)*$per;
$where=$level?$wpdb->prepare(' WHERE level=%s',$level):'';
$total=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$table}{$where}");
$logs=$wpdb->get_results($wpdb->prepare("SELECT * FROM {$table}{$where} ORDER BY id DESC LIMIT %d OFFSET %d",$per,$offset),ARRAY_A);
$colors=['info'=>'saa-badge-ok','warning'=>'saa-badge-warn','error'=>'saa-badge-err','debug'=>'saa-badge-muted'];
?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr';?>">
<h1 class="saa-page-title">📋 <?php esc_html_e('السجلات','smart-ai-assistant');?></h1>
<div style="display:flex;gap:8px;margin-bottom:16px;">
<?php foreach([''=>__('الكل','smart-ai-assistant'),'info'=>'Info','warning'=>'Warning','error'=>'Error'] as $lv=>$lb):?>
<a href="?page=saa-logs<?php echo $lv?"&level={$lv}":'';?>" class="saa-btn <?php echo $level===$lv?'saa-btn-primary':'saa-btn-ghost';?>" style="padding:5px 12px;"><?php echo esc_html($lb);?></a>
<?php endforeach;?>
</div>
<div class="saa-card"><div class="saa-card-body" style="padding:0;">
<table class="saa-table"><thead><tr><th><?php esc_html_e('المستوى','smart-ai-assistant');?></th><th><?php esc_html_e('الرسالة','smart-ai-assistant');?></th><th><?php esc_html_e('التاريخ','smart-ai-assistant');?></th></tr></thead>
<tbody>
<?php if(empty($logs)):?><tr><td colspan="3" style="text-align:center;padding:20px;"><?php esc_html_e('لا توجد سجلات.','smart-ai-assistant');?></td></tr>
<?php else:foreach($logs as $log):?>
<tr><td><span class="saa-badge <?php echo esc_attr($colors[$log['level']]??'saa-badge-muted');?>"><?php echo esc_html($log['level']);?></span></td>
<td><?php echo esc_html($log['message']);?><?php if($log['context']):?><br><small style="color:#999;"><?php echo esc_html(mb_substr($log['context'],0,120));?></small><?php endif;?></td>
<td style="font-size:12px;white-space:nowrap;"><?php echo esc_html(human_time_diff(strtotime($log['created_at']),time()));?> <?php esc_html_e('مضت','smart-ai-assistant');?></td>
</tr><?php endforeach;endif;?>
</tbody></table></div></div></div>
