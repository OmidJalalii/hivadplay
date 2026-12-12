<script setup>
import {computed,ref,watch,onBeforeUnmount} from 'vue';
import {Check,LockKeyhole,Flag,Trophy,ChevronDown} from 'lucide-vue-next';
import {fa} from '../api';
import {journeyLevels} from '../memberJourney';
const props=defineProps({project:{type:Object,required:true},stage:Object,hidden:Boolean});
const simple=computed(()=>props.project.roadmap?.some(s=>s.rules?.flow_mode==='compact')||props.stage?.rules?.flow_mode==='compact');
const levels=computed(()=>journeyLevels(props.project,props.stage).filter(s=>!simple.value||s.position>=3));
const build=computed(()=>levels.value.filter(s=>s.position>=3));
const done=computed(()=>build.value.filter(s=>s.state==='completed').length);
const focus=computed(()=>levels.value.find(s=>s.state==='current')||levels.value.find(s=>s.state==='next'));
const history=computed(()=>build.value.filter(s=>s.done&&(s.result?.report||s.result?.winner)));
const expanded=ref(true),manual=ref(false);
let collapseTimer=null;
const autoCollapse=computed(()=>Number(props.stage?.position)>=3&&!props.project.journey?.paused&&!['preparation','awaiting_delivery','blocked'].includes(props.stage?.status));
function cancelCollapse(){if(collapseTimer!==null)clearTimeout(collapseTimer);collapseTimer=null;}
function scheduleCollapse(){
 cancelCollapse();
 if(manual.value)return;
 expanded.value=!window.matchMedia('(max-width: 760px)').matches;
 if(autoCollapse.value&&!props.hidden)collapseTimer=setTimeout(()=>{collapseTimer=null;if(!manual.value&&autoCollapse.value&&!props.hidden)expanded.value=false;},5000);
}
function toggle(){cancelCollapse();manual.value=true;expanded.value=!expanded.value;}
watch([()=>props.project.id,()=>props.stage?.id],()=>{manual.value=false;scheduleCollapse();},{immediate:true});
watch(autoCollapse,()=>{if(!manual.value)scheduleCollapse();});
watch(()=>props.hidden,hidden=>{if(hidden)cancelCollapse();else if(!manual.value&&expanded.value&&autoCollapse.value)scheduleCollapse();});
onBeforeUnmount(cancelCollapse);
</script>
<template>
<section class="panel hp-path journey-roadmap" aria-label="مسیر عضویت و ساخت بازی">
 <div class="hp-subnav jr-heading"><div><h3>مسیر شما در این بازی</h3><small>{{fa(done)}} از {{fa(build.length)}} مرحله ساخت انجام شده</small></div><button type="button" class="jr-toggle" :aria-expanded="expanded" aria-controls="game-roadmap-levels" @click="toggle">{{expanded?'جمع کردن مراحل':'نمایش همه مراحل'}} <ChevronDown :size="17" :class="{rotated:expanded}"/></button></div>
 <div id="game-roadmap-levels" class="jr-expand" :data-expanded="expanded" :aria-hidden="!expanded" :inert="!expanded"><div class="jr-expand-inner">
 <ol class="jr-levels" :class="{'jr-long':levels.length>8}" :style="{'--jr-count':levels.length}">
  <li v-for="s in levels" :key="s.position" :data-position="s.position" :data-state="s.state" :aria-current="s.state==='current'?'step':undefined">
   <div class="jr-node"><span class="jr-num">{{fa(simple?s.position-2:s.position)}}</span><span class="jr-status-icon"><Check v-if="s.state==='completed'" :size="13"/><Flag v-else-if="s.state==='current'||s.state==='next'" :size="13"/><LockKeyhole v-else :size="12"/></span></div>
   <div class="jr-label"><b>{{s.title}}</b><small>{{s.stateLabel}}</small><small v-if="s.position<3" class="jr-membership-desc">{{s.description}}</small></div>
  </li>
 </ol>
 </div></div>
 <div v-if="focus" class="jr-focus" :data-state="focus.state"><Flag :size="22"/><div><small>{{focus.state==='current'?'شما اینجا هستید':'گام بعدی، هنوز باز نشده است'}} · {{simple?'مرحله':'سطح'}} {{fa(simple?focus.position-2:focus.position)}}</small><h4>{{focus.title}}</h4><p v-if="expanded&&focus.description">{{focus.description}}</p><p v-else-if="expanded&&focus.state==='next'">پس از آماده شدن شرایط، مرحله باز می‌شود.</p></div></div>
 <div v-else-if="build.length&&done===build.length" class="jr-focus"><Trophy :size="22"/><div><b>همه مراحل ساخت ثبت‌شده تمام شده‌اند.</b></div></div>
 <div class="jr-progress"><span>پیشرفت مسیر ساخت</span><b>{{fa(Math.round(100*done/Math.max(1,build.length)))}}٪</b></div>
 <div class="hp-progress" role="progressbar" aria-label="پیشرفت مراحل ساخت" :aria-valuemin="0" :aria-valuemax="100" :aria-valuenow="Math.round(100*done/Math.max(1,build.length))"><i :style="{width:100*done/Math.max(1,build.length)+'%'}"></i></div>
 <details v-if="history.length" v-show="expanded" class="jr-history"><summary>نتیجه مراحل قبلی</summary><article v-for="s in history" :key="s.position"><b>سطح {{fa(s.position)}} · {{s.title}}</b><p v-if="s.result?.winner">گزینه انتخاب‌شده: {{s.options?.find(o=>o.id===s.result.winner)?.title||'نتیجه ثبت شده'}}</p><div v-if="s.result?.questions" v-for="q in Object.values(s.result.questions)" :key="q.question_id"><b>{{q.title}}</b><p>{{q.winner_ids.map(id=>s.options?.find(o=>o.id===id)?.title||'نتیجه ثبت شد').join('، ')}}</p></div><p v-if="s.result?.report">{{s.result.report}}</p></article></details>
</section>
</template>
