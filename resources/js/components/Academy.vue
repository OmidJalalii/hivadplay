<script setup>
import {ref,computed,onMounted,onBeforeUnmount} from 'vue';
import {GraduationCap,BookOpen,ShieldCheck,CheckCircle2,LockKeyhole,Wallet,ArrowLeft,Clock3,Sparkles,Info,PlayCircle,ClipboardCheck} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
const emit=defineEmits(['updated','auth-error']);
const data=ref(null),busy=ref(false),error=ref(''),notice=ref(''),selected=ref(null),confirm=ref(false),lessonId=ref(null),ack=ref(false),answers=ref({}),clock=ref(Date.now());
let timer;
const order=computed(()=>data.value?.order);
const pack=computed(()=>order.value?.snapshot);
const lesson=computed(()=>data.value?.lessons.find(x=>x.id===lessonId.value));
const attempt=computed(()=>data.value?.attempt);
const remaining=computed(()=>Math.max(0,Math.floor((new Date(attempt.value?.expires_at||0).getTime()-clock.value)/1000)));
const questions=computed(()=>attempt.value?.questions||[]);
const statusLabels={in_progress:'آزمون فعال',pending:'در انتظار بررسی مدیر',failed:'نیاز به تلاش مجدد',approved:'صلاحیت تأیید شده',rejected:'رد شده',expired:'مهلت پایان یافته'};
const canStart=computed(()=>order.value&&(!pack.value.training||(data.value.progress.total>0&&data.value.progress.completed===data.value.progress.total))&&!['pending','approved'].includes(attempt.value?.status));
const canSubmit=computed(()=>questions.value.length>0&&questions.value.every(q=>Number.isInteger(answers.value[q.id]))&&remaining.value>0);
async function load(){try{const next=await api('/academy');data.value=next;if(!lessonId.value&&next.lessons.length)lessonId.value=next.lessons.find(x=>!next.completed_ids.includes(x.id))?.id||next.lessons[0].id;}catch(e){error.value=e.message;emit('auth-error',e);}}
async function perform(fn,message){if(busy.value)return;busy.value=true;error.value='';notice.value='';try{await fn();notice.value=message;await load();emit('updated');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
function selectPack(p){selected.value=p;confirm.value=false;error.value='';}
async function purchase(){if(!selected.value||!confirm.value)return;const p=selected.value;await perform(async()=>{await api('/academy/purchase','POST',{package_id:p.id,expected_price:p.price,confirm:true});selected.value=null;confirm.value=false;},'پرداخت آزمایشی ثبت شد.');}
async function complete(){if(!lesson.value)return;await perform(()=>api('/academy/lessons/'+lesson.value.id+'/complete','POST',{}),'پیشرفت درس ثبت شد.');}
async function start(){if(!ack.value)return;await perform(async()=>{await api('/academy/exam/start','POST',{acknowledged:true});answers.value={};},'آزمون آغاز شد.');}
async function submit(){if(!canSubmit.value)return;await perform(async()=>{await api('/academy/exam/'+attempt.value.id+'/submit','POST',{answers:answers.value});answers.value={};},'پاسخ‌ها ثبت شدند. نتیجه در همین صفحه نمایش داده می‌شود.');}
onMounted(()=>{load().then(()=>{if(data.value)emit('updated');});timer=setInterval(()=>clock.value=Date.now(),1000);});onBeforeUnmount(()=>clearInterval(timer));
</script>
<template>
 <section class="academy-banner">
  <div><div class="eyebrow"><GraduationCap :size="17"/> HIVAD PLAY ACADEMY</div><h2>از یادگیری تا <span>خلق بازی</span></h2><p class="justify">صنعت بازی را بشناسید، قواعد مشارکت را یاد بگیرید و برای ورود آگاهانه به بازار آماده شوید.</p></div>
  <div class="academy-emblem"><GraduationCap :size="58"/><Sparkles class="emblem-star" :size="23"/></div>
 </section>
 <div v-if="error" class="error-box" role="alert">{{error}} <button class="text-btn" @click="load">تلاش مجدد</button></div>
 <div v-if="notice" class="academy-success" role="status"><CheckCircle2 :size="18"/>{{notice}}</div>
 <div v-if="!data&&!error" class="panel empty-state">در حال دریافت اطلاعات آکادمی...</div>
 <template v-if="data">
  <div v-if="data.demo" class="hint"><Info :size="17"/> محیط آزمایشی: هیچ وجه واقعی دریافت نمی‌شود و اعتبار قابل برداشت نیست.</div>
  <template v-if="!order">
   <div class="section-title"><div><h2>مسیر ورود خود را انتخاب کنید</h2><p>پکیج‌ها و قیمت‌های تعریف‌شده توسط مدیریت</p></div></div>
   <div class="package-grid">
    <article v-for="p in data.packages" :key="p.id" class="package-card" :class="{featured:p.featured,chosen:selected?.id===p.id}">
     <div class="package-icon"><component :is="p.market?ShieldCheck:BookOpen" :size="25"/><span v-if="p.featured" class="status-tag gold">مسیر پیشنهادی</span></div>
     <h3>{{p.title}}</h3><div class="package-price">{{fa(p.price)}} <small>تومان</small></div><p class="justify">{{p.description}}</p>
     <div class="package-features"><span><component :is="p.training?CheckCircle2:LockKeyhole" :size="17"/> {{p.training?'دسترسی به آموزش':'بدون دوره آموزشی'}}</span><span><component :is="p.market?CheckCircle2:LockKeyhole" :size="17"/> {{p.market?'بازار پس از تأیید صلاحیت':'بدون دسترسی به بازار'}}</span><span><Wallet :size="17"/> {{p.gift?fa(p.gift)+' تومان اعتبار هدیه مشروط':'بدون اعتبار هدیه'}}</span></div>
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
   <section class="panel academy-summary"><div class="panel-head"><div><h3>{{pack.title}}</h3><p>ثبت شده در {{dateFa(order.paid_at)}} · پرداخت آزمایشی</p></div><span class="status-tag" :class="data.market_access?'success':'gold'">{{data.market_access?'بازار تأیید شده':'مسیر عضویت'}}</span></div>
    <div class="academy-metrics"><div><small>مبلغ پکیج</small><strong>{{fa(pack.price)}} تومان</strong></div><div><small>اعتبار هدیه فعال</small><strong class="gold-text">{{fa(data.gift_balance)}} تومان</strong></div><div><small>وضعیت صلاحیت</small><strong>{{statusLabels[attempt?.status]||'ارزیابی نشده'}}</strong></div></div>
    <div v-if="pack.market&&!data.market_access" class="hint"><LockKeyhole :size="16"/> اعتبار هدیه {{fa(pack.gift)}} تومان، پس از قبولی و تأیید مدیریت فعال خواهد شد.</div>
    <div v-if="data.approved&&!pack.market" class="hint"><Info :size="16"/> صلاحیت آموزشی تأیید شده، اما پکیج آموزش صرف دسترسی بازار ندارد.</div>
    <div v-if="data.market_access" class="academy-success"><ShieldCheck :size="19"/> سطح دو فعال است. بازار فصلی در فاز بعدی توسعه فعال خواهد شد.</div>
   </section>
   <section v-if="pack.training" class="panel">
    <div class="panel-head"><div><h3>دوره آشنایی با هیواد پلی</h3><p>{{fa(data.progress.completed)}} درس از {{fa(data.progress.total)}} درس تکمیل شده</p></div><span class="status-tag gold">{{fa(data.progress.percent)}}٪</span></div>
    <div class="academy-progress"><i :style="{width:data.progress.percent+'%'}"></i></div>
    <div v-if="data.lessons.length" class="lesson-layout">
     <nav class="lesson-list" aria-label="درس‌ها"><button v-for="(l,i) in data.lessons" :key="l.id" class="lesson-link" :class="{selected:l.id===lessonId}" @click="lessonId=l.id"><component :is="data.completed_ids.includes(l.id)?CheckCircle2:BookOpen" :size="18"/><div><b>{{fa(i+1)}}. {{l.title}}</b><small>{{fa(l.minutes)}} دقیقه</small></div><ArrowLeft :size="14"/></button></nav>
     <article v-if="lesson" class="lesson-body"><div class="eyebrow"><Clock3 :size="15"/> {{fa(lesson.minutes)}} دقیقه</div><h3>{{lesson.title}}</h3><p class="justify lesson-text">{{lesson.body}}</p>
      <a v-if="lesson.video_url" class="btn subtle" :href="lesson.video_url" target="_blank" rel="noopener noreferrer"><PlayCircle :size="18"/> مشاهده ویدئو آموزشی</a>
      <button class="btn primary" :disabled="busy||data.completed_ids.includes(lesson.id)" @click="complete"><CheckCircle2 :size="18"/>{{data.completed_ids.includes(lesson.id)?'تکمیل شده':'ثبت مطالعه و تکمیل درس'}}</button>
     </article>
    </div><div v-else class="empty-state">هنوز درسی منتشر نشده است.</div>
   </section>
   <section class="panel">
    <div class="panel-head"><div><h3>ارزیابی صلاحیت</h3><p>آزمون دانشی و بررسی نهایی مدیریت</p></div><ClipboardCheck :size="23" class="gold-text"/></div>
    <div v-if="attempt" class="exam-status"><span>{{statusLabels[attempt.status]||attempt.status}}</span><strong v-if="attempt.score!==null">نمره {{fa(attempt.score)}} از ۱۰۰ · حد نصاب {{fa(attempt.pass_mark)}}</strong><p v-if="attempt.review_note" class="justify">{{attempt.review_note}}</p></div>
    <div v-if="attempt?.status==='in_progress'&&remaining>0&&questions.length" class="exam-form">
     <div class="exam-timer"><Clock3 :size="19"/> زمان باقی‌مانده: {{fa(Math.floor(remaining/60))}} دقیقه و {{fa(remaining%60)}} ثانیه</div>
     <fieldset v-for="(q,i) in questions" :key="q.id" class="question-card"><legend>{{fa(i+1)}}. {{q.prompt}}</legend><label v-for="(o,idx) in q.options" :key="idx" class="answer-row" :class="{selected:answers[q.id]===idx}"><input type="radio" :name="'q'+q.id" :value="idx" v-model="answers[q.id]"><span>{{o}}</span></label></fieldset>
     <button class="btn primary" :disabled="!canSubmit||busy" @click="submit">ثبت نهایی آزمون <ArrowLeft :size="18"/></button>
    </div>
    <div v-else-if="canStart" class="form-stack">
     <p class="muted justify">حد نصاب آزمایشی ۷۰ از ۱۰۰ و مدت آزمون ۳۰ دقیقه است. قبولی به‌معنی تأیید خودکار بازار نیست. امکان سود یا زیان واقعی در آینده وجود دارد و هیچ درآمدی تضمین نمی‌شود.</p>
     <label class="toggle-row"><input type="checkbox" v-model="ack"><span>ساختار هیواد پلی، محدودیت بودجه، حق رأی، ریسک و شرایط مشارکت را مطالعه کرده‌ام.</span></label>
     <button class="btn primary" :disabled="!ack||busy" @click="start">آغاز آزمون صلاحیت</button>
    </div>
    <div v-else-if="attempt?.status==='pending'" class="hint"><Clock3 :size="17"/> درخواست شما در صف بررسی مدیر است. برای دریافت وضعیت جدید، صفحه را به‌روزرسانی کنید. <button class="text-btn" @click="load().then(()=>emit('updated'))">به‌روزرسانی</button></div>
    <div v-else-if="!data.approved&&pack.training" class="hint"><LockKeyhole :size="17"/> برای شروع آزمون، تمام درس‌های منتشرشده را تکمیل کنید.</div>
   </section>
  </template>
 </template>
</template>
