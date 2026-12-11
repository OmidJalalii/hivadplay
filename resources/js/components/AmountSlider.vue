<script setup>
import {computed,watch,ref} from 'vue';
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
function select(i){const n=valueAt(Math.max(0,Math.min(count.value,Math.round(Number(i)))));if(n!==props.modelValue){emit('update:modelValue',n);emit('change',n);}}
const dragging=ref(null);
function pointerValue(e){const r=e.currentTarget.getBoundingClientRect(),pad=13;const ratio=(e.clientX-r.left-pad)/Math.max(1,r.width-2*pad);select(Math.round(Math.max(0,Math.min(1,ratio))*count.value));}
function startDrag(e){if(props.disabled||count.value===0||props.max<props.min||!e.isPrimary||e.button!==0)return;e.preventDefault();e.currentTarget.focus({preventScroll:true});dragging.value=e.pointerId;e.currentTarget.setPointerCapture(e.pointerId);pointerValue(e);}
function moveDrag(e){if(dragging.value===e.pointerId)pointerValue(e);}
function endDrag(e){if(dragging.value!==e.pointerId)return;if(e.type==='pointerup')pointerValue(e);dragging.value=null;if(e.currentTarget.hasPointerCapture(e.pointerId))e.currentTarget.releasePointerCapture(e.pointerId);}
watch([low,high,stride,()=>props.modelValue],()=>{if(current.value!==props.modelValue)select(index.value);},{immediate:true});
</script>
<template>
 <div class="amount-slider">
  <div class="amount-slider-head"><span>{{label}}</span><strong dir="rtl">{{fa(current)}} <small>تومان</small></strong></div>
  <input type="range" dir="ltr" min="0" :max="count||1" step="1" :value="index" :disabled="disabled||count===0||max<min" :aria-label="label" :aria-valuetext="fa(current)+' تومان'" :style="{'--amount-fill':(count?100*index/count:100)+'%'}" @input="select($event.target.value)" @pointerdown="startDrag" @pointermove="moveDrag" @pointerup="endDrag" @pointercancel="endDrag" @lostpointercapture="endDrag">
  <div class="amount-slider-ends" dir="ltr"><span dir="rtl">{{fa(low)}} تومان</span><span dir="rtl">{{fa(high)}} تومان</span></div>
 </div>
</template>
