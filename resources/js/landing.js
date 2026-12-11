import '@fontsource/vazirmatn/400.css';
import '@fontsource/vazirmatn/500.css';
import '@fontsource/vazirmatn/700.css';
import '@fontsource/vazirmatn/800.css';
import '../css/landing.css';
import '../css/play-motion.css';
import {observePageMotion} from './pageMotion';
observePageMotion(document.querySelector('#main'),'.lp-hero-copy,.lp-hero-art,.lp-section-head,.lp-three article,.lp-contact,.lp-faq > div');
import {api} from './api';
// Preserve old root hash links without exposing an application page publicly.
if(/^#\/[a-z-]+(?:\?[^#]*)?$/.test(location.hash))location.replace('/login'+location.hash);
const form=document.getElementById('interest-form');
const labels={explore:'درخواست آشنایی عمومی',learning:'درخواست آشنایی با آموزش',community:'درخواست آشنایی با عضویت'};
document.querySelectorAll('[data-interest]').forEach(a=>a.addEventListener('click',()=>{const v=a.dataset.interest;if(!labels[v])return;form.elements.interest.value=v;document.getElementById('interest-path').textContent=labels[v];}));
form?.addEventListener('submit',async e=>{
 e.preventDefault();const button=form.querySelector('button[type=submit]');if(button.disabled)return;
 const status=document.getElementById('interest-status');button.disabled=true;status.textContent='در حال ثبت...';
 try{const r=await api('/public/interest','POST',{mobile:form.elements.mobile.value,interest:form.elements.interest.value,consent:form.elements.consent.checked});status.textContent=r.message;status.className='lp-success';form.elements.mobile.value='';form.elements.consent.checked=false;}
 catch(e){status.textContent=e.message;status.className='lp-error';}
 finally{button.disabled=false;}
});

import '../css/expedition.css';
const missions = {
 light:['چطور درِ معبد را باز کنیم؟',['با چرخاندن آینه‌ها','بازیکن باید مسیر پرتو را تا قفل پیدا کند.'],['با ترکیب رنگ‌ها','بازیکن باید رنگ نور را با رنگ قفل یکی کند.']],
 ludo:['چه چیزی نتیجهٔ بازی را تغییر بدهد؟',['کارت شانس','هر کارت می‌تواند جای دو مهره را عوض کند.'],['همکاری تیمی','دو هم‌تیمی با رسیدن به یک خانه، مسیر میان‌بر باز می‌کنند.']],
 island:['اولین سرنخ کجا باشد؟',['پشت آبشار','بازیکن با دنبال کردن صدای آب به غار مخفی می‌رسد.'],['بالای برج','بازیکن از بالای برج مسیر پنهان جنگل را می‌بیند.']]
};
const worlds = document.querySelectorAll('[data-world]');
const challenge = document.querySelector('#challenge');
const decision = document.querySelector('#decision');
const answers = document.querySelector('#answers');
const step = document.querySelector('#mission-step');
function showDecision(label, title, controls) {
 challenge.hidden = false;
 step.textContent = label;
 decision.textContent = title;
 answers.replaceChildren(...controls);
 decision.focus({preventScroll:true});
 challenge.scrollIntoView({block:'nearest'});
}
function action(label, handler) {
 const button = document.createElement('button');
 button.type = 'button';
 button.textContent = label;
 button.onclick = handler;
 return button;
}
for (const world of worlds) {
 world.onclick = () => {
  for (const other of worlds) other.setAttribute('aria-pressed', String(other === world));
  const [question, ...choices] = missions[world.dataset.world];
  showDecision(world.textContent + ' · تصمیم تو', question, choices.map(([label, result]) =>
   action(label, () => {
    const next = document.createElement('a');
    next.href = '#journey';
    next.textContent = 'مسیر همراهی ←';
    showDecision('✓ مأموریت کامل شد · ' + label, result, [next, action('انتخاب دوباره', () => world.click())]);
   })
  ));
 };
}
const art = document.querySelector('.lp-hero-art');
const motion = matchMedia('(prefers-reduced-motion: no-preference) and (pointer:fine)');
art.onpointermove = e => {
 if (!motion.matches) return;
 const box = art.getBoundingClientRect();
 art.style.setProperty('--drift', ((e.clientX-box.left)/box.width-.5)*18+'px');
};
art.onpointerleave = () => art.style.removeProperty('--drift');
