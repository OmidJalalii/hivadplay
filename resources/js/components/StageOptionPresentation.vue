<script setup>
import {formatDuration} from '../productionEstimate';
import {computed,ref,onMounted,onBeforeUnmount,nextTick} from 'vue';
import {Sparkles,Layers3,ArrowLeft,ArrowRight,X,CheckCircle2} from 'lucide-vue-next';
import {fa} from '../api';
import {playGameSound} from '../gameFeedback';
import OptionMedia from './OptionMedia.vue';
import GameSoundToggle from './GameSoundToggle.vue';
const props=defineProps({stage:{type:Object,required:true},options:{type:Array,required:true},gameTitle:String});
const emit=defineEmits(['finish']);
const dialog=ref(null),content=ref(null),index=ref(0),closed=ref(false);
const count=computed(()=>props.options.length);
const option=computed(()=>props.options[index.value]);
const last=computed(()=>index.value===count.value-1);
let previousFocus=null;
function finish(){if(closed.value)return;closed.value=true;dialog.value?.close();emit('finish');}
async function move(n){if(n<0||n>=count.value)return;index.value=n;playGameSound('stage');await nextTick();if(content.value)content.value.scrollTop=0;}
function next(){last.value?finish():move(index.value+1);}
onMounted(()=>{previousFocus=document.activeElement;dialog.value?.showModal();playGameSound('stage');});
onBeforeUnmount(()=>{if(dialog.value?.open)dialog.value.close();if(previousFocus?.isConnected)previousFocus.focus({preventScroll:true});});
</script>
<template>
 <Teleport to="body">
  <dialog ref="dialog" class="stage-option-show" dir="rtl" aria-labelledby="option-show-title" @cancel.prevent="finish">
   <div class="sos-shell">
    <header class="sos-head"><div><small>HIVAD PLAY · معرفی گزینه‌ها</small><b>{{stage.title}}</b></div><GameSoundToggle/><button type="button" class="icon-btn" aria-label="بستن معرفی گزینه‌ها" @click="finish"><X :size="23"/></button></header>
    <div class="sos-progress" role="progressbar" aria-label="پیشرفت معرفی" :aria-valuemin="0" :aria-valuemax="count" :aria-valuenow="index+1"><i v-for="(_,i) in options" :key="i" :class="{seen:i<=index}"></i></div>
    <main ref="content" class="sos-content">
     <Transition name="sos-reveal" mode="out-in">
      <article v-if="option" :key="option.id" class="sos-card">
       <div class="sos-visual" aria-hidden="true"><div class="sos-orbit"></div><Sparkles :size="48" :stroke-width="1.4"/></div>
       <div class="sos-label">گزینه {{fa(index+1)}} از {{fa(count)}}</div>
       <h2 id="option-show-title">{{option.title}}</h2>
       <p v-if="option.description" class="sos-description">{{option.description}}</p>
       <small v-if="option.estimate_minutes">زمان اجرا {{formatDuration(option.estimate_minutes)}}</small>
       <img data-image-zoom tabindex="0" role="button" v-if="option.image_url" class="sos-cover" :src="option.image_url" :alt="option.title"/>
       <OptionMedia v-if="option.media?.length" :key="option.id" :option="option" :stage-id="stage.id"/>
       <a v-if="option.video_url" :href="option.video_url" class="btn subtle" target="_blank" rel="noopener noreferrer">ویدئوی معرفی</a>
       <div v-if="option.cost!=null" class="sos-cost"><small>هزینه برآوردی اجرای گزینه</small><strong>{{fa(option.cost)}} تومان</strong></div>
      </article>
     </Transition>
    </main>
    <footer class="sos-footer"><div class="sos-nav"><button type="button" class="btn subtle" :disabled="index===0" @click="move(index-1)"><ArrowRight :size="18"/> قبلی</button><button type="button" class="btn primary" @click="next">{{last?'پایان معرفی و بررسی گزینه‌ها':'گزینه بعدی'}} <component :is="last?CheckCircle2:ArrowLeft" :size="19"/></button></div><button type="button" class="text-btn" @click="finish">فعلاً رد کردن معرفی</button><small>معرفی گزینه‌ها به معنی ثبت رأی نیست.</small></footer>
   </div>
  </dialog>
 </Teleport>
</template>
