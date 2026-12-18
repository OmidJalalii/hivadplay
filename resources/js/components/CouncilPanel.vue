<script setup>
import {formatDuration} from '../productionEstimate';
import {ref,computed,watch,watchPostEffect,onBeforeUnmount} from 'vue';
import {Vote,Clock3,LockKeyhole,ShieldCheck,Wallet,RefreshCw,CheckCircle2,Info,Trophy,Flag,Crown} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey} from '../market';
import AmountSlider from './AmountSlider.vue';
import CouncilTimeline from './CouncilTimeline.vue';
import OptionMedia from './OptionMedia.vue';
import QuestionBallot from './QuestionBallot.vue';
import {capitalUnavailable} from '../memberJourney';
import OptionSupport from './OptionSupport.vue';
import ContextHelp from './ContextHelp.vue';
import {decisionFeedbackRows,gameFeedback,gameFeedbackOnce} from '../gameFeedback';
const props=defineProps({stage:{type:Object,required:true},admin:Boolean,compact:Boolean,refreshToken:String});const emit=defineEmits(['updated','auth-error']);
const c=ref(null),error=ref(''),busy=ref(false),loaded=ref(false),clock=ref(Date.now()),choice=ref(null),amount=ref(100000),reason=ref('');let key=requestKey(),serial=0,timer;const pendingVote=ref(null),offset=ref(0);function setCouncil(value){const time=Date.parse(value?.server_now);offset.value=Number.isFinite(time)?time-Date.now():0;clock.value=Date.now()+offset.value;const previous=c.value;c.value=value;if(!props.admin&&value){if(previous)feedbackForChange(previous,value);else if(value.status==='completed'&&(value.result?.winner||value.result?.questions))revealResult(value);}}
const labels={discussion1:'معارفه و انتخاب اولیه',capital1:'نوبت اول افزایش اختیاری مشارکت',settle1:'در انتظار بررسی درخواست‌های نوبت اول',discussion2:'گفت‌وگو و بررسی مجدد',capital2:'نوبت دوم افزایش اختیاری مشارکت',settle2:'در انتظار بررسی درخواست‌های نوبت دوم',locked_discussion:'گفت‌وگو؛ افزایش مشارکت بسته است',final_vote:'رأی نهایی محرمانه',final_due:'در انتظار اعلام نتیجه رأی‌گیری',runoff:'دور دوم رأی‌گیری',runoff_due:'در انتظار نتیجه دور دوم',tie_break:'رأی‌ها برابرند؛ تصمیم نهایی با هیواد است',completed:'نتیجه تثبیت‌شده',blocked:'رأی‌گیری متوقف شده'};
const phase=computed(()=>c.value?.phase);const compactFlow=computed(()=>c.value?.flow_mode==='compact');const custom=computed(()=>!!c.value?.decision_steps?.length);const settlement=computed(()=>/^settle\d+$/.test(phase.value||''));const phaseTitle=computed(()=>c.value?.current_step?.title||(settlement.value?'در انتظار تسویهٔ مشارکت':null)||(custom.value&&phase.value==='discussion1'?'گفتگو':phase.value==='final_vote'&&c.value?.vote_public?'رأی نهایی شفاف':phase.value==='discussion1'&&Number(props.stage.position)!==3?'گفت‌وگو و انتخاب اولیه':labels[phase.value]));const active=computed(()=>!props.admin&&c.value?.own_stake>0&&!c.value?.paused&&c.value?.demo);
const canVote=computed(()=>active.value&&remain.value>0&&c.value?.can_vote_now!==false&&(c.value?.flow?.length||['discussion1','capital1','discussion2','capital2','locked_discussion','final_vote','runoff'].includes(phase.value)));
const capitalError=ref(''),capitalNotice=ref('');
const adminAction=ref(null),adminPhase=ref(null),consensusReason=ref(''),consensusChoices=ref({}),consensusOption=ref(null);
const approvedOptions=computed(()=>props.stage.options.filter(option=>option.approved));
const optionGroups=computed(()=>(c.value?.questions||[]).map(question=>({
 ...question,options:approvedOptions.value.filter(option=>Number(option.stage_question_id)===Number(question.id)),
})));
const consensusReady=computed(()=>Boolean(consensusReason.value.trim())&&(optionGroups.value.length
 ?optionGroups.value.every(question=>(consensusChoices.value[question.id]||[]).length===Number(question.winner_count))
 :Boolean(consensusOption.value)));
const reopenMinutes=ref(15);
async function reopenVote(){
 if(!c.value?.recovery?.can_reopen)return;
 await action('reopen',{minutes:Number(reopenMinutes.value)});
}
const voteWindow=computed(()=>['final_vote','runoff'].includes(phase.value));
function openAdminAction(kind){
 adminAction.value=kind;
 adminPhase.value=phase.value;
 consensusReason.value='';
 consensusOption.value=null;
 consensusChoices.value=Object.fromEntries(optionGroups.value.map(question=>[question.id,[]]));
}
async function submitAdminAction(){
 const body={phase:adminPhase.value};
 if(adminAction.value==='consensus'){
  if(!consensusReady.value)return;
  body.reason=consensusReason.value.trim();
  if(optionGroups.value.length)body.choices=consensusChoices.value;
  else body.option_id=consensusOption.value;
 }
 await action(adminAction.value,body);
 if(!error.value)adminAction.value=null;
}
watch(phase,()=>{if(adminPhase.value!==phase.value)adminAction.value=null;});
const round=computed(()=>c.value?.capital_round??(phase.value==='capital1'||compactFlow.value&&!custom.value&&phase.value==='discussion1'?1:phase.value==='capital2'?2:0));
const acceptedThisRound=computed(()=>round.value?(c.value?.own_requests||[]).filter(r=>r.round===round.value).reduce((n,r)=>n+Number(r.accepted??0),0):0);
const capitalRemaining=computed(()=>Math.max(0,c.value?.capital_available??0));
const canCapital=computed(()=>active.value&&remain.value>0&&round.value&&capitalRemaining.value>0);
const options=computed(()=>props.stage.options.filter(o=>o.approved&&(phase.value==='runoff'?c.value.runoff_options.includes(o.id):phase.value==='tie_break'?c.value.result?.tie_options?.includes(o.id):true)));
const deadline=computed(()=>{if(!c.value)return null;if(c.value.current_step)return c.value.current_step.end;const idx={discussion1:0,capital1:1,discussion2:2,capital2:3,locked_discussion:4,final_vote:5}[phase.value];return phase.value==='runoff'?c.value.runoff_ends_at:idx===undefined?null:c.value.windows[idx];});
const remain=computed(()=>Math.max(0,Math.floor((new Date(deadline.value||0).getTime()-clock.value)/1000)));
const remaining=computed(()=>fa(Math.floor(remain.value/3600))+' ساعت · '+fa(Math.floor(remain.value%3600/60))+' دقیقه · '+fa(remain.value%60)+' ثانیه');
const supportOpen=computed(()=>c.value?.show_support??c.value?.vote_public??['discussion1','capital1','discussion2','capital2','locked_discussion'].includes(phase.value));
const supportTotal=computed(()=>Object.values(c.value?.public_support||{}).reduce((s,v)=>s+Number(v||0),0));
const rankedOptions=computed(()=>{
 if(!supportOpen.value||!supportTotal.value)return options.value;
 const scores=c.value.public_support;
 return [...options.value].sort((a,b)=>Number(scores[b.id]||0)-Number(scores[a.id]||0));
});
const leadingOption=computed(()=>supportOpen.value&&supportTotal.value?rankedOptions.value[0]?.id:null);
function supportPercent(id){return supportTotal.value>0?Math.round(100*Number(c.value?.public_support?.[id]||0)/supportTotal.value):0;}
const publicPhases=['discussion1','capital1','discussion2','capital2','locked_discussion'];
function revealResult(next){
 const decisions=decisionFeedbackRows(props.stage,next.result,next.questions,next.own_vote,next.own_weight);
 if(!decisions.length)return;
 const won=decisions.some(decision=>decision.own_won);
 gameFeedbackOnce('result:'+props.stage.id+':'+(next.result.locked_at||next.result.winner),won?'win':'continue',
  won?'انتخاب شما برنده شد':'نتیجه سطح مشخص شد','',{decisions});
}
function feedbackForChange(old,next){
 if(next.paused)return;
 if((next.result?.winner||next.result?.questions)&&next.status==='completed'&&old.status!=='completed'){
  revealResult(next);return;
 }
 if(next.phase!==old.phase&&['final_vote','runoff'].includes(next.phase)){
  gameFeedback(next.vote_public?'stage':'secret',next.phase==='runoff'?'دور دوم رأی‌گیری':'لحظه تصمیم نهایی',next.vote_public?'انتخاب‌ها برای اعضای همین بازی قابل مشاهده‌اند.':'انتخاب شما محرمانه است؛ رأی دیگران نمایش داده نمی‌شود.');return;
 }
 const before=new Map((old.own_requests||[]).map(r=>[r.id,r]));
 const settled=(next.own_requests||[]).filter(r=>r.settled_at&&before.has(r.id)&&!before.get(r.id).settled_at);
 if(settled.length){
  const accepted=settled.reduce((n,r)=>n+Number(r.accepted||0),0);
  gameFeedback('settled','محاسبه مشارکت انجام شد',fa(accepted)+' تومان پذیرفته شد.',{weight:Number(next.own_weight||0),previousWeight:Number(old.own_weight||0)});return;
 }
 if((old.vote_public??publicPhases.includes(old.phase))&&(next.vote_public??publicPhases.includes(next.phase))&&old.own_vote&&old.own_vote===next.own_vote&&Number.isInteger(old.agreeing_peers)&&Number.isInteger(next.agreeing_peers)){
  const diff=next.agreeing_peers-old.agreeing_peers;
  if(diff)gameFeedback(diff>0?'peer_up':'peer_down',diff>0?'هم‌نظر تازه!':'ترکیب انتخاب‌ها تغییر کرد',fa(Math.abs(diff))+' نفر '+(diff>0?'به':'از')+' جمع هم‌نظران شما '+(diff>0?'اضافه شدند.':'کم شدند.'));
 }
}
async function load(){if(busy.value)return;const id=++serial;try{const r=await api('/stages/'+props.stage.id+'/council');if(id!==serial)return;setCouncil(r.council);loaded.value=true;if(!props.admin||!choice.value)choice.value=c.value?.own_vote||null;error.value='';}catch(e){if(id===serial){error.value=e.message;emit('auth-error',e);}}}
async function action(name,body={}){
 if(busy.value)return null;
 busy.value=true;serial++;error.value='';
 try{
  const path=(props.admin?'/admin':'')+'/stages/'+props.stage.id+'/council/'+name;
  const response=await api(path,'POST',c.value?.flow?.length&&['vote','capital'].includes(name)?{...body,phase:phase.value}:body);
  setCouncil(response.council);choice.value=c.value?.own_vote||null;emit('updated');
  return response;
 }catch(e){
  if(name==='capital')capitalError.value=e.message;
  else error.value=e.message;
  emit('auth-error',e);
  return null;
 }finally{busy.value=false;}
}
async function voteQuestion(body){if(!canVote.value||busy.value)return;await action('vote',body);if(!error.value){const q=c.value?.questions?.find(q=>q.id===body.question_id);if(q)gameFeedback('vote',body.option_ids.length?'رأی شما ثبت شد':'انتخاب شما لغو شد','تا پایان مهلت می‌توانید انتخابتان را تغییر دهید.');}}
async function selectOption(id){if(!canVote.value||busy.value||c.value?.own_vote===id)return;pendingVote.value=id;try{await action('vote',{option_id:id});if(c.value?.own_vote===id&&!error.value)gameFeedback('vote','رأی شما ثبت شد','تا پایان مهلت می‌توانید انتخابتان را تغییر دهید.');}finally{pendingVote.value=null;}}
async function capital(){
 if(!canCapital.value||busy.value)return;
 capitalError.value='';capitalNotice.value='';
 const previousWeight=Number(c.value?.own_weight||0),previousRank=c.value?.own_influence_rank;
 const receiptKey=key;
 const result=await action('capital',{amount:amount.value,request_key:key,confirm:true});
 if(!result){await load();return;}
 const receipt=result.capital_receipt;
 if(!receipt){capitalError.value='نتیجهٔ ثبت دریافت نشد. دوباره تلاش کنید.';return;}
 key=requestKey();amount.value=Math.min(100000,capitalRemaining.value);
 if(receipt.accepted===null){capitalNotice.value='درخواست قبلی شما هنوز در انتظار تسویه است.';return;}
 if(!(receipt.accepted>0)){capitalNotice.value='افزایش مشارکتی ثبت نشد.';return;}
 capitalNotice.value=fa(receipt.accepted)+' تومان به مشارکت شما اضافه شد.';
 gameFeedbackOnce('participation:'+props.stage.id+':'+receiptKey,'participation','مشارکت شما بیشتر شد',capitalNotice.value,{
  weight:Number(c.value?.own_weight||0),previousWeight,rank:c.value?.own_influence_rank,previousRank,seatCount:c.value?.seat_count,
 });
}
watch(()=>props.stage.id,()=>{capitalError.value=capitalNotice.value='';c.value=null;loaded.value=false;choice.value=null;error.value='';reason.value='';key=requestKey();load();},{immediate:true});
watch(()=>props.refreshToken,()=>load());
timer=setInterval(()=>{clock.value=Date.now()+offset.value;if(!busy.value&&Math.floor(clock.value/1000)%(props.compact?5:15)===0)load();},1000);onBeforeUnmount(()=>{clearInterval(timer);serial++;});
const panel=ref(null),optionsRequested=ref(false);
function focusOptions(){optionsRequested.value=true;}
watchPostEffect(()=>{
 if(!optionsRequested.value||(!loaded.value&&!error.value)||!panel.value)return;
 optionsRequested.value=false;
 const target=panel.value.querySelector('[data-vote-options]')??panel.value;
 if(!target.getClientRects().length)return;
 target.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});
 target.focus({preventScroll:true});
});
defineExpose({options,canVote:computed(()=>canVote.value&&!c.value?.questions?.length),busy,selectOption,remaining,error,own:computed(()=>c.value?.own_vote),focusOptions});
</script>
<template>
<section v-if="['awaiting_vote','voting','awaiting_delivery','completed','blocked'].includes(stage.status)&&stage.rules.decision" ref="panel" tabindex="-1" class="panel council-panel" :class="{'member-council':!admin}">
 <div class="panel-head"><div><div class="eyebrow"><Vote :size="18"/> {{compact?'انتخاب شما':'شورای تصمیم‌گیری'}}</div><h3>{{c?phaseTitle:'آماده آغاز شورا'}}</h3><p v-if="admin">وزن سرمایه ۶۵٪، وزن برابر ۳۰٪ و ۵٪ فقط رفع تساوی هیواد</p></div><button class="icon-btn" @click="load" aria-label="به‌روزرسانی"><RefreshCw :size="18"/></button></div>
 <div v-if="error" class="error-box" role="alert">{{error}}</div>
 <div v-if="!loaded" class="empty-state">در حال دریافت اطلاعات شورا...</div>
 <template v-else-if="!c"><button v-if="admin&&stage.status==='awaiting_vote'" class="btn primary" :disabled="busy" @click="action('start')">آغاز شورا</button><div v-else class="hint">شورا هنوز آغاز نشده است.</div></template>
 <template v-else>
  <div v-if="c.paused" class="hint"><LockKeyhole :size="18"/> پروژه متوقف است؛ ثبت رأی و عملیات مالی مجاز نیست.</div>
  <p class="hint" v-if="phase==='final_vote'&&c.own_vote&&canVote">رأی قبلی‌ات معتبر است و تا پایان مهلت می‌توانی آن را تغییر بدهی.</p>
  <p v-if="c.current_step?.description">{{c.current_step.description}}</p>
  <p v-if="c.current_step?.vote_open&&phase!=='final_vote'" class="hint">این نوبت پیش‌نظرسنجی است. رأی نهایی در نوبت پایانی جداگانه ثبت می‌شود.</p>
  <section v-if="admin&&c.recovery" class="form-stack">
   <h4>{{c.recovery.ballots.some(row=>row.voters<c.recovery.required)?'مهلت تمام شد و رأی کافی ثبت نشد':'شرایط اعلام نتیجه کامل نیست'}}</h4>
   <p>{{fa(c.recovery.eligible)}} نفر از {{fa(c.recovery.seats)}} عضو شورا واجد شرایط‌اند. حداقل {{fa(c.recovery.required)}} رأی در هر سؤال لازم است.</p>
   <p v-if="c.recovery.eligible<c.recovery.seats">اکنون {{fa(c.recovery.eligible)}} نفر از {{fa(c.recovery.seats)}} عضو شورا واجد شرایط‌اند. ابتدا دسترسی اعضا را بررسی کنید.</p>
   <ul v-if="c.recovery.ballots.length">
    <li v-for="row in c.recovery.ballots" :key="row.title">{{row.title}} · {{fa(row.voters)}} رأی از حداقل {{fa(c.recovery.required)}} رأی لازم</li>
   </ul>
   <form v-if="c.recovery.can_reopen" class="form-stack" @submit.prevent="reopenVote">
    <p>مهلت جدید بدهید تا اعضا رأی همین نوبت را ثبت یا تکمیل کنند. رأی‌های قبلی این نوبت حفظ می‌شوند.</p>
    <label>مهلت جدید رأی‌گیری (دقیقه)<input v-model.number="reopenMinutes" type="number" min="1" max="43200" required><small v-if="Number.isFinite(reopenMinutes)&&reopenMinutes>=0" class="muted">معادل {{formatDuration(reopenMinutes)}}</small></label>
    <button class="btn primary" :disabled="busy">بازگشایی رأی‌گیری</button>
   </form>
  </section>
  <CouncilTimeline :council="c" :now="clock" :can-vote="canVote" :admin="admin" :first-stage="Number(stage.position)===3" :choice-title="stage.options.find(o=>o.id===c.own_vote)?.title"/>
  <div v-if="!admin&&c.own_influence_rank" class="council-influence">
   <Trophy :size="17" aria-hidden="true"/>
   <span>رتبهٔ اثرگذاری در شورا <strong>{{fa(c.own_influence_rank)}} از {{fa(c.seat_count)}}</strong></span>
   <small>وزن رأی {{fa(Math.round(c.own_weight*100)/100)}} از ۱۰۰</small>
  </div>
  <details v-if="!admin&&round&&active||capitalError||capitalNotice" class="council-capital capital-quick" open>
   <summary><Wallet :size="18"/><span>افزایش مشارکت</span></summary>
   <div class="capital-metrics">
    <div v-if="c.capital_own_share!=null"><small>درصد مشارکت شما</small><b>{{fa(c.capital_own_share)}}٪</b></div>
    <div><small>وزن رأی شما</small><b>{{fa(Math.round(c.own_weight*100)/100)}}</b></div>
    <div v-if="acceptedThisRound"><small>افزایش ثبت‌شده در این نوبت</small><b>{{fa(acceptedThisRound)}} تومان</b></div>
    <div v-if="round"><small>مبلغ قابل ثبت</small><b>{{fa(capitalRemaining)}} تومان</b></div>
   </div>
   <form v-if="canCapital" class="form-stack" @submit.prevent="capital">
    <AmountSlider v-model="amount" label="مبلغ افزایش" :min="Math.min(100000,capitalRemaining)" :max="capitalRemaining" :step="100000" :disabled="busy" @change="key=requestKey()"/>
    <button class="btn primary" :disabled="busy||amount<1||amount>capitalRemaining">{{busy?'در حال ثبت…':'ثبت '+fa(amount)+' تومان افزایش مشارکت'}}</button>
   </form>
   <p v-else-if="round" class="hint">{{capitalUnavailable[c.capital_block_reason]||'مهلت افزایش مشارکت پایان یافته است.'}}
    <a v-if="c.capital_block_reason==='wallet'" class="text-btn" href="#/wallet">مشاهدهٔ کیف پول</a>
   </p>
   <p v-if="capitalError" class="error-box" role="alert">{{capitalError}}</p>
   <p v-if="capitalNotice" class="academy-success" role="status">{{capitalNotice}}</p>
  </details>
  <div v-if="admin&&!c.paused&&(settlement||['final_due','runoff_due'].includes(phase))" class="council-actions"><button v-if="settlement" class="btn primary" :disabled="busy" @click="action('settle')">بررسی همه درخواست‌های افزایش مبلغ</button><button v-if="['final_due','runoff_due'].includes(phase)" class="btn primary" :disabled="busy" @click="action('finalize')">محاسبه و ثبت نتیجه نهایی</button></div>
  <div v-if="admin&&(c.can_advance||c.can_record_consensus)" class="council-actions">
   <button v-if="c.can_advance" type="button" class="btn subtle" :disabled="busy" @click="openAdminAction('advance')">{{voteWindow?'پایان زودتر رأی‌گیری':'پایان نوبت و ادامه'}}</button>
   <button v-if="c.can_record_consensus" type="button" class="btn subtle" :disabled="busy" @click="openAdminAction('consensus')">ثبت نتیجهٔ توافق</button>
  </div>
  <form v-if="adminAction==='advance'&&c.can_advance" class="form-stack" @submit.prevent="submitAdminAction">
   <p>{{voteWindow?'با تأیید، فرصت رأی دادن همین حالا تمام می‌شود. سامانه نتیجه را با رأی‌های ثبت‌شده محاسبه می‌کند و اگر رأی کافی نباشد، قواعد انتخاب پیش‌فرض را اعمال می‌کند.':'با تأیید، فرصت این نوبت پایان می‌یابد.'}}</p>
   <div class="council-actions"><button type="button" class="btn subtle" @click="adminAction=null">انصراف</button><button class="btn primary" :disabled="busy">تأیید پایان نوبت</button></div>
  </form>
  <form v-if="adminAction==='consensus'&&c.can_record_consensus" class="form-stack" @submit.prevent="submitAdminAction">
   <p>گزینه‌هایی را که اعضا بر سرشان توافق کرده‌اند ثبت کنید. با تأیید، تصمیم این سطح قطعی می‌شود.</p>
   <fieldset v-for="question in optionGroups" :key="question.id">
    <legend>{{question.title}} · {{fa(question.winner_count)}} برنده</legend>
    <label v-for="option in question.options" :key="option.id" class="toggle-row">
     <input v-model="consensusChoices[question.id]" type="checkbox" :value="option.id"
      :disabled="!consensusChoices[question.id].includes(option.id)&&consensusChoices[question.id].length>=question.winner_count">
     {{option.title}}
    </label>
   </fieldset>
   <label v-if="!optionGroups.length">گزینهٔ مورد توافق<select v-model="consensusOption" required><option :value="null" disabled>انتخاب کنید</option><option v-for="option in approvedOptions" :key="option.id" :value="option.id">{{option.title}}</option></select></label>
   <label>دلیل ثبت توافق<textarea v-model="consensusReason" rows="2" maxlength="3000" required></textarea></label>
   <div class="council-actions"><button type="button" class="btn subtle" @click="adminAction=null">انصراف</button><button class="btn primary" :disabled="busy||!consensusReady">تأیید و ثبت نتیجه</button></div>
  </form>
  <div v-if="c.result?.method==='consensus'" class="academy-success">نتیجه با توافق شورا ثبت شد. {{c.result.consensus_reason}}</div>
  <p v-if="!admin&&!c.own_stake" class="hint"><Info :size="17"/> در این شورا فقط می‌توانید وضعیت را ببینید. مبلغ مشارکت قبلی شما باقی می‌ماند.</p>
  <section v-if="!admin&&!c.vote_public&&['final_vote','runoff'].includes(phase)" class="secret-vote-banner" :key="phase"><span class="secret-vote-icon"><LockKeyhole :size="32"/></span><div><h3>{{phase==='runoff'?'دور دوم؛ رأی محرمانه':'لحظه تصمیم نهایی'}}</h3><p>تا پایان رأی‌گیری نهایی، انتخاب دیگران مخفی است.</p></div></section><div v-else-if="admin&&!c.vote_public&&['final_vote','runoff'].includes(phase)" class="hint"><LockKeyhole :size="17"/> تا پایان رأی‌گیری نهایی، میزان رأی گزینه‌ها نمایش داده نمی‌شود.</div>
  <small v-if="c.support_from_previous">حمایت‌ها مربوط به آخرین نوبت رأی‌گیری شفاف‌اند.</small>
  <QuestionBallot v-if="c.questions?.length" :stage="stage" :council="c" :can-vote="canVote" :admin="admin" :busy="busy" @vote="voteQuestion" @tie="body=>action('tie',body)"/>
  <template v-else>
  <p v-if="c.result?.fallback_reason" class="hint">{{c.result.fallback_reason==='leading_votes'?'رأی کافی ثبت نشد. نتیجه با رأی‌های همین نوبت تعیین شد.':'رأی کافی ثبت نشد و گزینه بر اساس ترتیب ثبت گزینه‌های تأییدشده انتخاب شد.'}}</p>
  <p v-else-if="active&&admin" class="hint">اگر رأی کافی ثبت نشود، رأی‌های این نوبت تعیین‌کننده‌اند. اگر از آن‌ها برنده مشخص نشود، ترتیب ثبت گزینه‌های تأییدشده ملاک است.</p>
  <div v-else-if="active&&!admin" class="question-rules"><ContextHelp :tip-key="'vote-fallback-'+stage.id" title="اگر رأی کافی ثبت نشود چه می‌شود؟" anchored>اگر رأی کافی ثبت نشود، رأی‌های این نوبت تعیین‌کننده‌اند. اگر از آن‌ها برنده مشخص نشود، ترتیب ثبت گزینه‌های تأییدشده ملاک است.</ContextHelp></div>
  <div v-if="!admin&&canVote" class="council-choice-heading"><div><h3>{{c.own_vote?'انتخاب شما':'گزینه دلخواهتان را انتخاب کنید'}}</h3></div><ContextHelp tip-key="council-weight-summary" title="قواعد رأی و اثرگذاری"><span>گزینه‌ها را بررسی کنید و رأی خود را ثبت کنید. تا پایان مهلت امکان تغییر انتخاب دارید.</span><span>وزن رأی شما: {{fa(Math.round(c.own_weight*100)/100)}} از ۱۰۰ امتیاز.</span><span>۶۵ امتیاز بر اساس مشارکت و ۳۰ امتیاز به‌طور برابر تقسیم می‌شود. ۵ امتیاز هیواد فقط برای رفع تساوی است. نسبت مشارکت، وزن رأی و حمایت فعلی متفاوت‌اند و هیچ‌کدام سود قطعی را تعیین نمی‌کنند.</span></ContextHelp></div>
  <details class="hp-tools option-compare" v-if="options.length>1">
   <summary>مقایسه گزینه‌ها <small>جزئیات</small></summary>
   <div class="hp-side">
    <article v-for="o in options" :key="o.id">
     <h3>{{o.title}}</h3>
     <img data-image-zoom tabindex="0" role="button" v-if="o.image_url" :src="o.image_url" :alt="o.title" loading="lazy">
     <OptionMedia :option="o" :stage-id="stage.id"/>
     <a v-if="o.video_url?.startsWith('https://')" :href="o.video_url" target="_blank" rel="noopener noreferrer">تماشای ویدئو ↗</a>
     <p>{{o.description}}</p>
     <dl><dt>هزینهٔ اجرا</dt><dd>{{o.cost==null?'—':fa(o.cost)+' تومان'}}</dd>
      <dt>زمان تخمینی</dt><dd>{{o.estimate_minutes?formatDuration(o.estimate_minutes):'—'}}</dd>
      <dt>پیچیدگی</dt><dd>{{({low:'کم',medium:'متوسط',high:'زیاد'})[o.difficulty]||'—'}}</dd>
      <dt>مزیت</dt><dd>{{o.advantages||'—'}}</dd><dt>محدودیت</dt><dd>{{o.drawbacks||'—'}}</dd>
     </dl>
    </article>
   </div>
  </details>
  <div v-if="canVote||admin||compact&&stage.status==='voting'" class="council-options" data-vote-options tabindex="-1" role="group" aria-label="گزینه‌های رأی">
   <article v-for="o in rankedOptions" :key="o.id" class="council-option"
    :class="{chosen:admin&&choice===o.id,'council-leading-option':leadingOption===o.id}"
    :data-personal-choice="!admin&&c.own_vote===o.id">
    <div v-if="(!admin&&c.own_vote===o.id)||leadingOption===o.id" class="council-option-marks">
     <span v-if="!admin&&c.own_vote===o.id" class="council-personal-mark"><CheckCircle2 :size="15" aria-hidden="true"/> انتخاب شما</span>
     <span v-if="leadingOption===o.id" class="council-leader-mark" aria-label="رتبهٔ اول"><Crown :size="20" aria-hidden="true"/></span>
    </div>
    <details class="council-option-details"><summary>{{o.title}}</summary><img data-image-zoom tabindex="0" role="button" v-if="o.image_url" :src="o.image_url" :alt="o.title" loading="lazy"><OptionMedia :option="o" :stage-id="stage.id"/><p class="justify">{{o.description}}</p><small>هزینه برآوردی: {{fa(o.cost)}} تومان</small><small v-if="o.estimate_minutes">زمان اجرا {{formatDuration(o.estimate_minutes)}}</small><a v-if="o.video_url" :href="o.video_url" target="_blank" rel="noopener noreferrer" class="text-btn">ویدئوی گزینه</a><details v-if="admin&&c.public_support[o.id]!==undefined"><summary>حمایت تقریبی اعضا</summary><small>{{fa(c.public_support[o.id])}} امتیاز</small></details></details><OptionSupport v-if="supportOpen" :title="o.title" :percent="supportPercent(o.id)" show-voters :voters="c.public_voters?.[o.id]"/><button v-if="canVote" type="button" class="vote-select" :class="{selected:c.own_vote===o.id}" :aria-pressed="c.own_vote===o.id" :disabled="busy||c.own_vote===o.id" @click="selectOption(o.id)"><component :is="c.own_vote===o.id?CheckCircle2:Vote" :size="17"/>{{pendingVote===o.id?'در حال ثبت…':c.own_vote===o.id?'انتخاب شما':'انتخاب این گزینه'}}</button><label v-else-if="admin&&phase==='tie_break'" class="answer-row"><input type="radio" v-model="choice" :value="o.id" name="council-choice"> انتخاب این گزینه</label>
   </article>
  </div>
  <p v-if="!admin&&c.own_vote" class="vote-saved" role="status"><CheckCircle2 :size="17"/> انتخاب شما ثبت شده است.</p>
  </template>
  <div v-if="!c.questions?.length&&!admin&&supportOpen" class="vote-support-note"><ContextHelp tip-key="vote-support" title="درصد حمایت چیست؟" anchored>درصد حمایت گزینه‌ها موقتی است. درصدها سهم تقریبی از حمایت‌های ثبت‌شده هستند، نه احتمال قطعی برنده شدن.</ContextHelp></div>
  <div v-if="!admin&&c.own_stake&&!canVote" class="council-read-weight"><small>وزن رأی شما: {{fa(Math.round(c.own_weight*100)/100)}} از ۱۰۰</small><ContextHelp tip-key="council-weight-read" title="قواعد رأی">۶۵ امتیاز بر اساس مشارکت و ۳۰ امتیاز به‌طور برابر؛ ۵ امتیاز هیواد فقط برای رفع تساوی.</ContextHelp></div>

  <details v-if="admin" open><summary>قواعد رأی و میزان تأثیر شما</summary><p>۶۵ امتیاز بر اساس مبلغ مشارکت و ۳۰ امتیاز به‌طور برابر بین اعضای شورا تقسیم می‌شود. ۵ امتیاز هیواد فقط در صورت تساوی استفاده می‌شود.</p>
  
  <div class="academy-metrics"><div><small>اعضای واجد شرایط در آغاز شورا</small><strong>{{fa(c.seat_count)}}</strong></div><div v-if="!admin"><small>مشارکت شما</small><strong>{{fa(c.own_stake)}} تومان</strong></div><div v-if="!admin"><small>وزن رأی شما از ۱۰۰ امتیاز</small><strong>{{fa(Math.round(c.own_weight*100)/100)}}</strong></div></div>
  </details>
 
  <details v-if="c.own_requests.length"><summary>سوابق افزایش مشارکت من</summary><div v-for="(r,i) in c.own_requests" :key="r.id||i" class="hint">نوبت {{fa(r.round)}} · درخواست {{fa(r.amount)}} تومان · {{r.accepted===null?'رزرو شده':'پذیرفته شده '+fa(r.accepted)+' تومان'}}</div></details>
  <div v-if="admin&&!c.paused&&phase==='tie_break'&&!c.questions?.length" class="council-actions"><form class="form-stack" @submit.prevent="action('tie',{option_id:choice,reason})"><label>علت انتخاب در رفع تساوی<textarea v-model="reason" rows="3" required></textarea></label><button class="btn primary" :disabled="busy||!choice||!reason.trim()">ثبت رفع تساوی</button></form></div>
  <section v-if="!admin&&c.result?.winner" class="council-outcome" :data-outcome="!c.own_vote?'neutral':c.own_vote===c.result.winner?'win':'continue'"><div class="outcome-emblem"><component :is="c.own_vote===c.result.winner?Trophy:Flag" :size="38"/></div><h2>{{!c.own_vote?'نتیجه این مرحله مشخص شد':c.own_vote===c.result.winner?'تبریک! انتخابت برنده شد!':'این بار انتخاب دیگری برنده شد'}}</h2><p>{{c.own_vote===c.result.winner?'تصمیم تو در مسیر ساخت بازی اثر گذاشت.':'مسیر ساخت ادامه دارد و فرصت‌های بعدی پیش رو هستند.'}}</p><b>گزینه برنده: {{stage.options.find(o=>o.id===c.result.winner)?.title}}</b><small>این نتیجه مربوط به انتخاب گزینه است، نه سود یا زیان مالی.</small></section>
  <div v-if="admin&&c.result?.winner" class="academy-success"><CheckCircle2 :size="23"/> گزینه برنده: {{stage.options.find(o=>o.id===c.result.winner)?.title}} · {{c.result.method==='consensus'?'توافق شورا':c.result.hivad_tie_break?'رفع تساوی هیواد':'نتیجه رأی اعضا'}}. تیم باید گزارش اجرای تصمیم را ثبت کند.</div>
  <details v-if="c.result?.scores" class="council-result" :open="admin?true:undefined"><summary>جزئیات نتیجه ثبت‌شده</summary><div v-for="(r,oid) in c.result.scores" :key="oid" class="activity-row"><b>{{stage.options.find(o=>o.id===Number(oid))?.title}}</b><strong>{{fa(Math.round(r.score*100)/100)}} امتیاز از ۹۵</strong></div><p v-if="c.result.tie_reason" class="justify">دلیل رفع تساوی: {{c.result.tie_reason}}</p></details>
  <div v-if="phase==='blocked'&&!c.recovery" class="hint">مهلت این نوبت تمام شده است. اگر مدیر رأی‌گیری را باز کند، اعضای واجد شرایط می‌توانند رأی بدهند.</div>
 </template>
</section>
</template>
