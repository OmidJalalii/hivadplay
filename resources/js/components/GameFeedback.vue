<script setup>
import {ref,computed,watchPostEffect,onMounted,onBeforeUnmount} from 'vue';
import {Sparkles,LockKeyhole,Trophy,Flag,Compass,Users,CheckCircle2,X,ChartNoAxesColumnIncreasing,BookOpen} from 'lucide-vue-next';
import {decisionRevealActive,initGameAudio,playGameSound} from '../gameFeedback';
import {fa} from '../api';
const current=ref(null),revealed=ref(false),serial=ref(0),resultDialog=ref(null);
let timer,revealTimer,cleanup;
const icons={welcome:Sparkles,stage:Flag,secret:LockKeyhole,win:Trophy,continue:Compass,saved:CheckCircle2,settled:ChartNoAxesColumnIncreasing,participation:ChartNoAxesColumnIncreasing,vote:CheckCircle2,sealed:LockKeyhole,peer_up:Users,peer_down:Users,production:Trophy,learning:BookOpen,milestone:Trophy};
const cinematic=new Set(['win','continue','stage','welcome','production','participation','milestone']);
const persistentKinds=new Set(['production','participation']);
const priority=k=>cinematic.has(k)?3:['secret','sealed','saved','settled'].includes(k)?2:1;
const queued=[];const major=computed(()=>cinematic.has(current.value?.kind));
const resultKey=computed(()=>current.value?.meta?.resultKey);
const acknowledged=new Set();
function seen(key){try{return acknowledged.has(key)||localStorage.getItem(key)==='seen';}catch{return acknowledged.has(key);}}
const progress=computed(()=>current.value?.meta?.progress);
const weight=computed(()=>{const m=current.value?.meta||{};return Number.isFinite(m.weight)?Math.max(0,Math.min(100,m.weight)):null;});
const prevWeight=computed(()=>Number.isFinite(current.value?.meta?.previousWeight)?Math.max(0,Math.min(100,current.value.meta.previousWeight)):null);
const rank=computed(()=>current.value?.meta?.rank??null);
const previousRank=computed(()=>current.value?.meta?.previousRank??null);
const weightGain=computed(()=>weight.value!==null&&prevWeight.value!==null?Math.round((weight.value-prevWeight.value)*100)/100:0);
function persistent(event){return persistentKinds.has(event?.kind)||!!event?.meta?.decisions?.length;}
function clear(){clearTimeout(timer);clearTimeout(revealTimer);}
function show(event){
 clear();current.value=event;serial.value++;
 decisionRevealActive.value=!!event.meta?.resultKey;
 revealed.value=!['win','continue'].includes(event.kind)||window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 if(!document.hidden)playGameSound(!revealed.value||event.kind==='sealed'?'secret':event.kind);
 if(!revealed.value)revealTimer=setTimeout(()=>{revealed.value=true;if(!document.hidden)playGameSound(event.kind);},900);
 if(!persistent(event))timer=setTimeout(dismiss,event.kind==='stage'?12000:cinematic.has(event.kind)?6500:event.kind==='learning'?4800:3800);
}
function nextEvent(){
 if(document.hidden)return;
 const nextResult=queued.findIndex(event=>event.meta?.resultKey);
 if(nextResult>=0){
  if(current.value?.meta?.resultKey)return;
  const [event]=queued.splice(nextResult,1);
  if(persistent(current.value))queued.unshift(current.value);
  show(event);
 }else if(!current.value&&queued.length)show(queued.shift());
}
function dismiss(){
 clear();
 if(resultKey.value){
  acknowledged.add(resultKey.value);
  try{localStorage.setItem(resultKey.value,'seen');}catch{}
  resultDialog.value?.close();
 }
 current.value=null;
 decisionRevealActive.value=false;
 nextEvent();
}
function receive(e){
 const event=e.detail;
 if(!event?.kind)return;
 const key=event.meta?.resultKey;
 if(key){
  if(seen(key)||resultKey.value===key||queued.some(item=>item.meta?.resultKey===key))return;
  queued.push(event);
  nextEvent();
  return;
 }
 if(document.hidden)return;
 const shown=current.value;
 if(shown&&(persistent(shown)||event.kind!=='participation'&&priority(shown.kind)>=2&&priority(event.kind)<=priority(shown.kind))){
  if(priority(event.kind)>=2&&(event.meta?.decisions?.length||queued.length<3))queued.push(event);
  return;
 }
 show(event);
}
function follow(){const meta=current.value?.meta;dismiss();if(meta?.action)window.dispatchEvent(new CustomEvent('hivad-feedback-action',{detail:meta}));}
function escape(e){if(e.key==='Escape'&&current.value&&!resultKey.value)dismiss();}
watchPostEffect(()=>{const dialog=resultDialog.value;if(resultKey.value&&dialog&&!dialog.open)dialog.showModal();});
onMounted(()=>{cleanup=initGameAudio();window.addEventListener('hivad-game-feedback',receive);window.addEventListener('keydown',escape);document.addEventListener('visibilitychange',nextEvent);});
onBeforeUnmount(()=>{cleanup?.();if(resultKey.value)resultDialog.value?.close();decisionRevealActive.value=false;window.removeEventListener('hivad-game-feedback',receive);window.removeEventListener('keydown',escape);document.removeEventListener('visibilitychange',nextEvent);clear();});
</script>
<template><Teleport to="body"><component v-if="current" :is="resultKey?'dialog':'aside'" :key="resultKey||'feedback'" ref="resultDialog" class="game-feedback" :class="{'gf-major':major,'gf-cinematic':major,'gf-revealed':revealed,'gf-result':resultKey}" :data-kind="current.kind" :data-outcome="current.meta?.outcome" :role="resultKey?undefined:'status'" :aria-label="resultKey?'نتیجهٔ مرحله':undefined" :aria-live="resultKey?undefined:'polite'" @cancel.prevent="dismiss">
 <div :key="serial" class="gf-event-body" tabindex="0"><div v-if="major" class="gf-halo" aria-hidden="true"></div><div class="gf-symbol gf-line-symbol" aria-hidden="true"><component :is="!revealed?LockKeyhole:icons[current.kind]||Sparkles" :size="major?48:25" :stroke-width="1.65"/></div>
 <div class="gf-content"><small v-if="resultKey" class="gf-stage-label">نتیجهٔ نهایی مرحله</small><h2 v-if="resultKey" aria-live="polite">{{revealed?current.title:'رونمایی نتیجه'}}</h2><b v-else>{{revealed?current.title:'رونمایی نتیجه'}}</b><p v-if="revealed&&current.detail">{{current.detail}}</p><p v-else-if="!revealed">نتیجه نهایی ثبت شده است…</p>
 <div v-if="progress" class="gf-weight">
  <span>پیشرفت آموزش <strong>{{fa(progress.completed)}} از {{fa(progress.total)}} درس</strong></span>
  <div class="gf-meter" role="progressbar" aria-label="پیشرفت آموزش" :aria-valuemin="0" :aria-valuemax="100" :aria-valuenow="progress.percent"><i :style="{'--gf-from':progress.previous+'%','--gf-to':progress.percent+'%'}"></i></div>
 </div>
 <div v-if="revealed&&weight!==null" class="gf-weight">
  <span>وزن رأی <strong>{{fa(Math.round(weight*100)/100)}} از ۱۰۰</strong></span>
  <div class="gf-meter" role="progressbar" aria-label="وزن فعلی رأی" :aria-valuemin="0" :aria-valuemax="100" :aria-valuenow="weight"><i :style="{'--gf-from':(prevWeight??weight)+'%','--gf-to':weight+'%'}"></i></div>
  <small v-if="prevWeight!==null">قبل {{fa(Math.round(prevWeight*100)/100)}}<template v-if="weightGain>0"> · {{fa(weightGain)}} امتیاز بیشتر</template></small>
 </div>
 <div v-if="revealed&&rank" class="gf-weight">
  <span>رتبهٔ اثرگذاری در شورا <strong>{{fa(rank)}} از {{fa(current.meta.seatCount)}}</strong></span>
  <small v-if="previousRank&&previousRank>rank">{{fa(previousRank-rank)}} پله صعود</small>
 </div>
 <div v-if="revealed&&current.meta?.decisions?.length" class="gf-decisions">
  <article v-for="d in current.meta.decisions" :key="d.stage_id+':'+(d.question_id??d.title)">
   <b v-if="!resultKey||d.title!==current.detail">{{d.title}}</b><span class="gf-result-winner"><Trophy v-if="resultKey" :size="17" aria-hidden="true"/> گزینهٔ برنده <strong>{{d.winner}}</strong></span>
   <small v-if="d.own_choice" class="gf-result-own">انتخاب شما <strong>{{d.own_choice}}</strong><span v-if="resultKey" :data-won="!!d.own_won">{{d.own_partial?'بخشی برنده شد':d.own_won?'برنده شد':'برنده نشد'}}</span></small>
   <small v-else-if="resultKey">برای این تصمیم رأیی از شما ثبت نشده بود.</small>
   <small v-if="d.own_weight!=null">اثر رأی شما: {{fa(Math.round(d.own_weight*100)/100)}} امتیاز از ۱۰۰</small>
   <div v-for="row in d.scores||[]" :key="row.id??row.title" class="gf-result-row">
    <span>{{row.title}}</span>
    <small v-if="typeof row.won==='boolean'" :class="{'gf-winner':row.won}">{{row.won?'برنده':'انتخاب نشد'}}</small>
    <small v-if="row.score!=null"><template v-if="row.votes!=null">{{fa(row.votes)}} رأی · </template>{{fa(row.score)}} امتیاز</small>
    <div v-if="row.score!=null" class="gf-meter"><i :style="{'--gf-from':'0%','--gf-to':Math.min(100,row.score)+'%'}"></i></div>
   </div>
  </article>
 </div>
 </div>
 </div><footer v-if="major" class="gf-footer"><button v-if="current.meta?.action" type="button" class="btn primary gf-action" @click="follow">{{current.meta.action==='release'?'مشاهده صفحه بازی':'مشاهده گزارش تولید'}}</button><button v-else type="button" class="btn primary gf-action" :autofocus="!!resultKey" @click="dismiss">{{current.meta?.decisions?.length?'ادامه مسیر':'متوجه شدم'}}</button></footer><button type="button" class="icon-btn gf-close" aria-label="بستن اعلان" @click="dismiss"><X :size="18"/></button></component></Teleport></template>
