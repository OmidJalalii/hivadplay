<script setup>
import {ref,computed,onMounted,onBeforeUnmount} from 'vue';
import {Store,Wallet,Clock3,ArrowLeft,ShieldCheck,LockKeyhole,Gamepad2,Info,CheckCircle2,RefreshCw,Target,Users,Layers3} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey,riskLabels,marketStatuses} from '../market';
import GameCover from './GameCover.vue';
const emit=defineEmits(['auth-error']);
const data=ref(null),error=ref(''),notice=ref(''),busy=ref(false),season=ref(''),page=ref(1),selected=ref(null),amount=ref(0),confirm=ref(false),clock=ref(Date.now()),offset=ref(0);
let timer,attemptKey=null,loadId=0;
const projects=computed(()=>data.value?.projects?.data||[]);
const game=computed(()=>projects.value.find(g=>g.id===selected.value));
const maxAmount=computed(()=>game.value?Math.max(0,Math.min(game.value.remaining,game.value.personal_limit_remaining,data.value.balances?.available_balance||0)):0);
const eligible=computed(()=>data.value?.demo&&game.value?.status==='open'&&!game.value.personal_amount&&maxAmount.value>=game.value.minimum&&clock.value+offset.value<new Date(game.value.closes_at).getTime());
const validAmount=computed(()=>eligible.value&&Number.isSafeInteger(amount.value)&&amount.value>=game.value.minimum&&amount.value<=maxAmount.value);
const giftPart=computed(()=>Math.min(Math.max(0,Number(amount.value)||0),data.value?.balances?.gift_balance||0));
async function load(){const id=++loadId;try{const q=new URLSearchParams({page:String(page.value)});if(season.value)q.set('season_id',season.value);const r=await api('/market?'+q);if(id!==loadId)return;data.value=r;if(r.server_time)offset.value=new Date(r.server_time).getTime()-Date.now();if(selected.value&&!projects.value.some(x=>x.id===selected.value))selected.value=null;}catch(e){if(id===loadId){error.value=e.message;emit('auth-error',e);}}}
function choose(p){selected.value=p.id;amount.value=p.minimum;confirm.value=false;attemptKey=requestKey();error.value='';notice.value='';}
function changeSeason(){page.value=1;selected.value=null;load();}
function countdown(p){if(!['open','upcoming'].includes(p.status))return marketStatuses[p.status];const end=p.status==='upcoming'?Math.max(new Date(p.opens_at).getTime(),new Date(p.season.opens_at).getTime()):Math.min(new Date(p.closes_at).getTime(),new Date(p.season.closes_at).getTime());let secs=Math.max(0,Math.floor((end-clock.value-offset.value)/1000));if(secs===0)return 'بازه پایان یافت؛ به‌روزرسانی کنید';const d=Math.floor(secs/86400),h=Math.floor(secs%86400/3600),m=Math.floor(secs%3600/60);return fa(d)+' روز · '+fa(h)+' ساعت · '+fa(m)+' دقیقه · '+fa(secs%60)+' ثانیه';}
async function invest(){if(busy.value||!validAmount.value||!confirm.value)return;busy.value=true;error.value='';const p=game.value;try{await api('/market/projects/'+p.id+'/invest','POST',{amount:amount.value,request_key:attemptKey,terms_version:p.terms_version,confirm:true});notice.value='مشارکت آزمایشی شما ثبت شد؛ از بازی‌های من مسیر پروژه را دنبال کنید.';confirm.value=false;await load();}catch(e){error.value=e.message;await load();emit('auth-error',e);}finally{busy.value=false;}}
onMounted(()=>{load();timer=setInterval(()=>clock.value=Date.now(),1000);});onBeforeUnmount(()=>clearInterval(timer));
</script>
<template>
 <section class="academy-banner market-banner"><div><div class="eyebrow"><Store :size="18"/> HIVAD PLAY / SEASON MARKET</div><h2>فرصت ساخت <span>بازی بعدی</span></h2><p class="justify">بازی مورد علاقه خود را کشف کنید، مسیر توسعه و ریسک‌ها را بررسی کنید و با مشارکت آگاهانه به جمع سازندگان آن بپیوندید.</p></div><div class="academy-emblem"><Gamepad2 :size="57"/></div></section>
 <div v-if="error" class="error-box" role="alert">{{error}}</div><div v-if="notice" class="academy-success" role="status"><CheckCircle2 :size="18"/>{{notice}}</div>
 <section v-if="data&&!data.market_access" class="panel market-lock"><LockKeyhole :size="46"/><h2>دروازه بازار هنوز برای شما باز نیست</h2><p class="muted justify">برای مشاهده فرصت‌ها، پکیج دارای دسترسی بازار و تأیید صلاحیت لازم است.</p><a href="#/academy" class="btn primary">آکادمی و ارزیابی <ArrowLeft :size="17"/></a></section>
 <div v-if="!data&&!error" class="panel empty-state">در حال دریافت بازار...</div>
 <template v-if="data?.market_access">
  <section class="panel market-toolbar"><div><small class="muted">اعتبار قابل استفاده آزمایشی</small><h3 class="gold-text">{{fa(data.balances.available_balance)}} تومان</h3><small class="muted">هدیه {{fa(data.balances.gift_balance)}} · شارژ صوری {{fa(data.balances.cash_balance)}}</small></div><div class="market-tools"><a href="#/wallet" class="btn subtle"><Wallet :size="18"/> کیف پول</a><a href="#/portfolio" class="btn subtle">بازی‌های من</a><button class="icon-btn" aria-label="به‌روزرسانی بازار" @click="load"><RefreshCw :size="19"/></button></div></section>
  <div class="section-title"><div><h2>فرصت‌های فصل</h2><p>همه مبالغ و پروژه‌های اولیه نمونه و آزمایشی‌اند.</p></div><select class="season-filter" v-model="season" @change="changeSeason" aria-label="فصل"><option value="">همه فصل‌ها</option><option v-for="s in data.seasons" :key="s.id" :value="s.id">{{s.title}}</option></select></div>
  <div class="game-grid"><article v-for="p in projects" :key="p.id" class="game-card" :class="{chosen:selected===p.id}"><GameCover :game="p"/><div class="game-content">
   <div class="game-badges"><span class="status-tag" :class="p.status==='open'?'success':p.status==='upcoming'?'gold':'inactive'">{{marketStatuses[p.status]}}</span><span v-if="p.personal_amount" class="status-tag gold">مشارکت شما ثبت شده</span></div>
   <h3>{{p.title}}</h3><p class="game-desc justify">{{p.description}}</p><div class="game-meta"><div><small>حداقل مشارکت</small><b>{{fa(p.minimum)}} تومان</b></div><div><small>مدت تولید</small><b>{{fa(p.duration_days)}} روز</b></div></div>
   <div class="fund-progress-label"><span>تأمین‌شده {{fa(p.funded)}} تومان</span><strong>{{fa(p.funded_percent)}}٪</strong></div><div class="academy-progress game-progress"><i :style="{width:Math.min(100,p.funded_percent)+'%'}"></i></div><div class="fund-progress-label"><span>باقی‌مانده</span><strong>{{fa(p.remaining)}} تومان</strong></div>
   <div class="game-timer"><Clock3 :size="15"/>{{countdown(p)}}</div><button class="btn full" :class="p.status==='open'?'primary':'subtle'" @click="choose(p)">مشاهده جزئیات و نقشه راه <ArrowLeft :size="17"/></button>
  </div></article></div>
  <div v-if="!projects.length" class="panel empty-state">فرصتی در این فصل ثبت نشده است.</div>
  <div v-if="data.projects?.last_page>1" class="pagination"><span>صفحه {{fa(page)}}</span><div><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><button class="btn subtle" :disabled="page>=data.projects.last_page" @click="page++;load()">بعدی</button></div></div>
  <section v-if="game" class="panel market-detail"><div class="panel-head"><div><h3>{{game.title}} · شناسنامه فرصت</h3><p>{{game.season?.title}} · {{marketStatuses[game.status]}}</p></div><button class="text-btn" @click="selected=null">بستن جزئیات</button></div>
   <p class="justify">{{game.description}}</p><p v-if="game.reference_game" class="muted justify">نمونه مرجع: {{game.reference_game}} (صرفاً برای شناخت سبک، نه تضمین موفقیت)</p><a v-if="game.video_url" :href="game.video_url" target="_blank" rel="noopener noreferrer" class="btn subtle">مشاهده ویدئو معرفی</a>
   <div class="academy-metrics"><div><small>ظرفیت هدف</small><strong>{{fa(game.capacity)}} تومان</strong></div><div><small>حداقل تأمین مالی</small><strong>{{fa(game.funding_floor)}} تومان</strong></div><div><small>سقف هر عضو از ظرفیت</small><strong>{{fa(game.max_percent)}}٪</strong></div><div><small>ریسک نسبی (برآورد نمونه)</small><strong>{{riskLabels[game.risk]}}</strong></div></div>
   <div class="hint justify"><ShieldCheck :size="18"/> {{game.risk_notes}}</div>
   <h3 class="detail-heading">نقشه راه پیش از مشارکت</h3><div class="project-roadmap"><div v-for="(s,i) in game.roadmap" :key="i" class="roadmap-node"><span>{{fa(i+3)}}</span><div><b>{{s.title}}</b><small>{{fa(s.days)}} روز · {{s.description}}</small></div></div></div>
   <div class="hint justify"><Info :size="17"/> عنوان و زمان مراحل از پیش مشخص است؛ گزینه‌های هر مرحله بعداً تدوین می‌شوند. تأمین مالی زیر حداقل، مجوز خودکار شروع تولید نیست. سهم و بازخرید نهایی تابع قواعد بعدی خواهد بود.</div>
   <div v-if="game.personal_amount" class="academy-success"><CheckCircle2 :size="19"/> مبلغ مشارکت ثبت‌شده شما: {{fa(game.personal_amount)}} تومان · <a href="#/portfolio">بازی‌های من</a></div>
   <form v-else-if="eligible" @submit.prevent="invest" class="invest-form"><h3>ثبت اولین مشارکت آزمایشی</h3><label>مبلغ (تومان)<input v-model.number="amount" type="number" :min="game.minimum" :max="maxAmount" step="1" required @input="confirm=false;attemptKey=requestKey()"></label><div class="fund-progress-label"><span>حداکثر قابل ثبت اکنون</span><strong>{{fa(maxAmount)}} تومان</strong></div><div class="academy-metrics"><div><small>از اعتبار هدیه</small><strong>{{fa(giftPart)}} تومان</strong></div><div><small>از شارژ صوری</small><strong>{{fa(Math.max(0,amount-giftPart))}} تومان</strong></div><div><small>نسبت مبلغ به ظرفیت هدف</small><strong>{{fa(Math.round(10000*amount/game.capacity)/100)}}٪</strong></div></div><label class="toggle-row"><input type="checkbox" v-model="confirm"><span>نقشه راه، محدودیت‌ها، آزمایشی بودن اعتبار و ریسک پروژه را خواندم. این مبلغ درآمد یا مالکیت قطعی ایجاد نمی‌کند.</span></label><button class="btn primary" :disabled="!confirm||!validAmount||busy">تأیید مشارکت آزمایشی <ArrowLeft :size="18"/></button></form>
   <div v-else class="hint"><LockKeyhole :size="17"/> {{game.status==='open'?'موجودی یا سقف قابل استفاده برای حداقل مشارکت کافی نیست.':'فرصت اکنون قابل ثبت نیست.'}} <a v-if="game.status==='open'" href="#/wallet" class="text-btn">کیف پول</a></div>
  </section>
 </template>
</template>
