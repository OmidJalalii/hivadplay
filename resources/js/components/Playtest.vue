<script setup>
import {ref,computed,watch} from 'vue';
import CropFilePicker from './CropFilePicker.vue';
import {api,fa,dateFa} from '../api';
import {gameFeedback} from '../gameFeedback';
const props=defineProps({project:Number,staff:Boolean});
const base='/projects/'+props.project+'/playtest';
const state=ref(null),version=ref(''),kind=ref('bug'),busy=ref(false),error=ref(''),notice=ref('');
const image=ref(null);watch(version,()=>image.value=null);
const metrics=['گرافیک','گیم‌پلی','سختی (۵ یعنی خیلی سخت)','جذابیت'];
const labels={new:'ارسال شد',reviewing:'در بررسی',accepted:'پذیرفته شد',fixed:'رفع شد',rejected:'رد شد'};
const current=computed(()=>state.value?.builds.find(b=>b.id===version.value));
async function load(page=1){
 error.value='';
 try{
  state.value=await api(base+'?page='+page);
  if(!current.value||!current.value.active)version.value=state.value.builds.find(b=>b.active)?.id||'';
 }catch(e){error.value=e.message}
}
async function post(path,form){
 if(busy.value)return;
 busy.value=true;error.value=notice.value='';
 try{
  const data=form?new FormData(form):{};
  if(path==='/feedback'&&image.value)data.append('image',image.value);
  await api(base+path,'POST',data);
  notice.value=path==='/feedback'?'بازخورد شما به تیم ساخت رسید.':'تغییرات ثبت شد.';
  if(path==='/feedback')gameFeedback('learning','بازخوردت به تیم ساخت رسید',
   'وضعیت بررسی را می‌توانی در «پیگیری بازخوردهای من» ببینی.');
  if(path==='/feedback'||path==='/versions'){form.reset();kind.value='bug';image.value=null}
  if(path==='/versions')version.value='';
  await load(path.startsWith('/feedback/')?state.value.items.current_page:1);
 }catch(e){error.value=e.message}finally{busy.value=false}
}
</script>
<template>
<details class="hp-tools lab-box" @toggle="$event.target.open&&!state&&load()">
 <summary>آزمایشگاه بازی · {{staff?'مدیریت نسخه‌ها و گزارش‌ها':'تست نسخه و ثبت بازخورد'}}</summary>
 <p role="alert" v-if="error">{{error}}</p><p role="status" v-if="notice">{{notice}}</p>
 <button class="text-btn" :disabled="busy" @click="load()">تازه‌سازی</button>
 <template v-if="state">
 <form v-if="staff" @submit.prevent="post('/versions',$event.target)">
  <label>نسخه<input name="version" required maxlength="60" placeholder="beta-1"></label>
  <label>لینک تست HTTPS<input name="url" type="url" dir="ltr" required pattern="https://.+" placeholder="https://"></label>
  <label>چه چیزی را تست کنیم؟<textarea name="notes" required maxlength="1500"/></label>
  <button class="btn primary" :disabled="busy">انتشار برای اعضای بازی</button>
 </form>
 <label>نسخه‌های بازی<select v-model="version"><option value="">انتخاب نسخه</option><option v-for="b in state.builds" :key="b.id" :value="b.id">{{b.version}} {{b.active?'':'· پایان تست'}}</option></select></label>
 <p v-if="!state.builds.length">هنوز نسخه‌ای برای تست منتشر نشده است.</p>
 <article v-if="current" :key="version">
  <p>{{current.notes}}</p>
  <a v-if="current.active" class="btn primary" :href="current.url" target="_blank" rel="noopener noreferrer">باز کردن نسخهٔ تست ↗</a>
  <button v-if="staff&&current.active" class="btn subtle" :disabled="busy" @click="post('/versions/'+version)">پایان تست این نسخه</button>
  <form v-if="!staff&&current.active" @submit.prevent="post('/feedback',$event.target)">
   <input type="hidden" name="build_id" :value="version">
   <label>نوع بازخورد<select name="kind" v-model="kind"><option value="bug">گزارش باگ</option><option value="rating">ارزیابی بازی</option></select></label>
   <div class="launch-gates" v-if="kind==='rating'"><label v-for="metric in metrics" :key="metric">{{metric}}<select name="ratings[]" required><option value="">از ۵</option><option v-for="n in 5" :key="n" :value="n">{{fa(n)}}</option></select></label></div>
   <label>{{kind==='bug'?'دستگاه، مراحل تکرار و مشکل مشاهده‌شده':'تجربه‌ات از بازی'}}<textarea name="body" required minlength="8" maxlength="2000"/></label>
   <CropFilePicker v-model="image" label="تصویر اختیاری تا ۳ مگابایت" :max-bytes="3*1024*1024" :disabled="busy"/>
   <button class="btn primary" :disabled="busy">ارسال بازخورد</button>
  </form>
 </article>
 <h3>{{staff?'بازخورد اعضا':'پیگیری بازخوردهای من'}} · همهٔ نسخه‌ها</h3>
 <article v-for="m in state.items.data" :key="m.id">
  <b>{{state.builds.find(b=>b.id===m.build_id)?.version}} · {{m.kind==='bug'?'باگ':'ارزیابی'}} · {{labels[m.state]}}</b>
  <small>{{dateFa(m.created_at)}}</small><p>{{m.body}}</p>
  <p v-if="m.ratings">{{JSON.parse(m.ratings).map((v,i)=>metrics[i]+' '+fa(v)).join(' · ')}}</p>
  <a v-if="Number(m.attached)" :href="'/api/v1'+base+'/image/'+m.id" target="_blank" rel="noopener" class="playtest-image-preview" data-image-zoom><img :src="'/api/v1'+base+'/image/'+m.id" alt="تصویر بازخورد" loading="lazy"/>مشاهده تصویر ↗</a>
  <p v-if="m.reply">پاسخ تیم · {{m.reply}}</p>
  <form v-if="staff" @submit.prevent="post('/feedback/'+m.id,$event.target)">
   <select name="state" aria-label="وضعیت بررسی" required><option value="">تغییر وضعیت</option><option v-for="k in ['reviewing','accepted','fixed','rejected']" :key="k" :value="k">{{labels[k]}}</option></select>
   <textarea aria-label="پاسخ تیم" name="reply" required maxlength="1200" placeholder="پاسخ تیم تولید"/>
   <button class="btn subtle" :disabled="busy">ثبت پاسخ</button>
  </form>
 </article>
 <button v-if="state.items.prev_page_url" class="btn subtle" @click="load(state.items.current_page-1)">قبلی</button>
 <button v-if="state.items.next_page_url" class="btn subtle" @click="load(state.items.current_page+1)">بعدی</button>
 </template>
</details>
</template>
