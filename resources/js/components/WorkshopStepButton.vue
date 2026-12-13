<script setup>
import {ref} from 'vue';
import {FlaskConical} from 'lucide-vue-next';
import {api} from '../api';

const props=defineProps({projectId:{type:Number,required:true},seasonId:Number,position:Number,disabled:Boolean});
const emit=defineEmits(['updated','auth-error']);
const busy=ref(false),message=ref(''),error=ref(''),issues=ref([]);

async function testStep(){
 if(busy.value||props.disabled)return;
 busy.value=true;
 message.value='';
 error.value='';
 issues.value=[];
 try{
  const result=await api('/admin/roadmap/'+props.projectId+'/test-step','POST',props.position?{position:props.position}:{});
  message.value=result.message;
  emit('updated');
 }catch(e){
  const gameUrl='#/admin-game?project='+props.projectId+'&tool=';
  const links={
   workshop_levels:{url:gameUrl+'stages',label:'مدیریت سطح‌ها'},
   workshop_game:{url:gameUrl+'details',label:'ویرایش شناسنامهٔ بازی'},
   workshop_season:{url:'#/admin-market'+(props.seasonId?'?season='+props.seasonId:''),label:'ویرایش فصل'},
  };
  issues.value=Object.entries(e.details||{}).filter(([key])=>links[key]).map(([key,messages])=>({
   ...links[key],message:messages[0],
  }));
  if(!issues.value.length)error.value=e.message;
  emit('auth-error',e);
 }finally{busy.value=false;}
}
</script>
<template>
 <section class="hint">
  <p>کارگاه آزمایشی · هر کلیک یک گام از اجرای بازی را با اعضای خودکار جلو می‌برد.</p>
  <button type="button" class="btn primary" :disabled="disabled||busy" @click="testStep"><FlaskConical :size="17"/> {{busy?'در حال اجرای تست…':'تست مرحله'}}</button>
  <p v-if="message" role="status">{{message}}</p>
  <ul v-if="issues.length" class="error-box" role="alert">
   <li v-for="issue in issues" :key="issue.url">{{issue.message}} <a class="text-btn" :href="issue.url">{{issue.label}}</a></li>
  </ul>
  <p v-if="error" class="error-box" role="alert">{{error}}</p>
 </section>
</template>
