<script setup>
import MoneyInput from "./MoneyInput.vue";
import PersianDatePicker from "./PersianDatePicker.vue";
import {ref,computed,onMounted,nextTick,defineAsyncComponent} from 'vue';
import {Store,Gamepad2,CalendarDays,Users,Wallet,Plus,Pencil,RefreshCw,X,Layers3,Trash2,CheckCircle2,ShieldCheck,ChartPie} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {artLabels,riskLabels,marketStatuses} from '../market';
import CropFilePicker from './CropFilePicker.vue';
import GameCover from './GameCover.vue';
import GameBuildRoadmap from './GameBuildRoadmap.vue';
import DecisionFlowEditor from './DecisionFlowEditor.vue';
const WorkshopPanel=defineAsyncComponent(()=>import('./WorkshopPanel.vue'));
const AdminGameDashboard=defineAsyncComponent(()=>import('./AdminGameDashboard.vue'));
const StageWorkspace=defineAsyncComponent(()=>import('./StageWorkspace.vue'));
const AdminChat=defineAsyncComponent(()=>import('./AdminChat.vue'));
const AdminFinance=defineAsyncComponent(()=>import('./AdminFinance.vue'));
const AdminProduction=defineAsyncComponent(()=>import('./AdminProduction.vue'));
const coverFile=ref(null),videoFile=ref(null),publishSubmit=ref(null);
const isUploaded=url=>Boolean(url?.startsWith('/api/v1/market/media/'));
function setMediaLink(field,value){form.value[field]=value.trim();}
const props=defineProps({focused:Boolean});
const workspaceId=ref(null), workspaceSection=ref('roadmap');
const levelParam=ref(null),removePending=ref(false),levelTab=ref(null),levelRevision=ref(0);
const levelMode=computed(()=>workspaceSection.value==='stages'&&levelParam.value!==null);
const newLevel=computed(()=>levelParam.value==='new');
const levelPosition=computed(()=>newLevel.value?(form.value.roadmap?.length||1)+2:Number(levelParam.value));
const levelIndex=computed(()=>levelPosition.value-3);
const levelRow=computed(()=>form.value.roadmap?.[levelIndex.value]);
const savedLevel=computed(()=>workspace.value?.roadmap?.[levelIndex.value]);
const decisionLevel=computed(()=>savedLevel.value?.rules?.decision!==false);
const levelTabs=computed(()=>[
 {id:'settings',label:'تنظیمات و زمان‌بندی'},
 ...(decisionLevel.value?[{id:'content',label:'سؤال‌ها و گزینه‌ها'}]:[]),
 {id:'execution',label:'وضعیت اجرا'},
 {id:'chat',label:'گفتگوی سطح'},
]);
const activeLevelTab=computed(()=>levelTab.value??'execution');
const planLockReason=computed(()=>workspace.value?.roadmap_lock_reason||'');
const canChangePlan=computed(()=>!planLockReason.value);
const workspace=computed(()=>data.value?.projects.find(game=>game.id===workspaceId.value));
const workshopSourceId=computed(()=>Number(/^workshop-run-(\d+)-/.exec(workspace.value?.code||'')?.[1])||null);
const workspaceSeason=computed(()=>data.value?.seasons.find(season=>season.id===workspace.value?.season_id));
const workspaceTabs=[
 {id:'dashboard',label:'داشبورد بازی'},
 {id:'roadmap',label:'مسیر ساخت بازی'},
 {id:'workshop',label:'پنل آزمایش'},
 {id:'details',label:'مشخصات، مبالغ و رسانه'},
 {id:'stages',label:'سطح‌سازی و مراحل'},
 {id:'chat',label:'گفتگوها'},
 {id:'reports',label:'گزارش تخلف'},
 {id:'finance',label:'امور مالی'},
 {id:'production',label:'گزارش تولید و انتشار'},
];
async function openWorkspace(game,section='dashboard'){
 workspaceId.value=game.id;
 await selectWorkspace(section);

}
async function selectWorkspace(section){
 if(levelMode.value&&!busy.value){location.hash='/admin-game?project='+workspaceId.value+'&tool='+section;return;}
 workspaceSection.value=section;
 editor.value=null;
 if(section==='details'&&workspace.value)await edit(workspace.value,false);
}
function navigateWorkspace(section){if(busy.value)return;if(props.focused){location.hash='/admin-game?project='+workspaceId.value+'&tool='+section;}else selectWorkspace(section);}
function locationToCover(game){location.hash='/admin-game?project='+game.id+'&tool=details&media=cover';}
function navigateToGame(game,tool='dashboard'){
 location.hash='/admin-game?project='+game.id+'&tool='+tool;
}
function cancelLevelSettings(){
 if(workspace.value)edit(workspace.value,false);
 removePending.value=false;
 levelTab.value=null;
}
function openRoadmapStep(step){
 if(['details','market'].includes(step.id)){navigateWorkspace('details');return;}
 if(step.id==='release'){navigateWorkspace('production');return;}
 if(step.position){
  const section=step.id==='options'?'content':'execution';
  location.hash=levelsUrl()+'&level='+step.position+'&section='+section;
  return;
 }
 navigateWorkspace('stages');
}
function openLevelList(){location.hash=levelsUrl();}
function levelsUrl(){return '#/admin-game?project='+workspaceId.value+'&tool=stages';}
function openSavedLevel(position){location.hash=levelsUrl()+'&level='+position;}
function openLevel(position,section='execution'){if(busy.value)return;location.hash=levelsUrl()+'&level='+position+(position==='new'?'':'&section='+section);}
async function showRoadmap(){await selectWorkspace('stages');}
async function removeLevel(){if(!levelRow.value||!canChangePlan.value||locked.value||newLevel.value||form.value.roadmap.length<=1||busy.value)return;const snapshot=clone(form.value.roadmap);form.value.roadmap.splice(levelIndex.value,1);await save(levelPosition.value);if(error.value)form.value.roadmap=snapshot;removePending.value=false;}
function closeWorkspace(){workspaceId.value=null;editor.value=null;}
const emit=defineEmits(['auth-error']);
const data=ref(null),tab=ref('projects'),error=ref(''),notice=ref(''),busy=ref(false),editor=ref(null),form=ref({}),editEl=ref(null),page=ref(1);
const tabs=[{id:'projects',label:'بازی‌ها و فرصت‌ها',icon:Gamepad2},{id:'seasons',label:'فصل‌ها',icon:CalendarDays},{id:'investments',label:'مشارکت‌ها',icon:Users}];
const stats=computed(()=>[{label:'کل پروژه‌ها',value:data.value?.stats.projects,icon:Gamepad2},{label:'فرصت باز',value:data.value?.stats.open,icon:Store},{label:'مشارکت‌کنندگان',value:data.value?.stats.investors,icon:Users},{label:'تأمین‌شده آزمایشی (تومان)',value:data.value?.stats.funded,icon:Wallet}]);
const confirmedEdit=ref(false);
const hasParticipation=computed(()=>form.value.has_participation||Number(form.value.funded||0)>0);
const stageLocked=computed(()=>{
 const status=workspace.value?.level_statuses?.[levelPosition.value];
 return levelMode.value&&!newLevel.value&&!!status&&!['draft','scheduled','preparation'].includes(status);
});
const locked=computed(()=>stageLocked.value||(hasParticipation.value&&!confirmedEdit.value));
const localTime=v=>{if(!v)return '';const d=new Date(v);if(Number.isNaN(d.getTime()))return '';const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Tehran',year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23'}).formatToParts(d);const m=Object.fromEntries(parts.map(x=>[x.type,x.value]));return m.year+'-'+m.month+'-'+m.day+'T'+m.hour+':'+m.minute+':'+m.second;};
const datePayload=v=>v?v+(v.length===16?':00':'')+'+03:30':null;
function clone(v){return JSON.parse(JSON.stringify(v));}
function deleteDecisionSteps(r){delete r.decision_steps;delete r.flexible_flow;}
function defaultRules(){return {flow_mode:'compact',rest_hours:12,gate_hours:12,council_hours:48,entry_min:0,credit_previous:true,late_return:false,late_fee_per_stage:0,option_budget:0,decision:true};}
function levelHours(s){return s.hours??Number(s.days)*24;}
function changeLevelHours(s,event){const hours=event.target.valueAsNumber;s.hours=Number.isFinite(hours)?hours:null;s.days=Number.isFinite(hours)?Math.ceil(hours/24):null;}
function step(){return {title:'',days:4,hours:96,description:'',rules:{...defaultRules(),decision_steps:[{kind:'discussion',hours:24},{kind:'vote',hours:24,visibility:'secret'}]}};}
function templateRoadmap(hours=48){return [['انتخاب ایده و داستان',true,2],['طراحی بازی',true,3],['تولید و آزمایش',false,30],['انتشار و درآمد',false,3]].map(([title,decision,days],i)=>({title,days,description:decision?(i===0?'انتخاب ایده و داستان از گزینه‌های تأییدشده':'انتخاب بسته طراحی شامل ظاهر و مکانیک'):(i===2?'تولید، تست و گزارش تیم':'آماده‌سازی و انتشار نسخه بازی'),rules:{...defaultRules(),rest_hours:i===0?0:12,council_hours:hours,decision}}));}
function chooseTiming(hours){if(locked.value)return;for(const s of form.value.roadmap){if(s.rules?.decision){s.rules.flow_mode='compact';deleteDecisionSteps(s.rules);s.rules.council_hours=hours;}}}
const creatingGame=props.focused&&new URLSearchParams(location.hash.split('?')[1]||'').get('project')==='new';
async function load(){try{
 const id=new URLSearchParams(location.hash.split('?')[1]||'').get('project');
 if(props.focused&&!creatingGame&&!/^\d+$/.test(id||'')){
  error.value='بازی موردنظر پیدا نشد.';
  return;
 }
 const query=props.focused&&!creatingGame?'project_id='+id:'page='+page.value;
 data.value=await api('/admin/market?'+query);
}catch(e){error.value=e.message;emit('auth-error',e);}}
function changeTab(t){closeWorkspace();tab.value=t;error.value='';}
async function edit(row=null,scroll=true){
 if(tab.value==='investments')return;confirmedEdit.value=false;editor.value=tab.value;error.value='';coverFile.value=null;videoFile.value=null;
 const season=data.value?.seasons?.[0];const start=localTime(new Date()),end=localTime(new Date(Date.now()+7*86400000));
 if(row){form.value=clone(row);form.value.opens_at=localTime(row.opens_at);form.value.closes_at=localTime(row.closes_at);}
 else if(tab.value==='seasons')form.value={title:'',description:'',opens_at:start,closes_at:localTime(new Date(Date.now()+90*86400000)),published:false};
 else form.value={season_id:season?.id||'',title:'',genre:'',description:'',reference_game:'',cover_url:'',video_url:'',art:'puzzle',minimum:1000000,capacity:30000000,funding_floor:10000000,max_percent:15,duration_days:45,risk:'medium',risk_notes:'',roadmap:templateRoadmap(),opens_at:season?localTime(season.opens_at):start,closes_at:season?localTime(season.closes_at):end,published:false,paused:false};
 await nextTick();
 if(editor.value==='seasons'){if(!editEl.value?.open)editEl.value?.showModal();}
 else if(scroll)editEl.value?.scrollIntoView({behavior:'smooth',block:'start'});
}
function seasonChanged(){const s=data.value?.seasons.find(s=>s.id===Number(form.value.season_id));if(s){form.value.opens_at=localTime(s.opens_at);form.value.closes_at=localTime(s.closes_at);}}
async function save(removedPosition=null,publish=false){
 if(busy.value)return;busy.value=true;error.value='';notice.value='';
 const v=form.value;const keys=editor.value==='seasons'?['title','description','opens_at','closes_at','published']:['season_id','title','genre','description','reference_game','cover_url','video_url','art','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','opens_at','closes_at','published','paused'];
 const body=Object.fromEntries(keys.map(k=>[k,v[k]]));
 if(confirmedEdit.value)body.confirm_participation_edit=true;
 if(publish&&!levelMode.value)body.published=true;
 if(removedPosition!==null)body.removed_level=removedPosition;
 body.opens_at=datePayload(v.opens_at);body.closes_at=datePayload(v.closes_at);
 if(editor.value==='projects'){for(const k of ['season_id','minimum','capacity','funding_floor','max_percent','duration_days'])body[k]=Number(body[k]);for(const k of ['cover_url','video_url','reference_game'])body[k]=body[k]||null;body.roadmap=body.roadmap.map(s=>({...s,days:Number(s.days),...(s.hours!==undefined?{hours:Number(s.hours)}:{})}));}
 let payload=body;
 let method=v.id?'PUT':'POST';
 if(editor.value==='projects'&&(coverFile.value||videoFile.value)){
  payload=new FormData();
  payload.append('project_data',JSON.stringify(body));
  if(v.id)payload.append('_method','PUT');
  if(coverFile.value)payload.append('cover_file',coverFile.value);
  if(videoFile.value)payload.append('video_file',videoFile.value);
  method='POST';
 }
 try{const saved=await api('/admin/market/'+editor.value+(v.id?'/'+v.id:''),method,payload);notice.value=publish?'اطلاعات ذخیره و منتشر شد.':'اطلاعات ذخیره شد.';editor.value=null;if(levelMode.value){
  if(removedPosition!==null){location.hash=levelsUrl();return;}
  if(newLevel.value){openSavedLevel(v.roadmap.length+2);return;}
  await load();
  if(workspace.value)await edit(workspace.value,false);
  levelRevision.value++;
  levelTab.value=null;
  return;
 }await load();if(workspace.value)await edit(workspace.value,false);else if(v.id==null&&saved?.project&&tab.value==='projects')navigateToGame(saved.project,'roadmap');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}
}
onMounted(async ()=>{
 await load();
 const params=new URLSearchParams(location.hash.split('?')[1]||'');
 if(!props.focused){
  if(params.has('project'))location.replace('#/admin-game?'+params);
  else if(params.get('tab')==='seasons')changeTab('seasons');
  else if(params.has('season')){
   changeTab('seasons');
   const season=data.value?.seasons.find(item=>String(item.id)===params.get('season'));
   if(season)await edit(season);
  }
  return;
 }
 window.scrollTo({top:0,left:0,behavior:'instant'});
 if(creatingGame){if(data.value)await edit(null,false);return;}
 const game=data.value?.projects.find(project=>String(project.id)===params.get('project'));
 const section=workspaceTabs.find(item=>item.id===params.get('tool'));
 if(game){
  await openWorkspace(game,section?.id);
  if(params.get('media')==='cover'&&workspaceSection.value==='details'){await nextTick();document.querySelector('.admin-cover-edit')?.scrollIntoView({block:'start'});document.querySelector('.admin-cover-edit .hp-image-replace')?.focus({preventScroll:true});}
  if(section?.id==='stages'){
   const requested=params.get('level');
   if(requested==='new'){
    if(!canChangePlan.value||(game.roadmap||[]).length>=30){error.value=planLockReason.value||'حداکثر ۳۰ سطح قابل تعریف است.';}
    else{await edit(game,false);form.value.roadmap.push(step());levelParam.value='new';}
   }
   else if(requested&&/^\d+$/.test(requested)&&Number(requested)>=3&&Number(requested)<=32){await edit(game,false);levelParam.value=requested;const section=params.get('section');if(levelTabs.value.some(t=>t.id===section))levelTab.value=section;}
   else if(params.has('stage')){const r=await api('/admin/stages?project_id='+game.id).catch(()=>null);const match=r?.projects?.find(p=>p.id===game.id)?.stages?.find(s=>String(s.id)===params.get('stage'));if(match){location.replace('#/admin-game?project='+game.id+'&tool=stages&level='+match.position);}}
  }
 }else if(!error.value)error.value='بازی موردنظر پیدا نشد.';
});
</script>
<template>
 <div v-if="error&&editor!=='seasons'" class="error-box" role="alert">{{error}}</div><div v-if="notice" class="academy-success"><CheckCircle2 :size="18"/>{{notice}}</div>
 <template v-if="!focused">
 <section class="academy-banner"><div><div class="eyebrow"><Store :size="18"/> HIVAD PLAY / MARKET CONTROL</div><h2>مدیریت <span>فرصت‌های بازی‌سازی</span></h2><p class="justify">فصل‌ها، شناسنامه پروژه، ظرفیت، زمان‌بندی و مسیر از پیش اعلام‌شده بازی‌ها را مدیریت کنید.</p></div><div class="hp-prize" data-prize="game" aria-hidden="true"></div></section>
 <section v-if="data?.workshop&&!data.projects?.length" class="panel">
  <h3>اولین بازی کارگاه را بسازید</h3>
  <p>{{data.seasons.length?'شناسنامه بازی را بسازید و سپس سطح‌ها، سؤال‌ها و گزینه‌ها را ثبت کنید.':'ابتدا فصلی با بازهٔ زمانی فعال تعریف و منتشر کنید. بعد اولین بازی را در آن فصل بسازید.'}}</p>
  <button v-if="!data.seasons.length" type="button" class="btn primary" @click="changeTab('seasons');edit()"><Plus :size="17"/> تعریف اولین فصل</button>
  <a v-else class="btn primary" href="#/admin-game?project=new"><Plus :size="17"/> تعریف اولین بازی</a>
 </section>
 <div class="stat-grid"><div v-for="s in stats" :key="s.label" class="stat-card"><div class="stat-icon gold"><component :is="s.icon" :size="21"/></div><div><small>{{s.label}}</small><strong class="small-stat">{{data?fa(s.value):'—'}}</strong></div></div></div>
 <section class="panel" v-if="data"><div class="panel-head"><div><h3>تأمین مالی پروژه‌ها</h3><p>جمع مبالغ ثبت‌شده نسبت به ظرفیت هر پروژه؛ صرفاً آزمایشی</p></div><ChartPie :size="22"/></div><div v-for="g in data.projects" :key="g.id" class="admin-fund-row"><div><b>{{g.title}}</b><small>{{fa(g.funded)}} از {{fa(g.capacity)}} تومان</small></div><div class="academy-progress"><i :style="{width:Math.min(100,g.funded_percent)+'%'}"></i></div><strong>{{fa(g.funded_percent)}}٪</strong></div></section>
 <section class="panel"><div class="academy-tabs"><button v-for="t in tabs" :key="t.id" class="academy-tab" :class="{selected:tab===t.id}" @click="changeTab(t.id)"><component :is="t.icon" :size="18"/>{{t.label}}</button></div>
 <div class="panel-head"><div><h3>{{tabs.find(t=>t.id===tab)?.label}}</h3><p>اصلاح اطلاعات بازی پس از ثبت مشارکت به تأیید مدیر نیاز دارد.</p></div><div class="inline-actions"><button class="icon-btn" aria-label="به‌روزرسانی" @click="load"><RefreshCw :size="18"/></button><a v-if="tab==='projects'" href="#/admin-game?project=new" class="btn primary"><Plus :size="17"/> افزودن بازی</a><button v-else-if="tab==='seasons'" class="btn primary" @click="closeWorkspace();edit()"><Plus :size="17"/> افزودن</button></div></div>
 <template v-if="tab==='projects'"><div class="admin-game-grid"><article v-for="g in data?.projects||[]" :key="g.id" class="admin-game"><div class="admin-game-cover"><GameCover :game="g"/><button type="button" class="stage-option-cover-edit" :aria-label="'ویرایش کاور بازی '+g.title" @click="locationToCover(g)"><Pencil :size="16"/> تغییر کاور</button></div><div class="game-content"><div class="game-badges"><span class="status-tag gold">{{marketStatuses[g.status]}}</span><span v-if="g.funded" class="status-tag inactive">دارای مشارکت</span></div><h3>{{g.title}}</h3><p class="muted">{{g.season?.title}} · {{fa(g.capacity)}} تومان</p><small>{{dateFa(g.opens_at)}} تا {{dateFa(g.closes_at)}}</small><button class="btn subtle full" @click="navigateToGame(g)"><Pencil :size="17"/> مدیریت بازی</button></div></article></div><div v-if="!data?.projects?.length" class="empty-state">پروژه‌ای ثبت نشده است.</div></template>
 <template v-else-if="tab==='seasons'"><article v-for="s in data?.seasons||[]" :key="s.id" class="academy-admin-row"><div><b>{{s.title}}</b><small>{{dateFa(s.opens_at)}} تا {{dateFa(s.closes_at)}}</small></div><span class="status-tag" :class="s.published?'success':'inactive'">{{s.published?'منتشر شده':'پیش‌نویس'}}</span><button class="icon-btn edit-btn" @click="edit(s)" aria-label="ویرایش فصل"><Pencil :size="18"/></button></article></template>
 <template v-else><article v-for="i in data?.investments?.data||[]" :key="i.id" class="academy-admin-row"><div><b>{{i.name}} · {{i.project_title}}</b><small>{{i.mobile}} · {{dateFa(i.created_at)}} · هدیه {{fa(i.gift_used)}} / شارژ {{fa(i.cash_used)}}</small></div><strong>{{fa(i.amount)}} تومان</strong><span class="status-tag gold">آزمایشی</span></article><div v-if="!data?.investments?.data?.length" class="empty-state">هنوز مشارکتی ثبت نشده است.</div><div v-if="data?.investments?.last_page>1" class="pagination"><span>صفحه {{fa(page)}}</span><div><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><button class="btn subtle" :disabled="page>=data.investments.last_page" @click="page++;load()">بعدی</button></div></div></template>
 </section>
 </template>
 <div v-if="focused&&!workspace&&(!creatingGame||!editor)" class="panel">
  <a href="#/admin-market" class="btn subtle">بازگشت به فهرست بازی‌ها</a>
  <p v-if="!error" role="status">در حال دریافت بازی…</p>
 </div>
 <section v-if="workspace" class="panel">
  <div class="panel-head"><div><small v-if="levelMode">{{workspace.title}}</small><h2>{{levelMode?(newLevel?'تعریف سطح جدید':'سطح '+fa(levelPosition)+' · '+(savedLevel?.title||'')):workspace.title}}</h2></div><a v-if="levelMode" :href="levelsUrl()" class="btn subtle">بازگشت به فهرست سطوح</a><a v-else href="#/admin-market" class="btn subtle">بازگشت به فهرست بازی‌ها</a></div>
  <div v-if="levelMode&&(!workspace.published||workspaceSeason?.published===false)" class="inline-actions publication-links">
   <a v-if="workspaceSeason?.published===false" class="btn subtle" :href="'#/admin-market?season='+workspaceSeason.id">تنظیم انتشار فصل</a>
   <a v-if="!workspace.published" class="btn subtle" :href="'#/admin-game?project='+workspace.id+'&tool=details'">تنظیم انتشار بازی</a>
  </div>
  <div v-if="levelMode&&!newLevel" class="academy-tabs" aria-label="بخش‌های مدیریت سطح">
   <button v-for="item in levelTabs" :key="item.id" type="button" class="academy-tab"
    :class="{selected:activeLevelTab===item.id}" :aria-pressed="activeLevelTab===item.id"
    :disabled="busy" @click="levelTab=item.id">{{item.label}}</button>
  </div>
  <div v-if="!levelMode" class="academy-tabs" aria-label="ابزارهای مدیریت بازی">
   <button v-for="item in workspaceTabs" :key="item.id" type="button" class="academy-tab"
    :class="{selected:workspaceSection===item.id}" :aria-pressed="workspaceSection===item.id"
    @click="navigateWorkspace(item.id)">{{item.label}}</button>
  </div>
 </section>
 <template v-if="workspace">
  <AdminGameDashboard v-if="workspaceSection==='dashboard'" :key="workspace.id" :project-id="workspace.id"
   @auth-error="emit('auth-error',$event)"/>
  <GameBuildRoadmap v-if="workspaceSection==='roadmap'" :key="workspace.id" :project-id="workspace.id" admin
   @navigate="openRoadmapStep" @auth-error="emit('auth-error',$event)"/>
  <WorkshopPanel v-if="workspaceSection==='workshop'" :key="workspace.id" :project-id="workspace.id"
   :enabled="!!data?.workshop&&!workshopSourceId" :source-id="workshopSourceId" @auth-error="emit('auth-error',$event)"/>
  <StageWorkspace v-if="workspaceSection==='stages'&&!newLevel" v-show="!levelMode||activeLevelTab!=='settings'" :level-section="levelMode?activeLevelTab:undefined" :key="workspace.id+':'+(levelParam||'list')+':'+levelRevision" admin :project-scope="workspace.id" :level-page="levelMode" :level-position="levelMode?levelPosition:undefined" :plan-lock-reason="planLockReason" @open-level="openLevel" @edit-plan="showRoadmap" @auth-error="emit('auth-error',$event)"/>
  <AdminChat v-if="['chat','reports'].includes(workspaceSection)" :key="workspace.id+workspaceSection"
   :project-id="workspace.id" :reports-only="workspaceSection==='reports'" @auth-error="emit('auth-error',$event)"/>
  <AdminFinance v-if="workspaceSection==='finance'" :key="workspace.id" :project-id="workspace.id" @auth-error="emit('auth-error',$event)"/>
  <AdminProduction v-if="workspaceSection==='production'" :key="workspace.id" :project-id="workspace.id" @auth-error="emit('auth-error',$event)"/>
 </template>
 <Teleport to="body" :disabled="editor!=='seasons'">
 <component :is="editor==='seasons'?'dialog':'section'" ref="editEl" @close="editor=null" :aria-label="editor==='seasons'?'فرم فصل':undefined" dir="rtl" v-if="editor&&(!levelMode||levelRow)" v-show="!levelMode||newLevel||activeLevelTab==='settings'" class="panel academy-editor market-editor" :class="{'market-season-dialog':editor==='seasons'}"><div class="panel-head"><div><h3>{{levelMode?(newLevel?'تعریف سطح جدید':'تنظیمات سطح '+fa(levelPosition)):(form.id?'ویرایش':'تعریف')+' '+(editor==='seasons'?'فصل':'فرصت بازی')}}</h3><p v-if="!levelMode">تاریخ‌ها شمسی و ساعت‌ها به وقت تهران هستند.</p></div><div v-if="!levelMode" class="inline-actions publication-links">
  <button v-if="!form.published&&!locked" type="button" @click="publishSubmit?.form?.requestSubmit(publishSubmit)" class="btn primary" :disabled="busy">ذخیره و انتشار {{editor==='seasons'?'فصل':'بازی'}}</button>
  <a v-if="creatingGame" href="#/admin-market" class="btn subtle">بازگشت به فهرست بازی‌ها</a><button v-else class="icon-btn" aria-label="بستن" @click="editor=null"><X :size="21"/></button>
 </div></div>
 <div v-if="error&&editor==='seasons'" class="error-box" role="alert">{{error}}</div>
 <form class="form-stack" @submit.prevent="save(null,$event.submitter?.value==='publish')">
  <div v-if="editor==='projects'&&!levelMode" class="admin-cover-edit"><CropFilePicker v-model="coverFile" cover :disabled="busy" label="آپلود و برش تصویر کاور" :max-bytes="10*1024*1024"><template #cover><GameCover :game="form"/></template></CropFilePicker><details class="admin-cover-links"><summary>تنظیمات تصویر کاور</summary><label>نشانی تصویر<input :type="form.cover_url?.startsWith('/play-art/teh-jadeh/')?'text':'url'"  dir="ltr" :value="isUploaded(form.cover_url)?'':form.cover_url" :disabled="!!coverFile||busy" @input="setMediaLink('cover_url',$event.target.value)"></label><button v-if="form.cover_url" type="button" class="btn subtle" :disabled="busy" @click="form.cover_url=null;coverFile=null">حذف کاور فعلی</button><label>طرح کاور پیش‌فرض<select v-model="form.art"><option v-for="(t,k) in artLabels" :key="k" :value="k">{{t}}</option></select></label></details></div>
  <div v-if="stageLocked" class="hint"><ShieldCheck :size="18"/> ورود این سطح باز شده است و قواعد آن برای اعضا ثبت شده‌اند.</div>
  <div v-else-if="hasParticipation" class="hint">
   <ShieldCheck :size="18"/>
   <div>
    <p>برای {{editor==='seasons'?'بازی‌های این فصل':'این بازی'}} مشارکت ثبت شده است. تغییرات در شرایط فعلی اعمال می‌شوند و سوابق مشارکت قبلی حفظ می‌شوند.</p>
    <label class="toggle-row"><input type="checkbox" v-model="confirmedEdit"> هشدار را خواندم و می‌خواهم اطلاعات را اصلاح کنم</label>
   </div>
  </div>
  <fieldset :disabled="locked" class="market-fieldset">
   <template v-if="!levelMode">
   <label v-if="editor==='projects'">فصل<select v-model.number="form.season_id" required @change="seasonChanged"><option disabled value="">انتخاب فصل</option><option v-for="s in data?.seasons||[]" :key="s.id" :value="s.id">{{s.title}}</option></select></label>
   <p v-if="creatingGame&&!data?.seasons?.length" class="hint">برای ساخت بازی ابتدا یک فصل تعریف کنید. <a href="#/admin-market?tab=seasons">مدیریت فصل‌ها</a></p>
   <label>عنوان<input v-model="form.title" required maxlength="120"></label>
   <label>توضیحات<textarea v-model="form.description" required rows="4"></textarea></label>
   <div v-if="editor==='projects'" class="form-grid"><label>ژانر<input v-model="form.genre" required maxlength="80"></label><label>بازی مرجع<input v-model="form.reference_game"></label></div>
   <div class="form-grid"><PersianDatePicker v-model="form.opens_at" label="آغاز فرصت / فصل" with-time/><PersianDatePicker v-model="form.closes_at" label="پایان فرصت / فصل" with-time/></div>
   <template v-if="editor==='projects'">
    <div class="form-grid"><label>حداقل مشارکت (تومان)<MoneyInput :min="10000" v-model="form.minimum" required/></label><label>ظرفیت هدف (تومان)<MoneyInput :min="10000" v-model="form.capacity" required/></label><label>کف تأمین مالی (تومان)<MoneyInput :min="10000" v-model="form.funding_floor" required/></label><label>سقف عضو (% ظرفیت)<input type="number" min="1" max="100" v-model.number="form.max_percent" required></label><label>مدت پایه برای بازی بدون نقشهٔ راه (روز)<input type="number" min="1" max="3650" v-model.number="form.duration_days" required></label><label>ریسک نسبی<select v-model="form.risk"><option v-for="(t,k) in riskLabels" :key="k" :value="k">{{t}}</option></select></label></div>
    <label>شناسنامه و توضیحات ریسک<textarea v-model="form.risk_notes" required rows="4"></textarea></label>
    </template>
   </template>
   <p v-if="editor==='projects'&&!form.id&&!levelMode" class="hint">ابتدا مشخصات بازی را ذخیره کنید. سپس وارد فهرست سطح‌ها می‌شوید و می‌توانید سطح‌ها، سؤال‌ها و گزینه‌ها را تنظیم کنید.</p>
   <template v-if="editor==='projects'&&levelMode">
    <div v-if="!levelMode" id="game-roadmap-editor" class="panel-head"><div><h3>نقشه راه بازی</h3><p>چهار مرحله پیشنهادی؛ جزئیات فنی با تیم تولید است.</p></div><button class="btn subtle" type="button" :disabled="form.roadmap.length>=30" @click="form.roadmap.push(step())"><Plus :size="17"/> افزودن مرحله</button></div>
    <div v-if="!levelMode&&!locked" class="form-grid"><label>قالب زمانی تصمیم‌ها<select @change="chooseTiming(Number($event.target.value))"><option value="" selected disabled>انتخاب قالب</option><option value="24">کوچک · ۲۴ ساعت</option><option value="48">متوسط · ۴۸ ساعت</option><option value="96">بزرگ · ۹۶ ساعت</option></select></label><button v-if="!form.id" type="button" class="btn subtle" @click="form.roadmap=templateRoadmap()">بازنشانی قالب چهارمرحله‌ای</button></div>
    <template v-for="(s,i) in form.roadmap" :key="i"><div v-if="!levelMode||i===levelIndex" class="roadmap-editor-row"><div v-if="!levelMode" class="panel-head"><b>سطح {{fa(i+3)}}</b><button class="icon-btn" type="button" :disabled="form.roadmap.length<=1" @click="form.roadmap.splice(i,1)" aria-label="حذف مرحله"><Trash2 :size="17"/></button></div><div class="form-grid"><label>عنوان مرحله<input v-model="s.title" required maxlength="150"></label><label>مدت پیش‌بینی‌شده سطح (ساعت)<input type="number" min="1" max="87600" step="1" :value="levelHours(s)" @input="changeLevelHours(s,$event)" required></label></div><label>موضوع تصمیم یا خروجی<textarea v-model="s.description" required rows="2"></textarea></label><button v-if="!s.rules" type="button" class="btn subtle" @click="s.rules=defaultRules()">تنظیم گفتگو، رأی و شرایط ورود</button><template v-if="s.rules"><label class="toggle-row"><input type="checkbox" v-model="s.rules.decision" @change="!s.rules.decision&&deleteDecisionSteps(s.rules)"> نیاز به شورای تصمیم‌گیری (در غیر این صورت گزارش خروجی)</label><DecisionFlowEditor v-if="s.rules.decision" v-model="s.rules" :disabled="locked"/><details class="level-entry-rules" @invalid.capture="$event.currentTarget.open=true"><summary>شرایط ورود و بودجه</summary><div class="form-grid"><label>استراحت (ساعت)<input v-model.number="s.rules.rest_hours" type="number" min="0" max="720" required></label><label>دروازه (ساعت)<input v-model.number="s.rules.gate_hours" type="number" min="1" max="720" required></label><label v-if="s.rules.decision&&!s.rules.decision_steps">کل زمان تصمیم (ساعت)<input v-model.number="s.rules.council_hours" type="number" min="1" max="720" required></label><label>حداقل ورود (تومان)<MoneyInput v-model="s.rules.entry_min" :min="0" :disabled="i===0" required/></label><label>مبلغ اضافه برای ورود مجدد به ازای هر مرحله از دست‌رفته (تومان)<MoneyInput v-model="s.rules.late_fee_per_stage" :min="0" required/></label></div><label class="toggle-row"><input type="checkbox" v-model="s.rules.credit_previous"> کم کردن افزایش مبلغ مرحله قبل از مبلغ لازم برای ورود</label><label class="toggle-row"><input type="checkbox" v-model="s.rules.late_return"> اجازه بازگشت مشاهده‌گر</label></details></template></div></template>
   </template>
   <label v-if="!levelMode" class="toggle-row"><input type="checkbox" v-model="form.published"> انتشار</label>
  </fieldset>
  <template v-if="editor==='projects'&&!levelMode">
   <fieldset class="form-grid">
    <legend>رسانهٔ معرفی بازی در فهرست فرصت‌ها</legend>
    <div class="form-stack">
     <label>نشانی ویدئو<input type="url" dir="ltr" :value="isUploaded(form.video_url)?'':form.video_url" @input="setMediaLink('video_url',$event.target.value)"></label>
     <CropFilePicker v-model="videoFile" :source="form.video_url" source-kind="video" :disabled="busy" label="آپلود ویدئو MP4 یا WebM" accept="video/mp4,video/webm"/>
     <div v-if="isUploaded(form.video_url)"><a :href="form.video_url" target="_blank" rel="noopener">ویدئوی ذخیره‌شده</a> <button type="button" class="btn subtle" @click="form.video_url=null">حذف ویدئو</button></div>
    </div>
    <small>در صورت انتخاب فایل و ثبت لینک برای یک رسانه، فایل استفاده می‌شود.</small>
   </fieldset>
   <label class="toggle-row"><input type="checkbox" v-model="form.paused"> توقف موقت ثبت مشارکت</label>
  </template>
  <div v-if="levelMode&&canChangePlan&&!locked&&!newLevel&&form.roadmap.length>1" class="admin-level-removal"><button v-if="!removePending" type="button" class="btn subtle" @click="removePending=true"><Trash2 :size="17"/> حذف این سطح</button><div v-else class="hint"><span>این سطح از نقشه راه حذف شود؟</span><button type="button" class="btn subtle" @click="removePending=false">انصراف از حذف</button><button type="button" class="btn primary" :disabled="busy" @click="removeLevel">تأیید حذف سطح</button></div></div>
  <div class="modal-actions"><a v-if="creatingGame" href="#/admin-market" class="btn subtle">انصراف</a><button v-else class="btn subtle" type="button" @click="levelMode?(newLevel?openLevelList():cancelLevelSettings()):editor=null">انصراف</button><button v-if="(!levelMode&&editor!=='seasons')||!locked" class="btn primary" :disabled="busy">{{newLevel?'ذخیره و ورود به سطح':levelMode?'ذخیره سطح':!form.id&&editor==='projects'?'ذخیره و ادامه به سطوح':'ذخیره اطلاعات'}}</button></div>
  <button v-if="!levelMode&&!form.published&&!locked" ref="publishSubmit" type="submit" value="publish" hidden></button>
 </form>
 </component></Teleport>
</template>

<style scoped>
.level-entry-rules{margin-top:12px;padding:12px;border:1px solid #ffffff20;border-radius:10px}.level-entry-rules summary{cursor:pointer}.level-entry-rules .form-grid{margin-top:12px}.academy-tabs,.publication-links{flex-wrap:wrap}.publication-links{margin-block:8px}
</style>

<style scoped>
.market-season-dialog{width:min(680px,calc(100vw - 24px));max-height:85dvh;margin:auto;overflow:auto;color:#f5f1e7;background:#20232d}
.market-season-dialog::backdrop{background:#090a10b8}
</style>
