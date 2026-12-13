<script setup>
import {computed,ref,useId} from 'vue';
import {CalendarDays,ChevronLeft,ChevronRight} from 'lucide-vue-next';

const props=defineProps({modelValue:String,label:{type:String,required:true},withTime:Boolean,disabled:Boolean});
const emit=defineEmits(['update:modelValue']);
const dialog=ref(null),year=ref(1405),month=ref(1),selected=ref(''),time=ref('00:00');
const titleId=useId();
const months=['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
const weekdays=['ش','ی','د','س','چ','پ','ج'];
const persian=new Intl.DateTimeFormat('fa-IR-u-ca-persian-nu-latn',{timeZone:'UTC',year:'numeric',month:'numeric',day:'numeric'});
const digits=new Intl.NumberFormat('fa-IR',{useGrouping:false});
const today=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Tehran',year:'numeric',month:'2-digit',day:'2-digit'});
const dayMs=86400000;
const iso=timestamp=>new Date(timestamp).toISOString().slice(0,10);
function parts(timestamp){
 const fields=persian.formatToParts(timestamp);
 return ['year','month','day'].map(type=>Number(fields.find(part=>part.type===type)?.value));
}
function newYear(value){
 for(let day=18;day<=23;day++){
  const date=Date.UTC(value+621,2,day);
  const [y,m,d]=parts(date);
  if(y===value&&m===1&&d===1)return date;
 }
 return NaN;
}
const first=computed(()=>newYear(year.value)+dayMs*(month.value<=7?(month.value-1)*31:186+(month.value-7)*30));
const cells=computed(()=>{
 const start=first.value;
 if(!Number.isFinite(start))return [];
 const offset=(new Date(start).getUTCDay()+1)%7;
 const count=month.value<=6?31:month.value<12?30:Math.round((newYear(year.value+1)-start)/dayMs);
 return [...Array(offset).fill(null),...Array.from({length:count},(_,i)=>iso(start+i*dayMs))];
});
const display=computed(()=>{
 if(!props.modelValue)return 'انتخاب تاریخ';
 const [date,clock]=props.modelValue.split('T');
 const [y,m,d]=parts(Date.parse(date+'T00:00:00Z'));
 return digits.format(d)+' '+months[m-1]+' '+digits.format(y)+(props.withTime&&clock?'، '+clock.replace(/\d/g,n=>digits.format(n)):'');
});
function open(){
 selected.value=props.modelValue?.slice(0,10)||today.format(new Date());
 time.value=props.modelValue?.slice(11)||'00:00';
 [year.value,month.value]=parts(Date.parse(selected.value+'T00:00:00Z'));
 dialog.value.showModal();
}
function move(delta){
 const index=year.value*12+month.value-1+delta;
 year.value=Math.floor(index/12);month.value=index%12+1;
}
function apply(){
 emit('update:modelValue',selected.value+(props.withTime?'T'+time.value:''));
 dialog.value.close();
}
</script>

<template>
 <div class="persian-date-field">
  <span>{{label}}</span>
  <button type="button" class="btn subtle date-trigger" :aria-label="label+'، '+display" :disabled="disabled" @click="open"><CalendarDays :size="17"/>{{display}}</button>
  <Teleport to="body">
   <dialog ref="dialog" class="panel persian-date-dialog" dir="rtl" :aria-labelledby="titleId">
    <form class="form-stack" @submit.prevent="apply">
     <h3 :id="titleId">{{label}}</h3>
     <div class="date-navigation">
      <button type="button" class="icon-btn" aria-label="ماه قبل" :disabled="year<=1200&&month===1" @click="move(-1)"><ChevronRight :size="19"/></button>
      <select v-model.number="month" aria-label="ماه شمسی"><option v-for="(name,index) in months" :key="name" :value="index+1">{{name}}</option></select>
      <input v-model.number.lazy="year" aria-label="سال شمسی" type="number" min="1200" max="1600" required>
      <button type="button" class="icon-btn" aria-label="ماه بعد" :disabled="year>=1600&&month===12" @click="move(1)"><ChevronLeft :size="19"/></button>
     </div>
     <div class="date-grid">
      <span v-for="day in weekdays" :key="day">{{day}}</span>
      <template v-for="(date,index) in cells" :key="index">
       <button v-if="date" type="button" class="btn subtle" :class="{primary:selected===date}" :aria-pressed="selected===date" @click="selected=date">{{digits.format(parts(Date.parse(date+'T00:00:00Z'))[2])}}</button>
       <span v-else></span>
      </template>
     </div>
     <label v-if="withTime">ساعت تهران<input v-model="time" type="time" step="1" required dir="ltr"></label>
     <div class="modal-actions"><button type="button" class="btn subtle" @click="dialog.close()">انصراف</button><button class="btn primary" :disabled="!selected">انتخاب</button></div>
    </form>
   </dialog>
  </Teleport>
 </div>
</template>

<style scoped>
.persian-date-field{display:grid;gap:6px}
.date-trigger{justify-content:flex-start}
.persian-date-dialog{width:min(410px,calc(100vw - 24px));max-height:85dvh;margin:auto;overflow:auto;background:#20232d;color:#f5f1e7}
.persian-date-dialog::backdrop{background:#090a10b8}
.date-navigation{display:grid;grid-template-columns:auto minmax(0,1fr) minmax(0,6rem) auto;gap:6px;align-items:center}
.date-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;text-align:center}
.date-grid button{min-width:0;padding:5px 0}
</style>
