<script setup>
import {ref,onMounted,onBeforeUnmount} from 'vue';
import {Bell,X,Check,Settings2,RefreshCw,ArrowLeft} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
const emit=defineEmits(['auth-error']);const open=ref(false),data=ref(null),count=ref(0),error=ref(''),busy=ref(false),settings=ref(false),preferences=ref({reminders:true,reports:true}),page=ref(1);
let timer,stopped=false,nextSync=0;
async function syncNotices(){if(Date.now()<nextSync)return;nextSync=Date.now()+30000;try{const s=await api('/notifications/sync','POST',{});if(!stopped)count.value=s.unread;}catch(e){if(e.status!==429)throw e;nextSync=Date.now()+Math.max(60,e.retryAfter||60)*1000;}}
async function load(sync=false){if(busy.value||stopped)return;busy.value=true;try{if(sync)await syncNotices();if(open.value){const r=await api('/notifications?page='+page.value);if(!stopped){data.value=r;count.value=r.unread;if(!settings.value)preferences.value={...r.preferences};}}error.value='';}catch(e){if(!stopped){error.value=e.message;emit('auth-error',e);}}finally{busy.value=false;}}
function toggle(){open.value=!open.value;if(open.value){page.value=1;load(true);}else settings.value=false;}
function refresh(){if(!document.hidden)load(true);}
async function mark(id){if(busy.value)return;try{await api(id?'/notifications/'+id+'/read':'/notifications/read-all','POST',{});await load(false);}catch(e){error.value=e.message;emit('auth-error',e);}}
async function follow(n){if(!n.read_at)await mark(n.id);if(n.link&&/^#\/(academy|wallet|stages\?project=\d+)$/.test(n.link)){open.value=false;location.hash=n.link;}}
async function savePrefs(){if(busy.value)return;try{await api('/notifications/preferences','PUT',preferences.value);settings.value=false;page.value=1;await load(true);}catch(e){error.value=e.message;emit('auth-error',e);}}
function escape(e){if(e.key==='Escape')open.value=false;}
onMounted(()=>{refresh();timer=setInterval(refresh,120000);document.addEventListener('visibilitychange',refresh);document.addEventListener('keydown',escape);});
onBeforeUnmount(()=>{stopped=true;clearInterval(timer);document.removeEventListener('visibilitychange',refresh);document.removeEventListener('keydown',escape);});
</script>
<template>
 <div class="member-notices"><button type="button" class="notice-bell" aria-label="اعلان‌ها" :aria-expanded="open" @click="toggle"><Bell :size="22"/><span v-if="count" class="notice-count">{{count>99?'۹۹+':fa(count)}}</span></button>
  <section v-if="open" class="notice-panel" role="region" aria-label="صندوق اعلان‌ها"><header><div><h3>اعلان‌های من</h3><small>{{fa(count)}} خوانده‌نشده</small></div><button class="icon-btn" aria-label="تنظیم اعلان‌ها" :disabled="busy||!data" @click="settings=!settings"><Settings2 :size="19"/></button><button class="icon-btn" aria-label="بستن اعلان‌ها" @click="toggle"><X :size="20"/></button></header>
   <p v-if="error" class="error-box" role="alert">{{error}}</p>
   <form v-if="settings" class="notice-settings" @submit.prevent="savePrefs"><label><input type="checkbox" v-model="preferences.reminders"/> یادآوری مهلت رأی</label><label><input type="checkbox" v-model="preferences.reports"/> گزارش‌های تولید</label><small>پیام‌های مدیر و خبرهای مهم عضویت و بازی همیشه نمایش داده می‌شوند.</small><button class="btn primary" :disabled="busy">ذخیره ترجیحات</button></form>
   <div v-else><div class="notice-actions"><button class="text-btn" :disabled="busy||!count" @click="mark(null)"><Check :size="16"/> خواندن همه</button><button class="icon-btn" aria-label="تازه‌سازی اعلان‌ها" :disabled="busy" @click="load(true)"><RefreshCw :size="17"/></button></div>
   <p v-if="!data&&!error" class="hp-note">در حال دریافت...</p><p v-else-if="data&&!data.notices.data.length" class="empty-state">اعلان جدیدی وجود ندارد.</p>
   <article v-for="n in data?.notices.data||[]" :key="n.id" class="notice-item" :class="{unread:!n.read_at}"><div><b>{{n.title}}</b><small>{{dateFa(n.event_at)}}</small></div><p>{{n.body}}</p><div class="notice-item-actions"><button v-if="n.link" class="text-btn" @click="follow(n)">مشاهده <ArrowLeft :size="14"/></button><button v-if="!n.read_at" class="text-btn" :disabled="busy" @click="mark(n.id)">خوانده شد</button></div></article>
   <div v-if="data?.notices.last_page>1" class="finance-pagination"><button class="btn subtle" :disabled="busy||page<=1" @click="page--;load()">قبلی</button><span>{{fa(page)}}</span><button class="btn subtle" :disabled="busy||page>=data.notices.last_page" @click="page++;load()">بعدی</button></div></div>
   <footer>اعلان‌ها هنگام باز بودن سامانه تازه می‌شوند.</footer>
  </section>
 </div>
</template>
