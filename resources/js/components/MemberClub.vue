<script setup>
import Experience from './Experience.vue';
import {ref,computed,onMounted} from 'vue';
import {Trophy,ArrowRight,ShieldCheck,Users,RefreshCw} from 'lucide-vue-next';
import {api,fa} from '../api';
import ClubBadges from './ClubBadges.vue';
const emit=defineEmits(['auth-error']);const data=ref(null),ranks=ref(null),showRanks=ref(false),showSettings=ref(false),alias=ref(''),confirm=ref(false),busy=ref(false),error=ref(''),notice=ref('');
const props=defineProps({memberId:Number});
const upcoming=computed(()=>data.value?.badges.find(b=>!b.earned&&(data.value.eligible||b.code==='qualified')));
const earned=computed(()=>data.value?.badges.filter(b=>b.earned).length||0);
async function load(){try{data.value=await api('/club');alias.value=data.value.profile.alias||'';error.value='';
 try{localStorage.setItem('hp-seen-badges-'+props.memberId,JSON.stringify(data.value.badges.filter(b=>b.earned).map(b=>b.code)));}catch{}
}catch(e){error.value=e.message;emit('auth-error',e);}}
async function loadRanks(){try{ranks.value=await api('/club/leaderboard');}catch(e){error.value=e.message;emit('auth-error',e);}}
function toggleRanks(){showRanks.value=!showRanks.value;if(showRanks.value)loadRanks();}
async function visibility(visible){if(busy.value||visible&&(!confirm.value||!alias.value.trim()))return;busy.value=true;error.value='';notice.value='';try{const p=await api('/club/visibility','PUT',visible?{visible:true,alias:alias.value.trim(),confirm:true}:{visible:false});data.value.profile=p;alias.value=p.alias||'';confirm.value=false;notice.value=visible?'نام مستعار شما ثبت شد. پس از دریافت بازخورد لازم، در جدول نمایش داده می‌شود.':'نام نمایشی شما از جدول حذف شد.';if(showRanks.value)await loadRanks();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
onMounted(load);
</script>
<template>
 <div class="member-experience">
  <a href="#/dashboard" class="text-btn"><ArrowRight :size="17"/> بازگشت به خانه</a>
  <section class="academy-entry-head club-hall-hero"><div><span class="club-eyebrow" dir="ltr">HIVAD PLAY / HALL OF CREATORS</span><h1>تالار دستاوردهای من</h1><p>هر نشان، یادگار یک قدم واقعی در مسیر یادگیری و ساخت بازی است.</p><span v-if="data" class="club-rank"><Trophy :size="16"/> {{fa(earned)}} از {{fa(data.badges.length)}} نشان</span></div><div class="hp-prize" data-prize="cup" aria-hidden="true"></div></section>
  <div v-if="error" class="error-box" role="alert">{{error}} <button class="text-btn" @click="load">تلاش مجدد</button></div>
  <p v-if="notice" class="academy-success" role="status">{{notice}}</p>
  <template v-if="data">
   <div v-if="data.badges.length" class="badge-route">
    <p v-if="upcoming">هدف بعدی · <b>{{upcoming.title}}</b> — {{upcoming.description}}</p>
    <p v-else-if="earned===data.badges.length">تبریک! تمام نشان‌ها را به دست آوردی.</p>
    <p v-else>برای دسترسی به نشان‌های ساخت، عضویت بازار لازم است.</p>
    <progress :max="data.badges.length" :value="earned" aria-label="پیشرفت مجموعه نشان‌ها"></progress>
   </div>
   <Experience :member-id="memberId"/>
   <ClubBadges :badges="data.badges" :stats="data.stats" :member-id="memberId"/>
   <section class="panel"><h3>کارنامه مشارکت من</h3><div class="finance-summary"><div><small>مراحل تکمیل‌شده با همراهی فعال</small><b>{{fa(data.stats.completed_stages)}}</b></div><div><small>شوراهای تکمیل‌شده با رأی من</small><b>{{fa(data.stats.completed_councils)}}</b></div><div><small>تعداد اعضایی که نظر شما را مفید دانسته‌اند</small><b>{{fa(data.stats.distinct_helpful_peers)}}</b></div></div><p class="hp-note">نشان‌ها از داده واقعی و قابل بازبینی محاسبه می‌شوند. در صورت اصلاح داده یا حذف پیام نامناسب، ممکن است تغییر کنند. هیچ اثر مالی، حق رأی یا مالکیت حقوقی ندارند.</p></section>
   <section v-if="data.rank_enabled" class="stage-chat"><button class="stage-chat-toggle" :aria-expanded="showRanks" @click="toggleRanks"><span class="stage-chat-symbol"><Users :size="22"/></span><span><b>اعضای دارای بازخورد مفید</b><small>بر اساس کمک به دیگران، نه مبلغ مشارکت</small></span><RefreshCw v-if="showRanks" :size="17"/></button><div v-if="showRanks" class="stage-chat-body"><p class="hp-note">اگر دست‌کم سه عضو مختلف در مراحل تکمیل‌شده نظر شما را مفید بدانند، با رضایت خودتان در جدول قرار می‌گیرید. هر نفر فقط یک بار حساب می‌شود. نام واقعی و مبالغ شما نمایش داده نمی‌شوند.</p><div v-for="r in ranks?.entries||[]" :key="r.alias" class="club-ranking-row"><span class="club-rank-number">{{fa(r.rank)}}</span><b>{{r.alias}}</b><small>{{fa(r.score)}} عضو متمایز</small></div><p v-if="ranks&&!ranks.entries.length" class="hp-note">هنوز عضوی با شرایط نمایش در جدول ثبت نشده است.</p><button class="text-btn" @click="loadRanks">به‌روزرسانی جدول</button></div></section>
   <section v-if="data.rank_enabled||data.profile.visible" class="panel"><div class="hp-subnav"><div><h3>حریم خصوصی باشگاه</h3><p class="hp-note">{{data.profile.visible?'نمایش اختیاری فعال است':'کارنامه شما خصوصی است'}}</p></div><button class="btn subtle" @click="showSettings=!showSettings">{{showSettings?'بستن':'تنظیم نمایش'}}</button></div><div v-if="showSettings" class="form-stack"><p class="hp-note">نمایش در رتبه‌بندی باشگاه و لیگ فصلی فقط در صورت رضایت شماست؛ از نام مستعار بدون اطلاعات شخصی استفاده کنید. می‌توانید هر زمان انصراف دهید.</p><form v-if="data.rank_enabled" class="form-stack" @submit.prevent="visibility(true)"><label>نام نمایشی<input v-model="alias" @input="confirm=false" minlength="3" maxlength="40" required/></label><label class="toggle-row"><input type="checkbox" v-model="confirm"/> با نمایش نام مستعار و امتیاز اجتماعی به اعضای واجد صلاحیت موافقم.</label><button class="btn primary" :disabled="busy||!confirm">ثبت رضایت نمایش</button></form><button v-if="data.profile.visible" class="btn subtle" :disabled="busy" @click="visibility(false)">حذف نام از جدول</button></div></section>
  </template><p v-else-if="!error" class="hp-note">در حال دریافت دستاوردها...</p>
 </div>
</template>
