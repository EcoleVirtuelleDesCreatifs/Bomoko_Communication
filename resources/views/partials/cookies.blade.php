@if(setting('ga4_id'))
<div class="cookie-bar" id="cookieBar" role="dialog" aria-live="polite" aria-label="Gestion des cookies" hidden>
  <p class="mb-0">Nous utilisons un cookie de mesure d'audience (Google Analytics) pour améliorer le site, uniquement avec votre accord. <a href="{{ route('confidentialite') }}">En savoir plus</a></p>
  <div class="d-flex gap-2 flex-shrink-0"><button type="button" class="btn btn-sm btn-ghost-dark" data-consent="no">Refuser</button><button type="button" class="btn btn-sm btn-or" data-consent="yes">Accepter</button></div>
</div>
<script>
(function(){var id=@json(setting('ga4_id'));var k='bmk-consent';
function load(){if(window._ga)return;window._ga=1;var s=document.createElement('script');s.async=1;s.src='https://www.googletagmanager.com/gtag/js?id='+id;document.head.appendChild(s);
window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments)};gtag('js',new Date());gtag('config',id,{anonymize_ip:true,cookie_expires:33696000,cookie_update:false});}
var v=null;try{v=localStorage.getItem(k)}catch(e){}
document.addEventListener('DOMContentLoaded',function(){var bar=document.getElementById('cookieBar');
if(v==='yes')load();else if(!v)bar.hidden=false;
bar.querySelectorAll('[data-consent]').forEach(function(b){b.addEventListener('click',function(){try{localStorage.setItem(k,b.dataset.consent)}catch(e){}bar.hidden=true;if(b.dataset.consent==='yes')load();});});
document.querySelectorAll('[data-cookie-settings]').forEach(function(b){b.addEventListener('click',function(){bar.hidden=false;});});});})();
</script>
@endif
