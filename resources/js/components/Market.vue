<script setup>
import {productionEstimate} from '../productionEstimate';
import {ref,computed,onMounted,onBeforeUnmount,nextTick} from 'vue';
import {Store,Wallet,Clock3,ArrowLeft,ArrowRight,ShieldCheck,LockKeyhole,Gamepad2,Info,CheckCircle2,ChevronDown,RefreshCw,Target,Users,Layers3} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey,riskLabels,marketStatuses} from '../market';
import GameCover from './GameCover.vue';
import AmountSlider from './AmountSlider.vue';
import ParticipationWelcome from './ParticipationWelcome.vue';
const emit=defineEmits(['auth-error']);
const data=ref(null),error=ref(''),notice=ref(''),busy=ref(false),season=ref(''),page=ref(1),selected=ref(null),amount=ref(0),confirm=ref(false),clock=ref(Date.now()),offset=ref(0);
let timer,attemptKey=null,loadId=0,nextExpiryCheck=0;const detailEl=ref(null),welcome=ref(null);
const refreshing=ref(false);
const projects=computed(()=>data.value?.projects?.data||[]);
const game=computed(()=>projects.value.find(g=>g.id===selected.value));
const maxAmount=computed(()=>game.value?Math.max(0,Math.min(game.value.remaining,game.value.personal_limit_remaining,game.value.solo_demo?6000000:1000000000,data.value.balances?.available_balance||0)):0);
const eligible=computed(()=>data.value?.market_access&&data.value.demo&&game.value?.status==='open'&&!game.value.personal_amount&&maxAmount.value>=game.value.minimum&&clock.value+offset.value<deadline(game.value));
const validAmount=computed(()=>eligible.value&&Number.isSafeInteger(amount.value)&&amount.value>=game.value.minimum&&amount.value<=maxAmount.value);
const giftPart=computed(()=>Math.min(Math.max(0,Number(amount.value)||0),data.value?.balances?.gift_balance||0));
async function load(){const id=++loadId;try{const q=new URLSearchParams({page:String(page.value)});if(season.value)q.set('season_id',season.value);const r=await api('/market?'+q);if(id!==loadId)return;const previous=game.value;
 data.value=r;
 if(previous&&game.value&&previous.status!==game.value.status){
  notice.value=game.value.status==='open'?'مشارکت در این بازی باز شد.':'وضعیت مشارکت بازی به‌روز شد.';
 }
 if(r.server_time)offset.value=new Date(r.server_time).getTime()-Date.now();if(selected.value&&!projects.value.some(x=>x.id===selected.value))selected.value=null;}catch(e){if(id===loadId){error.value=e.message;emit('auth-error',e);}}}
async function refreshMarket(){
 if(refreshing.value)return;
 refreshing.value=true;
 error.value='';
 try{await load();}finally{refreshing.value=false;}
}
const launch=ref(null);
const gates={published:'معرفی بازی',market_finished:'پایان مهلت یا تکمیل ظرفیت',funding:'حداقل بودجه',members:'اعضای واجد شرایط',distribution:'رعایت سقف مشارکت هر فرد',roadmap:'نقشهٔ راه'};
async function choose(p){
 launch.value=null;
 if(data.value?.market_access)api('/market/projects/'+p.id+'/readiness').then(r=>{if(selected.value===p.id)launch.value=r}).catch(()=>{});selected.value=p.id;amount.value=p.minimum;confirm.value=false;attemptKey=requestKey();error.value='';notice.value='';await nextTick();detailEl.value?.scrollIntoView({behavior:'smooth',block:'start'});}
function changeSeason(){page.value=1;selected.value=null;load();}
function deadline(p){
 const opens=p.status==='upcoming';
 return (opens?Math.max:Math.min)(Date.parse(opens?p.opens_at:p.closes_at),Date.parse(opens?p.season?.opens_at:p.season?.closes_at));
}
function countdown(p,short=false){
 if(!['open','upcoming'].includes(p.status))return marketStatuses[p.status];
 const end=deadline(p);
 if(!Number.isFinite(end))return marketStatuses[p.status];
 const seconds=Math.ceil((end-clock.value-offset.value)/1000);
 if(seconds<=0)return 'در حال بررسی وضعیت مشارکت…';
 const label=p.status==='upcoming'?'شروع مشارکت تا ':'مهلت مشارکت تا ';
 const d=Math.floor(seconds/86400),h=Math.floor(seconds%86400/3600),m=Math.floor(seconds%3600/60);
 if(short&&d)return label+fa(d)+' روز و '+fa(h)+' ساعت';
 if(short&&h)return label+fa(h)+' ساعت و '+fa(m)+' دقیقه';
 if(short&&m)return label+fa(m)+' دقیقه';
 return label+[d&&fa(d)+' روز',h&&fa(h)+' ساعت',m&&fa(m)+' دقیقه',fa(seconds%60)+' ثانیه'].filter(Boolean).join(' و ');
}
function tick(){
 clock.value=Date.now();
 if(busy.value||clock.value<nextExpiryCheck)return;
 if(projects.value.some(p=>['open','upcoming'].includes(p.status)&&deadline(p)<=clock.value+offset.value)){
  nextExpiryCheck=clock.value+10000;
  load();
 }
}
async function invest(){if(busy.value||!validAmount.value||!confirm.value)return;busy.value=true;error.value='';const p=game.value;try{const receipt=await api('/market/projects/'+p.id+'/invest','POST',{amount:amount.value,request_key:attemptKey,terms_version:p.terms_version,confirm:true});confirm.value=false;welcome.value={id:p.id,title:p.title,amount:receipt.investment?.amount,roadmap:p.roadmap||[],solo:!!p.solo_demo};}catch(e){error.value=e.message;await load();emit('auth-error',e);}finally{busy.value=false;}}
function finishWelcome(){const id=welcome.value?.id;if(!id)return;welcome.value=null;window.location.hash='#/stages?project='+id;}
onMounted(()=>{load();timer=setInterval(tick,1000);window.addEventListener('focus',tick);});
onBeforeUnmount(()=>{clearInterval(timer);window.removeEventListener('focus',tick);loadId++;});
</script>
<template>
 <div class="member-experience member-market">
 <section v-if="!game" class="academy-entry-head market-discovery"><span class="club-eyebrow" dir="ltr">HIVAD PLAY / DISCOVER</span><h1>فرصت‌های بازی‌سازی</h1><p>ایده‌ها و شرایط هر بازی را ببین.</p></section>
 <div v-if="error" class="error-box" role="alert">{{error}}</div><div v-if="notice" class="academy-success" role="status"><CheckCircle2 :size="18"/>{{notice}}</div>
 <div v-if="!data&&!error" class="panel empty-state">در حال دریافت بازی‌ها…</div>
 <template v-if="data">
  <section v-if="!game&&data.market_access" class="market-balance-card" aria-labelledby="market-balance-label">
   <div class="market-balance-main">
    <span class="market-balance-icon"><Wallet :size="23" aria-hidden="true"/></span>
    <div class="market-balance-number">
     <h2 id="market-balance-label">اعتبار قابل استفاده <small>آزمایشی</small></h2>
     <p aria-live="polite"><bdi>{{fa(data.balances?.available_balance)}}</bdi> <span>تومان</span></p>
    </div>
   </div>
   <button type="button" class="market-balance-refresh" :disabled="refreshing" :aria-busy="refreshing" aria-label="به‌روزرسانی بازی‌ها" title="به‌روزرسانی بازی‌ها و اعتبار" @click="refreshMarket"><RefreshCw :size="18" aria-hidden="true"/></button>
   <div class="market-balance-links">
    <a href="#/wallet" class="market-balance-wallet">کیف پول <ArrowLeft :size="16" aria-hidden="true"/></a>
    <a href="#/portfolio"><Gamepad2 :size="17" aria-hidden="true"/> بازی‌های من</a>
   </div>
  </section>
  <div v-if="!game" class="section-title"><div><h2>فرصت‌های فصل</h2><p>همه مبالغ و پروژه‌های اولیه نمونه و آزمایشی‌اند.</p></div><select class="season-filter" v-model="season" @change="changeSeason" aria-label="فصل"><option value="">همه فصل‌ها</option><option v-for="s in data.seasons" :key="s.id" :value="s.id">{{s.title}}</option></select></div>
  <div v-if="!game" class="game-grid"><article v-for="p in projects" :key="p.id" class="game-card" :class="{chosen:selected===p.id}"><GameCover :game="p"/><div class="game-content">
   <div class="game-badges"><span class="status-tag" :class="p.status==='open'?'success':p.status==='upcoming'?'gold':'inactive'">{{marketStatuses[p.status]}}</span><span v-if="p.personal_amount" class="status-tag gold">مشارکت شما ثبت شده</span></div>
   <h3>{{p.title}}</h3><p class="game-desc justify">{{p.description}}</p><small class="muted">ریسک نسبی: {{riskLabels[p.risk]}}</small><div class="game-meta"><div><small>حداقل مشارکت</small><b>{{fa(p.minimum)}} تومان</b></div><div><small>برآورد زمان ساخت</small><b>{{productionEstimate(p.production_estimate,p.duration_days)}}</b></div></div>
   <div class="fund-progress-label"><span>باقی‌مانده</span><strong>{{fa(p.remaining)}} تومان</strong></div>
   <div v-if="['open','upcoming'].includes(p.status)" class="game-timer"><Clock3 :size="15"/>{{countdown(p,true)}}</div><button class="btn full" :class="p.status==='open'?'primary':'subtle'" @click="choose(p)">کشف این بازی <ArrowLeft :size="17"/></button>
  </div></article></div>
  <div v-if="!game&&!projects.length" class="panel empty-state">{{season?'در این فصل بازی منتشرشده‌ای نیست.':'هنوز بازی‌ای در فصل‌های منتشرشده معرفی نشده است.'}}</div>
  <div v-if="!game&&data.projects?.last_page>1" class="pagination"><span>صفحه {{fa(page)}}</span><div><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><button class="btn subtle" :disabled="page>=data.projects.last_page" @click="page++;load()">بعدی</button></div></div>
  <section v-if="game" ref="detailEl" class="panel market-detail" style="scroll-margin-top:90px"><div class="panel-head"><div><h3>{{game.title}} · شناسنامه فرصت</h3><p>{{game.season?.title}} · {{marketStatuses[game.status]}}</p></div><button type="button" class="icon-btn back-icon" aria-label="بازگشت به فرصت‌ها" title="بازگشت به فرصت‌ها" @click="selected=null"><ArrowRight :size="23"/></button></div>
   <GameCover :game="game"/><div v-if="['open','upcoming'].includes(game.status)" class="game-timer"><Clock3 :size="15"/>{{countdown(game)}}</div><p class="justify">{{game.description}}</p><p><b>برآورد زمان ساخت</b> {{productionEstimate(game.production_estimate,game.duration_days)}}</p><p v-if="game.reference_game" class="muted justify">نمونه مرجع: {{game.reference_game}} (صرفاً برای شناخت سبک، نه تضمین موفقیت)</p><video v-if="game.video_url?.startsWith('/api/v1/market/media/')" :src="game.video_url" controls playsinline preload="metadata" class="market-intro-video" aria-label="ویدئوی معرفی بازی"/><a v-else-if="game.video_url" :href="game.video_url" target="_blank" rel="noopener noreferrer" class="btn subtle">مشاهده ویدئو معرفی</a>
   <div class="academy-metrics"><div><small>ظرفیت هدف</small><strong>{{fa(game.capacity)}} تومان</strong></div><div><small>حداقل تأمین مالی</small><strong>{{fa(game.funding_floor)}} تومان</strong></div><div><small>بیشترین مبلغ مجاز برای هر عضو</small><strong>{{fa(game.max_percent)}}٪</strong></div><div><small>میزان ریسک (تخمینی و آزمایشی)</small><strong>{{riskLabels[game.risk]}}</strong></div></div>
   <div class="hint justify"><ShieldCheck :size="18"/> {{game.risk_notes}}</div>
   <section v-if="launch?.checks" class="hp-tools"><h3>{{launch.ready?'شرایط شروع فراهم است':'پیش‌نیازهای شروع ساخت'}}</h3>
   <div class="launch-gates"><span v-for="(met,k) in launch.checks" :key="k" :class="{met}">{{met?'✓':'○'}} {{gates[k]}} <b v-if="k==='members'">{{fa(launch.eligible_members)}} از {{fa(launch.required_members)}}</b><b v-if="k==='funding'&&!met">{{fa(Math.max(0,launch.funding_floor-launch.funded))}} تومان مانده</b></span></div></section>
   <section v-if="game.roadmap?.length" class="discovery-roadmap" aria-labelledby="discovery-roadmap-title">
    <h3 id="discovery-roadmap-title">مسیر ساخت بازی</h3>
    <ol class="discovery-roadmap-list">
     <li v-for="(stage,index) in game.roadmap" :key="index" class="discovery-roadmap-step">
      <span class="discovery-roadmap-number" :aria-label="'سطح '+fa(index+3)">{{fa(index+3)}}</span>
      <details class="discovery-roadmap-card">
       <summary>
        <div class="discovery-roadmap-heading">
         <b>{{stage.title}}</b>
        </div>
        <ChevronDown class="discovery-roadmap-chevron" :size="18" aria-hidden="true"/>
       </summary>
       <div class="discovery-roadmap-content">
        <p v-if="stage.description">{{stage.description}}</p>
        <dl class="discovery-roadmap-conditions">
         <div><dt>حداقل ورود</dt><dd>{{stage.rules?.entry_min?fa(stage.rules.entry_min)+' تومان':'رایگان'}}</dd></div>
         <div><dt>نوع مرحله</dt><dd>{{stage.rules?.decision===false?'گزارش خروجی':'شورا'}}</dd></div>
        </dl>
        <ul class="discovery-roadmap-notes">
         <li>{{stage.rules?.late_return?'ورود مجدد مجاز است. مبلغ اضافه برای هر مرحله از دست‌رفته '+fa(stage.rules.late_fee_per_stage)+' تومان است.':'ورود مجدد پس از از دست دادن این مرحله مجاز نیست.'}}</li>
         <li v-if="stage.rules?.credit_previous">افزایش مشارکت قبلی از مبلغ لازم برای ورود کم می‌شود.</li>
        </ul>
       </div>
      </details>
     </li>
    </ol>
   </section>
   <div class="hint justify"><Info :size="17"/> برآورد ساخت با قطعی شدن گزینه‌های برنده به‌روز می‌شود. مهلت گفتگو و رأی‌گیری جداگانه محاسبه می‌شود. ساخت بازی تا فراهم شدن حداقل بودجه و سایر شرایط شروع نمی‌شود. قوانین تقسیم سود و بازگشت مبلغ هنوز نهایی نشده‌اند.</div>
   <div v-if="game.personal_amount" class="academy-success"><CheckCircle2 :size="19"/> مبلغ مشارکت ثبت‌شده شما: {{fa(game.personal_amount)}} تومان · <a href="#/portfolio">بازی‌های من</a></div>
   <form v-else-if="eligible" @submit.prevent="invest" class="invest-form"><h3>ثبت اولین مشارکت آزمایشی</h3><AmountSlider v-model="amount" label="مبلغ مشارکت" :min="game.minimum" :max="maxAmount" :step="100000" :disabled="busy" @change="confirm=false;attemptKey=requestKey()"/><div class="fund-progress-label"><span>حداکثر قابل ثبت اکنون</span><strong>{{fa(maxAmount)}} تومان</strong></div><div class="academy-metrics"><div><small>از اعتبار هدیه</small><strong>{{fa(giftPart)}} تومان</strong></div><div><small>از شارژ صوری</small><strong>{{fa(Math.max(0,amount-giftPart))}} تومان</strong></div><div><small>نسبت مبلغ به ظرفیت هدف</small><strong>{{fa(Math.round(10000*amount/game.capacity)/100)}}٪</strong></div></div><label class="toggle-row"><input type="checkbox" v-model="confirm"><span>نقشه راه، محدودیت‌ها، آزمایشی بودن اعتبار و ریسک پروژه را خواندم.</span></label><button class="btn primary" :disabled="!confirm||!validAmount||busy">تأیید مشارکت آزمایشی <ArrowLeft :size="18"/></button></form>
   <div v-else-if="!data.market_access" class="hint"><LockKeyhole :size="17"/> برای ثبت مشارکت، ابتدا صلاحیت عضویت را در آکادمی تکمیل کنید. <a href="#/academy" class="text-btn">آکادمی و ارزیابی</a></div>
   <div v-else class="hint"><LockKeyhole :size="17"/> {{game.status==='open'?'موجودی کیف پول یا مبلغ مجاز باقی‌مانده شما از حداقل مبلغ لازم کمتر است.':'در حال حاضر امکان ثبت مشارکت در این بازی وجود ندارد.'}} <a v-if="game.status==='open'" href="#/wallet" class="text-btn">کیف پول</a></div>
  </section>
 </template>
 <ParticipationWelcome v-if="welcome" :game="welcome" @finish="finishWelcome"/>
 </div>
</template>

<style scoped>
.market-intro-video{display:block;width:100%;max-height:360px;margin-block:12px;background:#101116;border-radius:12px}
.discovery-roadmap{margin-block:22px}
.discovery-roadmap h3{margin:0 0 14px}
.discovery-roadmap-list{list-style:none;margin:0;padding:0;display:grid;gap:9px}
.discovery-roadmap-step{position:relative;display:grid;grid-template-columns:34px minmax(0,1fr);align-items:start;gap:12px}
.discovery-roadmap-step:not(:last-child)::before{content:"";position:absolute;inset-inline-start:16px;inset-block-start:22px;inset-block-end:-23px;width:1px;background:#d4b15b45}
.discovery-roadmap-number{z-index:1;display:grid;place-items:center;width:34px;aspect-ratio:1;margin-top:10px;border:1px solid #d4b15b55;border-radius:50%;background:#282316;color:#f4cf6f;font-weight:700}
.discovery-roadmap-card{background:#ffffff05;border:1px solid #ffffff19;border-radius:12px;overflow:hidden}
.discovery-roadmap-card[open]{border-color:#d4b15b66}
.discovery-roadmap-card summary{display:flex;min-height:52px;cursor:pointer;align-items:center;gap:12px;padding:10px 14px;list-style:none}
.discovery-roadmap-card summary::-webkit-details-marker{display:none}
.discovery-roadmap-card summary:focus-visible{outline:2px solid #f4cf6f;outline-offset:-3px}
.discovery-roadmap-heading{display:flex;flex:1;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:4px 14px}
.discovery-roadmap-chevron{flex:none;opacity:.7}
.discovery-roadmap-card[open] .discovery-roadmap-chevron{transform:rotate(180deg)}
.discovery-roadmap-content{border-top:1px solid #ffffff14;padding:12px 14px}
.discovery-roadmap-content p{margin:0 0 12px;line-height:1.8}
.discovery-roadmap-conditions{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,130px),1fr));gap:8px;margin:0}
.discovery-roadmap-conditions div{background:#ffffff06;border-radius:8px;padding:8px 10px}
.discovery-roadmap-conditions dt,.discovery-roadmap-notes{color:#c1bdc7;font-size:.83rem}
.discovery-roadmap-conditions dd{margin:4px 0 0;font-weight:600}
.discovery-roadmap-notes{margin:10px 0 0;padding-inline-start:16px;line-height:1.8}
@media(max-width:520px){.discovery-roadmap-heading{display:grid}.discovery-roadmap-step{gap:8px}.discovery-roadmap-card summary{padding-inline:10px}}
.market-balance-card {
 display:grid;
 grid-template-columns:minmax(0,1fr) auto auto;
 grid-template-areas:"balance refresh links";
 align-items:center;
 gap:12px;
 padding:14px 16px;
 border:1px solid #93805459;
 border-radius:17px;
 background:radial-gradient(ellipse at right top,#57422458,transparent 66%),linear-gradient(110deg,#171a23,#242128);
 box-shadow:inset 0 1px #ffdc9820,0 6px 20px #0003;
}
.market-balance-main {grid-area:balance;display:flex;align-items:center;gap:10px;min-width:0}
.market-balance-icon {
 display:grid;place-items:center;flex:0 0 43px;height:43px;border-radius:12px;
 color:#ffdda0;background:#302518;border:1px solid #d6ae655e;box-shadow:0 0 15px #f3b34426;
}
.market-balance-number {min-width:0}
.market-balance-number h2 {display:flex;align-items:center;flex-wrap:wrap;gap:3px 7px;margin:0;color:#e4ded4;font-size:.8rem;font-weight:600}
.market-balance-number h2 small {color:#e5c38c;font-size:.67rem}
.market-balance-number p {display:flex;align-items:baseline;flex-wrap:wrap;column-gap:6px;margin:0;color:#ffe4a3;font-size:clamp(1.25rem,3.3vw,1.8rem);font-weight:800;line-height:1.4}
.market-balance-number bdi {overflow-wrap:anywhere}
.market-balance-number p span {color:#dbcaad;font-size:.78rem;font-weight:600}
.market-balance-links {grid-area:links;display:flex;gap:8px}
.market-balance-links a,.market-balance-refresh {
 display:flex;align-items:center;justify-content:center;gap:7px;min-height:44px;
 border:1px solid #ffffff26;border-radius:10px;background:#ffffff08;color:#f1ede5;
 font:inherit;font-size:.84rem;font-weight:700;text-decoration:none;
 transition:background-color .2s,border-color .2s,box-shadow .2s;
}
.market-balance-links a {padding:6px 13px}
.market-balance-links a.market-balance-wallet {background:#f4cc77;border-color:#ffde99;color:#2f2414}
.market-balance-links a:hover,.market-balance-refresh:not(:disabled):hover {border-color:#f8d490;box-shadow:0 0 16px #f3bc5233}
.market-balance-links a.market-balance-wallet:hover {background:#ffe1a3}
.market-balance-links a:focus-visible,.market-balance-refresh:focus-visible {outline:2px solid #ffe3a6;outline-offset:3px}
.market-balance-refresh {grid-area:refresh;width:44px;padding:0;cursor:pointer;color:#e6c385}
.market-balance-refresh:disabled {cursor:wait}
.market-balance-refresh[aria-busy=true] svg {animation:market-balance-spin .8s linear infinite}
@keyframes market-balance-spin {to {transform:rotate(360deg)}}
@media(max-width:600px){
 .market-balance-card {grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"balance refresh" "links links";gap:10px;padding:12px}
 .market-balance-links {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));padding-block-start:10px;border-block-start:1px solid #e9c48d26}
 .market-balance-links a {padding-inline:5px}
}
@media(prefers-reduced-motion:reduce){
 .market-balance-links a,.market-balance-refresh {transition:none}
 .market-balance-refresh[aria-busy=true] svg {animation:none}
}
</style>
