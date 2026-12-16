<script setup>
import {ref} from 'vue';
import {UserRound, X} from 'lucide-vue-next';
import {fa} from '../api';

defineProps({title:String,voters:{type:Array,default:()=>[]}});
const dialog=ref(null);
</script>

<template>
 <button type="button" class="icon-btn option-voters-button" :aria-label="'رأی‌دهندگان به '+title" @click="dialog.showModal()">
  <UserRound :size="16" aria-hidden="true"/><span>{{fa(voters.length)}}</span>
 </button>
 <dialog ref="dialog" class="option-voters-dialog" :aria-label="'رأی‌دهندگان به '+title" @click.self="dialog.close()">
  <div class="option-voters-content">
   <header><div><small>رأی‌دهندگان</small><h3>{{title}}</h3></div>
    <button type="button" class="icon-btn" aria-label="بستن" autofocus @click="dialog.close()"><X :size="18"/></button>
   </header>
   <ul v-if="voters.length"><li v-for="voter in voters" :key="voter.id">{{voter.name}}</li></ul>
   <p v-else>هنوز رأیی برای این گزینه ثبت نشده است.</p>
  </div>
 </dialog>
</template>

<style scoped>
.option-voters-button{width:auto;min-width:42px;padding-inline:7px;display:inline-flex;gap:4px;color:#f2d58e}
.option-voters-dialog{direction:rtl;width:min(calc(100% - 24px),390px);max-height:75dvh;margin:auto;padding:0;border:1px solid #d9ba694d;border-radius:16px;background:#20222c;color:#f7f4ec}
.option-voters-dialog::backdrop{background:#0b0d14b8}
.option-voters-content{padding:16px}
.option-voters-content header{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.option-voters-content h3{margin:4px 0;font-size:1rem}
.option-voters-content ul{list-style:none;padding:0;margin:12px 0 0}
.option-voters-content li{padding-block:8px;border-bottom:1px solid #ffffff1a}
</style>
