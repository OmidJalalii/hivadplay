<script setup>
import {computed,ref,onMounted,onBeforeUnmount} from 'vue';
import {CheckCircle2,Gamepad2,Flag,ArrowLeft,Sparkles} from 'lucide-vue-next';
import {fa} from '../api';
import {playGameSound} from '../gameFeedback';
const props=defineProps({game:{type:Object,required:true}});const emit=defineEmits(['finish']);
const steps=computed(()=>[{title:'به تیم ساخت خوش آمدید!',text:'مشارکت آزمایشی شما با موفقیت ثبت شد.',kind:'welcome'},...props.game.roadmap.map((s,i)=>({title:s.title,text:s.description||'یکی از گام‌های مسیر خلق بازی',kind:'stage',level:i+3})),{title:'ماجراجویی از اینجا شروع می‌شود',text:props.game.solo?'اعضای آزمایشی و شرایط شروع ساخت آماده می‌شوند.':'به محض تکمیل شرایط شروع ساخت، مأموریت بعدی در مسیر بازی نمایش داده می‌شود.',kind:'next'}]);
const index=ref(0),done=ref(false),dialog=ref(null);let timer=null,reduced=false;
const current=computed(()=>steps.value[index.value]);
function finish(){if(done.value)return;done.value=true;clearTimeout(timer);emit('finish');}
function schedule(){clearTimeout(timer);if(!reduced&&index.value>0)timer=setTimeout(next,3000);}
function next(){if(done.value)return;if(index.value>=steps.value.length-1){finish();return;}index.value++;schedule();}
onMounted(()=>{reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;dialog.value?.focus();playGameSound('welcome');schedule();});
onBeforeUnmount(()=>clearTimeout(timer));
</script>
<template>
 <Teleport to="body"><section ref="dialog" class="participation-welcome" role="dialog" aria-modal="true" aria-label="مسیر خلق بازی" tabindex="-1" @keydown.esc.prevent="finish">
  <div class="pw-top"><span>HIVAD PLAY</span><button type="button" class="btn subtle" @click="finish">رد کردن مرور مسیر</button></div>
  <div class="pw-center"><div class="pw-orbit" aria-hidden="true"></div>
   <Transition name="pw-fade" mode="out-in"><div :key="index" class="pw-slide"><span class="pw-symbol"><component :is="current.kind==='welcome'?CheckCircle2:current.kind==='stage'?Flag:Gamepad2" :size="64" :stroke-width="1.5"/></span><small>{{current.level?'سطح '+fa(current.level):game.title}}</small><h1>{{current.title}}</h1><p>{{current.text}}</p><strong v-if="current.kind==='welcome'&&game.amount>0">{{fa(game.amount)}} تومان مشارکت ثبت‌شده</strong><small v-if="current.kind==='stage'">مرور مسیر آینده · این مرحله هنوز تکمیل نشده است.</small></div></Transition>
  </div>
  <footer class="pw-footer"><div class="pw-progress" aria-label="پیشرفت مرور مسیر"><i v-for="(_,i) in steps" :key="i" :class="{done:i<=index}"></i></div><button type="button" class="btn primary" @click="next">{{index===steps.length-1?'ورود به بازی':'ادامه'}} <ArrowLeft :size="19"/></button><small>مشارکت آزمایشی است؛ ثبت مبلغ به معنی سود تضمین‌شده نیست.</small></footer>
 </section></Teleport>
</template>
