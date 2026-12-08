<script setup>
import {ref,onBeforeUnmount,watch} from 'vue';
import {CalendarDays,ChevronDown,RefreshCw,Image,CheckCircle2} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
const props=defineProps({project:{type:Object,required:true},autoOpen:String});const emit=defineEmits(['auth-error']);
const open=ref(false),data=ref(null),page=ref(1),error=ref('');let seq=0;
async function load(){const id=++seq;try{const r=await api('/projects/'+props.project.id+'/reports?page='+page.value);if(id!==seq||!open.value)return;data.value=r;error.value='';}catch(e){if(id===seq){error.value=e.message;emit('auth-error',e);}}}
function toggle(){open.value=!open.value;if(open.value)load();else seq++;}
let lastAuto=null;
watch(()=>props.autoOpen,(key)=>{if(key&&key!==lastAuto){lastAuto=key;open.value=true;load();}},{immediate:true});
onBeforeUnmount(()=>seq++);
</script>
<template>
 <section class="stage-chat production-reports">
  <button type="button" class="stage-chat-toggle" :aria-expanded="open" @click="toggle"><span class="stage-chat-symbol"><CalendarDays :size="23"/></span><span><b>دفترچه ساخت بازی</b><small>{{project.journey?.sections?.missing_reports?'گزارش هفتگی عقب افتاده است':'گزارش‌های هفتگی تیم سازنده'}}</small></span><ChevronDown :size="20" :class="{rotated:open}"/></button>
  <div v-if="open" class="stage-chat-body">
   <div class="hp-subnav"><small>آخرین گزارش‌های تیم</small><button class="icon-btn" aria-label="تازه‌سازی گزارش‌ها" @click="load"><RefreshCw :size="18"/></button></div>
   <p v-if="error" class="error-box" role="alert">{{error}}</p><p v-if="!data&&!error" class="hp-note">در حال دریافت گزارش‌ها...</p>
   <template v-if="data">
    <p v-if="data.coverage.missing_count" class="hint">برای {{fa(data.coverage.missing_count)}} هفته کامل هنوز گزارش منتشر نشده است.</p>
    <div v-if="!data.reports.data.length" class="report-empty"><CalendarDays :size="34"/><h3>هنوز گزارشی منتشر نشده</h3><p>به محض انتشار گزارش هفتگی، از همین بخش قابل مشاهده است.</p></div>
    <article v-for="(r,i) in data.reports.data" :key="r.id" class="weekly-report">
     <div class="report-title"><div><span class="hp-kicker">گزارش {{r.week_start}} تا {{r.week_end}} (میلادی)</span><h3>{{r.revision>1?'گزارش اصلاح‌شده':'روایت این هفته'}}</h3></div><span class="report-version">نسخه {{fa(r.revision)}}</span></div>
     <p v-if="r.revision_reason" class="hp-note">دلیل اصلاح: {{r.revision_reason}}</p>
     <div class="report-progress-head"><span>پیشرفت به گفته تیم سازنده</span><b>{{fa(r.progress)}}٪</b></div><progress :value="r.progress" max="100" :aria-label="'پیشرفت به گفته تیم سازنده '+r.progress+' درصد'"></progress>
     <p class="report-text">{{r.completed_work}}</p>
     <div v-if="r.media.length" class="report-gallery"><figure v-for="m in r.media" :key="m.id"><a :href="m.url" target="_blank" rel="noopener noreferrer"><img :src="m.url" :alt="m.caption||'تصویر گزارش ساخت'" loading="lazy"/></a><figcaption v-if="m.caption">{{m.caption}}</figcaption></figure></div>
     <details :open="i===0&&page===1"><summary>برنامه هفته بعد و موانع</summary><h4>موانع و چالش‌ها</h4><p class="report-text">{{r.blockers}}</p><h4>قدم بعدی تیم</h4><p class="report-text">{{r.next_plan}}</p></details>
     <details v-if="r.snapshot"><summary>آمار و ارقام این هفته</summary><div class="finance-summary"><div><small>درآمد ثبت‌شده</small><b>{{fa(r.snapshot.revenue)}} تومان</b></div><div><small>هزینه ثبت‌شده</small><b>{{fa(r.snapshot.expense)}} تومان</b></div><div><small>نتیجه عملیاتی</small><b>{{fa(r.snapshot.operating_result)}} تومان</b></div><div><small>دانلود ثبت‌شده هفته</small><b>{{fa(r.downloads)}}</b></div><div><small>فروش واحد هفته</small><b>{{fa(r.sales_units)}}</b></div><div><small>تعداد مراحل تمام‌شده در زمان انتشار گزارش</small><b>{{fa(r.snapshot.completed_stages)}} از {{fa(r.snapshot.total_stages)}}</b></div></div><p class="hp-note">منبع آمار اعلامی: {{r.metrics_source}}. تعداد اسناد قطعی: {{fa(r.snapshot.finance_entry_count)}}. آمار مالی مربوط به زمان انتشار همین گزارش است؛ این مبلغ سود قابل برداشت نیست.</p></details>
     <p class="hp-note">انتشار: {{dateFa(r.published_at)}}</p>
    </article>
    <div v-if="data.reports.last_page>1" class="finance-pagination"><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><span>{{fa(page)}}</span><button class="btn subtle" :disabled="page>=data.reports.last_page" @click="page++;load()">بعدی</button></div>
   </template>
  </div>
 </section>
</template>
