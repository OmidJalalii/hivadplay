<script setup>
import {ref} from 'vue';
import {RotateCcw,AlertTriangle} from 'lucide-vue-next';
import {api} from '../api';
const opened=ref(false),confirmation=ref(''),busy=ref(false),error=ref('');
async function reset(){
 if(busy.value||confirmation.value!=='RESET')return;
 busy.value=true;error.value='';
 try{await api('/admin/demo-lab/reset','POST',{confirmation:confirmation.value});window.location.replace('/login');}
 catch(e){error.value=e.message;busy.value=false;}
}
</script>
<template>
 <section class="panel demo-reset"><div class="panel-head"><div><h3>بازنشانی محیط تست</h3><p>برای شروع دوباره از اولین مرحله عضویت</p></div><button type="button" class="btn subtle" :disabled="busy" @click="opened=!opened;confirmation='';error=''"><RotateCcw :size="17"/> بازگشت به داده‌های اولیه</button></div>
 <form v-if="opened" class="form-stack" @submit.prevent="reset"><p class="error-box"><AlertTriangle :size="18"/> تمام داده‌های فعلی این دیتابیس آزمایشی، شامل اعضا، بازی‌ها، پرداخت‌های آزمایشی، رأی‌ها و گزارش‌ها حذف و با داده‌های اولیه جایگزین می‌شوند. اگر چیزی لازم دارید ابتدا از آن پشتیبان بگیرید. سایر دیتابیس‌ها تغییر نمی‌کنند.</p><p class="hp-note">قبل از ادامه، سایر تب‌های سامانه را ببندید. پس از بازنشانی باید دوباره وارد شوید.</p><label>برای تأیید، کلمه RESET را وارد کنید.<input v-model="confirmation" dir="ltr" autocomplete="off" :disabled="busy" /></label><p v-if="error" class="error-box" role="alert">{{error}}</p><div class="chat-form-actions"><button type="button" class="btn subtle" :disabled="busy" @click="opened=false">انصراف</button><button type="submit" class="btn primary" :disabled="busy||confirmation!=='RESET'">{{busy?'در حال بازنشانی...':'تأیید حذف و شروع دوباره'}}</button></div></form></section>
</template>
