<script setup>
import {formatDuration} from "../productionEstimate";
import {computed} from 'vue';
import {MessageCircle,Vote,Wallet,Plus,Trash2,ArrowUp,ArrowDown} from 'lucide-vue-next';
import {fa} from '../api';
const props=defineProps({modelValue:{type:Object,required:true},disabled:Boolean});
const emit=defineEmits(['update:modelValue']);
const order=['discussion','capital','vote'];
const labels={discussion:'گفتگو',capital:'افزایش اختیاری مشارکت',vote:'رأی‌گیری نهایی'};
const icons={discussion:MessageCircle,capital:Wallet,vote:Vote};
const steps=computed(()=>props.modelValue.decision_steps||[]);
const mode=computed(()=>props.modelValue.flexible_flow?'flexible':props.modelValue.decision_steps?'custom':props.modelValue.flow_mode||'legacy');
const minutes=s=>Number(s.minutes??Number(s.hours||0)*60);
const totalMinutes=rows=>rows.reduce((total,step)=>total+minutes(step),0);
const total=computed(()=>totalMinutes(steps.value));
const hours=s=>Math.floor(minutes(s)/60);
const remainder=s=>minutes(s)%60;
function setDuration(i,h,m){
 const duration=h*60+m;
 update(steps.value.map((s,j)=>{
  if(i!==j)return s;
  const {hours,minutes,...step}=s;
  return m?{...step,minutes:duration}:{...step,hours:h};
 }));
}
const flexible=computed(()=>mode.value==='flexible');
const available=computed(()=>flexible.value?order:order.filter(k=>k!=='vote'&&!steps.value.some(s=>s.kind===k)));
function update(rows){emit('update:modelValue',{...props.modelValue,flow_mode:'compact',decision_steps:rows,council_hours:Math.max(1,Math.ceil(totalMinutes(rows)/60))});}
function flexibleStep(step){
 return {title:labels[step.kind],description:'',chat_open:step.kind==='discussion',
  vote_open:step.kind==='vote',capital_open:step.kind==='capital',visibility:'secret',...step};
}
function changeMode(value){
 const defaults=[{kind:'discussion',hours:24},{kind:'vote',hours:24,visibility:'secret'}];
 if(value==='flexible'){
  const rows=(steps.value.length?steps.value:defaults).map(flexibleStep);
  emit('update:modelValue',{...props.modelValue,flow_mode:'compact',flexible_flow:true,decision_steps:rows,council_hours:Math.ceil(totalMinutes(rows)/60)});
  return;
 }
 const rules={...props.modelValue,flow_mode:value};
 delete rules.flexible_flow;
 delete rules.decision_steps;
 if(value==='custom'){rules.flow_mode='compact';rules.decision_steps=defaults;rules.council_hours=48;}
 emit('update:modelValue',rules);
}
function add(kind){
 if(!available.value.includes(kind))return;
 if(flexible.value){update([...steps.value.slice(0,-1),flexibleStep({kind,hours:1}),steps.value.at(-1)]);return;}
 update([...steps.value,{kind,hours:12}].sort((a,b)=>order.indexOf(a.kind)-order.indexOf(b.kind)));
}
function move(i,offset){
 const rows=steps.value.slice(),dest=i+offset;
 if(dest<0||dest>=rows.length-1)return;
 [rows[i],rows[dest]]=[rows[dest],rows[i]];
 update(rows);
}
function change(i,k,v){update(steps.value.map((s,j)=>i===j?{...s,[k]:v}:s));}
function remove(i){if(flexible.value?i<steps.value.length-1:steps.value[i]?.kind!=='vote')update(steps.value.filter((_,j)=>i!==j));}
</script>
<template>
 <section class="level-flow-builder">
 <div class="level-flow-head"><div><h4>روند داخلی سطح</h4><small>نوبت‌های این سطح پس از ورود اعضا اجرا می‌شوند.</small></div><label>الگو<select :value="mode" :disabled="disabled" @change="changeMode($event.target.value)"><option value="flexible">چینش آزاد نوبت‌ها</option><option value="custom">سفارشی قبلی</option><option value="compact">ساده (الگوی قبلی)</option><option value="legacy">کلاسیک (الگوی قبلی)</option></select></label></div>
 <template v-if="flexible">
  <div v-for="(step,i) in steps" :key="i" class="level-flow-step">
   <span class="level-flow-num">{{fa(i+1)}}</span><component :is="icons[step.kind]" :size="20"/>
   <b>{{i===steps.length-1?'رأی نهایی محرمانه':step.title||labels[step.kind]}}</b>
   <div v-if="i<steps.length-1" class="level-flow-actions">
    <button type="button" class="icon-btn" aria-label="نوبت بالاتر" :disabled="disabled||i===0" @click="move(i,-1)"><ArrowUp :size="16"/></button>
    <button type="button" class="icon-btn" aria-label="نوبت پایین‌تر" :disabled="disabled||i===steps.length-2" @click="move(i,1)"><ArrowDown :size="16"/></button>
    <button type="button" class="icon-btn" aria-label="حذف نوبت" :disabled="disabled" @click="remove(i)"><Trash2 :size="17"/></button>
   </div>
   <div class="level-flow-fields">
    <label v-if="i<steps.length-1">نوع نوبت<select :value="step.kind" :disabled="disabled" @change="change(i,'kind',$event.target.value)"><option v-for="kind in order" :key="kind" :value="kind">{{kind==='vote'?'رأی‌گیری':labels[kind]}}</option></select></label>
    <label>عنوان نوبت<input :value="step.title" :disabled="disabled" @input="change(i,'title',$event.target.value)" maxlength="120" required></label>
    <label>مدت (ساعت)<input type="number" min="0" max="720" :value="hours(step)" :disabled="disabled" @input="setDuration(i,$event.target.valueAsNumber||0,remainder(step))" required></label>
    <label>مدت (دقیقه)<input type="number" min="0" max="59" :value="remainder(step)" :disabled="disabled" @input="setDuration(i,hours(step),$event.target.valueAsNumber||0)" required><small class="muted">معادل {{formatDuration(minutes(step))}}</small></label>
    <label v-if="i<steps.length-1&&(step.kind==='vote'||step.vote_open)">نمایش رأی<select :value="step.visibility" :disabled="disabled" @change="change(i,'visibility',$event.target.value)"><option value="secret">محرمانه</option><option value="public">شفاف برای اعضا</option></select></label>
    <label class="flow-description">توضیح نوبت<textarea rows="2" maxlength="600" :value="step.description" :disabled="disabled" @input="change(i,'description',$event.target.value)" required/></label>
   </div>
   <div class="level-flow-fields">
    <label v-for="(flag,kind) in {discussion:'chat_open',vote:'vote_open',capital:'capital_open'}" :key="flag" class="toggle-row">
     <input type="checkbox" :checked="step.kind===kind||step[flag]" :disabled="disabled||step.kind===kind" @change="change(i,flag,$event.target.checked)">
     {{kind==='vote'?'رأی‌گیری باز':kind==='capital'?'افزایش مشارکت باز':'گفتگو باز'}}
    </label>
   </div>
  </div>
  <div class="level-flow-add"><button v-for="kind in available" :key="kind" type="button" class="btn subtle" :disabled="disabled" @click="add(kind)"><Plus :size="16"/> افزودن {{kind==='vote'?'رأی‌گیری':labels[kind]}}</button></div>
  <small>زمان کل {{formatDuration(total)}}. رأی‌های بین مسیر پیش‌نظرسنجی‌اند. نتیجه از رأی محرمانهٔ پایانی محاسبه می‌شود.</small>
  <p v-if="total>43200||steps.some(step=>minutes(step)<1)" class="error-box">هر نوبت حداقل یک دقیقه و مجموع نوبت‌ها حداکثر ۷۲۰ ساعت باشد.</p>
 </template>
 <template v-else-if="mode==='custom'">
  <div v-for="(s,i) in steps" :key="s.kind" class="level-flow-step"><span class="level-flow-num">{{fa(i+1)}}</span><component :is="icons[s.kind]" :size="20"/><b>{{labels[s.kind]}}</b><button v-if="s.kind!=='vote'" type="button" class="icon-btn" :disabled="disabled" :aria-label="'حذف '+labels[s.kind]" @click="remove(i)"><Trash2 :size="17"/></button><div class="level-flow-fields"><label>مدت (ساعت)<input type="number" min="0" max="720" required :disabled="disabled" :value="hours(s)" @input="setDuration(i,$event.target.valueAsNumber||0,remainder(s))"/></label><label>مدت (دقیقه)<input type="number" min="0" max="59" required :disabled="disabled" :value="remainder(s)" @input="setDuration(i,hours(s),$event.target.valueAsNumber||0)"/><small class="muted">معادل {{formatDuration(minutes(s))}}</small></label><label v-if="s.kind==='vote'">نمایش رأی<select :disabled="disabled" :value="s.visibility" @change="change(i,'visibility',$event.target.value)"><option value="secret">محرمانه تا پایان</option><option value="public">شفاف برای اعضای بازی</option></select></label></div></div>
  <div class="level-flow-add"><button v-for="k in available" :key="k" type="button" class="btn subtle" :disabled="disabled" @click="add(k)"><Plus :size="16"/> افزودن {{labels[k]}}</button></div>
  <small>زمان کل تصمیم: {{formatDuration(total)}}. گفتگو بدون ثبت رأی است؛ رأی نهایی در نوبت خودش انجام می‌شود. در صورت تساوی، قواعد فعلی شورا برقرارند.</small><p v-if="total>43200" class="error-box">زمان کل نباید بیشتر از ۷۲۰ ساعت باشد.</p><p v-if="steps.some(s=>minutes(s)<1)" class="error-box">مدت هر نوبت باید دست‌کم یک دقیقه باشد.</p>
 </template>
 <small v-else>الگوی قبلی بدون تغییر باقی می‌ماند. برای کم یا زیاد کردن نوبت‌ها، الگوی سفارشی را انتخاب کنید.</small>
 </section>
</template>
<style scoped>
.level-flow-builder{display:grid;gap:10px;border:1px solid #d4b15b40;background:#16181f;padding:12px;border-radius:12px;min-width:0}.level-flow-head{display:flex;align-items:end;justify-content:space-between;gap:10px;flex-wrap:wrap}.level-flow-head h4{margin:0;color:#eac66f;font-size:15px}.level-flow-builder small{color:#bfc1ca;font-size:12px;line-height:1.75}.level-flow-step{display:grid;grid-template-columns:26px 22px minmax(0,1fr) auto;align-items:center;gap:8px;padding:10px;border:1px solid #ffffff16;border-radius:10px;background:#24262d}.level-flow-num{display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:#d4b15b20;color:#efd28b}.level-flow-step>svg{color:#efd28b}.level-flow-step b{font-size:13px}.level-flow-fields{grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,130px),1fr));gap:8px}.level-flow-add{display:flex;gap:6px;flex-wrap:wrap}.level-flow-add button{min-height:42px}
.level-flow-actions{display:flex;gap:4px;flex-wrap:wrap}.flow-description{grid-column:1/-1}
</style>