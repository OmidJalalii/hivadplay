<script setup>
import MeritReveal from './MeritReveal.vue';
const reveal=ref(null);
import {ref,computed,onMounted,onBeforeUnmount,watch} from 'vue';
import {GraduationCap,BookOpen,ShieldCheck,CheckCircle2,LockKeyhole,Wallet,ArrowLeft,Clock3,Sparkles,Info,PlayCircle,ClipboardCheck} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {gameFeedbackOnce} from '../gameFeedback';
const emit=defineEmits(['updated','auth-error']);
const data=ref(null),busy=ref(false),error=ref(''),notice=ref(''),selected=ref(null),confirm=ref(false),lessonId=ref(null),ack=ref(false),answers=ref({}),clock=ref(Date.now());
let timer,reviewTimer,request=0;
async function checkReview(){
 if(document.hidden||busy.value||attempt.value?.status!=='pending')return;
 const id=++request;
 try{
  const next=await api('/academy');
  if(id!==request||busy.value||attempt.value?.status!=='pending')return;
  if(next.attempt?.status!=='pending'){
   data.value=next;notice.value='';error.value='';emit('updated');
  }
 }catch(e){emit('auth-error',e);}
}
const showLessons=ref(false),showArchive=ref(false),questionIndex=ref(0);
const currentQuestion=computed(()=>questions.value[questionIndex.value]);
const answeredCount=computed(()=>questions.value.filter(q=>Number.isInteger(answers.value[q.id])).length);
const learning=computed(()=>!!pack.value?.training&&(data.value?.progress?.total===0||data.value?.progress?.completed<data.value?.progress?.total));
const activeExam=computed(()=>attempt.value?.status==='in_progress'&&remaining.value>0&&questions.value.length>0);
const academyStep=computed(()=>!order.value?0:data.value?.approved?3:learning.value?1:2);
const order=computed(()=>data.value?.order);
const pack=computed(()=>order.value?.snapshot);
const lesson=computed(()=>data.value?.lessons.find(x=>x.id===lessonId.value));
const attempt=computed(()=>data.value?.attempt);
const remaining=computed(()=>Math.max(0,Math.ceil((new Date(attempt.value?.expires_at||0).getTime()-clock.value)/1000)));
const examExpired=computed(()=>attempt.value?.status==='in_progress'&&remaining.value===0);
watch([examExpired,busy],([expired,saving])=>{if(expired&&!saving)load();});
const questions=computed(()=>attempt.value?.questions||[]);
const statusLabels={in_progress:'آزمون فعال',pending:'در انتظار بررسی مدیر',failed:'نیاز به تلاش مجدد',approved:'صلاحیت تأیید شده',rejected:'رد شده',expired:'مهلت پایان یافته'};
const canStart=computed(()=>order.value&&(!pack.value.training||(data.value.progress.total>0&&data.value.progress.completed===data.value.progress.total))&&!['pending','approved'].includes(attempt.value?.status));
const canSubmit=computed(()=>questions.value.length>0&&questions.value.every(q=>Number.isInteger(answers.value[q.id]))&&remaining.value>0);
async function load(){const id=++request;try{const next=await api('/academy');if(id!==request)return;data.value=next;if(!lessonId.value&&next.lessons.length)lessonId.value=next.lessons.find(x=>!next.completed_ids.includes(x.id))?.id||next.lessons[0].id;}catch(e){error.value=e.message;emit('auth-error',e);}}
async function perform(fn,message){if(busy.value)return;busy.value=true;error.value='';notice.value='';try{const result=await fn();notice.value=message;await load();emit('updated');return result;}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
function selectPack(p){selected.value=p;confirm.value=false;error.value='';}
function openLesson(id){lessonId.value=id;showLessons.value=false;}
function nextQuestion(){if(questionIndex.value<questions.value.length-1)questionIndex.value++;}
function prevQuestion(){if(questionIndex.value>0)questionIndex.value--;}
async function purchase(){
 if(!selected.value||!confirm.value)return;
 const p=selected.value;
 const result=await perform(async()=>{
  const receipt=await api('/academy/purchase','POST',{package_id:p.id,expected_price:p.price,confirm:true});
  selected.value=null;confirm.value=false;
  return receipt;
 },'پرداخت آزمایشی ثبت شد.');
 if(result?.order?.id)gameFeedbackOnce('academy-pack:'+result.order.id,'milestone','مسیر آکادمی‌ات فعال شد',
  result.order.snapshot?.training?'می‌توانی اولین درس را شروع کنی.':'آزمون آکادمی برایت در دسترس است.');
}
async function complete(){
 if(!lesson.value)return;
 const current=lesson.value,previous=data.value.progress.percent;
 const result=await perform(()=>api('/academy/lessons/'+current.id+'/complete','POST',{}),'پیشرفت درس ثبت شد.');
 if(!result)return;
 if(result.newly_completed&&result.progress){
  const finished=result.progress.completed===result.progress.total;
  gameFeedbackOnce('lesson:'+order.value.id+':'+current.id,finished?'milestone':'learning',
   finished?'آموزش را کامل کردی':'یک درس دیگر را کامل کردی',
   finished?'حالا می‌توانی وارد آزمون آکادمی شوی.':current.title,{progress:{...result.progress,previous}});
 }
 const next=data.value.lessons.find(l=>!data.value.completed_ids.includes(l.id));
 if(next)lessonId.value=next.id;
}
async function start(){if(!ack.value)return;await perform(async()=>{await api('/academy/exam/start','POST',{acknowledged:true});answers.value={};questionIndex.value=0;},'آزمون آغاز شد.');}
async function skipDemo(){
 if(!data.value?.can_skip_demo||!activeExam.value)return;
 const result=await perform(async()=>{
  const response=await api('/academy/exam/'+attempt.value.id+'/demo-skip','POST',{});
  answers.value={};
  return response;
 },'نمرهٔ آزمایشی ۸۰ از ۱۰۰ ثبت شد.');
 reportExam(result?.attempt);
}
function reportExam(result){
 if(result?.id&&result.status==='pending')gameFeedbackOnce('exam-submitted:'+result.id,'milestone','حد نصاب آزمون را کسب کردی',
  'نمرهٔ '+fa(result.score)+' از ۱۰۰ ثبت شد. نتیجه در انتظار بررسی مدیر است.');
}
async function submit(){
 if(!canSubmit.value)return;
 const result=await perform(async()=>{
  const response=await api('/academy/exam/'+attempt.value.id+'/submit','POST',{answers:answers.value});
  answers.value={};return response;
 },'پاسخ‌ها ثبت شدند. نتیجه در همین صفحه نمایش داده می‌شود.');
 reportExam(result?.attempt);
}
onMounted(()=>{reviewTimer=setInterval(checkReview,15000);document.addEventListener('visibilitychange',checkReview);load().then(()=>{if(data.value)emit('updated');});timer=setInterval(()=>clock.value=Date.now(),1000);});onBeforeUnmount(()=>{request++;clearInterval(timer);clearInterval(reviewTimer);document.removeEventListener('visibilitychange',checkReview);});
</script>
<template>
 <section class="academy-entry-head"><span class="club-eyebrow" dir="ltr">HIVAD PLAY / ACADEMY</span><h1>{{data?.approved?'نشان شایستگی شما':!order?'مسیرت را انتخاب کن':learning?'یک قدم نزدیک‌تر به ساخت بازی':'آماده شرکت در آزمون هستی؟'}}</h1><p>{{!order?'راه ورود به دنیای ساخت بازی را متناسب با نیازت انتخاب کن.':data?.approved?'مسیر ارزیابی تکمیل شده است.':learning?'درس جاری را مطالعه کن و قدم بعدی را باز کن.':'با شناخت قواعد و ریسک‌های مشارکت، آزمون را کامل کن.'}}</p>
  <ol v-if="data" class="academy-step-track" aria-label="مراحل آکادمی">
   <li v-for="(label,i) in ['انتخاب مسیر','آمادگی','ارزیابی','نتیجه']" :key="label"
       :aria-current="academyStep===i?'step':undefined" :class="{'step-done':academyStep>i}">
    <span aria-hidden="true">
     <CheckCircle2 v-if="academyStep>i" :size="19"/>
     <component v-else :is="[GraduationCap,BookOpen,ClipboardCheck,ShieldCheck][i]" :size="19"/>
    </span>
    <b>{{label}}</b>
   </li>
  </ol>
 </section>
 <div v-if="error" class="error-box" role="alert">{{error}} <button class="text-btn" @click="load">تلاش مجدد</button></div>
 <div v-if="notice" class="academy-success" role="status"><CheckCircle2 :size="18"/>{{notice}}</div>
 <div v-if="!data&&!error" class="panel empty-state">در حال دریافت اطلاعات آکادمی...</div>
 <MeritReveal ref="reveal" :academy="data"/>
 <template v-if="data">
  <div v-if="data.demo" class="hint"><Info :size="17"/> محیط آزمایشی: هیچ وجه واقعی دریافت نمی‌شود و اعتبار قابل برداشت نیست.</div>
  <template v-if="!order">
   <div v-if="!selected" class="section-title"><div><h2>انتخاب مسیر</h2><p>شرایط هر مسیر را قبل از انتخاب بخوان.</p></div></div>
   <div v-if="!selected" class="package-grid">
    <article v-for="p in data.packages" :key="p.id" class="package-card" :class="{featured:p.featured,chosen:selected?.id===p.id}">
     <div class="package-icon"><span class="hp-prize" :data-prize="p.featured?'cup':p.training?'book':'game'" aria-hidden="true"></span><span v-if="p.featured" class="status-tag gold">مسیر پیشنهادی</span></div>
     <h3>{{p.title}}</h3><div class="package-price">{{fa(p.price)}} <small>تومان</small></div><p class="justify">{{p.description}}</p>
     <div class="package-features"><span><component :is="p.training?CheckCircle2:LockKeyhole" :size="17"/> {{p.training?'دسترسی به آموزش':'بدون دوره آموزشی'}}</span><span><component :is="p.market?CheckCircle2:LockKeyhole" :size="17"/> {{p.market?'شروع مشارکت پس از قبولی و تأیید مدیر':'بدون امکان مشارکت'}}</span><span><Wallet :size="17"/> {{p.gift?fa(p.gift)+' تومان هدیه پس از تأیید عضویت':'بدون اعتبار هدیه'}}</span></div>
     <button class="btn full" :class="p.featured?'primary':'subtle'" :disabled="!data.demo||busy" @click="selectPack(p)">انتخاب پکیج <ArrowLeft :size="17"/></button>
    </article>
   </div>
   <div v-if="selected" class="panel checkout-panel"><div class="panel-head"><div><h3>تأیید پرداخت آزمایشی</h3><p>{{selected.title}}</p></div><button class="text-btn" @click="selected=null">انصراف</button></div>
    <div class="checkout-total"><span>مبلغ سفارش (آزمایشی)</span><strong>{{fa(selected.price)}} تومان</strong></div>
    <p class="muted justify">هیچ پولی از حساب بانکی شما کسر نمی‌شود. قیمت و مزایای پکیج در زمان ثبت سفارش ذخیره می‌شوند. ارتقای پکیج هنوز فعال نیست.</p>
    <label class="toggle-row"><input type="checkbox" v-model="confirm"> شرایط ثبت آزمایشی را خواندم و تأیید می‌کنم.</label>
    <button class="btn primary" :disabled="!confirm||busy||!data.demo" @click="purchase">ثبت پرداخت آزمایشی</button>
   </div>
  </template>
  <template v-else>
   <details class="panel academy-summary academy-archive"><summary>اطلاعات عضویت و پکیج</summary><div class="panel-head"><div><h3>{{pack.title}}</h3><p>ثبت شده در {{dateFa(order.paid_at)}} · پرداخت آزمایشی</p></div><span class="status-tag" :class="data.market_access?'success':'gold'">{{data.market_access?'صلاحیت مشارکت تأیید شد':'مسیر عضویت'}}</span></div>
    <div class="academy-metrics"><div><small>مبلغ پکیج</small><strong>{{fa(pack.price)}} تومان</strong></div><div><small>اعتبار هدیه باقی‌مانده</small><strong class="gold-text">{{fa(data.gift_balance)}} تومان</strong></div><div><small>وضعیت صلاحیت</small><strong>{{statusLabels[attempt?.status]||'ارزیابی نشده'}}</strong></div></div>
    <div v-if="pack.market&&!data.market_access" class="hint"><LockKeyhole :size="16"/> اعتبار هدیه {{fa(pack.gift)}} تومان، پس از قبولی و تأیید مدیریت فعال خواهد شد.</div>
    <div v-if="data.approved&&!pack.market" class="hint"><Info :size="16"/> آموزش شما تأیید شده است؛ پکیج شما فقط آموزشی است و امکان شروع مشارکت را ندارد.</div>
    <div v-if="data.market_access" class="academy-success"><ShieldCheck :size="19"/> شما به سطح ۲ رسیده‌اید و می‌توانید در بازی‌های منتشرشده مشارکت کنید.</div>
   </details>
   <section v-if="data.approved" class="academy-earned"><button class="merit-replay" @click="reveal.open()"><img width="128" height="128" src="/play-art/merit-transparent.svg" alt="">تکرار جشن دریافت نشان</button><h2>{{data.market_access?'شایستگی شروع مشارکت تأیید شد':'ارزیابی آموزشی تأیید شد'}}</h2><p>{{data.market_access?'اکنون می‌توانی فرصت‌های خلق بازی را بررسی کنی.':'پکیج فعلی شامل دسترسی مشارکت نیست.'}}</p><a v-if="data.market_access" href="#/market" class="btn primary">فرصت‌های بازی‌سازی <ArrowLeft :size="18"/></a><a v-else href="#/dashboard" class="btn subtle">بازگشت به خانه</a></section>
   <button v-if="pack.training&&!learning&&!activeExam" class="text-btn academy-archive-link" @click="showArchive=!showArchive">{{showArchive?'بستن درس‌های تکمیل‌شده':'مرور درس‌های تکمیل‌شده'}}</button>
   <section v-if="pack.training&&(learning||showArchive)&&!activeExam" class="panel academy-learning">
    <div class="panel-head"><div><h3>دوره آشنایی با هیواد پلی</h3><p>{{fa(data.progress.completed)}} درس از {{fa(data.progress.total)}} درس تکمیل شده</p></div><span class="status-tag gold">{{fa(data.progress.percent)}}٪</span></div>
    <div class="academy-progress"><i :style="{width:data.progress.percent+'%'}"></i></div>
    <div v-if="data.lessons.length" class="lesson-layout">
     <button class="btn subtle lesson-picker" @click="showLessons=!showLessons">{{showLessons?'بستن فهرست درس‌ها':'فهرست درس‌ها'}}</button><nav v-if="showLessons" class="lesson-list" aria-label="درس‌ها"><button v-for="(l,i) in data.lessons" :key="l.id" class="lesson-link" :class="{selected:l.id===lessonId}" @click="openLesson(l.id)"><component :is="data.completed_ids.includes(l.id)?CheckCircle2:BookOpen" :size="18"/><div><b>{{fa(i+1)}}. {{l.title}}</b><small>{{fa(l.minutes)}} دقیقه</small></div><ArrowLeft :size="14"/></button></nav>
     <article v-if="lesson" class="lesson-body"><div class="eyebrow"><Clock3 :size="15"/> {{fa(lesson.minutes)}} دقیقه</div><h3>{{lesson.title}}</h3><p class="justify lesson-text">{{lesson.body}}</p>
      <a v-if="lesson.video_url" class="btn subtle" :href="lesson.video_url" target="_blank" rel="noopener noreferrer"><PlayCircle :size="18"/> مشاهده ویدئو آموزشی</a>
      <button class="btn primary" :disabled="busy||data.completed_ids.includes(lesson.id)" @click="complete"><CheckCircle2 :size="18"/>{{data.completed_ids.includes(lesson.id)?'تکمیل شده':'ثبت مطالعه و تکمیل درس'}}</button>
     </article>
    </div><div v-else class="empty-state">هنوز درسی منتشر نشده است.</div>
   </section>
   <section v-if="!data.approved&&(!learning||activeExam||attempt?.status==='pending')" class="panel academy-assessment">
    <div class="panel-head"><div><h3>ارزیابی صلاحیت</h3><p>آزمون و تأیید مدیر</p></div><ClipboardCheck :size="23" class="gold-text"/></div>
    <div v-if="attempt" class="exam-status"><span>{{statusLabels[examExpired?'expired':attempt.status]||attempt.status}}</span><strong v-if="attempt.score!==null">نمره {{fa(attempt.score)}} از ۱۰۰ · حد نصاب {{fa(attempt.pass_mark)}}</strong><p v-if="attempt.review_note" class="justify">{{attempt.review_note}}</p></div>
    <div v-if="attempt?.status==='in_progress'&&remaining>0&&questions.length" class="exam-form">
     <div class="exam-timer"><Clock3 :size="19"/> زمان باقی‌مانده: {{fa(Math.floor(remaining/60))}} دقیقه و {{fa(remaining%60)}} ثانیه</div>
     <button v-if="data.demo && data.can_skip_demo" class="btn subtle" :disabled="busy" @click="skipDemo">رد کردن آزمون آزمایشی با نمرهٔ ۸۰٪</button>
     <div class="question-progress"><span>سؤال {{fa(questionIndex+1)}} از {{fa(questions.length)}}</span><span>{{fa(answeredCount)}} پاسخ انتخاب‌شده</span></div><div class="academy-progress"><i :style="{width:100*answeredCount/Math.max(1,questions.length)+'%'}"></i></div>
     <fieldset v-if="currentQuestion" :key="currentQuestion.id" class="question-card"><legend>{{currentQuestion.prompt}}</legend><label v-for="(o,idx) in currentQuestion.options" :key="idx" class="answer-row" :class="{selected:answers[currentQuestion.id]===idx}"><input type="radio" :name="'q'+currentQuestion.id" :value="idx" v-model="answers[currentQuestion.id]"><b aria-hidden="true">{{fa(idx+1)}}</b><span>{{o}}</span></label></fieldset>
     <div class="exam-actions"><button class="btn subtle" :disabled="questionIndex===0" @click="prevQuestion">قبلی</button><button v-if="questionIndex<questions.length-1" class="btn primary" :disabled="!Number.isInteger(answers[currentQuestion.id])" @click="nextQuestion">سؤال بعدی <ArrowLeft :size="18"/></button><button v-else class="btn primary" :disabled="!canSubmit||busy" @click="submit">ثبت نهایی آزمون <ArrowLeft :size="18"/></button></div>
     <div class="exam-question-nav" aria-label="بازبینی سؤال‌ها"><button v-for="(q,i) in questions" :key="q.id" :class="{answered:Number.isInteger(answers[q.id]),current:i===questionIndex}" @click="questionIndex=i" :aria-label="'سؤال '+fa(i+1)">{{fa(i+1)}}</button></div>
    </div>
    <div v-else-if="canStart" class="form-stack">
     <details class="panel prep-guide">
      <summary>مرور روند ساخت و معیارهای موفقیت بازی</summary>
      <p><b>فرصت‌های بازی‌سازی و بازی‌های من</b> · در بازار، بودجه و شرایط پروژه‌ها را مقایسه کن. بعد از مشارکت، نقشهٔ راه، مأموریت فعلی و گزارش تولید در «بازی‌های من» است.</p>
      <p><b>شورا</b> · پیام گفتگو رأی نیست. انتخابت را پیش از پایان مهلت در رأی‌گیری ثبت کن. پس از پایان شورا، نتیجه را در همان بخش ببین.</p>
      <p><b>از ایده تا انتشار</b> · اول نمونه‌ای ساده را با مخاطب هدف امتحان کن. پیش از افزودن قابلیت، هزینه و زمان آن را بسنج. در انتشار محدود، خطاها و نقاط خروج بازیکنان را پیدا کن.</p>
      <p><b>ماندگاری بازیکنان</b> · دانلود، نصب و بازگشت سه معیار متفاوت‌اند. اگر از ۱۰۰ بازیکن جدید، ۲۵ نفر فردا برگردند، نرخ بازگشت روز بعد ۲۵٪ است. برای سنجش اثر یک تغییر، گروه‌های مشابه را در بازه‌های یکسان مقایسه کن.</p>
      <p><b>هزینه و درآمد</b> · هزینهٔ تبلیغ تقسیم بر تعداد بازیکنان جذب‌شده، هزینهٔ جذب هر نفر است. آن را با درآمد هر بازیکن مقایسه کن. برای سنجش نتیجهٔ مالی، کل هزینه‌های همان دوره را از درآمد کم کن. سهم درآمد و حق رأی قواعد جداگانه دارند و شرایط خروج در توافق پروژه مشخص می‌شود.</p>
     </details>
     <p class="muted justify">۳۰ دقیقه فرصت داری. حد نصاب ۷۰ از ۱۰۰ است. سؤال‌ها و ترتیب گزینه‌ها در هر آزمون تازه انتخاب می‌شوند. پس از قبولی، مدیر نتیجه را بررسی می‌کند. امکان سود یا زیان واقعی در آینده وجود دارد و هیچ درآمدی تضمین نمی‌شود.</p>
     <label class="toggle-row"><input type="checkbox" v-model="ack"><span>ساختار هیواد پلی، محدودیت بودجه، حق رأی، ریسک و شرایط مشارکت را مطالعه کرده‌ام.</span></label>
     <button class="btn primary" :disabled="!ack||busy" @click="start">آغاز آزمون صلاحیت</button>
    </div>
    <div v-else-if="attempt?.status==='pending'" class="hint"><Clock3 :size="17"/> حد نصاب را کسب کردی! نتیجه برای مدیر ارسال شد. پس از تأیید، نشان شایستگی همین‌جا نمایش داده می‌شود. <button class="text-btn" @click="load().then(()=>emit('updated'))">به‌روزرسانی</button><button v-if="data.solo_demo" class="btn subtle" :disabled="busy" @click="perform(()=>api('/demo-lab/approve','POST',{}),'مدیر آزمایشی نتیجه را تأیید کرد.')">شبیه‌سازی تأیید مدیر</button></div>
    <div v-else-if="!data.approved&&pack.training" class="hint"><LockKeyhole :size="17"/> برای شروع آزمون، تمام درس‌های منتشرشده را تکمیل کنید.</div>
   </section>
  </template>
 </template>
</template>

<style scoped>
.academy-step-track{
 --node:42px;
 display:grid;grid-template-columns:repeat(4,minmax(0,1fr));list-style:none;
 width:min(100%,700px);margin:30px 0 0;padding:0;isolation:isolate
}
.academy-step-track li{
 position:relative;display:grid;justify-items:center;gap:10px;
 color:#c1c4ce;font-size:13px;text-shadow:0 1px 5px #08090d;background:none;border:0;box-shadow:none;min-width:0
}
.academy-step-track li:not(:last-child)::after{
 content:"";position:absolute;top:calc(var(--node)/2 - 1px);
 right:calc(50% + var(--node)/2 + 8px);width:calc(100% - var(--node) - 16px);
 height:2px;border-radius:4px;background:#ffffff30
}
.academy-step-track span{
 display:grid;place-items:center;width:var(--node);height:var(--node);
 border-radius:50%;border:1px solid #ffffff38;background:none;
 box-shadow:none
}
.academy-step-track .step-done{color:#8fd4bc}
.academy-step-track .step-done span{color:inherit;background:none;border-color:#83c8ad80}
.academy-step-track li.step-done::after{background:#83c8ad70}
.academy-step-track [aria-current]{color:#ffdc63}
.academy-step-track [aria-current] span{
 color:#ffdc63;background:none;
 border-color:#ffe492;box-shadow:none;filter:drop-shadow(0 0 5px #ffbd2835)
}
@media(max-width:600px){
 .academy-step-track{--node:34px;margin-top:22px}
 .academy-step-track li{font-size:11px;gap:9px}
 .academy-step-track b{white-space:nowrap}
}
</style>
