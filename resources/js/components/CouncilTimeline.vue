<script setup>
import {computed} from 'vue';
import {Clock3,Check,LockKeyhole} from 'lucide-vue-next';
import {fa,dateFa} from '../api';
import {councilTimeline} from '../councilTimeline';
import ContextHelp from './ContextHelp.vue';
const props=defineProps({council:{type:Object,required:true},now:Number,canVote:Boolean,admin:Boolean,choiceTitle:String,firstStage:Boolean});
const model=computed(()=>councilTimeline(props.council,props.now,props.firstStage));
const extra=computed(()=>props.council.phase==='runoff'?Math.max(0,Math.ceil((Date.parse(props.council.runoff_ends_at)-props.now)/1000)):null);
const seconds=computed(()=>extra.value??model.value?.remaining??null);
const countdown=computed(()=>{const s=seconds.value;if(s===null||!Number.isFinite(s))return null;return [Math.floor(s/3600),Math.floor(s%3600/60),s%60].map(n=>String(n).padStart(2,'0').replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[Number(d)])).join(':');});
const message=computed(()=>{const c=props.council;if(c.paused)return 'بازی متوقف است؛ امکان تغییر انتخاب وجود ندارد.';if(props.admin)return 'زمان‌بندی بر اساس مهلت‌های ثبت‌شده در سرور است.';if(props.canVote)return 'در بازه مجاز، هر چند بار که بخواهید می‌توانید انتخابتان را عوض کنید. آخرین انتخاب ثبت‌شده در این دور ملاک است.';if(!c.own_stake)return 'در این مرحله مشاهده‌گر هستید و امکان تغییر انتخاب ندارید.';if(!c.demo)return 'امکان ثبت رأی در این محیط فعال نیست.';if(/^settle\d+$/.test(c.phase))return 'در انتظار بررسی درخواست‌ها هستیم؛ فعلاً تغییر انتخاب بسته است.';if(c.phase==='completed')return 'نتیجه نهایی ثبت شده است.';return 'فعلاً امکان تغییر انتخاب وجود ندارد؛ وضعیت بعدی را دنبال کنید.';});
</script>
<template>
 <section class="council-timeflow" aria-label="زمان‌بندی تصمیم‌گیری">
  <div class="ct-head"><div><small>مسیر تصمیم‌گیری</small><b>{{council.paused?'بازی متوقف است':council.phase==='runoff'?'دور دوم رأی‌گیری':council.phase==='completed'?'نتیجه مشخص شد':model?.steps.find(s=>s.state==='current')?.label||'در انتظار تعیین وضعیت'}}</b></div><span v-if="!admin" class="ct-permission" :data-open="canVote"><component :is="canVote?Check:LockKeyhole" :size="13"/>{{canVote?'تغییر انتخاب باز است':'تغییر انتخاب بسته است'}}</span></div>
  <template v-if="model">
   <div class="ct-track" role="progressbar" aria-label="پیشرفت زمانی شورا" :aria-valuenow="model.percent===null?undefined:Math.floor(model.percent)" aria-valuemin="0" aria-valuemax="100"><i :style="{width:(model.percent??0)+'%'}"></i><span v-for="s in model.steps" :key="s.key" class="ct-tick" :data-state="s.state" :style="{insetInlineStart:s.position+'%'}"></span></div>
   <details class="ct-details" :open="admin?true:undefined"><summary>زمان‌بندی کامل</summary><div class="ct-steps" :style="council.flow?.length?{gridTemplateColumns:'repeat(auto-fit,minmax(min(100%,105px),1fr))'}:council.decision_steps?.length?{gridTemplateColumns:'repeat('+council.decision_steps.length+',minmax(0,1fr))'}:council.flow_mode==='compact'?{gridTemplateColumns:'repeat(2,minmax(0,1fr))'}:undefined"><div v-for="(s,i) in model.steps" :key="s.key" :data-state="s.state" :aria-current="s.state==='current'?'step':undefined"><span>{{fa(i+1)}}</span><b>{{s.label}}</b><small>{{dateFa(s.end)}}</small></div></div>
   <small class="ct-progress-note">{{model.percent===null?'زمان پایان این وضعیت قطعی نیست':fa(Math.floor(model.percent))+'٪ از زمان‌بندی دور اصلی'}} · {{model.gate?'ادامه طبق وضعیت ثبت‌شده شورا':'نوار تا مهلت نوبت فعلی پیش می‌رود'}}</small></details>
  </template>
  <div class="ct-info"><div v-if="countdown"><small><Clock3 :size="13"/> تا پایان فرصت فعلی</small><b class="ct-count" role="timer" aria-live="off" dir="ltr">{{countdown}}</b></div><div v-if="!admin"><small>انتخاب فعلی شما</small><b>{{choiceTitle||'هنوز انتخاب نکرده‌اید'}}</b></div></div>
  <div class="ct-message-short"><span>{{canVote?'می‌توانید رأی خود را تغییر دهید.':'وضعیت فعلی شورا'}}</span><ContextHelp tip-key="council-permission" title="در این نوبت چه کنم؟">{{message}}</ContextHelp></div>
 </section>
</template>
