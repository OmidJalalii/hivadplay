<script setup>
import {ref} from 'vue';
import {UsersRound,ChevronDown,Search,Trash2} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
const emit=defineEmits(['auth-error']);const opened=ref(false),data=ref(null),state=ref('new'),search=ref(''),page=ref(1),busy=ref(false),error=ref(''),notice=ref(''),editing=ref(null),action=ref('contacted'),note=ref(''),confirm=ref(false);
const states={new:'در انتظار پیگیری',contacted:'پیگیری شده',closed:'بسته شده'};
const interests={explore:'آشنایی عمومی',learning:'آموزش',community:'عضویت'};
async function load(){const q=new URLSearchParams({page:String(page.value)});if(state.value)q.set('state',state.value);if(search.value.trim())q.set('search',search.value.trim());data.value=await api('/admin/leads?'+q);}
async function refresh(){if(busy.value)return;busy.value=true;error.value='';try{await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
const webhook=ref('');
async function configure(disable=false){
 if(busy.value||(!disable&&!webhook.value.trim()))return;
 if(disable&&!window.confirm('ثبت مشاوره در لندینگ غیرفعال و نشانی ذخیره‌شده حذف شود؟'))return;
 busy.value=true;error.value='';notice.value='';
 try{
  const result=await api('/admin/leads/crm',disable?'DELETE':'PUT',disable?undefined:{webhook:webhook.value.trim()});
  data.value.crm.enabled=result.enabled;
  notice.value=result.enabled?'نشانی ذخیره شد. نتیجه ارسال را در فهرست درخواست‌ها ببینید.':'ثبت مشاوره غیرفعال شد.';
 }catch(e){error.value=e.message;emit('auth-error',e);}
 finally{webhook.value='';busy.value=false;}
}
function toggle(){webhook.value='';opened.value=!opened.value;if(opened.value)refresh();}
function filter(){page.value=1;editing.value=null;refresh();}
function choose(row,type){editing.value=row;action.value=type;note.value='';confirm.value=false;notice.value='';}
async function save(){if(!editing.value||busy.value||(action.value==='delete'?!confirm.value:!note.value.trim()))return;busy.value=true;error.value='';try{const url='/admin/leads/'+editing.value.id;if(action.value==='delete')await api(url,'DELETE',{confirm:true});else await api(url,'PUT',{state:action.value,note:note.value.trim()});notice.value=action.value==='delete'?'درخواست حذف شد.':'وضعیت پیگیری ثبت شد.';editing.value=null;page.value=1;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
</script>
<template>
 <section class="panel admin-announcements"><button type="button" class="stage-chat-toggle" :aria-expanded="opened" @click="toggle"><span class="stage-chat-symbol"><UsersRound :size="22"/></span><span><b>مخاطبان و درخواست‌های آشنایی</b><small>پیگیری درخواست‌های ثبت‌شده در لندینگ</small></span><ChevronDown :size="20" :class="{rotated:opened}"/></button>
 <div v-if="opened" class="stage-chat-body"><p class="hp-note">ثبت علاقه‌مندی به معنی عضویت نیست؛ اطلاعات صرفاً برای پیگیری درخواست با رضایت مخاطب نگهداری می‌شود. درخواست‌های آزمایشی نباید پیگیری واقعی شوند. حذف اطلاعات این بخش، رکورد ارسال‌شده به CRM را حذف نمی‌کند.</p><p v-if="error" class="error-box" role="alert">{{error}}</p><p v-if="notice" class="academy-success" role="status">{{notice}}</p><p v-if="busy&&!data">در حال دریافت...</p>
 <template v-if="data">
 <div v-if="data.crm" class="hp-note">
  <b>مشاوره رایگان · CRM هیواد</b>
  <p>{{data.crm.demo?'حالت آزمایشی است و شماره‌ای ارسال نمی‌شود.':data.crm.enabled?'ثبت مشاوره فعال است.':'ثبت مشاوره غیرفعال است.'}}</p>
  <form v-if="data.crm.editable" @submit.prevent="configure()">
   <label>نشانی وبهوک دریافت سرنخ<input v-model="webhook" type="password" autocomplete="new-password" dir="ltr" required maxlength="210" placeholder="https://crm.hivadit.com/…" /></label>
   <button class="btn primary" :disabled="busy||!webhook.trim()">ذخیره و فعال‌سازی</button>
   <button v-if="data.crm.enabled" type="button" class="btn subtle" :disabled="busy" @click="configure(true)">قطع اتصال</button>
  </form>
  <small v-else-if="!data.crm.demo">تغییر نشانی فقط روی HTTPS و در صورت نبود تنظیمات ثابت سرور امکان‌پذیر است.</small>
 </div>
 <div class="finance-summary"><div v-for="(label,k) in states" :key="k"><small>{{label}}</small><b>{{fa(data.counts[k]||0)}}</b></div></div>
 <form class="form-grid" @submit.prevent="filter"><label>وضعیت<select v-model="state" :disabled="busy" @change="filter"><option value="">همه</option><option v-for="(label,k) in states" :key="k" :value="k">{{label}}</option></select></label><label>جست‌وجوی شماره<input v-model="search" inputmode="tel" maxlength="32" dir="ltr"/></label><button type="submit" class="btn subtle" :disabled="busy"><Search :size="16"/> جست‌وجو</button></form>
 <article v-for="l in data.leads.data" :key="l.id" class="finance-admin-entry"><div class="finance-row"><div><b dir="ltr">{{l.mobile}}</b><small>{{interests[l.interest]}} · {{states[l.state]}}</small><small>رضایت ثبت شده: {{dateFa(l.consented_at)}}</small><small v-if="l.crm_status!=='demo'">CRM: {{l.crm_status==='sent'?'ارسال تأیید شده':'تحویل تأیید نشده؛ پیگیری دستی لازم است'}}</small></div><span>{{states[l.state]}}</span></div><p v-if="l.review_note" class="hp-note">{{l.review_note}}</p><div class="chat-form-actions"><template v-if="l.state!=='closed'"><button class="btn subtle" :disabled="busy" @click="choose(l,'contacted')">ثبت پیگیری</button><button class="btn subtle" :disabled="busy" @click="choose(l,'closed')">بستن درخواست</button></template><button class="btn subtle" :disabled="busy" @click="choose(l,'delete')"><Trash2 :size="15"/> حذف اطلاعات</button></div></article>
 <p v-if="!data.leads.data.length" class="empty-state">درخواستی با این شرایط وجود ندارد.</p><div v-if="data.leads.last_page>1" class="finance-pagination"><button class="btn subtle" :disabled="busy||page<=1" @click="page--;refresh()">قبلی</button><span>{{fa(page)}}</span><button class="btn subtle" :disabled="busy||page>=data.leads.last_page" @click="page++;refresh()">بعدی</button></div>
 <form v-if="editing" class="form-stack" @submit.prevent="save"><h3>{{action==='delete'?'حذف اطلاعات':states[action]}} · <span dir="ltr">{{editing.mobile}}</span></h3><label v-if="action==='delete'" class="toggle-row"><input type="checkbox" v-model="confirm"/> حذف دائمی شماره و متن پیگیری را تأیید می‌کنم.</label><label v-else>توضیح پیگیری<textarea v-model="note" rows="3" maxlength="500" required/></label><div class="chat-form-actions"><button type="button" class="btn subtle" :disabled="busy" @click="editing=null">انصراف</button><button type="submit" class="btn primary" :disabled="busy||(action==='delete'?!confirm:!note.trim())">تأیید اقدام</button></div></form>
 </template></div></section>
</template>
