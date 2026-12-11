<script setup>
import {ref} from 'vue';
import {api} from '../api';
import CropFilePicker from './CropFilePicker.vue';
import ImageCrop from './ImageCrop.vue';
const props=defineProps({user:{type:Object,required:true}});const emit=defineEmits(['updated','auth-error']);
const file=ref(null),editing=ref(null),busy=ref(false),error=ref(''),notice=ref('');
async function save(){if(!file.value||busy.value)return;busy.value=true;error.value=notice.value='';try{const data=new FormData();data.append('image',file.value);emit('updated',(await api('/me/avatar','POST',data)).user);file.value=null;notice.value='تصویر پروفایل ذخیره شد.';}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
async function recrop(){if(busy.value)return;busy.value=true;error.value='';try{const r=await fetch(props.user.avatar_url,{credentials:'same-origin'});if(!r.ok)throw Error('دریافت تصویر فعلی ممکن نیست.');editing.value=new File([await r.blob()],'profile.jpg',{type:'image/jpeg'});}catch(e){error.value=e.message;}finally{busy.value=false;}}
async function remove(){if(busy.value)return;busy.value=true;error.value=notice.value='';try{emit('updated',(await api('/me/avatar','DELETE')).user);file.value=null;notice.value='تصویر حذف شد.';}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
</script>
<template><section class="profile-avatar-editor"><h3>تصویر پروفایل</h3><CropFilePicker v-model="file" avatar :max-bytes="1048576" :disabled="busy" label="انتخاب عکس جدید"/><div class="profile-avatar-actions"><button v-if="file" class="btn primary" type="button" :disabled="busy" @click="save">ذخیره عکس پروفایل</button><button v-if="user.avatar_url" class="btn subtle" type="button" :disabled="busy" @click="recrop">برش دوباره عکس فعلی</button><button v-if="user.avatar_url" class="btn subtle" type="button" :disabled="busy" @click="remove">حذف عکس پروفایل</button></div><ImageCrop v-if="editing" :file="editing" avatar :max-bytes="1048576" @save="f=>{file=f;editing=null}" @cancel="editing=null"/><small>تصویر برش‌خورده ذخیره می‌شود؛ فایل اصلی به سرور ارسال نمی‌شود.</small><p v-if="error" class="error-box" role="alert">{{error}}</p><p v-if="notice" role="status">{{notice}}</p></section></template>
<style scoped>.profile-avatar-editor{display:grid;gap:10px;margin:12px 0;padding:14px;border:1px solid #ffffff20;border-radius:14px}.profile-avatar-editor h3{color:#efd28b}.profile-avatar-editor small{color:#bfc1ca}.profile-avatar-actions{display:flex;flex-wrap:wrap;gap:8px}</style>
