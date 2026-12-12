<script setup>
import {computed} from 'vue';
import {MessageCircle,Vote,Wallet,Plus,Trash2,LockKeyhole} from 'lucide-vue-next';
import {fa} from '../api';
const props=defineProps({modelValue:{type:Object,required:true},disabled:Boolean});
const emit=defineEmits(['update:modelValue']);
const order=['discussion','capital','vote'];
const labels={discussion:'گفتگو',capital:'افزایش اختیاری مشارکت',vote:'رأی‌گیری نهایی'};
const icons={discussion:MessageCircle,capital:Wallet,vote:Vote};
const steps=computed(()=>props.modelValue.decision_steps||[]);
const mode=computed(()=>props.modelValue.decision_steps?'custom':props.modelValue.flow_mode||'legacy');
const total=computed(()=>steps.value.reduce((n,s)=>n+Number(s.hours||0),0));
const available=computed(()=>order.filter(k=>k!=='vote'&&!steps.value.some(s=>s.kind===k)));
function update(rows){emit('update:modelValue',{...props.modelValue,flow_mode:'compact',decision_steps:rows,council_hours:rows.reduce((n,s)=>n+Number(s.hours||0),0)});}
function changeMode(value){if(value==='custom'){update([{kind:'discussion',hours:24},{kind:'vote',hours:24,visibility:'secret'}]);return;}const r={...props.modelValue,flow_mode:value};delete r.decision_steps;emit('update:modelValue',r);}
function add(k){if(!available.value.includes(k))return;update([...steps.value,{kind:k,hours:12}].sort((a,b)=>order.indexOf(a.kind)-order.indexOf(b.kind)));}
function change(i,k,v){update(steps.value.map((s,j)=>i===j?{...s,[k]:v}:s));}
function remove(i){if(steps.value[i]?.kind!=='vote')update(steps.value.filter((_,j)=>i!==j));}
</script>
<template>
 <section class="level-flow-builder">
 <div class="level-flow-head"><div><h4>روند داخلی سطح</h4><small>نوبت‌های این سطح پس از ورود اعضا اجرا می‌شوند.</small></div><label>الگو<select :value="mode" :disabled="disabled" @change="changeMode($event.target.value)"><option value="custom">سفارشی</option><option value="compact">ساده (الگوی قبلی)</option><option value="legacy">کلاسیک (الگوی قبلی)</option></select></label></div>
 <template v-if="mode==='custom'">
  <div v-for="(s,i) in steps" :key="s.kind" class="level-flow-step"><span class="level-flow-num">{{fa(i+1)}}</span><component :is="icons[s.kind]" :size="20"/><b>{{labels[s.kind]}}</b><button v-if="s.kind!=='vote'" type="button" class="icon-btn" :disabled="disabled" :aria-label="'حذف '+labels[s.kind]" @click="remove(i)"><Trash2 :size="17"/></button><div class="level-flow-fields"><label>مدت (ساعت)<input type="number" min="1" max="720" required :disabled="disabled" :value="s.hours" @input="change(i,'hours',$event.target.valueAsNumber)"/></label><label v-if="s.kind==='vote'">نمایش رأی<select :disabled="disabled" :value="s.visibility" @change="change(i,'visibility',$event.target.value)"><option value="secret">محرمانه تا پایان</option><option value="public">شفاف برای اعضای بازی</option></select></label></div></div>
  <div class="level-flow-add"><button v-for="k in available" :key="k" type="button" class="btn subtle" :disabled="disabled" @click="add(k)"><Plus :size="16"/> افزودن {{labels[k]}}</button></div>
  <small>زمان کل تصمیم: {{fa(total)}} ساعت. گفتگو بدون ثبت رأی است؛ رأی نهایی در نوبت خودش انجام می‌شود. در صورت تساوی، قواعد فعلی شورا برقرارند.</small><p v-if="total>720" class="error-box">زمان کل نباید بیشتر از ۷۲۰ ساعت باشد.</p>
 </template>
 <small v-else>الگوی قبلی بدون تغییر باقی می‌ماند. برای کم یا زیاد کردن نوبت‌ها، الگوی سفارشی را انتخاب کنید.</small>
 </section>
</template>
<style scoped>
.level-flow-builder{display:grid;gap:10px;border:1px solid #d4b15b40;background:#16181f;padding:12px;border-radius:12px;min-width:0}.level-flow-head{display:flex;align-items:end;justify-content:space-between;gap:10px;flex-wrap:wrap}.level-flow-head h4{margin:0;color:#eac66f;font-size:15px}.level-flow-builder small{color:#bfc1ca;font-size:12px;line-height:1.75}.level-flow-step{display:grid;grid-template-columns:26px 22px minmax(0,1fr) auto;align-items:center;gap:8px;padding:10px;border:1px solid #ffffff16;border-radius:10px;background:#24262d}.level-flow-num{display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:#d4b15b20;color:#efd28b}.level-flow-step>svg{color:#efd28b}.level-flow-step b{font-size:13px}.level-flow-fields{grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,130px),1fr));gap:8px}.level-flow-add{display:flex;gap:6px;flex-wrap:wrap}.level-flow-add button{min-height:42px}
</style>