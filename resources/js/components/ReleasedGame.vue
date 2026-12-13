<script setup>
import Premiere from './Premiere.vue';
import {ref,computed,onMounted,watch} from 'vue';
import {ExternalLink,ChartNoAxesColumnIncreasing,RefreshCw,Film} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import ReleaseTrendChart from './ReleaseTrendChart.vue';
const props=defineProps({project:{type:Object,required:true},memberId:[Number,String],active:{type:Boolean,default:true}});const emit=defineEmits(['reports','auth-error']);
const data=ref(null),error=ref(''),busy=ref(false),metric=ref('compare'),period=ref('all');
const fmt=n=>n==null?'—':fa(n);
const fields={compare:'دانلود و نصب',downloads:'دانلود',installs:'نصب ثبت‌شده',sales:'فروش واحد'};
const series=computed(()=>data.value?.metrics?.series||[]);
const visibleSeries=computed(()=>period.value==='all'?series.value:series.value.slice(-Number(period.value)));
async function load(){if(busy.value)return;busy.value=true;try{data.value=await api('/projects/'+props.project.id+'/release');error.value='';}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
onMounted(load);watch(()=>props.project.journey?.released_at,load);
</script>
<template><section class="release-page" aria-label="صفحه انتشار بازی">
 <div v-if="error" class="error-box">{{error}} <button class="text-btn" @click="load">تلاش مجدد</button></div>
 <section v-else-if="!data" class="panel">در حال دریافت اطلاعات بازی…</section>
 <section v-else-if="!data.released" class="panel release-hero"><span class="hp-prize" data-prize="game" aria-hidden="true"></span><h2>ساخت بازی تکمیل شده است</h2><p>منتظر ثبت و انتشار صفحه بازی توسط تیم هستیم.</p><button type="button" class="btn subtle" @click="load"><RefreshCw :size="17"/> بررسی وضعیت انتشار</button><button type="button" class="btn subtle" @click="emit('reports')">گزارش‌های تولید</button></section>
 <template v-else>
  <section class="panel release-hero"><div class="release-status"><span>{{data.profile.simulation?'انتشار شبیه‌سازی‌شده':'منتشر شده'}}</span><small v-if="data.demo">محیط آزمایشی</small><button type="button" class="icon-btn" aria-label="به‌روزرسانی آمار بازی" @click="load"><RefreshCw :size="18"/></button></div>
   <div class="release-cover" :class="{'release-cover-placeholder':!data.profile.media.some(m=>m.kind==='image')}"><img data-image-zoom tabindex="0" role="button" v-if="data.profile.media.find(m=>m.kind==='image')" :src="data.profile.media.find(m=>m.kind==='image').url" :alt="data.profile.title"/><span v-else class="hp-prize" data-prize="launch" aria-hidden="true"></span></div>
   <h1>{{data.profile.title}}</h1><small>{{data.profile.simulation?'تاریخ فرضی انتشار:':'انتشار:'}} {{dateFa(data.released_at)}} <span v-if="data.profile.version">· نسخه {{data.profile.version}}</span></small>
   <p v-if="data.profile.simulation" class="hp-note">تمام آمار عملکرد این صفحه نمونه آزمایشی است؛ لینک نصب واقعی ندارد.</p><div v-if="data.profile.links.length" class="release-links"><a v-for="l in data.profile.links" :key="l.url" class="btn primary" :href="l.url" target="_blank" rel="noopener noreferrer">{{l.label}} <ExternalLink :size="17"/></a></div>
   <details><summary>درباره بازی</summary><p class="report-text">{{data.profile.description}}</p></details>
  </section>
  <Premiere :project="project" :release="data" :member-id="memberId" :active="active"/>
  <section v-if="data.profile.media.length" class="panel release-media"><h3><Film :size="20"/> تیزر و تصاویر بازی</h3><div class="release-trailers"><video v-for="m in data.profile.media.filter(m=>m.kind==='video')" :key="m.id" :src="m.url" :aria-label="m.caption||'تیزر بازی'" controls preload="metadata" playsinline/></div><div class="release-gallery"><figure v-for="m in data.profile.media.filter(m=>m.kind==='image')" :key="m.id"><a data-image-zoom :href="m.url" target="_blank" rel="noopener noreferrer"><img :src="m.url" :alt="m.caption||'تصویر بازی'" loading="lazy"/></a><figcaption v-if="m.caption">{{m.caption}}</figcaption></figure></div></section>
  <section class="panel release-stats"><h3><span class="hp-prize" data-prize="stats" aria-hidden="true"></span> عملکرد بازی</h3><div class="release-kpis"><div><small>دانلود گزارش‌شده</small><b>{{fmt(data.metrics.downloads)}}</b></div><div><small>نصب ثبت‌شده</small><b>{{fmt(data.metrics.installs)}}</b></div><div><small>فروش واحد</small><b>{{fmt(data.metrics.sales)}}</b></div></div><p class="hp-note">مجموع هفته‌های گزارش‌شده از هفته انتشار: {{fa(data.metrics.weeks)}} هفته؛ نصب در {{fa(data.metrics.install_weeks)}} هفته ثبت شده است. نصب و دانلود لزوماً تعداد افراد یکتا نیستند.</p>
   <div class="release-chart-head"><h3><ChartNoAxesColumnIncreasing :size="19"/> روند عملکرد</h3><select v-model="metric" aria-label="شاخص نمودار"><option v-for="(label,key) in fields" :key="key" :value="key">{{label}}</option></select></div><div class="trend-period" role="group" aria-label="بازه نمودارها"><button v-for="p in [{id:'4',label:'۴ گزارش'},{id:'12',label:'۱۲ گزارش'},{id:'all',label:'همه'}]" :key="p.id" type="button" :aria-pressed="period===p.id" @click="period=p.id">{{p.label}}</button></div><ReleaseTrendChart :rows="visibleSeries" :metric="metric"/><small class="hp-note">بازه‌ها بر اساس گزارش‌های موجود هستند؛ نبود داده با خط تیره مشخص می‌شود.</small><details v-if="series.length"><summary>منابع و جزئیات آمار هفتگی</summary><div v-for="r in series" :key="r.week" class="finance-row"><div><b>{{r.week}} تا {{r.week_end}}</b><small>{{r.source}}</small></div></div><p class="hp-note">نمودار مالی بر مبنای تصویر اسناد تأییدشده در زمان انتشار هر گزارش است؛ حداکثر ۲۶ گزارش اخیر.</p></details>
  </section>
  <section class="panel release-stats"><h3><span class="hp-prize" data-prize="chest" aria-hidden="true"></span> وضعیت مالی و مشارکت من</h3><div class="release-kpis"><div><small>درآمد تأییدشده کل</small><b>{{fa(data.totals.revenue)}} <small>تومان</small></b></div><div><small>هزینه تأییدشده کل</small><b>{{fa(data.totals.expense)}} <small>تومان</small></b></div><div><small>نتیجه عملیاتی</small><b>{{fa(data.totals.operating_result)}} <small>تومان</small></b></div><div><small>مشارکت من</small><b>{{fa(data.personal.amount)}} <small>تومان</small></b></div><div><small>نسبت مشارکت من</small><b>{{fa(data.personal.ratio)}}٪</b></div><div><small>کل مشارکت بازی</small><b>{{fa(data.totals.committed)}} <small>تومان</small></b></div></div><h3><ChartNoAxesColumnIncreasing :size="19"/> روند درآمد و هزینه</h3><ReleaseTrendChart :rows="visibleSeries" financial/><p class="hp-note">مبالغ از اسناد قطعی سامانه‌اند؛ نتیجه عملیاتی یا نسبت مشارکت، سود قابل برداشت نیست. تسویه سود هنوز فعال نشده است.</p><button type="button" class="btn subtle" @click="emit('reports')">مشاهده گزارش‌ها و اسناد مالی</button></section>
 </template>
 </section></template>
