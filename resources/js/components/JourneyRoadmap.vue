<script setup>
import {computed} from 'vue';
import {Check,LockKeyhole,Flag,Trophy} from 'lucide-vue-next';
import {fa} from '../api';
import {journeyLevels} from '../memberJourney';
const props=defineProps({project:{type:Object,required:true},stage:Object});
const levels=computed(()=>journeyLevels(props.project,props.stage));
const build=computed(()=>levels.value.filter(s=>s.position>=3));
const done=computed(()=>build.value.filter(s=>s.state==='completed').length);
const focus=computed(()=>levels.value.find(s=>s.state==='current')||levels.value.find(s=>s.state==='next'));
const history=computed(()=>build.value.filter(s=>s.done&&(s.result?.report||s.result?.winner)));
</script>
<template>
<section class="panel hp-path journey-roadmap" aria-label="مسیر عضویت و ساخت بازی">
 <div class="hp-subnav"><h3>مسیر شما در این بازی</h3><small>{{fa(done)}} از {{fa(build.length)}} مرحله ساخت انجام شده</small></div>
 <ol class="jr-levels" :class="{'jr-long':levels.length>8}" :style="{'--jr-count':levels.length}">
  <li v-for="s in levels" :key="s.position" :data-position="s.position" :data-state="s.state" :aria-current="s.state==='current'?'step':undefined">
   <div class="jr-node"><span class="jr-num">{{fa(s.position)}}</span><span class="jr-status-icon"><Check v-if="s.state==='completed'" :size="13"/><Flag v-else-if="s.state==='current'||s.state==='next'" :size="13"/><LockKeyhole v-else :size="12"/></span></div>
   <div class="jr-label"><b>{{s.title}}</b><small>{{s.stateLabel}}</small><small v-if="s.position<3" class="jr-membership-desc">{{s.description}}</small></div>
  </li>
 </ol>
 <div v-if="focus" class="jr-focus" :data-state="focus.state"><Flag :size="22"/><div><small>{{focus.state==='current'?'شما اینجا هستید':'گام بعدی، هنوز باز نشده است'}} · سطح {{fa(focus.position)}}</small><h4>{{focus.title}}</h4><p v-if="focus.description">{{focus.description}}</p><p v-else-if="focus.state==='next'">بعد از آماده شدن شرایط، مدیر این مرحله را باز می‌کند.</p></div></div>
 <div v-else-if="build.length&&done===build.length" class="jr-focus"><Trophy :size="22"/><div><b>همه مراحل ساخت ثبت‌شده تمام شده‌اند.</b></div></div>
 <div class="jr-progress"><span>پیشرفت ساخت (از سطح ۳)</span><b>{{fa(Math.round(100*done/Math.max(1,build.length)))}}٪</b></div>
 <div class="hp-progress" role="progressbar" aria-label="پیشرفت مراحل ساخت" :aria-valuemin="0" :aria-valuemax="100" :aria-valuenow="Math.round(100*done/Math.max(1,build.length))"><i :style="{width:100*done/Math.max(1,build.length)+'%'}"></i></div>
 <details v-if="history.length" class="jr-history"><summary>نتیجه مراحل قبلی</summary><article v-for="s in history" :key="s.position"><b>سطح {{fa(s.position)}} · {{s.title}}</b><p v-if="s.result?.winner">گزینه انتخاب‌شده: {{s.options?.find(o=>o.id===s.result.winner)?.title||'نتیجه ثبت شده'}}</p><p v-if="s.result?.report">{{s.result.report}}</p></article></details>
</section>
</template>
