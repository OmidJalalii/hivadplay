<script setup>
import {ref,computed,onMounted,onBeforeUnmount} from 'vue';
import {ArrowLeft,ShieldCheck,Smartphone,KeyRound,LayoutDashboard,Users,GraduationCap,Store,Gamepad2,Vote,MessagesSquare,Wallet,ChartPie,Trophy,FileText,Rocket,LogOut,Menu,X,LockKeyhole,ChevronLeft,Search,Plus,Pencil,CheckCircle2,CircleAlert,Activity,UserRound,Sparkles,Target,BookOpen,Clock3,Layers3,RefreshCw,Shield,Info} from 'lucide-vue-next';
import Brand from './components/Brand.vue';
import RoleChart from './components/RoleChart.vue';
import Academy from './components/Academy.vue';
import AdminAcademy from './components/AdminAcademy.vue';
import WalletPage from './components/Wallet.vue';
import Market from './components/Market.vue';
import AdminMarket from './components/AdminMarket.vue';
import Portfolio from './components/Portfolio.vue';
import StageWorkspace from './components/StageWorkspace.vue';
import AdminChat from './components/AdminChat.vue';
import AdminFinance from './components/AdminFinance.vue';
import AdminProduction from './components/AdminProduction.vue';
import MemberClub from './components/MemberClub.vue';
import AdminClub from './components/AdminClub.vue';
import MemberHome from './components/MemberHome.vue';
import MemberJourney from './components/MemberJourney.vue';
import {api,fa,dateFa,roleNames} from './api';

const user=ref(null),booting=ref(true),demo=ref(false),page=ref('dashboard'),mobileMenu=ref(false);
const busy=ref(false),error=ref(''),notice=ref(''),step=ref(1),mobile=ref(''),code=ref(''),resend=ref(0),expiry=ref(0);
const dash=ref(null),dashBusy=ref(false),dashError=ref('');
const users=ref([]),total=ref(0),lastPage=ref(1),listPage=ref(1),search=ref(''),filterRole=ref(''),filterActive=ref(''),listBusy=ref(false),listError=ref('');
const dialog=ref(false),formBusy=ref(false),formError=ref(''),form=ref({});
let timer,toastTimer,serial=0;
const isAdmin=computed(()=>user.value?.role==='admin');
const isProduction=computed(()=>user.value?.role==='production');
const isFinance=computed(()=>user.value?.role==='finance');
const isMember=computed(()=>user.value?.role==='member');
const roleLabel=computed(()=>roleNames[user.value?.role]||'عضو');
const level=computed(()=>user.value?.membership_level||1);
const initials=computed(()=>user.value?.name?.trim().slice(0,1)||'ه');
const adminNav=[{id:'dashboard',label:'نمای کلی',icon:LayoutDashboard},{id:'users',label:'مدیریت کاربران',icon:Users},{id:'admin-academy',label:'مدیریت آکادمی و پکیج‌ها',icon:GraduationCap},{id:'admin-market',label:'فصل‌ها و بازی‌ها',icon:Store},{id:'admin-stages',label:'سطح‌ساز پروژه',icon:Layers3},{id:'admin-chat',label:'مدیریت گفتگوها',icon:MessagesSquare},{id:'finance',label:'امور مالی بازی‌ها',icon:Wallet},{id:'production',label:'تولید و گزارش‌ها',icon:FileText},{id:'admin-club',label:'باشگاه سازندگان',icon:Trophy},{id:'profile',label:'حساب کاربری',icon:UserRound}];
const memberNav=computed(()=>[{id:'dashboard',label:'خانه',icon:LayoutDashboard},...(isMember.value?(Number(level.value)>=2?[{id:'market',label:'بازار بازی‌ها',icon:Store},{id:'portfolio',label:'بازی‌های من',icon:Gamepad2},{id:'wallet',label:'کیف پول',icon:Wallet}]:[{id:'academy',label:'آکادمی و ارزیابی',icon:GraduationCap}]):[]),...(isFinance.value?[{id:'finance',label:'امور مالی بازی‌ها',icon:Wallet}]:[]),...(isProduction.value?[{id:'production',label:'تولید و گزارش‌ها',icon:FileText}]:[]),{id:'profile',label:'حساب من',icon:UserRound}]);
const modules=[
 {label:'گفت‌وگوها',icon:MessagesSquare,phase:6,desc:'جامعه تخصصی بازی‌سازی'},
 {label:'مرکز شفافیت',icon:FileText,phase:8,desc:'پیشرفت و مستندات'},
 {label:'باشگاه صاحبان بازی',icon:Trophy,phase:9,desc:'سبد بازی‌ها و افتخارات'}
];
const adminModules=[{label:'بازبینی امنیت و انتشار',icon:ShieldCheck,phase:10}];
const demoAccounts=[{mobile:'09120000001',label:'مدیر کل'},{mobile:'09120000002',label:'مدیر تولید'},{mobile:'09120000003',label:'مدیر مالی'},{mobile:'09120000004',label:'فراگیر'},{mobile:'09120000005',label:'عضو تأییدشده'},{mobile:'09120000006',label:'حساب غیرفعال'}];
const journey=[{n:1,title:'آغاز مسیر',desc:'آموزش و شناخت صنعت',icon:BookOpen},{n:2,title:'ورود به بازار',desc:'تأیید صلاحیت',icon:ShieldCheck},{n:3,title:'خلق یک بازی',desc:'انتخاب و تصمیم‌گیری',icon:Gamepad2},{n:4,title:'صاحب مشارکت',desc:'انتشار و درآمد',icon:Trophy}];
const title=computed(()=>page.value==='club'?'تالار دستاوردهای من':page.value==='admin-club'?'باشگاه سازندگان':page.value==='production'?'تولید و گزارش‌ها':page.value==='finance'?'امور مالی بازی‌ها':page.value==='admin-chat'?'مدیریت گفتگوها':page.value==='stages'?'مسیر خلق بازی':page.value==='admin-stages'?'مدیریت سطح‌ساز':page.value==='market'?'بازار فصلی بازی‌ها':page.value==='portfolio'?'بازی‌های من':page.value==='admin-market'?'مدیریت فصل‌ها و بازی‌ها':page.value==='academy'?'آکادمی و ارزیابی':page.value==='admin-academy'?'مدیریت آکادمی و پکیج‌ها':page.value==='wallet'?'کیف پول':page.value==='users'?'مدیریت کاربران':page.value==='profile'?'حساب کاربری':isAdmin.value?'نمای کلی مدیریت':'داشبورد من');
const stats=[{label:'کل کاربران',key:'total',icon:Users,kind:'gold'},{label:'حساب فعال',key:'active',icon:CheckCircle2,kind:'green'},{label:'فراگیران',key:'learners',icon:GraduationCap,kind:'blue'},{label:'اعضای تأییدشده',key:'approved',icon:ShieldCheck,kind:'gold'}];
function toast(text){notice.value=text;clearTimeout(toastTimer);toastTimer=setTimeout(()=>notice.value='',4000);}
function go(p){window.location.hash='/'+p;syncPage();}
function syncPage(){
 const requested=window.location.hash.replace(/^#\/?/,'')||'dashboard';
 if(!user.value){page.value='login';return;}
 const allowed=['dashboard','profile',...(isAdmin.value?['users','admin-academy','admin-market','admin-stages','admin-chat','finance','production','admin-club']:[]),...(isProduction.value?['production']:[]),...(isFinance.value?['finance']:[]),...(isMember.value?['academy','wallet','market','portfolio','stages','club']:[])];
 const next=allowed.includes(requested)?requested:'dashboard';
 page.value=next;mobileMenu.value=false;
 if(requested!==next)window.history.replaceState(null,'','#/'+next);
 if(next==='users')loadUsers();
 if(next==='dashboard'&&isAdmin.value)loadDashboard();
}
async function handleAuthError(e){
 if(![401,403,419].includes(e.status))return;
 try{const r=await api('/me');user.value=r.user;syncPage();}
 catch{user.value=null;page.value='login';step.value=1;dialog.value=false;error.value='نشست یا دسترسی حساب پایان یافته است.';window.history.replaceState(null,'','#/login');try{demo.value=(await api('/config')).demo;}catch{}}
}
async function initialize(){
 try{demo.value=(await api('/config')).demo;}catch(e){error.value=e.message;}
 try{user.value=(await api('/me')).user;}catch(e){if(![401,403].includes(e.status))error.value=e.message;}
 booting.value=false;syncPage();if(!user.value)window.history.replaceState(null,'','#/login');
}
async function sendCode(){if(busy.value)return;busy.value=true;error.value='';
 try{const r=await api('/auth/request','POST',{mobile:mobile.value});mobile.value=r.mobile;step.value=2;code.value='';resend.value=r.resend_in;expiry.value=r.expires_in;demo.value=r.demo;}
 catch(e){error.value=e.message;if(e.status===419){try{await api('/config');}catch{}}}finally{busy.value=false;}}
async function verify(){if(busy.value)return;busy.value=true;error.value='';
 try{const r=await api('/auth/verify','POST',{code:String(code.value)});user.value=r.user;step.value=1;code.value='';dash.value=null;go('dashboard');toast('به هیواد پلی خوش آمدید.');}catch(e){error.value=e.message;}finally{busy.value=false;}}
async function logout(){try{await api('/auth/logout','POST',{});}catch(e){if(![401,403,419].includes(e.status)){toast(e.message);return;}}
 user.value=null;dash.value=null;users.value=[];step.value=1;code.value='';mobile.value='';page.value='login';mobileMenu.value=false;dialog.value=false;
 window.history.replaceState(null,'','#/login');error.value='';try{demo.value=(await api('/config')).demo;}catch{}}
async function loadDashboard(){if(dashBusy.value)return;dashBusy.value=true;dashError.value='';
 try{dash.value=await api('/admin/dashboard');}catch(e){dashError.value=e.message;handleAuthError(e);}finally{dashBusy.value=false;}}
async function loadUsers(){if(!isAdmin.value)return;const id=++serial;listBusy.value=true;listError.value='';
 const q=new URLSearchParams({q:search.value,role:filterRole.value,active:filterActive.value,page:String(listPage.value)});
 try{const r=await api('/admin/users?'+q);if(id!==serial)return;users.value=r.data;total.value=r.total;lastPage.value=r.last_page;}
 catch(e){if(id===serial){listError.value=e.message;handleAuthError(e);}}finally{if(id===serial)listBusy.value=false;}}
function applyFilters(){listPage.value=1;loadUsers();}
function openForm(u=null){form.value=u?{id:u.id,name:u.name,mobile:u.mobile,role:u.role,membership_level:u.membership_level,active:u.active}:{name:'',mobile:'',role:'member',membership_level:1,active:true};formError.value='';dialog.value=true;}
function closeForm(){if(!formBusy.value)dialog.value=false;}
async function saveUser(){if(formBusy.value)return;formBusy.value=true;formError.value='';
 const {id,...payload}=form.value;payload.membership_level=Number(payload.membership_level);
 try{const r=await api('/admin/users'+(id?'/'+id:''),id?'PUT':'POST',payload);if(r.user.id===user.value.id)user.value=r.user;dialog.value=false;toast(id?'اطلاعات کاربر به‌روزرسانی شد.':'کاربر مجاز جدید ایجاد شد.');listPage.value=1;loadUsers();}
 catch(e){formError.value=e.message;handleAuthError(e);}finally{formBusy.value=false;}}
async function refreshMember(){try{user.value=(await api('/me')).user;}catch(e){handleAuthError(e);}}
function activityName(action){return({'stage.initialized':'ایجاد مراحل بازی','stage.option_saved':'تدوین گزینه','stage.gate_opened':'باز شدن دروازه','stage.gate_closed':'پایان دروازه','stage.gate_blocked':'توقف شورا','stage.joined':'ورود به مرحله','stage.delivered':'ثبت خروجی مرحله','council.started':'آغاز شورا','council.round_settled':'پردازش افزایش سرمایه','council.runoff':'دور دوم رأی','council.result_locked':'تثبیت نتیجه شورا','council.blocked':'توقف شورا','market.demo_topup':'شارژ صوری کیف پول','market.invest_demo':'ثبت مشارکت بازی','market.admin_project':'مدیریت بازی','market.admin_season':'مدیریت فصل','academy.purchase_demo':'خرید آزمایشی پکیج','academy.submitted':'ثبت آزمون','academy.approved':'تأیید صلاحیت','academy.rejected':'رد صلاحیت','academy.admin_package':'مدیریت پکیج','academy.admin_lesson':'مدیریت درس','academy.admin_question':'مدیریت سؤال','auth.login':'ورود به سامانه','user.created':'تعریف کاربر جدید','user.updated':'ویرایش حساب'})[action]||action;}
function chooseDemo(a){mobile.value=a.mobile;step.value=1;error.value='';}
function keyHandler(e){if(e.key==='Escape'){closeForm();mobileMenu.value=false;}}
onMounted(()=>{initialize();window.addEventListener('hashchange',syncPage);window.addEventListener('keydown',keyHandler);timer=setInterval(()=>{if(resend.value>0)resend.value--;if(expiry.value>0)expiry.value--;},1000);});
onBeforeUnmount(()=>{clearInterval(timer);clearTimeout(toastTimer);window.removeEventListener('hashchange',syncPage);window.removeEventListener('keydown',keyHandler);});
</script>
<template>
 <div v-if="booting" class="loading-screen"><Brand/><div class="loading-line"></div><p>در حال آماده‌سازی فضای هیواد پلی...</p></div>
 <main v-else-if="!user" class="login-shell">
  <section class="login-visual">
   <div class="orb orb-one"></div><div class="orb orb-two"></div><div class="art-grid"></div>
   <div class="visual-inner"><Brand/><div class="eyebrow"><span class="live-dot"></span> اکوسیستم تولید مشارکتی بازی</div>
    <h1>فراتر از بازی.<br><span>بخشی از خلق آن باش.</span></h1>
    <p class="justify">از یادگیری تا انتخاب ایده، تصمیم‌گیری و مشارکت در تولید بازی. در هیواد پلی، مسیر ساخت محصول را همراه با یک جامعه تخصصی تجربه کن.</p>
    <div class="visual-path"><div v-for="(j,i) in journey" :key="j.n" class="visual-step"><div class="visual-icon"><component :is="j.icon" :size="23"/></div><span>{{j.title}}</span><small>۰{{fa(j.n)}}</small><ChevronLeft v-if="i<journey.length-1" :size="14" class="path-arrow"/></div></div>
    <div class="visual-footer"><ShieldCheck :size="16"/> عضویت گزینشی، مشارکت آگاهانه، ساخت واقعی</div>
   </div>
  </section>
  <section class="login-side"><div class="login-card">
   <div class="mobile-brand"><Brand/></div><div class="login-label"><span class="dot"></span> دروازه ورود به هیواد پلی</div>
   <div v-if="demo" class="demo-strip"><Info :size="16"/> محیط آزمایشی · پیامک واقعی ارسال نمی‌شود</div>
   <div class="login-icon"><component :is="step===1?Smartphone:KeyRound" :size="26"/></div>
   <h2>{{step===1?'خوش آمدید':'تأیید شماره موبایل'}}</h2>
   <p class="muted justify">{{step===1?'شماره موبایلی که توسط مدیریت ثبت شده است را وارد کنید.':'کد پنج‌رقمی را برای تکمیل ورود وارد کنید.'}}</p>
   <form v-if="step===1" @submit.prevent="sendCode" class="form-stack">
    <label for="mobile">شماره موبایل</label><div class="input-icon"><Smartphone :size="18"/><input id="mobile" v-model="mobile" placeholder="0912 000 0000" dir="ltr" type="tel" inputmode="tel" autocomplete="tel" required maxlength="32"></div>
    <div v-if="error" class="error-box" role="alert"><CircleAlert :size="17"/>{{error}}</div>
    <button class="btn primary full" :disabled="busy">{{busy?'در حال ارسال درخواست...':'دریافت کد ورود'}}<ArrowLeft :size="18"/></button>
   </form>
   <form v-else @submit.prevent="verify" class="form-stack">
    <div class="number-row"><span dir="ltr">{{mobile}}</span><button type="button" class="text-btn" @click="step=1;error=''">ویرایش شماره</button></div>
    <label for="code">کد تأیید</label><input id="code" class="otp" v-model="code" inputmode="numeric" autocomplete="one-time-code" placeholder="• • • • •" dir="ltr" maxlength="5" required>
    <div v-if="demo" class="hint">کد محیط تست: <b dir="ltr">12345</b></div><div v-if="error" class="error-box" role="alert"><CircleAlert :size="17"/>{{error}}</div>
    <button class="btn primary full" :disabled="busy||expiry===0">{{busy?'در حال بررسی...':'ورود به پنل'}}<ArrowLeft :size="18"/></button>
    <div class="number-row"><span class="muted">اعتبار کد: {{fa(expiry)}} ثانیه</span><button type="button" class="text-btn" :disabled="resend>0||busy" @click="sendCode">{{resend>0?'ارسال مجدد تا '+fa(resend)+' ثانیه':'ارسال کد جدید'}}</button></div>
   </form>
   <div class="secure-note"><LockKeyhole :size="14"/> ورود فقط برای شماره‌های تعریف‌شده توسط مدیریت</div>
   <details v-if="demo" class="demo-accounts" open><summary>حساب‌های تست <ChevronLeft :size="15"/></summary><div v-for="a in demoAccounts" :key="a.mobile" class="account-row"><span>{{a.label}}</span><button class="text-btn" type="button" dir="ltr" @click="chooseDemo(a)">{{a.mobile}}</button></div></details>
   <footer class="login-footer">آینده پردازان هیواد <span>نسخه آزمایشی · فاز ۹</span></footer>
  </div></section>
 </main>
 <div v-else class="app-shell" :class="{'play-shell':isMember}">
  <div v-if="mobileMenu&&!isMember" class="mobile-overlay" @click="mobileMenu=false"></div>
  <aside v-if="!isMember" class="sidebar" :class="{open:mobileMenu}">
   <div class="sidebar-brand"><Brand/><button class="icon-btn mobile-close" aria-label="بستن منو" @click="mobileMenu=false"><X :size="21"/></button></div>
   <div class="workspace-label"><div class="workspace-icon"><component :is="isAdmin?Shield:Gamepad2" :size="18"/></div><div><b>{{isAdmin?'فضای مدیریت':'فضای اعضا'}}</b><small>{{roleLabel}}</small></div></div>
   <p class="nav-caption">فضای کاری</p><nav aria-label="منوی اصلی"><a v-for="m in (isAdmin?adminNav:memberNav)" :key="m.id" :href="'#/'+m.id" class="nav-item" :class="{selected:page===m.id}" :aria-current="page===m.id?'page':undefined"><component :is="m.icon" :size="19"/><span>{{m.label}}</span><ChevronLeft v-if="page===m.id" :size="14"/></a></nav>
   <p v-if="isAdmin" class="nav-caption">نقشه توسعه <span>فازهای آینده</span></p><div v-if="isAdmin" class="locked-nav"><div v-for="m in adminModules" :key="m.label" class="nav-item locked" :title="'در فاز '+m.phase+' فعال می‌شود'"><component :is="m.icon" :size="17"/><span>{{m.label}}</span><LockKeyhole :size="13"/></div></div>
   <div class="sidebar-bottom"><div v-if="isAdmin" class="version-card"><div class="version-top"><span class="live-dot"></span> فاز ۹ · محیط {{demo?'آزمایشی':'سامانه'}}</div><div class="version-track"><i></i></div><small>شورا و تصمیم‌گیری بازی‌ها</small></div><button class="nav-item logout" @click="logout"><LogOut :size="19"/><span>خروج از حساب</span></button></div>
  </aside>
  <section class="main-shell">
   <header v-if="isMember" class="play-header"><a href="#/dashboard" class="play-brand" aria-label="خانه هیواد پلی"><Brand/></a><nav class="play-desktop-nav" aria-label="مسیرهای من"><a v-for="m in memberNav" :key="m.id" :href="'#/'+m.id" :class="{active:page===m.id||(page==='stages'&&m.id==='portfolio')}" :aria-current="page===m.id?'page':undefined"><component :is="m.icon" :size="19"/><span>{{m.id==='academy'?'مسیر ورود':m.id==='market'?'کشف بازی‌ها':m.label}}</span></a></nav><div class="play-header-end"><span v-if="demo" class="play-demo">نسخه آزمایشی</span><a href="#/profile" class="play-account" aria-label="حساب من"><div class="avatar">{{initials}}</div></a></div></header>
   <header v-else class="topbar"><div class="top-title"><button class="icon-btn menu-btn" aria-label="باز کردن منو" @click="mobileMenu=true"><Menu :size="24"/></button><div><div class="breadcrumb">هیواد پلی <ChevronLeft :size="12"/> {{isAdmin?'مدیریت':'فضای شخصی'}}</div><h1>{{title}}</h1></div></div>
    <div class="header-actions"><span v-if="demo" class="demo-pill"><span class="dot"></span> آزمایشی</span><a class="header-profile" href="#/profile"><div class="avatar">{{initials}}</div><span class="profile-label"><b>{{user.name}}</b><small>{{roleLabel}}</small></span><ChevronLeft :size="15"/></a></div>
   </header>
   <main class="content" :class="{'play-content':isMember}">
    <template v-if="page==='dashboard'&&isAdmin">
     <section class="hero"><div class="hero-text"><div class="eyebrow"><Activity :size="15"/> مرکز فرماندهی هیواد پلی</div><h2>مدیریت مسیر<br><span>ساخت بازی‌ها</span></h2><p class="justify">جامعه اعضا، دسترسی‌ها و توسعه اکوسیستم را از یک نقطه مدیریت کنید. در این نسخه، زیرساخت، آکادمی و ارزیابی عضویت فعال هستند.</p><a class="btn primary" href="#/users">مدیریت کاربران <ArrowLeft :size="17"/></a></div>
      <div class="hero-graphic" aria-hidden="true"><div class="orbit o1"></div><div class="orbit o2"></div><div class="orbit o3"></div><div class="hero-core"><ShieldCheck :size="63"/></div><div class="orbit-chip chip1"><Users :size="19"/></div><div class="orbit-chip chip2"><Gamepad2 :size="19"/></div><div class="orbit-chip chip3"><Layers3 :size="19"/></div></div>
     </section>
     <div class="section-title"><div><h2>وضعیت اعضا</h2><p>اطلاعات ثبت‌شده در پایگاه داده</p></div><button class="btn subtle" :disabled="dashBusy" @click="loadDashboard"><RefreshCw :size="16" :class="{spin:dashBusy}"/> به‌روزرسانی</button></div>
     <div v-if="dashError" class="error-box"><CircleAlert :size="17"/>{{dashError}}</div>
     <div class="stat-grid"><div v-for="s in stats" :key="s.key" class="stat-card"><div class="stat-icon" :class="s.kind"><component :is="s.icon" :size="22"/></div><div><small>{{s.label}}</small><strong>{{dash?fa(dash.counts[s.key]):'—'}}</strong></div><span class="stat-caption">{{dash?'ثبت‌شده':'در حال دریافت'}}</span></div></div>
     <div class="dashboard-grid">
      <section class="panel"><div class="panel-head"><div><h3>ترکیب نقش‌ها</h3><p>توزیع واقعی کاربران سامانه</p></div><ChartPie :size="21" class="muted"/></div><RoleChart v-if="dash" :roles="dash.roles"/><div v-else class="empty-state">در انتظار داده‌ها</div><div v-if="dash" class="chart-legend"><span>غیرفعال: <b>{{fa(dash.counts.inactive)}}</b></span><span>کل: <b>{{fa(dash.counts.total)}}</b></span></div></section>
      <section class="panel"><div class="panel-head"><div><h3>آخرین رویدادها</h3><p>سوابق ثبت‌شده سامانه</p></div><Activity :size="21" class="muted"/></div><div v-if="!dash?.activities?.length" class="empty-state">هنوز رویدادی ثبت نشده است.</div><div v-for="a in dash?.activities||[]" :key="a.id" class="activity-row"><div class="activity-icon"><component :is="a.action==='auth.login'?ShieldCheck:Users" :size="17"/></div><div><b>{{activityName(a.action)}}</b><small>{{a.actor_name||'سامانه'}} · {{a.subject_name||'—'}}</small></div><time>{{dateFa(a.created_at)}}</time></div></section>
     </div>
     <section class="panel"><div class="panel-head"><div><h3>مسیر ساخت سامانه</h3><p>امکانات هر فاز بعد از پیاده‌سازی فعال خواهند شد.</p></div><span class="status-tag success">فاز ۹ · فعال</span></div><div class="module-grid"><div v-for="m in adminModules" :key="m.label" class="module-card"><div class="module-top"><component :is="m.icon" :size="22"/><LockKeyhole :size="14"/></div><b>{{m.label}}</b><small>فاز {{fa(m.phase)}} · برنامه توسعه</small></div></div></section>
    </template>
    <MemberHome v-else-if="page==='dashboard'&&isMember" :name="user.name" @auth-error="handleAuthError"/>
    <template v-else-if="page==='dashboard'">
     <section class="hero"><div class="hero-text"><div class="eyebrow"><Sparkles :size="15"/> {{isMember?'به جامعه هیواد پلی خوش آمدید':'فضای تخصصی تیم هیواد'}}</div><h2>{{user.name}}،<br><span>{{isMember?'وقت خلق کردن است.':'به فضای کاری خوش آمدید.'}}</span></h2><p class="justify">{{isMember?'مسیر شما از شناخت صنعت بازی آغاز می‌شود. در فازهای بعد، فرصت‌های واقعی مشارکت، تصمیم‌گیری و ساخت بازی در همین فضا قرار می‌گیرند.':'دسترسی شما مطابق نقش تخصصی تعریف شده است. امکانات اجرایی این نقش در فازهای بعد فعال می‌شوند.'}}</p><a class="btn primary" :href="isMember?'#/academy':'#/profile'">{{isMember?'ورود به آکادمی':'مشاهده پروفایل'}} <ArrowLeft :size="17"/></a></div><div class="hero-graphic" aria-hidden="true"><div class="orbit o1"></div><div class="orbit o2"></div><div class="orbit o3"></div><div class="hero-core"><Gamepad2 :size="65"/></div><div class="orbit-chip chip1"><Sparkles :size="19"/></div><div class="orbit-chip chip2"><Trophy :size="19"/></div><div class="orbit-chip chip3"><Target :size="19"/></div></div></section>
     <div class="stat-grid member-stats"><div class="stat-card"><div class="stat-icon gold"><Trophy :size="22"/></div><div><small>{{isMember?'سطح عضویت':'نقش تخصصی'}}</small><strong class="small-stat">{{isMember?'سطح '+fa(level):roleLabel}}</strong></div></div><div class="stat-card"><div class="stat-icon green"><ShieldCheck :size="22"/></div><div><small>وضعیت دسترسی</small><strong class="small-stat">فعال</strong></div></div><div class="stat-card"><div class="stat-icon blue"><Clock3 :size="22"/></div><div><small>آخرین ورود</small><strong class="small-stat date-stat">{{dateFa(user.last_login_at)}}</strong></div></div></div>
     <section v-if="isMember" class="panel"><div class="panel-head"><div><h3>مسیر عضویت شما</h3><p>سطح‌های عضویت از مراحل اختصاصی هر بازی جدا هستند.</p></div><span class="status-tag gold">سطح {{fa(level)}}</span></div><div class="journey-grid"><div v-for="j in journey" :key="j.n" class="journey-card" :class="{done:j.n<level,current:j.n===level,future:j.n>level}"><div class="journey-circle"><component :is="j.n<level?CheckCircle2:j.icon" :size="24"/></div><b>{{j.title}}</b><small>{{j.desc}}</small><span class="journey-state">{{j.n<level?'تکمیل شده':j.n===level?'جایگاه فعلی':'فاز آینده'}}</span></div></div><div class="hint justify">پکیج و ارزیابی صلاحیت را از آکادمی تکمیل کنید. بازار فصلی برای اعضای تأییدشده فعال است.</div></section>
     <div class="section-title"><div><h2>دنیای هیواد پلی</h2><p>ماژول‌هایی که به‌تدریج فعال می‌شوند</p></div></div><div class="member-modules"><div v-for="m in modules" :key="m.label" class="module-card"><div class="module-top"><component :is="m.icon" :size="25"/><LockKeyhole :size="14"/></div><b>{{m.label}}</b><small>{{m.desc}}</small><span class="phase-chip">فاز {{fa(m.phase)}}</span></div></div>
    </template>
    <template v-else-if="page==='users'&&isAdmin">
     <section class="page-intro"><div><div class="eyebrow"><Users :size="15"/> کنترل دسترسی اعضا</div><h2>مدیریت جامعه</h2><p class="muted justify">فقط شماره‌های فعال و از پیش تعریف‌شده امکان ورود دارند. کاربران در این نسخه قابل غیرفعال‌سازی هستند، نه حذف کامل.</p></div><button class="btn primary" @click="openForm()"><Plus :size="19"/> تعریف کاربر</button></section>
     <section class="panel"><div class="panel-head"><div><h3>فهرست کاربران <span class="count-pill">{{fa(total)}}</span></h3><p>مدیریت نقش، سطح عضویت و وضعیت حساب</p></div></div>
      <form class="filters" @submit.prevent="applyFilters"><div class="input-icon search-box"><Search :size="18"/><input v-model="search" placeholder="جست‌وجوی نام یا شماره موبایل" aria-label="جست‌وجو"></div><select v-model="filterRole" aria-label="فیلتر نقش"><option value="">همه نقش‌ها</option><option v-for="(label,key) in roleNames" :key="key" :value="key">{{label}}</option></select><select v-model="filterActive" aria-label="فیلتر وضعیت"><option value="">همه وضعیت‌ها</option><option value="1">فعال</option><option value="0">غیرفعال</option></select><button class="btn subtle" :disabled="listBusy">اعمال فیلتر</button></form>
      <div v-if="listError" class="error-box"><CircleAlert :size="17"/>{{listError}}</div>
      <div class="table-wrap"><table class="user-table"><thead><tr><th>نام و نام خانوادگی</th><th>شماره موبایل</th><th>نقش</th><th>سطح</th><th>وضعیت</th><th>آخرین ورود</th><th>عملیات</th></tr></thead><tbody><tr v-for="u in users" :key="u.id"><td><div class="person"><span class="avatar small">{{u.name.slice(0,1)}}</span><b>{{u.name}}</b></div></td><td dir="ltr" class="mono">{{u.mobile}}</td><td>{{roleNames[u.role]}}</td><td>{{u.role==='member'?fa(u.membership_level):'—'}}</td><td><span class="status-tag" :class="u.active?'success':'inactive'"><span class="dot"></span>{{u.active?'فعال':'غیرفعال'}}</span></td><td class="muted">{{dateFa(u.last_login_at)}}</td><td><button class="icon-btn edit-btn" :aria-label="'ویرایش '+u.name" @click="openForm(u)"><Pencil :size="17"/></button></td></tr></tbody></table></div>
      <div v-if="listBusy" class="empty-state">در حال دریافت کاربران...</div><div v-else-if="users.length===0" class="empty-state">کاربری با این فیلتر یافت نشد.</div>
      <div class="pagination"><span>صفحه {{fa(listPage)}} از {{fa(lastPage)}}</span><div><button class="btn subtle" :disabled="listPage<=1||listBusy" @click="listPage--;loadUsers()">قبلی</button><button class="btn subtle" :disabled="listPage>=lastPage||listBusy" @click="listPage++;loadUsers()">بعدی</button></div></div>
     </section>
    </template>
    <div v-else-if="page==='academy'&&isMember" class="member-academy"><Academy @updated="refreshMember" @auth-error="handleAuthError"/></div>
    <AdminAcademy v-else-if="page==='admin-academy'&&isAdmin" @updated="refreshMember" @auth-error="handleAuthError"/>
    <WalletPage v-else-if="page==='wallet'&&isMember" @auth-error="handleAuthError"/>
    <Market v-else-if="page==='market'&&isMember" @auth-error="handleAuthError"/>
    <Portfolio v-else-if="page==='portfolio'&&isMember" @auth-error="handleAuthError"/>
    <AdminMarket v-else-if="page==='admin-market'&&isAdmin" @auth-error="handleAuthError"/>
    <MemberJourney v-else-if="page==='stages'&&isMember" @auth-error="handleAuthError"/>
    <StageWorkspace v-else-if="page==='admin-stages'&&isAdmin" :admin="true" @auth-error="handleAuthError"/>
    <AdminChat v-else-if="page==='admin-chat'&&isAdmin" @auth-error="handleAuthError"/>
    <AdminFinance v-else-if="page==='finance'&&(isAdmin||isFinance)" @auth-error="handleAuthError"/>
    <AdminProduction v-else-if="page==='production'&&(isAdmin||isProduction)" @auth-error="handleAuthError"/>
    <MemberClub v-else-if="page==='club'&&isMember" @auth-error="handleAuthError"/>
    <AdminClub v-else-if="page==='admin-club'&&isAdmin" @auth-error="handleAuthError"/>
    <template v-else-if="page==='profile'"><section class="panel profile-panel"><div class="profile-cover"><div class="avatar huge">{{initials}}</div><div><div class="eyebrow">{{roleLabel}}</div><h2>{{user.name}}</h2><span class="status-tag success"><span class="dot"></span> حساب فعال</span></div></div><div class="profile-info"><div><small>شماره موبایل</small><b dir="ltr">{{user.mobile}}</b></div><div><small>نقش</small><b>{{roleLabel}}</b></div><div><small>سطح عضویت</small><b>{{isMember?'سطح '+fa(level):'—'}}</b></div><div><small>آخرین ورود</small><b>{{dateFa(user.last_login_at)}}</b></div><div><small>تاریخ ایجاد حساب</small><b>{{dateFa(user.created_at)}}</b></div></div><div class="hint justify"><ShieldCheck :size="17"/> تغییر شماره از طریق مدیریت و ارتقای سطح عضویت از مسیر آکادمی انجام می‌شود.</div><a v-if="isMember" href="#/club" class="btn subtle"><Trophy :size="18"/> تالار دستاوردها و حریم خصوصی باشگاه</a><button class="btn subtle" @click="logout"><LogOut :size="18"/> خروج امن</button></section></template>
    <footer class="app-footer"><span>آینده پردازان هیواد · نوآوری در مسیر آینده</span><span>HIVAD PLAY V2 / PHASE 05.1</span></footer>
   </main>
   <nav v-if="isMember" class="play-bottom-nav" aria-label="مسیرهای من"><a v-for="m in memberNav" :key="m.id" :href="'#/'+m.id" :class="{active:page===m.id||(page==='stages'&&m.id==='portfolio')}" :aria-current="page===m.id?'page':undefined"><component :is="m.icon" :size="22"/><span>{{m.id==='academy'?'مسیر ورود':m.id==='market'?'کشف بازی‌ها':m.label}}</span></a></nav>
  </section>
  <div v-if="dialog&&isAdmin" class="modal-backdrop" @click.self="closeForm"><section class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title"><div class="panel-head"><div><h3 id="modal-title">{{form.id?'ویرایش حساب':'تعریف کاربر مجاز'}}</h3><p>شماره موبایل، نقش و سطح عضویت</p></div><button class="icon-btn" aria-label="بستن" @click="closeForm"><X :size="21"/></button></div>
    <form @submit.prevent="saveUser" class="form-stack"><label for="name">نام و نام خانوادگی</label><input id="name" v-model="form.name" required maxlength="100"><label for="edit-mobile">شماره موبایل</label><input id="edit-mobile" v-model="form.mobile" type="tel" dir="ltr" required maxlength="32" placeholder="0912..."><div class="form-grid"><div><label for="role">نقش</label><select id="role" v-model="form.role" :disabled="form.id===user.id"><option v-for="(label,key) in roleNames" :key="key" :value="key">{{label}}</option></select></div><div><label for="level">سطح عضویت</label><select id="level" v-model.number="form.membership_level" disabled><option :value="1">سطح ۱ · فراگیر</option><option :value="2">سطح ۲ · تأییدشده</option></select></div></div><label class="toggle-row"><input type="checkbox" v-model="form.active" :disabled="form.id===user.id"><span>اجازه ورود به سامانه</span></label><div v-if="formError" class="error-box" role="alert">{{formError}}</div><div class="modal-actions"><button type="button" class="btn subtle" @click="closeForm">انصراف</button><button class="btn primary" :disabled="formBusy">{{formBusy?'در حال ثبت...':'ذخیره اطلاعات'}}</button></div></form>
  </section></div>
 </div>
 <div v-if="notice" class="toast" role="status"><CheckCircle2 :size="20"/>{{notice}}<button class="icon-btn" aria-label="بستن پیام" @click="notice=''"><X :size="16"/></button></div>
</template>

