<script setup>
import {computed,ref} from 'vue';
import {Plus,Pencil,Trash2,ArrowRight,ChevronLeft} from 'lucide-vue-next';
import {api,fa} from '../api';
const props=defineProps({stage:Object,managed:Boolean,editable:Boolean,confirmed:Boolean,contentOnly:Boolean,allowDelete:Boolean});const emit=defineEmits(['updated','auth-error','change-view']);
const form=ref(null),busy=ref(false),error=ref(''),confirm=ref(null);
const opened=ref(null);
const activeQuestion=computed(()=>props.stage.questions?.find(q=>q.id===opened.value));
const unassigned=computed(()=>props.stage.options.filter(o=>!o.stage_question_id));
function optionsFor(id){return props.stage.options.filter(o=>Number(o.stage_question_id)===Number(id));}
const legacyOpen=computed(()=>opened.value==='legacy'&&unassigned.value.length>0);
function changeView(id=null){
 opened.value=id;
 form.value=null;
 confirm.value=null;
 error.value='';
 emit('change-view');
}
function edit(q=null){error.value='';confirm.value=null;form.value=q?{...q,default_option_ids:[...(q.default_option_ids||[])]}:{title:'',description:'',max_choices:1,winner_count:1,visibility:'secret',position:Math.min(100,Math.max(0,...(props.stage.questions||[]).map(q=>Number(q.position)))+1)};}
async function save(){if(!props.editable||busy.value)return;busy.value=true;error.value='';const q=form.value;try{await api('/admin/stages/'+props.stage.id+'/questions'+(q.id?'/'+q.id:''),q.id?'PUT':'POST',{title:q.title,description:q.description||null,max_choices:Number(q.max_choices),winner_count:Number(q.winner_count),position:Number(q.position),visibility:q.visibility,...(q.id&&!props.contentOnly?{default_option_ids:q.default_option_ids}:{}),confirm_live_edit:props.confirmed});form.value=null;emit('updated');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
async function remove(q){if(!props.editable||busy.value)return;busy.value=true;error.value='';try{await api('/admin/stages/'+props.stage.id+'/questions/'+q.id,'DELETE');confirm.value=null;emit('updated');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
</script>
<template>
 <section v-if="managed" class="question-editor">
  <p v-if="error" class="error-box" role="alert">{{error}}</p>
  <template v-if="form&&editable">
 <form v-if="form&&editable" class="form-stack question-edit-form" @submit.prevent="save"><h4>{{form.id?'ویرایش سؤال':'سؤال جدید'}}</h4><label>متن سؤال<input v-model="form.title" required maxlength="150"/></label><label>توضیحات اختیاری<textarea v-model="form.description" rows="2" maxlength="2000"/></label><div v-if="!contentOnly" class="form-grid"><label>حداکثر انتخاب هر عضو<input v-model.number="form.max_choices" type="number" min="1" max="20" required/></label><label>تعداد گزینه‌های برنده<input v-model.number="form.winner_count" type="number" min="1" max="20" required/></label><label>ترتیب نمایش<input v-model.number="form.position" type="number" min="1" max="100" required/></label><label>محرمانگی سؤال<select v-model="form.visibility"><option value="secret">محرمانه</option><option value="public">شفاف (در نوبت شفاف)</option></select></label></div>
  <fieldset v-if="form.id&&!contentOnly&&optionsFor(form.id).some(option=>option.approved)" class="form-stack">
   <legend>گزینه‌های پیش‌فرض در صورت کمبود رأی</legend>
   <small>برای فعال شدن انتخاب خودکار، به تعداد برنده‌ها گزینه انتخاب کنید.</small>
   <label v-for="option in optionsFor(form.id).filter(option=>option.approved)" :key="option.id" class="toggle-row">
    <input v-model="form.default_option_ids" type="checkbox" :value="option.id"> {{option.title}}
   </label>
  </fieldset>
  <div class="inline-actions"><button type="button" class="btn subtle" @click="form=null">انصراف</button><button class="btn primary" :disabled="busy">ذخیره سؤال</button></div></form>
  </template>
  <template v-else-if="activeQuestion">
   <div class="panel-head question-view-header">
    <div><h3>{{activeQuestion.title}}</h3><small>{{fa(activeQuestion.max_choices)}} انتخاب برای هر عضو · {{fa(activeQuestion.winner_count)}} برنده</small></div>
    <button type="button" class="btn subtle" @click="changeView()"><ArrowRight :size="16"/> بازگشت به سؤال‌ها</button>
   </div>
   <p v-if="activeQuestion.description">{{activeQuestion.description}}</p>
   <div class="question-options-admin">
    <slot name="options" :question="activeQuestion" :options="optionsFor(activeQuestion.id)" :allow-create="true"/>
   </div>
  </template>
  <template v-else-if="legacyOpen">
   <div class="panel-head question-view-header">
    <div><h3>گزینه‌های قبلی بدون سؤال</h3><small>برای وصل کردن هر گزینه به یک سؤال، «ویرایش» آن را باز کنید.</small></div>
    <button type="button" class="btn subtle" @click="changeView()"><ArrowRight :size="16"/> بازگشت به سؤال‌ها</button>
   </div>
   <div class="question-options-admin">
    <slot name="options" :question="null" :options="unassigned" :allow-create="false"/>
   </div>
  </template>
  <template v-else>
   <div class="panel-head">
    <h3>سؤال‌های این سطح</h3>
    <button v-if="editable&&!contentOnly" type="button" class="btn primary" :disabled="busy||(stage.questions||[]).length>=20" @click="edit()"><Plus :size="17"/> افزودن سؤال</button>
   </div>
   <p v-if="!stage.questions?.length" class="hint">ابتدا یک سؤال ثبت کنید. سپس آن را باز کنید و گزینه‌های رأی‌گیری را اضافه کنید.</p>
   <article v-for="q in stage.questions||[]" :key="q.id" class="question-admin-row">
    <div><b>{{q.title}}</b><small>{{fa(optionsFor(q.id).length)}} گزینه · {{fa(q.max_choices)}} انتخاب · {{fa(q.winner_count)}} برنده · {{q.visibility==='secret'?'محرمانه':'شفاف'}}</small></div>
    <div class="inline-actions">
     <button type="button" class="btn subtle" @click="changeView(q.id)">مدیریت گزینه‌ها <ChevronLeft :size="16"/></button>
     <button v-if="editable" type="button" class="icon-btn" aria-label="ویرایش سؤال" @click="edit(q)"><Pencil :size="16"/></button>
     <button v-if="editable&&allowDelete" type="button" class="icon-btn" aria-label="حذف سؤال" @click="confirm=q.id"><Trash2 :size="16"/></button>
    </div>
    <div v-if="confirm===q.id" class="hint question-confirm">این سؤال در صورت خالی بودن حذف می‌شود.<button type="button" class="btn subtle" @click="confirm=null">انصراف</button><button type="button" class="btn primary" :disabled="busy" @click="remove(q)">تأیید حذف</button></div>
   </article>
   <button v-if="unassigned.length" type="button" class="btn subtle old-options" @click="changeView('legacy')">گزینه‌های قبلی بدون سؤال ({{fa(unassigned.length)}})</button>
  </template>
 </section>
 <slot v-else name="options" :question="null" :options="stage.options" :allow-create="true"/>
</template>
<style scoped>.question-editor{display:grid;gap:10px;padding:12px;border:1px solid #d4b15b30;border-radius:12px;background:#191b22}.question-editor small{color:#bfc1ca;font-size:11px}.question-editor .panel-head{flex-wrap:wrap}.question-edit-form{padding:12px;border:1px solid #ffffff20;border-radius:10px}.question-admin-row{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;padding:10px;border-radius:10px;background:#262830}.question-admin-row>div:first-child{display:grid;gap:4px;flex:1;min-width:120px}.question-admin-row b{overflow-wrap:anywhere}.question-confirm{width:100%;flex-wrap:wrap}.question-options-admin{width:100%;min-width:0;display:grid;gap:8px}.question-editor .inline-actions{flex-wrap:wrap}.old-options{justify-self:start}.question-view-header{align-items:flex-start}</style>