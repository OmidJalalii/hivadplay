<script setup>
import {computed,ref,onMounted,onBeforeUnmount,watch,nextTick} from 'vue';
import {init,use} from 'echarts/core';
import {LineChart,BarChart} from 'echarts/charts';
import {GridComponent,TooltipComponent,LegendComponent} from 'echarts/components';
import {CanvasRenderer} from 'echarts/renderers';
import TableSortButton from './TableSortButton.vue';
import {fa} from '../api';
use([LineChart,BarChart,GridComponent,TooltipComponent,LegendComponent,CanvasRenderer]);
const props=defineProps({rows:{type:Array,default:()=>[]},metric:{type:String,default:'downloads'},financial:Boolean});
const el=ref(null);let chart,observer,motion;
const colors={downloads:'#ffce48',installs:'#43e3dd',sales:'#bca0ff',revenue:'#ffce48',expense:'#ff8874',net:'#63e9ad'};
const labels={downloads:'دانلود',installs:'نصب',sales:'فروش',revenue:'درآمد',expense:'هزینه',net:'نتیجه عملیاتی'};
const keys=computed(()=>props.financial?['revenue','expense','net']:props.metric==='compare'?['downloads','installs']:[props.metric]);
const num=v=>v==null||v===''||!Number.isFinite(Number(v))?null:Number(v);
const value=(r,k)=>k==='net'?(num(r.revenue)===null||num(r.expense)===null?null:num(r.revenue)-num(r.expense)):num(r[k]);
const tableSort=ref('week'),tableDirection=ref('ascending');
const tableColumns=computed(()=>['week',...keys.value]);
const activeSort=computed(()=>tableColumns.value.includes(tableSort.value)?tableSort.value:'week');
const activeDirection=computed(()=>activeSort.value===tableSort.value?tableDirection.value:'ascending');
const sortedRows=computed(()=>{
 const key=activeSort.value;
 const direction=activeDirection.value==='ascending'?1:-1;
 return [...props.rows].sort((a,b)=>{
  if(key==='week')return direction*a.week.localeCompare(b.week);
  const left=value(a,key),right=value(b,key);
  if(left===null)return right===null?0:1;
  if(right===null)return -1;
  return direction*(left-right);
 });
});
function sortTable(column){
 tableDirection.value=activeSort.value===column&&activeDirection.value==='ascending'?'descending':'ascending';
 tableSort.value=column;
}
const hasData=computed(()=>props.rows.some(r=>keys.value.some(k=>value(r,k)!==null)));
const fullDate=s=>{try{return new Intl.DateTimeFormat('fa-IR-u-ca-persian',{month:'long',day:'numeric',year:'numeric',timeZone:'UTC'}).format(new Date(s+'T00:00:00Z'));}catch{return s;}};
const shortDate=s=>{try{return new Intl.DateTimeFormat('fa-IR-u-ca-persian',{month:'numeric',day:'numeric',timeZone:'UTC'}).format(new Date(s+'T00:00:00Z'));}catch{return s;}};
const compact=n=>{const a=Math.abs(n);return a>=1e9?fa(Math.round(n/1e8)/10)+' میلیارد':a>=1e6?fa(Math.round(n/1e5)/10)+' م':a>=1e3?fa(Math.round(n/100)/10)+' ه':fa(n);};
const format=n=>n===null?'—':fa(n)+(props.financial?' تومان':'');
const selected=ref(null);
const activeRow=computed(()=>props.rows.find(r=>r.week===selected.value)||props.rows.at(-1)||null);
// Missing report weeks break lines instead of implying continuous data.
const points=computed(()=>{const out=[];let prev;for(const r of props.rows){const t=Date.parse(r.week+'T00:00:00Z');if(prev!=null&&t-prev>7*86400000)out.push({week:'gap-'+r.week,gap:true});out.push(r);prev=t;}return out;});
function draw(){
 if(!el.value||!el.value.clientWidth||!el.value.clientHeight||!hasData.value){if(chart&&!hasData.value){chart.dispose();chart=null;}return;}
 if(!chart)chart=init(el.value,null,{renderer:'canvas'});
 chart.resize();
 const data=points.value,ks=keys.value;
 chart.setOption({animation:!motion?.matches,animationDuration:650,animationDurationUpdate:350,textStyle:{fontFamily:'Vazirmatn',color:'#c3c4cc'},color:ks.map(k=>colors[k]),grid:{top:20,left:12,right:12,bottom:8,containLabel:true},
 tooltip:{trigger:'axis',confine:true,renderMode:'richText',backgroundColor:'#272930',borderColor:'#57503d',textStyle:{color:'#f4f1e9',fontFamily:'Vazirmatn',fontSize:12},axisPointer:{type:'line',lineStyle:{color:'#c6a75e',type:'dashed'}},formatter:items=>{const r=data[items[0]?.dataIndex];if(!r||r.gap)return 'هفته بدون گزارش';return [fullDate(r.week),...ks.map(k=>labels[k]+' : '+format(value(r,k)))].join('\n');}},
 xAxis:{type:'category',boundaryGap:props.financial,data:data.map(r=>r.week),axisLine:{lineStyle:{color:'#464750'}},axisTick:{show:false},axisLabel:{color:'#aeb1bc',fontSize:10,hideOverlap:true,formatter:s=>s.startsWith('gap-')?'…':shortDate(s)}},
 yAxis:{type:'value',minInterval:1,scale:false,splitNumber:4,axisLabel:{color:'#aeb1bc',fontSize:10,formatter:compact},splitLine:{lineStyle:{color:'#34353e',type:'dashed'}}},
 series:ks.map(k=>{const line=!props.financial||k==='net';const base={name:labels[k],type:line?'line':'bar',data:data.map(r=>r.gap?null:value(r,k)),itemStyle:{color:colors[k]},emphasis:{focus:'series'}};return line?{...base,connectNulls:false,showSymbol:data.length<=12,symbol:'circle',symbolSize:8,lineStyle:{width:3,color:colors[k],shadowBlur:9,shadowColor:colors[k]+'60'},...(ks.length===1?{areaStyle:{color:{type:'linear',x:0,y:0,x2:0,y2:1,colorStops:[{offset:0,color:colors[k]+'55'},{offset:1,color:colors[k]+'00'}]}}}:{})}:{...base,barMaxWidth:30,itemStyle:{color:{type:'linear',x:0,y:0,x2:0,y2:1,colorStops:[{offset:0,color:colors[k]},{offset:1,color:colors[k]+'99'}]},borderRadius:[6,6,0,0]}};})
 },{notMerge:true});
 chart.off('updateAxisPointer');chart.on('updateAxisPointer',e=>{const i=e.axesInfo?.[0]?.value;if(Number.isInteger(i)&&data[i]&&!data[i].gap)selected.value=data[i].week;});
}
function selectWeek(e){selected.value=e.target.value;const i=points.value.findIndex(r=>r.week===selected.value);if(i>=0)chart?.dispatchAction({type:'showTip',seriesIndex:0,dataIndex:i});}
onMounted(()=>{motion=window.matchMedia('(prefers-reduced-motion: reduce)');motion.addEventListener('change',draw);observer=new ResizeObserver(draw);observer.observe(el.value);draw();});
watch([()=>props.rows,()=>props.metric,()=>props.financial],async()=>{if(!props.rows.some(r=>r.week===selected.value))selected.value=null;await nextTick();draw();});
onBeforeUnmount(()=>{motion?.removeEventListener('change',draw);observer?.disconnect();chart?.dispose();});
</script>
<template><div class="release-trend">
 <div v-if="rows.length" class="trend-legend"><span v-for="k in keys" :key="k"><i :style="{background:colors[k]}"></i>{{labels[k]}}</span><small>{{financial?'تومان':'تعداد'}}</small></div>
 <div v-show="hasData" ref="el" class="trend-canvas" role="img" :aria-label="financial?'نمودار مقایسه درآمد و هزینه هفتگی':'نمودار روند عملکرد بازی'"></div>
 <p v-if="!hasData" class="trend-empty">{{rows.length?'برای این شاخص هنوز داده ثبت نشده است.':'هنوز گزارش عملکرد منتشر نشده است.'}}</p>
 <div v-if="activeRow" class="trend-inspect"><label>جزئیات هفته<select :aria-label="financial?'هفته گزارش مالی':'هفته گزارش عملکرد'" :value="activeRow.week" @change="selectWeek"><option v-for="r in rows" :key="r.week" :value="r.week">{{fullDate(r.week)}}</option></select></label><div class="trend-values"><div v-for="k in keys" :key="k"><small>{{labels[k]}}</small><b :style="{color:colors[k]}">{{format(value(activeRow,k))}}</b></div></div></div>
 <details v-if="rows.length" class="trend-table"><summary>جدول اعداد و جزئیات</summary><div class="trend-table-scroll"><table><thead><tr><th v-for="column in tableColumns" :key="column" scope="col" :aria-sort="activeSort===column?activeDirection:undefined">
  <TableSortButton :label="column==='week'?'هفته':labels[column]" :direction="activeSort===column?activeDirection:undefined" @click="sortTable(column)"/>
 </th></tr></thead><tbody><tr v-for="r in sortedRows" :key="r.week"><th scope="row">{{shortDate(r.week)}}</th><td v-for="k in keys" :key="k">{{format(value(r,k))}}</td></tr></tbody></table></div></details>
 </div></template>
