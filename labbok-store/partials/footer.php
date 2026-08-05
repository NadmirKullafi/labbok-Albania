</main>

<footer class="bg-clay text-white/80 mt-24">
  <!-- Main footer grid -->
  <div class="max-w-[1400px] mx-auto px-6 pt-16 pb-12 grid grid-cols-2 md:grid-cols-4 gap-10">
    <div class="col-span-2 md:col-span-1">
      <div class="font-sans font-semibold text-[16px] tracking-[0.28em] uppercase text-white mb-4">LABBOK</div>
      <p class="text-[13px] text-white/55 leading-relaxed mb-5">Kozmetikë organike e çmuar, e punuar me dorë me përbërës natyralë dhe paketim pa mbetje.</p>
      <ul class="space-y-2 text-[13px] text-white/55">
        <li><a href="<?= h(CONTACT_MAPS_URL) ?>" class="hover:text-white transition-colors">📍 <?= h(CONTACT_ADDRESS) ?></a></li>
        <li><a href="tel:<?= h(preg_replace('/\s+/', '', CONTACT_PHONE)) ?>" class="hover:text-white transition-colors">☎ <?= h(CONTACT_PHONE) ?></a></li>
        <li><a href="mailto:<?= h(CONTACT_EMAIL) ?>" class="hover:text-white transition-colors">✉ <?= h(CONTACT_EMAIL) ?></a></li>
        <li><a href="<?= h(INSTAGRAM_URL) ?>" class="hover:text-white transition-colors">◎ <?= h(INSTAGRAM_HANDLE) ?></a></li>
      </ul>
    </div>
    <div>
      <h4 class="text-[11px] uppercase tracking-[0.14em] font-semibold text-white mb-5">Dyqani</h4>
      <ul class="space-y-3 text-[13px] text-white/55">
        <li><a href="<?= url('/shop.php') ?>" class="hover:text-white transition-colors">Të gjitha produktet</a></li>
        <li><a href="<?= url('/shop.php?cat=face-care') ?>" class="hover:text-white transition-colors">Kujdesi për fytyrën</a></li>
        <li><a href="<?= url('/shop.php?cat=body-care') ?>" class="hover:text-white transition-colors">Kujdesi për trupin</a></li>
        <li><a href="<?= url('/track.php') ?>" class="hover:text-white transition-colors">Gjurmo porosinë</a></li>
      </ul>
    </div>
    <div>
      <h4 class="text-[11px] uppercase tracking-[0.14em] font-semibold text-white mb-5">Labbok</h4>
      <ul class="space-y-3 text-[13px] text-white/55">
        <li><a href="<?= url('/about.php') ?>" class="hover:text-white transition-colors">Historia jonë</a></li>
        <li><a href="<?= url('/contact.php') ?>" class="hover:text-white transition-colors">Na kontaktoni</a></li>
        <li><a href="<?= url('/account/index.php') ?>" class="hover:text-white transition-colors">Llogaria ime</a></li>
      </ul>
    </div>
    <div>
      <h4 class="text-[11px] uppercase tracking-[0.14em] font-semibold text-white mb-5">Qëndro në kontakt</h4>
      <p class="text-[13px] text-white/55 mb-4 leading-relaxed">Ritualet, risitë dhe ofertat tona.</p>
      <a href="<?= url('/contact.php') ?>" class="inline-block px-5 py-2.5 border border-white/50 text-[11px] uppercase tracking-[0.12em] font-semibold text-white hover:bg-white hover:text-clay transition-colors">Na shkruani</a>
      <!-- Social -->
      <div class="flex items-center gap-4 mt-6 text-white/70">
        <a href="<?= h(INSTAGRAM_URL) ?>" aria-label="Instagram" class="hover:text-white transition-colors"><svg class="w-[18px] h-[18px]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.2c3.2 0 3.6 0 4.9.1 1.2.1 1.8.3 2.2.4.6.2 1 .5 1.4.9.4.4.7.8.9 1.4.2.5.4 1 .4 2.2.1 1.3.1 1.7.1 4.9s0 3.6-.1 4.9c-.1 1.2-.3 1.8-.4 2.2-.2.6-.5 1-.9 1.4-.4.4-.8.7-1.4.9-.5.2-1 .4-2.2.4-1.3.1-1.7.1-4.9.1s-3.6 0-4.9-.1c-1.2-.1-1.8-.3-2.2-.4-.6-.2-1-.5-1.4-.9-.4-.4-.7-.8-.9-1.4-.2-.5-.4-1-.4-2.2C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.9c.1-1.2.3-1.8.4-2.2.2-.6.5-1 .9-1.4.4-.4.8-.7 1.4-.9.5-.2 1-.4 2.2-.4C8.4 2.2 8.8 2.2 12 2.2Zm0 1.8c-3.1 0-3.5 0-4.7.1-.9 0-1.4.2-1.7.3-.4.2-.7.4-1 .7-.3.3-.5.6-.7 1-.1.3-.3.8-.3 1.7-.1 1.2-.1 1.6-.1 4.7s0 3.5.1 4.7c0 .9.2 1.4.3 1.7.2.4.4.7.7 1 .3.3.6.5 1 .7.3.1.8.3 1.7.3 1.2.1 1.6.1 4.7.1s3.5 0 4.7-.1c.9 0 1.4-.2 1.7-.3.4-.2.7-.4 1-.7.3-.3.5-.6.7-1 .1-.3.3-.8.3-1.7.1-1.2.1-1.6.1-4.7s0-3.5-.1-4.7c0-.9-.2-1.4-.3-1.7-.2-.4-.4-.7-.7-1-.3-.3-.6-.5-1-.7-.3-.1-.8-.3-1.7-.3-1.2-.1-1.6-.1-4.7-.1Zm0 3.1a4.9 4.9 0 1 1 0 9.8 4.9 4.9 0 0 1 0-9.8Zm0 8a3.1 3.1 0 1 0 0-6.2 3.1 3.1 0 0 0 0 6.2Zm6.3-8.2a1.15 1.15 0 1 1-2.3 0 1.15 1.15 0 0 1 2.3 0Z"/></svg></a>
        <a href="#" aria-label="Facebook" class="hover:text-white transition-colors"><svg class="w-[18px] h-[18px]" fill="currentColor" viewBox="0 0 24 24"><path d="M13.5 21v-8h2.7l.4-3.1h-3.1V7.9c0-.9.3-1.5 1.6-1.5h1.6V3.6c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.1v2.3H7.9V13h2.4v8h3.2Z"/></svg></a>
        <a href="#" aria-label="TikTok" class="hover:text-white transition-colors"><svg class="w-[18px] h-[18px]" fill="currentColor" viewBox="0 0 24 24"><path d="M16.6 5.8c-.9-.6-1.5-1.5-1.7-2.6 0-.2-.1-.5-.1-.7h-2.8v11.5c0 1.4-1.1 2.5-2.5 2.5S7 15.4 7 14s1.1-2.5 2.5-2.5c.3 0 .5 0 .8.1V8.7c-.3 0-.5-.1-.8-.1A5.3 5.3 0 0 0 4.2 14 5.3 5.3 0 0 0 14.8 14V8.3c1 .7 2.3 1.2 3.6 1.2V6.7c-.7 0-1.4-.2-1.8-.9Z"/></svg></a>
        <a href="#" aria-label="YouTube" class="hover:text-white transition-colors"><svg class="w-[18px] h-[18px]" fill="currentColor" viewBox="0 0 24 24"><path d="M23 12s0-3.1-.4-4.6c-.2-.8-.9-1.5-1.7-1.7C19.4 5.3 12 5.3 12 5.3s-7.4 0-8.9.4c-.8.2-1.5.9-1.7 1.7C1 8.9 1 12 1 12s0 3.1.4 4.6c.2.8.9 1.5 1.7 1.7 1.5.4 8.9.4 8.9.4s7.4 0 8.9-.4c.8-.2 1.5-.9 1.7-1.7.4-1.5.4-4.6.4-4.6Zm-13 3V9l5 3-5 3Z"/></svg></a>
      </div>
    </div>
  </div>

  <!-- Bottom bar -->
  <div class="border-t border-white/15">
    <div class="max-w-[1400px] mx-auto px-6 py-5 flex flex-col gap-4 text-[11px] text-white/45">
      <div class="flex flex-col sm:flex-row gap-2 sm:items-center sm:justify-between">
        <span class="flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c2.5 0 4.5-4 4.5-9S14.5 3 12 3 7.5 7 7.5 12s2 9 4.5 9ZM3.6 9h16.8M3.6 15h16.8"/></svg>
          Country/Region: Shqipëria
        </span>
        <span>© <?= date('Y') ?> <?= h(SITE_NAME) ?>. Të gjitha të drejtat e rezervuara.</span>
        <a href="#top" id="toTop" aria-label="Lart" class="hidden sm:flex items-center justify-center w-9 h-9 border border-white/30 hover:bg-white hover:text-clay transition-colors self-end sm:self-auto">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5"/></svg>
        </a>
      </div>
      <div class="flex flex-wrap gap-x-4 gap-y-1">
        <a href="<?= url('/about.php') ?>" class="hover:text-white transition-colors">Njoftim ligjor & Kushtet</a>
        <span class="text-white/20">/</span>
        <a href="<?= url('/about.php') ?>" class="hover:text-white transition-colors">Politika e privatësisë</a>
        <span class="text-white/20">/</span>
        <a href="<?= url('/about.php') ?>" class="hover:text-white transition-colors">Transporti & Kthimet</a>
      </div>
    </div>
  </div>
</footer>
<script>
  (function(){var t=document.getElementById('toTop');if(t)t.addEventListener('click',function(e){e.preventDefault();window.scrollTo({top:0,behavior:'smooth'});});})();
</script>

<script>
/* Wishlist AJAX toggle: pa rifreskim faqe.
   Klikimi mbi butonin e zemres dergon POST me X-Requested-With, dhe wishlist.php
   kthen JSON {ok, saved, count}. Kete metode e mbeshtet tashme serveri; kete skript
   e ben pjese te fillimit qe formulari te mos kryeje submit normal. */
(function(){
  var HEART_OUTLINE = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3.5 h-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>';
  var HEART_FILLED  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3.5 h-3.5"><path fill-rule="evenodd" d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" clip-rule="evenodd"/></svg>';

  /* Kujdes: forma ka nje <input name="action">, i cili mbivendos veti-në form.action ne
     JS (dhe kthen element-in, jo URL-në). Ndaj marrim URL-në me getAttribute("action"). */
  function wishlistUrl(f) {
    if (!f || f.tagName !== 'FORM') return null;
    var url = f.getAttribute('action') || '';
    if (url.indexOf('/wishlist.php') === -1) return null;
    if (!f.querySelector('input[name="action"][value="toggle"]')) return null;
    return url;
  }

  document.addEventListener('submit', function(e){
    var form = e.target;
    var url = wishlistUrl(form);
    if (!url) return;
    e.preventDefault();

    var btn = form.querySelector('button');
    if (btn) btn.disabled = true;

    fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
      body: new FormData(form),
      credentials: 'same-origin'
    })
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (!d || !d.ok) return;
        // Kaloje pamjen: konturi <-> e mbushur, e ndrysho ngjyren te butoni.
        if (btn) {
          btn.innerHTML = d.saved ? HEART_FILLED : HEART_OUTLINE;
          btn.classList.toggle('text-sale', !!d.saved);
          btn.classList.toggle('text-ink/60', !d.saved);
          btn.title = d.saved ? 'Hiq nga të preferuarat' : 'Shto te të preferuarat';
        }
        // Perditeso numerin e "Të preferuarat" te header (nese ekziston).
        var counters = document.querySelectorAll('[data-wishlist-count]');
        counters.forEach(function(el){
          el.textContent = d.count ? ' (' + d.count + ')' : '';
        });
      })
      .catch(function(){ /* nese deshton, formulari s'u dergua — perdoruesi mund te provoje serish */ })
      .finally(function(){ if (btn) btn.disabled = false; });
  });
})();
</script>

<?php if (ANTHROPIC_API_KEY !== ''): ?>
<!-- AI shopping assistant -->
<div id="lab-ai">
  <button id="lab-ai-btn" aria-label="Pyet asistentin LABBOK"
    style="position:fixed;left:20px;bottom:20px;z-index:60;width:52px;height:52px;border-radius:50%;background:#0e2243;color:#fff;font-family:'Inter',sans-serif;font-size:13px;font-weight:600;letter-spacing:.05em;box-shadow:0 6px 20px rgba(14,34,67,.3);cursor:pointer">AI</button>
  <div id="lab-ai-panel" style="display:none;position:fixed;left:20px;bottom:84px;z-index:60;width:340px;max-width:calc(100vw - 40px);background:#fff;border:1px solid #c4c8ce;box-shadow:0 12px 40px rgba(14,34,67,.15);overflow:hidden;font-family:'Inter',sans-serif">
    <div style="background:#0e2243;color:#fff;padding:14px 16px;font-size:14px;font-weight:600;letter-spacing:.05em">Asistenti LABBOK</div>
    <div id="lab-ai-log" style="height:300px;overflow-y:auto;padding:14px;font-size:14px;color:#0e2243"></div>
    <form id="lab-ai-form" style="display:flex;border-top:1px solid #c4c8ce">
      <input id="lab-ai-input" autocomplete="off" placeholder="Pyet për produktet tona…" style="flex:1;border:0;padding:12px 14px;font-size:13px;outline:none;font-family:'Inter',sans-serif;color:#0e2243">
      <button style="border:0;background:#0e2243;color:#fff;padding:0 18px;cursor:pointer;font-family:'Inter',sans-serif;font-size:12px;font-weight:600;letter-spacing:.05em;text-transform:uppercase">Dërgo</button>
    </form>
  </div>
</div>
<script>
(function(){
  var btn=document.getElementById('lab-ai-btn'),panel=document.getElementById('lab-ai-panel'),
      log=document.getElementById('lab-ai-log'),form=document.getElementById('lab-ai-form'),
      input=document.getElementById('lab-ai-input'),history=[];
  btn.onclick=function(){panel.style.display=panel.style.display==='none'?'block':'none';if(panel.style.display==='block')input.focus();};
  function add(role,text){var d=document.createElement('div');d.style.margin='6px 0';d.style.padding='10px 12px';
    d.style.background=role==='user'?'#edeef0':'#f5f6f7';d.style.whiteSpace='pre-wrap';d.style.fontSize='13px';d.style.lineHeight='1.5';d.textContent=text;log.appendChild(d);log.scrollTop=log.scrollHeight;return d;}
  add('assistant','Përshëndetje! Mund t\'ju ndihmoj të gjeni produktin e duhur LABBOK. Çfarë po kërkoni?');
  form.onsubmit=function(e){e.preventDefault();var msg=input.value.trim();if(!msg)return;input.value='';add('user',msg);
    history.push({role:'user',content:msg});var t=add('assistant','…');
    fetch('<?= url('/ai-chat.php') ?>',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({messages:history})})
      .then(function(r){return r.json();}).then(function(d){t.textContent=d.reply||d.error||'Na vjen keq, ndodhi një gabim.';
        if(d.reply)history.push({role:'assistant',content:d.reply});log.scrollTop=log.scrollHeight;})
      .catch(function(){t.textContent='Na vjen keq, nuk mund të kontaktoj asistentin.';});};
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
