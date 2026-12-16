<script setup>
import {ref,computed,onMounted} from 'vue';
import {api,fa,dateFa} from '../api';
const props=defineProps({memberId:Number,compact:Boolean,admin:Boolean,initials:String,avatarUrl:String,editableAvatar:Boolean});
const emit=defineEmits(['edit-avatar']);
const info=ref(),error=ref(''),season=ref(),busy=ref(false),notice=ref(''),reveal=ref(false);
const names=['تازه‌وارد','کاوشگر','ایده‌پرداز','تصمیم‌ساز','استراتژیست','معمار بازی','تهیه‌کننده','اسطورهٔ هیواد'];
const art=['book','compass','target','game','shield','launch','cup','chest'];
const colors=['#afc2df','#68e2c7','#65cafa','#cb9dff','#ff9866','#ffdb61','#ff7cba','#fff4af'];
const goals={lesson:'یک درس را کامل کن',exam:'تأیید ارزیابی را بگیر',vote:'در شورای بازی رأی بده و مرحله را کامل کن',peer:'از عضوی تازه در مرحلهٔ تکمیل‌شده بازخورد مفید بگیر',test:'گزارش مفید برای یک نسخهٔ تست ثبت کن تا تیم تأیید کند'};
const next=computed(()=>info.value.thresholds[info.value.grade]);
const missions=computed(()=>Object.keys(goals).filter(k=>info.value.weights[k]&&
 (k==='exam'?!info.value.counts.exam:k==='lesson'?!info.value.counts.exam&&info.value.training:info.value.market))
 .sort((a,b)=>info.value.counts[a]-info.value.counts[b]).slice(0,2));
async function sync(action='load',frame){
 if(busy.value)return;
 error.value=notice.value='';busy.value=true;
 try{
  const root=props.admin?'/admin/experience':'/experience';
  if(action==='season'){season.value=await api(root+'/season');return}
  info.value=action==='load'?await api(root):action==='save'?await api(root,'PUT',info.value):await api(root+'/frame','PUT',{frame});
  if(action!=='load')notice.value='ذخیره شد.';
  if(!props.admin&&props.memberId){
   const key='hp-grade-'+props.memberId;
   try{
    const old=Number(localStorage.getItem(key));
    reveal.value=old>0&&info.value.grade>old;
    localStorage.setItem(key,String(info.value.grade));
   }catch{}
  }
 }catch(e){error.value=e.message}finally{busy.value=false}
}
onMounted(()=>sync());
</script>
<template>
<div v-if="error&&!compact" class="error-box">{{error}} <button @click="sync()">تلاش مجدد</button></div>
<section v-if="info&&admin" class="hp-tools lab-box">
 <h3>مدیریت امتیاز و پاداش</h3>
 <p>تغییرها برای سوابق قبلی هم محاسبه می‌شوند. با هر درجه، نشان و قاب آن باز می‌شود. مقدار صفر امتیاز آن فعالیت را غیرفعال می‌کند.</p>
 <form @submit.prevent="sync('save')">
  <div class="launch-gates"><label v-for="(label,key) in goals" :key="key">{{label}}<input type="number" min="0" max="500" required v-model.number="info.weights[key]"></label></div>
  <h4>حد امتیاز هر درجه</h4>
  <div class="launch-gates"><label v-for="(name,i) in names" :key="name">{{name}}<input v-model.number="info.thresholds[i]" type="number" required min="0" max="100000" :disabled="!i"></label></div>
  <button class="btn primary" :disabled="busy">ذخیرهٔ قواعد XP</button>
 </form>
 <p role="status">{{notice}}</p>
</section>
<section v-else-if="info" class="xp-card hp-tools" :style="{'--ring':colors[info.frame-1]}">
 <div v-if="reveal" class="xp-up" role="status">درجه‌ات بالا رفت! نشان {{names[info.grade-1]}} باز شد.</div>
 <div class="xp-head">
  <component :is="editableAvatar?'button':'div'" class="xp-ring" :class="{'xp-ring-editable':editableAvatar}" :type="editableAvatar?'button':undefined" :aria-label="editableAvatar?'ویرایش تصویر قاب پروفایل':undefined" @click="editableAvatar&&emit('edit-avatar')"><img v-if="avatarUrl" class="xp-photo" :src="avatarUrl" alt=""/><b v-else-if="initials">{{initials}}</b><span v-else class="hp-prize" :data-prize="art[info.frame-1]"></span></component>
  <div class="xp-bar">
   <div class="xp-bar-heading"><b>{{names[info.grade-1]}}</b><bdi class="xp-points" dir="ltr">{{fa(info.total)}} XP</bdi></div>
   <progress aria-label="پیشرفت درجه" :value="next?info.total-info.thresholds[info.grade-1]:1" :max="next?next-info.thresholds[info.grade-1]:1"/>
   <small>{{next?fa(next-info.total)+' امتیاز تا '+names[info.grade]:'بالاترین درجهٔ باشگاه'}}</small>
  </div>
  <a v-if="compact" class="text-btn" href="#/club">قاب‌ها ←</a>
 </div>
 <template v-if="!compact">
  <h3>مأموریت‌های من</h3>
  <a class="xp-goal" v-for="k in missions" :key="k" :href="['lesson','exam'].includes(k)?'#/academy':'#/portfolio'">{{goals[k]}} <strong>+{{fa(info.weights[k])}} XP</strong></a>
  <details><summary>ریز امتیازها و شرایط دریافت</summary>
   <p v-for="(label,key) in goals" :key="key">{{label}} · {{fa(info.counts[key])}} × {{fa(info.weights[key])}} XP</p>
   <p>هر درس، تأیید آکادمی، شورای پایان‌یافته، عضو متمایز و نسخه با گزارش پذیرفته یا رفع‌شده یک بار محاسبه می‌شود. XP اعتبار مالی یا قدرت رأی نیست.</p>
  </details>
  <h3>نشان و قاب پروفایل</h3>
  <div class="xp-frames">
   <button v-for="(name,i) in names" :key="name" :disabled="busy||i>=info.grade" :style="{'--ring':colors[i]}" :aria-pressed="i+1===info.frame" @click="sync('frame',i+1)">
    <span class="hp-prize" :data-prize="art[i]"/><b>{{name}}</b><small>{{i+1===info.frame?'✓ انتخاب شده':i>=info.grade?fa(info.thresholds[i])+' XP':'انتخاب قاب'}}</small>
   </button>
  </div>
  <p role="status">{{notice}}</p>
  <details v-if="info.market" @toggle="$event.target.open&&sync('season')">
   <summary>لیگ تجربهٔ این فصل</summary>
   <p>رتبه‌بندی سه‌ماههٔ میلادی با نام‌های نمایشی مجاز باشگاه. بازخورد تأییدشده در فصل ارسال محاسبه می‌شود.</p>
   <template v-if="season"><small>{{dateFa(season.from)}} تا {{dateFa(season.until)}}</small>
    <p v-if="!season.rows.length">هنوز امتیازی برای نمایش عمومی ثبت نشده است.</p>
    <div class="xp-goal" v-for="(row,i) in season.rows" :key="row.alias">{{fa(season.rows.findIndex(x=>x.total===row.total)+1)}} · {{row.alias}} <strong>{{fa(row.total)}} XP</strong></div>
   </template>
  </details>
 </template>
</section>
</template>
<style scoped>
.xp-card{margin:14px 0;background:radial-gradient(ellipse at right,#73511c55,transparent 55%),#141721;padding:18px}
.xp-head,.xp-goal{display:flex;align-items:center;gap:14px;justify-content:space-between}
.xp-bar{display:grid;gap:7px;flex:1;min-width:0}
.xp-bar-heading{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:4px 10px}
.xp-points{padding:2px 8px;border:1px solid #e7c47235;border-radius:6px;background:#e7c47212;color:#f2d892;font-size:.78rem;font-weight:700;white-space:nowrap}
.xp-bar small{color:#c6c8d1}
.xp-bar progress{appearance:none;-webkit-appearance:none;display:block;inline-size:100%;block-size:8px;margin:0;overflow:hidden;border:0;border-radius:999px;background:#ffffff1c;color:#e7bc60;accent-color:#e7bc60}
.xp-bar progress::-webkit-progress-bar{background:#ffffff1c;border-radius:999px}
.xp-bar progress::-webkit-progress-value{background:linear-gradient(to left,#ffe4a3,#c99236);border-radius:999px}
.xp-bar progress::-moz-progress-bar{background:linear-gradient(to left,#ffe4a3,#c99236);border-radius:999px}
.xp-ring{display:grid;place-items:center;border:2px solid var(--ring);width:64px;height:64px;flex:none;border-radius:50%;box-shadow:0 0 12px color-mix(in srgb,var(--ring),transparent 66%),inset 0 0 20px #0008;color:var(--ring);background:#181821;font-size:22px}
.xp-ring-editable{cursor:pointer;padding:0;font:inherit}.xp-ring-editable:focus-visible{outline:2px solid var(--ring);outline-offset:3px}.xp-photo{width:100%;height:100%;object-fit:cover;border-radius:50%;min-width:0;min-height:0}.xp-card .hp-prize{--size:52px}
.xp-card h3,.xp-card details{margin:20px 0 12px}
.xp-goal{border-bottom:1px solid #ffffff16;padding:12px 0;color:white;font-size:14px}
.xp-goal strong{color:#7debd8;white-space:nowrap;direction:ltr}
.xp-frames{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(120px,100%),1fr));gap:10px}
.xp-frames button{display:grid;justify-items:center;gap:5px;background:#10121a;border:1px solid #ffffff22;color:var(--ring);border-radius:15px;padding:10px;font:inherit}
.xp-frames button[aria-pressed=true]{border-color:var(--ring);box-shadow:inset 0 0 16px #ffd54921}
.xp-frames button:disabled{filter:grayscale(1);opacity:.65}
.xp-up{color:#ffdb68;padding:15px;text-align:center;font-weight:800;background:radial-gradient(ellipse,#734a19,transparent)}
@media(prefers-reduced-motion:no-preference){.xp-up{animation:unlock .65s ease-out both}}
@keyframes unlock{from{transform:scale(.8) translateY(8px);opacity:0}to{opacity:1;transform:none}}
@media(max-width:480px){.xp-card{padding:12px}.xp-head{flex-wrap:wrap;gap:9px}.xp-bar{flex-basis:130px;font-size:13px}}
</style>
