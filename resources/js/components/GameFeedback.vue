<script setup>
import {ref,onMounted,onBeforeUnmount} from 'vue';
import {Sparkles,LockKeyhole,Trophy,Flag,Users,CheckCircle2,X} from 'lucide-vue-next';
import {initGameAudio} from '../gameFeedback';
const current=ref(null),serial=ref(0);let timer,cleanup;const major=new Set(['welcome','stage','secret','win','continue']);
const icons={welcome:Sparkles,stage:Flag,secret:LockKeyhole,win:Trophy,continue:Flag,saved:CheckCircle2,settled:CheckCircle2,vote:CheckCircle2,peer_up:Users,peer_down:Users};
function dismiss(){clearTimeout(timer);current.value=null;}
function receive(e){if(!e.detail?.kind||document.hidden)return;if(current.value&&major.has(current.value.kind)&&!major.has(e.detail.kind))return;clearTimeout(timer);current.value=e.detail;serial.value++;timer=setTimeout(dismiss,major.has(e.detail.kind)?5500:3800);}
onMounted(()=>{cleanup=initGameAudio();window.addEventListener('hivad-game-feedback',receive);});
onBeforeUnmount(()=>{cleanup?.();window.removeEventListener('hivad-game-feedback',receive);clearTimeout(timer);});
</script>
<template><Teleport to="body"><Transition name="gf-pop"><aside v-if="current" :key="serial" class="game-feedback" :class="{'gf-major':major.has(current.kind)}" :data-kind="current.kind" role="status" aria-live="polite"><div class="gf-symbol"><component :is="icons[current.kind]||Sparkles" :size="25"/></div><div class="gf-content"><b>{{current.title}}</b><p v-if="current.detail">{{current.detail}}</p></div><button type="button" class="icon-btn" aria-label="بستن اعلان" @click="dismiss"><X :size="16"/></button></aside></Transition></Teleport></template>
