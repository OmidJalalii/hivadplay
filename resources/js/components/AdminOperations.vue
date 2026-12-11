<script setup>
import {ref,onMounted} from 'vue';
import {ArrowLeft,RefreshCw,ClipboardList,Users,Gamepad2,Wallet,ShieldCheck} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import AdminAnnouncements from './AdminAnnouncements.vue';
import AdminLeads from './AdminLeads.vue';
import DemoReset from './DemoReset.vue';
const emit=defineEmits(['auth-error']);const data=ref(null),busy=ref(false),error=ref('');
const statuses={open:'باز',upcoming:'آینده',full:'تکمیل ظرفیت',paused:'متوقف',closed:'پایان‌یافته',draft:'پیش‌نویس'};
async function load(){if(busy.value)return;busy.value=true;error.value='';try{data.value=await api('/admin/operations');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
function link(t,item){const query=new URLSearchParams();if(item?.project_id)query.set('project',item.project_id);if(item?.stage_id)query.set('stage',item.stage_id);if(t.key==='academy')query.set('tab','reviews');if(t.key==='exits')query.set('tab','exits');if(t.key==='finance')query.set('state','draft');return '#/'+t.route+(query.size?'?'+query:'');}
onMounted(load);
</script>
<template>
 <div class="ops-center">
  <section class="panel ops-heading"><div><span class="eyebrow">مدیریت عملیات</span><h2>امروز چه کاری باید انجام شود؟</h2><p class="muted">تصمیم‌ها و تأییدهای در انتظار، در یک نگاه.</p></div><button class="btn subtle" :disabled="busy" @click="load"><RefreshCw :size="16" :class="{spin:busy}"/> تازه‌سازی</button></section>
  <p v-if="error" class="error-box" role="alert">{{error}}</p><p v-if="!data&&!error" class="empty-state">در حال دریافت اطلاعات...</p>
  <template v-if="data">
   <div class="ops-meta"><small>آخرین برداشت: {{dateFa(data.as_of)}}</small><span v-if="data.demo">داده آزمایشی · بدون پرداخت واقعی</span></div>
   <section class="ops-queue" aria-label="صف اقدامات">
    <article v-for="t in data.tasks.filter(t=>t.count>0)" :key="t.key" class="panel ops-task"><div class="ops-task-head"><div><h3>{{t.title}}</h3><small>{{t.note}}</small></div><strong>{{fa(t.count)}}</strong></div>
     <div v-if="t.items.length" class="ops-items"><a v-for="(item,i) in t.items" :key="i" :href="link(t,item)"><div><b>{{item.label}}</b><small v-if="item.detail">{{item.detail}}</small><small v-else-if="item.date">{{dateFa(item.date)}}</small></div><ArrowLeft :size="15"/></a></div>
     <a :href="link(t)" class="text-btn">ورود به بخش مربوط <ArrowLeft :size="16"/></a>
    </article>
    <div v-if="!data.tasks.some(t=>t.count>0)" class="panel empty-state">فعلاً کاری برای بررسی یا تأیید باقی نمانده است.</div>
   </section>
   <details class="panel ops-zero" v-if="data.tasks.some(t=>!t.count)"><summary>بخش‌های بدون اقدام در انتظار</summary><div class="ops-zero-grid"><a v-for="t in data.tasks.filter(t=>!t.count)" :key="t.key" :href="link(t)">{{t.title}} <b>۰</b></a></div></details>
   <section class="panel"><div class="panel-head"><div><h3>نمای کسب‌وکار</h3><p>جمع مبالغ ثبت‌شده در سامانه؛ این اعداد درآمد یا سود واقعی نیستند.</p></div><Wallet :size="22"/></div><div class="ops-metrics">
    <a href="#/users"><small>اعضای فعال / کل اعضا</small><b>{{fa(data.metrics.active_members)}} / {{fa(data.metrics.members)}}</b></a>
    <a href="#/admin-academy"><small>پکیج‌های صوری ثبت‌شده</small><b>{{fa(data.metrics.demo_orders)}}</b></a>
    <a href="#/admin-market"><small>اعضای دارای مشارکت</small><b>{{fa(data.metrics.participants)}}</b></a>
    <a href="#/admin-market"><small>مجموع مشارکت ثبت‌شده</small><b>{{fa(data.metrics.committed)}} تومان</b></a>
    <a href="#/admin-academy"><small>ارزش سفارش‌های صوری</small><b>{{fa(data.metrics.demo_order_value)}} تومان</b></a>
    <div><small>از هدیه / شارژ صوری</small><b>{{fa(data.metrics.gift)}} / {{fa(data.metrics.cash)}} تومان</b></div>
   </div><div class="ops-market-status"><a v-for="(label,k) in statuses" :key="k" href="#/admin-market">{{label}} <b>{{fa(data.metrics.market_status[k])}}</b></a></div></section>
   <DemoReset v-if="data.demo_reset"/>
   <AdminLeads @auth-error="e=>emit('auth-error',e)"/>
   <AdminAnnouncements @auth-error="e=>emit('auth-error',e)"/>
   <section class="panel ops-policies"><div class="panel-head"><div><h3>قوانین و سیاست‌ها</h3><p>تنظیمات سامانه و قوانینی که هنوز باید تعیین شوند</p></div><ShieldCheck :size="21"/></div>
    <a href="#/admin-academy"><div><b>پکیج‌ها، قیمت، محتوای آموزشی و آزمون</b><small>ویرایش از بخش آکادمی؛ سفارش‌های قبلی ثابت می‌مانند.</small></div><ArrowLeft :size="17"/></a>
    <a href="#/admin-market"><div><b>فصل‌ها، ظرفیت، شرایط مشارکت و نقشه راه</b><small>اگر عضوی در بازی مشارکت کرده باشد، برخی تنظیمات آن دیگر قابل تغییر نیست.</small></div><ArrowLeft :size="17"/></a>
    <a href="#/admin-stages"><div><b>مراحل و تصمیم‌گیری شورا</b><small>شرایط ورود، تعداد اعضای لازم و زمان‌بندی هر مرحله را بررسی کنید.</small></div><ArrowLeft :size="17"/></a>
    <a href="#/admin-club"><div><b>اعتبار اجتماعی و حریم خصوصی</b><small>نشان‌ها بر اساس فعالیت واقعی و بدون اثر مالی.</small></div><ArrowLeft :size="17"/></a>
    <div class="ops-policy-pending"><b>در انتظار تأیید مالک: تقسیم سود و بازگشت مبلغ</b><p class="hp-note">نرخ ذخیره، سهم اقتصادی هیواد، دوره و مبنای تقسیم، قیمت و شرایط خروج، مالیات و قرارداد هنوز نهایی نیستند. این بخش‌ها فقط در شبیه‌سازی مالی بررسی می‌شوند.</p></div>
   </section>
  </template>
 </div>
</template>
