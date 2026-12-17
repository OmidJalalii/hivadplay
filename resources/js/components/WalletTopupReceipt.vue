<script setup>
import {ref,nextTick,onBeforeUnmount} from 'vue';
import {Wallet,X} from 'lucide-vue-next';
import {fa} from '../api';
import {playGameSound} from '../gameFeedback';

const dialog=ref(null),done=ref(null),receipt=ref(null),rolling=ref(0),isPreview=ref(false);
const emit=defineEmits(['dismiss']);
let frame;
function stop(){
 if(frame!=null)cancelAnimationFrame(frame);
 frame=null;
}
async function show(value,{animate=true,preview=false}={}){
 receipt.value=value;
 isPreview.value=preview;
 stop();
 rolling.value=value.amount;
 await nextTick();
 const el=dialog.value;
 if(!el)return;
 if(!el.open){
  // Keep the receipt visible on WebViews with partial dialog support.
  try{el.showModal();}catch{el.setAttribute('open','');done.value?.focus();}
 }
 const motion=animate&&!document.hidden&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 rolling.value=motion?0:value.amount;
 if(motion){
  const start=performance.now();
  function draw(now){
   const t=Math.max(0,Math.min(1,(now-start)/650));
   rolling.value=Math.round(value.amount*(1-(1-t)**3));
   frame=t<1?requestAnimationFrame(draw):null;
  }
  frame=requestAnimationFrame(draw);
 }
 if(animate&&!document.hidden)playGameSound('wallet_credit');
}
function dismiss(){
 stop();
 try{dialog.value.close();}catch{dialog.value.removeAttribute('open');}
 emit('dismiss',isPreview.value);
}
onBeforeUnmount(stop);
defineExpose({show});
</script>

<template>
 <Teleport to="body">
  <dialog ref="dialog" class="game-feedback gf-major gf-cinematic gf-revealed" data-kind="wallet_credit"
   aria-labelledby="wallet-topup-title" @cancel.prevent="dismiss" @keydown.esc.stop.prevent="dismiss">
   <div v-if="receipt" class="gf-event-body">
    <div class="gf-halo" aria-hidden="true"></div>
    <div class="gf-symbol" aria-hidden="true"><Wallet :size="38" :stroke-width="1.6"/></div>
    <div class="gf-content">
     <b id="wallet-topup-title">کیف پولت شارژ شد</b>
     <p v-if="isPreview">پیش‌نمایش آزمایشی · موجودی کیف پول تغییری نکرده است.</p>
     <p v-else>اعتبار آزمایشی به کیف پولت اضافه شد.</p>
     <dl class="gf-credit">
      <div><dt>{{isPreview?'مبلغ نمونهٔ شارژ':'اعتبار افزوده‌شده'}}</dt><dd><span aria-hidden="true">+{{fa(rolling)}} تومان</span><span class="sr-only">{{fa(receipt.amount)}} تومان</span></dd></div>
      <div v-if="receipt.balance!=null"><dt>{{isPreview?'موجودی فرضی پس از شارژ':'موجودی قابل استفاده'}}</dt><dd>{{fa(receipt.balance)}} تومان</dd></div>
     </dl>
    </div>
   </div>
   <footer class="gf-footer"><button ref="done" type="button" autofocus class="btn primary gf-action" @click="dismiss">بازگشت به کیف پول</button></footer>
   <button type="button" class="icon-btn gf-close" aria-label="بستن رسید شارژ" @click="dismiss"><X :size="18" aria-hidden="true"/></button>
  </dialog>
 </Teleport>
</template>
