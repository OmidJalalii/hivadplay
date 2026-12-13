<script setup>
import {ref,watch} from 'vue';

const props=defineProps({modelValue:[Number,String],min:{type:Number,default:0},max:Number,required:Boolean});
const emit=defineEmits(['update:modelValue']);
const field=ref(null);
const format=new Intl.NumberFormat('en-US',{maximumFractionDigits:0});
const digits=value=>value.replace(/[۰-۹]/g,d=>String(d.charCodeAt(0)-1776))
 .replace(/[٠-٩]/g,d=>String(d.charCodeAt(0)-1632));
function validate(input,value){
 let message='';
 if(value!==null){
  if(!Number.isSafeInteger(value))message='مبلغ را به‌صورت عدد صحیح وارد کنید.';
  else if(value<props.min)message='حداقل مبلغ '+format.format(props.min)+' تومان است.';
  else if(props.max!=null&&value>props.max)message='حداکثر مبلغ '+format.format(props.max)+' تومان است.';
 }
 input.setCustomValidity(message);
}
watch([field,()=>props.modelValue,()=>props.min,()=>props.max],([input,value])=>{
 if(!input)return;
 if(value!=null&&value!==''&&Number.isSafeInteger(Number(value))){
  const formatted=format.format(Number(value));
  if(input.value!==formatted)input.value=formatted;
  validate(input,Number(value));
 }else{
  if(input.value!=='')input.value='';
  validate(input,null);
 }
},{flush:'post'});
function update(event){
 const input=event.target;
 const raw=digits(input.value);
 const normalized=raw.replace(/[,٬\s]/g,'');
 const value=normalized===''?null:Number(normalized);
 if(!/^\d*$/.test(normalized)||value!==null&&!Number.isSafeInteger(value)){
  validate(input,NaN);
  return;
 }
 const countBeforeCaret=raw.slice(0,input.selectionStart).replace(/\D/g,'').length;
 input.value=value===null?'':format.format(value);
 let cursor=0;
 let count=0;
 while(cursor<input.value.length&&count<countBeforeCaret){
  if(input.value[cursor]!==',')count++;
  cursor++;
 }
 input.setSelectionRange(cursor,cursor);
 validate(input,value);
 emit('update:modelValue',value);
}
function skipSeparator(event){
 const input=event.target;
 const cursor=input.selectionStart;
 if(cursor!==input.selectionEnd)return;
 if(event.inputType==='deleteContentBackward'&&input.value[cursor-1]===',')input.setSelectionRange(cursor-1,cursor-1);
 if(event.inputType==='deleteContentForward'&&input.value[cursor]===',')input.setSelectionRange(cursor+1,cursor+1);
}
</script>

<template>
 <input ref="field" type="text" inputmode="numeric" dir="ltr" :required="required" @beforeinput="skipSeparator" @input="update">
</template>
