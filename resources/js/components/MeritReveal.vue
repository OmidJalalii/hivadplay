<script setup>
import {ref,computed,watch,onBeforeUnmount} from 'vue';
import {fa} from '../api';
import {playGameSound} from '../gameFeedback';
const props=defineProps({academy:Object});
const dialog=ref(null);
const key=computed(()=>{
 const a=props.academy;
 if(!a?.approved||!a.order?.id)return '';
 return 'hp-welcome-'+a.order.id+(a.attempt?.id?'-'+a.attempt.id:'');
});
function open(celebrate=false){
 if(!key.value||!dialog.value||dialog.value.open)return;
 dialog.value.showModal();
 if(celebrate)playGameSound('win');
}
function dismiss(){
 try{if(key.value)localStorage.setItem(key.value,'1');}catch{}
 dialog.value?.close();
}
watch([key,dialog],([id,el])=>{
 if(!id||!el)return;
 try{if(localStorage.getItem(id))return;}catch{}
 open(true);
},{flush:'post'});
onBeforeUnmount(()=>dialog.value?.close());
defineExpose({open});
</script>
<template>
 <Teleport to="body">
  <dialog v-if="key" ref="dialog" class="merit-reveal" aria-labelledby="award-title" @cancel.prevent="dismiss">
   <section role="region" aria-label="دستاورد جدید">
    <div class="medal-stage" aria-hidden="true">
     <i v-for="i in 28" :key="i" :style="{'--angle':(i*360/28)+'deg','--delay':(i%5)*55+'ms'}"></i>
     <img src="/play-art/merit-transparent.svg" alt="" width="620" height="620">
    </div>
    <b class="merit-tag">نشان شایستگی را گرفتی!</b>
    <h2 id="award-title">{{academy.market_access?'به سطح ۲ خوش آمدی!':'آکادمی را با موفقیت گذراندی!'}}</h2>
    <p v-if="academy.attempt?.score!=null" class="merit-score">نتیجهٔ آزمون · {{fa(academy.attempt.score)}} از ۱۰۰</p>
    <p>{{academy.market_access?'صلاحیت مشارکت تأیید شد. حالا می‌توانی بازی‌ها را بررسی کنی و مسیر مشارکتت را انتخاب کنی.':'مدیر نتیجهٔ آزمونت را تأیید کرد. نشان تو در تالار دستاوردها ثبت شده است.'}}</p>
    <p v-if="academy.market_access&&(academy.gift_awarded||academy.gift_balance)" class="merit-gift">
     <strong v-if="academy.gift_awarded">{{fa(academy.gift_awarded)}} تومان هدیه به کیف پولت اضافه شد</strong>
     <small>اعتبار هدیهٔ باقی‌مانده · {{fa(academy.gift_balance)}} تومان</small>
     <a href="#/wallet" @click="dismiss">دیدن کیف پول</a>
    </p>
    <div class="merit-actions">
     <a :href="academy.market_access?'#/market':'#/club'" @click="dismiss">{{academy.market_access?'فرصت‌های بازی‌سازی':'دیدن نشان من'}} ←</a>
     <button type="button" @click="dismiss" autofocus>متوجه شدم</button>
    </div>
   </section>
  </dialog>
 </Teleport>
</template>
