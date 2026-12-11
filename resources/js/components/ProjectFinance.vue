<script setup>
import {ref,onBeforeUnmount} from 'vue';
import {Wallet,ChevronDown,ArrowLeft,RefreshCw} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey} from '../market';
import AmountSlider from './AmountSlider.vue';
import {categoryLabel,exitLabels} from '../finance';
const props=defineProps({project:{type:Object,required:true}});const emit=defineEmits(['auth-error']);
const open=ref(false),data=ref(null),error=ref(''),busy=ref(false),notice=ref(''),form=ref(false),amount=ref(null),reason=ref(''),confirm=ref(false),page=ref(1);
let seq=0,key=requestKey();const base=()=>'/projects/'+props.project.id+'/finance';
async function load(){const id=++seq;try{const r=await api(base()+'?page='+page.value);if(id!==seq||!open.value)return;data.value=r;error.value='';}catch(e){if(id===seq){error.value=e.message;emit('auth-error',e);}}}
function toggle(){open.value=!open.value;if(open.value)load();else seq++;}
function edit(){key=requestKey();confirm.value=false;}
async function requestExit(){if(busy.value||!confirm.value||!data.value?.can_request)return;busy.value=true;error.value='';try{await api(base()+'/exit','POST',{requested_amount:amount.value,reason:reason.value||null,request_key:key,confirm:true});notice.value='درخواست ثبت شد. هیچ مبلغی از مشارکت کسر نشده است.';form.value=false;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
async function cancel(id){if(busy.value)return;busy.value=true;try{await api(base()+'/exit/'+id+'/cancel','POST',{});await load();notice.value='درخواست لغو شد.';}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
onBeforeUnmount(()=>seq++);
</script>
<template>
 <section class="stage-chat project-finance">
  <button type="button" class="stage-chat-toggle" :aria-expanded="open" @click="toggle"><span class="stage-chat-symbol"><Wallet :size="23"/></span><span><b>وضعیت مالی بازی</b><small>مشارکت من، درآمد و هزینه ثبت‌شده</small></span><ChevronDown :size="20" :class="{rotated:open}"/></button>
  <div v-if="open" class="stage-chat-body">
   <div v-if="error" class="error-box">{{error}} <button class="text-btn" @click="load">تلاش مجدد</button></div>
   <p v-if="notice" class="academy-success" role="status">{{notice}}</p><p v-if="!data&&!error" class="hp-note">در حال دریافت گزارش...</p>
   <template v-if="data">
    <div class="finance-personal"><small>مشارکت ثبت‌شده من</small><strong>{{fa(data.personal.amount)}} تومان</strong><small>{{fa(data.personal.ratio)}}٪ از مشارکت ثبت‌شده کل بازی · نه مالکیت یا سود قطعی</small></div>
    <div class="finance-summary"><div><small>درآمد ثبت و تأییدشده (آزمایشی)</small><b>{{fa(data.totals.revenue)}} تومان</b></div><div><small>هزینه ثبت و تأییدشده (آزمایشی)</small><b>{{fa(data.totals.expense)}} تومان</b></div><div><small>درآمد منهای هزینه</small><b>{{fa(data.totals.operating_result)}} تومان</b></div></div>
    <p class="hp-note">این گزارش آزمایشی است. اختلاف درآمد و هزینه، مبلغ قابل برداشت یا سود قابل تقسیم نیست. هدیه هم پول نقد نیست.</p>
    <details class="finance-details"><summary>جزئیات مشارکت و اسناد</summary><div class="finance-summary"><div><small>مشارکت کل بازی</small><b>{{fa(data.totals.committed)}} تومان</b></div><div><small>مشارکت من از هدیه</small><b>{{fa(data.personal.gift_used)}} تومان</b></div><div><small>مشارکت من از شارژ صوری</small><b>{{fa(data.personal.cash_used)}} تومان</b></div></div><div v-for="e in data.entries.data" :key="e.id" class="finance-row"><div><b>{{e.description}}</b><small>{{categoryLabel(e.kind,e.category)}} · {{e.occurred_on}} {{e.reverses_id?'· سند برگشتی':''}}</small></div><strong>{{fa(e.amount)}} تومان</strong></div><p v-if="!data.entries.data.length" class="hp-note">هنوز درآمد یا هزینه‌ای تأیید نشده است.</p><div v-if="data.entries.last_page>1" class="finance-pagination"><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><span>{{fa(page)}}</span><button class="btn subtle" :disabled="page>=data.entries.last_page" @click="page++;load()">بعدی</button></div></details>
    <details class="finance-details"><summary>درخواست خروج و پیگیری</summary><p class="hp-note">با ثبت درخواست خروج، پولی به شما پرداخت نمی‌شود و سهم شما تغییر نمی‌کند. قوانین خروج و بازگشت مبلغ هنوز نهایی نشده‌اند.</p><div v-for="x in data.exits" :key="x.id" class="finance-row"><div><b>{{fa(x.requested_amount)}} تومان · {{exitLabels[x.state]}}</b><small>{{dateFa(x.created_at)}}</small><p v-if="x.review_note" class="hp-note">{{x.review_note}}</p></div><button v-if="['submitted','under_review'].includes(x.state)" class="btn subtle" :disabled="busy" @click="cancel(x.id)">لغو درخواست</button></div>
     <button v-if="data.can_request&&!form" class="btn subtle" @click="form=true;amount=data.personal.amount;reason='';edit()">ثبت درخواست خروج</button>
     <form v-if="form&&data.can_request" class="form-stack" @submit.prevent="requestExit"><AmountSlider v-model="amount" label="مبلغ مورد درخواست برای خروج" :min="Math.min(100000,data.personal.amount)" :max="data.personal.amount" :step="100000" :disabled="busy" @change="edit"/><label>توضیح اختیاری<textarea v-model="reason" @input="edit" maxlength="500" rows="2"/></label><label class="toggle-row"><input type="checkbox" v-model="confirm"/> می‌دانم ثبت درخواست هیچ پرداخت یا تغییر سهمی ایجاد نمی‌کند.</label><div class="chat-form-actions"><button type="button" class="btn subtle" @click="form=false">انصراف</button><button class="btn primary" :disabled="busy||!confirm">ثبت درخواست</button></div></form>
    </details>
   </template>
  </div>
 </section>
</template>
