<script setup>
import {calendarDateFa} from "../api";
import PersianDatePicker from "./PersianDatePicker.vue";
import CropFilePicker from './CropFilePicker.vue';
import Playtest from './Playtest.vue';
import {ref,computed,onMounted} from 'vue';
import {CalendarDays,FileText,RefreshCw,Image,Upload,CheckCircle2} from 'lucide-vue-next';
import {api,fa,dateFa} from '../api';
import AdminGameRelease from './AdminGameRelease.vue';
const props=defineProps({projectId:Number});
const emit=defineEmits(['auth-error']);const projects=ref([]),project=ref(''),data=ref(null),page=ref(1),error=ref(''),notice=ref(''),busy=ref(false),editing=ref(null),form=ref(null),file=ref(null),caption=ref(''),publishing=ref(null);
let seq=0;
const root=computed(()=>'/production/projects/'+project.value+'/reports');
function reportWeek(current=false){const fmt=new Intl.DateTimeFormat('en-US',{timeZone:'Asia/Tehran',year:'numeric',month:'2-digit',day:'2-digit'});const p=Object.fromEntries(fmt.formatToParts(new Date()).map(x=>[x.type,x.value]));const d=new Date(Date.UTC(+p.year,+p.month-1,+p.day));d.setUTCDate(d.getUTCDate()-((d.getUTCDay()+1)%7)-(current?0:7));return d.toISOString().slice(0,10);}
function blank(isUpdate=false){return {is_update:isUpdate,week_start:reportWeek(isUpdate),progress:0,completed_work:'',blockers:'',next_plan:'',downloads:0,installs:null,sales_units:0,metrics_source:'',revision_reason:''};}
async function load(){if(!project.value)return;const n=++seq;try{const r=await api(root.value+'?page='+page.value);if(n!==seq)return;data.value=r;error.value='';if(editing.value){const found=r.reports.data.find(x=>x.id===editing.value.id);if(found)editing.value=found;}}catch(e){if(n===seq){error.value=e.message;emit('auth-error',e);}}}
async function init(){try{const r=await api('/production/projects');projects.value=props.projectId?r.projects.filter(p=>p.id===props.projectId):r.projects;if(projects.value.length){const q=new URLSearchParams(location.hash.split('?')[1]||'');const chosen=projects.value.find(p=>String(p.id)===q.get('project'));project.value=(chosen||projects.value[0]).id;load();}}catch(e){error.value=e.message;emit('auth-error',e);}}
function chooseProject(){page.value=1;data.value=null;close();publishing.value=null;load();}
function newReport(isUpdate){editing.value=null;form.value=blank(isUpdate);if(isUpdate)form.value.metrics_source='گزارش ساخت';file.value=null;imageUrl.value='';caption.value='';}
function editReport(r,revise=false){editing.value=revise?null:r;form.value={...blank(!!r.is_update),week_start:r.week_start,progress:r.progress,completed_work:r.completed_work,blockers:r.blockers,next_plan:r.next_plan,downloads:r.downloads,installs:r.installs??null,sales_units:r.sales_units,metrics_source:r.metrics_source,revision_reason:revise?'':r.revision_reason||''};file.value=null;imageUrl.value='';caption.value='';}
function close(){editing.value=null;form.value=null;file.value=null;imageUrl.value='';caption.value='';}
async function perform(fn,msg){if(busy.value)return false;busy.value=true;error.value='';notice.value='';try{await fn();notice.value=msg;await load();return true;}catch(e){error.value=e.message;emit('auth-error',e);return false;}finally{busy.value=false;}}
async function save(){if(!form.value)return;const id=editing.value?.id;let saved;const ok=await perform(async()=>{saved=await api(root.value+(id?'/'+id:''),id?'PUT':'POST',form.value);if(!id)page.value=1;},'پیش‌نویس ذخیره شد.');if(ok){const r=data.value?.reports.data.find(x=>x.id===saved.id);if(r)editReport(r);else close();}}
const imageUrl=ref('');
async function upload(){
 if(!editing.value||(!file.value&&!imageUrl.value.trim()))return;
 const data=new FormData();
 if(file.value)data.append('image',file.value);
 else data.append('external_url',imageUrl.value.trim());
 data.append('caption',caption.value);
 if(await perform(()=>api(root.value+'/'+editing.value.id+'/media','POST',data),'تصویر گزارش افزوده شد.')){
  file.value=null;imageUrl.value='';caption.value='';
 }
}
async function remove(m){await perform(()=>api(root.value+'/'+editing.value.id+'/media/'+m.id,'DELETE'),'تصویر حذف شد.');}
async function publish(){if(!publishing.value)return;const id=publishing.value.id;if(await perform(()=>api(root.value+'/'+id+'/publish','POST',{}),'گزارش منتشر شد.')){publishing.value=null;if(editing.value?.id===id)close();}}
onMounted(init);
</script>
<template>
 <section class="academy-banner"><div><div class="eyebrow"><CalendarDays :size="18"/> مدیریت تولید</div><h2>گزارش ساخت <span>هر بازی</span></h2><p>ثبت پیشرفت ساخت، مستندات و مشخصات نسخهٔ نهایی.</p></div><div class="hp-prize" data-prize="launch" aria-hidden="true"></div></section>
 <div v-if="error" class="error-box" role="alert">{{error}}</div><p v-if="notice" class="academy-success" role="status">{{notice}}</p>
 <section class="panel"><div class="panel-head"><label v-if="!projectId">انتخاب بازی<select v-model="project" :disabled="busy" @change="chooseProject"><option v-for="p in projects" :key="p.id" :value="p.id">{{p.title}}</option></select></label><button class="icon-btn" aria-label="تازه‌سازی" @click="load"><RefreshCw :size="18"/></button></div><p v-if="data" class="hint">{{fa(data.coverage.missing_count)}} هفته کامل بدون گزارش منتشرشده<span v-if="data.coverage.missing_weeks.length"> · اولین هفته‌های جامانده: {{data.coverage.missing_weeks.join('، ')}}</span></p></section>
 <template v-if="data">
  <section v-if="form" class="panel"><div class="panel-head"><h3>{{editing?'ویرایش پیش‌نویس':form.is_update?'گزارش جدید ساخت':'گزارش هفتگی / نسخه اصلاحی'}}</h3><button class="btn subtle" :disabled="busy" @click="close">بستن</button></div>
   <form class="form-stack" @submit.prevent="save"><div class="form-grid"><PersianDatePicker v-if="!form.is_update" v-model="form.week_start" label="شنبه آغاز هفته" :disabled="!!editing"/><label>پیشرفت برآوردی تیم (%)<input v-model.number="form.progress" type="number" min="0" max="100" required/></label></div>
    <label>کارهای انجام‌شده<textarea v-model="form.completed_work" required maxlength="6000" rows="4"/></label><label>موانع / چالش‌ها (در صورت نبود، بنویسید ندارد)<textarea v-model="form.blockers" required maxlength="3000" rows="3"/></label><label>{{form.is_update?'قدم بعدی تیم':'برنامه هفته بعد'}}<textarea v-model="form.next_plan" required maxlength="3000" rows="3"/></label>
    <template v-if="!form.is_update"><div class="form-grid"><label>تعداد دانلود همین هفته<input v-model.number="form.downloads" type="number" min="0" max="1000000000" required/></label><label>تعداد نصب ثبت‌شده همین هفته (اختیاری)<input v-model.number="form.installs" type="number" min="0" max="1000000000" placeholder="نامشخص"/></label><label>تعداد فروش واحد همین هفته<input v-model.number="form.sales_units" type="number" min="0" max="1000000000" required/></label></div><label>منبع آمار (حتی برای صفر)<input v-model="form.metrics_source" maxlength="250" required placeholder="مثلاً بازی هنوز منتشر نشده است"/></label><label>دلیل تغییر گزارش (برای گزارش اصلاحی لازم است)<textarea v-model="form.revision_reason" maxlength="1000" rows="2"/></label><p class="hp-note">هنگام انتشار، درآمد و هزینه تأییدشده همان هفته ثبت می‌شود. درصد پیشرفت، برآورد تیم است و وضعیت مراحل ساخت را تغییر نمی‌دهد.</p></template><button class="btn primary" :disabled="busy||!data.demo">ذخیره پیش‌نویس</button></form>
   <template v-if="editing"><div class="report-gallery"><figure v-for="m in editing.media" :key="m.id"><img data-image-zoom tabindex="0" role="button" :src="m.url" :alt="m.caption||'تصویر پیش‌نویس'"/><figcaption>{{m.caption}}</figcaption><button type="button" class="btn subtle" :disabled="busy" @click="remove(m)">حذف</button></figure></div><form class="form-stack" @submit.prevent="upload"><CropFilePicker v-model="file" :source="imageUrl" label="تصویر مستندات (تا ۵ مگابایت)" :disabled="busy"/><label>یا لینک مستقیم تصویر<input type="url" dir="ltr" v-model="imageUrl" maxlength="2000" :disabled="!!file||busy"/></label><label>توضیح تصویر<input v-model="caption" maxlength="250"/></label><button class="btn subtle" :disabled="busy||(!file&&!imageUrl.trim())||editing.media.length>=8"><Upload :size="17"/> افزودن تصویر</button></form></template>
  </section>
  <section class="panel"><div class="panel-head"><div><h3>گزارش‌های تولید</h3></div><div v-if="data.demo" class="inline-actions"><button class="btn primary" :disabled="busy" @click="newReport(true)">گزارش جدید ساخت</button><button class="btn subtle" :disabled="busy" @click="newReport(false)">گزارش هفتگی</button></div></div>
   <article v-for="r in data.reports.data" :key="r.id" class="finance-admin-entry"><div class="finance-row"><div><b v-if="r.is_update">گزارش ساخت · {{dateFa(r.created_at)}}</b><b v-else>{{calendarDateFa(r.week_start)}} تا {{calendarDateFa(r.week_end)}} · نسخه {{fa(r.revision)}}</b><small>{{r.state==='draft'?'پیش‌نویس':'منتشرشده'}} · پیشرفت {{fa(r.progress)}}٪ · {{fa(r.media.length)}} تصویر</small><small v-if="r.published_at">{{dateFa(r.published_at)}}</small></div><span>{{r.state==='draft'?'در انتظار انتشار':'منتشر شده'}}</span></div><p class="report-text">{{r.completed_work}}</p><div v-if="data.demo" class="chat-form-actions"><button v-if="r.state==='draft'" class="btn subtle" :disabled="busy" @click="editReport(r)">ویرایش و مستندات</button><button v-if="r.state==='draft'&&data.can_publish" class="btn primary" :disabled="busy" @click="publishing=r">انتشار</button><button v-if="r.state==='published'&&!r.is_update" class="btn subtle" :disabled="busy" @click="editReport(r,true)">نسخه اصلاحی</button></div></article>
   <p v-if="!data.reports.data.length" class="empty-state">هنوز گزارشی ثبت نشده است.</p><div v-if="data.reports.last_page>1" class="finance-pagination"><button class="btn subtle" :disabled="page<=1" @click="page--;load()">قبلی</button><span>{{fa(page)}}</span><button class="btn subtle" :disabled="page>=data.reports.last_page" @click="page++;load()">بعدی</button></div>
  </section>
  <section v-if="publishing" class="panel"><h3>{{publishing.is_update?'انتشار گزارش ساخت':'انتشار گزارش هفته '+calendarDateFa(publishing.week_start)}}</h3><p class="hp-note">مطمئن شوید تصاویر و شرح مجاز به نمایش برای اعضای بازی هستند. پس از انتشار، محتوای این گزارش قابل تغییر نیستند.</p><div class="chat-form-actions"><button class="btn subtle" :disabled="busy" @click="publishing=null">انصراف</button><button class="btn primary" :disabled="busy" @click="publish">تأیید انتشار آزمایشی</button></div></section>
 </template>
 <AdminGameRelease v-if="project" :key="'release-'+project" :project-id="Number(project)" @auth-error="e=>emit('auth-error',e)"/>
 <Playtest v-if="project" :key="project" :project="Number(project)" staff/>
</template>
