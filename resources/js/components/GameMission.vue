<script setup>
import {computed} from 'vue';
import {Flag,CheckCircle2,Clock3,LockKeyhole,ArrowLeft,Compass} from 'lucide-vue-next';
import {fa,dateFa} from '../api';
import {missionTimer} from '../memberJourney';
import ContextHelp from './ContextHelp.vue';
const props=defineProps({mission:{type:Object,required:true},journey:Object,clock:Number,compact:Boolean,hideTimer:Boolean,helpScope:String});
const emit=defineEmits(['proceed']);
const labels={published:'معرفی بازی',market_finished:'پایان ثبت مشارکت',funding:'بودجه لازم برای ساخت',members:'تعداد اعضای لازم',distribution:'رعایت سقف مشارکت هر عضو',roadmap:'برنامه ساخت بازی'};
const hints={published:'بازی در فهرست بازی‌ها قرار گرفته است.',market_finished:'مهلت ثبت مشارکت تمام شود یا ظرفیت بازی پر شود.',funding:'حداقل بودجه تعیین‌شده برای شروع ساخت فراهم شود.',members:'تعداد اعضای تأییدشده به حداقل لازم برسد.',distribution:'مبلغ هیچ عضو از سقف مجاز مشارکت در بازی بیشتر نباشد.',roadmap:'مراحل ساخت بازی مشخص شده باشند.'};
const timer=computed(()=>missionTimer(props.mission,props.clock));
const digits=n=>String(n).padStart(2,'0').replace(/[0-9]/g,d=>'۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
const units=computed(()=>timer.value?(props.journey?.solo_demo&&timer.value.days===0&&timer.value.hours===0?[['دقیقه',timer.value.minutes],['ثانیه',timer.value.seconds]]:[['روز',timer.value.days],['ساعت',timer.value.hours],['دقیقه',timer.value.minutes],['ثانیه',timer.value.seconds]]):[]);
function meter(k){
 const l=props.journey?.launch;
 if(k==='funding'&&Number(l?.funding_floor)>0)return {value:l.funded,target:l.funding_floor,unit:'تومان'};
 if(k==='members'&&Number(l?.required_members)>0)return {value:l.eligible_members,target:l.required_members,unit:'نفر'};
 return null;
}
function percent(m){return Math.max(0,Math.min(100,100*Number(m.value||0)/Number(m.target)));}
const checks=computed(()=>Object.entries(props.mission.checks||{}));
const done=computed(()=>checks.value.filter(([,v])=>v).length);
</script>
<template>
<section class="panel game-mission" :data-tone="mission.tone" aria-label="مأموریت فعلی بازی">
 <div class="gm-top"><span class="gm-symbol"><component :is="mission.tone==='success'?CheckCircle2:mission.tone==='blocked'?LockKeyhole:mission.tone==='action'?Flag:Compass" :size="30" :stroke-width="1.5"/></span><div><small class="hp-kicker">مأموریت فعلی شما</small><h2>{{mission.title}}</h2></div><span class="gm-state"><span></span>{{mission.tone==='action'?'نوبت شماست':mission.tone==='blocked'?'در انتظار بررسی':mission.tone==='success'?'مأموریت انجام شد':'منتظر مرحله بعد'}}</span></div>
 <p v-if="!compact" class="gm-doing">{{mission.doing}}</p>
 <section v-if="timer&&!hideTimer" class="gm-deadline gm-countdown" aria-label="زمان پایان مهلت فعلی">
  <header class="gm-count-head"><Clock3 :size="21"/><div><h3>{{timer.title}} <ContextHelp :tip-key="'timer-'+mission.deadlineKind" title="این زمان برای چیست؟">{{timer.meaning}} {{timer.returnHint}}</ContextHelp></h3></div></header>
  <div class="gm-count-grid" :class="{'gm-count-short':journey?.solo_demo&&timer.days===0&&timer.hours===0}" role="timer" aria-live="off"><div v-for="[label,value] in units" :key="label" class="gm-count-unit"><b>{{digits(value)}}</b><small>{{label}}</small></div></div>
  <div class="gm-count-end"><span>پایان مهلت: <b>{{dateFa(mission.deadline)}}</b> <small>(به وقت ایران)</small></span></div>
 </section>
 <div v-else-if="!compact&&!hideTimer" class="gm-no-deadline"><Clock3 :size="19"/><div><b>زمان بعدی هنوز مشخص نشده است</b><small>به محض تعیین مهلت جدید، زمان آن در همین صفحه نمایش داده می‌شود. برای دیدن وضعیت جدید، بعداً به بازی سر بزنید.</small></div></div>
 <section v-if="checks.length" class="gm-checks" aria-label="شرایط شروع ساخت">
  <div class="hp-subnav"><div><h3>برای شروع ساخت چه چیزهایی لازم است؟</h3><small>با آماده شدن هر مورد، علامت تیک آن روشن می‌شود.</small></div><b class="gm-check-score">{{fa(done)}} از {{fa(checks.length)}} آماده</b></div>
  <div class="gm-check-progress hp-progress" role="progressbar" aria-label="شرایط آماده شروع ساخت" :aria-valuemin="0" :aria-valuemax="checks.length" :aria-valuenow="done"><i :style="{width:100*done/checks.length+'%'}"></i></div>
  <div class="gm-check-grid"><article v-for="[k,v] in checks" :key="k" class="gm-check" :data-met="v"><div class="gm-check-top"><span class="gm-check-icon"><component :is="v?CheckCircle2:Clock3" :size="20"/></span><b>{{labels[k]||k}}</b><small class="gm-check-status">{{v?'آماده':'در انتظار'}}</small></div><p>{{hints[k]}}</p>
   <template v-if="meter(k)"><div class="gm-check-values"><b>{{fa(meter(k).value)}}</b><small>از {{fa(meter(k).target)}} {{meter(k).unit}}</small></div><div class="gm-mini-progress" role="progressbar" :aria-label="labels[k]" :aria-valuemin="0" :aria-valuemax="100" :aria-valuenow="Math.round(percent(meter(k)))"><i :style="{width:percent(meter(k))+'%'}"></i></div></template>
  </article></div>
 </section>
 <div v-if="compact" class="gm-brief"><div><b>{{mission.you}}</b><p v-if="mission.waiting!==mission.you">{{mission.waiting}}</p><small class="gold-text">بعدی · {{mission.next}}</small></div><ContextHelp :tip-key="'mission-'+mission.title" title="بعدش چه می‌شود؟" :scope="helpScope" :signals="['tab-change']" :auto="mission.tone==='blocked'">{{mission.waiting}} {{mission.next}}</ContextHelp></div>
 <div v-else class="gm-info"><div><small>منتظر چه هستیم؟</small><b>{{mission.waiting}}</b></div><div><small>من چه کار کنم؟</small><b>{{mission.you}}</b></div></div>
 <button v-if="mission.cta" class="btn primary gm-cta" @click="emit('proceed',mission.target)">{{mission.cta}} <ArrowLeft :size="18"/></button>
 <div v-if="!compact" class="gm-next"><small>بعد از این چه اتفاقی می‌افتد؟</small><b>{{mission.next}}</b></div>
</section>
</template>
