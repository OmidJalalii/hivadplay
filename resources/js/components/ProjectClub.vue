<script setup>
import {ref,onBeforeUnmount} from 'vue';
import {Award,ChevronDown} from 'lucide-vue-next';
import {api} from '../api';
import ClubBadges from './ClubBadges.vue';
const props=defineProps({project:{type:Object,required:true}});const emit=defineEmits(['auth-error']);
const open=ref(false),data=ref(null),error=ref('');let seq=0;
async function toggle(){open.value=!open.value;const id=++seq;if(!open.value)return;try{const r=await api('/projects/'+props.project.id+'/club');if(id===seq){data.value=r;error.value='';}}catch(e){if(id===seq){error.value=e.message;emit('auth-error',e);}}}
onBeforeUnmount(()=>seq++);
</script>
<template><section class="stage-chat"><button class="stage-chat-toggle" :aria-expanded="open" @click="toggle"><span class="stage-chat-symbol"><Award :size="22"/></span><span><b>ردپای من در این بازی</b><small>دستاوردهای شما در این بازی</small></span><ChevronDown :size="20" :class="{rotated:open}"/></button><div v-if="open" class="stage-chat-body"><p v-if="error" class="error-box">{{error}}</p><ClubBadges v-else-if="data" :badges="data.badges"/><p v-else class="hp-note">در حال دریافت...</p><p class="hp-note">نشان‌ها بر اساس مراحل تمام‌شده و رأی‌های شما هستند و سهم مالی یا حق رأی را تغییر نمی‌دهند.</p></div></section></template>
