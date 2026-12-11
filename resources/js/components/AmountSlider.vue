<script setup>
import {computed,watch} from 'vue';
import {fa} from '../api';
const props=defineProps({modelValue:Number,min:{type:Number,required:true},max:{type:Number,required:true},step:{type:Number,default:100000},label:{type:String,default:'مبلغ'},disabled:Boolean});
const emit=defineEmits(['update:modelValue','change']);
const low=computed(()=>Math.max(0,Math.ceil(props.min)));
const high=computed(()=>Math.max(low.value,Math.floor(props.max)));
const stride=computed(()=>Math.max(1,Math.floor(props.step)));
const count=computed(()=>Math.ceil((high.value-low.value)/stride.value));
const valueAt=i=>Math.min(high.value,low.value+i*stride.value);
const index=computed(()=>Math.max(0,Math.min(count.value,props.modelValue===high.value?count.value:Math.round(((props.modelValue??low.value)-low.value)/stride.value))));
const current=computed(()=>valueAt(index.value));
function select(i){const n=valueAt(Number(i));if(n!==props.modelValue){emit('update:modelValue',n);emit('change',n);}}
watch([low,high,stride,()=>props.modelValue],()=>{if(current.value!==props.modelValue)select(index.value);},{immediate:true});
</script>
<template>
 <div class="amount-slider">
  <div class="amount-slider-head"><span>{{label}}</span><strong dir="rtl">{{fa(current)}} <small>تومان</small></strong></div>
  <input type="range" dir="ltr" min="0" :max="count||1" step="1" :value="index" :disabled="disabled||count===0||max<min" :aria-label="label" :aria-valuetext="fa(current)+' تومان'" :style="{'--amount-fill':(count?100*index/count:100)+'%'}" @input="select($event.target.value)">
  <div class="amount-slider-ends" dir="ltr"><span dir="rtl">{{fa(low)}} تومان</span><span dir="rtl">{{fa(high)}} تومان</span></div>
 </div>
</template>
