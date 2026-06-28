<?php if(!defined('ABSPATH'))exit;
global $wpdb;
$conv_t=SAA_Database::table('conversations');
$msg_t=SAA_Database::table('messages');
$page=max(1,(int)($_GET['paged']??1));
$per=20;$offset=($page-1)*$per;
$total=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$conv_t}");
$rows=$wpdb->get_results($wpdb->prepare("SELECT c.*,(SELECT COUNT(*) FROM {$msg_t} m WHERE m.conversation_id=c.id) msg_count FROM {$conv_t} c ORDER BY c.updated_at DESC LIMIT %d OFFSET %d",$per,$offset),ARRAY_A);
?>
<div class="wrap saa-wrap" dir="<?php echo is_rtl()?'rtl':'ltr';?>">
<h1 class="saa-page-title">💬 <?php printf(esc_html__('المحادثات (%d)','smart-ai-assistant'),$total);?></h1>
<div class="saa-card"><div class="saa-card-body" style="padding:0;">
<table class="saa-table"><thead><tr><th>#</th><th><?php esc_html_e('الجلسة','smart-ai-assistant');?></th><th><?php esc_html_e('الرسائل','smart-ai-assistant');?></th><th><?php esc_html_e('التقييم','smart-ai-assistant');?></th><th><?php esc_html_e('التاريخ','smart-ai-assistant');?></th></tr></thead>
<tbody>
<?php if(empty($rows)):?><tr><td colspan="5" style="text-align:center;padding:24px;"><?php esc_html_e('لا توجد محادثات بعد.','smart-ai-assistant');?></td></tr>
<?php else:foreach($rows as $r):?>
<tr>
<td><?php echo esc_html($r['id']);?></td>
<td><code style="font-size:11px;"><?php echo esc_html(substr($r['session_id'],0,18));?>…</code></td>
<td><strong><?php echo esc_html($r['msg_count']);?></strong></td>
<td><?php echo $r['rating']===null?'—':($r['rating']?'👍':'👎');?></td>
<td style="font-size:12px;"><?php echo esc_html(human_time_diff(strtotime($r['updated_at']),time()));?> <?php esc_html_e('مضت','smart-ai-assistant');?></td>
</tr><?php endforeach;endif;?>
</tbody></table></div>
<?php if(ceil($total/$per)>1):?><div class="saa-card-footer"><?php for($i=1;$i<=ceil($total/$per);$i++):?><a href="?page=saa-conversations&paged=<?php echo $i;?>" class="saa-btn <?php echo $i===$page?'saa-btn-primary':'saa-btn-ghost';?>" style="padding:5px 9px;"><?php echo $i;?></a><?php endfor;?></div><?php endif;?>
</div></div>
