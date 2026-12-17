<script setup>
import {ref,computed,watch,onMounted,onBeforeUnmount} from 'vue';
import {Sparkles,LockKeyhole,Trophy,Flag,Compass,Users,CheckCircle2,X,ChartNoAxesColumnIncreasing,Wallet,BookOpen} from 'lucide-vue-next';
import {initGameAudio,playGameSound} from '../gameFeedback';
import {fa} from '../api';
const current=ref(null),revealed=ref(false),serial=ref(0),feedbackEl=ref(null),rollingCredit=ref(0);
let timer,revealTimer,cleanup,frame;
const icons={welcome:Sparkles,stage:Flag,secret:LockKeyhole,win:Trophy,continue:Compass,saved:CheckCircle2,settled:ChartNoAxesColumnIncreasing,participation:ChartNoAxesColumnIncreasing,vote:CheckCircle2,sealed:LockKeyhole,peer_up:Users,peer_down:Users,production:Trophy,wallet_credit:Wallet,learning:BookOpen,milestone:Trophy};
const cinematic=new Set(['win','continue','stage','welcome','production','participation','wallet_credit','milestone']);
const persistentKinds=new Set(['production','participation','wallet_credit']);
const priority=k=>k==='wallet_credit'?4:cinematic.has(k)?3:['secret','sealed','saved','settled'].includes(k)?2:1;
const queued=[];const major=computed(()=>cinematic.has(current.value?.kind));
const credit=computed(()=>current.value?.meta?.credit);
const progress=computed(()=>current.value?.meta?.progress);
const weight=computed(()=>{const m=current.value?.meta||{};return Number.isFinite(m.weight)?Math.max(0,Math.min(100,m.weight)):null;});
const prevWeight=computed(()=>Number.isFinite(current.value?.meta?.previousWeight)?Math.max(0,Math.min(100,current.value.meta.previousWeight)):null);
const rank=computed(()=>current.value?.meta?.rank??null);
const previousRank=computed(()=>current.value?.meta?.previousRank??null);
const weightGain=computed(()=>weight.value!==null&&prevWeight.value!==null?Math.round((weight.value-prevWeight.value)*100)/100:0);
function persistent(event){return persistentKinds.has(event?.kind)||!!event?.meta?.decisions?.length;}
function clear(){clearTimeout(timer);clearTimeout(revealTimer);if(frame!=null)cancelAnimationFrame(frame);frame=null;}
function animateCredit(amount){
 if(window.matchMedia('(prefers-reduced-motion: reduce)').matches||document.hidden){rollingCredit.value=amount;return;}
 rollingCredit.value=0;
 const start=performance.now();
 function draw(now){
  const t=Math.min(1,(now-start)/650);
  rollingCredit.value=Math.round(amount*(1-(1-t)**3));
  frame=t<1?requestAnimationFrame(draw):null;
 }
 frame=requestAnimationFrame(draw);
}
function show(event){
 clear();current.value=event;serial.value++;
 revealed.value=!['win','continue'].includes(event.kind)||window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 if(!document.hidden)playGameSound(!revealed.value||event.kind==='sealed'?'secret':event.kind);
 if(!revealed.value)revealTimer=setTimeout(()=>{revealed.value=true;if(!document.hidden)playGameSound(event.kind);},900);
 if(event.meta?.credit)animateCredit(event.meta.credit.amount);
 if(!persistent(event))timer=setTimeout(dismiss,event.kind==='stage'?12000:cinematic.has(event.kind)?6500:event.kind==='learning'?4800:3800);
}
function dismiss(){
 clear();if(feedbackEl.value?.open)feedbackEl.value.close();
 current.value=null;
 const next=queued.shift();
 if(next)show(next);
}
function receive(e){
 const event=e.detail;
 if(!event?.kind||(document.hidden&&event.kind!=='wallet_credit'))return;
 const shown=current.value;
 if(event.kind==='wallet_credit'&&shown?.kind!=='wallet_credit'){
  if(persistent(shown))queued.unshift(shown);
  show(event);
  return;
 }
 if(shown&&(persistent(shown)||event.kind!=='participation'&&priority(shown.kind)>=2&&priority(event.kind)<=priority(shown.kind))){
  if(event.kind==='wallet_credit')queued.unshift(event);
  else if(priority(event.kind)>=2&&(event.meta?.decisions?.length||queued.length<3))queued.push(event);
  return;
 }
 show(event);
}
function follow(){const meta=current.value?.meta;dismiss();if(meta?.action)window.dispatchEvent(new CustomEvent('hivad-feedback-action',{detail:meta}));}
function escape(e){if(e.key==='Escape'&&current.value&&!credit.value)dismiss();}
watch([credit,feedbackEl],([receipt,el])=>{if(receipt&&el&&!el.open)el.showModal();},{flush:'post'});
onMounted(()=>{cleanup=initGameAudio();window.addEventListener('hivad-game-feedback',receive);window.addEventListener('keydown',escape);});
onBeforeUnmount(()=>{cleanup?.();window.removeEventListener('hivad-game-feedback',receive);window.removeEventListener('keydown',escape);clear();});
</script>
<template><Teleport to="body"><component :is="credit?'dialog':'aside'" v-if="current" ref="feedbackEl" class="game-feedback" :class="{'gf-major':major,'gf-cinematic':major,'gf-revealed':revealed}" :data-kind="current.kind" :role="credit?undefined:'status'" :aria-live="credit?undefined:'polite'" :aria-labelledby="credit?'gf-credit-title':undefined" @cancel.prevent="dismiss">
 <div :key="serial" class="gf-event-body" tabindex="0"><div v-if="major" class="gf-halo" aria-hidden="true"></div><div class="gf-symbol gf-line-symbol" aria-hidden="true"><component :is="!revealed?LockKeyhole:icons[current.kind]||Sparkles" :size="major?48:25" :stroke-width="1.65"/></div>
 <div class="gf-content"><b :id="credit?'gf-credit-title':undefined">{{revealed?current.title:'رونمایی نتیجه'}}</b><p v-if="revealed&&current.detail">{{current.detail}}</p><p v-else-if="!revealed">نتیجه نهایی ثبت شده است…</p>
 <dl v-if="credit" class="gf-credit">
  <div><dt>اعتبار افزوده‌شده</dt><dd><span aria-hidden="true">+{{fa(rollingCredit)}} تومان</span><span class="sr-only">{{fa(credit.amount)}} تومان</span></dd></div>
  <div><dt>موجودی قابل استفاده</dt><dd>{{fa(credit.balance)}} تومان</dd></div>
 </dl>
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
   <b>{{d.title}}</b><span>گزینه منتخب: {{d.winner}}</span>
   <small v-if="d.own_choice">انتخاب شما: {{d.own_choice}}</small>
   <small v-if="d.own_weight!=null">اثر رأی شما: {{fa(Math.round(d.own_weight*100)/100)}} امتیاز از ۱۰۰</small>
   <div v-for="row in d.scores||[]" :key="row.id??row.title" class="gf-result-row">
    <span>{{row.title}}</span>
    <small v-if="typeof row.won==='boolean'" :class="{'gf-winner':row.won}">{{row.won?'برنده':'انتخاب نشد'}}</small>
    <small v-if="row.score!=null">{{fa(row.votes)}} رأی · {{fa(row.score)}} امتیاز</small>
    <div v-if="row.score!=null" class="gf-meter"><i :style="{'--gf-from':'0%','--gf-to':Math.min(100,row.score)+'%'}"></i></div>
   </div>
  </article>
 </div>
 </div>
 </div><footer v-if="major" class="gf-footer"><button v-if="current.meta?.action" type="button" class="btn primary gf-action" @click="follow">{{current.meta.action==='release'?'مشاهده صفحه بازی':'مشاهده گزارش تولید'}}</button><button v-else type="button" class="btn primary gf-action" :autofocus="!!credit" @click="dismiss">{{credit?'بازگشت به کیف پول':current.meta?.decisions?.length?'ادامه مسیر':'متوجه شدم'}}</button></footer><button type="button" class="icon-btn gf-close" aria-label="بستن اعلان" @click="dismiss"><X :size="18"/></button></component></Teleport></template>
