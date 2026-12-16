<script setup>
import {ref} from 'vue';
import {UserRound, X} from 'lucide-vue-next';
import {fa} from '../api';

defineProps({title:String,percent:{type:Number,required:true},showVoters:Boolean,voters:{type:Array,default:()=>[]}});
const dialog=ref(null);
</script>

<template>
 <div class="option-support">
  <div class="option-support-heading">
   <span>{{fa(percent)}}٪ حمایت</span>
   <button v-if="showVoters" type="button" class="icon-btn option-voters-button" :aria-label="'رأی‌دهندگان به '+title" @click="dialog.showModal()">
  <UserRound :size="16" aria-hidden="true"/><span>{{fa(voters.length)}}</span>
   </button>
  </div>
  <div class="option-support-track" role="meter" :aria-label="'درصد حمایت از '+title" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="percent">
   <span :style="{inlineSize:percent+'%'}"></span>
  </div>
 </div>
 <dialog v-if="showVoters" ref="dialog" class="option-voters-dialog" :aria-label="'رأی‌دهندگان به '+title" @click.self="dialog.close()">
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
.option-support{display:grid;gap:4px;min-inline-size:0;margin-block:4px}
.option-support-heading{display:flex;align-items:center;gap:6px;color:#f2d58e;font-size:.8rem}
.option-voters-button{width:auto;min-width:36px;min-height:30px;padding-inline:6px;display:inline-flex;gap:4px;color:inherit}
.option-support-track{block-size:5px;border-radius:999px;background:#ffffff17;overflow:hidden}
.option-support-track span{display:block;block-size:100%;border-radius:inherit;background:linear-gradient(to left,#ffe29b,#c99842);transition:inline-size .3s}
@media(prefers-reduced-motion:reduce){.option-support-track span{transition:none}}
.option-voters-dialog{direction:rtl;width:min(calc(100% - 24px),390px);max-height:75dvh;margin:auto;padding:0;border:1px solid #d9ba694d;border-radius:16px;background:#20222c;color:#f7f4ec}
.option-voters-dialog::backdrop{background:#0b0d14b8}
.option-voters-content{padding:16px}
.option-voters-content header{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.option-voters-content h3{margin:4px 0;font-size:1rem}
.option-voters-content ul{list-style:none;padding:0;margin:12px 0 0}
.option-voters-content li{padding-block:8px;border-bottom:1px solid #ffffff1a}
</style>
