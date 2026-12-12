<script setup>
import {productionEstimate} from '../productionEstimate';
import {ref,computed,onMounted,onBeforeUnmount,nextTick} from 'vue';
import {Store,Wallet,Clock3,ArrowLeft,ArrowRight,ShieldCheck,LockKeyhole,Gamepad2,Info,CheckCircle2,RefreshCw,Target,Users,Layers3} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey,riskLabels,marketStatuses} from '../market';
import GameCover from './GameCover.vue';
import AmountSlider from './AmountSlider.vue';
import ParticipationWelcome from './ParticipationWelcome.vue';
const emit=defineEmits(['auth-error']);
const data=ref(null),error=ref(''),notice=ref(''),busy=ref(false),season=ref(''),page=ref(1),selected=ref(null),amount=ref(0),confirm=ref(false),clock=ref(Date.now()),offset=ref(0);
let timer,attemptKey=null,loadId=0;const detailEl=ref(null),welcome=ref(null);
const projects=computed(()=>data.value?.projects?.data||[]);
const game=computed(()=>projects.value.find(g=>g.id===selected.value));
const maxAmount=computed(()=>game.value?Math.max(0,Math.min(game.value.remaining,game.value.personal_limit_remaining,game.value.solo_demo?6000000:1000000000,data.value.balances?.available_balance||0)):0);
const eligible=computed(()=>data.value?.demo&&game.value?.status==='open'&&!game.value.personal_amount&&maxAmount.value>=game.value.minimum&&clock.value+offset.value<new Date(game.value.closes_at).getTime());
const validAmount=computed(()=>eligible.value&&Number.isSafeInteger(amount.value)&&amount.value>=game.value.minimum&&amount.value<=maxAmount.value);
const giftPart=computed(()=>Math.min(Math.max(0,Number(amount.value)||0),data.value?.balances?.gift_balance||0));
async function load(){const id=++loadId;try{const q=new URLSearchParams({page:String(page.value)});if(season.value)q.set('season_id',season.value);const r=await api('/market?'+q);if(id!==loadId)return;data.value=r;if(r.server_time)offset.value=new Date(r.server_time).getTime()-Date.now();if(selected.value&&!projects.value.some(x=>x.id===selected.value))selected.value=null;}catch(e){if(id===loadId){error.value=e.message;emit('auth-error',e);}}}
const launch=ref(null);
const gates={published:'معرفی بازی',market_finished:'پایان مهلت یا تکمیل ظرفیت',funding:'حداقل بودجه',members:'اعضای واجد شرایط',distribution:'رعایت سقف مشارکت هر فرد',roadmap:'نقشهٔ راه'};
async function choose(p){
 launch.value=null;
 api('/market/projects/'+p.id+'/readiness').then(r=>{if(selected.value===p.id)launch.value=r}).catch(()=>{});selected.value=p.id;amount.value=p.minimum;confirm.value=false;attemptKey=requestKey();error.value='';notice.value='';await nextTick();detailEl.value?.scrollIntoView({behavior:'smooth',block:'start'});}
function changeSeason(){page.value=1;selected.value=null;load();}
function countdown(p){if(!['open','upcoming'].includes(p.status))return marketStatuses[p.status];const end=p.status==='upcoming'?Math.max(new Date(p.opens_at).getTime(),new Date(p.season.opens_at).getTime()):Math.min(new Date(p.closes_at).getTime(),new Date(p.season.closes_at).getTime());let secs=Math.max(0,Math.floor((end-clock.value-offset.value)/1000));if(secs===0)return 'بازه پایان یافت؛ به‌روزرسانی کنید';const d=Math.floor(secs/86400),h=Math.floor(secs%86400/3600),m=Math.floor(secs%3600/60);return fa(d)+' روز · '+fa(h)+' ساعت · '+fa(m)+' دقیقه · '+fa(secs%60)+' ثانیه';}
function shortCountdown(p){const end=p.status==='upcoming'?Math.max(Date.parse(p.opens_at),Date.parse(p.season?.opens_at)):Math.min(Date.parse(p.closes_at),Date.parse(p.season?.closes_at));const minutes=Math.max(0,Math.ceil((end-clock.value-offset.value)/60000));const hours=Math.ceil(minutes/60);if(!Number.isFinite(hours))return marketStatuses[p.status];if(!minutes)return 'بازه پایان یافته؛ تازه‌سازی کنید';if(minutes<60)return (p.status==='upcoming'?'آغاز تا ':'پایان تا ')+fa(minutes)+' دقیقه';return (p.status==='upcoming'?'آغاز تا ':'پایان تا ')+(hours>=24?fa(Math.floor(hours/24))+' روز و '+fa(hours%24)+' ساعت':fa(hours)+' ساعت');}
async function invest(){if(busy.value||!validAmount.value||!confirm.value)return;busy.value=true;error.value='';const p=game.value;try{await api('/market/projects/'+p.id+'/invest','POST',{amount:amount.value,request_key:attemptKey,terms_version:p.terms_version,confirm:true});confirm.value=false;welcome.value={id:p.id,title:p.title,roadmap:p.roadmap||[],solo:!!p.solo_demo};}catch(e){error.value=e.message;await load();emit('auth-error',e);}finally{busy.value=false;}}
function finishWelcome(){const id=welcome.value?.id;if(!id)return;welcome.value=null;window.location.hash='#/stages?project='+id;}
onMounted(()=>{load();timer=setInterval(()=>clock.value=Date.now(),1000);});onBeforeUnmount(()=>clearInterval(timer));
</script>
<template>
 <div class="member-experience member-market">
 <section v-if="!game" class="academy-entry-head market-discovery"><span class="club-eyebrow" dir="ltr">HIVAD PLAY / DISCOVER</span><h1>کشف بازی‌ها</h1><p>ایده‌ها و شرایط هر بازی را ببین.</p></section>
 <div v-if="error" class="error-box" role="alert">{{error}}</div><div v-if="notice" class="academy-success" role="status"><CheckCircle2 :size="18"/>{{notice}}</div>
 <section v-if="data&&!data.market_access" class="panel market-lock"><LockKeyhole :size="46"/><h2>دسترسی بازار هنوز فعال نیست</h2><p class="muted justify">برای دیدن بازی‌ها باید پکیج مناسب بازار داشته باشید و پس از قبولی در آزمون، مدیر عضویت شما را تأیید کند.</p><a href="#/academy" class="btn primary">آکادمی و ارزیابی <ArrowLeft :size="17"/></a></section>
 <div v-if="!data&&!error" class="panel empty-state">در حال دریافت بازار...</div>
 <template v-if="data?.market_access">
  <section v-if="!game" class="market-toolbar market-wallet-strip"><div><small class="muted">اعتبار قابل استفاده آزمایشی</small><h3 class="gold-text">{{fa(data.balances.available_balance)}} تومان</h3></div><div class="market-tools"><a href="#/wallet" class="btn subtle"><Wallet :size="18"/> کیف پول</a><a href="#/portfolio" class="btn subtle">بازی‌های من</a><button class="icon-btn" aria-label="به‌روزرسانی بازار" @click="load"><RefreshCw :size="19"/></button></div></section>
  <div v-if="!game" class="section-title"><div><h2>فرصت‌های فصل</h2><p>همه مبالغ و پروژه‌های اولیه نمونه و آزمایشی‌اند.</p></div><select class="season-filter" v-model="season" @change="changeSeason" aria-label="فصل"><option value="">همه فصل‌ها</option><option v-for="s in data.seasons" :key="s.id" :value="s.id">{{s.title}}</option></select></div>
  <div v-if="!game" class="game-grid"><article v-for="p in projects" :key="p.id" class="game-card" :class="{chosen:selected===p.id}"><GameCover :game="p"/><div class="game-content">
   <div class="game-badges"><span class="status-tag" :class="p.status==='open'?'success':p.status==='upcoming'?'gold':'inactive'">{{marketStatuses[p.status]}}</span><span v-if="p.personal_amount" class="status-tag gold">مشارکت شما ثبت شده</span></div>
   <h3>{{p.title}}</h3><p class="game-desc justify">{{p.description}}</p><small class="muted">ریسک نسبی: {{riskLabels[p.risk]}}</small><div class="game-meta"><div><small>حداقل مشارکت</small><b>{{fa(p.minimum)}} تومان</b></div><div><small>برآورد زمان ساخت</small><b>{{productionEstimate(p.production_estimate,p.duration_days)}}</b></div></div>
   <div class="fund-progress-label"><span>باقی‌مانده</span><strong>{{fa(p.remaining)}} تومان</strong></div>
   <div v-if="['open','upcoming'].includes(p.status)" class="game-timer"><Clock3 :size="15"/>{{shortCountdown(p)}}</div><button class="btn full" :class="p.status==='open'?'primary':'subtle'" @click="choose(p)">کشف این بازی <ArrowLeft :size="17"/></button>
  </div></article></div>
  <div v-if="!game&&!projects.length" class="panel empty-state">فرصتی در این فصل ثبت نشده است.</div>
  <div v-if="!game&&data.projects?.last_page>1" class="pagination"><span>صفحه {{fa(page)}}</span><div><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><button class="btn subtle" :disabled="page>=data.projects.last_page" @click="page++;load()">بعدی</button></div></div>
  <section v-if="game" ref="detailEl" class="panel market-detail" style="scroll-margin-top:90px"><div class="panel-head"><div><h3>{{game.title}} · شناسنامه فرصت</h3><p>{{game.season?.title}} · {{marketStatuses[game.status]}}</p></div><button type="button" class="icon-btn back-icon" aria-label="بازگشت به بازار" title="بازگشت به بازار" @click="selected=null"><ArrowRight :size="23"/></button></div>
   <GameCover :game="game"/><div v-if="['open','upcoming'].includes(game.status)" class="game-timer"><Clock3 :size="15"/>{{countdown(game)}}</div><p class="justify">{{game.description}}</p><p><b>برآورد زمان ساخت</b> {{productionEstimate(game.production_estimate,game.duration_days)}}</p><p v-if="game.reference_game" class="muted justify">نمونه مرجع: {{game.reference_game}} (صرفاً برای شناخت سبک، نه تضمین موفقیت)</p><video v-if="game.video_url?.startsWith('/api/v1/market/media/')" :src="game.video_url" controls playsinline preload="metadata" class="market-intro-video" aria-label="ویدئوی معرفی بازی"/><a v-else-if="game.video_url" :href="game.video_url" target="_blank" rel="noopener noreferrer" class="btn subtle">مشاهده ویدئو معرفی</a>
   <div class="academy-metrics"><div><small>ظرفیت هدف</small><strong>{{fa(game.capacity)}} تومان</strong></div><div><small>حداقل تأمین مالی</small><strong>{{fa(game.funding_floor)}} تومان</strong></div><div><small>بیشترین مبلغ مجاز برای هر عضو</small><strong>{{fa(game.max_percent)}}٪</strong></div><div><small>میزان ریسک (تخمینی و آزمایشی)</small><strong>{{riskLabels[game.risk]}}</strong></div></div>
   <div class="hint justify"><ShieldCheck :size="18"/> {{game.risk_notes}}</div>
   <section v-if="launch?.checks" class="hp-tools"><h3>{{launch.ready?'شرایط شروع فراهم است':'پیش‌نیازهای شروع ساخت'}}</h3>
   <div class="launch-gates"><span v-for="(met,k) in launch.checks" :key="k" :class="{met}">{{met?'✓':'○'}} {{gates[k]}} <b v-if="k==='members'">{{fa(launch.eligible_members)}} از {{fa(launch.required_members)}}</b><b v-if="k==='funding'&&!met">{{fa(Math.max(0,launch.funding_floor-launch.funded))}} تومان مانده</b></span></div></section>
   <details class="market-roadmap-details"><summary>مسیر ساخت و شرایط مراحل</summary><div class="project-roadmap"><div v-for="(s,i) in game.roadmap" :key="i" class="roadmap-node"><span>{{fa(i+3)}}</span><div><b>{{s.title}}</b><small>{{game.production_estimate?.levels?.[i+3]?productionEstimate(game.production_estimate.levels[i+3]):fa(s.hours??Number(s.days)*24)+' ساعت'}} · {{s.description}}</small><small v-if="s.rules">استراحت {{fa(s.rules.rest_hours)}} ساعت · دروازه {{fa(s.rules.gate_hours)}} ساعت · حداقل ورود {{fa(s.rules.entry_min)}} تومان · سقف گزینه {{fa(s.rules.option_budget)}} تومان</small><small v-if="s.rules">{{s.rules.late_return?'ورود مجدد مجاز است؛ مبلغ اضافه برای هر مرحله از دست‌رفته '+fa(s.rules.late_fee_per_stage)+' تومان':'اگر مرحله‌ای را از دست بدهید، ورود مجدد مجاز نیست'}} · {{s.rules.credit_previous?'کسر افزایش قبلی':'افزایش مبلغ قبلی از مبلغ ورود کم نمی‌شود'}} · {{s.rules.decision?'شورا '+fa(s.rules.council_hours)+' ساعت':'گزارش خروجی'}}</small><small v-else>شرایط پیش‌فرض آزمایشی: ورود رایگان، استراحت ۲۴ ساعت، دروازه ۴۸ ساعت، شورا ۹۶ ساعت، بدون بازگشت دیرهنگام، سقف هزینه گزینه صفر.</small></div></div></div></details>
   <div class="hint justify"><Info :size="17"/> برآورد ساخت با قطعی شدن گزینه‌های برنده به‌روز می‌شود. مهلت گفتگو و رأی‌گیری جداگانه محاسبه می‌شود. ساخت بازی تا فراهم شدن حداقل بودجه و سایر شرایط شروع نمی‌شود. قوانین تقسیم سود و بازگشت مبلغ هنوز نهایی نشده‌اند.</div>
   <div v-if="game.personal_amount" class="academy-success"><CheckCircle2 :size="19"/> مبلغ مشارکت ثبت‌شده شما: {{fa(game.personal_amount)}} تومان · <a href="#/portfolio">بازی‌های من</a></div>
   <form v-else-if="eligible" @submit.prevent="invest" class="invest-form"><h3>ثبت اولین مشارکت آزمایشی</h3><AmountSlider v-model="amount" label="مبلغ مشارکت" :min="game.minimum" :max="maxAmount" :step="100000" :disabled="busy" @change="confirm=false;attemptKey=requestKey()"/><div class="fund-progress-label"><span>حداکثر قابل ثبت اکنون</span><strong>{{fa(maxAmount)}} تومان</strong></div><div class="academy-metrics"><div><small>از اعتبار هدیه</small><strong>{{fa(giftPart)}} تومان</strong></div><div><small>از شارژ صوری</small><strong>{{fa(Math.max(0,amount-giftPart))}} تومان</strong></div><div><small>نسبت مبلغ به ظرفیت هدف</small><strong>{{fa(Math.round(10000*amount/game.capacity)/100)}}٪</strong></div></div><label class="toggle-row"><input type="checkbox" v-model="confirm"><span>نقشه راه، محدودیت‌ها، آزمایشی بودن اعتبار و ریسک پروژه را خواندم. این مبلغ درآمد یا مالکیت قطعی ایجاد نمی‌کند.</span></label><button class="btn primary" :disabled="!confirm||!validAmount||busy">تأیید مشارکت آزمایشی <ArrowLeft :size="18"/></button></form>
   <div v-else class="hint"><LockKeyhole :size="17"/> {{game.status==='open'?'موجودی کیف پول یا مبلغ مجاز باقی‌مانده شما از حداقل مبلغ لازم کمتر است.':'در حال حاضر امکان ثبت مشارکت در این بازی وجود ندارد.'}} <a v-if="game.status==='open'" href="#/wallet" class="text-btn">کیف پول</a></div>
  </section>
 </template>
 <ParticipationWelcome v-if="welcome" :game="welcome" @finish="finishWelcome"/>
 </div>
</template>

<style scoped>
.market-intro-video{display:block;width:100%;max-height:360px;margin-block:12px;background:#101116;border-radius:12px}
</style>
