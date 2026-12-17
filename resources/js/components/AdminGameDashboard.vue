<script setup>
import {computed,onMounted,onBeforeUnmount,ref} from 'vue';
import {Activity,ArrowLeft,Clock3,Flag,MessagesSquare,RefreshCw,Users,Vote,Wallet} from 'lucide-vue-next';
import {api,dateFa,fa} from '../api';
import {marketStatuses} from '../market';

const props=defineProps({projectId:{type:Number,required:true}});
const emit=defineEmits(['auth-error']);
const data=ref(null),error=ref(''),loading=ref(false),memberPage=ref(1),clock=ref(Date.now()),offset=ref(0);
let request,poll,seconds;
const root=computed(()=>`#/admin-game?project=${props.projectId}&tool=`);
const states={
 draft:'پیش‌نویس',scheduled:'در صف',preparation:'آماده‌سازی',admission:'ورود اعضا',
 awaiting_vote:'آمادهٔ شروع شورا',voting:'شورا در جریان',awaiting_delivery:'در انتظار ثبت خروجی',
 blocked:'نیاز به بررسی',completed:'تکمیل شده',
};
const phases={
 discussion1:'گفتگو و بررسی گزینه‌ها',capital1:'افزایش مشارکت',discussion2:'گفتگوی دوم',
 capital2:'افزایش مشارکت دوم',locked_discussion:'گفتگوی نهایی',final_vote:'رأی‌گیری نهایی',
 final_due:'در حال تعیین نتیجه',runoff:'دور دوم رأی‌گیری',runoff_due:'در حال تعیین نتیجهٔ دور دوم',tie_break:'رفع تساوی',
 blocked:'نیاز به بررسی',completed:'نتیجهٔ شورا ثبت شد',
};
const eventIcons={funding:Wallet,admission:Users,stage:Flag,production:Activity,chat:MessagesSquare};
const current=computed(()=>data.value?.current);
const council=computed(()=>current.value?.council);
const stateLabel=computed(()=>{
 const live=data.value;
 if(!live)return '';
 if(live.paused)return 'بازی متوقف است';
 if(live.released_at)return 'بازی منتشر شده';
 if(current.value)return states[current.value.status]||'در جریان';
 return live.levels.length&&live.levels.every(level=>level.status==='completed')?'مراحل ساخت تکمیل شده‌اند':marketStatuses[live.market_status];
});
const timeLeft=computed(()=>{
 const end=Date.parse(current.value?.deadline);
 if(!Number.isFinite(end))return null;
 const left=Math.max(0,Math.ceil((end-clock.value-offset.value)/1000));
 if(!left)return 'مهلت پایان یافته';
 const days=Math.floor(left/86400),hours=Math.floor(left/3600)%24,minutes=Math.floor(left/60)%60;
 return (days?fa(days)+' روز · ':'')+[hours,minutes,left%60].map(value=>fa(value).padStart(2,'۰')).join(':');
});
const percent=computed(()=>{
 const funding=data.value?.funding;
 return funding?.capacity?Math.min(100,Math.round(100*funding.total/funding.capacity)):0;
});
const phaseLabel=computed(()=>{
 const phase=council.value?.phase;
 return council.value?.title||phases[phase]||(/^settle\d+$/.test(phase||'')?'تسویهٔ مشارکت':null);
});
const channels=computed(()=>[
 {label:'گفتگو',open:council.value?.chat_open,icon:MessagesSquare},
 {label:'رأی‌گیری',open:council.value?.vote_open,icon:Vote},
 {label:'افزایش مشارکت',open:council.value?.capital_open,icon:Wallet},
]);

async function load(replace=false){
 if(loading.value&&!replace)return;
 request?.abort();
 const controller=new AbortController();
 request=controller;
 loading.value=true;
 try{
  const result=await api('/admin/games/'+props.projectId+'/live?member_page='+memberPage.value,'GET',undefined,controller.signal);
  if(request!==controller)return;
  if(result.current?.position!==data.value?.current?.position&&memberPage.value!==1){memberPage.value=1;return load(true);}
  data.value=result;
  clock.value=Date.now();
  offset.value=Date.parse(result.server_now)-clock.value;
  error.value='';
 }catch(e){
  if(controller.signal.aborted)return;
  error.value=e.message;
  emit('auth-error',e);
 }finally{if(request===controller)loading.value=false;}
}
function setPage(page){memberPage.value=page;load(true);}
function refreshVisible(){if(!document.hidden)load();}
onMounted(()=>{
 load();
 poll=setInterval(refreshVisible,5000);
 seconds=setInterval(()=>{if(!document.hidden)clock.value=Date.now();},1000);
 document.addEventListener('visibilitychange',refreshVisible);
});
onBeforeUnmount(()=>{
 request?.abort();
 clearInterval(poll);clearInterval(seconds);
 document.removeEventListener('visibilitychange',refreshVisible);
});
</script>

<template>
 <section class="admin-live-board" aria-label="داشبورد مدیریت بازی">
  <header class="live-heading">
   <div><h2><Activity :size="22" aria-hidden="true"/> داشبورد مدیریت بازی</h2>
    <small v-if="data">آخرین به‌روزرسانی {{dateFa(data.server_now)}}</small>
   </div>
   <div class="inline-actions">
    <span v-if="data&&!error" class="live-tag"><i aria-hidden="true"></i> به‌روزرسانی هر ۵ ثانیه</span>
    <button type="button" class="icon-btn live-refresh" :aria-busy="loading" aria-label="به‌روزرسانی داشبورد" :disabled="loading" @click="load()"><RefreshCw :size="19" aria-hidden="true"/></button>
   </div>
  </header>
  <div v-if="error" class="error-box" role="alert">{{data?'آخرین اطلاعات دریافت‌شده نمایش داده می‌شود. ':''}}{{error}}</div>
  <p v-if="!data&&!error" class="panel empty-state" role="status">در حال دریافت وضعیت بازی…</p>
  <template v-if="data">
   <div v-if="data.workshop?.source_id||data.workshop?.latest_run_id" class="live-workshop">
    <div>
     <b>{{data.workshop.source_id?'داشبورد اجرای آزمایشی':'داشبورد بازی اصلی'}}</b>
     <small v-if="data.workshop.latest_run_id">اعضا و فعالیت‌های آزمایشی در داشبورد اجرای آزمایشی دیده می‌شوند.</small>
    </div>
    <a v-if="data.workshop.source_id" :href="'#/admin-game?project='+data.workshop.source_id+'&tool=workshop'" class="btn subtle">بازگشت به پنل آزمایش <ArrowLeft :size="15" aria-hidden="true"/></a>
    <a v-else :href="'#/admin-game?project='+data.workshop.latest_run_id+'&tool=dashboard'" class="btn subtle">مشاهدهٔ اجرای آزمایشی <ArrowLeft :size="15" aria-hidden="true"/></a>
   </div>
   <div class="live-grid">
    <section class="panel live-status">
     <span class="live-kicker"><Flag :size="16" aria-hidden="true"/> وضعیت فعلی</span>
     <h3>{{stateLabel}}</h3>
     <div v-if="current" class="live-current">
      <a :href="root+'stages&level='+current.position+'&section=execution'">سطح {{fa(current.position)}} · {{current.title}} <ArrowLeft :size="15" aria-hidden="true"/></a>
      <p v-if="phaseLabel" class="live-phase">{{phaseLabel}}</p>
      <p v-if="timeLeft" class="live-time"><Clock3 :size="16" aria-hidden="true"/><bdi>{{timeLeft}}</bdi></p>
      <small v-if="current.deadline">پایان مهلت {{dateFa(current.deadline)}}</small>
      <p v-if="current.admission">ورود واجد شرایط <b>{{fa(current.admission.qualified)}} از {{fa(current.admission.required)}}</b>
       <small v-if="!current.admission.distribution_ok&&current.admission.qualified"> · شرط سقف سهم هنوز برقرار نیست</small>
      </p>
      <template v-if="council">
       <div class="live-channels"><span v-for="item in channels" :key="item.label" :data-open="item.open&&!data.paused">
        <component :is="item.icon" :size="15" aria-hidden="true"/> {{item.label}} · {{item.open&&!data.paused?'باز':'بسته'}}
       </span></div>
       <small>{{fa(council.voters)}} از {{fa(council.seats)}} عضو شورا در این دور رأی داده‌اند</small>
      </template>
     </div>
     <ol v-if="data.levels.length" class="live-levels">
      <li v-for="level in data.levels" :key="level.position" :data-state="level.status" :aria-current="current?.position===level.position?'step':undefined">
       <a :href="root+'stages&level='+level.position+'&section=execution'"><span>{{fa(level.position)}} · {{level.title}}</span><small>{{states[level.status]}}</small></a>
      </li>
     </ol>
    </section>
    <section class="panel live-funding">
     <span class="live-kicker"><Wallet :size="16" aria-hidden="true"/> مشارکت ثبت‌شده</span>
     <h3><bdi>{{fa(data.funding.total)}}</bdi> <small>تومان</small></h3>
     <small>ظرفیت {{fa(data.funding.capacity)}} تومان</small>
     <progress :value="percent" max="100" aria-label="درصد ظرفیت استفاده‌شده">{{fa(percent)}}٪</progress>
     <dl>
      <div><dt>افزایش مشارکت</dt><dd>{{fa(data.funding.increases)}} تومان</dd></div>
      <div><dt>مشارکت‌کنندگان بازی</dt><dd>{{fa(data.funding.investors)}} نفر</dd></div>
      <div><dt>کف تأمین مالی</dt><dd>{{fa(data.funding.floor)}} تومان</dd></div>
     </dl>
     <a :href="root+'finance'" class="live-link">امور مالی بازی <ArrowLeft :size="15" aria-hidden="true"/></a>
    </section>
   </div>
   <div class="live-grid">
    <section class="panel live-people" aria-label="اعضای سطح جاری">
     <h3><Users :size="19" aria-hidden="true"/> اعضای سطح جاری</h3>
     <p v-if="current"><b>{{fa(current.active)}}</b> واردشده · <b>{{fa(current.observers)}}</b> مشاهده‌گر</p>
     <ul v-if="data.members?.data.length" class="live-people-list">
      <li v-for="member in data.members.data" :key="member.id">
       <div><a :href="'#/admin-member?member='+member.id">{{member.name}}</a><small v-if="member.joined_at">{{dateFa(member.joined_at)}}</small></div>
       <div><span>{{member.status==='active'?'وارد شده':'مشاهده‌گر'}}</span><small v-if="member.entry_amount">{{fa(member.entry_amount)}} تومان ورود</small></div>
      </li>
     </ul>
     <p v-else class="muted">هنوز عضوی برای سطح جاری ثبت نشده است.</p>
     <nav v-if="data.members?.last_page>1" class="live-pagination" aria-label="صفحات اعضای سطح">
      <button type="button" class="btn subtle" :disabled="loading||memberPage===1" @click="setPage(memberPage-1)">قبلی</button>
      <small>صفحه {{fa(memberPage)}} از {{fa(data.members.last_page)}}</small>
      <button type="button" class="btn subtle" :disabled="loading||memberPage>=data.members.last_page" @click="setPage(memberPage+1)">بعدی</button>
     </nav>
    </section>
    <section class="panel live-events" aria-label="آخرین رویدادها">
     <h3><Activity :size="19" aria-hidden="true"/> آخرین رویدادها</h3>
     <TransitionGroup v-if="data.events.length" name="live-event" tag="ul">
      <li v-for="event in data.events" :key="event.id">
       <span class="live-event-icon"><component :is="eventIcons[event.type]" :size="16" aria-hidden="true"/></span>
       <div><b>{{event.title}}</b><small v-if="event.actor||event.level">{{[event.actor,event.level].filter(Boolean).join(' · ')}}</small>
        <small v-if="event.amount">{{fa(event.amount)}} تومان</small></div>
       <time :datetime="event.at">{{dateFa(event.at)}}</time>
      </li>
     </TransitionGroup>
     <p v-else class="muted">هنوز رویدادی ثبت نشده است.</p>
    </section>
   </div>
  </template>
 </section>
</template>

<style scoped>
.admin-live-board,.live-current,.live-levels,.live-funding dl {display:grid;gap:10px}
.live-heading,.live-heading h2,.live-kicker,.live-time,.live-link,.live-current a,
.live-people h3,.live-events h3,.live-pagination {display:flex;align-items:center;gap:8px}
.live-heading {justify-content:space-between;flex-wrap:wrap}
.live-workshop {display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:9px 12px;border:1px solid #edd08645;border-radius:9px}
.live-workshop small {display:block;color:#bcbec9;font-size:.77rem}
.live-heading h2,.live-people h3,.live-events h3 {margin:0;color:#f2d58b}
.live-heading small,.live-current small,.live-levels small,.live-people-list small,.live-events small,.live-events time {color:#bcbec9;font-size:.75rem}
.live-tag {display:inline-flex;align-items:center;gap:7px;color:#a6ecd4;font-size:.76rem}
.live-tag i {width:7px;height:7px;border-radius:50%;background:#8affd6;box-shadow:0 0 10px #75ffce76}
.live-refresh[aria-busy=true] svg {animation:live-spin .8s linear infinite}
.live-grid {display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px}
.live-grid>.panel {min-width:0;margin:0}
.live-status,.live-funding {background:radial-gradient(ellipse at top right,#b38b3024,transparent 65%),#1c1e26}
.live-status h3,.live-funding h3 {margin:7px 0;color:#ffe1a0}
.live-funding h3 {font-size:clamp(1.35rem,3vw,1.9rem);overflow-wrap:anywhere}
.live-funding h3 small {font-size:.8rem}
.live-funding>small,.live-kicker,.live-link,.live-current a,.live-time {color:#f2d58b}
.live-current p,.live-people p {margin:0}
.live-people p {margin-block:8px}
.live-time bdi {font-variant-numeric:tabular-nums}
.live-channels {display:flex;gap:6px;flex-wrap:wrap}
.live-channels span {display:inline-flex;align-items:center;gap:4px;padding:4px 7px;border:1px solid #ffffff25;border-radius:7px;color:#ced0d9;font-size:.72rem}
.live-channels [data-open=true] {color:#b1f1dc;border-color:#8effca54;background:#8effca10}
.live-levels,.live-people-list,.live-events ul {margin:10px 0 0;padding:0;list-style:none;max-height:22rem;overflow:auto}
.live-levels {gap:4px}
.live-levels a,.live-people-list li,.live-funding dl>div {display:flex;align-items:center;justify-content:space-between;gap:8px}
.live-levels a {padding:6px 8px;border:1px solid #ffffff1a;border-radius:7px}
.live-levels [aria-current=step] a {border-color:#f5ce7579;color:#ffe2a0}
.live-funding progress {display:block;width:100%;height:8px;margin-block:7px 14px;accent-color:#f3cb74}
.live-funding dd {margin:0;font-weight:700;text-align:end}
.live-funding dt {color:#c3c6d2}
.live-people-list li,.live-events li {padding:8px 0;border-block-end:1px solid #ffffff17;font-size:.83rem}
.live-people-list li>div,.live-events li>div {display:grid;gap:3px;min-width:0;overflow-wrap:anywhere}
.live-people-list li>div:last-child {text-align:end}
.live-events li {display:grid;grid-template-columns:30px minmax(0,1fr) auto;align-items:start;gap:7px}
.live-event-icon {display:grid;place-items:center;width:29px;height:29px;border-radius:8px;color:#edce83;background:#edce8319}
.live-pagination {justify-content:space-between;margin-block-start:8px}
@keyframes live-spin {to {transform:rotate(360deg)}}
.live-event-enter-active {transition:opacity .38s,transform .38s}
.live-event-enter-from {opacity:0;transform:translateY(-5px)}
@media(max-width:760px){.live-grid{grid-template-columns:minmax(0,1fr)}}
@media(max-width:480px){.live-events li{grid-template-columns:30px minmax(0,1fr)}.live-events time{grid-column:2}}
@media(prefers-reduced-motion:reduce){.live-refresh[aria-busy=true] svg{animation:none}.live-event-enter-active{transition:none}}
</style>
