<script setup>
import {ref,onMounted,computed} from 'vue';
import {Wallet,Gift,Info,RefreshCw,Plus,ArrowDownLeft,ArrowUpRight,CheckCircle2} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import {requestKey,topupReceipt} from '../market';
import AmountSlider from './AmountSlider.vue';
import WalletTopupReceipt from './WalletTopupReceipt.vue';
const props=defineProps({memberId:{type:Number,required:true}});
const emit=defineEmits(['auth-error']);const data=ref(null),error=ref(''),notice=ref(''),busy=ref(false),page=ref(1),amount=ref(2000000),confirm=ref(false);
let key=requestKey();const valid=computed(()=>Number.isSafeInteger(amount.value)&&amount.value>=100000&&amount.value<=100000000);
const receiptDialog=ref(null),confirmedReceipt=ref(null),lastCredit=ref(null);
const latestReceipt=computed(()=>confirmedReceipt.value||topupReceipt(lastCredit.value,data.value));
const pendingKey='hivadplay.wallet.pending.'+props.memberId;
let pending=null,openedRequest=null;
try{
 const saved=JSON.parse(sessionStorage.getItem(pendingKey)||'null');
 if(saved?.request&&Number.isSafeInteger(saved.amount)&&saved.amount>=100000&&saved.amount<=100000000){
  pending=saved;
  key=saved.request;
  amount.value=saved.amount;
 }
}catch{}
function remember(value){
 pending=value;
 try{if(value)sessionStorage.setItem(pendingKey,JSON.stringify(value));else sessionStorage.removeItem(pendingKey);}catch{}
}
function showConfirmed(receipt,request){
 confirmedReceipt.value=receipt;
 notice.value='شارژ آزمایشی با موفقیت ثبت شد.';
 confirm.value=false;
 key=requestKey();
 openedRequest=request;
 receiptDialog.value?.show(receipt);
}
function restoreReceipt(wallet){
 if(!pending||openedRequest===pending.request||!wallet)return false;
 const {request}=pending;
 const reference='demo-topup:'+props.memberId+':'+request;
 const entry=wallet.entries?.data?.find(row=>row.reference===reference);
 const receipt=topupReceipt(entry,wallet);
 if(!receipt)return false;
 showConfirmed(receipt,request);
 return true;
}
function dismissReceipt(preview){
 if(preview)return;
 if(pending?.request===openedRequest)remember(null);
 openedRequest=null;
}
function previewTopup(){
 if(!data.value?.demo||busy.value||!valid.value)return;
 const current=Number(data.value.available_balance);
 const balance=Number.isSafeInteger(current+amount.value)?current+amount.value:null;
 receiptDialog.value?.show({amount:amount.value,balance},{preview:true});
}
const names={gift:'اعتبار هدیه عضویت',demo_topup:'شارژ آزمایشی',investment_gift:'مشارکت از هدیه',investment_cash:'مشارکت از شارژ آزمایشی',council_hold_gift:'رزرو هدیه شورا',council_hold_cash:'رزرو شارژ شورا',council_release_gift:'برگشت هدیه کنارگذاشته‌شده',council_release_cash:'برگشت اعتبار کنارگذاشته‌شده'};
let loadId=0;
async function load(){
 const id=++loadId;
 try{
  const result=await api('/wallet?page='+page.value);
  if(id!==loadId)return;
  data.value=result;
  if(page.value===1)lastCredit.value=result.entries?.data?.find(entry=>entry.kind==='demo_topup')||null;
  return result;
 }
 catch(e){if(id===loadId){error.value=e.message;emit('auth-error',e);}}
}
async function topup(){
 if(busy.value||!valid.value||!confirm.value||!data.value?.demo||!data.value?.market_access)return;
 busy.value=true;error.value='';notice.value='';
 const request=key;
 remember({request,amount:amount.value});
 try{
  const {entry,balances}=await api('/wallet/topup','POST',{amount:amount.value,request_key:request,confirm:true});
  loadId++;
  if(balances)data.value={...data.value,...balances};
  confirm.value=false;
  notice.value='شارژ آزمایشی با موفقیت ثبت شد.';
  page.value=1;
  const receipt=topupReceipt(entry,balances);
  if(receipt)showConfirmed(receipt,request);
  const refreshed=await load();
  if(!receipt&&!restoreReceipt(refreshed)){
   notice.value='';
   error.value='رسید شارژ هنوز دریافت نشده است. برای بررسی وضعیت، کیف پول را به‌روزرسانی کنید.';
  }
 }catch(e){
  if(!e.status||e.status>=500){
   page.value=1;
   if(restoreReceipt(await load())){error.value='';return;}
  }else if(pending?.request===request)remember(null);
  error.value=e.message;emit('auth-error',e);
 }
 finally{busy.value=false;}
}
async function refreshWallet(){restoreReceipt(await load());}
onMounted(refreshWallet);
</script>
<template>
 <section class="academy-banner"><div><div class="eyebrow"><Wallet :size="18"/> اعتبار من</div><h2>کیف پول <span>هیواد پلی</span></h2><p class="justify">موجودی و سوابق شما · مبالغ آزمایشی به تومان</p></div><div class="hp-prize" data-prize="chest" aria-hidden="true"></div></section>
 <WalletTopupReceipt ref="receiptDialog" @dismiss="dismissReceipt"/>
 <div v-if="error" class="error-box" role="alert">{{error}}</div>
 <div v-if="notice||latestReceipt" class="academy-success" role="status">
  <CheckCircle2 :size="18" aria-hidden="true"/>{{notice||'آخرین شارژ آزمایشی'}}
  <button v-if="latestReceipt" type="button" class="text-btn" @click="receiptDialog?.show(latestReceipt,{animate:false})">مشاهدهٔ رسید شارژ</button>
 </div>
 <section class="panel"><div class="panel-head"><div><h3>موجودی قابل استفاده</h3><p>مبلغ به تومان</p></div><Gift class="gold-text" :size="27"/></div><div class="wallet-amount">{{data?fa(data.available_balance):'—'}} <small>تومان</small></div><div class="academy-metrics"><div><small>اعتبار هدیه باقی‌مانده</small><strong>{{fa(data?.gift_balance)}} تومان</strong></div><div><small>شارژ آزمایشی باقی‌مانده</small><strong>{{fa(data?.cash_balance)}} تومان</strong></div></div><div class="hint"><Info :size="17"/> برداشت وجه و پرداخت بانکی واقعی فعال نیست. برای ثبت مشارکت، ابتدا از هدیه و بعد از شارژ آزمایشی استفاده می‌شود.</div></section>
 <section v-if="data?.demo" class="panel">
  <div class="panel-head"><div><h3>شارژ آزمایشی کیف پول</h3><p>بدون درگاه بانکی و کسر وجه واقعی</p></div><Plus :size="22"/></div>
  <form v-if="data.market_access" class="form-stack" @submit.prevent="topup">
   <AmountSlider v-model="amount" label="مبلغ شارژ" :min="100000" :max="100000000" :step="100000" :disabled="busy" @change="confirm=false;key=requestKey()"/>
   <label class="toggle-row"><input type="checkbox" v-model="confirm"> تأیید می‌کنم که این تراکنش صرفاً آزمایشی است.</label>
   <button class="btn primary" :disabled="busy||!valid||!confirm">ثبت شارژ آزمایشی</button>
  </form>
  <button type="button" class="text-btn wallet-preview" :disabled="busy||!valid" @click="previewTopup">پیش‌نمایش دیالوگ شارژ</button>
 </section>
 <section class="panel"><div class="panel-head"><div><h3>تاریخچه اعتبار</h3><p>سوابق ثبت‌شده قابل ویرایش نیستند.</p></div><button class="btn subtle" :disabled="busy" @click="refreshWallet"><RefreshCw :size="16"/> به‌روزرسانی</button></div>
  <div v-for="e in data?.entries?.data||[]" :key="e.id" class="activity-row"><div class="activity-icon"><component :is="e.amount>=0?ArrowDownLeft:ArrowUpRight" :size="18"/></div><div><b>{{names[e.kind]||e.kind}} <span v-if="e.metadata?.title">· {{e.metadata.title}}</span></b><small>{{dateFa(e.created_at)}}</small></div><strong :class="e.amount>=0?'gold-text':'debit-text'">{{e.amount>=0?'+':'−'}}{{fa(Math.abs(e.amount))}} تومان</strong></div>
  <div v-if="!data?.entries?.data?.length" class="empty-state">{{data?'هنوز تراکنشی ثبت نشده است.':'در حال دریافت...'}}</div>
  <div v-if="data?.entries?.last_page>1" class="pagination"><span>صفحه {{fa(page)}}</span><div><button class="btn subtle" :disabled="page===1||busy" @click="page--;load()">قبلی</button><button class="btn subtle" :disabled="page>=data.entries.last_page||busy" @click="page++;load()">بعدی</button></div></div>
 </section>
</template>

<style scoped>
.wallet-preview {display:inline-flex;align-items:center;min-height:44px;margin-block-start:6px}
</style>
