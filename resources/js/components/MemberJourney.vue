<script setup>
import {formatDuration,productionEstimate} from '../productionEstimate';
import Playtest from './Playtest.vue';
import {ref,computed,onMounted,onBeforeUnmount,watch,nextTick} from 'vue';
import {ArrowLeft,ArrowRight,Clock3,CheckCircle2,Flag,ShieldCheck,Eye,RefreshCw,Gamepad2,LockKeyhole,MessagesSquare,Minus,Plus,ChartNoAxesColumnIncreasing} from 'lucide-vue-next';
import {api,fa} from '../api';
import {requestKey} from '../market';
import {automaticStageEntry,takeRequestedProject,gameMission,journeySections,journeyLevels} from '../memberJourney';
import CouncilPanel from './CouncilPanel.vue';
import OptionMedia from './OptionMedia.vue';
import StageOptionPresentation from './StageOptionPresentation.vue';
import GameMission from './GameMission.vue';
import JourneyRoadmap from './JourneyRoadmap.vue';
import StageDecisionHistory from './StageDecisionHistory.vue';
import StageChat from './StageChat.vue';
import ProjectFinance from './ProjectFinance.vue';
import ProductionReports from './ProductionReports.vue';
import ReleasedGame from './ReleasedGame.vue';
import ProjectClub from './ProjectClub.vue';
import GameSoundToggle from './GameSoundToggle.vue';
import ContextHelp from './ContextHelp.vue';
import {decisionFeedbackRows,decisionRevealActive,gameFeedback,gameFeedbackOnce,revealStageDecision} from '../gameFeedback';
const props=defineProps({memberId:[Number,String]});const emit=defineEmits(['auth-error','switch-account']);const unavailableProject=ref(false);const projects=ref([]),selected=ref(null),loaded=ref(false),loading=ref(false),error=ref(''),notice=ref(''),busy=ref(false),ack=ref(false),tab=ref('mission'),chatRevision=ref(0),clock=ref(Date.now());let key=requestKey(),timer,seq=0;const attemptedBegin=new Set(),attemptedRelease=new Set();const reportRequest=ref(0);
const project=computed(()=>projects.value.find(p=>p.id===selected.value));const stage=computed(()=>project.value?.stages.find(s=>!['scheduled','completed'].includes(s.status))||null);const mission=computed(()=>gameMission(project.value,stage.value,clock.value));const sections=computed(()=>journeySections(project.value,stage.value,mission.value));const nextLevel=computed(()=>journeyLevels(project.value,stage.value).find(s=>s.state==='next'));const memberState=computed(()=>project.value?.journey?.paused?'بازی متوقف است':stage.value?.membership?.status==='active'?'عضو فعال این مرحله':stage.value?.membership?.status==='observer'?'مشاهده‌گر این مرحله':'مشارکت ثبت شده');const gateOpen=computed(()=>stage.value?.status==='admission'&&Date.parse(stage.value.gate_close_at)>clock.value);const canJoin=computed(()=>gateOpen.value&&mission.value.target==='entry'&&!firstFree.value);
const entryOptionGroups=computed(()=>{
 const options=stage.value?.options||[];
 const questions=stage.value?.questions||[];
 const groups=questions.map(question=>({
  id:question.id,
  title:question.title,
  options:options.filter(option=>option.stage_question_id===question.id),
 })).filter(group=>group.options.length);
 const ungrouped=options.filter(option=>!questions.some(question=>question.id===option.stage_question_id));
 if(ungrouped.length)groups.push({id:'legacy',title:'',options:ungrouped});
 return groups;
});
const failedCover=ref(null);
const headerCover=computed(()=>project.value?.cover_url!==failedCover.value?project.value?.cover_url:null);
const summaryOpen=ref(false);
let summaryTimer;
watch(()=>project.value?.id,id=>{
 clearTimeout(summaryTimer);
 summaryOpen.value=id!=null;
 if(id!=null)summaryTimer=setTimeout(()=>summaryOpen.value=false,5000);
});
function keepSummaryOpen(){clearTimeout(summaryTimer);}
function toggleSummary(){
 keepSummaryOpen();
 summaryOpen.value=!summaryOpen.value;
}
const descriptionOpen=ref(false);
let descriptionTimer;
watch(()=>project.value?.id,id=>{
 clearTimeout(descriptionTimer);
 descriptionOpen.value=id!=null;
 if(id!=null)descriptionTimer=setTimeout(()=>descriptionOpen.value=false,10000);
});
function toggleDescription(){
 clearTimeout(descriptionTimer);
 descriptionOpen.value=!descriptionOpen.value;
}
const released=computed(()=>!!project.value?.journey?.released_at);
const allDone=computed(()=>!!project.value?.stages?.length&&project.value.stages.every(x=>x.status==='completed'));
const finished=computed(()=>released.value||allDone.value);
const started=computed(()=>!!project.value?.stages?.length);const chatStage=computed(()=>{if(finished.value||!project.value?.journey?.member_access)return null;const s=stage.value;if(s?.rules?.decision&&['admission','awaiting_vote','voting','awaiting_delivery','blocked'].includes(s.status))return s;return [...(project.value?.stages||[])].reverse().find(x=>x.status==='completed'&&x.rules?.decision)||null;});
const ballot=ref(null);
const chatFocus=computed(()=>tab.value==='chat'&&!!chatStage.value);
const presentation=ref(null),seenPresentations=new Set();
const approvedOptions=computed(()=>(stage.value?.options||[]).filter(o=>o.approved));
const presentationKey=computed(()=>project.value?.journey?.member_access&&!project.value.journey.paused&&stage.value?.rules?.decision&&['admission','awaiting_vote','voting'].includes(stage.value.status)&&approvedOptions.value.length?['hivadplay.options.v1',props.memberId??'member',project.value.id,stage.value.id,stage.value.created_at||''].join(':'):null);
function hasSeen(key){try{return seenPresentations.has(key)||localStorage.getItem(key)==='seen';}catch{return seenPresentations.has(key);}}
function openPresentation(){if(!presentationKey.value||presentation.value)return;presentation.value={key:presentationKey.value,stage:{id:stage.value.id,title:stage.value.title},options:approvedOptions.value.map(o=>({...o})),gameTitle:project.value.title};}
function closePresentation(){const key=presentation.value?.key;if(key){seenPresentations.add(key);try{localStorage.setItem(key,'seen');}catch{}}presentation.value=null;}
watch([presentationKey,tab,decisionRevealActive],([key,t,revealing])=>{if(presentation.value&&presentation.value.key!==key)presentation.value=null;if(key&&t==='mission'&&!revealing&&!hasSeen(key))openPresentation();},{immediate:true,flush:'post'});
const mobileQuery=window.matchMedia('(max-width: 1000px)'),mobile=ref(mobileQuery.matches);
function syncMobile(){mobile.value=mobileQuery.matches;}
const chatVisible=computed(()=>chatFocus.value||(!allDone.value&&!mobile.value&&tab.value==='mission'));
const firstFree=computed(()=>automaticStageEntry(stage.value));

const chatTitle=computed(()=>Number(chatStage.value?.position)===3&&(['admission','awaiting_vote'].includes(chatStage.value?.status)||project.value?.journey?.council?.phase==='discussion1')?'معارفه':'گفتگوی اعضا');
watch(()=>project.value?.id,()=>{tab.value='mission';});
watch(finished,done=>{if(done)tab.value='mission';});
watch(chatStage,s=>{if(!s&&tab.value==='chat')tab.value='mission';});
function exitChat(e){if(e.key==='Escape'&&chatFocus.value){tab.value='mission';}}
watch(chatFocus,async focused=>{document.body.classList.toggle('game-focus-open',focused);if(focused){await nextTick();document.querySelector('.game-chat-focus .game-view-tabs button[aria-pressed=true]')?.focus({preventScroll:true});}},{flush:'post'});

function hintSignal(type){window.dispatchEvent(new CustomEvent('hivad-help-signal',{detail:{scope:'mission-'+project.value?.id,type}}));}
async function changeTab(value){
 if(tab.value===value)return;
 tab.value=value;
 hintSignal('tab-change');
 await nextTick();
 if(!chatFocus.value)window.scrollTo({top:0,behavior:'instant'});
}
async function openReports(){tab.value='progress';reportRequest.value++;await nextTick();document.getElementById('production-report-section')?.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});}
function feedbackAction(e){if(e.detail?.projectId!==project.value?.id)return;if(e.detail.action==='reports')openReports();if(e.detail.action==='release')tab.value='mission';}
async function proceed(target){
 if(target==='chat'){tab.value='chat';return;}
 if(target==='reports'){openReports();return;}
 tab.value='mission';
 await nextTick();
 if(target==='vote-options'){ballot.value?.focusOptions();return;}
 const node=document.getElementById(target==='entry'?'game-entry':'game-council');
 if(node){node.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});node.focus({preventScroll:true});}
}
function pick(p){if(!p)return;selected.value=p.id;ack.value=false;notice.value='';key=requestKey();const hash='#/stages?project='+p.id;if(window.location.hash!==hash)window.history.replaceState(null,'',hash);}
function syncSelection(){const id=takeRequestedProject();if(id!==selected.value){selected.value=id;load();}}
let request;
async function fetchJourney(id){
 for(let attempt=0;attempt<2;attempt++){
  const controller=new AbortController();
  request=controller;
  const timer=setTimeout(()=>controller.abort(),10000);
  try{
   const result=await api('/stages','GET',undefined,controller.signal);
   if(!Array.isArray(result?.projects))throw new Error('پاسخ مسیر بازی ناقص بود.');
   return result;
  }catch(e){
   if(id!==seq||e.status&&e.status<500)throw e;
   if(attempt===1)throw new Error('دریافت مسیر بازی کامل نشد. اتصال را بررسی کن و دوباره تلاش کن.');
  }finally{
   clearTimeout(timer);
   if(request===controller)request=null;
  }
 }
}
async function load(){
 const id=++seq;
 request?.abort();
 loading.value=true;
 unavailableProject.value=false;
 try{const r=await fetchJourney(id);if(id!==seq)return;projects.value=r.projects||[];if(!project.value&&selected.value!==null){unavailableProject.value=true;error.value='این اجرا برای حساب فعلی در دسترس نیست.';loaded.value=true;return;}if(!project.value&&projects.value.length)pick(projects.value[0]);loaded.value=true;error.value='';await beginDemoIfNeeded();const p=project.value;if(p?.journey?.solo_demo&&p.journey.member_access&&!p.journey.paused&&allDone.value&&!released.value&&!busy.value&&!attemptedRelease.has(p.id)){attemptedRelease.add(p.id);await advanceDemo();}}catch(e){if(id===seq){error.value=e.message;emit('auth-error',e);}}finally{if(id===seq)loading.value=false;}}
async function beginDemoIfNeeded(force=false){
 const p=project.value;
 if(!p?.journey?.solo_demo||p.journey.paused||!p.journey.member_access||p.stages.length||!p.journey.own_amount||busy.value||(!force&&attemptedBegin.has(p.id)))return;
 attemptedBegin.add(p.id);busy.value=true;error.value='';notice.value='شرایط شروع بازی آزمایشی در حال آماده‌سازی است…';
 try{const r=await api('/demo-lab/begin','POST',{project_id:p.id});if(project.value?.id===p.id){notice.value=r.message;await load();if(project.value?.id===p.id&&stage.value?.status==='voting')gameFeedbackOnce('guide:'+p.id+':'+stage.value.id+':voting:discussion1','stage','به معارفه خوش آمدید!',mission.value.you);}}
 catch(e){notice.value='';error.value=e.message;emit('auth-error',e);}
 finally{busy.value=false;}
}
async function join(){
 if(!canJoin.value||!ack.value||busy.value)return;
 const target=stage.value;
 const request=key;
 busy.value=true;error.value='';
 try{
  const {membership}=await api('/stages/'+target.id+'/join','POST',{amount:target.quote.required,request_key:request,confirm:true});
  const paid=Number(membership?.entry_amount??0);
  notice.value='ورود شما به این مرحله ثبت شد.';
  ack.value=false;
  await load();
  if(paid>0)gameFeedbackOnce('admission:'+target.id+':'+request,'participation','وارد مرحله شدید',
   fa(paid)+' تومان مشارکت برای «'+target.title+'» ثبت شد.');
 }catch(e){error.value=e.message;emit('auth-error',e);}
 finally{busy.value=false;}
}
async function advanceDemo(){if(busy.value)return;if(project.value?.journey?.solo_demo&&!project.value.stages.length)return beginDemoIfNeeded(true);busy.value=true;error.value='';notice.value='';try{const r=await api('/demo-lab/advance','POST',{});notice.value=r.message;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
watch(()=>stage.value?.id,()=>{ack.value=false;key=requestKey();});
const phaseKey=computed(()=>project.value&&stage.value?[project.value.id,stage.value.id,stage.value.status,project.value.journey?.council?.phase||''].join(':'):null);
watch(phaseKey,(value,old)=>{if(!value||!old||value.split(':')[0]!==old.split(':')[0]||project.value?.journey?.paused)return;const s=stage.value,p=project.value,m=mission.value,phase=p.journey?.council?.phase;if(s.status==='awaiting_delivery'&&s.rules?.decision===false&&!p.stages.some(x=>x.position<s.position&&x.rules?.decision===false&&x.status==='completed')){gameFeedbackOnce('production:'+p.id+':'+s.id,'production','تبریک! وارد ساخت بازی شدیم','نتیجه انتخاب‌ها و سهم اثرگذاری خود را ببینید.',{projectId:p.id,action:'reports',decisions:p.journey?.decisions||[]});return;}if(['final_vote','runoff','completed'].includes(phase))return;gameFeedbackOnce('guide:'+value,'stage',m.title,m.you+' '+m.next);});
watch(()=>[project.value?.id,project.value?.journey?.decisions],([id,decisions],[oldId,oldDecisions])=>{
 if(!id||!decisions?.length)return;
 const known=new Set((id===oldId?oldDecisions||[]:[]).map(d=>d.stage_id+':'+d.locked_at));
 // On entry, recover the latest result. During a live update, handle every new result.
 for(const d of id===oldId?decisions:decisions.slice(-1)){
  const key=d.stage_id+':'+d.locked_at;
  if(known.has(key))continue;
  const finishedStage=project.value.stages.find(s=>s.id===d.stage_id);
  const ownId=d.own_choice_id??finishedStage?.options?.find(option=>option.title===d.own_choice)?.id;
  const rows=finishedStage?.result?decisionFeedbackRows(finishedStage,finishedStage.result,d.questions,ownId,d.own_weight):[];
  revealStageDecision(props.memberId,d.stage_id,d.locked_at,d.title,rows.length?rows:[{...d,own_won:!!d.own_choice&&(ownId!=null&&d.winner_id!=null?Number(ownId)===Number(d.winner_id):d.own_choice===d.winner)}]);
 }
},{flush:'sync'});
watch(()=>[project.value?.id,project.value?.journey?.released_at],([id,date],[oldId,oldDate])=>{if(id&&id===oldId&&date&&!oldDate)tab.value='mission';});
const workshopRun=computed(()=>project.value?.journey?.workshop_run===true);
const workshopRefreshMs=3000;
let nextJourneyRefresh=0;
watch(workshopRun,active=>{
 if(active)nextJourneyRefresh=Math.min(nextJourneyRefresh,Date.now()+workshopRefreshMs);
});
function refreshJourneyClock(){
 clock.value=Date.now();
 if(document.hidden||busy.value||loading.value||clock.value<nextJourneyRefresh)return;
 const current=stage.value;
 const end=current?.status==='preparation'?current.rest_until:current?.status==='admission'?current.gate_close_at:null;
 const elapsed=end&&Date.parse(end)<=clock.value;
 nextJourneyRefresh=clock.value+(workshopRun.value?workshopRefreshMs:elapsed?5000:10000);
 load();
}
function refreshVisibleJourney(){
 if(document.hidden||!workshopRun.value)return;
 nextJourneyRefresh=0;
 refreshJourneyClock();
}
onMounted(()=>{
 mobileQuery.addEventListener('change',syncMobile);
 selected.value=takeRequestedProject();
 window.addEventListener('hashchange',syncSelection);
 window.addEventListener('keydown',exitChat);
 window.addEventListener('hivad-feedback-action',feedbackAction);
 window.addEventListener('focus',refreshVisibleJourney);
 document.addEventListener('visibilitychange',refreshVisibleJourney);
 load();
 nextJourneyRefresh=Date.now()+10000;
 timer=setInterval(refreshJourneyClock,1000);
});
onBeforeUnmount(()=>{
 mobileQuery.removeEventListener('change',syncMobile);
 clearInterval(timer);clearTimeout(summaryTimer);clearTimeout(descriptionTimer);
 window.removeEventListener('hashchange',syncSelection);
 window.removeEventListener('keydown',exitChat);
 window.removeEventListener('hivad-feedback-action',feedbackAction);
 window.removeEventListener('focus',refreshVisibleJourney);
 document.removeEventListener('visibilitychange',refreshVisibleJourney);
 document.body.classList.remove('game-focus-open');
 seq++;request?.abort();
});
</script>
<template>
 <div class="member-experience" :class="{'game-chat-focus':chatFocus,'has-game-tabs':started}">
  <div v-show="!chatFocus" class="hp-subnav"><a href="#/portfolio" class="icon-btn back-icon" aria-label="بازگشت به بازی‌های من" title="بازگشت به بازی‌های من"><ArrowRight :size="23"/></a><button class="icon-btn" @click="load" aria-label="به‌روزرسانی"><RefreshCw :size="18"/></button></div>
  <div v-if="error" class="error-box" role="alert"><span>{{error}}</span><button v-if="unavailableProject" type="button" class="btn primary" @click="emit('switch-account')">ورود با حساب دیگر</button><button v-else-if="!project" type="button" class="btn subtle" :disabled="loading" @click="load">تلاش دوباره</button></div><div v-if="notice" v-show="!chatFocus" class="academy-success" role="status"><CheckCircle2 :size="18"/>{{notice}}</div>
  <div v-if="!loaded&&!error" class="panel empty-state">در حال دریافت مسیر بازی…</div>
  <section v-else-if="!project&&loaded&&!error" class="panel hp-empty"><Gamepad2 :size="36"/><h3>هنوز بازی‌ای در مسیر شما نیست</h3><a href="#/market" class="btn primary">مشاهده بازار</a></section>
  <template v-if="project">
   <div v-if="chatFocus" class="game-focus-title"><button type="button" class="icon-btn" aria-label="بازگشت به مأموریت" @click="tab='mission'"><ArrowRight :size="22"/></button><div><small>{{chatTitle}}</small><b>{{project.title}}</b></div><GameSoundToggle/><button type="button" class="icon-btn" aria-label="به‌روزرسانی بازی" @click="load"><RefreshCw :size="18"/></button></div>
   <nav v-if="started" class="game-view-tabs" aria-label="بخش‌های بازی">
    <button type="button" :class="{active:tab==='mission'}" :aria-pressed="tab==='mission'" @click="changeTab('mission')"><Flag :size="20"/> {{allDone?'صفحه بازی':'مأموریت من'}}</button>
    <button type="button" :class="{active:tab==='chat'}" :aria-pressed="tab==='chat'" :disabled="!chatStage" @click="changeTab('chat')"><MessagesSquare :size="20"/> {{chatTitle}}</button>
    <button type="button" :class="{active:tab==='progress'}" :aria-pressed="tab==='progress'" @click="changeTab('progress')"><ChartNoAxesColumnIncreasing :size="20"/> {{allDone?'سوابق و مالی':'پیشرفت و مالی'}}</button>
   </nav>
   <div v-if="finished&&projects.length>1" class="release-game-selector"><label>انتخاب بازی<select :value="selected" aria-label="انتخاب بازی" @change="pick(projects.find(p=>p.id===Number($event.target.value)))"><option v-for="p in projects" :key="p.id" :value="p.id">{{p.title}}</option></select></label></div>
   <section v-if="!finished" v-show="!chatFocus" class="hp-hero compact game-summary" :class="{'has-journey-cover':headerCover}" aria-label="خلاصه بازی">
    <div class="hp-emblem"><Gamepad2 :size="32"/></div>
    <div class="game-summary-title"><span class="hp-kicker">مسیر خلق بازی</span><h1>{{project.title}}</h1><button type="button" class="journey-summary-toggle" :aria-expanded="summaryOpen" aria-controls="journey-summary-stats" :aria-label="summaryOpen?'جمع کردن آمار':'باز کردن آمار'" :title="summaryOpen?'جمع کردن آمار':'باز کردن آمار'" @click="toggleSummary()"><component :is="summaryOpen?Minus:Plus" :size="12" aria-hidden="true"/></button><select v-if="projects.length>1" :value="selected" aria-label="انتخاب بازی" @change="pick(projects.find(p=>p.id===Number($event.target.value)))"><option v-for="p in projects" :key="p.id" :value="p.id">{{p.title}}</option></select></div>
    <dl v-show="summaryOpen" id="journey-summary-stats" class="game-summary-stats" @focusin="keepSummaryOpen">
      <div v-if="project.production_estimate"><dt>برآورد زمان ساخت</dt><dd>{{productionEstimate(project.production_estimate)}}</dd></div>
      <div><dt>مشارکت شما</dt><dd>{{project.journey?.own_amount!=null?fa(project.journey.own_amount)+' تومان':'—'}}</dd></div>
      <div><dt>درصد مشارکت <ContextHelp tip-key="participation-ratio" title="درصد مشارکت یعنی چه؟">این عدد نسبت مبلغ شما به کل مبالغ ثبت‌شده است؛ نه درصد مالکیت، وزن رأی یا سود قطعی.</ContextHelp></dt><dd>{{project.journey?.own_ratio!=null?fa(project.journey.own_ratio)+'٪':'—'}}</dd></div>
      <div><dt>وضعیت شما</dt><dd>{{memberState}}</dd></div>
      <div><dt>سطح شما در این بازی</dt><dd>{{fa(project.journey?.player_level??2)}} <small>· {{stage?'مرحله '+fa(stage.position):nextLevel?'مرحله '+fa(nextLevel.position)+' · هنوز باز نشده':'همه مراحل انجام شده'}}</small></dd></div>

    </dl>
    <img v-if="headerCover" :key="headerCover" class="journey-header-cover" :src="headerCover" :alt="'کاور '+project.title" data-image-zoom tabindex="0" role="button" @error="failedCover=headerCover">
   </section>
   <details v-if="project.description&&!finished" v-show="!chatFocus&&tab==='mission'" class="panel journey-game-description" :open="descriptionOpen">
    <summary @click.prevent="toggleDescription"><span>توضیحات بازی</span><component :is="descriptionOpen?Minus:Plus" :size="12" aria-hidden="true"/></summary>
    <p>{{project.description}}</p>
   </details>
   <button v-if="project.journey?.solo_demo&&!released" type="button" class="solo-demo-fab" :disabled="busy||released" @click="advanceDemo" title="کار ربات‌ها و رویداد بعدی آزمایشی"><Flag :size="20"/> {{busy?'در حال اجرا…':released?'تست تکمیل شد':allDone?'آماده‌سازی انتشار آزمایشی':'ادامه تست'}}</button>
   <JourneyRoadmap v-if="!finished" v-show="!chatFocus" :project="project" :stage="stage" :hidden="chatFocus"/>
   <div v-show="!started||tab!=='progress'" class="game-social-layout" :class="{'with-chat':!allDone&&chatStage&&tab==='mission'}">
   <div v-show="!started||tab==='mission'" class="game-view-content">
   <ReleasedGame v-if="released||allDone" :key="'release-'+project.id" :project="project" :member-id="memberId" :active="tab==='mission'" @reports="openReports" @auth-error="e=>emit('auth-error',e)"/>
   <GameMission v-else :mission="mission" :help-scope="'mission-'+project.id" :journey="project.journey" :clock="clock" :compact="started" :hide-timer="stage?.status==='voting'&&!!project.journey?.council&&project.journey?.member_access" @proceed="proceed"/>
   <button v-if="presentationKey" type="button" class="btn subtle option-show-replay" @click="openPresentation">مرور معرفی گزینه‌ها <Gamepad2 :size="18"/></button>
   <button v-if="!released&&!allDone&&sections.reports&&mission.target!=='reports'" type="button" class="btn subtle report-shortcut" @click="openReports">مشاهده گزارش تولید <ArrowLeft :size="18"/></button>
   <button v-if="chatStage&&stage?.rules?.decision&&!mobile" type="button" class="game-chat-link" @click="tab='chat'"><MessagesSquare :size="23"/><span><b>{{chatTitle}}</b></span><ArrowLeft :size="18"/></button>
   <p v-else-if="started&&!finished&&!chatStage" class="game-chat-wait">گفتگو پس از باز شدن اولین مرحله تصمیم‌گیری در دسترس قرار می‌گیرد.</p>
   <template v-if="stage">
    <section v-if="['admission','awaiting_vote'].includes(stage.status)" id="game-entry" tabindex="-1" class="panel hp-current"><h2>شرکت در این مرحله</h2>
    <section v-if="entryOptionGroups.length" class="entry-options" aria-labelledby="entry-options-title">
     <h3 id="entry-options-title">گزینه‌های این مرحله</h3>
     <p v-if="stage.membership?.status==='active'" class="entry-vote-status"><LockKeyhole :size="15" aria-hidden="true"/> رأی‌گیری هنوز باز نشده است.</p>
     <div v-for="group in entryOptionGroups" :key="group.id" class="entry-option-group">
      <h4 v-if="group.title">{{group.title}}</h4>
      <article v-for="o in group.options" :key="o.id" class="entry-option-card">
       <h5>{{o.title}}</h5>
       <p v-if="o.description">{{o.description}}</p>
       <ul class="entry-option-meta">
        <li>هزینهٔ برآوردی <b>{{fa(o.cost)}} تومان</b></li>
        <li v-if="o.estimate_minutes!=null||o.estimate_days!=null">زمان اجرا <b>{{formatDuration(o.estimate_minutes??o.estimate_days*1440)}}</b></li>
       </ul>
       <div v-if="o.image_url" class="option-media-view">
        <img :src="o.image_url" :alt="o.title" loading="lazy" data-image-zoom tabindex="0" role="button">
       </div>
       <OptionMedia v-if="o.media?.length" :option="o" :stage-id="stage.id"/>
       <a v-if="o.video_url" :href="o.video_url" target="_blank" rel="noopener noreferrer" class="text-btn">ویدئوی گزینه</a>
      </article>
     </div>
    </section>
    <div v-if="stage.status==='admission'&&stage.membership?.status==='active'" class="academy-success"><CheckCircle2 :size="18"/> {{firstFree?'ورود خودکار شما ثبت شد.':'ورود شما ثبت شد.'}}</div>
    <div v-else-if="firstFree" class="hint"><Clock3 :size="18"/> {{mission.you}}</div>
    <form v-else-if="canJoin" class="form-stack hp-entry" @submit.prevent="join"><h3>شرایط ورود</h3><strong class="hp-money">{{stage.quote.required?fa(stage.quote.required)+' تومان':'بدون مشارکت اضافه'}}</strong><details><summary>جزئیات محاسبه مبلغ</summary><p>اعتبار قبلی: {{fa(stage.quote.previous_credit)}} تومان · تعداد مرحله‌هایی که شرکت نکرده‌اید: {{fa(stage.quote.missed)}}</p></details><p class="hp-note">شرکت در این مرحله اختیاری است. اگر شرکت نکنید، می‌توانید وضعیت آن را ببینید ولی حق رأی ندارید. مبلغ مشارکت قبلی شما باقی می‌ماند.</p><label class="toggle-row"><input type="checkbox" v-model="ack"> شرایط ورود و آزمایشی بودن مبلغ را تأیید می‌کنم.</label><button class="btn primary" :disabled="busy||!ack">تأیید ورود <ArrowLeft :size="18"/></button></form>
    <div v-else-if="stage.status==='admission'" class="hint"><Eye :size="18"/> {{mission.you}} مشارکت قبلی محفوظ می‌ماند.</div>
    <p v-else-if="stage.status!=='voting'" class="hint">{{mission.you}}</p>
    <p v-if="stage.status==='voting'&&stage.membership?.status!=='active'" class="hint"><Eye :size="18"/> در این مرحله مشاهده‌گر هستید؛ مشارکت قبلی محفوظ است.</p>
    <details>
     <summary>شرایط ورود</summary>
     <p>استراحت {{fa(stage.rules.rest_hours)}} ساعت · مهلت ورود {{fa(stage.rules.gate_hours)}} ساعت · حداقل ورود {{fa(stage.rules.entry_min)}} تومان · سقف هزینه {{fa(stage.rules.option_budget)}} تومان</p>
    </details>
    </section>
    <div id="game-council" tabindex="-1" v-if="project.journey?.member_access&&stage.rules.decision&&['voting','awaiting_delivery','blocked'].includes(stage.status)"><CouncilPanel ref="ballot" :key="stage.id" :stage="stage" :member-id="memberId" :refresh-token="project.journey?.council?.phase||stage.status" compact @updated="chatRevision++;load()" @auth-error="e=>emit('auth-error',e)"/></div>
   </template>
   </div>
   <div v-if="chatStage" v-show="chatVisible" class="game-view-content game-social-chat"><StageChat :ballot="chatFocus&&stage?.id===chatStage.id?ballot:null" :key="'chat-'+chatStage.id" :stage="chatStage" embedded :focused="chatFocus" :active="chatVisible" :title="chatTitle" :refresh-token="(project.journey?.council?.phase||chatStage.status)+':'+chatRevision" @auth-error="e=>emit('auth-error',e)"/></div>
   </div>
   <div v-if="!finished||tab==='progress'" v-show="!started||tab==='progress'" class="game-view-content">
   <div v-if="finished" class="release-history-header"><button type="button" class="btn subtle" @click="tab='mission'"><ArrowRight :size="18"/> بازگشت به صفحه بازی</button><h2>سوابق و گزارش‌های مالی</h2></div>
   <StageDecisionHistory v-if="finished" :stages="project.stages"/>
   <Playtest v-if="project.journey?.member_access&&started" :key="project.id" :project="project.id"/>
   <ProductionReports v-if="sections.reports" id="production-report-section" :force-open="reportRequest" :key="'reports-'+project.id" :project="project" :auto-open="(!started||tab==='progress')&&sections.auto?.startsWith('reports:')?sections.auto:null" @auth-error="e=>emit('auth-error',e)"/>
   <ProjectClub v-if="!finished&&sections.club" :key="'club-'+project.id" :project="project" :auto-open="(!started||tab==='progress')&&sections.auto?.startsWith('club:')?sections.auto:null" @auth-error="e=>emit('auth-error',e)"/>
   <ProjectFinance :key="'finance-'+project.id" :project="project" @auth-error="e=>emit('auth-error',e)"/>
   <section v-if="!finished&&(!sections.reports||!sections.club)" class="jr-unlocks" aria-label="بخش‌هایی که بعداً باز می‌شوند"><span v-if="!sections.reports"><LockKeyhole :size="15"/> دفترچه ساخت بازی پس از انتشار اولین گزارش در دسترس است.</span><span v-if="!sections.club"><LockKeyhole :size="15"/> دستاوردهای این بازی پس از پایان اولین مرحله ساخت باز می‌شوند.</span></section>
   </div>
   <StageOptionPresentation v-if="presentation" :key="presentation.key" :stage="presentation.stage" :options="presentation.options" :game-title="presentation.gameTitle" @finish="closePresentation"/>
  </template>
 </div>
</template>

<style scoped>
.game-summary.has-journey-cover{--scene:none}
.journey-header-cover{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center;filter:brightness(.43);z-index:-1}
.journey-header-cover:focus-visible{filter:brightness(.6)}
.journey-game-description{padding:13px 16px}
.journey-game-description summary{display:flex;align-items:center;justify-content:space-between;list-style:none;cursor:pointer;color:#efd28b;font-weight:700}
.journey-game-description summary::-webkit-details-marker{display:none}
.journey-game-description p{white-space:pre-line;overflow-wrap:anywhere;margin:10px 0 0;line-height:1.85}
@media(min-width:951px){
 .has-game-tabs:not(.game-chat-focus)>.game-view-tabs{position:sticky;top:76px;z-index:22}
}
@media(max-width:950px){
 .has-game-tabs:not(.game-chat-focus){padding-bottom:62px}
 .has-game-tabs:not(.game-chat-focus)>.game-view-tabs{position:fixed;inset-inline:8px;bottom:calc(60px + max(8px,env(safe-area-inset-bottom)));z-index:39;box-shadow:0 4px 18px #0008}
 .has-game-tabs:not(.game-chat-focus) .solo-demo-fab{bottom:calc(133px + env(safe-area-inset-bottom))}
 .game-chat-focus>.game-view-tabs{order:2}
}
.journey-summary-toggle{position:absolute;top:8px;left:8px;z-index:2;display:grid;place-items:center;width:28px;height:28px;padding:0;border:0;background:transparent;color:#b9bec8;cursor:pointer}
.journey-summary-toggle:hover,.journey-summary-toggle:focus-visible{color:#f5e0ad}
.journey-summary-toggle:focus-visible{outline:1px solid currentColor;border-radius:4px}
.journey-game-description summary>svg{color:#b9bec8}
.entry-options,.entry-option-group,.entry-option-card{display:grid;gap:12px;min-width:0}
.entry-options h3,.entry-option-group h4,.entry-option-card h5,.entry-option-card p,.entry-vote-status{margin:0}
.entry-options h3{font-size:1rem}
.entry-option-group h4{font-size:.95rem;line-height:1.7;color:#f5e0ad}
.entry-vote-status{display:flex;align-items:center;gap:6px;font-size:.8rem;color:#c6bb9f}
.entry-vote-status svg{flex:none}
.entry-option-card{padding:12px;border:1px solid #ffffff1a;border-radius:12px;background:#ffffff05;overflow-wrap:anywhere}
.entry-option-card h5{font-size:1rem;line-height:1.55}
.entry-option-card p{font-size:.875rem;line-height:1.8;color:#c5c8d0}
.entry-option-meta{display:flex;flex-wrap:wrap;gap:6px;margin:0;padding:0;list-style:none}
.entry-option-meta li{display:flex;flex-wrap:wrap;gap:0 5px;padding:4px 8px;border-radius:6px;background:#ffffff0a;font-size:.75rem;color:#bfc3cc}
.entry-option-meta b{color:#ede5d3}
.entry-option-card :deep(.option-media){margin:0}
</style>
