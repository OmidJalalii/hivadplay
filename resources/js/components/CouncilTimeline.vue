<script setup>
import {computed} from 'vue';
import {Clock3,Check,MessagesSquare,Vote,Wallet,Minus} from 'lucide-vue-next';
import {fa,dateFa} from '../api';
import {councilTimeline} from '../councilTimeline';
const props=defineProps({council:{type:Object,required:true},now:Number,canVote:Boolean,admin:Boolean,choiceTitle:String,firstStage:Boolean});
const model=computed(()=>councilTimeline(props.council,props.now,props.firstStage));
const extra=computed(()=>props.council.phase==='runoff'?Math.max(0,Math.ceil((Date.parse(props.council.runoff_ends_at)-props.now)/1000)):null);
const seconds=computed(()=>extra.value??model.value?.remaining??null);
const countdown=computed(()=>{const s=seconds.value;if(s===null||!Number.isFinite(s))return null;return [Math.floor(s/3600),Math.floor(s%3600/60),s%60].map(n=>String(n).padStart(2,'0').replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[Number(d)])).join(':');});
const activities=[
 {key:'chat',label:'گفتگو',icon:MessagesSquare},
 {key:'vote',label:'رأی',icon:Vote},
 {key:'capital',label:'مشارکت',icon:Wallet},
];
const currentLabel=computed(()=>{
 const c=props.council;
 if(c.paused)return 'بازی متوقف است';
 if(/^settle\d+$/.test(c.phase))return 'بررسی درخواست‌های مشارکت';
 return ({runoff:'دور دوم رأی‌گیری',final_due:'در انتظار نتیجه',runoff_due:'در انتظار نتیجه',tie_break:'رفع تساوی',completed:'نتیجه مشخص شد',blocked:'نیاز به بررسی'})[c.phase]
  ||model.value?.steps.find(step=>step.state==='current')?.label||'در انتظار شروع';
});
</script>
<template>
 <section class="council-timeflow" aria-label="مسیر تصمیم‌گیری">
  <div class="ct-head">
   <div><small>مسیر تصمیم‌گیری<template v-if="model"> · {{fa(model.steps.length)}} نوبت</template></small><b>{{currentLabel}}</b></div>
   <span v-if="!admin&&canVote" class="ct-permission" data-open="true"><Check :size="13" aria-hidden="true"/> می‌توانید رأی دهید</span>
   <span v-else-if="!admin&&!council.own_stake" class="ct-permission">مشاهده‌گر</span>
  </div>
  <ol v-if="model" class="council-turns" dir="rtl">
   <li v-for="(step,i) in model.steps" :key="step.key" :data-state="step.state" :aria-current="step.state==='current'?'step':undefined">
    <span class="council-turn-light" aria-hidden="true"></span>
    <span v-if="i<model.steps.length-1" class="council-turn-track" aria-hidden="true"
     :style="{'--turn-fill': (step.state==='done'?100:step.state==='current'?model.turnPercent:0)+'%'}"></span>
    <div class="council-turn-heading">
     <span class="council-turn-number">{{fa(i+1)}}</span>
     <b>{{step.label}}</b>
     <small>{{step.state==='current'?'نوبت جاری':step.state==='done'?'تمام‌شده':'در انتظار'}}</small>
    </div>
    <ul class="council-turn-activities" aria-label="امکانات این نوبت">
     <li v-for="activity in activities" :key="activity.key" :data-enabled="step.activities[activity.key]">
      <component :is="activity.icon" :size="14" aria-hidden="true"/>
      {{activity.label}}
      <component :is="step.activities[activity.key]?Check:Minus" :size="12" aria-hidden="true"/>
      <span class="sr-only">{{step.activities[activity.key]?'فعال در این نوبت':'بسته در این نوبت'}}</span>
     </li>
    </ul>
   </li>
  </ol>
  <div v-if="countdown||(!admin&&choiceTitle)" class="ct-info">
   <div v-if="countdown"><small><Clock3 :size="13"/> پایان فرصت فعلی</small><b class="ct-count" role="timer" aria-live="off" dir="ltr">{{countdown}}</b></div>
   <div v-if="!admin&&choiceTitle"><small>انتخاب فعلی شما</small><b>{{choiceTitle}}</b></div>
  </div>
  <details v-if="model" class="ct-details">
   <summary>مهلت نوبت‌ها</summary>
   <ul class="council-turn-dates"><li v-for="step in model.steps" :key="step.key"><b>{{step.label}}</b><span>{{dateFa(step.end)}}</span></li></ul>
  </details>
 </section>
</template>

<style scoped>
.council-turns,.council-turn-activities,.council-turn-dates{list-style:none;margin:0;padding:0}
.council-turns{--turn-gap:6px;--turn-light-offset:18px;display:grid;gap:var(--turn-gap);padding-inline-start:19px}
.council-turns>li{position:relative;display:flex;align-items:center;justify-content:space-between;gap:8px 16px;flex-wrap:wrap;padding:8px;border:1px solid #ffffff1a;border-radius:9px}
.council-turns>li[data-state=current]{border-color:#e7c67299;background:#e7c67212}
.council-turn-light,.council-turn-track{position:absolute;inset-inline-start:-11px;inset-block-start:var(--turn-light-offset);pointer-events:none}
.council-turn-light{z-index:1;inline-size:9px;block-size:9px;transform:translate(50%,-50%);border:1px solid #696c77;border-radius:50%;background:#292c34}
.council-turn-track{inline-size:2px;block-size:calc(100% + var(--turn-gap) + 2px);transform:translateX(50%);background:#ffffff29}
.council-turn-track::after{content:'';display:block;block-size:var(--turn-fill);background:#dfbe6c;transition:block-size 1s linear}
[data-state=done]>.council-turn-light{background:#ad924d;border-color:#dfbe6c}
[data-state=current]>.council-turn-light{background:#ffe195;border-color:#fff0ba;box-shadow:0 0 0 3px #dfbe6c30,0 0 9px #dfbe6c85}
@media (prefers-reduced-motion:reduce){.council-turn-track::after{transition:none}}
.council-turn-heading,.council-turn-activities,.council-turn-activities li{display:flex;align-items:center;gap:6px}
.council-turn-heading,.council-turn-activities{flex-wrap:wrap}
.council-turn-heading{font-size:.83rem}
.council-turn-heading small{color:#b8b9c0;font-size:.72rem}
.council-turns>li[data-state=current] small{color:#f1d68b}
.council-turn-number{min-width:1.5rem;text-align:center;color:#f1d68b}
.council-turn-activities li{font-size:.72rem;color:#b1b3bb;padding:3px 6px;border-radius:5px}
.council-turn-activities li[data-enabled=true]{background:#e7c67217;color:#f1d68b}
.council-turn-dates li{display:flex;flex-wrap:wrap;justify-content:space-between;gap:4px 12px;padding:6px 0;font-size:.8rem}
</style>
