<script setup>
import {ref,nextTick} from 'vue';
import {Camera,Crop,Trash2,X} from 'lucide-vue-next';
import {api} from '../api';
import ImageCrop from './ImageCrop.vue';
const props=defineProps({user:{type:Object,required:true},initials:String});const emit=defineEmits(['updated','auth-error','notice']);
const input=ref(null),menu=ref(null),editing=ref(null),pending=ref(null),busy=ref(false),error=ref('');
function openMenu(){if(!menu.value?.open)menu.value?.showModal();}
function closeMenu(){menu.value?.close();}
function pick(){closeMenu();input.value?.click();}
function open(){if(busy.value)return;error.value='';if(props.user.avatar_url||pending.value)openMenu();else pick();}
defineExpose({open});
function choose(e){const f=e.target.files?.[0];e.target.value='';if(!f)return;error.value='';if(!/^image\/(jpeg|png|webp)$/.test(f.type)||f.size>20*1024*1024){error.value='تصویر JPG، PNG یا WebP با حجم حداکثر ۲۰ مگابایت انتخاب کنید.';openMenu();return;}pending.value=null;editing.value=f;}
async function save(f){if(busy.value)return;pending.value=f;editing.value=null;busy.value=true;error.value='';try{const data=new FormData();data.append('image',f);emit('updated',(await api('/me/avatar','POST',data)).user);pending.value=null;closeMenu();emit('notice','تصویر پروفایل ذخیره شد.');}catch(e){error.value=e.message;emit('auth-error',e);await nextTick();openMenu();}finally{busy.value=false;}}
async function recrop(){if(busy.value)return;busy.value=true;error.value='';try{const r=await fetch(props.user.avatar_url,{credentials:'same-origin'});if(!r.ok)throw Error('دریافت تصویر فعلی ممکن نیست.');const f=new File([await r.blob()],'profile.jpg',{type:'image/jpeg'});closeMenu();editing.value=f;}catch(e){error.value=e.message;}finally{busy.value=false;}}
async function remove(){if(busy.value)return;busy.value=true;error.value='';try{emit('updated',(await api('/me/avatar','DELETE')).user);pending.value=null;closeMenu();emit('notice','تصویر حذف شد.');}catch(e){error.value=e.message;emit('auth-error',e);}finally{busy.value=false;}}
</script>
<template><div class="profile-avatar-control">
 <button type="button" class="avatar huge profile-avatar-trigger" aria-label="تغییر عکس پروفایل" :disabled="busy" @click="open"><img v-if="user.avatar_url" :src="user.avatar_url" alt=""/><span v-else>{{initials}}</span><span class="profile-camera" aria-hidden="true"><Camera :size="14"/></span></button>
 <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" hidden aria-label="انتخاب عکس پروفایل" @change="choose"/>
 <Teleport to="body"><dialog ref="menu" class="profile-avatar-menu" dir="rtl" aria-label="گزینه‌های عکس پروفایل"><header><b>عکس پروفایل</b><button type="button" class="icon-btn" aria-label="بستن" @click="closeMenu"><X :size="19"/></button></header><p v-if="error" class="error-box" role="alert">{{error}}</p><button v-if="pending" type="button" class="btn primary" :disabled="busy" @click="save(pending)">تلاش مجدد برای ذخیره</button><button type="button" class="btn subtle" :disabled="busy" @click="pick"><Camera :size="18"/> انتخاب عکس جدید</button><template v-if="user.avatar_url"><button type="button" class="btn subtle" :disabled="busy" @click="recrop"><Crop :size="18"/> برش دوباره عکس فعلی</button><button type="button" class="btn subtle" :disabled="busy" @click="remove"><Trash2 :size="18"/> حذف عکس پروفایل</button></template></dialog></Teleport>
 <ImageCrop v-if="editing" :file="editing" avatar :max-bytes="1048576" @save="save" @cancel="editing=null"/>
 </div></template>
<style scoped>
.profile-avatar-control{flex:none}.profile-avatar-trigger.avatar{position:relative;border-radius:50%;cursor:pointer;overflow:visible;padding:0;font-family:inherit;isolation:isolate}.profile-avatar-trigger img{border-radius:50%}.profile-camera{position:absolute;inset-inline-end:-3px;bottom:-3px;width:24px;height:24px;display:grid;place-items:center;border:1px solid #cfaa56;border-radius:50%;background:#25262d;color:#efd28b;box-shadow:0 2px 8px #0008}.profile-avatar-trigger:focus-visible{outline:2px solid #efd28b;outline-offset:4px}.profile-avatar-trigger:disabled{opacity:.65;cursor:wait}.profile-avatar-menu{position:fixed;inset:0;margin:auto;box-sizing:border-box;width:min(340px,calc(100% - 24px));max-height:calc(100dvh - 24px);overflow:auto;padding:14px;background:#1d1f27;color:#f3f1ec;border:1px solid #d4b15b66;border-radius:16px}.profile-avatar-menu[open]{display:grid;gap:9px}.profile-avatar-menu::backdrop{background:#08090bbb}.profile-avatar-menu header{display:flex;align-items:center;justify-content:space-between;color:#efd28b}.profile-avatar-menu .btn{min-height:44px;justify-content:flex-start}
</style>