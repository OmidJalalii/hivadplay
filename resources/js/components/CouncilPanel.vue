<script setup>
import {ref,computed,watch,onBeforeUnmount} from 'vue';
import {Vote,Clock3,LockKeyhole,ShieldCheck,Wallet,RefreshCw,CheckCircle2,Info} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey} from '../market';
import CouncilTimeline from './CouncilTimeline.vue';
const props=defineProps({stage:{type:Object,required:true},admin:Boolean,compact:Boolean,refreshToken:String});const emit=defineEmits(['updated','auth-error']);
const c=ref(null),error=ref(''),busy=ref(false),loaded=ref(false),clock=ref(Date.now()),choice=ref(null),amount=ref(500000),ack=ref(false),reason=ref('');let key=requestKey(),serial=0,timer;const pendingVote=ref(null),offset=ref(0);function setCouncil(value){const time=Date.parse(value?.server_now);offset.value=Number.isFinite(time)?time-Date.now():0;clock.value=Date.now()+offset.value;c.value=value;}
const labels={discussion1:'گفت‌وگو و رأی اولیه',capital1:'نوبت اول افزایش اختیاری مشارکت',settle1:'در انتظار بررسی درخواست‌های نوبت اول',discussion2:'گفت‌وگو و بررسی مجدد',capital2:'نوبت دوم افزایش اختیاری مشارکت',settle2:'در انتظار بررسی درخواست‌های نوبت دوم',locked_discussion:'گفت‌وگو؛ افزایش مشارکت بسته است',final_vote:'رأی نهایی محرمانه',final_due:'در انتظار اعلام نتیجه رأی‌گیری',runoff:'دور دوم رأی‌گیری',runoff_due:'در انتظار نتیجه دور دوم',tie_break:'رأی‌ها برابرند؛ تصمیم نهایی با هیواد است',completed:'نتیجه تثبیت‌شده',blocked:'متوقف؛ تعداد یا شرایط اعضا کافی نیست'};
const phase=computed(()=>c.value?.phase);const active=computed(()=>!props.admin&&c.value?.own_stake>0&&!c.value?.paused&&c.value?.demo);
const canVote=computed(()=>active.value&&remain.value>0&&['discussion1','capital1','discussion2','capital2','locked_discussion','final_vote','runoff'].includes(phase.value));
const round=computed(()=>phase.value==='capital1'?1:phase.value==='capital2'?2:0);
const canCapital=computed(()=>active.value&&remain.value>0&&round.value&&!c.value?.own_requests.some(r=>r.round===round.value));
const options=computed(()=>props.stage.options.filter(o=>o.approved&&(phase.value==='runoff'?c.value.runoff_options.includes(o.id):phase.value==='tie_break'?c.value.result?.tie_options?.includes(o.id):true)));
const deadline=computed(()=>{if(!c.value)return null;const idx={discussion1:0,capital1:1,discussion2:2,capital2:3,locked_discussion:4,final_vote:5}[phase.value];return phase.value==='runoff'?c.value.runoff_ends_at:idx===undefined?null:c.value.windows[idx];});
const remain=computed(()=>Math.max(0,Math.floor((new Date(deadline.value||0).getTime()-clock.value)/1000)));
const remaining=computed(()=>fa(Math.floor(remain.value/3600))+' ساعت · '+fa(Math.floor(remain.value%3600/60))+' دقیقه · '+fa(remain.value%60)+' ثانیه');
const supportOpen=computed(()=>['discussion1','capital1','discussion2','capital2','locked_discussion'].includes(phase.value));
const supportTotal=computed(()=>Object.values(c.value?.public_support||{}).reduce((s,v)=>s+Number(v||0),0));
function supportPercent(id){return supportTotal.value>0?Math.round(100*Number(c.value?.public_support?.[id]||0)/supportTotal.value):0;}
async function load(){if(busy.value)return;const id=++serial;try{const r=await api('/stages/'+props.stage.id+'/council');if(id!==serial)return;setCouncil(r.council);loaded.value=true;if(!props.admin||!choice.value)choice.value=c.value?.own_vote||null;error.value='';}catch(e){if(id===serial){error.value=e.message;emit('auth-error',e);}}}
async function action(name,body={}){if(busy.value)return;busy.value=true;serial++;error.value='';try{const path=(props.admin?'/admin':'')+'/stages/'+props.stage.id+'/council/'+name;const r=await api(path,'POST',body);setCouncil(r.council);choice.value=c.value?.own_vote||null;ack.value=false;emit('updated');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
async function selectOption(id){if(!canVote.value||busy.value||c.value?.own_vote===id)return;pendingVote.value=id;try{await action('vote',{option_id:id});}finally{pendingVote.value=null;}}
function capital(){return action('capital',{amount:amount.value,request_key:key,confirm:ack.value});}
watch(()=>props.stage.id,()=>{c.value=null;loaded.value=false;choice.value=null;error.value='';reason.value='';key=requestKey();load();},{immediate:true});
watch(()=>props.refreshToken,()=>load());
timer=setInterval(()=>{clock.value=Date.now()+offset.value;if(!busy.value&&Math.floor(clock.value/1000)%(props.compact?5:15)===0)load();},1000);onBeforeUnmount(()=>{clearInterval(timer);serial++;});
</script>
<template>
<section v-if="['awaiting_vote','voting','awaiting_delivery','completed','blocked'].includes(stage.status)&&stage.rules.decision" class="panel council-panel" :class="{'member-council':!admin}">
 <div class="panel-head"><div><div class="eyebrow"><Vote :size="18"/> {{compact?'انتخاب شما':'شورای تصمیم‌گیری'}}</div><h3>{{c?labels[phase]:'آماده آغاز شورا'}}</h3><p v-if="admin">وزن سرمایه ۶۵٪، وزن برابر ۳۰٪ و ۵٪ فقط رفع تساوی هیواد</p><p v-else>تصمیم شما بخشی از مسیر خلق بازی است.</p></div><button class="icon-btn" @click="load" aria-label="به‌روزرسانی"><RefreshCw :size="18"/></button></div>
 <div v-if="error" class="error-box" role="alert">{{error}}</div>
 <div v-if="!loaded" class="empty-state">در حال دریافت اطلاعات شورا...</div>
 <template v-else-if="!c"><button v-if="admin&&stage.status==='awaiting_vote'" class="btn primary" :disabled="busy" @click="action('start')">آغاز شورا</button><div v-else class="hint">شورا هنوز آغاز نشده است.</div></template>
 <template v-else>
  <div v-if="c.paused" class="hint"><LockKeyhole :size="18"/> پروژه متوقف است؛ ثبت رأی و عملیات مالی مجاز نیست.</div>
  <CouncilTimeline :council="c" :now="clock" :can-vote="canVote" :admin="admin" :choice-title="stage.options.find(o=>o.id===c.own_vote)?.title"/>
  <details :open="admin?true:undefined"><summary>قواعد رأی و میزان تأثیر شما</summary><p>۶۵ امتیاز بر اساس مبلغ مشارکت و ۳۰ امتیاز به‌طور برابر بین اعضای شورا تقسیم می‌شود. ۵ امتیاز هیواد فقط در صورت تساوی استفاده می‌شود.</p>
  
  <div class="academy-metrics"><div><small>اعضای واجد شرایط در آغاز شورا</small><strong>{{fa(c.seat_count)}}</strong></div><div v-if="!admin"><small>مشارکت شما</small><strong>{{fa(c.own_stake)}} تومان</strong></div><div v-if="!admin"><small>وزن رأی شما از ۱۰۰ امتیاز</small><strong>{{fa(Math.round(c.own_weight*100)/100)}}</strong></div></div>
  </details>
 
  <p v-if="!admin&&!c.own_stake" class="hint"><Info :size="17"/> در این شورا فقط می‌توانید وضعیت را ببینید. مبلغ مشارکت قبلی شما باقی می‌ماند.</p>
  <div v-if="Object.keys(c.public_support).length===0&&['final_vote','final_due','runoff','runoff_due'].includes(phase)" class="hint"><LockKeyhole :size="17"/> تا پایان رأی‌گیری نهایی، میزان رأی گزینه‌ها نمایش داده نمی‌شود.</div>
  <p v-if="canVote&&!c.own_vote" class="hp-primary-action">برای ثبت رأی، گزینه دلخواهتان را لمس کنید.</p>
  <p v-if="!admin&&supportOpen" class="vote-support-note">درصدها سهم تقریبی هر گزینه از حمایت‌های ثبت‌شده تا این لحظه‌اند، نه احتمال قطعی برنده شدن. {{supportTotal?'':'هنوز حمایت قابل نمایش ثبت نشده است.'}}</p>
  <div v-if="canVote||admin||compact&&stage.status==='voting'" class="council-options"><article v-for="o in options" :key="o.id" class="council-option" :class="{chosen:choice===o.id}"><img v-if="o.image_url" :src="o.image_url" :alt="o.title" loading="lazy"><h3>{{o.title}}</h3><p class="justify">{{o.description}}</p><small>هزینه برآوردی: {{fa(o.cost)}} تومان</small><a v-if="o.video_url" :href="o.video_url" target="_blank" rel="noopener noreferrer" class="text-btn">ویدئوی گزینه</a><div v-if="!admin&&supportOpen" class="vote-support"><div><small>حمایت فعلی</small><strong>{{supportTotal?fa(supportPercent(o.id))+'٪':'—'}}</strong></div><div class="vote-meter" role="progressbar" :aria-label="'حمایت از '+o.title" :aria-valuenow="supportPercent(o.id)" aria-valuemin="0" aria-valuemax="100"><i :style="{width:supportPercent(o.id)+'%'}"></i></div></div><details v-else-if="admin&&c.public_support[o.id]!==undefined"><summary>حمایت تقریبی اعضا</summary><small>{{fa(c.public_support[o.id])}} امتیاز</small></details><button v-if="canVote" type="button" class="vote-select" :class="{selected:c.own_vote===o.id}" :aria-pressed="c.own_vote===o.id" :disabled="busy||c.own_vote===o.id" @click="selectOption(o.id)"><component :is="c.own_vote===o.id?CheckCircle2:Vote" :size="17"/>{{pendingVote===o.id?'در حال ثبت…':c.own_vote===o.id?'انتخاب شما':'انتخاب این گزینه'}}</button><label v-else-if="admin&&phase==='tie_break'" class="answer-row"><input type="radio" v-model="choice" :value="o.id" name="council-choice"> انتخاب این گزینه</label></article></div>
  <p v-if="!admin&&c.own_vote" class="vote-saved" role="status"><CheckCircle2 :size="17"/> انتخاب شما ثبت شده است.</p>
  <details v-if="canCapital" class="council-capital"><summary>افزایش اختیاری مشارکت (محرمانه)</summary><p>مشارکت فعلی شما: {{fa(c.own_stake)}} تومان؛ سقف این درخواست: {{fa(Math.floor(c.own_stake/2))}} تومان.</p><p class="justify muted">حداکثر می‌توانید نصف مبلغ مشارکت فعلی خود درخواست افزایش بدهید. مبلغ موقتاً کنار گذاشته می‌شود. مقدار پذیرفته‌شده به ظرفیت بازی و سقف مجاز هر عضو بستگی دارد. افزایش مبلغ نتیجه رأی را تضمین نمی‌کند.</p><form class="form-stack" @submit.prevent="capital"><label>مبلغ (تومان)<input type="number" min="1" :max="Math.floor(c.own_stake/2)" v-model.number="amount" @input="key=requestKey();ack=false" required></label><label class="toggle-row"><input type="checkbox" v-model="ack"> ثبت آزمایشی و رزرو اعتبار را تأیید می‌کنم.</label><button class="btn primary" :disabled="busy||!ack||remain===0||amount<1||amount>Math.floor(c.own_stake/2)">ثبت درخواست محرمانه</button></form></details>
  <div v-for="r in c.own_requests" :key="r.round" class="hint">نوبت {{fa(r.round)}} · درخواست {{fa(r.amount)}} تومان · {{r.accepted===null?'در انتظار پردازش':'پذیرفته شده '+fa(r.accepted)+' تومان'}}</div>
  <div v-if="admin&&!c.paused" class="council-actions"><button v-if="['settle1','settle2'].includes(phase)" class="btn primary" :disabled="busy" @click="action('settle')">بررسی همه درخواست‌های افزایش مبلغ</button><button v-if="['final_due','runoff_due'].includes(phase)" class="btn primary" :disabled="busy" @click="action('finalize')">محاسبه و ثبت نتیجه نهایی</button><form v-if="phase==='tie_break'" class="form-stack" @submit.prevent="action('tie',{option_id:choice,reason})"><label>علت انتخاب در رفع تساوی<textarea v-model="reason" rows="3" required></textarea></label><button class="btn primary" :disabled="busy||!choice||!reason.trim()">ثبت رفع تساوی</button></form></div>
  <div v-if="c.result?.winner" class="academy-success"><CheckCircle2 :size="23"/> گزینه برنده: {{stage.options.find(o=>o.id===c.result.winner)?.title}} · {{c.result.hivad_tie_break?'رفع تساوی هیواد':'نتیجه رأی اعضا'}}. تیم باید گزارش اجرای تصمیم را ثبت کند.</div>
  <details v-if="c.result?.scores" class="council-result" :open="admin?true:undefined"><summary>جزئیات نتیجه ثبت‌شده</summary><div v-for="(r,oid) in c.result.scores" :key="oid" class="activity-row"><b>{{stage.options.find(o=>o.id===Number(oid))?.title}}</b><strong>{{fa(Math.round(r.score*100)/100)}} امتیاز از ۹۵</strong></div><p v-if="c.result.tie_reason" class="justify">دلیل رفع تساوی: {{c.result.tie_reason}}</p></details>
  <div v-if="phase==='blocked'" class="hint">نتیجه قطعی صادر نشده است. مشارکت قبلی حذف نمی‌شود؛ مدیریت باید درباره ادامه این مرحله تصمیم بگیرد.</div>
 </template>
</section>
</template>
