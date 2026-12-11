<script setup>
import Experience from './Experience.vue';
import {ref,onMounted} from 'vue';
import {Trophy} from 'lucide-vue-next';
import {api,fa} from '../api';
const emit=defineEmits(['auth-error']);const data=ref(null),error=ref('');
async function load(){try{data.value=await api('/admin/club');error.value='';}catch(e){error.value=e.message;emit('auth-error',e);}}
onMounted(load);
</script>
<template><Experience admin/>
<section class="academy-banner"><div><div class="eyebrow"><Trophy :size="18"/> باشگاه سازندگان</div><h2>مدیریت <span>اعتبار اجتماعی</span></h2><p>نشان‌ها از سوابق واقعی محاسبه می‌شوند و دستی قابل اعطا نیستند.</p></div></section><p v-if="error" class="error-box">{{error}}</p><section v-if="data" class="panel"><div class="finance-summary"><div><small>پروفایل ثبت‌شده</small><b>{{fa(data.profiles)}}</b></div><div><small>رضایت نمایش ثبت‌شده</small><b>{{fa(data.opted_in)}}</b></div></div><p>شرط ورود به رتبه‌بندی: حداقل سه بازخورددهنده متمایز از مراحل تکمیل‌شده. سرمایه، مبلغ پرداخت و تعداد پیام امتیاز ندارند. مشارکت در هر شورای تکمیل‌شده فقط یک بار در لیگ تجربه محاسبه می‌شود.</p><p class="hp-note">برای رسیدگی به پیام یا واکنش نامناسب از مدیریت گفتگوها استفاده کنید. پنهان‌سازی پیام در محاسبه بعدی اثر می‌گذارد.</p><button class="btn subtle" @click="load">تازه‌سازی</button></section></template>
