/* Smart AI Assistant v2 — Admin JS */
(function($){
'use strict';
if(typeof saaAdmin==='undefined')return;
const cfg=saaAdmin;

// Toast notifications
function toast(msg,type='ok'){
  if(!$('#saa-toast').length)$('body').append('<div id="saa-toast"></div>');
  const t=$('<div class="saa-toast '+type+'">'+msg+'</div>');
  $('#saa-toast').append(t);
  setTimeout(()=>t.fadeOut(300,()=>t.remove()),3000);
}

// Color pickers
$(()=>{
  $('.saa-color-picker').wpColorPicker();

  // Image picker
  $(document).on('click','.saa-pick-image',function(e){
    e.preventDefault();
    const $btn=$(this);
    const $field=$($btn.data('target'));
    const $prev=$($btn.data('preview'));
    const frame=wp.media({title:cfg.i18n.selectImage,button:{text:cfg.i18n.useImage},multiple:false,library:{type:'image'}});
    frame.on('select',function(){
      const att=frame.state().get('selection').first().toJSON();
      $field.val(att.url);
      if($prev.length)$prev.html('<img src="'+att.url+'" alt="">');
    });
    frame.open();
  });

  // Test API
  $('#saa-test-api').on('click',function(){
    const $btn=$(this);
    $btn.prop('disabled',true).text(cfg.i18n.testing);
    $.post(cfg.ajaxUrl,{action:'saa_test_api',nonce:cfg.nonce})
      .done(res=>{
        if(res.success){
          toast(res.data.message,'ok');
          $('#saa-api-result').html('<span class="saa-badge saa-badge-ok">✓ متصل</span>');
        }else{
          toast(res.data.message,'err');
          $('#saa-api-result').html('<span class="saa-badge saa-badge-err">✗ '+res.data.message+'</span>');
        }
      })
      .fail(()=>toast(cfg.i18n.error,'err'))
      .always(()=>$btn.prop('disabled',false).text('🔌 اختبار الاتصال'));
  });

  // RAG Reindex AJAX
  $('#saa-reindex-btn').on('click',function(){
    const $btn=$(this);
    if(!confirm('سيتم إعادة فهرسة كل المحتوى. هل تريد المتابعة؟'))return;
    $btn.prop('disabled',true).text(cfg.i18n.indexing);
    $.post(cfg.ajaxUrl,{action:'saa_reindex',nonce:cfg.nonce})
      .done(res=>{
        if(res.success){
          toast(res.data.message,'ok');
          $('#saa-reindex-result').html('<span class="saa-badge saa-badge-ok">'+res.data.message+'</span>');
        }else toast(res.data.message,'err');
      })
      .fail(()=>toast(cfg.i18n.error,'err'))
      .always(()=>$btn.prop('disabled',false).text('⚡ فهرسة الآن (AJAX)'));
  });

  // Clear Cache AJAX
  $('#saa-clear-cache-btn').on('click',function(){
    const $btn=$(this);
    $btn.prop('disabled',true).text(cfg.i18n.clearing);
    $.post(cfg.ajaxUrl,{action:'saa_clear_cache',nonce:cfg.nonce})
      .done(res=>toast(res.data.message,res.success?'ok':'err'))
      .fail(()=>toast(cfg.i18n.error,'err'))
      .always(()=>$btn.prop('disabled',false).text('🗑 مسح الكاش'));
  });

  // ── Direct Answers ──────────────────────────────────────────
  // Save
  $('#saa-save-da').on('click',function(){
    const $btn=$(this);
    const data={
      action:'saa_save_direct_answer', nonce:cfg.nonce,
      id:$('#da-id').val(), question:$('#da-question').val(),
      answer:$('#da-answer').val(), keywords:$('#da-keywords').val(),
      match_threshold:$('#da-threshold').val(),
      sort_order:$('#da-order').val(), status:$('#da-status').val()
    };
    if(!data.question||!data.answer){toast('السؤال والجواب مطلوبان.','err');return;}
    $btn.prop('disabled',true).text(cfg.i18n.saving);
    $.post(cfg.ajaxUrl,data)
      .done(res=>{
        if(res.success){toast(res.data.message,'ok');setTimeout(()=>location.reload(),900);}
        else toast(res.data.message,'err');
      })
      .fail(()=>toast(cfg.i18n.error,'err'))
      .always(()=>$btn.prop('disabled',false).text('💾 حفظ الإجابة'));
  });

  // Delete
  $(document).on('click','.saa-del-da',function(){
    if(!confirm(cfg.i18n.confirmDelete))return;
    const $row=$(this).closest('tr');
    const id=$(this).data('id');
    $.post(cfg.ajaxUrl,{action:'saa_delete_direct_answer',nonce:cfg.nonce,id:id})
      .done(res=>{
        if(res.success){$row.fadeOut(300,()=>$row.remove());toast(res.data.message,'ok');}
        else toast(res.data.message,'err');
      });
  });

  // Toggle status
  $(document).on('click','.saa-toggle-da',function(){
    const $btn=$(this);
    const id=$btn.data('id');
    $.post(cfg.ajaxUrl,{action:'saa_toggle_direct_answer',nonce:cfg.nonce,id:id})
      .done(res=>{
        if(res.success){toast('تم تغيير الحالة.','ok');setTimeout(()=>location.reload(),700);}
        else toast(res.data.message,'err');
      });
  });

  // Range inputs — live value
  $(document).on('input','input[type="range"]',function(){
    $(this).next('strong').text($(this).val());
  });
});
})(jQuery);
