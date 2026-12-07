<script setup>
import {ref,onMounted,onBeforeUnmount,watch} from 'vue';
import {init,use} from 'echarts/core';
import {BarChart} from 'echarts/charts';
import {GridComponent,TooltipComponent} from 'echarts/components';
import {CanvasRenderer} from 'echarts/renderers';
import {roleNames,fa} from '../api';
use([BarChart,GridComponent,TooltipComponent,CanvasRenderer]);
const props=defineProps({roles:{type:Object,default:()=>({})}});
const el=ref(null);let chart,observer;
function draw(){if(!chart)return;const keys=['member','admin','production','finance'];
 chart.setOption({animationDuration:450,textStyle:{fontFamily:'Vazirmatn'},grid:{left:12,right:35,top:15,bottom:15,containLabel:true},
 tooltip:{trigger:'axis',backgroundColor:'#26282f',borderColor:'#393b45',textStyle:{color:'#fff',fontFamily:'Vazirmatn'},formatter:p=>p[0].name+' : '+fa(p[0].value)},
 xAxis:{type:'value',minInterval:1,axisLabel:{color:'#9da0ab',formatter:v=>fa(v)},splitLine:{lineStyle:{color:'#2b2d35'}}},
 yAxis:{type:'category',data:keys.map(k=>roleNames[k]),axisLabel:{color:'#c7c8ce'},axisLine:{show:false},axisTick:{show:false}},
 series:[{type:'bar',data:keys.map(k=>Number(props.roles[k]||0)),barMaxWidth:19,itemStyle:{color:'#f3cb42',borderRadius:[0,6,6,0]},label:{show:true,position:'right',color:'#f1f1f4',formatter:p=>fa(p.value)}}]});}
onMounted(()=>{chart=init(el.value);draw();observer=new ResizeObserver(()=>chart?.resize());observer.observe(el.value);});
watch(()=>props.roles,draw,{deep:true});
onBeforeUnmount(()=>{observer?.disconnect();chart?.dispose();});
</script>
<template><div ref="el" class="chart" role="img" aria-label="نمودار تعداد کاربران بر اساس نقش"></div></template>
