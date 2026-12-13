<script setup>
import CropFilePicker from './CropFilePicker.vue';
import {ref,computed} from 'vue';
import {ChevronLeft,ChevronRight,FileText,Upload,Trash2} from 'lucide-vue-next';
import {api,fa} from '../api';
const props=defineProps({option:{type:Object,required:true},stageId:Number,editable:Boolean,confirmed:Boolean});const emit=defineEmits(['updated','auth-error']);
const index=ref(0),busy=ref(false),error=ref(''),files=ref([]);
const media=computed(()=>props.option.media||[]);const selected=computed(()=>media.value[Math.min(index.value,Math.max(0,media.value.length-1))]);
const base=computed(()=>'/stages/'+props.stageId+'/options/'+props.option.id+'/media');
async function upload(){if(busy.value||!files.value.length)return;busy.value=true;error.value='';try{const d=new FormData();if(props.confirmed)d.append("confirm_live_edit","1");for(const f of files.value)d.append('files[]',f);await api(base.value,'POST',d);files.value=[];emit('updated');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
async function remove(m){if(busy.value)return;busy.value=true;error.value='';try{await api(base.value+'/'+m.id,'DELETE',props.confirmed?{confirm_live_edit:true}:undefined);emit('updated');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
</script>
<template>
 <section v-if="media.length||editable" class="option-media">
  <div v-if="selected" class="option-media-view"><img data-image-zoom tabindex="0" role="button" v-if="selected.kind==='image'" :src="selected.url" :alt="selected.name" loading="lazy"><video v-else-if="selected.kind==='video'" :key="selected.id" :src="selected.url" controls preload="metadata" playsinline/><a v-else :href="selected.url" class="text-btn"><FileText :size="20"/> {{selected.name}}</a></div>
  <div v-if="media.length>1" class="option-media-nav"><button type="button" class="icon-btn" aria-label="رسانه قبلی" @click="index=(index+media.length-1)%media.length"><ChevronRight :size="16"/></button><small>{{fa(Math.min(index,media.length-1)+1)}} / {{fa(media.length)}}</small><button type="button" class="icon-btn" aria-label="رسانه بعدی" @click="index=(index+1)%media.length"><ChevronLeft :size="16"/></button></div>
  <div v-if="editable" class="option-media-controls"><CropFilePicker v-model="files" multiple compact label="افزودن عکس، ویدئو یا PDF" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,application/pdf" :max-bytes="10485760" :disabled="busy"/><button v-if="files.length" type="button" class="btn subtle" :disabled="busy" @click="upload"><Upload :size="16"/> بارگذاری {{files.length?fa(files.length)+' فایل':''}}</button><button v-if="selected" type="button" class="icon-btn" :disabled="busy" aria-label="حذف رسانه فعلی" title="حذف رسانه فعلی" @click="remove(selected)"><Trash2 :size="15"/></button></div><p v-if="error" class="error-box" role="alert">{{error}}</p>
 </section>
</template>

<style scoped>.option-media-controls{display:flex;align-items:start;flex-wrap:wrap;gap:6px}.option-media-controls .icon-btn{min-width:36px;min-height:36px}.option-media-controls .hp-file-picker:has(.hp-file-tile){flex-basis:100%}</style>
