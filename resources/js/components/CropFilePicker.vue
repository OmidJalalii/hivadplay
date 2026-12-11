<script setup>
import {computed,ref} from 'vue';
import {Crop,Trash2,ImagePlus} from 'lucide-vue-next';
import ImageCrop from './ImageCrop.vue';
const props=defineProps({modelValue:[Object,Array],multiple:Boolean,avatar:Boolean,disabled:Boolean,label:{type:String,default:'انتخاب تصویر'},accept:{type:String,default:'image/jpeg,image/png,image/webp'},maxBytes:{type:Number,default:5*1024*1024}});
const emit=defineEmits(['update:modelValue']);
const editing=ref(null),editingIndex=ref(-1),error=ref('');const originals=new WeakMap();
const files=computed(()=>props.multiple?(props.modelValue||[]):props.modelValue?[props.modelValue]:[]);
const image=f=>/^image\/(jpeg|png|webp)$/.test(f.type);
function update(list){emit('update:modelValue',props.multiple?list:list[0]||null);}
function choose(e){const list=Array.from(e.target.files||[]);e.target.value='';if(!list.length)return;error.value='';if(list.some(f=>image(f)&&f.size>20*1024*1024)){error.value='تصویر ورودی حداکثر ۲۰ مگابایت باشد.';return;}if(props.avatar&&!image(list[0])){error.value='فرمت تصویر مجاز نیست.';return;}if(!props.avatar)update(list);if(list.length===1&&image(list[0])){editingIndex.value=0;editing.value=list[0];}}
function edit(i){editingIndex.value=i;editing.value=originals.get(files.value[i])||files.value[i];}
function remove(i){const list=files.value.slice();list.splice(i,1);update(list);}
function saved(f){const list=files.value.slice();originals.set(f,editing.value);list[editingIndex.value]=f;update(list);editing.value=null;}
function cancel(){editing.value=null;}

</script>
<template><div class="hp-file-picker"><label class="hp-file-label"><ImagePlus :size="18"/> {{label}}<input type="file" :accept="accept" :multiple="multiple" :disabled="disabled" @change="choose"/></label><p v-if="error" class="error-box">{{error}}</p><div v-for="(f,i) in files" :key="i" class="hp-file-row"><span dir="auto">{{f.name}}</span><button v-if="image(f)" type="button" class="btn subtle" :disabled="disabled" @click="edit(i)" aria-label="ویرایش و برش تصویر"><Crop :size="17"/> برش</button><button type="button" class="icon-btn" :disabled="disabled" @click="remove(i)" aria-label="حذف فایل انتخابی"><Trash2 :size="17"/></button></div><ImageCrop v-if="editing" :file="editing" :avatar="avatar" :max-bytes="maxBytes" @save="saved" @cancel="cancel"/></div></template>
<style scoped>
.hp-file-picker{display:grid;gap:8px;min-width:0}.hp-file-label{display:grid;gap:6px;font-size:13px;color:#e5ce91}.hp-file-label input{width:100%;min-width:0}.hp-file-row{display:flex;align-items:center;gap:7px;min-width:0;padding:7px;border:1px solid #ffffff16;border-radius:10px}.hp-file-row span{flex:1;min-width:0;overflow-wrap:anywhere;font-size:12px}.hp-file-row button{flex:none;min-height:40px}
</style>