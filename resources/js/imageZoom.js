import '../css/image-zoom.css';

let activeDialog;
function showImage(source, trigger){
 const url=source.currentSrc||source.src;
 if(!url||activeDialog)return false;

 const dialog=document.createElement('dialog');
 dialog.className='image-zoom-dialog';
 dialog.dir='rtl';
 dialog.setAttribute('aria-label',source.alt||'نمایش کامل تصویر');
 dialog.innerHTML=`
  <div class="image-zoom-controls">
   <button type="button" data-zoom="close" aria-label="بستن تصویر" autofocus>×</button>
   <button type="button" data-zoom="in" aria-label="بزرگ‌نمایی">+</button>
   <button type="button" data-zoom="out" aria-label="کوچک‌نمایی">−</button>
   <button type="button" data-zoom="fit">نمایش کامل</button>
  </div>
  <div class="image-zoom-viewport" tabindex="0" aria-label="تصویر قابل پیمایش"><img></div>`;

 const image=dialog.querySelector('img');
 image.alt=source.alt;
 const viewport=dialog.querySelector('.image-zoom-viewport');
 const zoomIn=dialog.querySelector('[data-zoom="in"]');
 const zoomOut=dialog.querySelector('[data-zoom="out"]');
 const fit=dialog.querySelector('[data-zoom="fit"]');
 let scale=1;
 function render(){
  const ready=image.naturalWidth>0&&image.naturalHeight>0;
  if(ready){
   const width=Math.min(image.naturalWidth,viewport.clientWidth,viewport.clientHeight*image.naturalWidth/image.naturalHeight);
   image.style.width=Math.round(width*scale)+'px';
  }
  viewport.classList.toggle('is-zoomed',scale>1);
  zoomIn.disabled=!ready||scale>=3;
  zoomOut.disabled=!ready||scale<=1;
  fit.disabled=!ready||scale===1;
 }
 image.addEventListener('load',render);
 image.src=url;
 dialog.addEventListener('click',event=>{
  const action=event.target.closest('[data-zoom]')?.dataset.zoom;
  if(action==='close'||event.target===dialog){dialog.close();return;}
  if(action==='in')scale=Math.min(3,scale+.5);
  if(action==='out')scale=Math.max(1,scale-.5);
  if(action==='fit')scale=1;
  if(action)render();
 });
 dialog.addEventListener('keydown',event=>{if(event.key==='Escape')event.stopPropagation();});
 dialog.addEventListener('close',()=>{
  window.removeEventListener('resize',render);
  dialog.remove();
  activeDialog=null;
  trigger.focus({preventScroll:true});
 },{once:true});
 document.body.append(dialog);
 activeDialog=dialog;
 dialog.showModal();
 window.addEventListener('resize',render);
 render();
 return true;
}

function activate(event){
 const trigger=event.target.closest('[data-image-zoom]');
 if(!trigger)return;
 if(event.type==='keydown'&&(!trigger.matches('img')||!['Enter',' '].includes(event.key)))return;
 if(event.type==='click'&&(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey))return;
 const source=trigger.matches('img')?trigger:trigger.querySelector('img');
 if(!source||!showImage(source,trigger))return;
 event.preventDefault();
 event.stopPropagation();
}
document.addEventListener('click',activate,true);
document.addEventListener('keydown',activate,true);
