<script setup>
import {onMounted,ref} from 'vue';
import {api} from '../api';
import StageWorkspace from './StageWorkspace.vue';
import AdminFinance from './AdminFinance.vue';
import AdminProduction from './AdminProduction.vue';

const props=defineProps({finance:Boolean});
const emit=defineEmits(['auth-error']);
const games=ref([]), selected=ref(null), section=ref('reports'), error=ref(''), loading=ref(true);
onMounted(async ()=>{
 try{
  const {projects}=await api(props.finance?'/finance/projects':'/production/projects');
  games.value=projects;
  const params=new URLSearchParams(location.hash.split('?')[1]||'');
  selected.value=projects.find(project=>String(project.id)===params.get('project'))||null;
  if(params.get('tool')==='options')section.value='options';
 }catch(e){error.value=e.message;emit('auth-error',e);}
 finally{loading.value=false;}
});
</script>
<template>
 <section v-if="!selected" class="panel">
  <h2>بازی‌ها</h2>
  <p v-if="loading" role="status">در حال دریافت بازی‌ها…</p>
  <p v-else-if="error" class="error-box" role="alert">{{error}}</p>
  <p v-else-if="!games.length">بازی‌ای در دسترس نیست.</p>
  <div v-else class="academy-tabs">
   <button v-for="game of games" :key="game.id" class="academy-tab" @click="selected=game">{{game.title}}</button>
  </div>
 </section>
 <template v-else>
  <section class="panel">
   <div class="panel-head"><h2>{{selected.title}}</h2><button class="btn subtle" @click="selected=null">بازگشت به بازی‌ها</button></div>
   <div v-if="!finance" class="academy-tabs">
    <button class="academy-tab" :class="{selected:section==='reports'}" @click="section='reports'">گزارش تولید و انتشار</button>
    <button class="academy-tab" :class="{selected:section==='options'}" @click="section='options'">مراحل و گزینه‌سازی</button>
   </div>
  </section>
  <AdminFinance v-if="finance" :key="selected.id" :project-id="selected.id" @auth-error="emit('auth-error',$event)"/>
  <AdminProduction v-else-if="section==='reports'" :key="selected.id" :project-id="selected.id" @auth-error="emit('auth-error',$event)"/>
  <StageWorkspace v-else :key="selected.id" production :project-scope="selected.id" @auth-error="emit('auth-error',$event)"/>
 </template>
</template>
