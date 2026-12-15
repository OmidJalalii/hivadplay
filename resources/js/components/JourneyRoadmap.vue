<script setup>
import {computed,ref,watch,onBeforeUnmount} from 'vue';
import {Check,LockKeyhole,Flag,Trophy,ChevronDown} from 'lucide-vue-next';
import {dateFa,fa} from '../api';
import {formatDuration} from '../productionEstimate';
import OptionMedia from './OptionMedia.vue';
import {journeyLevels} from '../memberJourney';
const props=defineProps({project:{type:Object,required:true},stage:Object,hidden:Boolean});
const simple=computed(()=>props.project.roadmap?.some(s=>s.rules?.flow_mode==='compact')||props.stage?.rules?.flow_mode==='compact');
const levels=computed(()=>journeyLevels(props.project,props.stage).filter(s=>!simple.value||s.position>=3));
const build=computed(()=>levels.value.filter(s=>s.position>=3));
const done=computed(()=>build.value.filter(s=>s.state==='completed').length);
const focus=computed(()=>levels.value.find(s=>s.state==='current')||levels.value.find(s=>s.state==='next'));
const history=computed(()=>build.value.filter(stage=>stage.done&&stage.result).map(stage=>{
 const byId=new Map((stage.options||[]).map(option=>[Number(option.id),option]));
 const groups=stage.result.questions?Object.values(stage.result.questions):stage.result.winner?[{
  question_id:'legacy',winner_ids:[stage.result.winner],fallback_reason:stage.result.fallback_reason,
 }]:[];
 return {...stage,groups:groups.filter(group=>group.winner_ids?.length).map(group=>({
  ...group,winners:group.winner_ids.map(id=>byId.get(Number(id))||{id,title:'گزینهٔ ثبت‌شده'}),
 }))};
}).filter(stage=>stage.groups.length||stage.result.report));
const decisionReasons={
 leading_votes:'نتیجه با رأی‌های همین نوبت تعیین شد.',
 default_no_votes:'رأیی ثبت نشد و گزینهٔ پیش‌فرض انتخاب شد.',
 default_tie:'گزینهٔ پیش‌فرض در رفع تساوی استفاده شد.',
 default_unfilled:'جایگاه‌های باقی‌مانده با گزینه‌های پیش‌فرض پر شدند.',
 approved_order:'ترتیب ثبت گزینه‌های تأییدشده در انتخاب نهایی اثر داشت.',
};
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
 <section v-if="history.length" class="journey-history" aria-labelledby="journey-history-title">
  <h3 id="journey-history-title"><Trophy :size="19" aria-hidden="true"/> نتیجهٔ مراحل قبلی</h3>
  <details v-for="item in history" :key="item.position" class="history-card">
   <summary>
    <span class="history-icon"><Check :size="18" aria-hidden="true"/></span>
    <span class="history-heading">
     <b>{{item.title}}</b>
     <span v-if="item.groups.length" class="history-winners">{{item.groups.flatMap(group=>group.winners.map(option=>option.title)).join('، ')}}</span>
     <small v-else>خروجی مرحله ثبت شد</small>
    </span>
    <ChevronDown :size="17" class="history-chevron" aria-hidden="true"/>
   </summary>
   <div class="history-content">
    <small v-if="item.result.locked_at||item.result.completed_at">ثبت نتیجه · {{dateFa(item.result.locked_at||item.result.completed_at)}}</small>
    <section v-for="group in item.groups" :key="group.question_id" class="history-question">
     <h4 v-if="group.title">{{group.title}}</h4>
     <p v-if="decisionReasons[group.fallback_reason]" class="history-reason">{{decisionReasons[group.fallback_reason]}}</p>
     <article v-for="option in group.winners" :key="option.id" class="history-option">
      <b><Trophy :size="15" aria-hidden="true"/> {{option.title}}</b>
      <p v-if="option.description">{{option.description}}</p>
      <img v-if="option.image_url" data-image-zoom tabindex="0" role="button" :src="option.image_url" :alt="option.title" loading="lazy">
      <OptionMedia v-if="option.media?.length" :option="option" :stage-id="item.id"/>
      <a v-if="option.video_url" :href="option.video_url" target="_blank" rel="noopener noreferrer">مشاهده ویدئو</a>
      <dl v-if="option.cost!=null||option.estimate_minutes||option.estimate_days">
       <div v-if="option.cost!=null"><dt>هزینه برآوردی</dt><dd>{{fa(option.cost)}} تومان</dd></div>
       <div v-if="option.estimate_minutes||option.estimate_days"><dt>زمان برآوردی اجرا</dt><dd>{{formatDuration(option.estimate_minutes??option.estimate_days*1440)}}</dd></div>
      </dl>
     </article>
    </section>
    <p v-if="item.result.report" class="history-report">{{item.result.report}}</p>
   </div>
  </details>
 </section>
</section>
</template>

<style scoped>
.journey-history{display:grid;gap:8px;margin-top:16px}
.journey-history h3{display:flex;align-items:center;gap:7px;margin:0 0 4px;color:#efd28b;font-size:.95rem}
.history-card{border:1px solid #d4b15b39;border-radius:13px;background:#1c1e26;overflow:hidden}
.history-card summary{display:flex;align-items:center;gap:10px;list-style:none;cursor:pointer;padding:10px 12px}
.history-card summary::-webkit-details-marker{display:none}
.history-card summary:focus-visible{outline:2px solid #efd28b;outline-offset:-3px}
.history-icon{display:grid;place-items:center;flex:0 0 34px;height:34px;border-radius:10px;background:#87bd971b;color:#a6d5af}
.history-heading{display:grid;gap:3px;flex:1;min-width:0;overflow-wrap:anywhere}
.history-winners{color:#f2cf83;font-size:.83rem}
.history-chevron{flex:none;color:#e1bf79}
.history-card[open] .history-chevron{transform:rotate(180deg)}
.history-content{display:grid;gap:10px;padding:12px;border-top:1px solid #ffffff16}
.history-content small,.history-option dt{color:#bfc0cb}
.history-question{display:grid;gap:8px}
.history-question h4,.history-reason,.history-option p,.history-report{margin:0;line-height:1.8;overflow-wrap:anywhere}
.history-reason{color:#e7c778}
.history-option{display:grid;gap:7px;padding:11px;background:#ffffff05;border:1px solid #ffffff14;border-radius:10px}
.history-option b{display:flex;align-items:center;gap:6px;color:#f2cf83}
.history-option b svg{flex:none}
.history-option img{display:block;width:100%;max-height:220px;object-fit:contain;background:#101116;border-radius:8px}
.history-option dl{display:flex;flex-wrap:wrap;gap:8px 20px;margin:0;font-size:.82rem}
.history-option dd{margin:3px 0 0}
.history-report{white-space:pre-line;color:#c5c5cd}
</style>
