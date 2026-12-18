<script setup>
import {requestKey} from '../market';
const official=ref(null),response=ref('');
let replyKey;
async function reply(){
 if(busy.value||!official.value)return;
 busy.value=true;
 try{
  const m=official.value;
  await api('/stages/'+m.project_stage_id+'/chat','POST',{body:response.value,reply_to_id:m.id,request_key:replyKey});
  official.value=null;response.value='';await load();
 }catch(e){error.value=e.message}finally{busy.value=false}
}
import {ref,onMounted} from 'vue';
import {MessageCircle,Flag,RefreshCw,Eye,EyeOff} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
const props=defineProps({projectId:Number,reportsOnly:Boolean});
const emit=defineEmits(['auth-error']);const data=ref(null),stage=ref(''),reported=ref(props.reportsOnly),page=ref(1),error=ref(''),busy=ref(false),selected=ref(null),reason=ref(''),action=ref('hide');
async function load(){try{const q=new URLSearchParams({page:String(page.value),reported:reported.value?'1':'0'});if(props.projectId)q.set('project_id',String(props.projectId));if(stage.value)q.set('stage_id',stage.value);data.value=await api('/admin/chat?'+q);error.value='';}catch(e){error.value=e.message;emit('auth-error',e);}}
function filter(){official.value=null;page.value=1;load();}
function choose(m,a){selected.value=m;action.value=a;reason.value='';}
async function pin(m){
 try{await api('/admin/chat/'+m.project_stage_id+'/'+m.id+'/pin','POST',{pinned:!Number(m.pinned)});await load()}catch(e){error.value=e.message}
}
async function save(){if(!selected.value||!reason.value.trim()||busy.value)return;busy.value=true;try{const m=selected.value;await api('/admin/chat/'+m.project_stage_id+'/'+m.id,'POST',{action:action.value,reason:reason.value.trim()});selected.value=null;await load();}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
onMounted(load);
</script>
<template>
 <section class="academy-banner"><div><div class="eyebrow"><MessageCircle :size="18"/> مدیریت گفتگوها</div><h2>نظارت بر <span>اتاق‌های هم‌فکری</span></h2><p>رسیدگی به گزارش‌ها و پنهان‌سازی یا بازگردانی پیام با ثبت دلیل و سابقه.</p></div><div class="hp-prize" data-prize="compass" aria-hidden="true"></div></section>
 <div v-if="error" class="error-box" role="alert">{{error}}</div>
 <section class="panel"><div class="panel-head"><div><h3>پیام‌های اعضا</h3><p>{{fa(data?.pending_reports)}} گزارش در انتظار بررسی</p></div><button class="icon-btn" aria-label="به‌روزرسانی" @click="load"><RefreshCw :size="18"/></button></div><div class="form-grid"><label>{{projectId?'مرحله':'بازی و مرحله'}}<select v-model="stage" @change="filter"><option value="">همه</option><option v-for="s in data?.stages||[]" :key="s.id" :value="s.id">{{s.project_title}} · {{s.title}}</option></select></label><label v-if="!reportsOnly" class="toggle-row"><input type="checkbox" v-model="reported" @change="filter"> فقط گزارش‌شده‌ها</label></div>
 <article v-for="m in data?.messages?.data||[]" :key="m.id" class="admin-chat-row"><div><b>{{m.name}}</b><small>{{m.project_title}} · {{m.stage_title}} · {{dateFa(m.created_at)}}</small></div><button v-if="!m.hidden_at" class="btn subtle" @click="pin(m)">{{Number(m.pinned)?"برداشتن سنجاق":"سنجاق در اتاق"}}</button><p v-if="m.body" class="chat-text">{{m.body}}</p><img v-if="m.image_url" :src="m.image_url" class="chat-attachment" alt="عکس پیوست پیام" loading="lazy" data-image-zoom tabindex="0" role="button">
 <button class="text-btn" v-if="!m.hidden_at" @click="official=m;response='';replyKey=requestKey()">پاسخ رسمی</button>
 <form class="hp-tools lab-box" v-if="official?.id===m.id" @submit.prevent="reply">
  <label>پاسخ تیم در زمان باز بودن گفتگو<textarea v-model.trim="response" required maxlength="2000" @input="replyKey=requestKey()"/></label>
  <button class="btn primary" :disabled="busy">ارسال در گفتگو</button>
  <button type="button" class="btn subtle" @click="official=null">انصراف</button>
 </form><p v-if="m.hidden_at" class="hint">پنهان شده: {{m.hidden_reason}}</p><details v-if="m.reports.length"><summary>{{fa(m.pending_reports)}} گزارش باز</summary><p v-for="r in m.reports" :key="r.id">{{r.reason}}</p></details><div class="chat-form-actions"><button class="btn subtle" @click="choose(m,m.hidden_at?'restore':'hide')"><component :is="m.hidden_at?Eye:EyeOff" :size="17"/>{{m.hidden_at?'بازگردانی':'پنهان کردن'}}</button><button v-if="m.reports.length" class="btn subtle" @click="choose(m,'dismiss_reports')">بستن گزارش‌ها</button></div></article>
 <p v-if="data&&!data.messages.data.length" class="empty-state">پیامی یافت نشد.</p><div v-if="data?.messages?.last_page>1" class="pagination"><span>صفحه {{fa(page)}}</span><div><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><button class="btn subtle" :disabled="page>=data.messages.last_page" @click="page++;load()">بعدی</button></div></div>
 </section>
 <section v-if="selected" class="panel"><h3>تأیید اقدام برای پیام {{fa(selected.id)}}</h3><p>{{action==='hide'?'پنهان‌سازی':action==='restore'?'بازگردانی':'بستن گزارش‌ها'}}</p><form class="form-stack" @submit.prevent="save"><label>دلیل اقدام<textarea v-model="reason" required maxlength="500" rows="3"/></label><div class="chat-form-actions"><button type="button" class="btn subtle" @click="selected=null">انصراف</button><button class="btn primary" :disabled="busy||!reason.trim()">ثبت اقدام</button></div></form></section>
</template>
