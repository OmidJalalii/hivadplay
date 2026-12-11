<script setup>
import {ref,onMounted,onBeforeUnmount,watch,nextTick} from 'vue';
import {Info,X,MessageCircle} from 'lucide-vue-next';
const props=defineProps({tipKey:{type:String,required:true},title:{type:String,default:'راهنمای هیواد'},auto:Boolean,scope:String,signals:Array,anchored:Boolean});
const opened=ref(false),root=ref(null),trigger=ref(null),bubble=ref(null);let timer;const recent=[];const placement=ref({});let anchorFrame=0;
const storage=()=> 'hivadplay.help.v1.'+props.tipKey;
function remember(){try{localStorage.setItem(storage(),'seen');}catch{}}
function seen(){try{return localStorage.getItem(storage())==='seen';}catch{return true;}}
function position(){if(!props.anchored||!opened.value||!trigger.value||!bubble.value)return;const a=trigger.value.getBoundingClientRect(),b=bubble.value.getBoundingClientRect(),margin=8, gap=6;const container=trigger.value.closest('.chat-stream')?.getBoundingClientRect();if(a.bottom<margin||a.top>innerHeight-margin||container&&(a.bottom<container.top||a.top>container.bottom)){close();return;}const top=a.bottom+gap+b.height<=innerHeight-margin?a.bottom+gap:Math.max(margin,a.top-gap-b.height);placement.value={left:Math.max(margin,Math.min(innerWidth-b.width-margin,a.right-b.width))+'px',top:top+'px'};}
function reposition(){if(!anchorFrame)anchorFrame=requestAnimationFrame(()=>{anchorFrame=0;position();});}
function open(){window.dispatchEvent(new CustomEvent('hivad-help-open',{detail:root.value}));opened.value=true;remember();if(props.anchored)nextTick(position);}
function otherOpen(e){if(e.detail!==root.value)close();}
function close(focus=false){opened.value=false;placement.value={};if(focus)nextTick(()=>trigger.value?.focus());}
function outside(e){if(opened.value&&!root.value?.contains(e.target)&&!bubble.value?.contains(e.target))close();}
function escape(e){if(e.key==='Escape'&&opened.value)close(true);}
function available(){return !seen()&&!document.hidden&&root.value?.getClientRects().length&&!document.querySelector('.game-feedback,[role="dialog"],.context-help-bubble');}
function schedule(){clearTimeout(timer);if(props.auto&&!seen())timer=setTimeout(()=>{if(available())open();},1200);}
function signal(e){if(!props.scope||!props.signals?.includes(e.detail?.type)||e.detail?.scope!==props.scope||seen())return;const now=Date.now();while(recent.length&&now-recent[0]>45000)recent.shift();recent.push(now);if(recent.length>=3&&available()){recent.length=0;open();}}
onMounted(()=>{document.addEventListener('pointerdown',outside);document.addEventListener('keydown',escape);window.addEventListener('hivad-help-signal',signal);window.addEventListener('hivad-help-open',otherOpen);schedule();});
watch(opened,v=>{if(!props.anchored)return;if(v){window.addEventListener('scroll',reposition,true);window.addEventListener('resize',reposition);}else{window.removeEventListener('scroll',reposition,true);window.removeEventListener('resize',reposition);cancelAnimationFrame(anchorFrame);anchorFrame=0;}});
watch(()=>[props.tipKey,props.auto],()=>{close();schedule();});
onBeforeUnmount(()=>{cancelAnimationFrame(anchorFrame);window.removeEventListener('scroll',reposition,true);window.removeEventListener('resize',reposition);clearTimeout(timer);document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',escape);window.removeEventListener('hivad-help-signal',signal);window.removeEventListener('hivad-help-open',otherOpen);});
</script>
<template><span ref="root" class="context-help"><button ref="trigger" type="button" class="context-help-trigger icon-btn" :aria-expanded="opened" :aria-label="'راهنما: '+title" @click="opened?close():open()"><Info :size="18"/></button><Teleport to="body"><span v-if="opened" ref="bubble" class="context-help-bubble" :class="{'context-help-anchored':anchored}" :style="anchored?placement:undefined" role="region" :aria-label="title"><span class="context-help-head"><MessageCircle :size="19"/><b>{{title}}</b><button class="icon-btn" type="button" aria-label="بستن راهنما" @click="close(true)"><X :size="17"/></button></span><span class="context-help-copy"><slot/></span><button v-if="!anchored" type="button" class="text-btn context-help-done" @click="close(true)">متوجه شدم</button></span></Teleport></span></template>
