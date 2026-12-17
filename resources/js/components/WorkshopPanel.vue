<script setup>
import { computed, onMounted, ref } from 'vue';
import { ArrowLeft, FlaskConical } from 'lucide-vue-next';
import { api, fa } from '../api';
import { workshopMemberUrl } from '../memberJourney';

const props=defineProps({projectId:Number,enabled:Boolean,sourceId:Number});
const emit=defineEmits(['auth-error']);
const busy=ref(false),run=ref(null),error=ref(''),notice=ref('');
const root='/admin/roadmap/'+props.projectId+'/workshop-run';
const statuses={
 draft:'آمادهٔ شروع',scheduled:'در صف',preparation:'آماده‌سازی',admission:'ورود اعضا',
 awaiting_vote:'آمادهٔ شورا',voting:'شورا در جریان',awaiting_delivery:'منتظر خروجی',blocked:'نیاز به بررسی',completed:'تکمیل‌شده',
};
const stepLabel=computed(()=>{
 const stage=run.value?.current;
 if(run.value?.complete)return 'شبیه‌سازی انتشار';
 if(!stage)return 'شبیه‌سازی مشارکت و شروع بازی';
 if(stage.status==='voting'){
  if(run.value.phase==='tie_break')return 'رفع تساوی در وضعیت اجرا';
  if(/^settle\d+$/.test(run.value.phase))return 'تسویهٔ مشارکت آزمایشی';
  if(['final_due','runoff_due'].includes(run.value.phase))return 'محاسبهٔ نتیجه';
  return 'اجرای فعالیت‌های نوبت و ادامه';
 }
 return ({
  preparation:'باز کردن ورود',admission:'ورود اعضای آزمایشی و شروع مرحله',awaiting_vote:'شروع شورا',
  awaiting_delivery:'ثبت خروجی آزمایشی و ادامه',
 })[stage.status]||'اجرای گام بعد';
});
const levelLink=computed(()=>{
 const base='#/admin-game?project='+run.value?.id+'&tool=stages';
 return run.value?.current?base+'&level='+run.value.current.position+'&section=execution':base;
});
const memberLink=computed(()=>workshopMemberUrl(window.location.origin,run.value?.id));
const privateLink=computed(()=>workshopMemberUrl(window.location.origin,run.value?.id,false));
const isolatedHost=computed(()=>new URL(memberLink.value).hostname!==window.location.hostname);
const showPrivateLink=ref(false);
async function perform(action){
 if(busy.value||!props.enabled)return;
 busy.value=true;
 error.value='';
 try{
  if(action==='new'){
   run.value=(await api(root,'POST',{})).run;
   notice.value='اجرای تازه از سطح اول آماده شد. «شبیه‌سازی مشارکت و شروع بازی» را بزنید تا حساب‌های تازهٔ این اجرا ساخته شوند.';
  }else{
   if(action==='step')notice.value=(await api('/admin/roadmap/'+run.value.id+'/test-step','POST',{})).message;
   run.value=(await api(root)).run;
  }
 }catch(e){error.value=e.message;emit('auth-error',e);}
 finally{busy.value=false;}
}
onMounted(()=>perform('load'));
</script>

<template>
 <section class="panel form-stack" aria-labelledby="workshop-title">
  <div class="panel-head">
   <div><h3 id="workshop-title"><FlaskConical :size="19"/> پنل آزمایش</h3>
    <p v-if="enabled">اجرای مستقل با اعضای آزمایشی، از آغاز بازی تا تکمیل سطوح.</p>
   </div>
   <button v-if="enabled" type="button" class="btn subtle" :disabled="busy" @click="perform('new')">{{run?'اجرای تازه از ابتدا':'ساخت اجرای آزمایشی'}}</button>
  </div>
  <div v-if="sourceId" class="hint">
   <p>این بازی یک اجرای آزمایشی است. برای مدیریت اجرا به پنل آزمایش بازی اصلی بروید.</p>
   <a class="btn subtle" :href="'#/admin-game?project='+sourceId+'&tool=workshop'">پنل آزمایش بازی اصلی <ArrowLeft :size="16"/></a>
  </div>
  <p v-else-if="!enabled" class="hint">برای باز کردن پنل آزمایش، برنامه را با <bdi dir="ltr">easy-run.bat -Workshop</bdi> اجرا کنید.</p>
  <p v-if="error" class="error-box" role="alert">{{error}}</p>
  <p v-if="notice" class="academy-success" role="status">{{notice}}</p>
  <template v-if="run&&enabled">
   <p class="muted">اجرای آزمایشی {{fa(run.id)}}</p>
   <div class="inline-actions">
    <button v-if="!run.release_preview&&run.current?.status!=='blocked'&&run.phase!=='tie_break'" type="button" class="btn primary" :disabled="busy" @click="perform('step')">{{stepLabel}}</button>
    <a :href="'#/admin-game?project='+run.id+'&tool=dashboard'" class="btn subtle">داشبورد اجرای آزمایشی <ArrowLeft :size="16" aria-hidden="true"/></a>
    <a :href="levelLink" class="btn subtle">{{run.current?'مشاهدهٔ وضعیت سطح جاری':'مشاهدهٔ سطوح آزمایش'}} <ArrowLeft :size="16"/></a>
    <a :href="'#/admin-game?project='+run.id+'&tool=details'" class="btn subtle">تنظیم سقف سهم اجرای آزمایشی</a>
    <button type="button" class="btn subtle" :disabled="busy" @click="perform('load')">به‌روزرسانی</button>
   </div>
   <div v-if="run.viewer" class="workshop-member">
    <div><h4>نمای کاربر آزمایشی</h4>
     <p v-if="isolatedHost">نمای کاربر روی نشانی محلی جدا باز می‌شود. بعد از هر گام، به همان تب برگردید تا وضعیت تازه را ببینید.</p>
     <p>با شمارهٔ همین اجرا وارد شوید. شمارهٔ ورود <bdi dir="ltr">{{run.viewer.mobile}}</bdi> · کد آزمایشی <bdi dir="ltr">{{run.viewer.demo_code}}</bdi></p>
    </div>
    <div class="inline-actions">
     <a v-if="isolatedHost" class="btn subtle" :href="memberLink" target="_blank" rel="noopener noreferrer">باز کردن نمای کاربر <ArrowLeft :size="16"/></a>
     <button class="btn subtle" type="button" :aria-expanded="showPrivateLink" @click="showPrivateLink=!showPrivateLink">لینک برای پنجرهٔ خصوصی</button>
    </div>
    <label v-if="showPrivateLink" class="workshop-private-link">این نشانی را در پنجرهٔ خصوصی مرورگر باز کنید.
     <input :value="privateLink" dir="ltr" readonly @focus="$event.target.select()">
    </label>
   </div>
   <p v-else-if="!run.current&&!run.complete" class="hint">پس از شبیه‌سازی مشارکت، حساب و لینک نمای کاربر همین‌جا نمایش داده می‌شوند.</p>
   <p v-if="run.release_preview" class="academy-success">پیش‌نمایش انتشار آزمایشی آماده است.</p>
   <p v-else-if="run.complete" class="academy-success">همهٔ سطوح اجرای آزمایشی تکمیل شدند.</p>
   <p v-else-if="run.phase==='tie_break'||run.current?.status==='blocked'" class="hint">برای ادامه، تصمیم لازم را در وضعیت سطح جاری ثبت کنید.</p>
   <ol class="workshop-levels">
    <li v-for="level in run.levels" :key="level.id" :aria-current="level.id===run.current?.id?'step':undefined">
     <b>{{fa(level.position)}} · {{level.title}}</b><span>{{statuses[level.status]}}</span>
    </li>
   </ol>
  </template>
 </section>
</template>

<style scoped>
.panel-head h3 svg{vertical-align:middle;margin-inline-end:5px}
.workshop-member{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:12px;border:1px solid #ffffff24;border-radius:8px}
.workshop-private-link{flex-basis:100%}
.workshop-member h4,.workshop-member p{margin:0 0 4px}
.workshop-levels{list-style:none;margin:0;padding:0;display:grid;gap:6px}
.workshop-levels li{display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:10px;border:1px solid #ffffff24;border-radius:8px}
.workshop-levels li[aria-current=step]{border-color:#e6c477;color:#f2d793}
</style>
