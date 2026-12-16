import './imageZoom';
import './studio-portfolio';
import '@fontsource/vazirmatn/400.css';
import '@fontsource/vazirmatn/500.css';
import '@fontsource/vazirmatn/700.css';
import '@fontsource/vazirmatn/800.css';
import '../css/landing.css';
import '../css/play-motion.css';
import {observePageMotion} from './pageMotion';
observePageMotion(document.querySelector('#main'),'.lp-hero-copy,.lp-hero-art,.lp-section-head,.lp-three article,.lp-step,.path-picker,.lp-contact,.lp-faq > div');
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
const genres = {
 light: 'معماهای کوتاه و ایده‌های تازه بازیکن را تشویق می‌کنند مرحلهٔ بعدی را هم امتحان کند.',
 ludo: 'قوانین آشنا شروع را آسان می‌کنند و رقابت با دوستان به هر دور حال‌وهوای تازه‌ای می‌دهد.',
 island: 'داستان و حس کشف به بازیکن انگیزه می‌دهند تا هر بار بخش تازه‌ای از دنیا را ببیند.',
};
const worlds = document.querySelectorAll('[data-world]');
const challenge = document.querySelector('#challenge');
const decision = document.querySelector('#decision');
const effect = document.querySelector('#vote-effect');
for (const world of worlds) {
 world.addEventListener('click', () => {
  for (const other of worlds) other.setAttribute('aria-pressed', String(other === world));
  decision.textContent = world.textContent;
  effect.textContent = genres[world.dataset.world];
  challenge.hidden = false;
  decision.focus({preventScroll:true});
  challenge.scrollIntoView({block:'nearest'});
 });
}
const art = document.querySelector('.lp-hero-art');
const motion = matchMedia('(prefers-reduced-motion: no-preference) and (pointer:fine)');
if(art)art.onpointermove = e => {
 if (!motion.matches) return;
 const box = art.getBoundingClientRect();
 art.style.setProperty('--drift', ((e.clientX-box.left)/box.width-.5)*18+'px');
};
if(art)art.onpointerleave = () => art.style.removeProperty('--drift');

const islands = [...document.querySelectorAll('.islands button')];
const chapters = document.querySelector('#checkpoint [aria-live]')?.children;
const advance = document.querySelector('#checkpoint button');
let currentIsland = 0;
function visit(index) {
 currentIsland = index;
 islands.forEach((button, i) => {
  button.setAttribute('aria-pressed', String(i === index));
  chapters[i].hidden = i !== index;
 });
 advance.textContent = index === islands.length-1 ? 'انتخاب مسیر ←' : 'گام بعدی ←';
}
islands.forEach((button, i) => button.onclick = () => visit(i));
if(advance)advance.onclick = () => {
 if (currentIsland < islands.length-1) visit(currentIsland+1);
 else location.hash = 'membership';
};
const paths = document.querySelectorAll('.path-picker details');
const scenes = document.querySelectorAll('.path-scene img');
paths.forEach((path, i) => path.addEventListener('toggle', () => {
 if (!path.open) return;
 paths.forEach(other => { if (other !== path) other.open = false; });
 scenes.forEach((scene, j) => scene.hidden = j !== i);
 document.querySelector('.path-scene strong').textContent = ['آکادمی','آموزش و عضویت','گفت‌وگو با تیم'][i];
}));
