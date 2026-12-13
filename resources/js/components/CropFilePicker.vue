<script setup>
import {computed,ref,shallowRef,watch,onBeforeUnmount} from 'vue';
import {Crop,Trash2,ImagePlus,Pencil,FileText,Film} from 'lucide-vue-next';
import ImageCrop from './ImageCrop.vue';
const props=defineProps({modelValue:[Object,Array],multiple:Boolean,compact:Boolean,avatar:Boolean,cover:Boolean,disabled:Boolean,label:{type:String,default:'انتخاب تصویر'},accept:{type:String,default:'image/jpeg,image/png,image/webp'},maxBytes:{type:Number,default:5*1024*1024},source:String,sourceKind:{type:String,default:'image'}});
const emit=defineEmits(['update:modelValue']);
const input=ref(null),editing=ref(null),editingIndex=ref(-1),error=ref(''),failed=ref(new Set()),urls=shallowRef(new Map());const originals=new WeakMap();
const files=computed(()=>props.multiple?(props.modelValue||[]):props.modelValue?[props.modelValue]:[]);
const image=f=>/^image\/(jpeg|png|webp)$/.test(f?.type||'');
const video=f=>/^video\/(mp4|webm)$/.test(f?.type||'');
const sourceUrl=computed(()=>{const s=props.source?.trim()||'';if(/^\/(?!\/)/.test(s))return s;try{const u=new URL(s);return u.protocol==='https:'?u.href:'';}catch{return '';}});
const first=computed(()=>files.value[0]);
watch(files,list=>{const previous=urls.value,next=new Map();for(const f of list){if(!(f instanceof Blob)||(!image(f)&&!video(f)))continue;next.set(f,previous.get(f)||URL.createObjectURL(f));}for(const [f,url] of previous)if(!next.has(f)){URL.revokeObjectURL(url);failed.value.delete(url);}urls.value=next;},{immediate:true,flush:'sync'});
watch(sourceUrl,(v,old)=>{if(old)failed.value.delete(old);if(v)failed.value.delete(v);});
onBeforeUnmount(()=>{for(const url of urls.value.values())URL.revokeObjectURL(url);});
function update(list){emit('update:modelValue',props.multiple?list:list[0]||null);}
function pick(){if(!props.disabled)input.value?.click();}
defineExpose({pick});
function choose(e){const list=Array.from(e.target.files||[]);e.target.value='';if(!list.length)return;error.value='';if(list.some(f=>image(f)&&f.size>20*1024*1024)){error.value='تصویر ورودی حداکثر ۲۰ مگابایت باشد.';return;}if((props.avatar||props.cover)&&!image(list[0])){error.value='فرمت تصویر مجاز نیست.';return;}if(list.length===1&&image(list[0])&&!props.multiple){editingIndex.value=0;editing.value=list[0];return;}update(props.multiple?list:[list[0]]);}
function edit(i){if(props.disabled)return;editingIndex.value=i;editing.value=originals.get(files.value[i])||files.value[i];}
function remove(i){const list=files.value.slice();list.splice(i,1);update(list);}
function saved(f){const list=files.value.slice();originals.set(f,editing.value);list[editingIndex.value]=f;update(list);editing.value=null;}
function cancel(){editing.value=null;}
</script>
<template><div class="hp-file-picker" :class="{'hp-cover-picker':cover}">
 <input ref="input" class="hp-file-input" type="file" tabindex="-1" :aria-hidden="compact?true:undefined" :aria-label="label" :accept="accept" :multiple="multiple" :disabled="disabled" @change="choose"/>
 <div v-if="cover" class="hp-cover-preview">
  <img data-image-zoom tabindex="0" role="button" v-if="first&&urls.get(first)&&!failed.has(urls.get(first))" class="hp-cover-image" :src="urls.get(first)" alt="پیش‌نمایش کاور انتخابی" @error="failed.add(urls.get(first))"/>
  <slot v-else name="cover"><img data-image-zoom tabindex="0" role="button" v-if="sourceUrl&&!failed.has(sourceUrl)" class="hp-cover-image" :src="sourceUrl" alt="کاور فعلی" @error="failed.add(sourceUrl)"/><div v-else class="hp-preview-placeholder"><ImagePlus :size="32"/></div></slot>
  <button type="button" class="hp-image-action hp-image-replace" :disabled="disabled" :aria-label="label" :title="label" @click="pick"><Pencil :size="17"/><span>تغییر کاور</span></button>
  <div v-if="first" class="hp-cover-tools"><button type="button" class="hp-image-action" :disabled="disabled" aria-label="ویرایش و برش تصویر" @click="edit(0)"><Crop :size="17"/></button><button type="button" class="hp-image-action" :disabled="disabled" aria-label="حذف فایل انتخابی" @click="remove(0)"><Trash2 :size="17"/></button></div>
 </div>
 <small v-if="cover&&first" class="hp-pending-label">کاور جدید · پس از ذخیره ثبت می‌شود</small>
 <div v-if="!cover" class="hp-file-grid" :class="{'hp-file-grid-compact':compact}">
  <button v-if="compact" type="button" class="icon-btn hp-compact-add" :disabled="disabled" :aria-label="label" :title="label" @click="pick"><ImagePlus :size="17"/></button>
  <div v-for="(f,i) in files" :key="urls.get(f)||f.name+'-'+i" class="hp-file-tile">
   <div v-if="image(f)" class="hp-image-thumb">
    <img data-image-zoom tabindex="0" role="button" v-if="urls.get(f)&&!failed.has(urls.get(f))" :src="urls.get(f)" :alt="'پیش‌نمایش '+f.name" @error="failed.add(urls.get(f))"/>
    <div v-else class="hp-preview-placeholder"><ImagePlus :size="24"/><small>پیش‌نمایش در دسترس نیست</small></div>
    <button type="button" class="hp-image-action hp-thumb-edit" :disabled="disabled" aria-label="ویرایش و برش تصویر" title="ویرایش و برش تصویر" @click="edit(i)"><Crop :size="17"/></button>
    <button type="button" class="hp-image-action hp-thumb-delete" :disabled="disabled" aria-label="حذف فایل انتخابی" title="حذف فایل انتخابی" @click="remove(i)"><Trash2 :size="16"/></button>
   </div>
   <template v-else><video v-if="video(f)&&urls.get(f)" :src="urls.get(f)" controls preload="metadata" playsinline class="hp-video-thumb"/><div v-else class="hp-preview-placeholder"><FileText :size="25"/></div><button type="button" class="hp-image-action hp-thumb-delete" :disabled="disabled" aria-label="حذف فایل انتخابی" @click="remove(i)"><Trash2 :size="16"/></button></template>
   <small class="hp-file-name" dir="auto">{{f.name}}</small>
  </div>
  <div v-if="!files.length&&sourceUrl" class="hp-file-tile hp-link-preview"><img data-image-zoom tabindex="0" role="button" v-if="sourceKind==='image'&&!failed.has(sourceUrl)" :src="sourceUrl" alt="پیش‌نمایش تصویر لینک‌شده" @error="failed.add(sourceUrl)"/><video v-else-if="sourceKind==='video'" :src="sourceUrl" controls preload="metadata" playsinline class="hp-video-thumb"/><div v-else class="hp-preview-placeholder"><ImagePlus :size="24"/><small>پیش‌نمایش در دسترس نیست</small></div><small>پیش‌نمایش لینک</small></div>
  <button v-if="!compact" type="button" class="hp-file-add" :disabled="disabled" @click="pick"><ImagePlus v-if="accept.includes('image/')" :size="25"/><Film v-else :size="25"/><span>{{files.length&&!multiple?'تعویض فایل':label}}</span></button>
 </div>
 <p v-if="error" class="error-box" role="alert">{{error}}</p>
 <ImageCrop v-if="editing" :file="editing" :avatar="avatar" :max-bytes="maxBytes" @save="saved" @cancel="cancel"/>
</div></template>
<style scoped>
.hp-file-picker{display:grid;gap:8px;min-width:0;position:relative}.hp-file-input{position:absolute!important;width:1px!important;height:1px!important;opacity:0;overflow:hidden;padding:0!important;pointer-events:none}
.hp-file-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,125px),1fr));gap:8px;min-width:0}.hp-file-tile,.hp-file-add{min-width:0;border:1px solid #ffffff20;border-radius:12px;overflow:hidden;background:#161820;position:relative}.hp-file-tile{display:grid;gap:5px;align-content:start}.hp-file-name{font-size:10px;overflow-wrap:anywhere;padding:0 8px 7px;color:#bfc1ca}.hp-file-add{display:grid;place-content:center;justify-items:center;gap:6px;min-height:112px;padding:12px;color:#e5ce91;border-style:dashed;font:inherit;font-size:12px;cursor:pointer}.hp-file-add:hover{border-color:#e5ce91}.hp-file-add:disabled,.hp-image-action:disabled{opacity:.5;cursor:not-allowed}.hp-image-thumb{position:relative;aspect-ratio:4/3;overflow:hidden}.hp-image-thumb img,.hp-link-preview>img,.hp-video-thumb{width:100%;height:100%;max-height:210px;object-fit:contain;display:block;background:#101119;aspect-ratio:4/3}.hp-preview-placeholder{display:grid;place-content:center;justify-items:center;gap:6px;min-height:100px;color:#bfc1ca;text-align:center;padding:8px}.hp-preview-placeholder small,.hp-link-preview>small{font-size:11px;color:#bfc1ca;padding:4px}
.hp-image-action{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-width:36px;min-height:36px;padding:6px 9px;border:1px solid #d4b15b70;border-radius:9px;background:#181a23eF;color:#efd28b;font:inherit;font-size:11px;cursor:pointer;z-index:3}.hp-image-action:focus-visible,.hp-file-add:focus-visible{outline:2px solid #efd28b;outline-offset:-2px}.hp-thumb-edit{position:absolute;top:6px;inset-inline-start:6px}.hp-thumb-delete{position:absolute;top:6px;inset-inline-end:6px}.hp-cover-preview{position:relative;min-width:0;isolation:isolate;border-radius:14px;overflow:hidden;background:#14161c}.hp-cover-image{display:block;width:100%;aspect-ratio:16/9;object-fit:cover}.hp-image-replace{position:absolute;bottom:10px;inset-inline-end:10px;min-height:42px}.hp-cover-tools{display:flex;gap:5px;position:absolute;top:8px;inset-inline-end:8px;z-index:3}.hp-pending-label{font-size:11px;color:#e5ce91}.hp-cover-picker{max-width:480px}
@media(max-width:420px){.hp-file-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hp-file-add{min-height:100px;font-size:11px}.hp-image-action{min-width:36px;min-height:36px}}
.hp-file-grid.hp-file-grid-compact:has(> :only-child){display:flex;align-items:center}.hp-compact-add{min-width:36px;min-height:36px;justify-self:start;align-self:start}
</style>