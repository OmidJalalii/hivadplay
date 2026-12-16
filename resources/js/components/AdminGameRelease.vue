<script setup>
import CropFilePicker from './CropFilePicker.vue';
import {ref,onMounted} from 'vue';
import {api} from '../api';
import {Upload,Plus,Trash2,Gamepad2} from 'lucide-vue-next';
const props=defineProps({projectId:Number});const emit=defineEmits(['auth-error']);
const state=ref(null),form=ref({title:'',description:'',version:'',links:[{label:'',url:''}]}),file=ref(null),mediaUrl=ref(''),kind=ref('image'),caption=ref(''),busy=ref(false),error=ref(''),notice=ref('');
const root='/production/projects/'+props.projectId+'/release';
async function load(){const r=await api(root);state.value=r;const d=r.draft;if(d)form.value={title:d.title,description:d.description,version:d.version||'',links:d.links.map(l=>({...l}))};}
async function run(fn,msg){if(busy.value)return;busy.value=true;error.value='';notice.value='';try{await fn();await load();notice.value=msg;}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
function save(){return run(()=>api(root,'PUT',form.value),'پیش‌نویس ذخیره شد.');}
function upload(){
 if(!file.value&&!mediaUrl.value.trim())return;
 const data=new FormData();
 if(file.value)data.append('file',file.value);
 else{
  data.append('external_url',mediaUrl.value.trim());
  data.append('kind',kind.value);
 }
 data.append('caption',caption.value);
 return run(async()=>{
  await api(root+'/media','POST',data);
  file.value=null;mediaUrl.value='';caption.value='';
 },'رسانه افزوده شد.');
}
function remove(id){return run(()=>api(root+'/media/'+id,'DELETE'),'رسانه از پیش‌نویس حذف شد.');}
function publish(){return run(()=>api(root+'/publish','POST',{}),'صفحه عمومی بازی منتشر شد.');}
onMounted(()=>run(async()=>{},''));
</script>
<template><details class="panel release-admin"><summary><Gamepad2 :size="20"/> صفحه انتشار بازی</summary><p v-if="error" class="error-box">{{error}}</p><p v-if="notice" class="academy-success">{{notice}}</p><template v-if="state">
 <p class="hp-note">{{state.public_url?'صفحه عمومی منتشر شده؛ تغییرات بعدی نیازمند انتشار مجدد هستند.':state.ready?'آماده انتشار پس از تکمیل مشخصات و تأیید مدیر.':'انتشار پس از تکمیل تمام مراحل ممکن است.'}}</p>
 <a v-if="state.public_url" class="btn subtle" :href="state.public_url" target="_blank" rel="noopener noreferrer">مشاهدهٔ صفحه عمومی بازی</a>
 <form class="form-stack" @submit.prevent="save"><label>نام نهایی بازی<input v-model="form.title" required maxlength="150"/></label><label>نسخه<input v-model="form.version" maxlength="40"/></label><label>معرفی بازی<textarea v-model="form.description" required maxlength="6000" rows="4"/></label><div v-for="(l,i) in form.links" :key="i" class="form-grid"><label>نام مارکت / پلتفرم<input v-model="l.label" required maxlength="60" placeholder="مثلاً نسخه وب"/></label><label>لینک HTTPS<input v-model="l.url" dir="ltr" type="url" required maxlength="2000"/></label><button v-if="form.links.length>1" type="button" class="btn subtle" @click="form.links.splice(i,1)">حذف لینک</button></div><button v-if="form.links.length<8" type="button" class="btn subtle" @click="form.links.push({label:'',url:''})"><Plus :size="16"/> افزودن لینک</button><button class="btn primary" :disabled="busy||!state.demo">ذخیره مشخصات</button></form>
 <template v-if="state.draft"><div class="report-gallery"><figure v-for="m in state.draft.media||[]" :key="m.id"><img data-image-zoom tabindex="0" role="button" v-if="m.kind==='image'" :src="m.url" :alt="m.caption||'اسکرین‌شات'"/><video v-else :src="m.url" controls preload="metadata" playsinline/><figcaption>{{m.caption}}</figcaption><button type="button" class="btn subtle" :disabled="busy||!state.demo" @click="remove(m.id)"><Trash2 :size="15"/> حذف از پیش‌نویس</button></figure></div><form class="form-stack" @submit.prevent="upload"><CropFilePicker v-model="file" :source="mediaUrl" :source-kind="kind" label="اسکرین‌شات یا تیزر" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" :disabled="busy||!state.demo"/><label>یا نشانی مستقیم رسانه<input type="url" dir="ltr" maxlength="2000" v-model="mediaUrl" :disabled="!!file||busy||!state.demo"/></label><label v-if="mediaUrl&&!file">نوع رسانه<select v-model="kind"><option value="image">تصویر</option><option value="video">ویدئو</option></select></label><label>عنوان رسانه<input v-model="caption" maxlength="250"/></label><button class="btn subtle" :disabled="(!file&&!mediaUrl.trim())||busy||!state.demo"><Upload :size="16"/> افزودن رسانه</button><small>تصویر تا ۵ و ویدئو تا ۵۰ مگابایت (محدودیت هاست نیز اعمال می‌شود).</small></form></template>
 <button v-if="state.can_publish" type="button" class="btn primary" :disabled="!state.ready||!state.draft||busy||!state.demo" @click="publish">انتشار عمومی بازی</button>
 </template></details></template>
