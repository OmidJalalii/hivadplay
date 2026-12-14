<script setup>
import {ref} from 'vue';
import {fa} from '../api';
import ChatDialog from './ChatDialog.vue';

defineProps({name:{type:String,required:true},avatarUrl:String,label:String,influence:Number,wins:Number});
const emit=defineEmits(['close']);
const failed=ref(false);
</script>

<template>
 <ChatDialog title="پروفایل کاربر" @close="emit('close')">
  <div class="profile-heading">
   <span class="profile-photo" aria-hidden="true">
    <img v-if="avatarUrl&&!failed" :src="avatarUrl" alt="" @error="failed=true">
    <template v-else>{{name.slice(0,1)}}</template>
   </span>
   <div><strong>{{name}}</strong><small v-if="label">{{label}}</small></div>
  </div>
  <dl v-if="influence!=null||wins!=null" class="profile-stats">
   <div v-if="influence!=null"><dt>اثرگذاری در این شورا</dt><dd>{{fa(influence)}}٪</dd></div>
   <div v-if="wins!=null"><dt>انتخاب‌های برنده</dt><dd>{{fa(wins)}}</dd></div>
  </dl>
 </ChatDialog>
</template>

<style scoped>
.profile-heading{display:flex;align-items:center;gap:14px}
.profile-heading strong{color:#f5dfad;font-size:1.05rem}
.profile-heading small{display:block;color:#bebac6}
.profile-photo{display:grid;place-items:center;flex:0 0 62px;width:62px;height:62px;overflow:hidden;border-radius:50%;border:1px solid #d4b15b70;background:#322d21;color:#efd28b;font-size:1.4rem}
.profile-photo img{width:100%;height:100%;object-fit:cover}
.profile-stats{display:flex;gap:8px;flex-wrap:wrap;margin:0}
.profile-stats div{min-width:112px;padding:8px 12px;border:1px solid #ffffff16;border-radius:10px;background:#ffffff05}
.profile-stats dt{font-size:.8rem;color:#bebac6}
.profile-stats dd{margin:4px 0 0;color:#efd28b;font-weight:700}
</style>
