<script setup>
import {ref,onMounted} from 'vue';
import {Wallet,Gift,LockKeyhole,Info,RefreshCw} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
const emit=defineEmits(['auth-error']);const data=ref(null),error=ref(''),busy=ref(false),page=ref(1);
async function load(){busy.value=true;error.value='';try{data.value=await api('/wallet?page='+page.value);}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
onMounted(load);
</script>
<template>
 <section class="academy-banner"><div><div class="eyebrow"><Wallet :size="18"/> اعتبار من</div><h2>کیف پول <span>هیواد پلی</span></h2><p class="justify">اعتبار هدیه و سوابق ثبت‌شده حساب شما؛ شارژ نقدی و سرمایه‌گذاری در فازهای بعدی اضافه می‌شوند.</p></div><div class="academy-emblem"><Wallet :size="54"/></div></section>
 <div v-if="error" class="error-box">{{error}}</div>
 <section class="panel"><div class="panel-head"><div><h3>اعتبار هدیه فعال</h3><p>مبلغ به تومان</p></div><Gift class="gold-text" :size="27"/></div><div class="wallet-amount">{{data?fa(data.gift_balance):'—'}} <small>تومان</small></div><div class="hint"><Info :size="17"/> اعتبار هدیه این نسخه صرفاً آزمایشی و غیرقابل برداشت است.</div></section>
 <section class="panel"><div class="panel-head"><div><h3>تاریخچه اعتبار</h3><p>ثبت سیستمی، بدون امکان ویرایش تراکنش</p></div><button class="btn subtle" :disabled="busy" @click="load"><RefreshCw :size="16"/> به‌روزرسانی</button></div>
  <div v-for="e in data?.entries?.data||[]" :key="e.id" class="activity-row"><div class="activity-icon"><Gift :size="18"/></div><div><b>اعتبار هدیه عضویت</b><small>{{dateFa(e.created_at)}} · {{e.reference}}</small></div><strong class="gold-text">+{{fa(e.amount)}} تومان</strong></div>
  <div v-if="!data?.entries?.data?.length" class="empty-state">{{busy?'در حال دریافت...':'هنوز تراکنشی ثبت نشده است.'}}</div>
  <div v-if="data?.entries?.last_page>1" class="pagination"><span>صفحه {{fa(page)}}</span><div><button class="btn subtle" :disabled="page===1||busy" @click="page--;load()">قبلی</button><button class="btn subtle" :disabled="page>=data.entries.last_page||busy" @click="page++;load()">بعدی</button></div></div>
 </section>
</template>
