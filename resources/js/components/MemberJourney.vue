<script setup>
import {ref,computed,onMounted,onBeforeUnmount,watch} from 'vue';
import {ArrowLeft,ArrowRight,Clock3,CheckCircle2,Flag,ShieldCheck,Eye,RefreshCw,Gamepad2,LockKeyhole} from 'lucide-vue-next';
import {api,fa} from '../api';
import {requestKey} from '../market';
import {takeRequestedProject,gameMission,journeySections,journeyLevels} from '../memberJourney';
import CouncilPanel from './CouncilPanel.vue';
import GameMission from './GameMission.vue';
import JourneyRoadmap from './JourneyRoadmap.vue';
import StageChat from './StageChat.vue';
import ProjectFinance from './ProjectFinance.vue';
import ProductionReports from './ProductionReports.vue';
import ProjectClub from './ProjectClub.vue';
const emit=defineEmits(['auth-error']);const projects=ref([]),selected=ref(null),loaded=ref(false),error=ref(''),notice=ref(''),busy=ref(false),ack=ref(false),clock=ref(Date.now());let key=requestKey(),timer,seq=0;
const project=computed(()=>projects.value.find(p=>p.id===selected.value));const stage=computed(()=>project.value?.stages.find(s=>!['scheduled','completed'].includes(s.status))||null);const mission=computed(()=>gameMission(project.value,stage.value,clock.value));const sections=computed(()=>journeySections(project.value,stage.value,mission.value));const nextLevel=computed(()=>journeyLevels(project.value,stage.value).find(s=>s.state==='next'));const memberState=computed(()=>project.value?.journey?.paused?'بازی متوقف است':stage.value?.membership?.status==='active'?'عضو فعال این مرحله':stage.value?.membership?.status==='observer'?'مشاهده‌گر این مرحله':'مشارکت ثبت شده');const gateOpen=computed(()=>stage.value?.status==='admission'&&Date.parse(stage.value.gate_close_at)>clock.value);const canJoin=computed(()=>gateOpen.value&&mission.value.target==='entry');
function proceed(target){const node=document.getElementById(target==='entry'?'game-entry':'game-council');if(node){node.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});node.focus({preventScroll:true});}}
function pick(p){if(!p)return;selected.value=p.id;ack.value=false;notice.value='';key=requestKey();const hash='#/stages?project='+p.id;if(window.location.hash!==hash)window.history.replaceState(null,'',hash);}
function syncSelection(){const id=takeRequestedProject();if(id!==selected.value){selected.value=id;load();}}
async function load(){const id=++seq;try{const r=await api('/stages');if(id!==seq)return;projects.value=r.projects||[];if(!project.value&&projects.value.length){if(selected.value!==null){error.value='این بازی در مسیر شما نیست.';loaded.value=true;return;}pick(projects.value[0]);}loaded.value=true;error.value='';}catch(e){if(id===seq){error.value=e.message;emit('auth-error',e);}}}
async function join(){if(!canJoin.value||!ack.value||busy.value)return;busy.value=true;error.value='';try{await api('/stages/'+stage.value.id+'/join','POST',{amount:stage.value.quote.required,request_key:key,confirm:true});notice.value='ورود شما به این مرحله ثبت شد.';ack.value=false;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
async function advanceDemo(){if(busy.value)return;busy.value=true;error.value='';notice.value='';try{const r=await api('/demo-lab/advance','POST',{});notice.value=r.message;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
watch(()=>stage.value?.id,()=>{ack.value=false;key=requestKey();});
onMounted(()=>{selected.value=takeRequestedProject();window.addEventListener('hashchange',syncSelection);load();timer=setInterval(()=>{clock.value=Date.now();if(!busy.value&&Math.floor(clock.value/1000)%30===0)load();},1000);});onBeforeUnmount(()=>{clearInterval(timer);window.removeEventListener('hashchange',syncSelection);seq++;});
</script>
<template>
 <div class="member-experience">
  <div class="hp-subnav"><a href="#/portfolio" class="text-btn"><ArrowRight :size="17"/> بازی‌های من</a><button class="icon-btn" @click="load" aria-label="به‌روزرسانی"><RefreshCw :size="18"/></button></div>
  <div v-if="error" class="error-box" role="alert">{{error}}</div><div v-if="notice" class="academy-success" role="status"><CheckCircle2 :size="18"/>{{notice}}</div>
  <div v-if="!loaded&&!error" class="panel empty-state">در حال دریافت مسیر بازی…</div>
  <section v-else-if="!project&&loaded" class="panel hp-empty"><Gamepad2 :size="36"/><h3>هنوز بازی‌ای در مسیر شما نیست</h3><a href="#/market" class="btn primary">مشاهده بازار</a></section>
  <template v-if="project">
   <section class="hp-hero compact game-summary" aria-label="خلاصه بازی">
    <div class="hp-emblem"><Gamepad2 :size="32"/></div>
    <div class="game-summary-title"><span class="hp-kicker">مسیر خلق بازی</span><h1>{{project.title}}</h1><select v-if="projects.length>1" :value="selected" aria-label="انتخاب بازی" @change="pick(projects.find(p=>p.id===Number($event.target.value)))"><option v-for="p in projects" :key="p.id" :value="p.id">{{p.title}}</option></select></div>
    <dl class="game-summary-stats">
      <div><dt>مشارکت شما</dt><dd>{{project.journey?.own_amount!=null?fa(project.journey.own_amount)+' تومان':'—'}}</dd></div>
      <div><dt>درصد از کل مشارکت بازی</dt><dd>{{project.journey?.own_ratio!=null?fa(project.journey.own_ratio)+'٪':'—'}}</dd></div>
      <div><dt>وضعیت شما</dt><dd>{{memberState}}</dd></div>
      <div><dt>{{stage?'مرحله فعلی':nextLevel?'مرحله بعدی':'مسیر ساخت'}}</dt><dd>{{stage?'سطح '+fa(stage.position):nextLevel?'سطح '+fa(nextLevel.position)+' · هنوز باز نشده':'همه مراحل انجام شده'}}</dd></div>
      <small>درصد مشارکت، نسبت مبلغ شما به کل مبالغ ثبت‌شده است؛ نه درصد مالکیت یا سود قطعی.</small>
    </dl>
   </section>
   <section v-if="project.journey?.solo_demo" class="panel solo-demo-controls"><div><b>آزمایشگاه تک‌نفره</b><small>شما ورود و رأی خودتان را انجام دهید. این دکمه کار ربات‌ها و مدیر آزمایشی را جلو می‌برد.</small></div><button class="btn subtle" :disabled="busy||project.stages?.length>0&&project.stages.every(s=>s.status==='completed')" @click="advanceDemo"><Flag :size="17"/> شبیه‌سازی اتفاق بعدی</button></section>
   <JourneyRoadmap :project="project" :stage="stage"/>
   <GameMission :mission="mission" :journey="project.journey" :clock="clock" @proceed="proceed"/>
   <template v-if="stage">
    <section v-if="sections.stageDetails" id="game-entry" tabindex="-1" class="panel hp-current"><span class="hp-kicker">جزئیات مرحله · {{fa(stage.position)}}</span><h2>{{stage.title}}</h2><p>{{stage.description}}</p>
    <div v-if="stage.status==='admission'&&stage.membership?.status==='active'" class="academy-success"><CheckCircle2 :size="18"/> ورود شما ثبت شده است؛ در انتظار شروع شورا.</div>
    <form v-else-if="canJoin" class="form-stack hp-entry" @submit.prevent="join"><h3>شرایط ورود</h3><strong class="hp-money">{{stage.quote.required?fa(stage.quote.required)+' تومان':'بدون مشارکت اضافه'}}</strong><details><summary>جزئیات محاسبه مبلغ</summary><p>اعتبار قبلی: {{fa(stage.quote.previous_credit)}} تومان · تعداد مرحله‌هایی که شرکت نکرده‌اید: {{fa(stage.quote.missed)}}</p></details><p class="hp-note">شرکت در این مرحله اختیاری است. اگر شرکت نکنید، می‌توانید وضعیت آن را ببینید ولی حق رأی ندارید. مبلغ مشارکت قبلی شما باقی می‌ماند.</p><label class="toggle-row"><input type="checkbox" v-model="ack"> شرایط ورود و آزمایشی بودن مبلغ را تأیید می‌کنم.</label><button class="btn primary" :disabled="busy||!ack">تأیید ورود <ArrowLeft :size="18"/></button></form>
    <div v-else-if="stage.status==='admission'" class="hint"><Eye :size="18"/> {{mission.you}} مشارکت قبلی محفوظ می‌ماند.</div>
    <p v-else-if="stage.status!=='voting'" class="hint">{{mission.you}}</p>
    <p v-if="stage.status==='voting'&&stage.membership?.status!=='active'" class="hint"><Eye :size="18"/> در این مرحله مشاهده‌گر هستید؛ مشارکت قبلی محفوظ است.</p>
    <details><summary>شرایط ورود و گزینه‌های این مرحله</summary><p>استراحت {{fa(stage.rules.rest_hours)}} ساعت · مهلت ورود {{fa(stage.rules.gate_hours)}} ساعت · حداقل ورود {{fa(stage.rules.entry_min)}} تومان · سقف هزینه {{fa(stage.rules.option_budget)}} تومان</p><div v-for="o in stage.options" :key="o.id" class="hp-option-brief"><b>{{o.title}}</b><p>{{o.description}}</p><small>هزینه برآوردی {{fa(o.cost)}} تومان</small><a v-if="o.video_url" :href="o.video_url" target="_blank" rel="noopener noreferrer">ویدئو</a></div></details></section>
    <div id="game-council" tabindex="-1" v-if="project.journey?.member_access&&project.journey?.council&&stage.rules.decision"><CouncilPanel :key="stage.id" :stage="stage" @updated="load" @auth-error="e=>emit('auth-error',e)"/></div>
    <StageChat v-if="project.journey?.member_access&&['voting','awaiting_delivery','blocked'].includes(stage.status)" :key="'chat-'+stage.id" :stage="stage" @auth-error="e=>emit('auth-error',e)"/>
   </template>
   <ProductionReports v-if="sections.reports" :key="'reports-'+project.id" :project="project" :auto-open="sections.auto?.startsWith('reports:')?sections.auto:null" @auth-error="e=>emit('auth-error',e)"/>
   <ProjectClub v-if="sections.club" :key="'club-'+project.id" :project="project" :auto-open="sections.auto?.startsWith('club:')?sections.auto:null" @auth-error="e=>emit('auth-error',e)"/>
   <ProjectFinance :key="'finance-'+project.id" :project="project" @auth-error="e=>emit('auth-error',e)"/>
   <section v-if="!sections.reports||!sections.club" class="jr-unlocks" aria-label="بخش‌هایی که بعداً باز می‌شوند"><span v-if="!sections.reports"><LockKeyhole :size="15"/> دفترچه ساخت بازی پس از انتشار اولین گزارش یا رسیدن موعد گزارش هفتگی باز می‌شود.</span><span v-if="!sections.club"><LockKeyhole :size="15"/> دستاوردهای این بازی پس از پایان اولین مرحله ساخت باز می‌شوند.</span></section>
  </template>
 </div>
</template>
