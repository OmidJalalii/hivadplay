<script setup>
import Experience from './Experience.vue';
import MeritReveal from './MeritReveal.vue';
import {ref,computed,onMounted} from 'vue';
import {ArrowLeft,Gamepad2,ShieldCheck,GraduationCap,Wallet,Clock3,Compass,CheckCircle2,RefreshCw,Flag,Trophy} from 'lucide-vue-next';
import {api,fa} from '../api';
import {goToGame,gameMission} from '../memberJourney';
import {badgeIcons} from '../club';
const featured=ref(null),wall=ref([]),fresh=ref([]);
const collected=computed(()=>wall.value.filter(b=>b.earned));
const seenKey=()=> 'hp-seen-badges-'+props.memberId;
async function loadFeatured(){
 try{
  wall.value=(await api('/club')).badges||[];
  const code=localStorage.getItem('hp-featured-'+props.memberId);
  featured.value=collected.value.find(b=>b.code===code);
  const seen=JSON.parse(localStorage.getItem(seenKey())||'[]');
  fresh.value=collected.value.filter(b=>!['qualified','verified'].includes(b.code)&&!seen.includes(b.code));
 }catch{/* Optional badges never block the dashboard. */}
}
const props=defineProps({memberId:Number,name:{type:String,default:''}});
const emit=defineEmits(['auth-error']);
const academy=ref(null),portfolio=ref(null),projects=ref([]),error=ref(''),loading=ref(false);
const verified=computed(()=>academy.value?.market_access===true);
const playerLevel=computed(()=>verified.value?Math.max(2,...projects.value.map(p=>Number(p.journey?.player_level)||2)):1);
const firstName=computed(()=>props.name.trim().split(/\s+/)[0]||'همراه');
const tasks=computed(()=>projects.value.flatMap(p=>{const s=p.stages?.find(x=>!['scheduled','completed'].includes(x.status));const a=gameMission(p,s);return a.tone==='action'&&a.cta?[{...a,project:p,stage:s}]:[];}).sort((a,b)=>(a.deadline?Date.parse(a.deadline):Infinity)-(b.deadline?Date.parse(b.deadline):Infinity)));
const next=computed(()=>{const a=academy.value;if(!a)return null;if(tasks.value.length)return {title:tasks.value[0].title,desc:tasks.value[0].project.title+' · '+tasks.value[0].stage.title,project:tasks.value[0].project.id,cta:tasks.value[0].cta,icon:Flag};if(!a.order)return {title:'مسیر خود را آغاز کنید',desc:'مسیر آشنایی و عضویت را انتخاب کنید.',href:'#/academy',cta:'شروع مسیر',icon:GraduationCap};if(a.attempt?.status==='pending')return {title:'مدیر در حال بررسی نتیجه آزمون شماست',desc:'نتیجه پس از بررسی تیم در آکادمی نمایش داده می‌شود.',href:'#/academy',cta:'مشاهده وضعیت',icon:Clock3};if(!verified.value){if(a.approved)return {title:'مسیر آموزشی شما تکمیل شد',desc:'دوره و وضعیت عضویت خود را ببینید. برای شروع مشارکت باید پکیجی داشته باشید که این امکان را دارد.',href:'#/academy',cta:'مشاهده آکادمی',icon:CheckCircle2};if(a.order.snapshot?.training&&a.progress?.completed<a.progress?.total)return {title:'قدم بعدی مسیر یادگیری',desc:'درس‌های باقی‌مانده را در آکادمی تکمیل کنید.',href:'#/academy',cta:'ادامه یادگیری',icon:GraduationCap};return {title:'آماده شرکت در آزمون هستید؟',desc:'در آزمون شرکت کنید تا نتیجه برای بررسی مدیر ارسال شود.',href:'#/academy',cta:'ورود به آکادمی',icon:ShieldCheck};}if(portfolio.value?.projects?.length)return {title:'مسیر ساخت بازی‌هایتان را دنبال کنید',desc:'آخرین وضعیت و تصمیم‌های ثبت‌شده در بازی‌های من قرار دارند.',href:'#/portfolio',cta:'بازی‌های من',icon:Gamepad2};return {title:'اولین فرصت خلق بازی را کشف کنید',desc:'ابتدا سبک، نقشه راه و ریسک بازی را بررسی کنید؛ مشارکت اختیاری است.',href:'#/market',cta:'فرصت‌های بازی‌سازی',icon:Compass};});
async function load(){loading.value=true;error.value='';try{academy.value=await api('/academy');if(academy.value.market_access){const [p,s]=await Promise.all([api('/portfolio'),api('/stages')]);portfolio.value=p;projects.value=s.projects||[];}}catch(e){error.value=e.message;emit('auth-error',e);}finally{loading.value=false;}}
function proceed(){if(next.value?.project)goToGame(next.value.project);else if(next.value?.href)window.location.hash=next.value.href;}
onMounted(()=>{load();loadFeatured();});
</script>
<template>
 <div class="member-experience member-home">
  <section class="club-hero"><div class="club-hero-copy"><span class="club-eyebrow" dir="ltr">HIVAD PLAY / YOUR JOURNEY</span><h1>{{firstName}}،<br><span>{{verified?'به دنیای سازندگان خوش آمدی.':'مسیر تازه‌ات از اینجا آغاز می‌شود.'}}</span></h1><p>{{verified?'این‌جا انتخاب‌های تو در شکل‌گیری بازی‌ها نقش دارد.':'صنعت بازی را کشف کن، شایستگی‌ات را به دست بیاور و مسیرت را انتخاب کن.'}}</p><span v-if="academy" class="club-rank"><ShieldCheck :size="16"/> {{verified?'سازنده · سطح '+fa(playerLevel):academy.approved?'آموزش تأیید شده':'آغازگر · سطح ۱'}}</span><a v-if="featured" class="club-rank featured-rank" href="#/club"><component :is="badgeIcons[featured.code]" :size="18"/>{{featured.title}}</a></div><div class="hp-home-art" aria-hidden="true"><img src="/play-art/player-hd.webp" alt="" width="1536" height="1024"/></div></section>
  <div v-if="error" class="error-box" role="alert">{{error}} <button class="btn subtle" @click="load"><RefreshCw :size="16"/> تلاش مجدد</button></div>
  <div v-if="loading&&!next" class="panel empty-state">در حال آماده کردن مسیر شما…</div>
  <MeritReveal :academy="academy"/>
  <section v-if="next" class="hp-mission club-mission"><span class="hp-prize" data-prize="target" aria-hidden="true"></span><div class="hp-mission-body"><span class="hp-kicker">قدم بعدی شما</span><h2>{{next.title}}</h2><p>{{next.desc}}</p><button class="btn primary" @click="proceed">{{next.cta}} <ArrowLeft :size="18"/></button></div></section>
  <div v-if="verified" class="hp-quick-grid"><a href="#/portfolio" class="hp-quick"><span class="hp-prize" data-prize="game" aria-hidden="true"></span><div><small>بازی‌های من</small><strong>{{portfolio?fa(portfolio.projects.length):'—'}}</strong></div><ArrowLeft :size="17"/></a><a href="#/wallet" class="hp-quick"><span class="hp-prize" data-prize="chest" aria-hidden="true"></span><div><small>هدیه باقی‌مانده</small><strong>{{fa(academy.gift_balance)}} تومان</strong></div><ArrowLeft :size="17"/></a></div>
  <details v-if="academy&&!academy.order" class="panel demo-intro"><summary>هیواد پلی چطور کار می‌کند؟</summary><div class="demo-steps"><div><span>۱</span><div><b>آموزش و ارزیابی</b><small>با قواعد ساخت و ریسک‌ها آشنا شو.</small></div></div><div><span>۲</span><div><b>کشف و انتخاب بازی</b><small>پس از تأیید، فرصت‌ها و شرایط هر بازی را ببین.</small></div></div><div><span>۳</span><div><b>همراهی در ساخت</b><small>در مراحل مجاز نظر بده و گزارش تیم را دنبال کن.</small></div></div></div><p class="hp-note">مشارکت اختیاری است؛ نتیجه اقتصادی تضمین نمی‌شود.</p></details>
  <Experience compact :member-id="memberId"/>
  <a href="#/club" class="club-home-link"><span class="hp-prize" data-prize="cup" aria-hidden="true"></span><div><b>تالار دستاوردهای من</b>
   <small v-if="fresh.length" class="new-trophy">نشان تازه · {{fresh.map(b=>b.title).join('، ')}}</small>
   <small v-else-if="wall.length">{{fa(collected.length)}} از {{fa(wall.length)}} نشان · {{collected.length?'نشان خانه‌ات را انتخاب کن':'شرایط دریافت نشان‌ها را ببین'}}</small>
   <small v-else>نشان‌ها و کارنامه مسیر ساخت</small>
   <span v-if="wall.length" class="hp-trophy-track" aria-hidden="true"><i v-for="b in wall" :key="b.code" :class="{lit:b.earned}"></i></span>
   </div><ArrowLeft :size="18"/></a>
  <section v-if="tasks.length>1" class="panel"><h3>سایر اقدام‌های در دسترس</h3><button v-for="t in tasks.slice(1)" :key="t.project.id" class="hp-task-row" @click="goToGame(t.project.id)"><div><b>{{t.project.title}}</b><small>{{t.title}}</small></div><ArrowLeft :size="18"/></button></section>
  <p class="hp-note">جایگاه و دستاوردها به تکمیل مسیر و مشارکت آگاهانه مربوط‌اند، نه مقدار پول. همه تراکنش‌های این نسخه آزمایشی هستند و سودی تضمین نمی‌شود.</p>
 </div>
</template>
