<script setup>
import {ref,computed,onMounted,onBeforeUnmount} from 'vue';
import {Sparkles,LockKeyhole,Trophy,Flag,Users,CheckCircle2,X,Check,ChartNoAxesColumnIncreasing} from 'lucide-vue-next';
import {initGameAudio,playGameSound} from '../gameFeedback';
import {fa} from '../api';
const current=ref(null),revealed=ref(false),serial=ref(0);let timer,revealTimer,cleanup;
const icons={welcome:Sparkles,stage:Flag,secret:LockKeyhole,win:Trophy,continue:Flag,saved:CheckCircle2,settled:ChartNoAxesColumnIncreasing,vote:CheckCircle2,sealed:LockKeyhole,peer_up:Users,peer_down:Users,production:Trophy};
const rewards={welcome:'shield',stage:'target',production:'launch',win:'cup',continue:'compass'};
const cinematic=new Set(['win','continue','stage','welcome','production']);
const priority=k=>cinematic.has(k)?3:k==='secret'||k==='sealed'?2:k==='saved'||k==='settled'?2:1;
const queued=[];const major=computed(()=>cinematic.has(current.value?.kind));
const isResult=computed(()=>['win','continue'].includes(current.value?.kind));
const weight=computed(()=>{const m=current.value?.meta||{};return Number.isFinite(m.weight)?Math.max(0,Math.min(100,m.weight)):null;});
const prevWeight=computed(()=>Number.isFinite(current.value?.meta?.previousWeight)?Math.max(0,Math.min(100,current.value.meta.previousWeight)):null);
function clear(){clearTimeout(timer);clearTimeout(revealTimer);}
function show(event){clear();current.value=event;serial.value++;revealed.value=!['win','continue'].includes(event.kind)||window.matchMedia('(prefers-reduced-motion: reduce)').matches;if(revealed.value)playGameSound(event.kind==='sealed'?'secret':event.kind);else{playGameSound('secret');revealTimer=setTimeout(()=>{revealed.value=true;playGameSound(event.kind);},900);}if(event.kind!=='production'&&!event.meta?.decisions?.length)timer=setTimeout(dismiss,event.kind==='stage'?12000:cinematic.has(event.kind)?6500:3800);}
function dismiss(){clear();current.value=null;const next=queued.shift();if(next&&!document.hidden)show(next);}
function receive(e){const event=e.detail;if(!event?.kind||document.hidden)return;if(current.value&&(current.value.meta?.decisions?.length||current.value.kind==='production'||priority(current.value.kind)>=2&&priority(event.kind)<=priority(current.value.kind))){if(priority(event.kind)>=2&&(event.meta?.decisions?.length||queued.length<3))queued.push(event);return;}show(event);}
function follow(){const meta=current.value?.meta;dismiss();if(meta?.action)window.dispatchEvent(new CustomEvent('hivad-feedback-action',{detail:meta}));}
function escape(e){if(e.key==='Escape'&&current.value)dismiss();}
onMounted(()=>{cleanup=initGameAudio();window.addEventListener('hivad-game-feedback',receive);window.addEventListener('keydown',escape);});
onBeforeUnmount(()=>{cleanup?.();window.removeEventListener('hivad-game-feedback',receive);window.removeEventListener('keydown',escape);clear();});
</script>
<template><Teleport to="body"><aside v-if="current" class="game-feedback" :class="{'gf-major':major,'gf-cinematic':major,'gf-revealed':revealed}" :data-kind="current.kind" role="status" aria-live="polite">
 <div :key="serial" class="gf-event-body" tabindex="0"><div v-if="major" class="gf-halo" aria-hidden="true"></div><span v-if="major&&revealed" class="hp-prize" :data-prize="rewards[current.kind]" aria-hidden="true"></span><div v-else class="gf-symbol"><component :is="!revealed?LockKeyhole:icons[current.kind]||Sparkles" :size="major?34:25"/></div>
 <div class="gf-content"><b>{{revealed?current.title:'رونمایی نتیجه'}}</b><p v-if="revealed&&current.detail">{{current.detail}}</p><p v-else-if="!revealed">نتیجه نهایی ثبت شده است…</p>
 <div v-if="revealed&&weight!==null" class="gf-weight"><span>وزن فعلی رأی <strong>{{fa(Math.round(weight*100)/100)}}٪</strong></span><div class="gf-meter" role="progressbar" aria-label="وزن فعلی رأی" :aria-valuemin="0" :aria-valuemax="100" :aria-valuenow="weight"><i :style="{'--gf-from':(prevWeight??weight)+'%','--gf-to':weight+'%'}"></i></div><small v-if="prevWeight!==null">قبل: {{fa(Math.round(prevWeight*100)/100)}}٪</small><small v-if="current.kind==='saved'">اثر نهایی پس از محاسبه مشخص می‌شود.</small></div><div v-if="revealed&&current.meta?.decisions?.length" class="gf-decisions"><article v-for="d in current.meta?.decisions||[]" :key="d.stage_id"><b>{{d.title}}</b><span>گزینه منتخب: {{d.winner}}</span><small v-if="d.own_choice">انتخاب شما: {{d.own_choice}}</small><small v-if="d.own_weight!=null">اثر رأی شما: {{fa(d.own_weight)}} امتیاز از ۱۰۰</small><div v-for="row in d.scores||[]" :key="row.title" class="gf-result-row"><span>{{row.title}}</span><small>{{fa(row.votes)}} رأی · {{fa(row.score)}} امتیاز</small><div class="gf-meter"><i :style="{'--gf-from':'0%','--gf-to':Math.min(100,row.score)+'%'}"></i></div></div></article></div></div>
 </div><footer v-if="major" class="gf-footer"><button v-if="current.meta?.action" type="button" class="btn primary gf-action" @click="follow">{{current.meta.action==='release'?'مشاهده صفحه بازی':'مشاهده گزارش تولید'}}</button><button v-else type="button" class="btn primary gf-action" @click="dismiss">{{current.meta?.decisions?.length?'ادامه مسیر':'متوجه شدم'}}</button></footer><button type="button" class="icon-btn gf-close" aria-label="بستن اعلان" @click="dismiss"><X :size="18"/></button></aside></Teleport></template>
