<script setup>
import {ref,computed,onMounted,nextTick} from 'vue';
import {Store,Gamepad2,CalendarDays,Users,Wallet,Plus,Pencil,RefreshCw,X,Layers3,Trash2,CheckCircle2,ShieldCheck,ChartPie} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {artLabels,riskLabels,marketStatuses} from '../market';
import GameCover from './GameCover.vue';
const emit=defineEmits(['auth-error']);
const data=ref(null),tab=ref('projects'),error=ref(''),notice=ref(''),busy=ref(false),editor=ref(null),form=ref({}),editEl=ref(null),page=ref(1);
const tabs=[{id:'projects',label:'بازی‌ها و فرصت‌ها',icon:Gamepad2},{id:'seasons',label:'فصل‌ها',icon:CalendarDays},{id:'investments',label:'مشارکت‌ها',icon:Users}];
const stats=computed(()=>[{label:'کل پروژه‌ها',value:data.value?.stats.projects,icon:Gamepad2},{label:'فرصت باز',value:data.value?.stats.open,icon:Store},{label:'مشارکت‌کنندگان',value:data.value?.stats.investors,icon:Users},{label:'تأمین‌شده آزمایشی (تومان)',value:data.value?.stats.funded,icon:Wallet}]);
const locked=computed(()=>editor.value==='projects'&&Number(form.value.funded||0)>0);
const localTime=v=>{if(!v)return '';const d=new Date(v);if(Number.isNaN(d.getTime()))return '';const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Tehran',year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23'}).formatToParts(d);const m=Object.fromEntries(parts.map(x=>[x.type,x.value]));return m.year+'-'+m.month+'-'+m.day+'T'+m.hour+':'+m.minute+':'+m.second;};
const datePayload=v=>v?v+(v.length===16?':00':'')+'+03:30':null;
function clone(v){return JSON.parse(JSON.stringify(v));}
function defaultRules(){return {rest_hours:24,gate_hours:48,council_hours:96,entry_min:0,credit_previous:true,late_return:false,late_fee_per_stage:0,option_budget:0,decision:true};}
function step(){return {title:'',days:4,description:'',rules:defaultRules()};}
async function load(){try{data.value=await api('/admin/market?page='+page.value);}catch(e){error.value=e.message;emit('auth-error',e);}}
function changeTab(t){tab.value=t;editor.value=null;error.value='';}
async function edit(row=null){
 if(tab.value==='investments')return;editor.value=tab.value;error.value='';
 const season=data.value?.seasons?.[0];const start=localTime(new Date()),end=localTime(new Date(Date.now()+7*86400000));
 if(row){form.value=clone(row);form.value.opens_at=localTime(row.opens_at);form.value.closes_at=localTime(row.closes_at);}
 else if(tab.value==='seasons')form.value={title:'',description:'',opens_at:start,closes_at:localTime(new Date(Date.now()+90*86400000)),published:false};
 else form.value={season_id:season?.id||'',title:'',genre:'',description:'',reference_game:'',cover_url:'',video_url:'',art:'puzzle',minimum:1000000,capacity:30000000,funding_floor:10000000,max_percent:15,duration_days:45,risk:'medium',risk_notes:'',roadmap:[step()],opens_at:season?localTime(season.opens_at):start,closes_at:season?localTime(season.closes_at):end,published:false,paused:false};
 await nextTick();editEl.value?.scrollIntoView({behavior:'smooth',block:'start'});
}
function seasonChanged(){const s=data.value?.seasons.find(s=>s.id===Number(form.value.season_id));if(s){form.value.opens_at=localTime(s.opens_at);form.value.closes_at=localTime(s.closes_at);}}
async function save(){
 if(busy.value)return;busy.value=true;error.value='';notice.value='';
 const v=form.value;const keys=editor.value==='seasons'?['title','description','opens_at','closes_at','published']:['season_id','title','genre','description','reference_game','cover_url','video_url','art','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','opens_at','closes_at','published','paused'];
 const body=Object.fromEntries(keys.map(k=>[k,v[k]]));
 body.opens_at=datePayload(v.opens_at);body.closes_at=datePayload(v.closes_at);
 if(editor.value==='projects'){for(const k of ['season_id','minimum','capacity','funding_floor','max_percent','duration_days'])body[k]=Number(body[k]);for(const k of ['cover_url','video_url','reference_game'])body[k]=body[k]||null;body.roadmap=body.roadmap.map(s=>({...s,days:Number(s.days)}));}
 try{await api('/admin/market/'+editor.value+(v.id?'/'+v.id:''),v.id?'PUT':'POST',body);notice.value='اطلاعات ذخیره شد.';editor.value=null;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}
}
onMounted(load);
</script>
<template>
 <section class="academy-banner"><div><div class="eyebrow"><Store :size="18"/> HIVAD PLAY / MARKET CONTROL</div><h2>مدیریت <span>بازار بازی‌ها</span></h2><p class="justify">فصل‌ها، شناسنامه پروژه، ظرفیت، زمان‌بندی و مسیر از پیش اعلام‌شده بازی‌ها را مدیریت کنید.</p></div><div class="academy-emblem"><Gamepad2 :size="56"/></div></section>
 <div v-if="error" class="error-box" role="alert">{{error}}</div><div v-if="notice" class="academy-success"><CheckCircle2 :size="18"/>{{notice}}</div>
 <div class="stat-grid"><div v-for="s in stats" :key="s.label" class="stat-card"><div class="stat-icon gold"><component :is="s.icon" :size="21"/></div><div><small>{{s.label}}</small><strong class="small-stat">{{data?fa(s.value):'—'}}</strong></div></div></div>
 <section class="panel" v-if="data"><div class="panel-head"><div><h3>تأمین مالی پروژه‌ها</h3><p>جمع مبالغ ثبت‌شده نسبت به ظرفیت هر پروژه؛ صرفاً آزمایشی</p></div><ChartPie :size="22"/></div><div v-for="g in data.projects" :key="g.id" class="admin-fund-row"><div><b>{{g.title}}</b><small>{{fa(g.funded)}} از {{fa(g.capacity)}} تومان</small></div><div class="academy-progress"><i :style="{width:Math.min(100,g.funded_percent)+'%'}"></i></div><strong>{{fa(g.funded_percent)}}٪</strong></div></section>
 <section class="panel"><div class="academy-tabs"><button v-for="t in tabs" :key="t.id" class="academy-tab" :class="{selected:tab===t.id}" @click="changeTab(t.id)"><component :is="t.icon" :size="18"/>{{t.label}}</button></div>
 <div class="panel-head"><div><h3>{{tabs.find(t=>t.id===tab)?.label}}</h3><p>پس از ثبت اولین مشارکت، شرایط اصلی بازی قابل تغییر نیست. هنوز می‌توانید بازی را متوقف کنید یا تصاویر و ویدئو را تغییر دهید.</p></div><div class="inline-actions"><button class="icon-btn" aria-label="به‌روزرسانی" @click="load"><RefreshCw :size="18"/></button><button v-if="tab!=='investments'" class="btn primary" @click="edit()"><Plus :size="17"/> افزودن</button></div></div>
 <template v-if="tab==='projects'"><div class="admin-game-grid"><article v-for="g in data?.projects||[]" :key="g.id" class="admin-game"><GameCover :game="g"/><div class="game-content"><div class="game-badges"><span class="status-tag gold">{{marketStatuses[g.status]}}</span><span v-if="g.funded" class="status-tag inactive">شرایط قفل</span></div><h3>{{g.title}}</h3><p class="muted">{{g.season?.title}} · {{fa(g.capacity)}} تومان</p><small>{{dateFa(g.opens_at)}} تا {{dateFa(g.closes_at)}}</small><button class="btn subtle full" @click="edit(g)"><Pencil :size="17"/> ویرایش پروژه</button></div></article></div><div v-if="!data?.projects?.length" class="empty-state">پروژه‌ای ثبت نشده است.</div></template>
 <template v-else-if="tab==='seasons'"><article v-for="s in data?.seasons||[]" :key="s.id" class="academy-admin-row"><div><b>{{s.title}}</b><small>{{dateFa(s.opens_at)}} تا {{dateFa(s.closes_at)}}</small></div><span class="status-tag" :class="s.published?'success':'inactive'">{{s.published?'منتشر شده':'پیش‌نویس'}}</span><button class="icon-btn edit-btn" @click="edit(s)" aria-label="ویرایش فصل"><Pencil :size="18"/></button></article></template>
 <template v-else><article v-for="i in data?.investments?.data||[]" :key="i.id" class="academy-admin-row"><div><b>{{i.name}} · {{i.project_title}}</b><small>{{i.mobile}} · {{dateFa(i.created_at)}} · هدیه {{fa(i.gift_used)}} / شارژ {{fa(i.cash_used)}}</small></div><strong>{{fa(i.amount)}} تومان</strong><span class="status-tag gold">آزمایشی</span></article><div v-if="!data?.investments?.data?.length" class="empty-state">هنوز مشارکتی ثبت نشده است.</div><div v-if="data?.investments?.last_page>1" class="pagination"><span>صفحه {{fa(page)}}</span><div><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><button class="btn subtle" :disabled="page>=data.investments.last_page" @click="page++;load()">بعدی</button></div></div></template>
 </section>
 <section v-if="editor" ref="editEl" class="panel academy-editor market-editor"><div class="panel-head"><div><h3>{{form.id?'ویرایش':'تعریف'}} {{editor==='seasons'?'فصل':'فرصت بازی'}}</h3><p>تاریخ ورودی بر اساس ساعت ایران (میلادی) و نمایش عمومی شمسی است.</p></div><button class="icon-btn" aria-label="بستن" @click="editor=null"><X :size="21"/></button></div>
 <form class="form-stack" @submit.prevent="save">
  <div v-if="locked" class="hint"><ShieldCheck :size="18"/> پروژه دارای مشارکت است؛ فیلدهای قراردادی قفل هستند.</div>
  <fieldset :disabled="locked" class="market-fieldset">
   <label v-if="editor==='projects'">فصل<select v-model.number="form.season_id" required @change="seasonChanged"><option disabled value="">انتخاب فصل</option><option v-for="s in data?.seasons||[]" :key="s.id" :value="s.id">{{s.title}}</option></select></label>
   <label>عنوان<input v-model="form.title" required maxlength="120"></label>
   <label>توضیحات<textarea v-model="form.description" required rows="4"></textarea></label>
   <div v-if="editor==='projects'" class="form-grid"><label>ژانر<input v-model="form.genre" required maxlength="80"></label><label>بازی مرجع<input v-model="form.reference_game"></label></div>
   <div class="form-grid"><label>آغاز فرصت / فصل<input type="datetime-local" v-model="form.opens_at" step="1" required dir="ltr"></label><label>پایان فرصت / فصل<input type="datetime-local" v-model="form.closes_at" step="1" required dir="ltr"></label></div>
   <template v-if="editor==='projects'">
    <div class="form-grid"><label>حداقل مشارکت (تومان)<input type="number" min="10000" v-model.number="form.minimum" required></label><label>ظرفیت هدف (تومان)<input type="number" min="10000" v-model.number="form.capacity" required></label><label>کف تأمین مالی (تومان)<input type="number" min="10000" v-model.number="form.funding_floor" required></label><label>سقف عضو (% ظرفیت)<input type="number" min="1" max="100" v-model.number="form.max_percent" required></label><label>مدت تولید (روز)<input type="number" min="1" max="3650" v-model.number="form.duration_days" required></label><label>ریسک نسبی<select v-model="form.risk"><option v-for="(t,k) in riskLabels" :key="k" :value="k">{{t}}</option></select></label></div>
    <label>شناسنامه و توضیحات ریسک<textarea v-model="form.risk_notes" required rows="4"></textarea></label>
    <div class="panel-head"><div><h3>نقشه راه اختصاصی</h3><p>سطح سوم به بعد؛ تعداد مراحل آزاد است.</p></div><button class="btn subtle" type="button" :disabled="form.roadmap.length>=30" @click="form.roadmap.push(step())"><Plus :size="17"/> مرحله</button></div>
    <div v-for="(s,i) in form.roadmap" :key="i" class="roadmap-editor-row"><div class="panel-head"><b>سطح {{fa(i+3)}}</b><button class="icon-btn" type="button" :disabled="form.roadmap.length<=1" @click="form.roadmap.splice(i,1)" aria-label="حذف مرحله"><Trash2 :size="17"/></button></div><div class="form-grid"><label>عنوان مرحله<input v-model="s.title" required maxlength="150"></label><label>روز<input type="number" min="1" max="3650" v-model.number="s.days" required></label></div><label>موضوع تصمیم یا خروجی<textarea v-model="s.description" required rows="2"></textarea></label><button v-if="!s.rules" type="button" class="btn subtle" @click="s.rules=defaultRules()">تعریف قواعد اختصاصی</button><template v-if="s.rules"><div class="form-grid"><label>استراحت (ساعت)<input v-model.number="s.rules.rest_hours" type="number" min="0" max="720" required></label><label>دروازه (ساعت)<input v-model.number="s.rules.gate_hours" type="number" min="1" max="720" required></label><label>زمان شورا (ساعت)<input v-model.number="s.rules.council_hours" type="number" min="1" max="720" required></label><label>حداقل ورود (تومان)<input v-model.number="s.rules.entry_min" type="number" min="0" :disabled="i===0" required></label><label>سقف هزینه مرحله (تومان)<input v-model.number="s.rules.option_budget" type="number" min="0" required></label><label>مبلغ اضافه برای ورود مجدد به ازای هر مرحله از دست‌رفته (تومان)<input v-model.number="s.rules.late_fee_per_stage" type="number" min="0" required></label></div><label class="toggle-row"><input type="checkbox" v-model="s.rules.credit_previous"> کم کردن افزایش مبلغ مرحله قبل از مبلغ لازم برای ورود</label><label class="toggle-row"><input type="checkbox" v-model="s.rules.late_return"> اجازه بازگشت مشاهده‌گر</label><label class="toggle-row"><input type="checkbox" v-model="s.rules.decision"> نیاز به شورای تصمیم‌گیری (در غیر این صورت گزارش خروجی)</label></template></div>
   </template>
   <label class="toggle-row"><input type="checkbox" v-model="form.published"> انتشار</label>
  </fieldset>
  <template v-if="editor==='projects'"><div class="form-grid"><label>طرح کاور پیش‌فرض<select v-model="form.art"><option v-for="(t,k) in artLabels" :key="k" :value="k">{{t}}</option></select></label><label>لینک تصویر HTTPS (اختیاری)<input type="url" dir="ltr" v-model="form.cover_url"></label></div><label>لینک ویدئو HTTPS (اختیاری)<input type="url" dir="ltr" v-model="form.video_url"></label><label class="toggle-row"><input type="checkbox" v-model="form.paused"> توقف موقت ثبت مشارکت</label></template>
  <div class="modal-actions"><button class="btn subtle" type="button" @click="editor=null">انصراف</button><button class="btn primary" :disabled="busy">ذخیره اطلاعات</button></div>
 </form>
 </section>
</template>
