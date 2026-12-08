<script setup>
import {ref,onMounted} from 'vue';
import {Gamepad2,Trophy,Layers3,ArrowLeft,Info} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {marketStatuses} from '../market';
import GameCover from './GameCover.vue';
const emit=defineEmits(['auth-error']);const data=ref(null),error=ref('');
onMounted(async()=>{try{data.value=await api('/portfolio');}catch(e){error.value=e.message;emit('auth-error',e);}});
</script>
<template>
 <section class="academy-banner"><div><div class="eyebrow"><Gamepad2 :size="18"/> مسیر سازندگان</div><h2>بازی‌های <span>من</span></h2><p class="justify">هر مشارکت، یک قدم برای خلق بازی است. پروژه‌های ثبت‌شده و مسیر تصمیم‌گیری آینده را اینجا مشاهده کنید.</p></div><div class="academy-emblem"><Trophy :size="56"/></div></section>
 <div v-if="error" class="error-box">{{error}}</div><template v-if="data">
 <div class="academy-metrics panel"><div><small>بازی‌های دارای مشارکت</small><strong>{{fa(data.projects.length)}}</strong></div><div><small>جمع مشارکت آزمایشی</small><strong>{{fa(data.total)}} تومان</strong></div><div><small>مرحله ورود پروژه</small><strong>{{data.projects.length?'سطح ۳ · در انتظار شرایط شورا':'هنوز وارد پروژه نشده‌اید'}}</strong></div></div>
 <div v-if="!data.projects.length" class="panel market-lock"><Gamepad2 :size="46"/><h3>هنوز در ساخت بازی مشارکت نکرده‌اید</h3><a class="btn primary" href="#/market">مشاهده بازار <ArrowLeft :size="18"/></a></div>
 <section v-for="row in data.projects" :key="row.investment.id" class="panel portfolio-item"><GameCover :game="row.project"/><div><div class="game-badges"><span class="status-tag gold">مشارکت ثبت‌شده</span><span class="status-tag inactive">{{marketStatuses[row.project.status]}}</span></div><h2>{{row.project.title}}</h2><p class="muted">تاریخ ورود: {{dateFa(row.investment.created_at)}}</p><div class="academy-metrics"><div><small>مبلغ مشارکت</small><strong>{{fa(row.investment.amount)}} تومان</strong></div><div><small>نسبت به ظرفیت هدف</small><strong>{{fa(row.project.personal_percent_of_capacity)}}٪</strong></div><div><small>نسبت به مبلغ تأمین‌شده فعلی</small><strong>{{fa(row.project.personal_percent_of_funded)}}٪</strong></div></div><div class="hint"><Layers3 :size="17"/> سطح سوم پروژه: شورای ایده پس از تکمیل موتور سطح‌ساز و شرایط تأمین مالی فعال می‌شود.</div><details class="demo-accounts"><summary>مسیر و شرایط زمان ورود</summary><div v-for="(s,i) in row.investment.terms_snapshot.roadmap" :key="i" class="roadmap-node"><span>{{fa(i+3)}}</span><div><b>{{s.title}}</b><small>{{fa(s.days)}} روز · {{s.description}}</small></div></div></details></div></section>
 <div class="hint justify"><Info :size="17"/> درصدها صرفاً نسبت‌های فعلی مبالغ آزمایشی هستند، نه درصد مالکیت حقوقی، سود یا حق رأی قطعی. مراحل بازی از سطح عمومی عضویت مستقل‌اند.</div>
 </template>
</template>
