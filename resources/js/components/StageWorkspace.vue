<script setup>
import StageChat from './StageChat.vue';
import {formatDuration} from "../productionEstimate";
import MoneyInput from "./MoneyInput.vue";
import {productionEstimate} from '../productionEstimate';
import {ref,computed,onMounted,onBeforeUnmount,nextTick,watch} from 'vue';
import {Layers3,Clock3,LockKeyhole,CheckCircle2,Users,Plus,Pencil,ShieldCheck,ArrowLeft,RefreshCw,Gamepad2,Eye,Wallet,Trash2} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey} from '../market';
import CouncilPanel from './CouncilPanel.vue';
import OptionMedia from './OptionMedia.vue';
import WorkshopStepButton from './WorkshopStepButton.vue';
import QuestionEditor from './QuestionEditor.vue';
const props=defineProps({admin:{type:Boolean,default:false},production:Boolean,projectScope:Number,levelPage:Boolean,levelPosition:Number,levelSection:String,planLockReason:String}),emit=defineEmits(['auth-error','edit-plan','open-level']);
const projects=ref([]),projectId=ref(null),stageId=ref(null),busy=ref(false),error=ref(''),notice=ref(''),editing=ref(false),form=ref({}),ack=ref(false),report=ref(''),clock=ref(Date.now()),loaded=ref(false);
const confirmRemoval=ref(null), optionEditor=ref(null), optionDialog=ref(null), contentWarning=ref(null);
let pendingOptionEdit=null;
const confirmedContentStage=ref(null);
const beforeAdmission=computed(()=>['draft','scheduled','preparation'].includes(stage.value?.status));
const ballotStarted=computed(()=>!beforeAdmission.value&&!['admission','awaiting_vote'].includes(stage.value?.status));
const confirmedContentEdit=computed(()=>confirmedContentStage.value===stage.value?.id);
const canEditOptions=computed(()=>stage.value?.rules?.decision&&(props.admin
 ? beforeAdmission.value||confirmedContentEdit.value
 : props.production&&!project.value?.paused&&beforeAdmission.value));
const canEditOption=option=>canEditOptions.value&&(props.admin||!option.approved);
let timer,key=requestKey();let initialSelection=true;
const project=computed(()=>projects.value.find(p=>p.id===projectId.value));
const stage=computed(()=>project.value?.stages.find(s=>s.id===stageId.value));
const levelRows=computed(()=>{const p=project.value;if(!p)return [];const actual=new Map(p.stages.map(s=>[Number(s.position),s]));const positions=new Set([...(p.roadmap||[]).map((_,i)=>i+3),...actual.keys()]);return [...positions].sort((a,b)=>a-b).map(position=>{const current=actual.get(position),plan=p.roadmap?.[position-3];return {position,title:current?.title||plan?.title,status:current?.status,hours:plan?(plan.hours??Number(plan.days)*24):null,options:current?.options?.length,stage:current};});});
const currentLevel=computed(()=>levelRows.value.find(row=>['preparation','admission','awaiting_vote','voting','awaiting_delivery','blocked'].includes(row.status)));
const nextLevel=computed(()=>levelRows.value.find(row=>row.position>Number(stage.value?.position)&&row.status!=='completed'));
const completedLevels=computed(()=>levelRows.value.filter(row=>row.status==='completed').length);
const executionPage=computed(()=>props.admin&&props.levelPage&&props.levelSection==='execution');
const executionGuide={
 draft:['هنوز شروع نشده','از مسیر ساخت بازی، شرایط شروع را بررسی کنید.'],
 scheduled:['در صف اجرا','این سطح بعد از اتمام سطح قبلی وارد آماده‌سازی می‌شود.'],
 preparation:['آماده‌سازی سطح','با پایان آماده‌سازی، ورود اعضا در صورت آماده بودن سطح باز می‌شود.'],
 admission:['ورود اعضا باز است','با پایان مهلت یا تکمیل شرایط ورود، سطح خودکار ادامه پیدا می‌کند.'],
 awaiting_vote:['در حال شروع شورا','پس از بررسی گزینه‌ها و اعضا، نوبت اول آغاز می‌شود.'],
 voting:['شورا در جریان است','نوبت جاری و زمان باقی‌مانده را در شورای تصمیم‌گیری ببینید.'],
 awaiting_delivery:['منتظر گزارش تیم','گزارش خروجی را ثبت کنید تا سطح بعدی وارد آماده‌سازی شود.'],
 blocked:['نیاز به اقدام مدیر','دلیل توقف و راه ادامه را در همین صفحه ببینید.'],
 completed:['سطح تکمیل شد','نتیجه و گزارش این سطح در همین صفحه در دسترس است.'],
};
watch(()=>stage.value?.status,(status,previous)=>{
 if(!executionPage.value||!previous||previous==='completed'||status!=='completed'||!nextLevel.value)return;
 emit('open-level',nextLevel.value.position);
});
const addLevelBlocked=computed(()=>props.planLockReason||(project.value?.stages?.some(stage=>stage.status!=='draft')?'مراحل اجرایی ایجاد شده‌اند؛ تغییر ساختار نیازمند گردش کار جداگانه است.':'')||((project.value?.roadmap||[]).length>=30?'حداکثر ۳۰ سطح قابل تعریف است.':''));
const labels={draft:'پیش‌نویس',scheduled:'در آینده',preparation:'استراحت و تدوین گزینه‌ها',admission:'دروازه ورود',awaiting_vote:'در انتظار شروع شورا',awaiting_delivery:'در انتظار گزارش تولید',blocked:'متوقف · نیاز به بررسی',completed:'تکمیل‌شده',voting:'شورای تصمیم‌گیری'};
const defaults=()=>({title:'',description:'',image_url:'',video_url:'',cost:0,approved:false});
function pick(p){projectId.value=p.id;stageId.value=p.stages.find(s=>s.position===props.levelPosition)?.id||p.stages.find(s=>!['scheduled','completed'].includes(s.status))?.id||p.stages[0]?.id||null;editing.value=false;confirmRemoval.value=null;ack.value=false;report.value='';key=requestKey();}
function select(s){stageId.value=s.id;editing.value=false;confirmRemoval.value=null;ack.value=false;report.value='';key=requestKey();}
async function load(){try{const r=await api((props.admin?'/admin/stages':props.production?'/production/stages':'/stages')+(props.projectScope?'?project_id='+props.projectScope:''));projects.value=props.projectScope?r.projects.filter(p=>p.id===props.projectScope):r.projects;loaded.value=true;if(props.admin&&props.projectScope){const p=projects.value.find(p=>p.id===props.projectScope);if(!p){error.value='پروژه در دسترس نیست.';return;}projectId.value=p.id;stageId.value=props.levelPage?p.stages.find(s=>Number(s.position)===props.levelPosition)?.id||null:null;return;}if(initialSelection&&props.admin){initialSelection=false;const q=new URLSearchParams(location.hash.split('?')[1]||'');const pid=q.get('project'),sid=q.get('stage');if(pid&&(!props.projectScope||String(props.projectScope)===pid)){const p=projects.value.find(x=>String(x.id)===pid);if(!p){error.value='پروژه در دسترس نیست.';return;}pick(p);if(sid){const s=p.stages.find(x=>String(x.id)===sid);if(!s){stageId.value=null;error.value='مرحله در این پروژه یافت نشد.';return;}select(s);}return;}}if(!project.value&&projects.value.length)pick(projects.value[0]);else if(project.value&&!stage.value)pick(project.value);}catch(e){error.value=e.message;emit('auth-error',e);}}
async function perform(fn,msg){if(busy.value)return;busy.value=true;error.value='';notice.value='';try{await fn();notice.value=msg;editing.value=false;ack.value=false;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
const earlyAction=ref(null),workshopRevision=ref(0);
watch(stageId,()=>{earlyAction.value=null;});
const reopenAdmissionMinutes=ref(30);
function reopenAdmission(){
 return perform(()=>api('/admin/stages/'+stageId.value+'/reopen-admission','POST',{minutes:reopenAdmissionMinutes.value}),'ورود اعضا دوباره باز شد. ورودهای قبلی حفظ شدند.');
}
function action(name,early=false){
 const path='/admin/stages/'+stage.value.id+'/'+name;
 earlyAction.value=null;
 return perform(()=>api(path,'POST',name==='deliver'?{report:report.value}:{early,...(name==='close'&&early?{confirm_current_members:true}:{})}),'وضعیت مرحله ذخیره شد.');
}
const councilDuration=computed(()=>{
 const rules=stage.value?.rules;
 if(!rules)return '—';
 const minutes=rules.decision_steps?.reduce((total,step)=>total+Number(step.minutes??step.hours*60),0)??rules.council_hours*60;
 return productionEstimate({min_minutes:minutes,max_minutes:minutes});
});
const started=computed(()=>project.value?.stages.some(stage=>stage.status!=='draft'));
const workshopDraftStart=computed(()=>props.admin&&props.levelPage&&project.value?.workshop&&!started.value
 &&stage.value?.status==='draft'&&stage.value.id===levelRows.value[0]?.stage?.id);

function prepareDrafts(){
 return perform(()=>api('/admin/stages/projects/'+projectId.value+'/drafts','POST',{}),'سؤال‌ها و گزینه‌های این سطح آمادهٔ ثبت هستند.');
}
function init(){return perform(()=>api('/admin/stages/projects/'+projectId.value+'/initialize','POST',{}),'مراحل مطابق نقشه راه ایجاد شدند.');}
const editingQuestion=ref(null);
function closeOptionEditor(){
 editing.value=false;
 confirmRemoval.value=null;
}
function requestContentEdit(option=null,questionId=null){
 pendingOptionEdit=option?{option,questionId}:null;
 if(!contentWarning.value?.open)contentWarning.value?.showModal();
}
function confirmContentEdit(){
 const pending=pendingOptionEdit;
 pendingOptionEdit=null;
 confirmedContentStage.value=stage.value.id;
 contentWarning.value.close();
 if(pending)edit(pending.option,pending.questionId);
}
async function edit(o=null,questionId=null){
 if(props.admin&&!beforeAdmission.value&&!confirmedContentEdit.value){
  requestContentEdit(o,questionId);
  return;
 }
 editingQuestion.value=questionId;
 form.value=o?{...o}:{...defaults(),stage_question_id:questionId};
 editing.value=true;
 await nextTick();
 optionDialog.value?.showModal();
 optionEditor.value?.querySelector('input:not(:disabled)')?.focus();
}
async function save(){
 if(!canEditOptions.value)return;
 const s=stage.value,v=form.value;
 let savedOptionId;
 const endpoint=(props.production?'/production':'/admin')+'/stages/'+s.id+'/options'+(v.id?'/'+v.id:'');
 await perform(async()=>{
  const result=await api(endpoint,v.id?'PUT':'POST',{
   stage_question_id:v.stage_question_id||null,title:v.title,advantages:v.advantages,drawbacks:v.drawbacks,difficulty:v.difficulty||null,
   estimate_minutes:v.estimate_minutes||null,description:v.description,image_url:v.image_url||null,
   video_url:v.video_url||null,cost:Number(v.cost),approved:props.production?false:v.approved,confirm_live_edit:confirmedContentEdit.value,
  });
  savedOptionId=result.option.id;
 },'گزینه ذخیره شد. می‌توانید رسانهٔ آن را اضافه کنید.');
 if(!error.value&&savedOptionId){
  await nextTick();
  document.getElementById('stage-option-'+savedOptionId)?.scrollIntoView({block:'nearest'});
 }
}
function removeOption(option){
 if(!canEditOption(option))return;
 const id=stage.value.id;
 return perform(async()=>{
  await api('/stages/'+id+'/options/'+option.id,'DELETE');
  confirmRemoval.value=null;
 },'گزینه حذف شد.');
}

function join(){return perform(()=>api('/stages/'+stageId.value+'/join','POST',{amount:stage.value.quote.required,request_key:key,confirm:ack.value}),'ورود شما به مرحله ثبت شد.');}
function remaining(v){const n=Math.max(0,Math.floor((new Date(v).getTime()-clock.value)/1000));return fa(Math.floor(n/3600))+' ساعت · '+fa(Math.floor(n%3600/60))+' دقیقه · '+fa(n%60)+' ثانیه';}
const restDone=computed(()=>stage.value?.rest_until&&new Date(stage.value.rest_until).getTime()<=clock.value);
const gateDone=computed(()=>stage.value?.gate_close_at&&new Date(stage.value.gate_close_at).getTime()<=clock.value);
let nextStatusCheck=0;
async function refreshTimedStage(){
 clock.value=Date.now();
 if(busy.value||editing.value||(props.levelPage&&props.levelSection!=='execution'))return;
 if(project.value?.paused||clock.value<nextStatusCheck)return;
 if(props.admin&&props.projectScope&&!props.levelPage&&currentLevel.value){
  nextStatusCheck=clock.value+5000;
  await load();
  return;
 }
 const previous=stage.value;
 if(!previous||previous.status==='completed'||previous.status==='draft')return;
 if(!executionPage.value&&!(previous.status==='preparation'&&restDone.value)&&!(previous.status==='admission'&&gateDone.value)&&previous.status!=='awaiting_vote'&&!(previous.status==='blocked'&&previous.can_reopen_admission))return;
 nextStatusCheck=clock.value+5000;
 await load();
 if(stage.value?.id===previous.id&&stage.value.status!==previous.status){
  notice.value='وضعیت سطح به‌روز شد · '+(labels[stage.value.status]||stage.value.status);
 }
}
onMounted(()=>{load();timer=setInterval(refreshTimedStage,1000);});onBeforeUnmount(()=>clearInterval(timer));
</script>
<template>
 <section v-if="!projectScope" class="academy-banner"><div><div class="eyebrow"><Layers3 :size="18"/> HIVAD PLAY / PROJECT JOURNEY</div><h2>{{admin?'مدیریت مسیر':'مسیر خلق'}} <span>بازی‌ها</span></h2><p class="justify">{{admin?'گزینه‌ها را در زمان آماده‌سازی تدوین و تأیید کنید؛ نقشه راه و قواعد اعلام‌شده قفل می‌مانند.':'به‌صورت مرحله‌ای در خلق بازی خود مشارکت کنید؛ حتی اگر مشاهده‌گر شوید، حقوق اقتصادی پیشین باقی می‌ماند.'}}</p></div><div class="hp-prize" data-prize="target" aria-hidden="true"></div></section>
 <div v-if="error" class="error-box" role="alert">{{error}}</div><div v-if="notice" class="academy-success"><CheckCircle2 :size="18"/>{{notice}}</div>
 <section v-if="!projectScope" class="panel"><div class="panel-head"><div><h3>انتخاب پروژه</h3><p>هر بازی مسیر اختصاصی دارد.</p></div><button class="icon-btn" @click="load" aria-label="به‌روزرسانی"><RefreshCw :size="19"/></button></div><div class="stage-projects"><button v-for="p in projects" :key="p.id" class="btn subtle" :class="{'stage-selected':p.id===projectId}" @click="pick(p)"><Gamepad2 :size="18"/>{{p.title}}</button></div><div v-if="!projects.length" class="empty-state">{{loaded?'هنوز پروژه‌ای در دسترس نیست.':'در حال دریافت پروژه‌ها...'}}</div></section>
 <p v-if="projectScope&&!project&&!error" class="panel empty-state" role="status">{{loaded?'مراحل این بازی در دسترس نیست.':'در حال دریافت مراحل…'}}</p>
 <template v-if="project"><section v-if="admin&&projectScope&&!levelPage" class="panel admin-level-list"><div class="panel-head"><div><h3>سطوح بازی</h3><p>{{fa(completedLevels)}} از {{fa(levelRows.length)}} سطح تکمیل شده</p></div><div class="admin-level-header-actions"><button type="button" class="btn primary" :disabled="!!addLevelBlocked||busy" @click="emit('open-level','new')"><Plus :size="18"/> افزودن سطح</button><button type="button" class="icon-btn" @click="load" aria-label="به‌روزرسانی سطوح"><RefreshCw :size="19"/></button></div></div><p v-if="addLevelBlocked" class="admin-level-lock-note"><LockKeyhole :size="17"/> {{addLevelBlocked}}</p><button v-if="currentLevel" type="button" class="btn primary" @click="emit('open-level',currentLevel.position)">ادامهٔ اجرا · {{currentLevel.title}} <ArrowLeft :size="17"/></button><div class="admin-level-rows"><button v-for="row in levelRows" :key="row.position" type="button" class="admin-level-row" @click="emit('open-level',row.position)"><span class="stage-number">{{fa(row.position)}}</span><span class="admin-level-name"><b>{{row.title}}</b><small>{{labels[row.status]||'تعریف اولیه'}}<template v-if="row.hours"> · {{fa(row.hours)}} ساعت</template><template v-if="row.options!=null"> · {{fa(row.options)}} گزینه</template></small></span><span class="admin-level-action">مدیریت سطح <ArrowLeft :size="17"/></span></button></div><p v-if="!levelRows.length" class="empty-state">سطحی تعریف نشده است.</p><div v-if="!started&&levelRows.length" class="hint"><LockKeyhole :size="18"/> سطح‌ها و گزینه‌ها را همین حالا آماده کنید. اجرای بازی پس از احراز شرایط مشارکت شروع می‌شود.<button class="btn subtle" :disabled="busy" @click="init">شروع اجرای بازی</button></div></section><section v-else-if="!admin||!projectScope" class="panel"><div class="panel-head"><div><h3>{{project.title}} · نقشه راه</h3><p>برای دیدن جزئیات و گزینه‌ها، یک مرحله را انتخاب کنید.</p></div><button v-if="admin&&projectScope" type="button" class="btn subtle" @click="emit('edit-plan')">ویرایش نقشه راه</button></div><div class="stage-rail"><button v-for="(s,i) in (project.stages.length?project.stages:project.roadmap)" :key="s.id||i" class="stage-node" :class="{'stage-selected':s.id===stageId}" :disabled="!s.id" :aria-pressed="s.id===stageId" @click="select(s)"><span class="stage-number">{{fa(i+3)}}</span><b>{{s.title}}</b><small>{{labels[s.status]||'مسیر اعلام‌شده'}}</small></button></div>
 <div v-if="!project.stages.length" class="hint"><LockKeyhole :size="18"/> برای شروع ساخت، مهلت مشارکت باید تمام شود یا ظرفیت پر شود؛ حداقل بودجه و حد نصاب اعضای تأییدشده لازم است و مبلغ هر عضو نباید از سقف مجاز بیشتر باشد.<button v-if="admin" class="btn primary" :disabled="busy" @click="init">ایجاد مراحل و شروع آماده‌سازی</button></div></section>
 <section v-if="admin&&projectScope&&levelPage&&project&&!stage&&levelRows.some(row=>row.position===levelPosition)" class="panel">
  <h3>سؤال‌ها و گزینه‌ها</h3>
  <p>این سطح از نسخهٔ قبلی آمده است. می‌توانید آن را برای ثبت سؤال، گزینه و رسانه آماده کنید.</p>
  <button type="button" class="btn primary" :disabled="busy" @click="prepareDrafts">آماده‌سازی برای ثبت گزینه‌ها</button>
 </section>
 <section v-if="stage&&(!admin||!projectScope||levelPage)" class="panel stage-detail">
 <div class="panel-head"><div><h3>{{levelPage?(levelSection==='execution'?'وضعیت اجرای سطح':levelSection==='chat'?'گفتگوی سطح':'محتوای رأی‌گیری'):'سطح '+fa(stage.position)+' · '+stage.title}}</h3><p v-if="!levelPage||levelSection==='content'">{{stage.description}}</p></div><span class="status-tag gold">{{labels[stage.status]}}</span></div>
 <StageChat v-if="admin&&levelPage&&levelSection==='chat'" :key="'admin-chat-'+stage.id" :stage="stage" embedded active title="گفتگوی سطح" @auth-error="e=>emit('auth-error',e)"/>
 <template v-if="!levelPage||levelSection==='execution'">
 <div v-if="executionPage" class="execution-summary">
  <div class="execution-summary-head">
   <div><small>{{fa(completedLevels)}} از {{fa(levelRows.length)}} سطح تکمیل شده</small><h4>{{executionGuide[stage.status]?.[0]}}</h4></div>
   <button type="button" class="icon-btn" :disabled="busy" aria-label="به‌روزرسانی وضعیت سطح" @click="load"><RefreshCw :size="18"/></button>
  </div>
  <p>{{project.paused?'بازی در حالت توقف موقت است.':executionGuide[stage.status]?.[1]}}</p>
  <small v-if="nextLevel&&stage.status!=='completed'">سطح بعدی · {{nextLevel.title}}</small>
  <div class="inline-actions">
   <a class="btn subtle" :href="'#/admin-game?project='+project.id+'&tool=production'">گزارش‌های ساخت و انتشار</a>
   <button v-if="stage.status==='preparation'&&stage.rules.decision" type="button" class="btn subtle" @click="emit('open-level',stage.position,'content')">بررسی سؤال‌ها و گزینه‌ها</button>
   <button v-if="stage.status==='completed'&&nextLevel" type="button" class="btn primary" @click="emit('open-level',nextLevel.position)">رفتن به {{nextLevel.title}} <ArrowLeft :size="17"/></button>
   <button v-else-if="stage.status==='scheduled'&&currentLevel" type="button" class="btn subtle" @click="emit('open-level',currentLevel.position)">مشاهدهٔ سطح جاری <ArrowLeft :size="17"/></button>
  </div>
 </div>
 <section v-if="levelPage&&stage.status==='draft'" class="hint">
  <div>
   <strong>اجرای بازی را شروع کنید</strong>
   <p>این سطح پیش‌نویس است. بعد از شروع بازی، سطح اول وارد آماده‌سازی می‌شود و همان‌جا می‌توانید ورود اعضا را باز کنید.</p>
  </div>
  <a v-if="admin" class="btn subtle" :href="'#/admin-game?project='+project.id+'&tool=roadmap'">رفتن به مسیر ساخت بازی</a>
 </section>
 <WorkshopStepButton v-if="workshopDraftStart||(admin&&project.workshop&&['preparation','admission','awaiting_vote','voting','awaiting_delivery','blocked'].includes(stage.status))"
  :project-id="project.id" :season-id="project.season_id" :position="workshopDraftStart?undefined:stage.position" :disabled="busy||project.paused"
  @updated="workshopRevision++;load()" @auth-error="e=>emit('auth-error',e)"/>
 <details class="execution-details" :open="!executionPage"><summary>زمان‌بندی و شرایط سطح</summary>
 <div class="academy-metrics"><div><small>استراحت</small><strong>{{fa(stage.rules.rest_hours)}} ساعت</strong></div><div><small>دروازه ورود</small><strong>{{fa(stage.rules.gate_hours)}} ساعت</strong></div><div v-if="stage.rules.decision"><small>زمان شورا</small><strong>{{councilDuration}}</strong></div><div v-if="project.production_estimate?.levels?.[stage.position]"><small>برآورد اجرای سطح</small><strong>{{productionEstimate(project.production_estimate.levels[stage.position])}}</strong></div><div><small>حداقل ورود</small><strong>{{fa(stage.rules.entry_min)}} تومان</strong></div><div><small>سقف هزینهٔ گزینه‌های برنده</small><strong>{{fa(stage.rules.option_budget)}} تومان</strong></div></div>
 </details>
 <div v-if="stage.status==='preparation'" class="stage-clock"><Clock3 :size="22"/><div><b>زمان باقی‌مانده استراحت</b><small>{{restDone?'استراحت تمام شد. ورود با تکمیل پیش‌نیازهای سطح باز می‌شود.':remaining(stage.rest_until)}}</small></div></div>
 <div v-if="stage.status==='admission'" class="stage-clock"><Clock3 :size="22"/><div><b>زمان باقی‌مانده دروازه</b><small>{{gateDone?'مهلت ورود تمام شد. شرایط شروع مرحلهٔ بعد در حال بررسی است.':remaining(stage.gate_close_at)}}</small></div></div>
 <div v-if="admin&&stage.status!=='draft'" class="academy-metrics"><div><small>فعال</small><strong>{{fa(stage.active_count)}}</strong></div><div><small>مشاهده‌گر</small><strong>{{fa(stage.observer_count)}}</strong></div></div>
 </template>
 <div v-show="!levelPage||levelSection==='content'">
 <div v-if="admin&&stage.rules.decision&&!beforeAdmission" class="hint">
  <span>{{confirmedContentEdit?'ویرایش مدیر فعال است.':'ورود اعضا باز شده است.'}}</span>
  <button v-if="!confirmedContentEdit" class="btn subtle" type="button" @click="requestContentEdit()"><Pencil :size="16"/> فعال‌کردن ویرایش</button>
 </div>
 <Teleport v-if="admin" to="body">
  <dialog ref="contentWarning" class="panel stage-content-dialog" dir="rtl" aria-label="تأیید ویرایش محتوای رأی‌گیری">
   <h3>ویرایش محتوای رأی‌گیری</h3>
   <p>{{ballotStarted?'شورا شروع شده است. تغییر متن و رسانه برای اعضا قابل مشاهده است و رأی‌های ثبت‌شده حفظ می‌شوند.':'ورود اعضا باز شده است. تغییر سؤال‌ها و گزینه‌ها برای اعضا قابل مشاهده خواهد بود.'}}</p>
   <div class="modal-actions">
    <button class="btn subtle" type="button" @click="contentWarning.close()">انصراف</button>
    <button class="btn primary" type="button" @click="confirmContentEdit">تأیید و ادامه</button>
   </div>
  </dialog>
 </Teleport>
 <QuestionEditor :key="stage.id" :stage="stage" :managed="(admin||production)&&stage.rules.decision" :editable="admin&&canEditOptions" :confirmed="confirmedContentEdit" :content-only="ballotStarted" :allow-delete="beforeAdmission" @updated="load" @change-view="closeOptionEditor" @auth-error="e=>emit('auth-error',e)">
 <template #options="{question,options,allowCreate}">
  <div class="panel-head"><h4>{{question?'گزینه‌ها':'گزینه‌های مرحله'}}</h4><button v-if="canEditOptions&&allowCreate&&!ballotStarted" type="button" class="btn subtle" @click="edit(null,question?.id??null)"><Plus :size="18"/> افزودن گزینه</button></div>
  <div v-if="!options.length&&!editing" class="empty-state">هنوز گزینه‌ای ثبت نشده است.</div>
 <Teleport v-if="editing&&canEditOptions&&editingQuestion===(question?.id??null)" to="body">
 <dialog ref="optionDialog" class="panel stage-content-dialog" dir="rtl" aria-labelledby="option-editor-title" @close="closeOptionEditor">
 <form ref="optionEditor" class="form-stack stage-form" @submit.prevent="save">
 <p v-if="error" class="error-box" role="alert">{{error}}</p><h4 id="option-editor-title">{{form.id?'ویرایش گزینه':'گزینهٔ جدید'}}</h4><label v-if="!ballotStarted&&form.id&&stage.questions?.length">انتقال به سؤال<select v-model="form.stage_question_id" required><option :value="null" disabled>انتخاب سؤال</option><option v-for="q in stage.questions" :key="q.id" :value="q.id">{{q.title}}</option></select></label><label>عنوان<input v-model="form.title" required maxlength="150"></label><label>توضیحات<textarea v-model="form.description" required rows="4"></textarea></label><label>مزیت<textarea v-model="form.advantages" maxlength="600"/></label>
 <label>چالش یا محدودیت<textarea v-model="form.drawbacks" maxlength="600"/></label>
 <template v-if="!ballotStarted"><label>زمان اجرا (دقیقه)<input type="number" v-model.number="form.estimate_minutes" min="1" max="5256000"><small v-if="Number.isFinite(form.estimate_minutes)&&form.estimate_minutes>=0" class="muted">معادل {{formatDuration(form.estimate_minutes)}}</small></label>
 <label>پیچیدگی<select v-model="form.difficulty"><option value="">مشخص نشده</option><option value="low">کم</option><option value="medium">متوسط</option><option value="high">زیاد</option></select></label><label>هزینه (تومان)<MoneyInput v-model="form.cost" :min="0" required/></label></template><label>نشانی تصویر<input v-model="form.image_url" :type="form.image_url?.startsWith('/play-art/teh-jadeh/')?'text':'url'" dir="ltr"></label><img data-image-zoom tabindex="0" role="button" v-if="/^(https?:\/\/|\/play-art\/teh-jadeh\/)/i.test(form.image_url||'')" class="stage-link-preview" :src="form.image_url" alt="پیش‌نمایش تصویر گزینه"><label>نشانی ویدئو<input v-model="form.video_url" type="url" dir="ltr"></label><label v-if="admin&&!ballotStarted" class="toggle-row"><input v-model="form.approved" type="checkbox"> تأیید امکان‌سنجی فنی و مالی</label><div class="modal-actions"><button type="button" class="btn subtle" @click="optionDialog.close()">انصراف</button><button class="btn primary" :disabled="busy">ذخیره گزینه</button></div></form></dialog></Teleport>
 <div class="stage-options">
  <article v-for="o in options" :key="o.id" :id="'stage-option-'+o.id" class="module-card">
   <div class="level-option-title"><img data-image-zoom tabindex="0" role="button" v-if="o.image_url" :src="o.image_url" :alt="o.title" loading="lazy"><div><b>{{o.title}}</b><p class="justify">{{o.description}}</p></div></div>
   <small>هزینه برآوردی {{fa(o.cost)}} تومان<span v-if="o.estimate_minutes"> · {{fa(o.estimate_minutes)}} دقیقه اجرا</span></small>
   <a v-if="o.video_url" :href="o.video_url" target="_blank" rel="noopener noreferrer" class="text-btn">ویدئو</a>
   <span v-if="admin" class="status-tag" :class="o.approved?'success':'inactive'">{{o.approved?'تأیید شده':'پیش‌نویس'}}</span>
   <div v-if="admin||canEditOption(o)" class="inline-actions">
    <button type="button" class="btn subtle" :disabled="busy" @click="edit(o,question?.id??null)"><Pencil :size="16"/> ویرایش</button>
    <button type="button" class="btn subtle" v-if="beforeAdmission" :disabled="busy" @click="confirmRemoval=o.id"><Trash2 :size="16"/> حذف گزینه</button>
   </div>
   <div v-if="confirmRemoval===o.id&&canEditOption(o)" class="hint">
    <p>«{{o.title}}» و فایل‌هایش حذف شوند؟</p>
    <div class="inline-actions">
     <button type="button" class="btn subtle" :disabled="busy" @click="confirmRemoval=null">انصراف</button>
     <button type="button" class="btn primary" :disabled="busy" @click="removeOption(o)">تأیید حذف گزینه</button>
    </div>
   </div>
   <OptionMedia v-if="o.media?.length||canEditOption(o)" :option="o" :stage-id="stage.id"
    :editable="canEditOption(o)" :confirmed="confirmedContentEdit" @updated="load" @auth-error="e=>emit('auth-error',e)"/>
  </article>
 </div>
 </template>
 </QuestionEditor></div>
 <template v-if="!levelPage||levelSection==='execution'">
 <section v-if="admin&&stage.status==='admission'&&stage.admission_progress" class="execution-summary">
  <h4>شرایط بستن ورود</h4>
  <p>{{fa(stage.admission_progress.qualified)}} نفر از {{fa(stage.admission_progress.required)}} عضو لازم برای بستن خودکار وارد شده‌اند.</p>
  <p v-if="stage.admission_progress.largest_percent!=null&&!stage.admission_progress.distribution_ok">بیشترین سهم بین اعضای واردشده {{fa(stage.admission_progress.largest_percent)}}٪ است. سقف برای بستن خودکار {{fa(stage.admission_progress.configured_cap)}}٪ است.</p>
  <p v-if="!stage.admission_progress.qualified">فرصت ورود را باز بگذارید تا دست‌کم یک عضو واجد شرایط وارد شود.</p>
  <p v-else-if="!gateDone&&(stage.admission_progress.qualified<stage.admission_progress.required||!stage.admission_progress.distribution_ok)">می‌توانید فرصت ورود را باز بگذارید یا همین حالا با اعضای فعلی ادامه دهید.</p>
 </section>
 <template v-if="admin"><button v-if="stage.status==='preparation'" class="btn primary" :disabled="busy||project.paused" @click="restDone?action('open'):earlyAction='open'">{{restDone?'باز کردن ورود اعضا':'پایان استراحت و باز کردن ورود'}}</button><button v-if="stage.status==='admission'" class="btn primary" :disabled="busy||project.paused||(!gateDone&&stage.admission_progress?.qualified===0)" @click="gateDone?action('close'):earlyAction='close'">{{gateDone?'بستن ورود و بررسی اعضا':'بستن زودتر ورود اعضا'}}</button><div v-if="earlyAction&&['preparation','admission'].includes(stage.status)" class="hint">
  <p>{{earlyAction==='open'?'استراحت پایان یابد و ورود اعضا باز شود؟':'مهلت ورود همین حالا بسته می‌شود و سطح با اعضایی که تا این لحظه وارد شده‌اند ادامه پیدا می‌کند.'}}</p>
  <button type="button" class="btn subtle" @click="earlyAction=null">{{earlyAction==='close'?'باز ماندن فرصت ورود':'انصراف'}}</button>
  <button type="button" class="btn primary" :disabled="busy" @click="action(earlyAction,true)">{{earlyAction==='close'?'بستن ورود و ادامه با اعضای فعلی':'تأیید و ادامه'}}</button>
 </div><form v-if="stage.status==='awaiting_delivery'" class="form-stack" @submit.prevent="action('deliver')"><label>گزارش خروجی مرحله<textarea required v-model="report" rows="4"></textarea></label><button class="btn primary" :disabled="busy">ثبت خروجی و شروع مرحله بعد</button></form></template>
 <template v-else-if="!production"><div v-if="stage.membership?.status==='active'" class="academy-success"><CheckCircle2 :size="18"/> شما عضو فعال این مرحله هستید.</div><div v-else-if="stage.quote&&stage.status==='admission'&&!gateDone" class="stage-form"><div class="academy-metrics"><div><small>اعتبار افزایش مرحله قبل</small><strong>{{fa(stage.quote.previous_credit)}} تومان</strong></div><div><small>مراحل غیبت</small><strong>{{fa(stage.quote.missed)}}</strong></div><div><small>مشارکت لازم برای ورود</small><strong>{{fa(stage.quote.required)}} تومان</strong></div></div><p v-if="!stage.quote.allowed" class="hint">ورود دیرهنگام در این مرحله مجاز نیست.</p><template v-else><label class="toggle-row"><input type="checkbox" v-model="ack"> شرایط ورود و ثبت مشارکت آزمایشی را تأیید می‌کنم.</label><button class="btn primary" :disabled="!ack||busy" @click="join">ورود به مرحله <ArrowLeft :size="17"/></button></template></div><div v-else-if="stage.membership" class="hint"><Eye :size="18"/> مشاهده‌گر؛ مشارکت مالی قبلی شما محفوظ است.</div></template>
 <section v-if="admin&&stage.status==='blocked'&&stage.admission_progress" class="panel form-stack">
  <h3>{{stage.admission_progress.qualified<stage.admission_progress.required?'برای شروع، اعضای بیشتری لازم است':!stage.admission_progress.distribution_ok?'سهم یک عضو از سقف بیشتر است':'شرایط ادامه فراهم است'}}</h3>
  <p>{{fa(stage.admission_progress.qualified)}} عضو واجد شرایط وارد شده‌اند. حداقل لازم {{fa(stage.admission_progress.required)}} نفر است.</p>
  <p v-if="!stage.admission_progress.distribution_ok&&stage.admission_progress.largest_percent!=null">
   بیشترین سهم از مجموع مشارکت اعضای همین سطح {{fa(stage.admission_progress.largest_percent)}}٪ است. سقف فعلی {{fa(stage.admission_progress.configured_cap)}}٪ است.
   برای ادامه با همین اعضا، سقف باید دست‌کم {{fa(stage.admission_progress.minimum_cap)}}٪ باشد.
  </p>
  <a v-if="!stage.admission_progress.distribution_ok&&stage.admission_progress.minimum_cap!=null" class="btn subtle" :href="'#/admin-game?project='+project.id+'&tool=details'">ویرایش سقف مشارکت بازی</a>
  <p v-if="stage.can_reopen_admission">وقتی شرایط برقرار شود، سطح خودکار ادامه پیدا می‌کند. اگر می‌خواهید اعضای بیشتری وارد شوند، مهلت جدید بدهید.</p>
  <form v-if="stage.can_reopen_admission" class="form-stack" @submit.prevent="reopenAdmission">
   <label>مهلت جدید ورود (دقیقه)<input v-model.number="reopenAdmissionMinutes" type="number" min="1" max="43200" required><small v-if="Number.isFinite(reopenAdmissionMinutes)&&reopenAdmissionMinutes>0">معادل {{formatDuration(reopenAdmissionMinutes)}}</small></label>
   <button class="btn primary" :disabled="busy">بازگشایی ورود اعضا</button>
  </form>
 </section>
 <CouncilPanel v-if="!production&&['awaiting_vote','voting','awaiting_delivery','completed','blocked'].includes(stage.status)&&stage.rules.decision" :key="stage.id" :stage="stage" :admin="admin" :refresh-token="String(workshopRevision)" @updated="load" @auth-error="e=>emit('auth-error',e)"/><div v-if="stage.result?.report" class="hint justify">{{stage.result.report}}</div>
 </template>
 </section></template>
</template>

<style scoped>
.execution-summary{display:grid;gap:8px;padding:14px;border:1px solid #d8b75b40;border-radius:12px;background:#d8b75b0b}
.execution-summary-head{display:flex;align-items:start;justify-content:space-between;gap:12px}
.execution-summary small{color:#d0c3a3}
.execution-summary h4,.execution-summary p{margin:0}
.execution-summary h4{color:#f3d98d}
.execution-summary .inline-actions:empty{display:none}
.execution-details>summary{cursor:pointer}
.level-option-title{display:flex;align-items:flex-start;gap:12px;min-width:0;overflow-wrap:anywhere}.level-option-title img{width:88px;aspect-ratio:4/3;object-fit:cover;border-radius:8px}.stage-options .status-tag{justify-self:start}.stage-options .module-card{min-width:0}.stage-options .inline-actions{flex-wrap:wrap}.level-option-title img{height:auto;flex-shrink:0}
</style>

<style scoped>
.stage-content-dialog{width:min(740px,calc(100vw - 24px));max-height:85dvh;margin:auto;overflow:auto;background:#20232d;color:#f5f1e7}
.stage-content-dialog::backdrop{background:#090a10b8}
</style>
