<script setup>
import {computed,onBeforeUnmount,onMounted,ref} from 'vue';
import {ArrowLeft,CheckCircle2,RefreshCw} from 'lucide-vue-next';
import {api,fa} from '../api';
import WorkshopStepButton from './WorkshopStepButton.vue';
import {gameRoadmap} from '../gameRoadmap';

const props=defineProps({projectId:Number,admin:Boolean});
const emit=defineEmits(['navigate','auth-error']);
const data=ref(null),busy=ref(false),error=ref('');
const steps=computed(()=>data.value?gameRoadmap(data.value,props.admin):[]);
const next=computed(()=>steps.value.find(step=>step.state==='ready'&&(step.action||step.id==='levels')));
const levelLabels={draft:'پیش‌نویس',scheduled:'در صف اجرا',preparation:'آماده‌سازی',admission:'ورود اعضا',awaiting_vote:'در انتظار شروع رأی',voting:'شورا',awaiting_delivery:'در انتظار خروجی',blocked:'متوقف',completed:'تکمیل شده'};
const activeInstructions={
 preparation:'گزینه‌ها را آماده کنید. مدیر می‌تواند استراحت را پایان دهد و ورود اعضا را باز کند.',
 admission:'مدیر پس از احراز شرایط اعضا می‌تواند ورود را زودتر ببندد.',
 awaiting_vote:'مدیر شورا را شروع می‌کند تا نوبت‌های تعریف‌شده اجرا شوند.',
 voting:'مدیر می‌تواند نوبت فعلی را پایان دهد، یا پیش از ثبت رأی نتیجهٔ توافق را ثبت کند.',
 awaiting_delivery:'مدیر گزارش خروجی را ثبت می‌کند تا سطح بعد آماده شود.',
 blocked:'مدیر وضعیت شورا را بررسی می‌کند تا دلیل توقف مشخص شود.',
};
const checks={published:'انتشار فصل و بازی',market_finished:'پایان فرصت یا تکمیل ظرفیت',funding:'رسیدن به کف بودجه',members:'حداقل تعداد اعضای تأییدشده',distribution:'رعایت سقف سهم هر عضو',roadmap:'تعریف نقشه ساخت'};
async function load(){
 if(busy.value)return;
 busy.value=true;
 error.value='';
 try{data.value=await api((props.admin?'/admin':'/production')+'/roadmap/'+props.projectId);}
 catch(e){error.value=e.message;emit('auth-error',e);}
 finally{busy.value=false;}
}
async function start(){
 if(busy.value||!props.admin||!data.value?.demo||!data.value.launch?.ready)return;
 busy.value=true;
 error.value='';
 try{await api('/admin/stages/projects/'+props.projectId+'/initialize','POST',{});}
 catch(e){error.value=e.message;emit('auth-error',e);return;}
 finally{busy.value=false;}
 await load();
}
let refreshTimer;
onMounted(()=>{
 load();
 refreshTimer=setInterval(()=>{
  if(document.visibilityState==='visible'&&data.value&&!error.value)load();
 },30000);
});
onBeforeUnmount(()=>clearInterval(refreshTimer));
</script>

<template>
 <section class="panel build-roadmap" aria-label="مسیر ساخت بازی">
  <header class="panel-head">
   <div><h3>مسیر ساخت بازی</h3><p v-if="next">اقدام بعدی · {{next.title}}</p></div>
   <button type="button" class="btn subtle" :disabled="busy" @click="load"><RefreshCw :size="16"/> به‌روزرسانی وضعیت</button>
  </header>
  <p v-if="error" class="error-box" role="alert">{{error}}</p>
  <p v-if="busy&&!data" role="status">در حال دریافت وضعیت ساخت…</p>
  <WorkshopStepButton v-if="admin&&data?.workshop&&!data.released_at" :project-id="projectId" :season-id="data.season_id"
   :disabled="busy||data.paused" @updated="load" @auth-error="emit('auth-error',$event)"/>
  <p v-if="data?.paused" class="hint">اجرای بازی متوقف است.</p>
  <ol v-if="data" class="build-steps">
   <li v-for="(step,index) in steps" :key="step.id" :data-state="step.state" :aria-current="step===next?'step':undefined">
    <div class="build-light" aria-hidden="true"><CheckCircle2 v-if="step.state==='done'" :size="20"/><span v-else>{{fa(index+1)}}</span></div>
    <article class="build-step">
     <header><h4>{{step.title}}</h4><small>{{step.owner}}</small><span class="build-status">{{step.blocked?'متوقف':step.state==='done'?'انجام شد':step===next?'اقدام بعدی':step.state==='ready'?'قابل انجام':'در انتظار'}}</span></header>
     <p>{{step.description}}</p>
     <small v-if="step.detail">{{step.detail}}</small>
     <ul v-if="step.id==='launch'&&step.state!=='done'&&data.launch" class="build-checks">
      <li v-for="(met,id) in data.launch.checks" :key="id"><span>{{met?'✓':'○'}}</span> {{checks[id]}}</li>
     </ul>
     <ol v-if="step.id==='levels'&&data.levels.length" class="build-levels">
      <li v-for="level in data.levels" :key="level.position" :data-state="level.status==='blocked'?'blocked':level.status==='completed'?'done':level.position===step.position?'ready':'waiting'">
       <button type="button" @click="emit('navigate',{id:'level',position:level.position})">
        <span class="level-light" aria-hidden="true"></span>
        <span class="build-level-text"><b>{{level.title}}</b><small v-if="level.description">{{level.description}}</small></span>
        <small>{{levelLabels[level.status]}}</small><ArrowLeft :size="15"/>
       </button>
       <p v-if="level.position===step.position&&activeInstructions[level.status]" class="build-level-help">{{activeInstructions[level.status]}}</p>
      </li>
     </ol>
     <button v-if="step.id==='launch'&&step.state==='ready'&&admin&&data.demo" type="button" class="btn primary" :disabled="busy" @click="start">شروع اجرای بازی</button>
     <button v-else-if="step.action&&step.id!=='launch'" type="button" class="btn subtle" @click="emit('navigate',step)">{{step.action}} <ArrowLeft :size="15"/></button>
    </article>
   </li>
  </ol>
 </section>
</template>

<style scoped>
.build-roadmap{min-width:0}.build-roadmap>.panel-head{flex-wrap:wrap;gap:8px}.build-steps,.build-levels,.build-checks{list-style:none;padding:0;margin:0}.build-steps>li{display:grid;grid-template-columns:34px minmax(0,1fr);gap:12px;position:relative;padding-bottom:12px}.build-steps>li:not(:last-child)::before{content:'';position:absolute;inset-inline-start:16px;top:34px;bottom:0;width:2px;background:#52535c}.build-light{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:#252732;border:1px solid #626471;color:#dcdee5}.build-steps>li[data-state=done]>.build-light{color:#8af2be;background:#17362b;border-color:#55b68d}.build-steps>li[aria-current=step]>.build-light{background:#f2cb69;color:#211805;border-color:#f2cb69;box-shadow:0 0 14px #f2cb6955}.build-step{border:1px solid #ffffff20;border-radius:12px;padding:12px;display:grid;gap:8px;min-width:0;background:#191b21}.build-steps>li[aria-current=step]>.build-step{border-color:#e5bb6666}.build-step header{display:flex;align-items:center;flex-wrap:wrap;gap:8px}.build-step h4,.build-step p{margin:0}.build-step p,.build-step small{color:#c7c9d3}.build-step .btn{justify-self:start;white-space:normal}.build-status{margin-inline-start:auto;font-size:.8rem;color:#efd596}.build-levels button{display:flex;align-items:center;text-align:start;gap:8px;width:100%;padding:8px;border-bottom:1px solid #ffffff14}.build-level-text{display:grid;gap:3px;flex:1;min-width:0;overflow-wrap:anywhere}.build-level-help{padding:4px 24px 8px;font-size:.82rem}.build-levels [data-state=blocked] .level-light{background:#ff9595}.level-light{width:8px;height:8px;border-radius:50%;background:#707481;flex-shrink:0}.build-levels [data-state=done] .level-light{background:#73e4af}.build-levels [data-state=ready] .level-light{background:#ffd36a}.build-checks{display:flex;gap:8px 16px;flex-wrap:wrap;font-size:.82rem}
</style>
