/* Smart AI Assistant v2 — Chat Widget (Arabic/RTL + Direct Answers) */
(function(){
'use strict';
if(!window.saaChat)return;
const cfg=window.saaChat;
const t=cfg.i18n;

const widget=document.querySelector('.saa-widget');
if(!widget)return;

const toggleBtn=widget.querySelector('.saa-toggle');
const windowEl=widget.querySelector('.saa-window');
const messagesEl=widget.querySelector('.saa-messages');
const suggestionsEl=widget.querySelector('.saa-suggestions');
const form=widget.querySelector('.saa-form');
const textarea=form.querySelector('textarea');
const sendBtn=form.querySelector('button');

// Set dir
if(cfg.isRtl){widget.setAttribute('dir','rtl');document.documentElement.setAttribute('dir','rtl');}

// Session
let sessionId=localStorage.getItem('saa_session')||crypto.randomUUID();
localStorage.setItem('saa_session',sessionId);

// Escape HTML
function esc(v){const d=document.createElement('div');d.textContent=v;return d.innerHTML;}

// Simple Markdown renderer
function md(text){
  let h=esc(text);
  h=h.replace(/```([\s\S]*?)```/g,'<pre style="position:relative"><code>$1</code><button class="saa-copy-btn" onclick="saa_copy(this)">'+t.copy+'</button></pre>');
  h=h.replace(/`([^`]+)`/g,'<code>$1</code>');
  h=h.replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>');
  h=h.replace(/\*([^*]+)\*/g,'<em>$1</em>');
  h=h.replace(/!\[([^\]]*)\]\((https?:\/\/[^)]+)\)/g,'<img src="$2" alt="$1" style="max-width:100%;border-radius:6px;">');
  h=h.replace(/\[([^\]]+)\]\((https?:\/\/[^)]+)\)/g,'<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
  h=h.replace(/^#{3}\s+(.+)$/gm,'<h3>$1</h3>');
  h=h.replace(/^#{2}\s+(.+)$/gm,'<h2>$1</h2>');
  h=h.replace(/^#{1}\s+(.+)$/gm,'<h1>$1</h1>');
  h=h.replace(/^\s*[-*]\s+(.+)$/gm,'<li>$1</li>');
  h=h.replace(/(<li>.*<\/li>)+/gs,m=>'<ul>'+m+'</ul>');
  h=h.replace(/\n/g,'<br>');
  return h;
}

// Copy code helper
window.saa_copy=function(btn){
  const code=btn.previousElementSibling;
  navigator.clipboard.writeText(code.textContent).then(()=>{
    btn.textContent=t.copied;
    setTimeout(()=>btn.textContent=t.copy,2000);
  });
};

function addMessage(role,content,isDirect,sources){
  const wrap=document.createElement('div');
  wrap.className='saa-message saa-'+role;

  const bubble=document.createElement('div');
  bubble.className='saa-bubble';
  bubble.innerHTML=role==='assistant'?md(content):esc(content);
  wrap.appendChild(bubble);

  // Metadata row
  const meta=document.createElement('div');
  meta.className='saa-msg-meta';
  const time=document.createElement('span');
  time.className='saa-msg-time';
  time.textContent=new Date().toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});
  meta.appendChild(time);
  if(isDirect){
    const badge=document.createElement('span');
    badge.className='saa-direct-badge';
    badge.textContent=t.directBadge;
    meta.appendChild(badge);
  }
  wrap.appendChild(meta);

  // Sources
  if(sources&&sources.length){
    const srcDiv=document.createElement('div');
    srcDiv.className='saa-sources';
    const label=document.createElement('span');
    label.style.fontSize='11px';label.style.color='#6b7280';label.textContent=t.sources+' ';
    srcDiv.appendChild(label);
    sources.slice(0,3).forEach(s=>{
      const a=document.createElement('a');
      a.href=s.url;a.target='_blank';a.rel='noopener noreferrer';
      a.textContent=s.title||s.url;
      srcDiv.appendChild(a);
    });
    wrap.appendChild(srcDiv);
  }

  messagesEl.appendChild(wrap);
  messagesEl.scrollTop=messagesEl.scrollHeight;
}

function addTyping(){
  const row=document.createElement('div');
  row.className='saa-message saa-assistant saa-typing-row';
  row.innerHTML='<div class="saa-bubble saa-typing"><span></span><span></span><span></span></div>';
  messagesEl.appendChild(row);
  messagesEl.scrollTop=messagesEl.scrollHeight;
  return row;
}

function renderSuggestions(){
  suggestionsEl.innerHTML='';
  (cfg.suggestedQuestions||[]).slice(0,4).forEach(q=>{
    const btn=document.createElement('button');
    btn.type='button';
    btn.className='saa-suggestion-btn';
    btn.textContent=q;
    btn.addEventListener('click',()=>{textarea.value=q;sendBtn.click();});
    suggestionsEl.appendChild(btn);
  });
}

async function sendMessage(){
  const msg=textarea.value.trim();
  if(!msg)return;
  textarea.value='';
  textarea.style.height='auto';
  sendBtn.disabled=true;
  suggestionsEl.innerHTML='';
  addMessage('user',msg,false,[]);
  const typing=addTyping();

  const body=new FormData();
  body.append('action','saa_chat');
  body.append('nonce',cfg.nonce);
  body.append('message',msg);
  body.append('sessionId',sessionId);

  try{
    const res=await fetch(cfg.ajaxUrl,{method:'POST',credentials:'same-origin',body});
    const data=await res.json();
    typing.remove();
    if(!data.success){addMessage('assistant',data.data&&data.data.message?data.data.message:t.error,false,[]);return;}
    sessionId=data.data.sessionId||sessionId;
    localStorage.setItem('saa_session',sessionId);
    addMessage('assistant',data.data.answer,!!data.data.isDirect,data.data.sources||[]);
  }catch(e){typing.remove();addMessage('assistant',t.error,false,[]);}
  finally{sendBtn.disabled=false;textarea.focus();}
}

// Events
toggleBtn.addEventListener('click',()=>{
  const hidden=windowEl.hidden;
  windowEl.hidden=!hidden;
  if(!hidden)return;
  if(!messagesEl.children.length){addMessage('assistant',cfg.welcomeMsg,false,[]);renderSuggestions();}
  textarea.focus();
});

widget.querySelector('.saa-close').addEventListener('click',()=>{windowEl.hidden=true;});

form.addEventListener('submit',e=>{e.preventDefault();sendMessage();});
textarea.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();sendMessage();}});
textarea.addEventListener('input',function(){this.style.height='auto';this.style.height=Math.min(this.scrollHeight,100)+'px';});

// Placeholder RTL
textarea.placeholder=t.placeholder;

})();
