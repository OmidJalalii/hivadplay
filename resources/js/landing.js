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
