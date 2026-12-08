<script setup>
import {computed} from 'vue';
import {Flag,CheckCircle2,Clock3,LockKeyhole,ArrowLeft,Compass} from 'lucide-vue-next';
import {fa,dateFa} from '../api';
const props=defineProps({mission:{type:Object,required:true},journey:Object,clock:Number});
const emit=defineEmits(['proceed']);
const labels={published:'بازی در فهرست بازی‌ها قرار گرفته',market_finished:'مهلت ثبت مشارکت تمام شده یا ظرفیت پر شده',funding:'حداقل بودجه لازم برای شروع ساخت',members:'حداقل تعداد اعضای تأییدشده',distribution:'مبلغ مشارکت هیچ عضو از سقف مجاز بیشتر نیست',roadmap:'مراحل ساخت بازی مشخص شده‌اند'};
const minutes=computed(()=>Math.max(0,Math.ceil((Date.parse(props.mission.deadline)-props.clock)/60000)));
const checks=computed(()=>Object.entries(props.mission.checks||{}));
const done=computed(()=>checks.value.filter(([,v])=>v).length);
</script>
<template>
<section class="panel game-mission" :data-tone="mission.tone" aria-label="مأموریت فعلی بازی">
 <div class="gm-top"><span class="gm-symbol"><component :is="mission.tone==='success'?CheckCircle2:mission.tone==='blocked'?LockKeyhole:mission.tone==='action'?Flag:Compass" :size="30" :stroke-width="1.5"/></span><div><small class="hp-kicker">مأموریت فعلی شما</small><h2>{{mission.title}}</h2></div><span class="gm-state"><span></span>{{mission.tone==='action'?'نوبت شماست':mission.tone==='blocked'?'در انتظار بررسی':mission.tone==='success'?'ثبت شده':'منتظر هستیم'}}</span></div>
 <p class="gm-doing">{{mission.doing}}</p>
 <div v-if="journey?.own_amount>0" class="gm-registered"><CheckCircle2 :size="16"/> مشارکت ثبت‌شده شما: {{fa(journey.own_amount)}} تومان</div>
 <div v-if="mission.deadline" class="gm-deadline"><Clock3 :size="22"/><div><small>زمان باقی‌مانده تا پایان مهلت</small><b>{{fa(Math.floor(minutes/60))}} ساعت و {{fa(minutes%60)}} دقیقه</b><small>{{dateFa(mission.deadline)}}</small></div></div>
 <div v-if="checks.length" class="gm-checks"><div class="hp-subnav"><b>برای شروع ساخت چه چیزهایی لازم است؟</b><small>{{fa(done)}} از {{fa(checks.length)}} مورد آماده است</small></div><div class="hp-progress"><i :style="{width:100*done/checks.length+'%'}"></i></div><div v-for="[k,v] in checks" :key="k" class="gm-check" :data-met="v"><component :is="v?CheckCircle2:LockKeyhole" :size="15"/><span>{{labels[k]||k}}<small v-if="k==='funding'&&journey?.launch?.funding_floor!=null" class="gm-check-detail">{{fa(journey.launch.funded)}} از {{fa(journey.launch.funding_floor)}} تومان</small><small v-if="k==='members'&&journey?.launch?.required_members!=null" class="gm-check-detail">{{fa(journey.launch.eligible_members)}} از {{fa(journey.launch.required_members)}} نفر</small></span><small>{{v?'آماده':'هنوز آماده نیست'}}</small></div></div>
 <div class="gm-info"><div><small>منتظر چه هستیم؟</small><b>{{mission.waiting}}</b></div><div><small>من چه کار کنم؟</small><b>{{mission.you}}</b></div></div>
 <button v-if="mission.cta" class="btn primary gm-cta" @click="emit('proceed',mission.target)">{{mission.cta}} <ArrowLeft :size="18"/></button>
 <div class="gm-next"><small>بعد از این چه اتفاقی می‌افتد؟</small><b>{{mission.next}}</b></div>
</section>
</template>
