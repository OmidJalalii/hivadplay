<script setup>
import {ref,computed,onMounted,onBeforeUnmount,watch} from 'vue';
import {ArrowLeft,ArrowRight,Clock3,CheckCircle2,Flag,ShieldCheck,Eye,RefreshCw,Gamepad2} from 'lucide-vue-next';
import {api,fa} from '../api';
import {requestKey} from '../market';
import {takeRequestedProject,roadmapSteps,gameMission} from '../memberJourney';
import CouncilPanel from './CouncilPanel.vue';
import GameMission from './GameMission.vue';
import StageChat from './StageChat.vue';
import ProjectFinance from './ProjectFinance.vue';
import ProductionReports from './ProductionReports.vue';
import ProjectClub from './ProjectClub.vue';
const emit=defineEmits(['auth-error']);const projects=ref([]),selected=ref(null),loaded=ref(false),error=ref(''),notice=ref(''),busy=ref(false),ack=ref(false),clock=ref(Date.now());let key=requestKey(),timer,seq=0;
const project=computed(()=>projects.value.find(p=>p.id===selected.value));const stage=computed(()=>project.value?.stages.find(s=>!['scheduled','completed'].includes(s.status))||null);const mission=computed(()=>gameMission(project.value,stage.value,clock.value));const done=computed(()=>project.value?.stages.filter(s=>s.status==='completed')||[]);const pathSteps=computed(()=>roadmapSteps(project.value,stage.value));const gateOpen=computed(()=>stage.value?.status==='admission'&&Date.parse(stage.value.gate_close_at)>clock.value);const canJoin=computed(()=>gateOpen.value&&mission.value.target==='entry');
function proceed(target){const node=document.getElementById(target==='entry'?'game-entry':'game-council');if(node){node.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});node.focus({preventScroll:true});}}
function pick(p){if(!p)return;selected.value=p.id;ack.value=false;notice.value='';key=requestKey();const hash='#/stages?project='+p.id;if(window.location.hash!==hash)window.history.replaceState(null,'',hash);}
function syncSelection(){const id=takeRequestedProject();if(id!==selected.value){selected.value=id;load();}}
async function load(){const id=++seq;try{const r=await api('/stages');if(id!==seq)return;projects.value=r.projects||[];if(!project.value&&projects.value.length){if(selected.value!==null){error.value='این بازی در مسیر شما نیست.';loaded.value=true;return;}pick(projects.value[0]);}loaded.value=true;error.value='';}catch(e){if(id===seq){error.value=e.message;emit('auth-error',e);}}}
async function join(){if(!canJoin.value||!ack.value||busy.value)return;busy.value=true;error.value='';try{await api('/stages/'+stage.value.id+'/join','POST',{amount:stage.value.quote.required,request_key:key,confirm:true});notice.value='ورود شما به این مرحله ثبت شد.';ack.value=false;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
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
   <section class="hp-hero compact"><div class="hp-emblem"><Gamepad2 :size="42"/></div><div><span class="hp-kicker">مسیر خلق بازی</span><h1>{{project.title}}</h1><p>{{stage?'مرحله '+fa(stage.position)+' · '+stage.title:'شناسنامه و مسیر ساخت بازی'}}</p></div><select v-if="projects.length>1" :value="selected" aria-label="انتخاب بازی" @change="pick(projects.find(p=>p.id===Number($event.target.value)))"><option v-for="p in projects" :key="p.id" :value="p.id">{{p.title}}</option></select></section>
   <GameMission :mission="mission" :journey="project.journey" :clock="clock" @proceed="proceed"/>
   <section class="panel hp-path">
    <div class="hp-subnav"><h3>مسیر شما در هیواد پلی</h3><small>عضویت و ساخت بازی</small></div>
    <div class="hp-membership-path" aria-label="سطح‌های عضویت پیش از ساخت بازی">
      <div class="hp-membership-step"><span class="hp-level-number">۱</span><div><b>شروع عضویت</b><small>انتخاب آموزش یا شرکت مستقیم در آزمون</small><span class="hp-level-passed"><CheckCircle2 :size="13"/> انجام شده</span></div></div>
      <div class="hp-membership-step"><span class="hp-level-number">۲</span><div><b>تأیید عضویت و ورود به بازار</b><small>قبولی در آزمون، تأیید مدیر و انتخاب بازی</small><span class="hp-level-passed"><CheckCircle2 :size="13"/> انجام شده</span></div></div>
    </div>
    <div class="hp-subnav hp-build-heading"><h3>پیشرفت ساخت این بازی</h3><small>{{fa(done.length)}} از {{fa(pathSteps.length)}} مرحله ساخت تکمیل</small></div>
    <div class="hp-progress" role="progressbar" aria-label="پیشرفت مراحل ساخت" :aria-valuemin="0" :aria-valuemax="100" :aria-valuenow="Math.round(100*done.length/Math.max(1,pathSteps.length))"><i :style="{width:100*done.length/Math.max(1,pathSteps.length)+'%'}"></i></div>
    <p class="hp-note">ساخت بازی از سطح ۳ شروع می‌شود. دسترسی شما به هر مرحله جداگانه بررسی می‌شود.</p>
    <details><summary>مشاهده نقشه راه ساخت بازی</summary><div class="hp-history"><div v-for="s in pathSteps" :key="s.position" :data-position="s.position" :data-state="s.done?'completed':s.current?'current':'future'"><span :class="{'is-done':s.done,'is-current':s.current}">{{fa(s.position)}}</span><div><b>{{s.title}}</b><small>{{s.stateLabel}}</small><p v-if="s.result?.report">{{s.result.report}}</p><p v-if="s.result?.winner">نتیجه: {{s.options?.find(o=>o.id===s.result.winner)?.title||'نتیجه ثبت شده'}}</p></div></div></div></details>
   </section>
   <template v-if="stage">
    <section id="game-entry" tabindex="-1" class="panel hp-current"><span class="hp-kicker">جزئیات مرحله · {{fa(stage.position)}}</span><h2>{{stage.title}}</h2><p>{{stage.description}}</p>
    <div v-if="stage.status==='admission'&&stage.membership?.status==='active'" class="academy-success"><CheckCircle2 :size="18"/> ورود شما ثبت شده است؛ در انتظار شروع شورا.</div>
    <form v-else-if="canJoin" class="form-stack hp-entry" @submit.prevent="join"><h3>شرایط ورود</h3><strong class="hp-money">{{stage.quote.required?fa(stage.quote.required)+' تومان':'بدون مشارکت اضافه'}}</strong><details><summary>جزئیات محاسبه مبلغ</summary><p>اعتبار قبلی: {{fa(stage.quote.previous_credit)}} تومان · تعداد مرحله‌هایی که شرکت نکرده‌اید: {{fa(stage.quote.missed)}}</p></details><p class="hp-note">شرکت در این مرحله اختیاری است. اگر شرکت نکنید، می‌توانید وضعیت آن را ببینید ولی حق رأی ندارید. مبلغ مشارکت قبلی شما باقی می‌ماند.</p><label class="toggle-row"><input type="checkbox" v-model="ack"> شرایط ورود و آزمایشی بودن مبلغ را تأیید می‌کنم.</label><button class="btn primary" :disabled="busy||!ack">تأیید ورود <ArrowLeft :size="18"/></button></form>
    <div v-else-if="stage.status==='admission'" class="hint"><Eye :size="18"/> {{mission.you}} مشارکت قبلی محفوظ می‌ماند.</div>
    <p v-else-if="stage.status!=='voting'" class="hint">{{mission.you}}</p>
    <p v-if="stage.status==='voting'&&stage.membership?.status!=='active'" class="hint"><Eye :size="18"/> در این مرحله مشاهده‌گر هستید؛ مشارکت قبلی محفوظ است.</p>
    <details><summary>شرایط ورود و گزینه‌های این مرحله</summary><p>استراحت {{fa(stage.rules.rest_hours)}} ساعت · مهلت ورود {{fa(stage.rules.gate_hours)}} ساعت · حداقل ورود {{fa(stage.rules.entry_min)}} تومان · سقف هزینه {{fa(stage.rules.option_budget)}} تومان</p><div v-for="o in stage.options" :key="o.id" class="hp-option-brief"><b>{{o.title}}</b><p>{{o.description}}</p><small>هزینه برآوردی {{fa(o.cost)}} تومان</small><a v-if="o.video_url" :href="o.video_url" target="_blank" rel="noopener noreferrer">ویدئو</a></div></details></section>
    <div id="game-council" tabindex="-1" v-if="project.journey?.member_access&&stage.rules.decision&&['awaiting_vote','voting','awaiting_delivery','blocked'].includes(stage.status)"><CouncilPanel :key="stage.id" :stage="stage" @updated="load" @auth-error="e=>emit('auth-error',e)"/></div>
    <StageChat v-if="project.journey?.member_access&&['voting','awaiting_delivery','blocked'].includes(stage.status)" :key="'chat-'+stage.id" :stage="stage" @auth-error="e=>emit('auth-error',e)"/>
   </template>
   <ProductionReports :key="'reports-'+project.id" :project="project" @auth-error="e=>emit('auth-error',e)"/>
   <ProjectClub :key="'club-'+project.id" :project="project" @auth-error="e=>emit('auth-error',e)"/>
   <ProjectFinance :key="'finance-'+project.id" :project="project" @auth-error="e=>emit('auth-error',e)"/>
  </template>
 </div>
</template>
