</main>
<footer class="border-t border-line mt-16">
  <div class="max-w-6xl mx-auto px-5 py-8 text-xs text-ink/60 flex flex-col sm:flex-row gap-2 justify-between">
    <span>© <?= date('Y') ?> <?= h(SITE_NAME) ?> — Organic Cosmetics</span>
    <span>Built with PHP · MySQL · Tailwind</span>
  </div>
</footer>

<?php if (ANTHROPIC_API_KEY !== ''): ?>
<!-- AI shopping assistant -->
<div id="lab-ai">
  <button id="lab-ai-btn" aria-label="Ask LABBOK assistant"
    style="position:fixed;left:20px;bottom:20px;z-index:60;width:56px;height:56px;border-radius:50%;background:#262421;color:#faf8f4;font-family:'Cormorant Garamond',serif;font-size:24px;box-shadow:0 6px 20px rgba(0,0,0,.18);cursor:pointer">L</button>
  <div id="lab-ai-panel" style="display:none;position:fixed;left:20px;bottom:88px;z-index:60;width:340px;max-width:calc(100vw - 40px);background:#fff;border:1px solid #e7e1d7;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.2);overflow:hidden;font-family:Inter,sans-serif">
    <div style="background:#262421;color:#faf8f4;padding:12px 14px;font-family:'Cormorant Garamond',serif;font-size:18px">LABBOK Assistant</div>
    <div id="lab-ai-log" style="height:300px;overflow-y:auto;padding:12px;font-size:14px;color:#262421"></div>
    <form id="lab-ai-form" style="display:flex;border-top:1px solid #e7e1d7">
      <input id="lab-ai-input" autocomplete="off" placeholder="Ask about our products…" style="flex:1;border:0;padding:12px;font-size:14px;outline:none">
      <button style="border:0;background:#b89a68;color:#fff;padding:0 16px;cursor:pointer">Send</button>
    </form>
  </div>
</div>
<script>
(function(){
  var btn=document.getElementById('lab-ai-btn'),panel=document.getElementById('lab-ai-panel'),
      log=document.getElementById('lab-ai-log'),form=document.getElementById('lab-ai-form'),
      input=document.getElementById('lab-ai-input'),history=[];
  btn.onclick=function(){panel.style.display=panel.style.display==='none'?'block':'none';if(panel.style.display==='block')input.focus();};
  function add(role,text){var d=document.createElement('div');d.style.margin='6px 0';d.style.padding='8px 10px';d.style.borderRadius='10px';
    d.style.background=role==='user'?'#faf8f4':'#f3eee5';d.style.whiteSpace='pre-wrap';d.textContent=text;log.appendChild(d);log.scrollTop=log.scrollHeight;return d;}
  add('assistant','Hi! I can help you find the right LABBOK product. What are you looking for?');
  form.onsubmit=function(e){e.preventDefault();var msg=input.value.trim();if(!msg)return;input.value='';add('user',msg);
    history.push({role:'user',content:msg});var t=add('assistant','…');
    fetch('<?= url('/ai-chat.php') ?>',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({messages:history})})
      .then(function(r){return r.json();}).then(function(d){t.textContent=d.reply||d.error||'Sorry, something went wrong.';
        if(d.reply)history.push({role:'assistant',content:d.reply});log.scrollTop=log.scrollHeight;})
      .catch(function(){t.textContent='Sorry, I could not reach the assistant.';});};
})();
</script>
<?php endif; ?>

<?php if (TAWK_PROPERTY_ID !== ''): ?>
<!-- tawk.to live chat -->
<script type="text/javascript">
var Tawk_API=Tawk_API||{},Tawk_LoadStart=new Date();
(function(){
  var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
  s1.async=true;
  s1.src='https://embed.tawk.to/<?= h(TAWK_PROPERTY_ID) ?>/<?= h(TAWK_WIDGET_ID) ?>';
  s1.charset='UTF-8';s1.setAttribute('crossorigin','*');
  s0.parentNode.insertBefore(s1,s0);
})();
</script>
<?php endif; ?>
</body>
</html>
