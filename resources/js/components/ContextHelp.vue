<script setup>
import {ref,onMounted,onBeforeUnmount,watch,nextTick} from 'vue';
import {Info,X,MessageCircle} from 'lucide-vue-next';
const props=defineProps({tipKey:{type:String,required:true},title:{type:String,default:'راهنمای هیواد'},auto:Boolean});
const opened=ref(false),root=ref(null),trigger=ref(null);let timer;
const storage=()=> 'hivadplay.help.v1.'+props.tipKey;
function remember(){try{localStorage.setItem(storage(),'seen');}catch{}}
function seen(){try{return localStorage.getItem(storage())==='seen';}catch{return true;}}
function open(){opened.value=true;remember();}
function close(focus=false){opened.value=false;if(focus)nextTick(()=>trigger.value?.focus());}
function outside(e){if(opened.value&&!root.value?.contains(e.target))close();}
function escape(e){if(e.key==='Escape'&&opened.value)close(true);}
function schedule(){clearTimeout(timer);if(props.auto&&!seen())timer=setTimeout(()=>{if(!document.hidden&&root.value?.getClientRects().length&&!document.querySelector('.game-feedback,[role="dialog"],.context-help-bubble'))open();},1200);}
onMounted(()=>{document.addEventListener('pointerdown',outside);document.addEventListener('keydown',escape);schedule();});
watch(()=>[props.tipKey,props.auto],()=>{close();schedule();});
onBeforeUnmount(()=>{clearTimeout(timer);document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',escape);});
</script>
<template><span ref="root" class="context-help"><button ref="trigger" type="button" class="context-help-trigger icon-btn" :aria-expanded="opened" :aria-label="'راهنما: '+title" @click="opened?close():open()"><Info :size="18"/></button><Transition name="gf-pop"><span v-if="opened" class="context-help-bubble" role="region" :aria-label="title"><span class="context-help-head"><MessageCircle :size="19"/><b>{{title}}</b><button class="icon-btn" type="button" aria-label="بستن راهنما" @click="close(true)"><X :size="17"/></button></span><span class="context-help-copy"><slot/></span><button type="button" class="text-btn context-help-done" @click="close(true)">متوجه شدم</button></span></Transition></span></template>
