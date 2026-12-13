<script setup>
import {ref} from 'vue';
import {FlaskConical} from 'lucide-vue-next';
import {api} from '../api';

const props=defineProps({projectId:{type:Number,required:true},position:Number,disabled:Boolean});
const emit=defineEmits(['updated','auth-error']);
const busy=ref(false),message=ref(''),error=ref('');

async function testStep(){
 if(busy.value||props.disabled)return;
 busy.value=true;
 message.value='';
 error.value='';
 try{
  const result=await api('/admin/roadmap/'+props.projectId+'/test-step','POST',props.position?{position:props.position}:{});
  message.value=result.message;
  emit('updated');
 }catch(e){
  error.value=e.message;
  emit('auth-error',e);
 }finally{busy.value=false;}
}
</script>
<template>
 <section class="hint">
  <p>کارگاه آزمایشی · هر کلیک یک گام از اجرای بازی را با اعضای خودکار جلو می‌برد.</p>
  <button type="button" class="btn primary" :disabled="disabled||busy" @click="testStep"><FlaskConical :size="17"/> {{busy?'در حال اجرای تست…':'تست مرحله'}}</button>
  <p v-if="message" role="status">{{message}}</p>
  <p v-if="error" class="error-box" role="alert">{{error}}</p>
 </section>
</template>
